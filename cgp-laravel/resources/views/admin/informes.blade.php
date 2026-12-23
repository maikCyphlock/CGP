@extends('layouts.web')

@section('titulo', 'Informes')

@section('contenido')
@php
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

@if (auth()->user()->puede('CMS', 'write'))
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
          <div id="dz-img-preview-wrap" hidden class="d-flex align-items-center justify-content-center gap-3">
            <img id="dz-img-preview" class="upload-dz-preview" src="" alt="Vista previa">
            <div class="text-start">
              <div class="fw-semibold small text-primary-cgp" id="dz-img-name"></div>
              <div class="small text-muted" id="dz-img-size"></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 d-flex justify-content-end">
        <button class="btn btn-cgp fw-bold"><i class="fa-solid fa-upload me-1"></i> Publicar informe</button>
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
    <table class="table table-hover align-middle mb-0" style="font-size: .9rem;">
      <thead class="table-light"><tr><th class="ps-4">Sección</th><th>Período</th><th>Año</th><th>Nombre del período</th><th>Archivos</th><th></th></tr></thead>
      <tbody>
        @forelse ($items as $i)
          <tr data-filter-row
              data-section="{{ $i->section }}"
              data-search="{{ $S[$i->section] }} {{ $P[$i->period] }} {{ $i->year }} {{ $i->label }}">
            <td class="ps-4 fw-bold text-primary-cgp">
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
            <td><span class="badge bg-light">{{ $P[$i->period] }}</span></td>
            <td class="fw-semibold">{{ $i->year }}</td>
            <td>{{ $i->label }}</td>
            <td>
              <a href="{{ route('media.informe', $i->pdf_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary me-1"><i class="fa-solid fa-file-pdf text-danger me-1"></i> PDF</a>
              @if ($i->image_path)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-inline-img="{{ $i->id }}" aria-expanded="false">
                  <i class="fa-regular fa-image text-primary me-1"></i> Portada
                </button>
              @endif
            </td>
            <td class="text-end pe-4">
              @if (auth()->user()->puede('CMS', 'delete'))
                <form method="POST" action="{{ route('admin.informes.destroy', $i->id) }}" onsubmit="return confirm('¿Eliminar este informe?')">
                  @csrf
                  <button class="btn btn-sm btn-outline-danger" title="Eliminar informe"><i class="fa-solid fa-trash"></i></button>
                </form>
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
      wrap.hidden = false;
      document.getElementById('dz-img-name').textContent = file.name;
      document.getElementById('dz-img-size').textContent = formatBytes(file.size);
      const reader = new FileReader();
      reader.onload = e => { preview.src = e.target.result; };
      reader.readAsDataURL(file);
    } else {
      dz.classList.remove('has-file');
      empty.hidden = false;
      wrap.hidden = true;
      preview.src = '';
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
})();
</script>
@endpush
