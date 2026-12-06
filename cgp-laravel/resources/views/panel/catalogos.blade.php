@extends(request()->is('admin', 'admin/*') ? 'layouts.web' : 'layouts.oac')

@section('titulo', 'Catálogos')

@section('contenido')
<div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid var(--brand) !important;">
  <div class="card-body py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="text-uppercase fw-bold small mb-1" style="font-size:.68rem;letter-spacing:.12em;color:var(--brand);"><i class="fa-solid fa-layer-group me-1"></i> Catálogos Institucionales</div>
      <p class="text-muted mb-0 small" style="text-align:left !important;">Listas que alimentan el formulario público y el panel. Los registros no se borran: se desactivan para no afectar expedientes anteriores.</p>
    </div>
    <span class="badge bg-light">{{ count($catalogos) }} {{ count($catalogos) === 1 ? 'lista' : 'listas' }}</span>
  </div>
</div>
<div class="row g-3">
  @foreach ($catalogos as $slug => $c)
    <div class="col-md-6 col-xl-4">
      <a href="{{ route($mod.'.catalogos.show', $slug) }}" class="card card-kpi border-0 shadow-sm h-100 text-decoration-none">
        <div class="card-body p-4">
          <h6 class="fw-bold text-primary-cgp mb-1">{{ $c['titulo'] }}</h6>
          <span class="text-muted small">{{ $c['total'] }} registros</span>
        </div>
      </a>
    </div>
  @endforeach
</div>
@endsection
