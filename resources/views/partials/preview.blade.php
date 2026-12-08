{{-- Modal pratinjau berkas/PDF: dibuka oleh tautan ber-atribut data-preview --}}
<div class="modal" id="preview-modal" aria-hidden="true" role="dialog" aria-label="Pratinjau dokumen">
    <div class="modal-box preview-box">
        <div class="modal-head">
            <span class="card-icon"><x-icon name="eye"/></span>
            <h3 data-preview-title>Pratinjau</h3>
            <div class="preview-actions">
                <a href="#" class="btn btn-ghost btn-sm" target="_blank" rel="noopener" data-preview-newtab data-no-transition><x-icon name="link"/> Tab baru</a>
                <a href="#" class="btn btn-soft btn-sm" data-preview-download data-no-transition><x-icon name="download"/> Unduh</a>
                <button type="button" class="icon-btn" data-modal-close aria-label="Tutup pratinjau"><x-icon name="x"/></button>
            </div>
        </div>
        <div class="preview-frame">
            <div class="preview-loading"><span class="spinner"></span> Memuat pratinjau…</div>
            <iframe title="Pratinjau dokumen" data-preview-frame src="about:blank"></iframe>
        </div>
    </div>
</div>
