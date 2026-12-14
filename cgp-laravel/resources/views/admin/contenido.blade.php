@extends('layouts.web')

@section('titulo', $item ? 'Editar contenido' : 'Nuevo contenido')

@push('estilos')
<link rel="stylesheet" href="https://uicdn.toast.com/editor/3.2.2/toastui-editor.min.css">
<style>
  .toastui-editor-defaultUI { border-color: var(--border-strong); border-radius: var(--radius-md); overflow: hidden; font-family: var(--font); }
  .ed-title { font-size: 1.35rem; font-weight: 700; border: 0; border-bottom: 2px solid var(--border); border-radius: 0; padding: 6px 0; box-shadow: none !important; background: transparent; transition: border-color .2s; }
  .ed-title:focus { border-bottom-color: var(--brand); }
  .ed-estado {
    display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-radius: var(--radius-md);
    background: var(--surface); border: 1px solid var(--border); cursor: pointer; transition: all .25s ease;
  }
  .ed-estado:hover { border-color: var(--border-strong); }
  .ed-estado.on { background: var(--success-tint); border-color: #86efac; }
  .ed-meta-strip {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    margin-bottom: 16px;
  }
  .pv-viewport { transition: max-width .3s cubic-bezier(.16, 1, .3, 1); margin: 0 auto; width: 100%; }
  .pv-viewport.mobile { max-width: 340px; }
  .pv-mode-btn {
    border: 1px solid var(--border-strong); background: #fff; color: var(--ink-soft);
    padding: 4px 10px; font-size: .74rem; font-weight: 600; border-radius: 16px; transition: all .2s;
  }
  .pv-mode-btn.active { background: var(--secondary-color); border-color: var(--secondary-color); color: #fff; }
  .pv-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 10px; overflow: hidden; box-shadow: 0 6px 18px rgba(8,18,42,.06); transition: box-shadow .25s; }
  .pv-card .top { background: #1a4b8c; height: 6px; }
  .pv-card .cuerpo { padding: 20px; }
  .pv-card .fecha { font-size: .75rem; color: #1565c0; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 8px; }
  .pv-card h5 { font-weight: 700; font-size: .95rem; color: #1a2340; margin-bottom: 10px; }
  .pv-card .texto { font-size: .85rem; color: #555; line-height: 1.6; }
  .pv-card .texto p { margin-bottom: .6rem; }
  .pv-card .texto ul, .pv-card .texto ol { padding-left: 1.2rem; }
  .pv-mv { background: #1a4b8c; color: #fff; padding: 28px 24px; border-radius: 10px; box-shadow: 0 8px 22px rgba(26,75,140,.22); }
  .pv-mv h3 { font-size: 1.3rem; font-weight: 700; margin-bottom: 12px; }
  .pv-mv .texto { font-size: .85rem; line-height: 1.75; opacity: .92; }
  .pv-mv .texto a { color: #fff; }
  .pv-historia { background: #fff; border: 1px solid #dde3ee; border-left: 4px solid #1565c0; border-radius: 6px; padding: 22px 24px; }
  .pv-historia h3 { font-size: 1.2rem; font-weight: 700; color: #0f2340; margin-bottom: 12px; }
  .pv-historia .texto { font-size: .88rem; color: #444; line-height: 1.85; text-align: justify; }
</style>
@endpush

@section('contenido')
@php
  $puedeEscribir = auth()->user()->puede('CMS', 'write');
  $dondeSale = [
    'NEWS' => 'Sale en «Noticias» de la portada institucional.',
    'IMPORTANT_NOTICE' => 'Sale en «Noticias» con franja y etiqueta «AVISO IMPORTANTE» en rojo.',
    'MISSION' => 'Reemplaza el texto de la Misión en la portada.',
    'VISION' => 'Reemplaza el texto de la Visión en la portada.',
    'HISTORY' => 'Reemplaza el texto de la Historia en la portada.',
  ];
@endphp

<div class="ed-meta-strip anim-enter">
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <a href="{{ route('admin.contenidos.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Volver</a>
    <span class="badge {{ $item ? 'bg-light' : 'bg-secondary' }}">{{ $item ? 'Editando registro' : 'Creación nueva' }}</span>
    @if ($item)
      <span class="badge {{ $item->published ? 'bg-success' : 'bg-secondary' }}">{{ $item->published ? 'Publicado actualmente' : 'En borrador' }}</span>
    @endif
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge bg-light" id="ed-lectura"><i class="fa-regular fa-clock me-1"></i> 0 palabras</span>
    <span class="badge bg-warning" id="ed-sin-guardar" hidden><i class="fa-solid fa-circle me-1" style="font-size:.45rem;vertical-align:middle"></i>Cambios sin guardar</span>
  </div>
</div>

@if ($item && $puedeEscribir)
  <form method="POST" id="del-form" action="{{ route('admin.contenidos.destroy', $item->id) }}" hidden>
    @csrf
  </form>
@endif

<form method="POST" id="ed-form" action="{{ $item ? route('admin.contenidos.update', $item->id) : route('admin.contenidos.store') }}">
  @csrf
  <fieldset @disabled(! $puedeEscribir)>
  <div class="row g-4">
    <div class="col-lg-7 anim-enter anim-delay-1">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <div class="row g-3 mb-3 align-items-end">
            <div class="col-md-6">
              <label class="form-label fw-semibold small">Tipo de contenido</label>
              <select name="content_type_id" id="ed-tipo" class="form-select" required>
                @foreach ($tipos as $t) <option value="{{ $t->id }}" data-code="{{ $t->code }}" @selected(old('content_type_id', $item->content_type_id ?? $tipos->firstWhere('code', 'NEWS')?->id) == $t->id)>{{ $t->name }}</option> @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="ed-estado form-switch mb-0" id="ed-estado" for="pub">
                <input class="form-check-input m-0 ms-0" type="checkbox" role="switch" name="published" value="1" id="pub" @checked(old('published', $item->published ?? true))>
                <span><strong id="ed-estado-txt"></strong><br><small class="text-muted" id="ed-donde"></small></span>
              </label>
            </div>
          </div>

          <input name="title" id="ed-titulo" class="form-control ed-title mb-4" maxlength="200" placeholder="Título del contenido…" value="{{ old('title', $item->title ?? '') }}" required>

          @if (! $item && $puedeEscribir)
            <div class="mb-3 d-flex align-items-center justify-content-between gap-2 flex-wrap" id="ed-plantilla-wrap" hidden>
              <span class="small text-muted"><i class="fa-solid fa-wand-magic-sparkles me-1 text-primary"></i>Puedes cargar el texto vigente de la portada para modificarlo directamente.</span>
              <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="ed-cargar-base"><i class="fa-regular fa-paste me-1"></i> Cargar texto actual del portal</button>
            </div>
          @endif

          <div id="ed-editor"></div>
          <textarea name="body" id="ed-cuerpo" hidden>{{ old('body', $item->body ?? '') }}</textarea>
          <div class="d-flex justify-content-between small mt-2"><span class="text-danger fw-semibold" id="ed-cuerpo-error" hidden><i class="fa-solid fa-circle-exclamation me-1"></i>Escribe el contenido.</span><span class="text-muted ms-auto" id="ed-cuenta"></span></div>

          @if ($puedeEscribir)
            <div class="mt-4 d-flex align-items-center gap-3 flex-wrap">
              <button type="submit" class="btn btn-cgp fw-bold px-4"><i class="fa-solid fa-floppy-disk me-2"></i>Guardar</button>
              <span class="small text-muted">Cada guardado crea automáticamente un respaldo en el historial de versiones.</span>
              @if ($item)
                <button type="submit" form="del-form" class="btn btn-outline-danger fw-semibold ms-auto"><i class="fa-solid fa-trash me-1"></i> Eliminar</button>
              @endif
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-5 anim-enter anim-delay-2">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <span class="fw-semibold small text-muted d-inline-flex align-items-center gap-2">
          <span class="pulse-dot" style="width:7px;height:7px;"></span>
          Así se verá en el portal
        </span>
        <div class="d-flex align-items-center gap-2">
          <div class="btn-group btn-group-sm" role="group" aria-label="Tamaño de vista previa">
            <button type="button" class="pv-mode-btn active" data-pv-mode="desktop"><i class="fa-solid fa-desktop me-1"></i>Escritorio</button>
            <button type="button" class="pv-mode-btn" data-pv-mode="mobile"><i class="fa-solid fa-mobile-screen me-1"></i>Móvil</button>
          </div>
          @if ($item?->published)<a href="{{ url('/') }}" target="_blank" class="small fw-semibold text-decoration-none" id="pv-ver">Ver <i class="fa-solid fa-arrow-up-right-from-square"></i></a>@endif
        </div>
      </div>

      <div class="pv-viewport mb-4" id="pv-viewport">
        <div class="pv-mv" id="pv-mv" hidden><h3 id="pv-mv-titulo"></h3><div class="texto" id="pv-mv-texto"></div></div>
        <div class="pv-historia" id="pv-historia" hidden><h3>Historia</h3><div class="texto" id="pv-historia-texto"></div></div>
        <div class="alert alert-secondary small mb-0" id="pv-ninguna" hidden>Este tipo de contenido todavía no tiene un lugar en el portal; se guarda pero no se muestra.</div>
        <div class="pv-card" id="pv-noticia">
          <div class="top" id="pv-noticia-top"></div>
          <div class="cuerpo">
            <div class="fecha" id="pv-noticia-fecha">{{ now()->timezone(config('app.timezone'))->locale('es')->translatedFormat('j \d\e F, Y') }}</div>
            <h5 id="pv-titulo"></h5>
            <div class="texto" id="pv-texto"></div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span><i class="fa-solid fa-history me-2 text-primary"></i>Versiones anteriores</span>
          <span class="badge bg-light">{{ $versiones->count() }}</span>
        </div>
        <div class="card-body">
          @if ($versiones->isEmpty())
            <div class="text-center text-muted py-3 small">
              <i class="fa-regular fa-clock d-block fs-4 mb-1 opacity-50"></i>
              Todavía no se ha editado.
            </div>
          @else
            <div class="activity-timeline">
              @foreach ($versiones as $v)
                <div class="activity-item">
                  <div class="activity-dot {{ $loop->first ? 'accent' : '' }}"></div>
                  <p><span class="badge bg-light me-1">v{{ $versiones->count() - $loop->index }}</span> <strong>{{ $v->title }}</strong></p>
                  <div class="activity-meta">
                    <span class="activity-time">{{ $v->autor }} · {{ \Illuminate\Support\Carbon::parse($v->modified_at)->timezone(config('app.timezone'))->format('d/m/Y h:i a') }}</span>
                  </div>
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
@endsection

@push('scripts')
<script src="https://uicdn.toast.com/editor/3.2.2/toastui-editor-all.min.js"></script>
<script src="https://uicdn.toast.com/editor/3.2.2/i18n/es-es.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/marked/12.0.2/marked.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.1.6/purify.min.js"></script>
<script>
(() => {
  const $ = id => document.getElementById(id);
  const cuerpo = $('ed-cuerpo'), titulo = $('ed-titulo'), pub = $('pub'), tipo = $('ed-tipo');
  const donde = @json($dondeSale);
  const puedeEscribir = @json($puedeEscribir);
  let sucio = false, editor = null;

  // Sección del portal donde sale cada tipo (para el enlace «Ver en el portal»).
  const ancla = { NEWS: '#noticias', IMPORTANT_NOTICE: '#noticias', MISSION: '#mision', VISION: '#mision', HISTORY: '#Historia' };
  const fechaHoy = @json(now()->timezone(config('app.timezone'))->locale('es')->translatedFormat('j \d\e F, Y'));
  const textosBase = {
    HISTORY: {
      title: 'Historia de la Contraloría del Municipio Páez',
      body: 'La Contraloría del Municipio Páez consolidó su estructura formal hace aproximadamente **42 años**, siguiendo el impulso de la reforma del régimen municipal de los **años 80**, con el fin de garantizar la transparencia en una Acarigua en pleno crecimiento comercial y agrícola. Durante este periodo, la institución dejó de ser una simple dependencia administrativa para convertirse en un órgano con autonomía funcional y organizativa, cuyo hito histórico principal fue la transición de la vigilancia básica a la implementación de sistemas modernos de fiscalización externa, alineados hoy con las directrices de la Contraloría General de la República para supervisar el patrimonio público local y fomentar la participación ciudadana.'
    },
    MISSION: {
      title: 'Misión Institucional',
      body: '"Nuestro compromiso es apalancar el desarrollo continuado y sostenible del municipio Páez del estado Portuguesa potenciando una función de gobierno óptima, transparente y de calidad en el uso de los recursos financieros y bienes del municipio, fomentando sinergias positivas creadoras de valor que propendan a la total observancia del marco jurídico positivo Venezolano."'
    },
    VISION: {
      title: 'Visión Institucional',
      body: '"A cinco años ejerceremos la rectoría total de la función contralora en el municipio Páez del estado Portuguesa, siendo referentes a nivel estadal y nacional. Visualizamos en cinco años una estructura funcional y normativa eficaz, eficiente, efectiva, pertinente y oportuna, que interactúa exitosamente a lo interno de la Alcaldía y Cámara del municipio Páez del estado Portuguesa y a lo externo con los diferentes estamentos del poder comunal en la búsqueda de la prestación de un servicio contralor sostenible y de calidad."'
    }
  };

  function render() {
    const md = cuerpo.value, code = tipo.selectedOptions[0]?.dataset.code;
    const html = DOMPurify.sanitize(md.trim() ? marked.parse(md, { breaks: true }) : '<p style="opacity:.6">El texto aparecerá aquí.</p>');
    const mv = code === 'MISSION' || code === 'VISION';
    const esHistoria = code === 'HISTORY';
    const esNoticia = code === 'NEWS' || code === 'IMPORTANT_NOTICE';
    const esAviso = code === 'IMPORTANT_NOTICE';
    // Misión y Visión salen en la tarjeta azul de la portada (con su encabezado fijo, no el título).
    $('pv-mv').hidden = !mv; $('pv-historia').hidden = !esHistoria; $('pv-noticia').hidden = !esNoticia; $('pv-ninguna').hidden = mv || esHistoria || esNoticia;
    const plantWrap = $('ed-plantilla-wrap');
    if (plantWrap) plantWrap.hidden = !textosBase[code];
    $('pv-noticia-top').style.background = esAviso ? '#e63946' : '#1a4b8c';
    $('pv-noticia-fecha').style.color = esAviso ? '#e63946' : '#1565c0';
    $('pv-noticia-fecha').textContent = esAviso ? 'Aviso Importante' : fechaHoy;
    $('pv-mv-titulo').textContent = code === 'VISION' ? 'Visión' : 'Misión';
    $('pv-mv-texto').innerHTML = html;
    $('pv-historia-texto').innerHTML = html;
    $('pv-titulo').textContent = titulo.value || 'Título de la noticia';
    $('pv-texto').innerHTML = html;
    if ($('pv-ver')) $('pv-ver').href = @json(url('/')) + (ancla[code] || '');
    $('ed-cuenta').textContent = md.length.toLocaleString('es') + ' / 50.000';
    const palabras = md.trim() ? md.trim().split(/\s+/).length : 0;
    const mins = Math.max(1, Math.round(palabras / 180));
    $('ed-lectura').innerHTML = `<i class="fa-regular fa-clock me-1"></i> ${palabras.toLocaleString('es')} ${palabras === 1 ? 'palabra' : 'palabras'}${palabras > 0 ? ` · ~${mins} min` : ''}`;
    $('ed-estado').classList.toggle('on', pub.checked);
    $('ed-estado-txt').textContent = pub.checked ? 'Publicado' : 'Borrador';
    $('ed-donde').textContent = pub.checked ? (donde[code] || 'Visible en el panel; este tipo aún no se muestra en el sitio.') : 'Nadie lo ve en el portal hasta que lo publiques.';
  }

  const marcar = () => { sucio = true; $('ed-sin-guardar')?.removeAttribute('hidden'); render(); };
  [titulo, pub, tipo].forEach(e => e.addEventListener('input', marcar));
  tipo.addEventListener('change', marcar);

  document.querySelectorAll('[data-pv-mode]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-pv-mode]').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      $('pv-viewport').classList.toggle('mobile', btn.dataset.pvMode === 'mobile');
    });
  });

  // Editor visual: el texto se guarda como Markdown en el campo oculto.
  if (puedeEscribir) {
    editor = new toastui.Editor({
      el: $('ed-editor'), height: '380px', initialEditType: 'wysiwyg', previewStyle: 'tab', language: 'es-ES',
      initialValue: cuerpo.value, usageStatistics: false, hideModeSwitch: false,
      placeholder: 'Escribe aquí el contenido…',
      toolbarItems: [['heading', 'bold', 'italic', 'strike'], ['ul', 'ol', 'quote', 'hr'], ['link']],
      events: { change: () => { cuerpo.value = editor.getMarkdown(); marcar(); $('ed-cuerpo-error').hidden = true; } },
    });
    const cargarBaseBtn = $('ed-cargar-base');
    if (cargarBaseBtn) {
      cargarBaseBtn.addEventListener('click', () => {
        const code = tipo.selectedOptions[0]?.dataset.code;
        const base = textosBase[code];
        if (!base) return;
        if (!titulo.value.trim()) titulo.value = base.title;
        editor.setMarkdown(base.body);
        cuerpo.value = editor.getMarkdown();
        marcar();
      });
    }
  } else {
    toastui.Editor.factory({ el: $('ed-editor'), viewer: true, initialValue: cuerpo.value });
  }

  $('ed-form').addEventListener('submit', e => {
    if (editor) cuerpo.value = editor.getMarkdown();
    if (puedeEscribir && !cuerpo.value.trim()) { e.preventDefault(); e.stopImmediatePropagation(); $('ed-cuerpo-error').hidden = false; editor.focus(); return; }
    sucio = false;
  }, true);
  const delForm = $('del-form');
  if (delForm) {
    delForm.addEventListener('submit', e => {
      if (!confirm('¿Eliminar este contenido? Se borrará también su historial de versiones.')) {
        e.preventDefault();
        return;
      }
      sucio = false;
    });
  }
  window.addEventListener('beforeunload', e => { if (sucio) { e.preventDefault(); e.returnValue = ''; } });
  render();
})();
</script>
@endpush
