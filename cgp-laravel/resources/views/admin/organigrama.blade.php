@extends('layouts.web')

@section('titulo', 'Organigrama')

@push('estilos')
<style>
  .org-tree-wrap {
    background: linear-gradient(180deg, #f8fafc 0%, #eef3fb 100%);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 18px 14px;
  }
  .org-tree-row {
    display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; position: relative;
  }
  .org-tree-row + .org-tree-row { margin-top: 14px; padding-top: 14px; border-top: 1px dashed #cbd5e1; }
  .org-node-btn {
    display: flex; align-items: center; justify-content: space-between; gap: 10px; text-align: left;
    min-width: 205px; max-width: 265px; flex: 1 1 205px;
    background: linear-gradient(135deg, #0d1b3e, #1a3a6b);
    color: #fff; border: 2px solid transparent; border-radius: 10px;
    padding: 10px 13px; cursor: pointer; position: relative;
    transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    box-shadow: 0 3px 10px rgba(13,27,62,.12);
  }
  .org-node-btn.superior { background: linear-gradient(135deg, #08122a, #0d1b3e); max-width: 300px; }
  .org-node-btn.control { background: linear-gradient(135deg, #1b4d32, #2f7d52); }
  .org-node-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(13,27,62,.2); }
  .org-node-btn.active {
    border-color: #60a5fa;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, .28), 0 8px 18px rgba(13,27,62,.24);
  }
  .org-node-label {
    font-family: var(--font-head); font-size: .72rem; font-weight: 700;
    letter-spacing: .04em; text-transform: uppercase; line-height: 1.25;
  }
  .org-node-person { font-size: .72rem; opacity: .82; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

  .org-photo-box {
    display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
    background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px;
  }
  .org-photo-preview {
    width: 80px; height: 80px; border-radius: 50%; object-fit: cover; flex: 0 0 80px;
    border: 3px solid #fff; box-shadow: 0 6px 14px rgba(13,27,62,.14); background: #e2e8f0;
  }

  .sub-item-card {
    background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px;
  }
  .sub-photo-preview {
    width: 54px; height: 54px; border-radius: 50%; object-fit: cover; flex: 0 0 54px;
    border: 2px solid #fff; box-shadow: 0 4px 10px rgba(13,27,62,.12); background: #e2e8f0;
  }

  /* Réplica fiel de la tarjeta modal del portal (/organigrama) */
  .portal-modal-preview {
    background: #fff; border: 1px solid var(--border); border-radius: 18px;
    padding: 30px 22px 22px; text-align: center; position: relative;
    box-shadow: 0 14px 30px -10px rgba(13, 27, 62, .16);
  }
  .portal-modal-preview::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 6px;
    background: linear-gradient(90deg, #0f2340, #1a3a6b, #3b9b65);
    border-radius: 18px 18px 0 0;
  }
  .pm-photo-wrap {
    width: 108px; height: 108px; border-radius: 50%; margin: 0 auto 14px;
    overflow: hidden; border: 4px solid #fff; box-shadow: 0 8px 20px rgba(15,35,64,.16);
    background: #e2e8f0;
  }
  .pm-photo-wrap img { width: 100%; height: 100%; object-fit: cover; }
  .pm-cargo {
    display: inline-block; background: rgba(26,58,107,.08); color: #1a3a6b;
    padding: 5px 14px; border-radius: 20px; font-size: .74rem; font-weight: 700;
    letter-spacing: .04em; text-transform: uppercase; margin-bottom: 10px;
  }
  .pm-name { font-family: var(--font-head); font-size: 1.24rem; font-weight: 700; color: #0f2340; margin: 0 0 10px; }
  .pm-desc {
    font-size: .85rem; color: #475569; line-height: 1.6; border-top: 1px solid #e2e8f0;
    padding-top: 12px; margin: 0; text-align: justify !important;
  }
  .pm-subs { margin-top: 16px; padding-top: 14px; border-top: 1px dashed #cbd5e1; text-align: left; display: flex; flex-direction: column; gap: 10px; }
  .pm-sub-item {
    display: flex; align-items: center; gap: 12px; background: #f8fafc;
    border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 12px;
  }
  .pm-sub-item img { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; flex: 0 0 48px; border: 2px solid #fff; box-shadow: 0 3px 8px rgba(0,0,0,.1); background: #e2e8f0; }
  .pm-sub-cargo { font-size: .68rem; font-weight: 700; text-transform: uppercase; color: #1a3a6b; letter-spacing: .04em; }
  .pm-sub-name { font-size: .86rem; font-weight: 700; color: #0f2340; margin: 1px 0 3px; }
  .pm-sub-desc { font-size: .75rem; color: #64748b; line-height: 1.4; margin: 0; }
  .diff-cargo-box {
    background: #fff; border: 1px solid var(--border); border-radius: 10px;
    padding: 10px 12px; margin-top: 8px;
  }
  .diff-field-row { font-size: .77rem; line-height: 1.45; margin-top: 5px; }
  .diff-old { background: #fef2f2; color: #b91c1c; padding: 1px 6px; border-radius: 5px; text-decoration: line-through; display: inline-block; }
  .diff-new { background: #f0fdf4; color: #15803d; padding: 1px 6px; border-radius: 5px; font-weight: 600; display: inline-block; }
</style>
@endpush

@section('contenido')
@php
  $puedeEscribir = auth()->user()->puede('CMS', 'write');
  $nodosCol = collect($nodos);
  $porNivel = $nodosCol->groupBy('nivel', true);
  $primerId = session('org_foco') && $nodosCol->has(session('org_foco'))
    ? session('org_foco')
    : $nodosCol->keys()->first();
@endphp

<div class="module-band">
  <div class="module-band-main">
    <div class="module-eyebrow"> Estructura Organizativa · Portal Web</div>
    <p class="module-band-desc">
      Seleccione cualquier cargo del esquema jerárquico para actualizar su denominación, titular, fotografía, funciones y jefaturas dependientes.
      @if ($registro)
        <span class="d-block small text-muted mt-1">Última edición {{ \Illuminate\Support\Carbon::parse($registro->updated_at)->locale('es')->diffForHumans() }} por <strong>{{ $registro->autor }}</strong>.</span>
      @endif
    </p>
  </div>
  <div class="module-band-side">
    <div class="module-metrics">
      <div class="module-metric">
        <div class="module-metric-val">{{ $nodosCol->count() }}</div>
        <div class="module-metric-lbl">Cargos</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-blue"><span class="module-dot blue"></span>4</div>
        <div class="module-metric-lbl">Niveles</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-success"><span class="module-dot success"></span>{{ $historial->count() }}</div>
        <div class="module-metric-lbl">Cambios</div>
      </div>
    </div>
    <span class="badge bg-warning" id="org-unsaved" hidden><i class="fa-solid fa-circle me-1" style="font-size:.45rem;vertical-align:middle"></i>Cambios sin guardar</span>
    @if ($puedeEscribir)
      <form method="POST" action="{{ route('admin.organigrama.reset') }}" id="org-reset-form" class="m-0">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-secondary"> Restablecer</button>
      </form>
    @endif
    <a href="{{ url('/organigrama') }}" target="_blank" class="btn btn-sm btn-cgp fw-bold"> Ver en el portal</a>
  </div>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span>Esquema jerárquico del portal (Toca cualquier cargo para editarlo)</span>
    <span class="small text-muted fw-normal">4 niveles · Selección rápida</span>
  </div>
  <div class="card-body">
    <div class="org-tree-wrap">
      @foreach ([1, 2, 3, 4] as $nivel)
        <div class="org-tree-row">
          @foreach ($porNivel->get($nivel, collect()) as $n)
            @php($nid = $n['id'])
            <button type="button"
                    class="org-node-btn {{ $n['estilo'] === 'superior' ? 'superior' : ($n['estilo'] === 'control' ? 'control' : '') }} {{ $nid === $primerId ? 'active' : '' }}"
                    data-select-node="{{ $nid }}">
              <div class="min-width-0 flex-grow-1">
                <div class="org-node-label" data-tree-label="{{ $nid }}">{{ $n['etiqueta'] }}</div>
                <div class="org-node-person" data-tree-person="{{ $nid }}">{{ $n['nombre'] }}</div>
              </div>
              <span class="badge bg-light text-dark ms-1" data-tree-subcount="{{ $nid }}" @if (! count($n['subperfiles'])) hidden @endif>+{{ count($n['subperfiles']) }}</span>
            </button>
          @endforeach
        </div>
      @endforeach
    </div>
  </div>
</div>

<form method="POST" action="{{ route('admin.organigrama.update') }}" enctype="multipart/form-data" id="org-form">
  @csrf
  <div id="org-hidden-fields" hidden></div>
  <div id="org-file-bank" hidden></div>

  <fieldset @disabled(! $puedeEscribir)>
  <div class="row g-4" id="org-workspace">
    {{-- Editor único y ligero (cambia al instante al tocar cualquier cargo) --}}
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Editando: <strong id="ed-heading">{{ $nodos[$primerId]['etiqueta'] }}</strong></span>
          <span class="badge bg-light" id="ed-nivel">Nivel {{ $nodos[$primerId]['nivel'] }}</span>
        </div>
        <div class="card-body p-4">
          <div class="mb-4">
            <label class="form-label small fw-semibold">Fotografía del funcionario</label>
            <div class="org-photo-box">
              <img src="{{ $nodos[$primerId]['foto_url'] }}" alt="{{ $nodos[$primerId]['nombre'] }}" class="org-photo-preview" id="ed-main-preview" decoding="async">
              <div class="flex-grow-1">
                <div class="d-flex flex-wrap gap-2 mb-2">
                  <label class="btn btn-sm btn-outline-secondary mb-0" style="cursor:pointer;">
                    <i class="fa-solid fa-camera me-1"></i> Subir nueva foto
                    <span id="ed-file-slot"></span>
                  </label>
                  <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-set-vacant"><i class="fa-solid fa-user-slash me-1"></i> Vacante</button>
                  <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-restore-foto"><i class="fa-solid fa-rotate-left me-1"></i> Original</button>
                </div>
                <div class="small text-muted" id="ed-foto-status">JPG, PNG o WebP · máx. 4 MB</div>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold" for="ed-etiqueta">Etiqueta en el organigrama</label>
              <input type="text" id="ed-etiqueta" class="form-control" maxlength="100" value="{{ $nodos[$primerId]['etiqueta'] }}" required>
              <div class="form-text">Texto visible en el recuadro del esquema.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold" for="ed-nombre">Nombre del funcionario</label>
              <input type="text" id="ed-nombre" class="form-control" maxlength="120" value="{{ $nodos[$primerId]['nombre'] }}" required>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold" for="ed-titulo">Título / Cargo institucional (modal)</label>
            <input type="text" id="ed-titulo" class="form-control" maxlength="150" value="{{ $nodos[$primerId]['titulo'] }}" required>
          </div>

          <div class="mb-4">
            <label class="form-label small fw-semibold" for="ed-desc">Descripción de funciones</label>
            <textarea id="ed-desc" class="form-control" rows="4" maxlength="2000" required>{{ $nodos[$primerId]['desc'] }}</textarea>
          </div>

          <div class="border-top pt-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h6 class="fw-bold text-primary-cgp mb-0">Jefaturas / Subperfiles dependientes</h6>
                <small class="text-muted">Se muestran debajo de la descripción al abrir este cargo en el portal.</small>
              </div>
              @if ($puedeEscribir)
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-add-sub"><i class="fa-solid fa-plus me-1"></i> Agregar</button>
              @endif
            </div>

            <div class="d-flex flex-column gap-3" id="ed-sub-list"></div>
            <div class="text-muted small fst-italic" id="ed-sub-empty" hidden>Esta dirección no tiene subperfiles asignados.</div>
          </div>
        </div>

        @if ($puedeEscribir)
          <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="small text-muted">Al guardar se actualizan todos los cargos editados en el portal público.</span>
            <button type="submit" class="btn btn-cgp fw-bold px-4"><class="fa-solid fa-floppy-disk me-2"></class=>Guardar Organigrama</button>
          </div>
        @endif
      </div>
    </div>

    {{-- Vista previa en vivo del portal --}}
    <div class="col-lg-5">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-semibold small text-muted d-inline-flex align-items-center gap-2">
          <span class="pulse-dot" style="width:7px;height:7px;"></span>
          Así se verá en el portal (/organigrama)
        </span>
      </div>

      <div class="portal-modal-preview mb-4">
        <div class="pm-photo-wrap"><img id="pm-foto" src="{{ $nodos[$primerId]['foto_url'] }}" alt="" decoding="async"></div>
        <div class="pm-cargo" id="pm-titulo">{{ $nodos[$primerId]['titulo'] }}</div>
        <h3 class="pm-name" id="pm-nombre">{{ $nodos[$primerId]['nombre'] }}</h3>
        <p class="pm-desc" id="pm-desc">{{ $nodos[$primerId]['desc'] }}</p>
        <div class="pm-subs" id="pm-subs" hidden></div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Cambios realizados</span>
          <span class="badge bg-light">{{ $historial->count() }}</span>
        </div>
        <div class="card-body">
          @if ($historial->isEmpty())
            <div class="text-center text-muted py-3 small">
              <i class="fa-regular fa-clock d-block fs-4 mb-1 opacity-50"></i>
              Aún no se han guardado cambios sobre la estructura inicial.
            </div>
          @else
            <div class="activity-timeline">
              @foreach ($historial as $h)
                <div class="activity-item">
                  <div class="activity-dot {{ $loop->first ? 'accent' : '' }}"></div>
                  <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <span class="small"><span class="badge bg-light me-1">v{{ $h['version'] }}</span> <strong>{{ $h['autor'] }}</strong></span>
                    <span class="activity-time mt-0">{{ \Illuminate\Support\Carbon::parse($h['fecha'])->locale('es')->diffForHumans() }}</span>
                  </div>

                  @forelse ($h['cambios'] as $c)
                    <div class="diff-cargo-box">
                      <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-bold small text-primary-cgp"><i class="fa-solid fa-sitemap me-1 text-primary"></i>{{ $c['cargo'] }}</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.7rem;" data-jump-node="{{ $c['id'] }}">Ver</button>
                      </div>
                      @foreach ($c['campos'] as $cmp)
                        <div class="diff-field-row">
                          <span class="text-muted fw-semibold">{{ $cmp['campo'] }}:</span>
                          <span class="diff-old">{{ $cmp['antes'] }}</span>
                          <i class="fa-solid fa-arrow-right mx-1 text-muted" style="font-size:.65rem;"></i>
                          <span class="diff-new">{{ $cmp['despues'] }}</span>
                        </div>
                      @endforeach
                    </div>
                  @empty
                    <div class="small text-muted mt-1">Sin diferencias registradas en los cargos.</div>
                  @endforelse
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
  </fieldset>
</form>

<template id="subperfil-tpl">
  <div class="sub-item-card" data-sub-card>
    <div class="d-flex align-items-start gap-3 flex-wrap mb-3">
      <img src="{{ $vacanteUrl }}" alt="Subperfil" class="sub-photo-preview" data-sub-preview decoding="async">
      <div class="flex-grow-1">
        <div class="d-flex flex-wrap gap-2">
          <label class="btn btn-sm btn-outline-secondary mb-0" style="cursor:pointer;">
            <i class="fa-solid fa-camera me-1"></i> Foto
            <span data-sub-file-slot></span>
          </label>
          <button type="button" class="btn btn-sm btn-outline-secondary" data-sub-vacant><i class="fa-solid fa-user-slash me-1"></i> Vacante</button>
          @if ($puedeEscribir)
            <button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-remove-sub><i class="fa-solid fa-trash"></i></button>
          @endif
        </div>
      </div>
    </div>
    <div class="row g-2">
      <div class="col-md-6">
        <label class="form-label small mb-1">Nombre</label>
        <input type="text" class="form-control form-control-sm" maxlength="120" placeholder="Ej.: LIC. MARÍA PÉREZ" data-sub-field="nombre" required>
      </div>
      <div class="col-md-6">
        <label class="form-label small mb-1">Cargo</label>
        <input type="text" class="form-control form-control-sm" maxlength="120" placeholder="Ej.: Jefe de Área" data-sub-field="cargo" required>
      </div>
      <div class="col-12">
        <label class="form-label small mb-1">Descripción</label>
        <textarea class="form-control form-control-sm" rows="2" maxlength="1000" placeholder="Funciones principales del cargo…" data-sub-field="desc" required></textarea>
      </div>
    </div>
  </div>
</template>
@endsection

@push('scripts')
<script>
(() => {
  const VACANTE_ASSET = @json($vacanteAsset);
  const VACANTE_URL = @json($vacanteUrl);
  const PUEDE_ESCRIBIR = @json($puedeEscribir);
  const state = @json($nodos);
  const nodeIds = Object.keys(state);
  let activeNode = @json($primerId);
  let dirty = false;

  const $ = id => document.getElementById(id);
  const fileBank = $('org-file-bank');
  const fileSlot = $('ed-file-slot');
  const mainInputs = {};

  // Achica la foto en el navegador antes de subirla: una foto de cámara de varios MB tarda muchos segundos en cargar en el portal.
  async function achicarFoto(input) {
    const file = input.files[0];
    try {
      const bmp = await createImageBitmap(file);
      const k = 1000 / Math.max(bmp.width, bmp.height);
      if (k >= 1) return file;
      const c = document.createElement('canvas');
      c.width = Math.round(bmp.width * k);
      c.height = Math.round(bmp.height * k);
      const ctx = c.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, c.width, c.height);
      ctx.drawImage(bmp, 0, 0, c.width, c.height);
      const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.82));
      const chica = new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
      const dt = new DataTransfer();
      dt.items.add(chica);
      input.files = dt.files;
      return chica;
    } catch (e) {
      return file; // si el navegador no puede, se sube la original y el servidor valida
    }
  }

  // Crea un input[type=file] persistente por cargo para conservar fotos elegidas al cambiar entre cargos.
  nodeIds.forEach(id => {
    const input = document.createElement('input');
    input.type = 'file';
    input.name = `fotos[${id}]`;
    input.accept = 'image/jpeg,image/png,image/webp';
    input.hidden = true;
    input.addEventListener('change', async () => {
      if (!input.files[0]) return;
      const file = await achicarFoto(input);
      const reader = new FileReader();
      reader.onload = ev => {
        state[id].foto_url = ev.target.result;
        state[id]._fotoMsg = `Nueva foto lista: ${file.name}`;
        markDirty();
        if (activeNode === id) {
          $('ed-main-preview').src = ev.target.result;
          $('ed-foto-status').textContent = state[id]._fotoMsg;
          renderPreview();
        }
      };
      reader.readAsDataURL(file);
    });
    mainInputs[id] = input;
    fileBank.appendChild(input);
  });

  function createSubFileInput(sub) {
    if (sub._fileInput) return sub._fileInput;
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/jpeg,image/png,image/webp';
    input.hidden = true;
    input.addEventListener('change', async () => {
      if (!input.files[0]) return;
      const file = await achicarFoto(input);
      const reader = new FileReader();
      reader.onload = ev => {
        sub.foto_url = ev.target.result;
        markDirty();
        if (sub._previewImg) sub._previewImg.src = ev.target.result;
        renderPreview();
      };
      reader.readAsDataURL(file);
    });
    sub._fileInput = input;
    return input;
  }

  // Inicializa inputs persistentes para los subperfiles existentes.
  nodeIds.forEach(id => {
    (state[id].subperfiles || []).forEach(sub => createSubFileInput(sub));
  });

  function markDirty() {
    dirty = true;
    $('org-unsaved')?.removeAttribute('hidden');
  }

  function syncTreeNode(id) {
    const n = state[id];
    const lbl = document.querySelector(`[data-tree-label="${id}"]`);
    const per = document.querySelector(`[data-tree-person="${id}"]`);
    const cnt = document.querySelector(`[data-tree-subcount="${id}"]`);
    if (lbl) lbl.textContent = n.etiqueta;
    if (per) per.textContent = n.nombre;
    if (cnt) {
      const len = (n.subperfiles || []).length;
      cnt.hidden = len === 0;
      cnt.textContent = len > 0 ? `+${len}` : '';
    }
  }

  function renderPreview() {
    const n = state[activeNode];
    if (!n) return;
    $('pm-foto').src = n.foto_url || VACANTE_URL;
    $('pm-titulo').textContent = n.titulo || 'Cargo institucional';
    $('pm-nombre').textContent = n.nombre || 'Nombre del funcionario';
    $('pm-desc').textContent = n.desc || 'Descripción de responsabilidades…';

    const subsWrap = $('pm-subs');
    subsWrap.innerHTML = '';
    const subs = n.subperfiles || [];
    subsWrap.hidden = subs.length === 0;
    subs.forEach(sub => {
      const item = document.createElement('div');
      item.className = 'pm-sub-item';
      const img = document.createElement('img');
      img.src = sub.foto_url || VACANTE_URL;
      img.alt = sub.nombre || '';
      const details = document.createElement('div');
      const cDiv = document.createElement('div');
      cDiv.className = 'pm-sub-cargo';
      cDiv.textContent = sub.cargo || 'Cargo';
      const nDiv = document.createElement('div');
      nDiv.className = 'pm-sub-name';
      nDiv.textContent = sub.nombre || 'Nombre';
      const dDiv = document.createElement('p');
      dDiv.className = 'pm-sub-desc';
      dDiv.textContent = sub.desc || '';
      details.append(cDiv, nDiv, dDiv);
      item.append(img, details);
      subsWrap.appendChild(item);
    });
  }

  function renderSubList() {
    const n = state[activeNode];
    const list = $('ed-sub-list');
    const empty = $('ed-sub-empty');
    const tpl = $('subperfil-tpl');

    // Resguarda los file inputs actuales en fileBank antes de limpiar el DOM visible.
    list.querySelectorAll('input[type="file"]').forEach(inp => fileBank.appendChild(inp));
    list.innerHTML = '';

    const subs = n.subperfiles || [];
    empty.hidden = subs.length > 0;

    subs.forEach((sub, idx) => {
      const frag = tpl.content.cloneNode(true);
      const card = frag.querySelector('[data-sub-card]');
      const preview = card.querySelector('[data-sub-preview]');
      const slot = card.querySelector('[data-sub-file-slot]');
      const inpNombre = card.querySelector('[data-sub-field="nombre"]');
      const inpCargo = card.querySelector('[data-sub-field="cargo"]');
      const inpDesc = card.querySelector('[data-sub-field="desc"]');

      preview.src = sub.foto_url || VACANTE_URL;
      sub._previewImg = preview;
      slot.appendChild(createSubFileInput(sub));

      inpNombre.value = sub.nombre || '';
      inpCargo.value = sub.cargo || '';
      inpDesc.value = sub.desc || '';

      inpNombre.addEventListener('input', () => { sub.nombre = inpNombre.value; markDirty(); renderPreview(); });
      inpCargo.addEventListener('input', () => { sub.cargo = inpCargo.value; markDirty(); renderPreview(); });
      inpDesc.addEventListener('input', () => { sub.desc = inpDesc.value; markDirty(); renderPreview(); });

      card.querySelector('[data-sub-vacant]')?.addEventListener('click', () => {
        if (sub._fileInput) sub._fileInput.value = '';
        sub.foto = VACANTE_ASSET;
        sub.foto_url = VACANTE_URL;
        preview.src = VACANTE_URL;
        markDirty();
        renderPreview();
      });

      card.querySelector('[data-remove-sub]')?.addEventListener('click', () => {
        if (sub._fileInput) sub._fileInput.remove();
        n.subperfiles.splice(idx, 1);
        markDirty();
        syncTreeNode(activeNode);
        renderSubList();
        renderPreview();
      });

      list.appendChild(frag);
    });
  }

  function selectNode(id, scrollIfMobile = false) {
    if (!state[id]) return;
    // Regresa al banco de archivos los inputs del cargo anterior.
    fileSlot.querySelectorAll('input[type="file"]').forEach(inp => fileBank.appendChild(inp));
    $('ed-sub-list').querySelectorAll('input[type="file"]').forEach(inp => fileBank.appendChild(inp));

    activeNode = id;
    const n = state[id];

    document.querySelectorAll('[data-select-node]').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.selectNode === id);
    });

    $('ed-heading').textContent = n.etiqueta;
    $('ed-nivel').textContent = `Nivel ${n.nivel}`;
    $('ed-main-preview').src = n.foto_url || VACANTE_URL;
    $('ed-foto-status').textContent = n._fotoMsg || 'JPG, PNG o WebP · máx. 4 MB';
    fileSlot.appendChild(mainInputs[id]);

    $('ed-etiqueta').value = n.etiqueta || '';
    $('ed-nombre').value = n.nombre || '';
    $('ed-titulo').value = n.titulo || '';
    $('ed-desc').value = n.desc || '';

    renderSubList();
    renderPreview();

    if (scrollIfMobile && window.innerWidth < 992) {
      $('org-workspace')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  document.querySelectorAll('[data-select-node]').forEach(btn => {
    btn.addEventListener('click', () => selectNode(btn.dataset.selectNode, true));
  });
  document.querySelectorAll('[data-jump-node]').forEach(btn => {
    btn.addEventListener('click', () => {
      selectNode(btn.dataset.jumpNode, false);
      $('org-workspace')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // Sincronización en tiempo real de los campos del cargo activo.
  [
    ['ed-etiqueta', 'etiqueta'],
    ['ed-nombre', 'nombre'],
    ['ed-titulo', 'titulo'],
    ['ed-desc', 'desc'],
  ].forEach(([elId, field]) => {
    $(elId).addEventListener('input', e => {
      state[activeNode][field] = e.target.value;
      if (field === 'etiqueta') $('ed-heading').textContent = e.target.value || 'Sin etiqueta';
      markDirty();
      syncTreeNode(activeNode);
      renderPreview();
    });
  });

  $('btn-set-vacant')?.addEventListener('click', () => {
    const n = state[activeNode];
    mainInputs[activeNode].value = '';
    n.foto = VACANTE_ASSET;
    n.foto_url = VACANTE_URL;
    n._fotoMsg = 'Marcado como cargo vacante (se guardará al confirmar).';
    $('ed-main-preview').src = VACANTE_URL;
    $('ed-foto-status').textContent = n._fotoMsg;
    markDirty();
    renderPreview();
  });

  $('btn-restore-foto')?.addEventListener('click', () => {
    const n = state[activeNode];
    mainInputs[activeNode].value = '';
    n.foto = n.default_foto;
    n.foto_url = n.default_foto_url;
    n._fotoMsg = 'Fotografía institucional restaurada.';
    $('ed-main-preview').src = n.default_foto_url;
    $('ed-foto-status').textContent = n._fotoMsg;
    markDirty();
    renderPreview();
  });

  $('btn-add-sub')?.addEventListener('click', () => {
    const n = state[activeNode];
    n.subperfiles = n.subperfiles || [];
    const sub = { nombre: '', cargo: '', desc: '', foto: VACANTE_ASSET, foto_url: VACANTE_URL };
    createSubFileInput(sub);
    n.subperfiles.push(sub);
    markDirty();
    syncTreeNode(activeNode);
    renderSubList();
    renderPreview();
    const inputs = $('ed-sub-list').querySelectorAll('[data-sub-field="nombre"]');
    inputs[inputs.length - 1]?.focus();
  });

  // Serializa todos los cargos editados justo antes de enviar el formulario.
  const form = $('org-form');
  form.addEventListener('submit', e => {
    if (!PUEDE_ESCRIBIR) { e.preventDefault(); return; }

    // Valida primero que ningún otro cargo haya quedado con un campo obligatorio vacío.
    for (const id of nodeIds) {
      const n = state[id];
      const faltante = !String(n.etiqueta || '').trim() || !String(n.nombre || '').trim() || !String(n.titulo || '').trim() || !String(n.desc || '').trim()
        || (n.subperfiles || []).some(s => !String(s.nombre || '').trim() || !String(s.cargo || '').trim() || !String(s.desc || '').trim());
      if (faltante) {
        e.preventDefault();
        selectNode(id);
        form.reportValidity();
        return;
      }
    }

    const hiddenWrap = $('org-hidden-fields');
    hiddenWrap.innerHTML = '';
    const addHidden = (name, val) => {
      const inp = document.createElement('input');
      inp.type = 'hidden';
      inp.name = name;
      inp.value = val ?? '';
      hiddenWrap.appendChild(inp);
    };

    nodeIds.forEach(id => {
      const n = state[id];
      addHidden(`nodos[${id}][etiqueta]`, n.etiqueta);
      addHidden(`nodos[${id}][titulo]`, n.titulo);
      addHidden(`nodos[${id}][nombre]`, n.nombre);
      addHidden(`nodos[${id}][desc]`, n.desc);
      addHidden(`nodos[${id}][foto_actual]`, n.foto);

      (n.subperfiles || []).forEach((sub, idx) => {
        addHidden(`nodos[${id}][subperfiles][${idx}][nombre]`, sub.nombre);
        addHidden(`nodos[${id}][subperfiles][${idx}][cargo]`, sub.cargo);
        addHidden(`nodos[${id}][subperfiles][${idx}][desc]`, sub.desc);
        addHidden(`nodos[${id}][subperfiles][${idx}][foto_actual]`, sub.foto);
        if (sub._fileInput) {
          sub._fileInput.name = `subfotos[${id}][${idx}]`;
          if (!sub._fileInput.isConnected) fileBank.appendChild(sub._fileInput);
        }
      });
    });

    dirty = false;
  });

  const resetForm = $('org-reset-form');
  if (resetForm) {
    resetForm.addEventListener('submit', e => {
      if (!confirm('¿Restablecer todas las direcciones, nombres, fotos y descripciones del organigrama a sus valores iniciales? Se conservará la versión anterior en el historial.')) {
        e.preventDefault();
        return;
      }
      dirty = false;
    });
  }

  window.addEventListener('beforeunload', e => {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });

  selectNode(activeNode);
})();
</script>
@endpush
