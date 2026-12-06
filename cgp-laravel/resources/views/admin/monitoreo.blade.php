@extends('layouts.web')

@section('titulo', 'Monitoreo del sistema')

@section('contenido')
@php
  $u = auth()->user();
  $puedeGestionar = $u->puede('ACCESS', 'write');
  $zona = config('app.timezone');
  $fecha = fn ($f) => \Illuminate\Support\Carbon::parse($f)->timezone($zona)->format('d/m/Y h:i a');
  $navegador = function (?string $ua) {
    $ua = (string) $ua;
    $nav = match (true) { str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') => 'Opera', str_contains($ua, 'Firefox/') => 'Firefox', str_contains($ua, 'Chrome/') => 'Chrome', str_contains($ua, 'Safari/') => 'Safari', default => 'Otro' };
    $so = match (true) { str_contains($ua, 'Android') => 'Android', str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS', str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Mac OS') => 'macOS', str_contains($ua, 'Linux') => 'Linux', default => '' };
    return trim("$nav $so") ?: 'Desconocido';
  };
  $iconoNav = function (?string $ua) {
    $ua = (string) $ua;
    return match (true) {
      str_contains($ua, 'Edg/') => 'fa-brands fa-edge text-primary',
      str_contains($ua, 'Firefox/') => 'fa-brands fa-firefox-browser text-danger',
      str_contains($ua, 'Chrome/') => 'fa-brands fa-chrome text-primary',
      str_contains($ua, 'Safari/') => 'fa-brands fa-safari text-primary',
      default => 'fa-solid fa-desktop text-secondary',
    };
  };
  $nivel = fn ($e) => ! $e ? 'Sin acceso' : (($e['can_delete'] ?? false) ? 'Total' : (($e['can_write'] ?? false) ? 'Lectura y escritura' : (($e['can_read'] ?? false) ? 'Solo lectura' : 'Sin acceso')));
  $pestanas = ['sesiones' => ['Sesiones abiertas', $r['sesiones']], 'bloqueos' => ['Cuentas bloqueadas', $r['bloqueadas']], 'denegados' => ['Accesos denegados y fallidos', null], 'permisos' => ['Cambios de permisos', null], 'historial' => ['Historial de ingresos', null]];
@endphp

<div class="stat-strip anim-enter">
  <a href="{{ route('admin.monitoreo', ['ver' => 'sesiones']) }}" class="{{ $ver === 'sesiones' ? 'active' : '' }}"><div class="stat-label">Sesiones abiertas</div><div class="stat-value" data-countup="{{ $r['sesiones'] }}">{{ $r['sesiones'] }}</div></a>
  <a href="{{ route('admin.monitoreo', ['ver' => 'bloqueos']) }}" class="{{ $ver === 'bloqueos' ? 'active' : '' }}"><div class="stat-label">Cuentas bloqueadas</div><div class="stat-value {{ $r['bloqueadas'] ? 'accent' : '' }}" data-countup="{{ $r['bloqueadas'] }}">{{ $r['bloqueadas'] }}</div></a>
  <a href="{{ route('admin.monitoreo', ['ver' => 'denegados']) }}" class="{{ $ver === 'denegados' ? 'active' : '' }}"><div class="stat-label">Accesos denegados (24 h)</div><div class="stat-value {{ $r['denegados'] ? 'accent' : '' }}" data-countup="{{ $r['denegados'] }}">{{ $r['denegados'] }}</div></a>
  <a href="{{ route('admin.monitoreo', ['ver' => 'permisos']) }}" class="{{ $ver === 'permisos' ? 'active' : '' }}"><div class="stat-label">Cambios de permisos (7 días)</div><div class="stat-value" data-countup="{{ $r['permisos'] }}">{{ $r['permisos'] }}</div></a>
</div>

<div class="module-band anim-enter anim-delay-1">
  <div class="module-band-main">
    <div class="module-eyebrow"><i class="fa-solid fa-shield-halved"></i> Seguridad y Auditoría · Sistema</div>
    <p class="module-band-desc">Supervisión de sesiones activas, bloqueos preventivos, intentos denegados y registro de permisos.</p>
  </div>
  <div class="module-band-side">
    <div class="module-metrics">
      <div class="module-metric">
        <div class="module-metric-val is-success"><span class="module-dot success"></span>{{ $r['usuarios'] }}</div>
        <div class="module-metric-lbl">Activos</div>
      </div>
      @if ($disco)
        <div class="module-metric">
          <div class="module-metric-val is-blue">{{ $disco['usado'] }}%</div>
          <div class="module-metric-lbl">Disco · {{ number_format($disco['libre'] / 1073741824, 1) }} GB libres</div>
        </div>
      @endif
      <div class="module-metric">
        <div class="module-metric-val" style="font-size:1rem;">{{ now()->timezone($zona)->format('h:i a') }}</div>
        <div class="module-metric-lbl">Servidor · {{ now()->timezone($zona)->format('d/m/Y') }}</div>
      </div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="this.querySelector('i').classList.add('fa-spin'); location.reload();"><i class="fa-solid fa-arrows-rotate me-1"></i> Actualizar</button>
  </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3 anim-enter anim-delay-1">
  @foreach ($pestanas as $clave => [$nombre, $n])
    <a href="{{ route('admin.monitoreo', ['ver' => $clave]) }}" class="btn btn-sm px-3 {{ $ver === $clave ? 'btn-dark' : 'btn-outline-secondary' }}">{{ $nombre }}@if ($n) <span class="badge bg-secondary ms-1">{{ $n }}</span>@endif</a>
  @endforeach
</div>

<div class="card border-0 shadow-sm rounded-3 overflow-hidden anim-enter anim-delay-2" data-filter-root>
  @if ($filas->isNotEmpty())
    <div class="filter-toolbar">
      <div class="small fw-semibold text-primary-cgp">{{ $pestanas[$ver][0] }}</div>
      <div class="d-flex align-items-center gap-2 ms-auto">
        <span class="small text-muted fw-semibold d-none d-md-inline" data-filter-count></span>
        <div class="filter-search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" placeholder="Filtrar registros…" data-filter-search aria-label="Filtrar registros">
          <button type="button" class="filter-clear-btn" data-filter-clear aria-label="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i></button>
        </div>
      </div>
    </div>
  @endif

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" style="font-size: .9rem;">
      @if ($ver === 'sesiones')
        <thead class="table-light"><tr><th class="ps-4">Usuario</th><th>Equipo</th><th>IP</th><th>Última actividad</th><th></th></tr></thead>
        <tbody>
          @forelse ($filas as $f)
            <tr data-filter-row>
              <td class="ps-4"><strong>{{ $f->first_name }} {{ $f->last_name }}</strong><div class="text-muted small">{{ $f->email }}</div></td>
              <td><i class="{{ $iconoNav($f->user_agent) }} me-1"></i> {{ $navegador($f->user_agent) }}</td>
              <td class="text-nowrap"><code>{{ $f->ip_address }}</code></td>
              <td class="text-nowrap">{{ \Illuminate\Support\Carbon::createFromTimestamp($f->last_activity)->timezone($zona)->format('d/m/Y h:i a') }}</td>
              <td class="text-end pe-4">
                @if ($f->id === $miSesion) <span class="badge bg-success">Esta sesión</span>
                @elseif ($puedeGestionar)
                  <form method="POST" action="{{ route('admin.monitoreo.cerrar', $f->id) }}" onsubmit="return confirm('¿Cerrar la sesión de {{ $f->first_name }} {{ $f->last_name }}? Tendrá que volver a iniciar sesión.')">@csrf<button class="btn btn-sm btn-outline-danger">Cerrar sesión</button></form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-5">No hay sesiones abiertas.</td></tr>
          @endforelse
          <tr data-filter-empty hidden><td colspan="5" class="text-center text-muted py-4">Sin coincidencias para la búsqueda.</td></tr>
        </tbody>

      @elseif ($ver === 'bloqueos')
        <thead class="table-light"><tr><th class="ps-4">Usuario</th><th>Bloqueada hasta</th><th></th></tr></thead>
        <tbody>
          @forelse ($filas as $f)
            <tr data-filter-row>
              <td class="ps-4"><a href="{{ route('admin.usuarios.show', $f->id) }}" class="fw-bold text-decoration-none">{{ $f->first_name }} {{ $f->last_name }}</a><div class="text-muted small">{{ $f->email }}</div></td>
              <td>{{ $fecha($f->locked_until) }} <span class="text-muted small">(por intentos fallidos)</span></td>
              <td class="text-end pe-4">
                @if ($puedeGestionar)
                  <form method="POST" action="{{ route('admin.monitoreo.desbloquear', $f->id) }}">@csrf<button class="btn btn-sm btn-cgp">Desbloquear</button></form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-center text-muted py-5">No hay cuentas bloqueadas.</td></tr>
          @endforelse
          <tr data-filter-empty hidden><td colspan="3" class="text-center text-muted py-4">Sin coincidencias para la búsqueda.</td></tr>
        </tbody>

      @elseif ($ver === 'denegados')
        <thead class="table-light"><tr><th class="ps-4">Fecha</th><th>Usuario</th><th>Qué se intentó</th><th>Módulo</th><th>IP</th></tr></thead>
        <tbody>
          @forelse ($filas as $f)
            @php($meta = json_decode($f->client_meta, true) ?: [])
            <tr data-filter-row>
              <td class="ps-4 text-nowrap text-secondary">{{ $fecha($f->logged_at) }}</td>
              <td>{{ $f->usuario ?? 'Desconocido' }}</td>
              <td><code class="small">{{ $f->endpoint }}</code></td>
              <td>{{ $f->modulo ?? '—' }}</td>
              <td class="text-nowrap">{{ $meta['ip'] ?? '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-5">Sin registros.</td></tr>
          @endforelse
          <tr data-filter-empty hidden><td colspan="5" class="text-center text-muted py-4">Sin coincidencias para la búsqueda.</td></tr>
        </tbody>

      @elseif ($ver === 'permisos')
        <thead class="table-light"><tr><th class="ps-4">Fecha</th><th>Quién lo hizo</th><th>A quién</th><th>Módulo</th><th>Cambio</th></tr></thead>
        <tbody>
          @forelse ($filas as $f)
            @php($antes = json_decode($f->before_state, true))
            @php($despues = json_decode($f->after_state, true))
            <tr data-filter-row>
              <td class="ps-4 text-nowrap text-secondary">{{ $fecha($f->logged_at) }}</td>
              <td>{{ $f->admin }}</td>
              <td><a href="{{ route('admin.usuarios.show', $f->afectado_id) }}" class="text-decoration-none">{{ $f->afectado }}</a></td>
              <td>{{ $f->modulo }}</td>
              <td>
                @if (isset($despues['can_read']))
                  {{ $nivel($antes) }} <i class="fa-solid fa-arrow-right mx-1 text-muted small"></i> <strong>{{ $nivel($despues) }}</strong>
                @elseif (isset($despues['sesion_abierta'])) Sesión cerrada por un administrador
                @elseif (isset($despues['bloqueada'])) Cuenta desbloqueada
                @else {{ $f->action }} @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-5">Sin cambios registrados.</td></tr>
          @endforelse
          <tr data-filter-empty hidden><td colspan="5" class="text-center text-muted py-4">Sin coincidencias para la búsqueda.</td></tr>
        </tbody>

      @else
        <thead class="table-light"><tr><th class="ps-4">Ingreso</th><th>Usuario</th><th>Módulo</th><th>Equipo / IP</th><th>Salida</th></tr></thead>
        <tbody>
          @forelse ($filas as $f)
            @php($meta = json_decode($f->client_meta, true) ?: [])
            <tr data-filter-row>
              <td class="ps-4 text-nowrap text-secondary">{{ $fecha($f->created_at) }}</td>
              <td><strong>{{ $f->first_name }} {{ $f->last_name }}</strong><div class="text-muted small">{{ $f->email }}</div></td>
              <td>{{ ($meta['modulo'] ?? '') === 'oac' ? 'Atención al Ciudadano' : (($meta['modulo'] ?? '') === 'admin' ? 'Administración' : '—') }}</td>
              <td><i class="{{ $iconoNav($meta['ua'] ?? '') }} me-1"></i> {{ $navegador($meta['ua'] ?? '') }} · {{ $meta['ip'] ?? '—' }}</td>
              <td class="text-nowrap">
                @if ($f->closed_at) {{ $fecha($f->closed_at) }}
                @elseif (\Illuminate\Support\Carbon::parse($f->expires_at)->isPast()) <span class="text-muted">Expiró</span>
                @else <span class="badge bg-success">Abierta</span> @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-5">Sin ingresos registrados.</td></tr>
          @endforelse
          <tr data-filter-empty hidden><td colspan="5" class="text-center text-muted py-4">Sin coincidencias para la búsqueda.</td></tr>
        </tbody>
      @endif
    </table>
  </div>
</div>
<p class="small text-muted mt-2">Se muestran los últimos 100 registros. Los eventos de seguridad no se pueden borrar.</p>
@endsection
