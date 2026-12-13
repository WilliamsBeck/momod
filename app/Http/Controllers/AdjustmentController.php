<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\AdjustmentReason;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Services\Stock\StockReversal;
use App\Services\Stock\StockTransactionFactory;
use App\Support\PeriodLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class AdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
            'reason'    => 'nullable|exists:adjustment_reasons,id',
        ], [], [
            'date_from' => 'tanggal awal',
            'date_to'   => 'tanggal akhir',
            'reason'    => 'alasan',
        ]);

        $adjustments = StockAdjustment::query()
            ->with(['items.adjustmentReason', 'user'])   // buat ringkasan "Rusak (2), Hilang (1)"
            ->withCount('items')
            ->when($request->input('date_from'), function ($query, $date) {
                $query->whereDate('adjustment_date', '>=', $date);
            })
            ->when($request->input('date_to'), function ($query, $date) {
                $query->whereDate('adjustment_date', '<=', $date);
            })
            ->when($request->input('reason'), function ($query, $reasonId) {
                // minimal satu baris pakai alasan ini
                $query->whereHas('items', fn ($q) => $q->where('adjustment_reason_id', $reasonId));
            })
            ->latest('adjustment_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('adjustments.index', [
            'adjustments' => $adjustments,
            'reasons'     => AdjustmentReason::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('adjustments.create', [
            'reasons' => AdjustmentReason::orderBy('name')->get(),
            // barang aktif saja
            'items'   => Item::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'unit', 'stock']),
        ]);
    }

    public function store(Request $request)
    {
        // BR-19: tanggal harus setelah opname terakhir difinalisasi
        // Jamnya pakai jam simpan, jadi tanggal hari ini pasti lolos
        $dateRule = 'required|date|before_or_equal:today';
        $lockedUntil = PeriodLock::lockedUntil();
        if ($lockedUntil) {
            $firstOpenDate = $lockedUntil->copy()->addDay()->startOfDay()->min(today());
            $dateRule .= '|after_or_equal:' . $firstOpenDate->toDateString();
        }

        // Tiap baris: barang, alasan, jumlah
        // Barang yang sama boleh muncul lagi dengan alasan lain (misal Rusak 2, Hilang 1)
        $data = $request->validate([
            'adjustment_date'              => $dateRule,
            'note'                         => 'required|string',
            'evidence_image'               => 'nullable|image|max:2048',
            'lines'                        => 'required|array|min:1',
            'lines.*.item_id'              => 'required|exists:items,id',
            'lines.*.adjustment_reason_id' => 'required|exists:adjustment_reasons,id',
            'lines.*.quantity'             => 'required|numeric|decimal:0,2|gt:0|max:9999999999',
        ], [
            'adjustment_date.after_or_equal'        => 'Tanggal penyesuaian sudah terkunci oleh stock opname '
                . $lockedUntil?->format('d/m/Y') . '. Pakai tanggal hari ini untuk koreksi.',
            'note.required'                         => 'Catatan wajib diisi.',
            'evidence_image.image'                  => 'Foto bukti harus berupa gambar.',
            'evidence_image.max'                    => 'Foto bukti maksimal 2 MB.',
            'lines.required'                        => 'Minimal harus ada 1 barang.',
            'lines.min'                             => 'Minimal harus ada 1 barang.',
            'lines.*.item_id.required'              => 'Pilih barang pada setiap baris.',
            'lines.*.adjustment_reason_id.required' => 'Pilih alasan pada setiap baris.',
            'lines.*.quantity.required'             => 'Isi jumlah pada setiap baris.',
            'lines.*.quantity.decimal'              => 'Jumlah maksimal 2 angka di belakang koma.',
            'lines.*.quantity.gt'                   => 'Jumlah harus lebih dari 0.',
        ], [
            'adjustment_date'              => 'tanggal',
            'note'                         => 'catatan',
            'evidence_image'               => 'foto bukti',
            'lines.*.item_id'              => 'barang',
            'lines.*.adjustment_reason_id' => 'alasan',
            'lines.*.quantity'             => 'jumlah',
        ]);

        // Barang nonaktif tidak boleh disesuaikan lagi
        $inactive = Item::whereIn('id', collect($data['lines'])->pluck('item_id'))->where('is_active', false)->first();
        if ($inactive) {
            return back()->withInput()->with('error', "Barang {$inactive->name} sudah dinonaktifkan.");
        }

        // Simpan foto dulu, ke kelas transaksi cukup path-nya
        $evidencePath = null;
        if ($request->hasFile('evidence_image')) {
            $evidencePath = $request->file('evidence_image')->store('evidence', 'public');
        }
        $data['evidence_image'] = $evidencePath;

        try {
            $adjustment = StockTransactionFactory::make('adjustment', $request->user(), $data)->process();
        } catch (InsufficientStockException | InvalidArgumentException $e) {
            // transaksi gagal, foto yang terlanjur diupload dihapus
            if ($evidencePath) {
                Storage::disk('public')->delete($evidencePath);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('adjustments.show', $adjustment)
            ->with('success', 'Penyesuaian stok tersimpan.');
    }

    public function show(StockAdjustment $adjustment)
    {
        $adjustment->load(['user', 'items.item', 'items.adjustmentReason']);

        return view('adjustments.show', compact('adjustment'));
    }

    // Hapus penyesuaian (khusus master), stoknya dikembalikan lewat StockReversal
    public function destroy(Request $request, StockAdjustment $adjustment)
    {
        $adjustment->load('items.adjustmentReason');

        // Tiap baris dibalik: yang tadinya menambah jadi minus, dan sebaliknya
        // Mulai dari baris terakhir, kayak undo
        $changes = $adjustment->items->reverse()->map(fn ($line) => [
            'item_id' => $line->item_id,
            'delta'   => $line->adjustmentReason->direction === 'in' ? -$line->quantity : $line->quantity,
        ])->values()->all();

        try {
            // BR-19: sudah terkunci opname, tidak bisa dihapus
            PeriodLock::ensureOpen($adjustment->adjustment_date, 'Penyesuaian');

            // Balik stok + hapus dokumen dalam satu transaksi
            DB::transaction(function () use ($request, $adjustment, $changes) {
                StockReversal::run($request->user(), $adjustment->code, $changes);

                $adjustment->items()->delete();   // baris dulu, kalau tidak ketahan foreign key
                $adjustment->delete();
            });
        } catch (InsufficientStockException $e) {
            return back()->with('error', 'Penyesuaian tidak bisa dihapus karena stok barangnya sudah terpakai. ' . $e->getMessage());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Foto dihapus setelah datanya beneran terhapus
        if ($adjustment->evidence_image) {
            Storage::disk('public')->delete($adjustment->evidence_image);
        }

        return redirect()->route('adjustments.index')
            ->with('success', "Penyesuaian {$adjustment->code} berhasil dihapus. Stok sudah dikembalikan.");
    }
}
