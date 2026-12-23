@extends('layouts.web')

@section('titulo', 'Panel de Control')

@section('contenido')
@php
  $u = auth()->user();
  $hora = now()->timezone(config('app.timezone'))->hour;
  $saludo = $hora < 12 ? 'Buenos días' : ($hora < 18 ? 'Buenas tardes' : 'Buenas noches');
  $alerta = $r && ($r['bloqueadas'] || $r['denegados']);
  $accesos = array_values(array_filter([
    $u->puede('CMS', 'write') ? ['Nuevo contenido', 'Redacte una noticia o actualice misión, visión e historia.', route('admin.contenidos.create'), 'fa-pen-nib text-primary', false] : null,
    $u->puede('CMS') ? ['Noticias y contenido', 'Revise lo publicado, borradores o elimine entradas.', route('admin.contenidos.index'), 'fa-newspaper text-danger', false] : null,
    $u->puede('CMS') ? ['Informes', 'Publique reportes de Sistema Educativo, Organizaciones e Instancias del Poder Popular (O.I.P.P) y Administración Activa (A.A).', route('admin.informes.index'), 'fa-file-pdf text-primary', false] : null,
    $u->puede('CMS') ? ['Base Normativa', 'Suba y administre leyes, reglamentos y ordenanzas del portal.', route('admin.normativas.index'), 'fa-scale-balanced text-primary', false] : null,
    $u->puede('CMS') ? ['Organigrama', 'Edite cargos, nombres, fotografías y descripciones del portal.', route('admin.organigrama.index'), 'fa-sitemap text-primary', false] : null,
    $u->puede('STATS') ? ['Monitoreo', 'Sesiones, accesos denegados y bloqueos.', route('admin.monitoreo'), 'fa-chart-line text-success', false] : null,
    $u->puede('USERS') ? ['Usuarios y accesos', 'Personal interno y permisos por módulo.', route('admin.usuarios.index'), 'fa-user-shield text-secondary', false] : null,
  ]));
  if (count($accesos) === 3) {
    $accesos[] = ['Portal público', 'Visite el sitio institucional para verificar las publicaciones.', url('/'), 'fa-globe text-success', true];
  }
  $totalContenido = ($publicados ?? 0) + ($borradores ?? 0);
  $soloCms = $publicados !== null && ! $r;
@endphp

<div class="welcome-banner">
  <div class="banner-top-row">
    <div class="system-status-badge">
      <span class="pulse-dot {{ $alerta ? 'alerta' : '' }}"></span>
      {{ $alerta ? 'Hay accesos que revisar' : 'Sistema operando con normalidad' }}
    </div>
    <div class="banner-date-pill">
      <i class="fa-regular fa-calendar"></i>
      <span id="bannerClockText">{{ ucfirst(now()->timezone(config('app.timezone'))->locale('es')->translatedFormat('l j \d\e F, Y · h:i a')) }}</span>
    </div>
  </div>
  <h1>{{ $saludo }}, {{ $u->nombre }}</h1>
  @if ($u->puede('CMS'))
    <p>Bienvenido al centro de gestión de contenidos del portal institucional. Desde este panel puede coordinar las publicaciones del sitio y supervisar su actividad.</p>
  @else
    <p>Bienvenido al panel de administración del sistema. Desde aquí puede gestionar usuarios, accesos, cargos y supervisar el monitoreo de sesiones.</p>
  @endif
  <div class="d-flex gap-2 flex-wrap">
    @if ($u->puede('CMS', 'write'))
      <a href="{{ route('admin.contenidos.create') }}" class="btn btn-light btn-sm fw-bold px-3 py-2 text-dark">Redactar contenido</a>
    @endif
    @if ($u->puede('CMS'))
      <a href="{{ route('admin.informes.index') }}" class="btn btn-outline-light btn-sm fw-bold px-3 py-2"><i class="fa-solid fa-file-pdf me-1"></i> Informes</a>
      <a href="{{ route('admin.normativas.index') }}" class="btn btn-outline-light btn-sm fw-bold px-3 py-2"><i class="fa-solid fa-scale-balanced me-1"></i> Base Normativa</a>
    @endif
    @if (! $u->puede('CMS') && $u->puede('USERS'))
      <a href="{{ route('admin.usuarios.index') }}" class="btn btn-light btn-sm fw-bold px-3 py-2 text-dark"><i class="fa-solid fa-user-shield me-1"></i> Usuarios y accesos</a>
    @endif
    @if (! $u->puede('CMS') && $u->puede('STATS'))
      <a href="{{ route('admin.monitoreo') }}" class="btn btn-outline-light btn-sm fw-bold px-3 py-2"><i class="fa-solid fa-chart-line me-1"></i> Monitoreo</a>
    @endif
    <a href="{{ url('/') }}" target="_blank" class="btn btn-danger btn-sm fw-bold px-3 py-2"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Ver el portal</a>
  </div>
</div>

@if ($soloCms)
  {{-- Distribución equilibrada cuando solo hay CMS (2 KPI): KPI + Accesos a la izquierda, Bitácora al lado derecho --}}
  <div class="row g-4 align-items-stretch">
    <div class="col-lg-7 d-flex flex-column gap-4">
      <div class="row g-3">
        <div class="col-sm-6 anim-enter anim-delay-1">
          <a href="{{ route('admin.contenidos.index') }}" class="kpi-card">
            <i class="fa-solid fa-globe kpi-icon-bg"></i>
            <div class="kpi-header-top"><span class="kpi-category">Portal / Publicado</span><span class="kpi-status-badge on">Activo</span></div>
            <div class="kpi-title">Contenidos publicados</div>
            <div class="kpi-value" data-countup="{{ $publicados }}">{{ $publicados }}</div>
            <div class="kpi-bar"><div style="width: 0%" data-width="{{ $totalContenido ? round($publicados * 100 / $totalContenido) : 0 }}%"></div></div>
            <p class="kpi-desc">Noticias y textos institucionales visibles hoy en el portal web.</p>
            <span class="kpi-cue">Ver publicaciones <i class="fa-solid fa-arrow-right"></i></span>
          </a>
        </div>
        <div class="col-sm-6 anim-enter anim-delay-2">
          <a href="{{ route('admin.contenidos.index') }}" class="kpi-card">
            <i class="fa-solid fa-file-pen kpi-icon-bg"></i>
            <div class="kpi-header-top"><span class="kpi-category">Redacción / Borrador</span><span class="kpi-status-badge">En curso</span></div>
            <div class="kpi-title">Borradores</div>
            <div class="kpi-value" data-countup="{{ $borradores }}">{{ $borradores }}</div>
            <div class="kpi-bar"><div style="width: 0%" data-width="{{ $totalContenido ? round($borradores * 100 / $totalContenido) : 0 }}%"></div></div>
            <p class="kpi-desc">Contenidos guardados que aún no se publican en el sitio.</p>
            <span class="kpi-cue">Revisar borradores <i class="fa-solid fa-arrow-right"></i></span>
          </a>
        </div>
      </div>

      <div class="card flex-grow-1 anim-enter anim-delay-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Accesos directos del sistema</span>
          <span class="badge bg-light">{{ count($accesos) }} {{ count($accesos) === 1 ? 'módulo' : 'módulos' }}</span>
        </div>
        <div class="card-body">
          <div class="row g-3">
            @foreach ($accesos as [$nombre, $texto, $link, $icono, $externo])
              <div class="col-sm-6">
                <a href="{{ $link }}" @if($externo) target="_blank" rel="noopener" @endif class="shortcut">
                  <div class="shortcut-top">
                    <span class="shortcut-icon"><i class="fa-solid {{ $icono }}"></i></span>
                    <i class="fa-solid {{ $externo ? 'fa-arrow-up-right-from-square' : 'fa-arrow-right' }} shortcut-arrow"></i>
                  </div>
                  <h6>{{ $nombre }}</h6>
                  <p>{{ $texto }}</p>
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5 anim-enter anim-delay-2">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Bitácora de actividad</span>
          <a href="{{ route('admin.contenidos.index') }}" class="small fw-semibold text-decoration-none">Ver todo <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <div class="card-body">
          @if ($actividad->isEmpty())
            <div class="text-center text-muted py-5">
              <i class="fa-regular fa-newspaper fs-3 mb-2 d-block opacity-50"></i>
              <span class="small">Aún no hay actividad en el contenido web.</span>
            </div>
          @else
            <div class="activity-timeline">
              @foreach ($actividad as $a)
                @php($esOrg = ($a->tipo_code ?? '') === 'ORG_CHART')
                <div class="activity-item">
                  <div class="activity-dot {{ $loop->first ? 'accent' : '' }}"></div>
                  @if ($esOrg)
                    <p><strong>{{ $a->autor }}</strong> actualizó <a href="{{ route('admin.organigrama.index') }}" class="fw-semibold text-decoration-none">{{ $a->title }}</a>.</p>
                  @else
                    <p><strong>{{ $a->autor }}</strong> {{ $a->published ? 'publicó' : 'guardó como borrador' }} <a href="{{ route('admin.contenidos.edit', $a->id) }}" class="fw-semibold text-decoration-none">{{ $a->title }}</a>.</p>
                  @endif
                  <div class="activity-meta">
                    <span class="activity-time"><i class="fa-regular fa-clock"></i> {{ \Illuminate\Support\Carbon::parse($a->updated_at)->locale('es')->diffForHumans() }}</span>
                    @if ($esOrg)
                      <span class="badge">Organigrama</span>
                    @else
                      <span class="badge {{ $a->published ? 'bg-success' : 'bg-secondary' }}">{{ $a->published ? 'Publicado' : 'Borrador' }}</span>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>

@elseif ($publicados !== null)
  {{-- Usuario con CMS + STATS: 3 KPI completas arriba, Bitácora primero a la izquierda y Accesos directos a la derecha --}}
  <div class="row g-3 mb-4">
    <div class="col-md-4 anim-enter anim-delay-1">
      <a href="{{ route('admin.contenidos.index') }}" class="kpi-card">
        <i class="fa-solid fa-globe kpi-icon-bg"></i>
        <div class="kpi-header-top"><span class="kpi-category">Portal / Publicado</span><span class="kpi-status-badge on">Activo</span></div>
        <div class="kpi-title">Contenidos publicados</div>
        <div class="kpi-value" data-countup="{{ $publicados }}">{{ $publicados }}</div>
        <div class="kpi-bar"><div style="width: 0%" data-width="{{ $totalContenido ? round($publicados * 100 / $totalContenido) : 0 }}%"></div></div>
        <p class="kpi-desc">Noticias y textos institucionales visibles hoy en el portal web.</p>
        <span class="kpi-cue">Ver publicaciones <i class="fa-solid fa-arrow-right"></i></span>
      </a>
    </div>
    <div class="col-md-4 anim-enter anim-delay-2">
      <a href="{{ route('admin.contenidos.index') }}" class="kpi-card">
        <i class="fa-solid fa-file-pen kpi-icon-bg"></i>
        <div class="kpi-header-top"><span class="kpi-category">Redacción / Borrador</span><span class="kpi-status-badge">En curso</span></div>
        <div class="kpi-title">Borradores</div>
        <div class="kpi-value" data-countup="{{ $borradores }}">{{ $borradores }}</div>
        <div class="kpi-bar"><div style="width: 0%" data-width="{{ $totalContenido ? round($borradores * 100 / $totalContenido) : 0 }}%"></div></div>
        <p class="kpi-desc">Contenidos guardados que aún no se publican en el sitio.</p>
        <span class="kpi-cue">Revisar borradores <i class="fa-solid fa-arrow-right"></i></span>
      </a>
    </div>
    <div class="col-md-4 anim-enter anim-delay-3">
      <a href="{{ route('admin.monitoreo', ['ver' => 'sesiones']) }}" class="kpi-card">
        <i class="fa-solid fa-shield-halved kpi-icon-bg"></i>
        <div class="kpi-header-top"><span class="kpi-category">Sistema / Sesiones</span><span class="kpi-status-badge {{ $alerta ? 'alerta' : 'on' }}">{{ $alerta ? 'Revisar' : 'Normal' }}</span></div>
        <div class="kpi-title">Sesiones abiertas</div>
        <div class="kpi-value" data-countup="{{ $r['sesiones'] }}">{{ $r['sesiones'] }}</div>
        <div class="kpi-bar"><div style="width: 0%" data-width="100%"></div></div>
        <p class="kpi-desc">{{ $r['bloqueadas'] }} {{ $r['bloqueadas'] === 1 ? 'cuenta bloqueada' : 'cuentas bloqueadas' }} y {{ $r['denegados'] }} {{ $r['denegados'] === 1 ? 'acceso denegado' : 'accesos denegados' }} en las últimas 24 horas.</p>
        <span class="kpi-cue">Ir a monitoreo <i class="fa-solid fa-arrow-right"></i></span>
      </a>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-5 anim-enter anim-delay-3">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Bitácora de actividad</span>
          <a href="{{ route('admin.contenidos.index') }}" class="small fw-semibold text-decoration-none">Ver todo <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>
        <div class="card-body">
          @if ($actividad->isEmpty())
            <div class="text-center text-muted py-4">
              <i class="fa-regular fa-newspaper fs-3 mb-2 d-block opacity-50"></i>
              <span class="small">Aún no hay actividad en el contenido web.</span>
            </div>
          @else
            <div class="activity-timeline">
              @foreach ($actividad as $a)
                @php($esOrg = ($a->tipo_code ?? '') === 'ORG_CHART')
                <div class="activity-item">
                  <div class="activity-dot {{ $loop->first ? 'accent' : '' }}"></div>
                  @if ($esOrg)
                    <p><strong>{{ $a->autor }}</strong> actualizó <a href="{{ route('admin.organigrama.index') }}" class="fw-semibold text-decoration-none">{{ $a->title }}</a>.</p>
                  @else
                    <p><strong>{{ $a->autor }}</strong> {{ $a->published ? 'publicó' : 'guardó como borrador' }} <a href="{{ route('admin.contenidos.edit', $a->id) }}" class="fw-semibold text-decoration-none">{{ $a->title }}</a>.</p>
                  @endif
                  <div class="activity-meta">
                    <span class="activity-time"><i class="fa-regular fa-clock"></i> {{ \Illuminate\Support\Carbon::parse($a->updated_at)->locale('es')->diffForHumans() }}</span>
                    @if ($esOrg)
                      <span class="badge">Organigrama</span>
                    @else
                      <span class="badge {{ $a->published ? 'bg-success' : 'bg-secondary' }}">{{ $a->published ? 'Publicado' : 'Borrador' }}</span>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-7 anim-enter anim-delay-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Accesos directos del sistema</span>
          <span class="badge bg-light">{{ count($accesos) }} {{ count($accesos) === 1 ? 'módulo' : 'módulos' }}</span>
        </div>
        <div class="card-body">
          <div class="row g-3">
            @foreach ($accesos as [$nombre, $texto, $link, $icono, $externo])
              <div class="col-sm-6">
                <a href="{{ $link }}" @if($externo) target="_blank" rel="noopener" @endif class="shortcut">
                  <div class="shortcut-top">
                    <span class="shortcut-icon"><i class="fa-solid {{ $icono }}"></i></span>
                    <i class="fa-solid {{ $externo ? 'fa-arrow-up-right-from-square' : 'fa-arrow-right' }} shortcut-arrow"></i>
                  </div>
                  <h6>{{ $nombre }}</h6>
                  <p>{{ $texto }}</p>
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

@else
  {{-- Solo sistema (STATS / USERS sin CMS): tarjeta de sesiones + accesos directos lado a lado --}}
  <div class="row g-4 align-items-stretch">
    @if ($r)
      <div class="col-lg-4 anim-enter anim-delay-1">
        <a href="{{ route('admin.monitoreo', ['ver' => 'sesiones']) }}" class="kpi-card">
          <i class="fa-solid fa-shield-halved kpi-icon-bg"></i>
          <div class="kpi-header-top"><span class="kpi-category">Sistema / Sesiones</span><span class="kpi-status-badge {{ $alerta ? 'alerta' : 'on' }}">{{ $alerta ? 'Revisar' : 'Normal' }}</span></div>
          <div class="kpi-title">Sesiones abiertas</div>
          <div class="kpi-value" data-countup="{{ $r['sesiones'] }}">{{ $r['sesiones'] }}</div>
          <div class="kpi-bar"><div style="width: 0%" data-width="100%"></div></div>
          <p class="kpi-desc">{{ $r['bloqueadas'] }} {{ $r['bloqueadas'] === 1 ? 'cuenta bloqueada' : 'cuentas bloqueadas' }} y {{ $r['denegados'] }} {{ $r['denegados'] === 1 ? 'acceso denegado' : 'accesos denegados' }} en las últimas 24 horas.</p>
          <span class="kpi-cue">Ir a monitoreo <i class="fa-solid fa-arrow-right"></i></span>
        </a>
      </div>
    @endif
    <div class="{{ $r ? 'col-lg-8' : 'col-12' }} anim-enter anim-delay-2">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Accesos directos del sistema</span>
          <span class="badge bg-light">{{ count($accesos) }} {{ count($accesos) === 1 ? 'módulo' : 'módulos' }}</span>
        </div>
        <div class="card-body">
          <div class="row g-3">
            @foreach ($accesos as [$nombre, $texto, $link, $icono, $externo])
              <div class="col-sm-6">
                <a href="{{ $link }}" @if($externo) target="_blank" rel="noopener" @endif class="shortcut">
                  <div class="shortcut-top">
                    <span class="shortcut-icon"><i class="fa-solid {{ $icono }}"></i></span>
                    <i class="fa-solid {{ $externo ? 'fa-arrow-up-right-from-square' : 'fa-arrow-right' }} shortcut-arrow"></i>
                  </div>
                  <h6>{{ $nombre }}</h6>
                  <p>{{ $texto }}</p>
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>
@endif
@endsection
