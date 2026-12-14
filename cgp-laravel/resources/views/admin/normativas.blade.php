@extends('layouts.web')

@section('titulo', 'Base Normativa')

@section('contenido')
@php
  $puedeEscribir = auth()->user()->puede('CMS', 'write');
  $total = $items->count();
  $totalPdf = $items->where('es_pdf', true)->count();
  $totalEnlaces = $total - $totalPdf;
@endphp

<div class="module-band anim-enter">
  <div class="module-band-main">
    <div class="module-eyebrow">Marco Jurídico · Portal Web</div>
    <p class="module-band-desc">Leyes, reglamentos, normas y ordenanzas publicadas en la sección «Base Normativa» del portal institucional.</p>
  </div>
  <div class="module-band-side">
    <div class="module-metrics">
      <div class="module-metric">
        <div class="module-metric-val">{{ $total }}</div>
        <div class="module-metric-lbl">Total</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-blue"><span class="module-dot blue"></span>{{ $totalPdf }}</div>
        <div class="module-metric-lbl">Documentos PDF</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-success"><span class="module-dot success"></span>{{ $totalEnlaces }}</div>
        <div class="module-metric-lbl">Enlaces web</div>
      </div>
    </div>
  </div>
</div>

@if ($puedeEscribir)
<div class="card border-0 shadow-sm mb-4 anim-enter anim-delay-1">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Nueva normativa</span>
    <span class="badge bg-light">PDF máx. 20 MB o enlace oficial</span>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('admin.normativas.store') }}" enctype="multipart/form-data" class="row g-3" id="norm-form">
      @csrf
      <div class="col-md-7">
        <label class="form-label">Título de la ley, norma u ordenanza</label>
        <input type="text" name="title" class="form-control" maxlength="250" placeholder="Ej.: Ley Orgánica de Contraloría Social" value="{{ old('title') }}" required>
      </div>
      <div class="col-md-5">
        <label class="form-label">Gaceta Oficial o referencia</label>
        <input type="text" name="gazette" id="norm-gazette" class="form-control" maxlength="120" placeholder="Ej.: Ext. 6.748 (9/6/2023) o Municipio Páez" value="{{ old('gazette') }}" required>
        <div class="d-flex flex-wrap gap-1 mt-2">
          @foreach (['G.O. N° ', 'Ext. ', 'Municipio Páez', 'Ordenanza Municipal'] as $sug)
            <button type="button" class="filter-pill py-0 px-2" style="font-size:.7rem;" data-fill-gazette="{{ $sug }}">{{ $sug }}</button>
          @endforeach
        </div>
      </div>

      <div class="col-12">
        <label class="form-label">Origen del documento</label>
        <div class="d-flex gap-3 flex-wrap">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="source_type" id="src-pdf" value="pdf" @checked(old('source_type', 'pdf') === 'pdf')>
            <label class="form-check-label fw-semibold" for="src-pdf"><i class="fa-solid fa-file-pdf text-danger me-1"></i> Subir archivo PDF</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="source_type" id="src-url" value="url" @checked(old('source_type') === 'url')>
            <label class="form-check-label fw-semibold" for="src-url"><i class="fa-solid fa-link text-primary me-1"></i> Enlace externo (URL oficial)</label>
          </div>
        </div>
      </div>

      <div class="col-12" id="wrap-src-pdf">
        <div class="upload-dropzone" id="dz-norm-pdf">
          <input type="file" name="pdf" id="in-norm-pdf" accept="application/pdf">
          <div class="upload-dz-icon"><i class="fa-solid fa-file-pdf"></i></div>
          <div class="fw-semibold small text-primary-cgp" id="dz-norm-pdf-title">Arrastra el PDF de la normativa aquí o haz clic para seleccionar</div>
          <div class="small text-muted mt-1" id="dz-norm-pdf-meta">Formato .pdf · hasta 20 MB</div>
        </div>
      </div>

      <div class="col-12" id="wrap-src-url" hidden>
        <label class="form-label">URL del documento o página oficial</label>
        <input type="url" name="external_url" id="in-norm-url" class="form-control" maxlength="500" placeholder="https://..." value="{{ old('external_url') }}">
      </div>

      <div class="col-12 d-flex justify-content-end">
        <button class="btn btn-cgp fw-bold"><i class="fa-solid fa-upload me-1"></i> Publicar normativa</button>
      </div>
    </form>
  </div>
</div>
@endif

<div class="card border-0 shadow-sm overflow-hidden anim-enter anim-delay-2" data-filter-root data-page-size="10">
  @if ($total > 0)
    <div class="filter-toolbar">
      <div class="filter-pills">
        <button type="button" class="filter-pill active" data-filter-btn data-filter-group="kind" data-filter-value="all">Todas <span class="pill-count">{{ $total }}</span></button>
        <button type="button" class="filter-pill" data-filter-btn data-filter-group="kind" data-filter-value="pdf">PDF <span class="pill-count">{{ $totalPdf }}</span></button>
        <button type="button" class="filter-pill" data-filter-btn data-filter-group="kind" data-filter-value="web">Enlace web <span class="pill-count">{{ $totalEnlaces }}</span></button>
      </div>

      <div class="d-flex align-items-center gap-2 ms-auto">
        <span class="small text-muted fw-semibold d-none d-md-inline" data-filter-count></span>
        <div class="filter-search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" placeholder="Buscar ley o gaceta…" data-filter-search aria-label="Buscar normativa">
          <button type="button" class="filter-clear-btn" data-filter-clear aria-label="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i></button>
        </div>
      </div>
    </div>
  @endif

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="font-size: .9rem;">
      <thead class="table-light">
        <tr>
          <th class="ps-4">Normativa</th>
          <th>Gaceta / Referencia</th>
          <th>Fuente</th>
          <th>Documento</th>
          <th class="pe-4"></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($items as $i)
          <tr data-filter-row
              data-kind="{{ $i->es_pdf ? 'pdf' : 'web' }}"
              data-search="{{ $i->title }} {{ $i->gazette }}">
            <td class="ps-4 fw-bold text-primary-cgp">{{ $i->title }}</td>
            <td><span class="badge bg-light">{{ $i->gazette }}</span></td>
            <td>
              @if ($i->tipo_fuente === 'pdf_subido')
                <span class="small text-success fw-semibold"><i class="fa-solid fa-cloud-arrow-up me-1"></i>PDF subido</span>
              @elseif ($i->tipo_fuente === 'archivo_portal')
                <span class="small text-primary fw-semibold"><i class="fa-solid fa-file-pdf me-1"></i>PDF institucional</span>
              @else
                <span class="small text-muted fw-semibold"><i class="fa-solid fa-globe me-1"></i>Enlace externo</span>
              @endif
            </td>
            <td>
              <a href="{{ $i->resolved_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid {{ $i->es_pdf ? 'fa-file-pdf text-danger' : 'fa-arrow-up-right-from-square text-primary' }} me-1"></i>
                {{ $i->es_pdf ? 'Ver PDF' : 'Ver página' }}
              </a>
            </td>
            <td class="text-end pe-4 text-nowrap">
              @if ($puedeEscribir)
                <div class="d-inline-flex align-items-center gap-2">
                  <button type="button"
                          class="btn btn-sm btn-outline-secondary"
                          title="Editar"
                          data-edit-normativa
                          data-id="{{ $i->id }}"
                          data-title="{{ $i->title }}"
                          data-gazette="{{ $i->gazette }}"
                          data-url="{{ $i->external_url ?? '' }}"
                          data-has-pdf="{{ $i->pdf_path ? '1' : '0' }}">
                    <i class="fa-solid fa-pen"></i>
                  </button>
                  <form method="POST" action="{{ route('admin.normativas.destroy', $i->id) }}" class="m-0" data-confirm-delete="{{ $i->title }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar normativa"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </div>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted py-5"><i class="fa-solid fa-scale-balanced fs-3 d-block mb-2 opacity-50"></i>Aún no hay normativas registradas.</td></tr>
        @endforelse
        <tr data-filter-empty hidden>
          <td colspan="5" class="text-center text-muted py-5">
            <i class="fa-solid fa-filter-circle-xmark fs-4 d-block mb-2 opacity-50"></i>
            <div class="mb-2">No hay normativas que coincidan con el filtro aplicado.</div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-filter-reset>Mostrar todo</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white border-top py-3 px-4" data-filter-pagination-wrap hidden>
    <nav class="d-flex justify-content-center" aria-label="Paginación de normativas">
      <ul class="pagination pagination-sm mb-0" data-filter-pagination></ul>
    </nav>
  </div>
</div>

@if ($puedeEscribir)
<div class="modal fade" id="modalEditarNormativa" tabindex="-1" aria-labelledby="modalEditarNormativaLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <form method="POST" id="edit-norm-form" enctype="multipart/form-data">
        @csrf
        <div class="modal-header" style="background: var(--primary-color, #0f2340); color: #fff;">
          <h5 class="modal-title fs-6 fw-bold" id="modalEditarNormativaLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Editar normativa</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Título</label>
            <input type="text" name="title" id="edit-norm-title" class="form-control" maxlength="250" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Gaceta Oficial o referencia</label>
            <input type="text" name="gazette" id="edit-norm-gazette" class="form-control" maxlength="120" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Archivo / Enlace</label>
            <select name="source_type" id="edit-norm-source-type" class="form-select">
              <option value="keep">Mantener archivo o enlace actual</option>
              <option value="pdf">Subir nuevo archivo PDF</option>
              <option value="url">Usar enlace externo (URL)</option>
            </select>
          </div>
          <div class="mb-2" id="edit-wrap-pdf" hidden>
            <label class="form-label">Nuevo PDF (máx. 20 MB)</label>
            <input type="file" name="pdf" id="edit-norm-pdf" class="form-control" accept="application/pdf">
          </div>
          <div class="mb-2" id="edit-wrap-url" hidden>
            <label class="form-label">URL del documento</label>
            <input type="url" name="external_url" id="edit-norm-url" class="form-control" maxlength="500" placeholder="https://...">
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-sm btn-cgp fw-bold">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(() => {
  const gazInput = document.getElementById('norm-gazette');
  document.querySelectorAll('[data-fill-gazette]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!gazInput) return;
      gazInput.value = btn.dataset.fillGazette;
      gazInput.focus();
    });
  });

  const srcPdf = document.getElementById('src-pdf');
  const srcUrl = document.getElementById('src-url');
  const wrapPdf = document.getElementById('wrap-src-pdf');
  const wrapUrl = document.getElementById('wrap-src-url');
  const inPdf = document.getElementById('in-norm-pdf');
  const inUrl = document.getElementById('in-norm-url');

  const syncSource = () => {
    if (!srcPdf || !srcUrl) return;
    const isPdf = srcPdf.checked;
    wrapPdf.hidden = !isPdf;
    wrapUrl.hidden = isPdf;
    if (inPdf) inPdf.required = isPdf;
    if (inUrl) inUrl.required = !isPdf;
  };
  if (srcPdf && srcUrl) {
    srcPdf.addEventListener('change', syncSource);
    srcUrl.addEventListener('change', syncSource);
    syncSource();
  }

  const dz = document.getElementById('dz-norm-pdf');
  if (dz && inPdf) {
    const formatBytes = b => b < 1024 * 1024 ? (b / 1024).toFixed(0) + ' KB' : (b / (1024 * 1024)).toFixed(2) + ' MB';
    ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('dragover'); }));
    ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, () => dz.classList.remove('dragover')));
    inPdf.addEventListener('change', () => {
      const f = inPdf.files[0];
      const title = document.getElementById('dz-norm-pdf-title');
      const meta = document.getElementById('dz-norm-pdf-meta');
      if (f) {
        dz.classList.add('has-file');
        title.textContent = f.name;
        meta.textContent = 'PDF seleccionado · ' + formatBytes(f.size);
      } else {
        dz.classList.remove('has-file');
        title.textContent = 'Arrastra el PDF de la normativa aquí o haz clic para seleccionar';
        meta.textContent = 'Formato .pdf · hasta 20 MB';
      }
    });
  }

  document.querySelectorAll('form[data-confirm-delete]').forEach(form => {
    form.addEventListener('submit', e => {
      const t = form.dataset.confirmDelete || 'esta normativa';
      if (!confirm(`¿Eliminar «${t}» de la Base Normativa?`)) {
        e.preventDefault();
      }
    });
  });

  const modalEl = document.getElementById('modalEditarNormativa');
  const editForm = document.getElementById('edit-norm-form');
  const editSrcType = document.getElementById('edit-norm-source-type');
  const editWrapPdf = document.getElementById('edit-wrap-pdf');
  const editWrapUrl = document.getElementById('edit-wrap-url');
  const editInPdf = document.getElementById('edit-norm-pdf');
  const editInUrl = document.getElementById('edit-norm-url');
  const baseAction = @json(route('admin.normativas.index'));

  const syncEditSource = () => {
    if (!editSrcType) return;
    const v = editSrcType.value;
    editWrapPdf.hidden = v !== 'pdf';
    editWrapUrl.hidden = v !== 'url';
    if (editInPdf) editInPdf.required = v === 'pdf';
    if (editInUrl) editInUrl.required = v === 'url';
  };
  if (editSrcType) editSrcType.addEventListener('change', syncEditSource);

  document.querySelectorAll('[data-edit-normativa]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!modalEl || !editForm) return;
      editForm.action = `${baseAction}/${btn.dataset.id}`;
      document.getElementById('edit-norm-title').value = btn.dataset.title || '';
      document.getElementById('edit-norm-gazette').value = btn.dataset.gazette || '';
      const rawUrl = btn.dataset.url || '';
      editInUrl.value = rawUrl.startsWith('http') ? rawUrl : '';
      editInPdf.value = '';
      editSrcType.value = 'keep';
      syncEditSource();
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });
  });
})();
</script>
@endpush
