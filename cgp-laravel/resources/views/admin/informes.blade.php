@extends('layouts.web')

@section('titulo', 'Informes')

@push('estilos')
<style>
  .inf-file-actions {
    display: inline-flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 6px;
  }
  .inf-file-actions .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    white-space: nowrap;
    min-width: 84px;
    padding: 5px 10px;
  }
  .inf-row-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    flex-wrap: nowrap;
  }
  @media (max-width: 1199.98px) {
    .inf-file-actions {
      flex-direction: column;
      align-items: stretch;
      width: 100%;
      max-width: 118px;
    }
    .inf-file-actions .btn {
      width: 100%;
    }
  }
  @media (max-width: 767.98px) {
    .inf-table thead {
      display: none;
    }
    .inf-table,
    .inf-table tbody,
    .inf-table tr[data-filter-row],
    .inf-table tr[data-filter-row] > td {
      display: block;
      width: 100%;
    }
    .inf-table tr[data-filter-row] {
      padding: 14px 16px;
      border-bottom: 1px solid var(--border);
    }
    .inf-table tr[data-filter-row]:last-child {
      border-bottom: none;
    }
    .inf-table tr[data-filter-row] > td {
      padding: 4px 0 !important;
      border: 0 !important;
      text-align: left !important;
    }
    .inf-table tr[data-filter-row] > td[data-col-label]::before {
      content: attr(data-col-label);
      display: block;
      font-family: var(--font-head);
      font-size: .65rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .08em;
      color: var(--ink-faint);
      margin-bottom: 2px;
    }
    .inf-file-actions {
      flex-direction: row;
      flex-wrap: wrap;
      max-width: none;
      width: 100%;
      gap: 8px;
      margin-top: 4px;
    }
    .inf-file-actions .btn {
      flex: 1 1 120px;
      padding: 7px 12px;
    }
    .inf-row-actions {
      display: flex;
      width: 100%;
      justify-content: flex-end;
      gap: 8px;
      margin-top: 8px;
      padding-top: 10px;
      border-top: 1px dashed var(--border);
    }
    .inf-row-actions .btn {
      padding: 6px 12px;
    }
    .inline-preview-row td {
      display: block;
      width: 100%;
      padding: 12px 16px !important;
    }
  }
</style>
@endpush

@section('contenido')
@php
  $puedeEscribir = auth()->user()->puede('CMS', 'write');
  $puedeEliminar = $puedeEscribir || auth()->user()->puede('CMS', 'delete');
  $totalInformes = $items->count();
  $totalEscolar = $items->where('section', 'escolar')->count();
  $totalGestion = $items->where('section', 'gestion')->count();
  $totalActiva = $items->where('section', 'activa')->count();
@endphp

<div class="module-band anim-enter">
  <div class="module-band-main">
    <div class="module-eyebrow"> Transparencia · Rendición de Cuentas</div>
    <p class="module-band-desc">Informes oficiales publicados en las secciones de Sistema Educativo, Organizaciones e Instancias del Poder Popular (O.I.P.P) y Administración Activa (A.A) del portal institucional.</p>
  </div>
  <div class="module-band-side">
    <div class="module-metrics">
      <div class="module-metric">
        <div class="module-metric-val">{{ $totalInformes }}</div>
        <div class="module-metric-lbl">Total</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-blue"><span class="module-dot blue"></span>{{ $totalEscolar }}</div>
        <div class="module-metric-lbl">S. Educativo</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-success"><span class="module-dot success"></span>{{ $totalGestion }}</div>
        <div class="module-metric-lbl">O.I.P.P</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-accent"><span class="module-dot accent"></span>{{ $totalActiva }}</div>
        <div class="module-metric-lbl">A. Activa</div>
      </div>
    </div>
  </div>
</div>

@if ($puedeEscribir)
<div class="card border-0 shadow-sm mb-4 anim-enter anim-delay-1">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Nuevo informe</span>
    <span class="badge bg-light">PDF máx. 20 MB</span>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('admin.informes.store') }}" enctype="multipart/form-data" class="row g-3" id="inf-form">
      @csrf
      <div class="col-md-3">
        <label class="form-label">Sección</label>
        <select name="section" class="form-select" required>
          @foreach ($S as $k => $v) <option value="{{ $k }}" @selected(old('section') === $k)>{{ $v }}</option> @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Período</label>
        <select name="period" class="form-select" required>
          @foreach ($P as $k => $v) <option value="{{ $k }}" @selected(old('period') === $k)>{{ $v }}</option> @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Año</label>
        <input type="number" name="year" class="form-control" min="2000" max="2100" value="{{ old('year', now()->year) }}" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Nombre del período</label>
        <input type="text" name="label" id="inf-label" class="form-control" maxlength="60" placeholder="Ej.: Enero, I Trimestre, Año Completo" value="{{ old('label') }}" required>
        <div class="d-flex flex-wrap gap-1 mt-2">
          @foreach (['Enero', 'I Trimestre', 'II Trimestre', 'I Semestre', 'Año Completo'] as $sug)
            <button type="button" class="filter-pill py-0 px-2" style="font-size:.7rem;" data-fill-label="{{ $sug }}">{{ $sug }}</button>
          @endforeach
        </div>
      </div>

      <div class="col-md-6">
        <label class="form-label">Informe (PDF, máx. 20 MB)</label>
        <div class="upload-dropzone" id="dz-pdf">
          <input type="file" name="pdf" id="in-pdf" accept="application/pdf" required>
          <div class="upload-dz-icon"><i class="fa-solid fa-file-pdf"></i></div>
          <div class="fw-semibold small text-primary-cgp" id="dz-pdf-title">Arrastra el PDF aquí o haz clic para seleccionar</div>
          <div class="small text-muted mt-1" id="dz-pdf-meta">Formato .pdf · hasta 20 MB</div>
        </div>
      </div>
      <div class="col-md-6">
        <label class="form-label">Imagen de vista previa (opcional)</label>
        <div class="upload-dropzone" id="dz-img">
          <input type="file" name="imagen" id="in-img" accept="image/jpeg,image/png,image/webp">
          <div id="dz-img-empty">
            <div class="upload-dz-icon"><i class="fa-regular fa-image"></i></div>
            <div class="fw-semibold small text-primary-cgp">Arrastra una portada o haz clic para elegir</div>
            <div class="small text-muted mt-1">JPG, PNG o WebP · máx. 4 MB</div>
          </div>
          <div id="dz-img-preview-wrap" class="d-none align-items-center justify-content-center gap-3">
            <img id="dz-img-preview" class="upload-dz-preview" src="" alt="Vista previa">
            <div class="text-start">
              <div class="fw-semibold small text-primary-cgp" id="dz-img-name"></div>
              <div class="small text-muted" id="dz-img-size"></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 d-flex justify-content-end">
        <button class="btn btn-cgp fw-bold"> Publicar informe</button>
      </div>
    </form>
  </div>
</div>
@endif

<div class="card border-0 shadow-sm overflow-hidden anim-enter anim-delay-2" data-filter-root>
  @if ($totalInformes > 0)
    <div class="filter-toolbar">
      <div class="filter-pills">
        <button type="button" class="filter-pill active" data-filter-btn data-filter-group="section" data-filter-value="all">Todas <span class="pill-count">{{ $totalInformes }}</span></button>
        <button type="button" class="filter-pill" data-filter-btn data-filter-group="section" data-filter-value="escolar">Sistema Educativo <span class="pill-count">{{ $totalEscolar }}</span></button>
        <button type="button" class="filter-pill" data-filter-btn data-filter-group="section" data-filter-value="gestion">Organizaciones e Instancias del Poder Popular (O.I.P.P) <span class="pill-count">{{ $totalGestion }}</span></button>
        <button type="button" class="filter-pill" data-filter-btn data-filter-group="section" data-filter-value="activa">Administración Activa (A.A) <span class="pill-count">{{ $totalActiva }}</span></button>
      </div>

      <div class="d-flex align-items-center gap-2 ms-auto">
        <span class="small text-muted fw-semibold d-none d-md-inline" data-filter-count></span>
        <div class="filter-search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" placeholder="Buscar año o período…" data-filter-search aria-label="Buscar informe">
          <button type="button" class="filter-clear-btn" data-filter-clear aria-label="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i></button>
        </div>
      </div>
    </div>
  @endif

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 inf-table" style="font-size: .9rem;">
      <thead class="table-light"><tr><th class="ps-4">Sección</th><th>Período</th><th>Año</th><th>Nombre del período</th><th>Archivos</th><th class="text-end pe-4">Acciones</th></tr></thead>
      <tbody>
        @forelse ($items as $i)
          <tr data-filter-row
              data-section="{{ $i->section }}"
              data-search="{{ $S[$i->section] }} {{ $P[$i->period] }} {{ $i->year }} {{ $i->label }}">
            <td class="ps-4 fw-bold text-primary-cgp" data-col-label="Sección">
              @php
                $icono = match ($i->section) {
                    'escolar' => 'fa-school text-primary',
                    'gestion' => 'fa-people-group text-success',
                    'activa' => 'fa-building-columns text-danger',
                    default => 'fa-file-pdf text-secondary',
                };
              @endphp
              <span class="d-inline-flex align-items-center gap-2">
                <i class="fa-solid {{ $icono }}"></i>
                {{ $S[$i->section] ?? $i->section }}
              </span>
            </td>
            <td data-col-label="Período"><span class="badge bg-light">{{ $P[$i->period] }}</span></td>
            <td class="fw-semibold" data-col-label="Año">{{ $i->year }}</td>
            <td data-col-label="Nombre del período">{{ $i->label }}</td>
            <td data-col-label="Archivos">
              <div class="inf-file-actions">
                <a href="{{ route('media.informe', $i->pdf_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                  <i class="fa-solid fa-file-pdf text-danger"></i><span>PDF</span>
                </a>
                @if ($i->image_path)
                  <button type="button" class="btn btn-sm btn-outline-secondary" data-inline-img="{{ $i->id }}" aria-expanded="false">
                    <i class="fa-regular fa-image text-primary"></i><span>Portada</span>
                  </button>
                @endif
              </div>
            </td>
            <td class="text-end pe-4 text-nowrap">
              @if ($puedeEscribir || $puedeEliminar)
                <div class="inf-row-actions">
                  @if ($puedeEscribir)
                    <button type="button"
                            class="btn btn-sm btn-outline-secondary"
                            title="Editar informe"
                            aria-label="Editar informe"
                            data-edit-informe
                            data-id="{{ $i->id }}"
                            data-section="{{ $i->section }}"
                            data-period="{{ $i->period }}"
                            data-year="{{ $i->year }}"
                            data-label="{{ $i->label }}"
                            data-has-img="{{ $i->image_path ? '1' : '0' }}"
                            data-img-url="{{ $i->image_path ? route('media.informe', $i->image_path) : '' }}">
                      <i class="fa-solid fa-pen"></i>
                    </button>
                  @endif
                  @if ($puedeEliminar)
                    <form method="POST" action="{{ route('admin.informes.destroy', $i->id) }}" class="m-0" data-confirm-delete="{{ $S[$i->section] ?? $i->section }} · {{ $i->label }} ({{ $i->year }})">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar informe" aria-label="Eliminar informe"><i class="fa-solid fa-trash"></i></button>
                    </form>
                  @endif
                </div>
              @endif
            </td>
          </tr>
          @if ($i->image_path)
            <tr class="inline-preview-row" id="inline-preview-{{ $i->id }}" hidden>
              <td colspan="6">
                <div class="inline-preview-card">
                  <img src="{{ route('media.informe', $i->image_path) }}" alt="Portada {{ $i->label }}" loading="lazy">
                  <div class="flex-grow-1">
                    <div class="small fw-bold text-primary-cgp">{{ $S[$i->section] }} · {{ $i->label }} ({{ $i->year }})</div>
                    <div class="small text-muted mb-2">Imagen de vista previa publicada junto al informe en el portal.</div>
                    <a href="{{ route('media.informe', $i->image_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary me-2"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Abrir imagen</a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-close-inline="{{ $i->id }}">Ocultar</button>
                  </div>
                </div>
              </td>
            </tr>
          @endif
        @empty
          <tr><td colspan="6" class="text-center text-muted py-5"><i class="fa-regular fa-folder-open fs-3 d-block mb-2 opacity-50"></i>Aún no hay informes.</td></tr>
        @endforelse
        <tr data-filter-empty hidden>
          <td colspan="6" class="text-center text-muted py-5">
            <i class="fa-solid fa-filter-circle-xmark fs-4 d-block mb-2 opacity-50"></i>
            <div class="mb-2">No hay informes que coincidan con el filtro aplicado.</div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-filter-reset>Mostrar todo</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

@if ($puedeEscribir)
<div class="modal fade" id="modalEditarInforme" tabindex="-1" aria-labelledby="modalEditarInformeLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg">
      <form method="POST" id="edit-inf-form" enctype="multipart/form-data">
        @csrf
        <div class="modal-header" style="background: var(--primary-color, #0f2340); color: #fff;">
          <h5 class="modal-title fs-6 fw-bold" id="modalEditarInformeLabel">Editar informe</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Sección</label>
              <select name="section" id="edit-inf-section" class="form-select" required>
                @foreach ($S as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Período</label>
              <select name="period" id="edit-inf-period" class="form-select" required>
                @foreach ($P as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Año</label>
              <input type="number" name="year" id="edit-inf-year" class="form-control" min="2000" max="2100" required>
            </div>
            <div class="col-12">
              <label class="form-label">Nombre del período</label>
              <input type="text" name="label" id="edit-inf-label" class="form-control" maxlength="60" required>
              <div class="d-flex flex-wrap gap-1 mt-2">
                @foreach (['Enero', 'I Trimestre', 'II Trimestre', 'I Semestre', 'Año Completo'] as $sug)
                  <button type="button" class="filter-pill py-0 px-2" style="font-size:.7rem;" data-fill-edit-label="{{ $sug }}">{{ $sug }}</button>
                @endforeach
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Reemplazar archivo PDF (opcional)</label>
              <input type="file" name="pdf" id="edit-inf-pdf" class="form-control" accept="application/pdf">
              <div class="form-text">Máx. 20 MB. Déjelo vacío para conservar el PDF actual.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Nueva imagen de vista previa (opcional)</label>
              <input type="file" name="imagen" id="edit-inf-img" class="form-control" accept="image/jpeg,image/png,image/webp">
              <div class="form-text">JPG, PNG o WebP · máx. 4 MB.</div>
            </div>
            <div class="col-12" id="edit-inf-img-current" hidden>
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 p-2 rounded border bg-light">
                <div class="d-flex align-items-center gap-3">
                  <img id="edit-inf-img-thumb" src="" alt="Portada actual" style="height:54px; width:54px; object-fit:cover; border-radius:6px; border:1px solid #cbd5e1;">
                  <div>
                    <div class="small fw-semibold text-primary-cgp">Imagen de portada actual</div>
                    <div class="small text-muted">Se conservará si no sube una nueva ni marca quitarla.</div>
                  </div>
                </div>
                <div class="form-check m-0">
                  <input class="form-check-input" type="checkbox" name="quitar_imagen" value="1" id="edit-inf-remove-img">
                  <label class="form-check-label small text-danger fw-semibold" for="edit-inf-remove-img">Quitar portada actual</label>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-sm btn-cgp fw-bold"> Guardar cambios</button>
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
  const labelInput = document.getElementById('inf-label');
  document.querySelectorAll('[data-fill-label]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!labelInput) return;
      labelInput.value = btn.dataset.fillLabel;
      labelInput.focus();
    });
  });

  const formatBytes = b => b < 1024 * 1024 ? (b / 1024).toFixed(0) + ' KB' : (b / (1024 * 1024)).toFixed(2) + ' MB';

  const setupDropzone = (dzId, inputId, onFile) => {
    const dz = document.getElementById(dzId);
    const input = document.getElementById(inputId);
    if (!dz || !input) return;
    ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('dragover'); }));
    ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, () => dz.classList.remove('dragover')));
    input.addEventListener('change', () => onFile(input.files[0] || null, dz));
  };

  setupDropzone('dz-pdf', 'in-pdf', (file, dz) => {
    const title = document.getElementById('dz-pdf-title');
    const meta = document.getElementById('dz-pdf-meta');
    if (file) {
      dz.classList.add('has-file');
      title.textContent = file.name;
      meta.textContent = 'PDF seleccionado · ' + formatBytes(file.size);
    } else {
      dz.classList.remove('has-file');
      title.textContent = 'Arrastra el PDF aquí o haz clic para seleccionar';
      meta.textContent = 'Formato .pdf · hasta 20 MB';
    }
  });

  setupDropzone('dz-img', 'in-img', (file, dz) => {
    const empty = document.getElementById('dz-img-empty');
    const wrap = document.getElementById('dz-img-preview-wrap');
    const preview = document.getElementById('dz-img-preview');
    if (file) {
      dz.classList.add('has-file');
      empty.hidden = true;
      wrap.classList.remove('d-none');
      wrap.classList.add('d-flex');
      document.getElementById('dz-img-name').textContent = file.name;
      document.getElementById('dz-img-size').textContent = formatBytes(file.size);
      const reader = new FileReader();
      reader.onload = e => { preview.src = e.target.result; };
      reader.readAsDataURL(file);
    } else {
      dz.classList.remove('has-file');
      empty.hidden = false;
      wrap.classList.add('d-none');
      wrap.classList.remove('d-flex');
      preview.removeAttribute('src');
    }
  });

  document.querySelectorAll('[data-inline-img]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.inlineImg;
      const row = document.getElementById(`inline-preview-${id}`);
      if (!row) return;
      const abrir = row.hidden;
      document.querySelectorAll('.inline-preview-row').forEach(r => { r.hidden = true; });
      document.querySelectorAll('[data-inline-img]').forEach(b => b.setAttribute('aria-expanded', 'false'));
      row.hidden = !abrir;
      btn.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    });
  });

  document.querySelectorAll('[data-close-inline]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.closeInline;
      const row = document.getElementById(`inline-preview-${id}`);
      if (row) row.hidden = true;
      document.querySelector(`[data-inline-img="${id}"]`)?.setAttribute('aria-expanded', 'false');
    });
  });

  document.querySelectorAll('form[data-confirm-delete]').forEach(form => {
    form.addEventListener('submit', e => {
      const t = form.dataset.confirmDelete || 'este informe';
      if (!confirm(`¿Eliminar el informe «${t}»?`)) {
        e.preventDefault();
      }
    });
  });

  const editLabelInput = document.getElementById('edit-inf-label');
  document.querySelectorAll('[data-fill-edit-label]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!editLabelInput) return;
      editLabelInput.value = btn.dataset.fillEditLabel;
      editLabelInput.focus();
    });
  });

  const modalEl = document.getElementById('modalEditarInforme');
  const editForm = document.getElementById('edit-inf-form');
  const editImgWrap = document.getElementById('edit-inf-img-current');
  const editImgThumb = document.getElementById('edit-inf-img-thumb');
  const editRemoveImg = document.getElementById('edit-inf-remove-img');
  const editInPdf = document.getElementById('edit-inf-pdf');
  const editInImg = document.getElementById('edit-inf-img');
  const baseAction = @json(route('admin.informes.index'));

  if (editInImg && editRemoveImg) {
    editInImg.addEventListener('change', () => {
      if (editInImg.files.length > 0) editRemoveImg.checked = false;
    });
  }

  document.querySelectorAll('[data-edit-informe]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!modalEl || !editForm) return;
      editForm.action = `${baseAction}/${btn.dataset.id}`;
      document.getElementById('edit-inf-section').value = btn.dataset.section || 'escolar';
      document.getElementById('edit-inf-period').value = btn.dataset.period || 'mensual';
      document.getElementById('edit-inf-year').value = btn.dataset.year || new Date().getFullYear();
      if (editLabelInput) editLabelInput.value = btn.dataset.label || '';
      if (editInPdf) editInPdf.value = '';
      if (editInImg) editInImg.value = '';
      if (editRemoveImg) editRemoveImg.checked = false;

      const hasImg = btn.dataset.hasImg === '1' && btn.dataset.imgUrl;
      if (editImgWrap && editImgThumb) {
        editImgWrap.hidden = !hasImg;
        editImgThumb.src = hasImg ? btn.dataset.imgUrl : '';
      }
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });
  });
})();
</script>
@endpush
