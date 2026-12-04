<?php

namespace App\Http\Controllers;

use App\Models\AdjustmentReason;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdjustmentReasonController extends Controller
{
    public function index(Request $request)
    {
        $reasons = AdjustmentReason::query()
            ->withCount('stockAdjustmentItems')   // jumlah baris penyesuaian yang memakai alasan ini
            ->when($request->input('q'), function ($query, $q) {
                $query->where('name', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('adjustment-reasons.index', compact('reasons'));
    }

    public function create()
    {
        return view('adjustment-reasons.create');
    }

    public function store(Request $request)
    {
        AdjustmentReason::create($this->validated($request));

        return redirect()->route('adjustment-reasons.index')
            ->with('success', 'Alasan penyesuaian berhasil ditambahkan.');
    }

    public function edit(AdjustmentReason $adjustmentReason)
    {
        return view('adjustment-reasons.edit', ['reason' => $adjustmentReason]);
    }

    public function update(Request $request, AdjustmentReason $adjustmentReason)
    {
        $data = $this->validated($request, $adjustmentReason);

        // Arah stok alasan yang sudah dipakai tidak boleh berubah, supaya riwayat penyesuaian tetap benar
        if ($data['direction'] !== $adjustmentReason->direction && $this->isUsed($adjustmentReason)) {
            return back()->withInput()
                ->with('error', 'Arah stok tidak bisa diubah karena alasan ini sudah dipakai pada penyesuaian.');
        }

        $adjustmentReason->update($data);

        return redirect()->route('adjustment-reasons.index')
            ->with('success', 'Alasan penyesuaian berhasil diperbarui.');
    }

    public function destroy(AdjustmentReason $adjustmentReason)
    {
        if ($this->isUsed($adjustmentReason)) {
            return back()->with('error', 'Alasan tidak bisa dihapus karena sudah dipakai pada penyesuaian stok.');
        }

        $adjustmentReason->delete();

        return redirect()->route('adjustment-reasons.index')
            ->with('success', 'Alasan penyesuaian berhasil dihapus.');
    }

    private function isUsed(AdjustmentReason $reason): bool
    {
        return $reason->stockAdjustmentItems()->exists();
    }

    // Aturan validasi dipakai bersama oleh store() dan update()
    private function validated(Request $request, ?AdjustmentReason $reason = null): array
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100', Rule::unique('adjustment_reasons', 'name')->ignore($reason?->id)],
            'direction' => 'required|in:in,out',
        ], [
            'name.unique'        => 'Nama alasan sudah dipakai.',
            'direction.required' => 'Pilih arah stok.',
            'direction.in'       => 'Arah stok tidak valid.',
        ], [
            'name'      => 'nama alasan',
            'direction' => 'arah stok',
        ]);

        // Checkbox yang tidak dicentang tidak terkirim, jadi dibaca sebagai false
        $data['is_loss'] = $request->boolean('is_loss');

        return $data;
    }
}
