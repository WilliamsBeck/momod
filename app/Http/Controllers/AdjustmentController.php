<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\AdjustmentReason;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Services\Stock\StockTransactionFactory;
use Illuminate\Http\Request;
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
            ->with(['adjustmentReason', 'user'])
            ->withCount('items')
            ->when($request->input('date_from'), function ($query, $date) {
                $query->whereDate('adjustment_date', '>=', $date);
            })
            ->when($request->input('date_to'), function ($query, $date) {
                $query->whereDate('adjustment_date', '<=', $date);
            })
            ->when($request->input('reason'), function ($query, $reasonId) {
                $query->where('adjustment_reason_id', $reasonId);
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
            'items'   => Item::orderBy('name')->get(['id', 'code', 'name', 'unit', 'stock']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'adjustment_reason_id' => 'required|exists:adjustment_reasons,id',
            'note'                 => 'required|string',
            'evidence_image'       => 'nullable|image|max:2048',
            'lines'                => 'required|array|min:1',
            'lines.*.item_id'      => 'required|distinct|exists:items,id',
            'lines.*.quantity'     => 'required|numeric|decimal:0,2|gt:0|max:9999999999',
        ], [
            'adjustment_reason_id.required' => 'Pilih alasan penyesuaian.',
            'note.required'                 => 'Catatan wajib diisi.',
            'evidence_image.image'          => 'Foto bukti harus berupa gambar.',
            'evidence_image.max'            => 'Foto bukti maksimal 2 MB.',
            'lines.required'                => 'Minimal harus ada 1 barang.',
            'lines.min'                     => 'Minimal harus ada 1 barang.',
            'lines.*.item_id.required'      => 'Pilih barang pada setiap baris.',
            'lines.*.item_id.distinct'      => 'Barang yang sama tidak boleh dipilih dua kali.',
            'lines.*.quantity.required'     => 'Isi jumlah pada setiap baris.',
            'lines.*.quantity.decimal'      => 'Jumlah maksimal 2 angka di belakang koma.',
            'lines.*.quantity.gt'           => 'Jumlah harus lebih dari 0.',
        ], [
            'adjustment_reason_id' => 'alasan',
            'note'                 => 'catatan',
            'evidence_image'       => 'foto bukti',
            'lines.*.item_id'      => 'barang',
            'lines.*.quantity'     => 'jumlah',
        ]);

        // Foto bukti disimpan dulu, yang dikirim ke kelas transaksi hanya lokasi filenya
        $evidencePath = null;
        if ($request->hasFile('evidence_image')) {
            $evidencePath = $request->file('evidence_image')->store('evidence', 'public');
        }
        $data['evidence_image'] = $evidencePath;

        try {
            $adjustment = StockTransactionFactory::make('adjustment', $request->user(), $data)->process();
        } catch (InsufficientStockException | InvalidArgumentException $e) {
            // Transaksi gagal, jadi foto yang sudah terunggah dihapus lagi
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
        $adjustment->load(['adjustmentReason', 'user', 'items.item']);

        return view('adjustments.show', compact('adjustment'));
    }
}
