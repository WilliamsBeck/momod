{{-- Modal konfirmasi pengganti confirm() bawaan browser. Dipasang sekali di layouts/app. --}}
{{-- Form yang perlu konfirmasi cukup diberi atribut data-confirm: --}}
{{--   <form method="POST" ... data-confirm="Hapus data ini?" data-confirm-title="Hapus barang" data-confirm-button="Hapus"> --}}
{{-- data-confirm-variant: danger (bawaan) atau primary. Script-nya ada di layouts/app (bagian "Konfirmasi"). --}}
<div class="modal fade" id="confirm-modal" tabindex="-1" aria-labelledby="confirm-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center p-4">
                <div class="confirm-icon mb-3"><i class="bi bi-exclamation-triangle"></i></div>
                <h2 class="fs-6 fw-semibold mb-2" id="confirm-modal-title">Konfirmasi</h2>
                <p class="text-muted mb-0" id="confirm-modal-message"></p>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="confirm-modal-ok">Ya, lanjutkan</button>
            </div>
        </div>
    </div>
</div>
