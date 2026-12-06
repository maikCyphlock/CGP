@extends('layouts.web')

@section('titulo', 'Usuarios y Accesos')

@section('contenido')
@php
  $totalU = $usuarios->count();
  $activosU = $usuarios->filter(fn ($u) => $u->active && ! $u->locked_until?->isFuture())->count();
  $bloqueadosU = $usuarios->filter(fn ($u) => $u->active && $u->locked_until?->isFuture())->count();
  $inactivosU = $usuarios->filter(fn ($u) => ! $u->active)->count();
@endphp

<div class="module-band anim-enter">
  <div class="module-band-main">
    <div class="module-eyebrow"><i class="fa-solid fa-user-shield"></i> Control de Accesos · Personal Interno</div>
    <p class="module-band-desc">Funcionarios habilitados en el sistema. Cada cuenta visualiza únicamente los módulos y permisos que se le asignen.</p>
  </div>
  <div class="module-band-side">
    <div class="module-metrics">
      <div class="module-metric">
        <div class="module-metric-val">{{ $totalU }}</div>
        <div class="module-metric-lbl">Total</div>
      </div>
      <div class="module-metric">
        <div class="module-metric-val is-success"><span class="module-dot success"></span>{{ $activosU }}</div>
        <div class="module-metric-lbl">Activos</div>
      </div>
      @if ($bloqueadosU)
        <div class="module-metric">
          <div class="module-metric-val is-accent"><span class="module-dot accent"></span>{{ $bloqueadosU }}</div>
          <div class="module-metric-lbl">Bloqueados</div>
        </div>
      @endif
      @if ($inactivosU)
        <div class="module-metric">
          <div class="module-metric-val is-muted"><span class="module-dot muted"></span>{{ $inactivosU }}</div>
          <div class="module-metric-lbl">Inactivos</div>
        </div>
      @endif
    </div>
    @if (auth()->user()->puede('USERS', 'write'))
      <a href="{{ route('admin.usuarios.create') }}" class="btn btn-cgp fw-bold"><i class="fa-solid fa-user-plus me-1"></i> Nuevo usuario</a>
    @endif
  </div>
</div>

<div class="card border-0 shadow-sm overflow-hidden anim-enter anim-delay-1" data-filter-root>
  <div class="filter-toolbar">
    <div class="filter-pills">
      <button type="button" class="filter-pill active" data-filter-btn data-filter-group="status" data-filter-value="all">Todos <span class="pill-count">{{ $totalU }}</span></button>
      <button type="button" class="filter-pill" data-filter-btn data-filter-group="status" data-filter-value="active">Activos <span class="pill-count">{{ $activosU }}</span></button>
      @if ($bloqueadosU)<button type="button" class="filter-pill" data-filter-btn data-filter-group="status" data-filter-value="locked">Bloqueados <span class="pill-count">{{ $bloqueadosU }}</span></button>@endif
      @if ($inactivosU)<button type="button" class="filter-pill" data-filter-btn data-filter-group="status" data-filter-value="inactive">Desactivados <span class="pill-count">{{ $inactivosU }}</span></button>@endif
    </div>

    <div class="d-flex align-items-center gap-2 ms-auto">
      <span class="small text-muted fw-semibold d-none d-md-inline" data-filter-count></span>
      <div class="filter-search-wrap">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" class="form-control" placeholder="Buscar nombre, correo o cargo…" data-filter-search aria-label="Buscar usuarios">
        <button type="button" class="filter-clear-btn" data-filter-clear aria-label="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i></button>
      </div>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="font-size: .9rem;">
      <thead class="table-light"><tr><th class="ps-4">Nombre</th><th>Correo</th><th>Cargo</th><th>Último acceso</th><th>Estado</th><th class="pe-4"></th></tr></thead>
      <tbody>
        @foreach ($usuarios as $u)
          @php
            $estadoSlug = ! $u->active ? 'inactive' : ($u->locked_until?->isFuture() ? 'locked' : 'active');
            $ini = mb_strtoupper(mb_substr($u->first_name, 0, 1).mb_substr($u->last_name, 0, 1));
          @endphp
          <tr class="fila-link"
              data-filter-row
              data-status="{{ $estadoSlug }}"
              data-search="{{ $u->first_name }} {{ $u->last_name }} {{ $u->email }} {{ $u->cargo }}"
              onclick="location.href='{{ route('admin.usuarios.show', $u->id) }}'">
            <td class="ps-4 fw-bold text-primary-cgp">
              <span class="d-inline-flex align-items-center gap-2">
                <span class="avatar-chip">{{ $ini }}</span>
                <span>{{ $u->first_name }} {{ $u->last_name }}</span>
              </span>
            </td>
            <td>{{ $u->email }}</td>
            <td>{{ $u->cargo }}</td>
            <td class="text-secondary">{{ $u->last_login?->timezone(config('app.timezone'))->format('d/m/Y h:i a') ?? 'Nunca' }}</td>
            <td>
              @if (! $u->active) <span class="badge bg-secondary">Desactivado</span>
              @elseif ($u->locked_until?->isFuture()) <span class="badge bg-warning text-dark">Bloqueado</span>
              @else <span class="badge bg-success">Activo</span> @endif
            </td>
            <td class="text-end pe-4"><i class="fa-solid fa-chevron-right row-chevron"></i></td>
          </tr>
        @endforeach
        <tr data-filter-empty hidden>
          <td colspan="6" class="text-center text-muted py-5">
            <div class="mb-2">No hay usuarios que coincidan con el filtro aplicado.</div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-filter-reset>Mostrar todo</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
@endsection
