@extends('layouts.web')

@section('titulo', 'Noticias y contenido')

@section('contenido')
@php
  $total = $items->count();
  $publicados = $items->where('published', true)->count();
  $borradores = $total - $publicados;
  $tipos = $items->pluck('tipo')->unique()->values();
  $inicialesAutor = function ($nombre) {
    $partes = preg_split('/\s+/', trim((string) $nombre));
    return mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1).mb_substr($partes[1] ?? '', 0, 1));
  };
  $iconoTipo = function ($tipo, $code = null) {
    $t = mb_strtolower((string) $tipo);
    return match (true) {
      $code === 'IMPORTANT_NOTICE' || str_contains($t, 'aviso') => 'fa-triangle-exclamation text-danger',
      $code === 'HISTORY' || str_contains($t, 'hist') => 'fa-landmark text-primary',
      str_contains($t, 'misi') => 'fa-bullseye text-primary',
      str_contains($t, 'visi') => 'fa-eye text-primary',
      default => 'fa-newspaper text-primary',
    };
  };
@endphp

<div class="module-band anim-enter">
  <div class="module-band-main">
    <div class="module-eyebrow"> Gestión Editorial · Portal Web</div>
    <p class="module-band-desc">Noticias, avisos importantes, misión, visión e historia publicados en el sitio institucional. Cada edición conserva su respaldo histórico.</p>
  </div>
  <div class="module-band-side">
    <div class="module-metrics">
      <div class="module-metric">
        <div class="module-metric-val">{{ $total }}</div>
        <div class="module-metric-lbl">Total</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-success"><span class="module-dot success"></span>{{ $publicados }}</div>
        <div class="module-metric-lbl">Publicados</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-muted"><span class="module-dot muted"></span>{{ $borradores }}</div>
        <div class="module-metric-lbl">Borradores</div>
      </div>
    </div>
    @if (auth()->user()->puede('CMS', 'write'))
      <a href="{{ route('admin.contenidos.create') }}" class="btn btn-cgp fw-bold"><i class="fa-solid fa-plus me-1"></i> Nuevo contenido</a>
    @endif
  </div>
</div>

<div class="card border-0 shadow-sm overflow-hidden anim-enter anim-delay-1" data-filter-root data-page-size="8">
  @if ($total > 0)
    <div class="filter-toolbar">
      <div class="filter-pills">
        <button type="button" class="filter-pill active" data-filter-btn data-filter-group="status" data-filter-value="all">Todos <span class="pill-count">{{ $total }}</span></button>
        <button type="button" class="filter-pill" data-filter-btn data-filter-group="status" data-filter-value="published">Publicados <span class="pill-count">{{ $publicados }}</span></button>
        <button type="button" class="filter-pill" data-filter-btn data-filter-group="status" data-filter-value="draft">Borradores <span class="pill-count">{{ $borradores }}</span></button>
        @if ($tipos->count() > 1)
          <span class="vr mx-1 d-none d-sm-inline-block"></span>
          <button type="button" class="filter-pill active" data-filter-btn data-filter-group="type" data-filter-value="all">Cualquier tipo</button>
          @foreach ($tipos as $tipo)
            <button type="button" class="filter-pill" data-filter-btn data-filter-group="type" data-filter-value="{{ \Illuminate\Support\Str::slug($tipo) }}">{{ $tipo }}</button>
          @endforeach
        @endif
      </div>

      <div class="d-flex align-items-center gap-2 ms-auto">
        <span class="small text-muted fw-semibold d-none d-md-inline" data-filter-count></span>
        <div class="filter-search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" placeholder="Buscar título o autor…" data-filter-search aria-label="Buscar contenido">
          <button type="button" class="filter-clear-btn" data-filter-clear aria-label="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i></button>
        </div>
      </div>
    </div>
  @endif

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="font-size: .9rem;">
      <thead class="table-light"><tr><th class="ps-4">Título</th><th>Tipo</th><th>Autor</th><th>Actualizado</th><th>Estado</th><th class="pe-4"></th></tr></thead>
      <tbody>
        @forelse ($items as $i)
          <tr class="fila-link"
              data-filter-row
              data-status="{{ $i->published ? 'published' : 'draft' }}"
              data-type="{{ \Illuminate\Support\Str::slug($i->tipo) }}"
              data-search="{{ $i->title }} {{ $i->tipo }} {{ $i->autor }}"
              onclick="location.href='{{ route('admin.contenidos.edit', $i->id) }}'">
            <td class="ps-4 fw-bold text-primary-cgp">{{ $i->title }}</td>
            <td>
              <span class="d-inline-flex align-items-center gap-2 {{ ($i->tipo_code ?? '') === 'IMPORTANT_NOTICE' ? 'text-danger fw-semibold' : '' }}">
                <i class="fa-solid {{ $iconoTipo($i->tipo, $i->tipo_code ?? null) }}"></i>{{ $i->tipo }}
              </span>
            </td>
            <td>
              <span class="d-inline-flex align-items-center gap-2">
                <span class="avatar-chip">{{ $inicialesAutor($i->autor) }}</span>
                <span>{{ $i->autor }}</span>
              </span>
            </td>
            <td class="text-secondary" title="{{ \Illuminate\Support\Carbon::parse($i->updated_at)->timezone(config('app.timezone'))->format('d/m/Y h:i a') }}">
              <div>{{ \Illuminate\Support\Carbon::parse($i->updated_at)->timezone(config('app.timezone'))->format('d/m/Y h:i a') }}</div>
              <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($i->updated_at)->locale('es')->diffForHumans() }}</small>
            </td>
            <td><span class="badge {{ $i->published ? 'bg-success' : 'bg-secondary' }}">{{ $i->published ? 'Publicado' : 'Borrador' }}</span></td>
            <td class="text-end pe-4 text-nowrap" onclick="event.stopPropagation()">
              <div class="d-inline-flex align-items-center gap-2">
                <a href="{{ route('admin.contenidos.edit', $i->id) }}" class="btn btn-sm btn-outline-secondary" title="Editar"><i class="fa-solid fa-pen"></i></a>
                @if (auth()->user()->puede('CMS', 'write'))
                  <form method="POST" action="{{ route('admin.contenidos.destroy', $i->id) }}" class="m-0" data-confirm-delete="{{ $i->title }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash me-1"></i> Eliminar</button>
                  </form>
                @endif
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-5"><i class="fa-regular fa-newspaper fs-3 d-block mb-2 opacity-50"></i>Aún no hay contenido.</td></tr>
        @endforelse
        <tr data-filter-empty hidden>
          <td colspan="6" class="text-center text-muted py-5">
            <i class="fa-solid fa-filter-circle-xmark fs-4 d-block mb-2 opacity-50"></i>
            <div class="mb-2">No hay contenidos que coincidan con el filtro aplicado.</div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-filter-reset>Mostrar todo</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white border-top py-3 px-4" data-filter-pagination-wrap hidden>
    <nav class="d-flex justify-content-center" aria-label="Paginación de contenidos">
      <ul class="pagination pagination-sm mb-0" data-filter-pagination></ul>
    </nav>
  </div>
</div>
@endsection

@push('scripts')
<script>
  document.querySelectorAll('form[data-confirm-delete]').forEach(form => {
    form.addEventListener('submit', e => {
      const titulo = form.dataset.confirmDelete || 'este contenido';
      if (!confirm(`¿Eliminar «${titulo}»? Se borrará también su historial de versiones.`)) {
        e.preventDefault();
      }
    });
  });
</script>
@endpush
