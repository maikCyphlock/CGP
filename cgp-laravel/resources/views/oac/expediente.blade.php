@extends('layouts.oac')

@section('titulo', 'Expediente '.$e->case_number)

@section('contenido')
@php
  $tz  = config('app.timezone');
  $cd  = $c->contact_data ?? [];
  $fecha = fn ($f) => $f ? \Illuminate\Support\Carbon::parse($f)->timezone($tz)->format('d/m/Y h:i a') : '—';
  $fechaCorta = fn ($f) => $f ? \Illuminate\Support\Carbon::parse($f)->timezone($tz)->format('d/m/Y') : '—';
  $dato = fn ($label, $valor) => '<div class="col-12 col-sm-6 col-lg-4 min-w-0"><div class="text-muted small">'.e($label).'</div><div class="fw-semibold texto-ajustable">'.(filled($valor) ? e($valor) : '—').'</div></div>';

  // Fases / estados del trámite alineados con el procedimiento de la DAC
  $etiquetasFaseEstado = \App\Support\DacEstados::ETIQUETAS;

  // Opciones para Unidad interna de la Contraloría (UAI)
  $unidadesInternasContraloria = [
    'Unidad de Auditoría Interna (UAI)',
  ];

  $seccionesPermitidas = array_filter([
    'seccion-historial',
    'seccion-expediente',
    'seccion-valoracion-asignacion',
    $puedeEscribir ? 'seccion-remision-notificacion' : null,
  ]);

  $seccionActiva = old('_seccion_activa')
    ?? session('seccion_activa')
    ?? session('tab')
    ?? request('seccion');

  // Compatibilidad con nombres anteriores si vienen en old() o query/hash
  $mapaCompatibilidad = [
    'seccion-ciudadano'  => 'seccion-expediente',
    'seccion-tramite'    => 'seccion-expediente',
    'seccion-soportes'   => 'seccion-expediente',
    'seccion-asignacion' => 'seccion-valoracion-asignacion',
    'seccion-derivacion' => 'seccion-remision-notificacion',
    'seccion-respuesta'  => 'seccion-remision-notificacion',
  ];
  if (isset($mapaCompatibilidad[$seccionActiva])) {
    $seccionActiva = $mapaCompatibilidad[$seccionActiva];
  }

  $tieneErrorActuacion = $errors->hasAny(['estatus', 'referral_unit_id', 'referral_letter_url', 'desde'])
    || ($errors->has('nota') && old('_seccion_activa') === 'seccion-historial');

  $tieneErrorClasificacion = $errors->hasAny(['irregularity_type_id', 'analyst_notes']);
  $tieneErrorAsignacion    = $errors->hasAny(['funcionario_id', 'assigned_unit_id', 'assigned_position_id', 'assigned_user_id', 'assignment_notes']);
  $tieneErrorDerivacion    = $errors->hasAny(['deriv_scope', 'deriv_dest_type', 'deriv_unit', 'deriv_external_entity', 'deriv_office_number', 'deriv_office_date', 'deriv_letter_url', 'deriv_fundamento', 'deriv_recaudos', 'deriv_citizen_notified']);
  $tieneErrorRespuesta     = $errors->hasAny(['remision_id', 'response_type', 'response_date', 'is_competencia', 'referred_entity', 'legal_basis', 'office_circular', 'subsanation_days', 'viabilidad_result', 'response_text', 'issued_by_name', 'issued_by_cargo']);

  if (!$seccionActiva && $errors->any()) {
    if ($tieneErrorActuacion) {
      $seccionActiva = 'seccion-historial';
    } elseif ($tieneErrorClasificacion || $tieneErrorAsignacion) {
      $seccionActiva = 'seccion-valoracion-asignacion';
    } elseif ($tieneErrorDerivacion || $tieneErrorRespuesta) {
      $seccionActiva = 'seccion-remision-notificacion';
    }
  }

  if (!in_array($seccionActiva, $seccionesPermitidas, true)) {
    $seccionActiva = 'seccion-historial';
  }
@endphp

<style>
  .seccion-expediente {
    animation: fadeInSeccion 0.18s ease-in-out;
    max-width: 100%;
    min-width: 0;
  }
  @keyframes fadeInSeccion {
    from { opacity: 0; transform: translateY(4px); }
    to   { opacity: 1; transform: translateY(0); }
  }
  .texto-ajustable {
    overflow-wrap: anywhere;
    word-break: break-word;
    max-width: 100%;
  }
  .badge-fase-estado {
    display: inline-block;
    max-width: 100%;
    white-space: normal;
    text-align: left;
    line-height: 1.35;
    padding: 6px 12px;
    border-radius: 8px;
    font-weight: 600;
  }
  .seccion-titulo {
    font-size: 1.05rem;
    font-weight: 700;
    color: #0d1b3e;
    margin-bottom: 2px;
    overflow-wrap: anywhere;
  }
  .seccion-subtitulo {
    font-size: 0.82rem;
    color: #64748b;
    margin-bottom: 0;
    overflow-wrap: anywhere;
  }
  .barra-acciones {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 8px 10px;
    margin-bottom: 20px;
    max-width: 100%;
  }
  .barra-acciones .btn-accion {
    font-size: 0.82rem;
    font-weight: 600;
    padding: 7px 15px;
    border-radius: 8px;
    border: 1px solid transparent;
    background: #ffffff;
    color: #334155;
    text-decoration: none;
    transition: all 0.15s ease-in-out;
    max-width: 100%;
    white-space: normal;
    text-align: left;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
  }
  .barra-acciones .btn-accion:hover {
    background: #f8fafc;
    color: #0f172a;
    border-color: #cbd5e1;
  }
  .barra-acciones .btn-accion.activo {
    background: #0d1b3e;
    color: #ffffff !important;
    border-color: #0d1b3e;
    box-shadow: 0 2px 5px rgba(13, 27, 62, 0.2);
  }
  /* Avisos Institucionales Desplegables (Azules Institucionales y Grises) */
  .aviso-institucional {
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    box-shadow: 0 1px 3px rgba(13, 27, 62, 0.04);
    overflow: hidden;
    margin-bottom: 12px;
  }
  .aviso-institucional.aviso-azul {
    background: #f0f5fb;
    border-color: #bfdbfe;
    border-left: 4px solid #0d1b3e;
  }
  .aviso-institucional.aviso-azul-secundario {
    background: #f4f8fc;
    border-color: #cbd5e1;
    border-left: 4px solid #1e40af;
  }
  .aviso-institucional.aviso-gris {
    background: #f8fafc;
    border-color: #e2e8f0;
    border-left: 4px solid #64748b;
  }
  .aviso-header-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 8px 14px;
    background: transparent;
    border: none;
    text-align: left;
    cursor: pointer;
    font-size: 0.88rem;
    color: #0d1b3e;
    transition: background-color 0.15s ease-in-out;
  }
  .aviso-header-btn:hover {
    background-color: rgba(13, 27, 62, 0.03);
  }
  .aviso-header-btn:focus-visible {
    outline: 2px solid #0d1b3e;
    outline-offset: -2px;
  }
  .aviso-chevron {
    transition: transform 0.2s ease-in-out;
    color: #475569;
    font-size: 0.78rem;
  }
  .aviso-header-btn.collapsed .aviso-chevron {
    transform: rotate(180deg);
  }
  .aviso-contenido {
    padding: 8px 14px 11px 14px;
    font-size: 0.85rem;
    color: #334155;
    border-top: 1px solid rgba(203, 213, 225, 0.6);
    line-height: 1.5;
  }
  .badge-institucional-azul {
    background-color: #0d1b3e;
    color: #ffffff;
    font-weight: 600;
    font-size: 0.76rem;
    padding: 4px 9px;
    border-radius: 6px;
  }
  .badge-institucional-azul-soft {
    background-color: #dbeafe;
    color: #1e40af;
    border: 1px solid #bfdbfe;
    font-weight: 600;
    font-size: 0.76rem;
    padding: 3px 8px;
    border-radius: 6px;
  }
  .badge-institucional-gris {
    background-color: #64748b;
    color: #ffffff;
    font-weight: 600;
    font-size: 0.76rem;
    padding: 4px 9px;
    border-radius: 6px;
  }
  .hist-tabla td {
    vertical-align: top;
    padding: 10px 12px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.88rem;
  }
  .hist-tabla tr:last-child td { border-bottom: none; }
  .hist-tabla .hist-accion { font-weight: 600; color: #0d1b3e; overflow-wrap: anywhere; }
  .hist-tabla .hist-fecha { white-space: nowrap; color: #64748b; font-size: 0.8rem; }
  .hist-tabla .hist-usuario { color: #475569; font-size: 0.8rem; overflow-wrap: anywhere; }
  .hist-nota { font-size: 0.85rem; color: #374151; white-space: pre-wrap; overflow-wrap: anywhere; word-break: break-word; margin-top: 4px; }
  .card-seccion {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 1px 4px rgba(0,0,0,0.04);
    margin-bottom: 24px;
    max-width: 100%;
    overflow: hidden;
  }
  .card-seccion-header {
    padding: 16px 20px 12px;
    border-bottom: 1px solid #f1f5f9;
  }
  .card-seccion-body {
    padding: 20px;
    max-width: 100%;
  }
  @media (max-width: 575.98px) {
    .card-seccion-header { padding: 14px 14px 10px; }
    .card-seccion-body { padding: 14px; }
  }
  .form-label-sm { font-size: 0.83rem; font-weight: 600; margin-bottom: 4px; color: #374151; overflow-wrap: anywhere; }
  .req { color: #dc2626; }
  .ficha-asignacion {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    max-width: 100%;
  }
  .dato-label { font-size: 0.78rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
  .dato-valor { font-size: 0.95rem; font-weight: 700; color: #0d1b3e; overflow-wrap: anywhere; word-break: break-word; }
  .checklist-deriv label { font-size: 0.87rem; overflow-wrap: anywhere; }
  .guia-manual-pasos {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 14px;
    font-size: 0.82rem;
  }
  .guia-manual-pasos ol {
    margin: 6px 0 0;
    padding-left: 18px;
    color: #1e293b;
  }
  .guia-manual-pasos li { margin-bottom: 3px; overflow-wrap: anywhere; }
</style>

{{-- ── Cabecera institucional del Expediente ── --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('oac.expedientes.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="fa-solid fa-arrow-left me-1"></i> Volver al listado
  </a>
</div>
@if ($errors->any())
  <div class="alert alert-danger alert-dismissible fade show py-2 mb-3" role="alert">
    <strong>Revise los siguientes errores:</strong>
    <ul class="mb-0 mt-1">
      @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif

{{-- ── Banner Regla de Negocio: Lapso de Anticipación para Confirmar Datos ── --}}
@if ($e->data_confirmed_at)
  <div class="aviso-institucional aviso-azul mb-3">
    <button type="button" class="aviso-header-btn" data-bs-toggle="collapse" data-bs-target="#collapseAvisoAnticipacion" aria-expanded="true" aria-controls="collapseAvisoAnticipacion">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <strong>Conformidad de datos validada</strong>
        <span class="badge-institucional-azul">Validado por el ciudadano</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
        <span class="small text-muted d-none d-sm-inline" style="font-size: 0.76rem;">Desplegar / Cerrar</span>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 22px; height: 22px; background: rgba(13,27,62,0.06);">
          <i class="fa-solid fa-chevron-up aviso-chevron"></i>
        </span>
      </div>
    </button>
    <div class="collapse show" id="collapseAvisoAnticipacion">
      <div class="aviso-contenido">
        El denunciante revisó y confirmó sus datos el {{ $fecha($e->data_confirmed_at) }}.
      </div>
    </div>
  </div>
@elseif ($confirmacionVigente)
  <div class="aviso-institucional aviso-azul mb-3">
    <button type="button" class="aviso-header-btn" data-bs-toggle="collapse" data-bs-target="#collapseAvisoAnticipacion" aria-expanded="true" aria-controls="collapseAvisoAnticipacion">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <strong>Lapso de anticipación activo:</strong>
        <span class="badge-institucional-azul">Lapso activo ({{ $diasRestantesConfirmacion }} d)</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
        <span class="small text-muted d-none d-sm-inline" style="font-size: 0.76rem;">Desplegar / Cerrar</span>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 22px; height: 22px; background: rgba(13,27,62,0.06);">
          <i class="fa-solid fa-chevron-up aviso-chevron"></i>
        </span>
      </div>
    </button>
    <div class="collapse show" id="collapseAvisoAnticipacion">
      <div class="aviso-contenido">
        <div>El denunciante dispone de {{ $diasRestantesConfirmacion }} día(s) (hasta el {{ $fechaCorta($e->data_confirmation_deadline) }}) para revisar, validar o rectificar sus datos antes de la formalización del expediente.</div>
        @if ($puedeEscribir)
          <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="small text-muted">¿El ciudadano ya se presentó a verificar sus datos o consignar recaudos?</span>
            <form method="POST" action="{{ route('oac.expedientes.validarComparecencia', $e) }}" class="m-0">
              @csrf
              <button type="submit" class="btn btn-sm btn-cgp fw-bold py-1 px-3" onclick="return confirm('¿Confirmar que el ciudadano se presentó en sede, validó la conformidad de sus datos y entregó los documentos?');">
                Marcar comparecencia y entrega de documentos
              </button>
            </form>
          </div>
        @endif
      </div>
    </div>
  </div>
@elseif ($confirmacionVencida)
  <div class="aviso-institucional aviso-gris mb-3">
    <button type="button" class="aviso-header-btn" data-bs-toggle="collapse" data-bs-target="#collapseAvisoAnticipacion" aria-expanded="true" aria-controls="collapseAvisoAnticipacion">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <strong>Lapso de anticipación</strong>
        <span class="badge-institucional-gris">Lapso concluido</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
        <span class="small text-muted d-none d-sm-inline" style="font-size: 0.76rem;">Desplegar / Cerrar</span>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 22px; height: 22px; background: rgba(100,116,139,0.1);">
          <i class="fa-solid fa-chevron-up aviso-chevron"></i>
        </span>
      </div>
    </button>
    <div class="collapse show" id="collapseAvisoAnticipacion">
      <div class="aviso-contenido">
        Concluyó el {{ $fechaCorta($e->data_confirmation_deadline) }}. Expediente procedente para formalización administrativa.
      </div>
    </div>
  </div>
@endif

@if (!empty($subsanacionVigente))
  <div class="aviso-institucional aviso-azul-secundario mb-3">
    <button type="button" class="aviso-header-btn" data-bs-toggle="collapse" data-bs-target="#collapseAvisoSubsanacion" aria-expanded="true" aria-controls="collapseAvisoSubsanacion">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <strong>Lapso de subsanación activo (Oficio Circular N° 01-00-499):</strong>
        <span class="badge-institucional-azul-soft">En subsanación ({{ $diasHabilesSubsanacion }} d. hábiles)</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
        <span class="small text-muted d-none d-sm-inline" style="font-size: 0.76rem;">Desplegar / Cerrar</span>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 22px; height: 22px; background: rgba(30,64,175,0.08);">
          <i class="fa-solid fa-chevron-up aviso-chevron"></i>
        </span>
      </div>
    </button>
    <div class="collapse show" id="collapseAvisoSubsanacion">
      <div class="aviso-contenido">
        <div>Vence el {{ $fechaCorta($e->subsanation_deadline) }} ({{ $diasHabilesSubsanacion }} día(s) hábil(es) restante(s)).</div>
        @if ($e->subsanation_missing_docs)
          <div class="mt-1"><strong>Recaudos solicitados:</strong> {{ $e->subsanation_missing_docs }}</div>
        @endif
        @if ($puedeEscribir)
          <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="small text-muted">¿El ciudadano ya consignó los recaudos requeridos en sede OAC?</span>
            <form method="POST" action="{{ route('oac.expedientes.validarComparecencia', $e) }}" class="m-0">
              @csrf
              <button type="submit" class="btn btn-sm btn-cgp fw-bold py-1 px-3" onclick="return confirm('¿Confirmar la recepción de recaudos y comparecencia del ciudadano?');">
                Marcar recaudos consignados
              </button>
            </form>
          </div>
        @endif
      </div>
    </div>
  </div>
@elseif (!empty($subsanacionVencida))
  <div class="aviso-institucional aviso-gris mb-3">
    <button type="button" class="aviso-header-btn" data-bs-toggle="collapse" data-bs-target="#collapseAvisoSubsanacion" aria-expanded="true" aria-controls="collapseAvisoSubsanacion">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <strong>Lapso de subsanación vencido</strong>
        <span class="badge-institucional-gris">Subsanación vencida</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
        <span class="small text-muted d-none d-sm-inline" style="font-size: 0.76rem;">Desplegar / Cerrar</span>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 22px; height: 22px; background: rgba(100,116,139,0.1);">
          <i class="fa-solid fa-chevron-up aviso-chevron"></i>
        </span>
      </div>
    </button>
    <div class="collapse show" id="collapseAvisoSubsanacion">
      <div class="aviso-contenido">
        El plazo de 5 días hábiles concluyó el {{ $fechaCorta($e->subsanation_deadline) }} sin registro de subsanación. Puede procederse a inadmisión/archivo (<em>Improcedente / desestimado y archivado</em>).
      </div>
    </div>
  </div>
@endif

{{-- ══════════════════════════════════════════════════
     BARRA DE NAVEGACIÓN (HISTORIAL PRIMERO)
══════════════════════════════════════════════════ --}}
<div class="barra-acciones" role="tablist" aria-label="Secciones del expediente">
  <span class="text-muted small fw-semibold align-self-center me-1 d-none d-sm-inline">Sección:</span>
  <button type="button" data-target="seccion-historial" class="btn-accion {{ $seccionActiva === 'seccion-historial' ? 'activo' : '' }}" role="tab" aria-selected="{{ $seccionActiva === 'seccion-historial' ? 'true' : 'false' }}">Historial y Actuaciones</button>
  <button type="button" data-target="seccion-expediente" class="btn-accion {{ $seccionActiva === 'seccion-expediente' ? 'activo' : '' }}" role="tab" aria-selected="{{ $seccionActiva === 'seccion-expediente' ? 'true' : 'false' }}">Expediente</button>
  <button type="button" data-target="seccion-valoracion-asignacion" class="btn-accion {{ $seccionActiva === 'seccion-valoracion-asignacion' ? 'activo' : '' }}" role="tab" aria-selected="{{ $seccionActiva === 'seccion-valoracion-asignacion' ? 'true' : 'false' }}">Valoración y Asignación</button>
  @if ($puedeEscribir)
  <button type="button" data-target="seccion-remision-notificacion" class="btn-accion {{ $seccionActiva === 'seccion-remision-notificacion' ? 'activo' : '' }}" role="tab" aria-selected="{{ $seccionActiva === 'seccion-remision-notificacion' ? 'true' : 'false' }}">Remisión y Notificación</button>
  @endif
</div>

<div class="row g-4">
  {{-- ══════════════════════════════════════════════════
       CONTENIDO PRINCIPAL (UNA SECCIÓN VISIBLE A LA VEZ)
  ══════════════════════════════════════════════════ --}}
  <div class="col-12 col-xl-9 min-w-0">

    {{-- ══════════════════════════════════════════════════
         HISTORIAL Y ACTUACIONES (INCLUYE CIERRE)
    ══════════════════════════════════════════════════ --}}
    <div id="seccion-historial" class="card-seccion seccion-expediente {{ $seccionActiva !== 'seccion-historial' ? 'd-none' : '' }}" role="tabpanel">
      <div class="card-seccion-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
          <div class="seccion-titulo">Historial y Actuaciones del Expediente</div>
          <p class="seccion-subtitulo">Registro cronológico de diligencias, fases procedimentales y autos de cierre/archivo.</p>
        </div>
        @if ($puedeEscribir)
          <button class="btn btn-sm btn-cgp fw-semibold" type="button"
            data-bs-toggle="collapse" data-bs-target="#collapseRegistrarActuacion"
            aria-expanded="{{ $tieneErrorActuacion ? 'true' : 'false' }}"
            aria-controls="collapseRegistrarActuacion">
            + Registrar Actuación
          </button>
        @endif
      </div>

      @if ($puedeEscribir)
        <div class="collapse {{ $tieneErrorActuacion ? 'show' : '' }}" id="collapseRegistrarActuacion">
          <div class="p-3 p-sm-4 border-bottom" style="background: #f8fafc;">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
              <div class="min-w-0">
                <div class="fw-bold text-dark" style="font-size: 0.95rem;">Registrar Actuación o Fase del Trámite</div>
                <div class="text-muted small">Toda actuación queda asentada en orden cronológico con fecha, hora y funcionario responsable.</div>
              </div>
              <button type="button" class="btn-close flex-shrink-0" data-bs-toggle="collapse" data-bs-target="#collapseRegistrarActuacion" aria-label="Cerrar"></button>
            </div>

            <form method="POST" action="{{ route('oac.expedientes.actuar', $e) }}" class="bg-white p-3 rounded border">
              @csrf
              <input type="hidden" name="_seccion_activa" value="seccion-historial">
              <input type="hidden" name="desde" value="{{ $actual->code }}">

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-6 min-w-0">
                  <label class="form-label-sm" for="accion">Actuación / Fase del trámite</label>
                  <select name="estatus" id="accion" class="form-select form-select-sm @error('estatus') is-invalid @enderror">
                    <option value="">Constancia / diligencia en el trámite (sin cambiar estado)</option>
                    @foreach ($opciones as $code => $etiqueta)
                      <option value="{{ $code }}" @selected(old('estatus') === $code)>{{ $etiqueta }}</option>
                    @endforeach
                  </select>
                  <div id="ayuda-accion-manual" class="form-text texto-ajustable">Asienta una actuación o nota cronológica conservando el estado actual del expediente.</div>
                  @error('estatus') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div id="bloque-unidad" class="col-12 col-md-6 min-w-0" hidden>
                  <label class="form-label-sm">Dirección / Unidad a la que se remite <span class="req">*</span></label>
                  <select name="referral_unit_id" class="form-select form-select-sm @error('referral_unit_id') is-invalid @enderror">
                    <option value="">Seleccione…</option>
                    @foreach ($unidades as $un)
                      <option value="{{ $un->id }}" @selected(old('referral_unit_id') == $un->id)>{{ $un->name }}</option>
                    @endforeach
                  </select>
                  @error('referral_unit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div id="bloque-oficio" class="col-12 min-w-0" hidden>
                  <label class="form-label-sm">Enlace al oficio de remisión <span class="text-muted">(opcional)</span></label>
                  <input type="url" name="referral_letter_url" class="form-control form-control-sm @error('referral_letter_url') is-invalid @enderror" maxlength="300" placeholder="https://…" value="{{ old('referral_letter_url') }}">
                  @error('referral_letter_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div id="bloque-subsanacion" class="col-12 min-w-0" hidden>
                  <div class="p-3 rounded border bg-light">
                    <div class="fw-semibold small text-primary mb-2">Parámetros de Subsanación (Oficio Circular N° 01-00-499)</div>
                    <div class="row g-2">
                      <div class="col-12 col-md-4 min-w-0">
                        <label class="form-label-sm" for="subsanation_days_act">Días hábiles otorgados</label>
                        <input type="number" name="subsanation_days" id="subsanation_days_act" class="form-control form-control-sm" min="1" max="30" value="{{ old('subsanation_days', 5) }}">
                      </div>
                      <div class="col-12 col-md-8 min-w-0">
                        <label class="form-label-sm" for="subsanation_missing_docs">Recaudos o requisitos faltantes <span class="text-muted">(opcional)</span></label>
                        <input type="text" name="subsanation_missing_docs" id="subsanation_missing_docs" class="form-control form-control-sm" maxlength="1000" placeholder="Ej. Copia legible de C.I., carta firmada con huella…" value="{{ old('subsanation_missing_docs', $e->subsanation_missing_docs) }}">
                      </div>
                    </div>
                  </div>
                </div>

                <div id="bloque-aviso-cierre" class="col-12 min-w-0" hidden>
                  <div class="alert alert-warning py-2 px-3 mb-2 small texto-ajustable">
                    <strong>Cierre / Archivo o Improcedencia:</strong> debe quedar motivado por escrito. Para <em>Cerrado / archivado</em> registre el Auto de Cierre, Visto Bueno de la DAC y aprobación del Contralor(a) Municipal.
                  </div>
                  <div class="p-3 rounded border bg-light">
                    <div class="row g-2">
                      <div class="col-12 col-md-4 min-w-0">
                        <label class="form-label-sm" for="closure_auto_number">N° de Auto / Resolución</label>
                        <input type="text" name="closure_auto_number" id="closure_auto_number" class="form-control form-control-sm" maxlength="100" placeholder="Ej. CMP-DAC-AC-001-2026" list="dl_auto_cierre_sugeridos" value="{{ old('closure_auto_number', $e->closure_auto_number ?: $codigoAutoCierre) }}">
                        <datalist id="dl_auto_cierre_sugeridos">
                          <option value="{{ $codigoAutoCierre }}">Correlativo automático sugerido</option>
                        </datalist>
                      </div>
                      <div class="col-12 col-md-4 min-w-0">
                        <label class="form-label-sm" for="closure_auto_date">Fecha del Auto</label>
                        <input type="date" name="closure_auto_date" id="closure_auto_date" class="form-control form-control-sm" max="{{ now()->format('Y-m-d') }}" value="{{ old('closure_auto_date', now()->format('Y-m-d')) }}">
                      </div>
                      <div class="col-12 col-md-4 min-w-0">
                        <label class="form-label-sm" for="closure_auto_url">Enlace al Auto PDF <span class="text-muted">(opc.)</span></label>
                        <input type="url" name="closure_auto_url" id="closure_auto_url" class="form-control form-control-sm @error('closure_auto_url') is-invalid @enderror" maxlength="500" placeholder="https://…" value="{{ old('closure_auto_url', $e->closure_auto_url) }}">
                        @error('closure_auto_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                      </div>
                      <div id="bloque-causal-improcedencia" class="col-12 min-w-0" hidden>
                        <label class="form-label-sm" for="closure_reason">Causal de improcedencia / inadmisión</label>
                        <select name="closure_reason" id="closure_reason" class="form-select form-select-sm">
                          <option value="">Seleccione causal…</option>
                          @foreach ($causalesImprocedencia ?? [] as $causal)
                            <option value="{{ $causal }}" @selected(old('closure_reason', $e->closure_reason) === $causal)>{{ $causal }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div id="bloque-aprobacion-cierre" class="col-12 min-w-0" hidden>
                        <div class="row g-2 mt-1">
                          <div class="col-12 col-md-6 min-w-0">
                            <div class="form-check">
                              <input class="form-check-input" type="checkbox" name="dac_approved" id="dac_approved" value="1" @checked(old('dac_approved', $e->dac_approved))>
                              <label class="form-check-label small fw-semibold" for="dac_approved">Cuenta con Visto Bueno de la DAC</label>
                            </div>
                            <input type="text" name="dac_approved_by" class="form-control form-control-sm mt-1" maxlength="160" placeholder="Responsable DAC (ej. Director/a DAC)" value="{{ old('dac_approved_by', $e->dac_approved_by) }}">
                          </div>
                          <div class="col-12 col-md-6 min-w-0">
                            <div class="form-check">
                              <input class="form-check-input" type="checkbox" name="comptroller_approved" id="comptroller_approved" value="1" @checked(old('comptroller_approved', $e->comptroller_approved))>
                              <label class="form-check-label small fw-semibold" for="comptroller_approved">Cuenta con Aprobación del Contralor(a) Municipal</label>
                            </div>
                            <input type="text" name="comptroller_approved_by" class="form-control form-control-sm mt-1" maxlength="160" placeholder="Nombre del Contralor(a) Municipal" value="{{ old('comptroller_approved_by', $e->comptroller_approved_by) }}">
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                @if ($confirmacionVigente)
                  <div id="bloque-aviso-lapso" class="col-12 min-w-0" style="display:none;">
                    <div class="alert alert-warning py-2 px-3 mb-0 small texto-ajustable">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="ignorar_lapso_confirmacion" id="ignorar_lapso_confirmacion" value="1">
                        <label class="form-check-label fw-semibold" for="ignorar_lapso_confirmacion">
                          Excepción de formalización: Confirmo que se formaliza el expediente antes del vencimiento del lapso de anticipación (quedan {{ $diasRestantesConfirmacion }} días, vence el {{ $fechaCorta($e->data_confirmation_deadline) }}).
                        </label>
                      </div>
                    </div>
                  </div>
                @endif

                <div class="col-12 min-w-0">
                  <label class="form-label-sm" for="nota_actuacion">Observación o motivación <span class="req">*</span></label>
                  <textarea name="nota" id="nota_actuacion" class="form-control form-control-sm @error('nota') is-invalid @enderror" rows="3" minlength="5" maxlength="2000" required placeholder="Indique lo actuado, el lapso aplicable o la motivación del cierre/archivo…">{{ old('nota') }}</textarea>
                  @error('nota') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>

              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                @if ($opciones->isEmpty())
                  <span class="form-text m-0 texto-ajustable">Este expediente está cerrado/archivado; solo se pueden agregar constancias u observaciones.</span>
                @else
                  <span class="form-text m-0 texto-ajustable">Quedará asentado con fecha, hora y usuario.</span>
                @endif
                <button type="submit" class="btn btn-cgp btn-sm px-4 fw-bold">Guardar Actuación</button>
              </div>
            </form>
          </div>
        </div>
      @endif

      <div class="card-seccion-body p-0">
        <div class="table-responsive">
          <table class="table mb-0 hist-tabla">
            <thead class="table-light">
              <tr>
                <th style="font-size:0.8rem; width:160px;">Fecha</th>
                <th style="font-size:0.8rem;">Actuación / Detalle</th>
                <th style="font-size:0.8rem; width:160px;">Realizado por</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($historial as $h)
                @php
                  $isAssignment     = $h->action_type === 'ASSIGNMENT' || ($h->payload['accion'] ?? '') === 'ASSIGNMENT';
                  $isStatusChange   = $h->action_type === 'STATUS_CHANGE';
                  $isClassification = $h->action_type === 'CLASSIFICATION';
                  $isReferral       = $h->action_type === 'REFERRAL';
                  $isDerivation     = $h->action_type === 'DERIVATION'  || ($h->payload['accion'] ?? '') === 'DERIVATION';
                  $isCitizenResp    = $h->action_type === 'CITIZEN_RESPONSE' || ($h->payload['accion'] ?? '') === 'CITIZEN_RESPONSE';
                  $isDocCheck       = $h->action_type === 'DOCUMENT_CHECK';

                  $codigoDestino    = $h->payload['a'] ?? '';
                  $nombreEstadoHist = $etiquetasFaseEstado[$codigoDestino]
                    ?? ($estatus->firstWhere('code', $codigoDestino)?->name ?? ($codigoDestino ?: 'Nueva fase'));

                  $accionLabel = match(true) {
                    $isAssignment     => 'Asignación del trámite',
                    $isStatusChange   => 'Fase del trámite → ' . $nombreEstadoHist,
                    $isClassification => 'Valoración / Clasificación: ' . ($h->payload['irregularidad'] ?? 'Sin tipo'),
                    $isReferral       => 'Derivación a unidad competente',
                    $isDerivation     => 'Derivación formal registrada',
                    $isCitizenResp    => 'Respuesta ciudadana emitida',
                    $isDocCheck       => 'Verificación de recaudos y comparecencia',
                    default           => 'Constancia / diligencia registrada',
                  };
                @endphp
                <tr>
                  <td class="hist-fecha">{{ $fecha($h->performed_at) }}</td>
                  <td>
                    <div class="hist-accion">{{ $accionLabel }}</div>

                    @if ($isAssignment)
                      <div class="hist-nota mt-1">
                        @isset($h->payload['oficina']) <span class="text-muted">Área / Dirección:</span> {{ $h->payload['oficina'] }}<br>@endisset
                        @isset($h->payload['cargo'])   <span class="text-muted">Cargo:</span> {{ $h->payload['cargo'] }}<br>@endisset
                        @isset($h->payload['figura'])  <span class="text-muted">Figura:</span> {{ $h->payload['figura'] }}<br>@endisset
                        @isset($h->payload['funcionario']) <span class="text-muted">Funcionario:</span> {{ $h->payload['funcionario'] }}@endisset
                      </div>
                    @endif

                    @if ($isDerivation)
                      <div class="hist-nota mt-1">
                        @isset($h->payload['ambito'])       <span class="text-muted">Ámbito:</span> {{ $h->payload['ambito'] }}<br>@endisset
                        @isset($h->payload['tipo_destino']) <span class="text-muted">Destino:</span> {{ $h->payload['tipo_destino'] }}<br>@endisset
                        @isset($h->payload['unidad'])       <span class="text-muted">Unidad:</span> {{ $h->payload['unidad'] }}<br>@endisset
                        @isset($h->payload['nro_oficio'])   <span class="text-muted">Oficio N°:</span> {{ $h->payload['nro_oficio'] }}@endisset
                      </div>
                    @endif

                    @if ($isReferral && isset($h->payload['unidad']))
                      <div class="hist-nota mt-1"><span class="text-muted">Unidad:</span> {{ $h->payload['unidad'] }}</div>
                    @endif

                    @if ($isCitizenResp && isset($h->payload['firmante']))
                      <div class="hist-nota mt-1"><span class="text-muted">Firmante:</span> {{ $h->payload['firmante'] }}</div>
                    @endif

                    @if (!empty($h->payload['nota']))
                      <div class="hist-nota">{{ $h->payload['nota'] }}</div>
                    @endif

                    @isset($h->payload['oficio'])
                      <div class="mt-1 small"><a href="{{ $h->payload['oficio'] }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-primary">Ver oficio de derivación →</a></div>
                    @endisset
                  </td>
                  <td class="hist-usuario">{{ $h->usuario }}</td>
                </tr>
              @endforeach

              <tr>
                <td class="hist-fecha">{{ $fecha($e->created_at) }}</td>
                <td>
                  <div class="hist-accion" style="color:#16a34a;">Recepción y registro en el sistema</div>
                  <div class="hist-nota">Ingreso público mediante el formulario del Portal Web Institucional.</div>
                  <div class="text-muted small mt-1 texto-ajustable">Origen: Portal Web CMP · Trámite: {{ $e->claimType->name }}</div>
                </td>
                <td class="hist-usuario">Portal público</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    {{-- ══════════════════════════════════════════════════
         EXPEDIENTE (DATOS, HECHOS Y SOPORTES)
    ══════════════════════════════════════════════════ --}}
    <div id="seccion-expediente" class="card-seccion seccion-expediente {{ $seccionActiva !== 'seccion-expediente' ? 'd-none' : '' }}" role="tabpanel">
      <div class="card-seccion-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
          <div class="seccion-titulo">Expediente: Solicitante, Hechos y Soportes</div>
          <p class="seccion-subtitulo">Información recibida en la DAC, narración de los hechos, recaudos y archivos consignados.</p>
        </div>
      </div>
      <div class="card-seccion-body">

        {{-- Datos del trámite y narración --}}
        <div class="fw-bold small text-uppercase text-muted mb-2">Mecanismo y hechos</div>
        <div class="row g-3 mb-3">
          {!! $dato('Mecanismo / Trámite', $e->claimType->name) !!}
          {!! $dato('Fecha de recepción', $fecha($e->created_at)) !!}
          {!! $dato('Protocolizado', $e->protocolized_at ? $fecha($e->protocolized_at) : 'Pendiente') !!}
          {!! $dato('Clasificación / Tipificación', $irregularidad ?? 'Pendiente de valoración') !!}
          @if ($unidad) {!! $dato('Remitido a', $unidad.' ('.$fechaCorta($e->referred_at).')') !!} @endif
          @if ($e->referral_letter_url)
            <div class="col-12 col-sm-6 col-lg-4 min-w-0">
              <div class="text-muted small">Oficio de remisión</div>
              <a class="fw-semibold texto-ajustable" href="{{ $e->referral_letter_url }}" target="_blank" rel="noopener noreferrer">Ver oficio →</a>
            </div>
          @endif
          @php
            $otraInstTexto = 'No';
            if ($e->other_instance && $e->other_instance_name !== 'No sé') {
                $otraInstTexto = $e->other_instance_name ? 'Sí ('.$e->other_instance_name.')' : 'Sí';
            } elseif ($e->other_instance_name === 'No sé') {
                $otraInstTexto = 'No sé';
            }
          @endphp
          {!! $dato('Presentado en otra instancia', $otraInstTexto) !!}
        </div>

        <div class="mb-3 min-w-0">
          <div class="text-muted small fw-semibold mb-1">Narración circunstanciada de los hechos</div>
          <div class="border rounded p-3 bg-light texto-ajustable" style="white-space: pre-wrap; font-size:0.92rem;">{{ $e->narrative }}</div>
        </div>

        @if ($e->analyst_notes)
          <div class="mb-3 min-w-0">
            <div class="text-muted small fw-semibold mb-1">Informe de Valoración / Notas asentadas</div>
            <div class="border rounded p-3 bg-light texto-ajustable" style="white-space: pre-wrap; font-size:0.92rem;">{{ $e->analyst_notes }}</div>
          </div>
        @endif

        @if ($consulta)
          <div class="p-3 bg-light rounded border mb-3">
            <div class="fw-bold small text-uppercase text-muted mb-2">Proyecto de Consulta Popular Nacional</div>
            <div class="row g-3">
              {!! $dato('Nombre del proyecto', $consulta->project_name) !!}
              {!! $dato('Fecha de aprobación', \Illuminate\Support\Carbon::parse($consulta->approval_date)->format('d/m/Y')) !!}
              {!! $dato('Monto', number_format($consulta->project_amount, 2, ',', '.')) !!}
              {!! $dato('Ente financiador', $consulta->funding_entity) !!}
              {!! $dato('Código SITUR', $consulta->situr_code) !!}
            </div>
          </div>
        @endif

        <hr class="my-4">

        {{-- Datos del ciudadano y señalados --}}
        <div class="fw-bold small text-uppercase text-muted mb-2">Datos del solicitante</div>
        <div class="row g-3 mb-3">
          {!! $dato('Nombre completo', $c->first_name.' '.$c->last_name) !!}
          {!! $dato('Cédula de identidad', ($docTipo === 'PASSPORT' ? 'P' : $docTipo).'-'.$c->id_doc_number) !!}
          {!! $dato('Sexo', ['M' => 'Masculino', 'F' => 'Femenino'][$c->sex] ?? $c->sex) !!}
          {!! $dato('Fecha / Lugar de nacimiento', trim(($c->birth_date?->format('d/m/Y') ?? '').' '.($cd['birth_place'] ?? ''))) !!}
          {!! $dato('Correo electrónico', $c->email) !!}
          {!! $dato('Teléfono celular', $c->mobile_phone) !!}
          {!! $dato('Teléfono habitación', $cd['home_phone'] ?? null) !!}
          {!! $dato('Teléfono trabajo', $cd['work_phone'] ?? null) !!}
          {!! $dato('Profesión / Ocupación', collect([$cd['profession'] ?? null, $cd['occupation'] ?? null])->filter()->join(' / ')) !!}
          <div class="col-12 min-w-0">
            <div class="text-muted small">Dirección</div>
            <div class="fw-semibold texto-ajustable">{{ collect([$c->address, $c->parish, $c->municipality, $c->city])->filter()->join(', ') }}</div>
          </div>
        </div>

        @if ($e->respondents->isNotEmpty())
          <div class="fw-bold small text-uppercase text-muted mb-2 texto-ajustable">Señalados / Involucrados</div>

          <div class="p-2 mb-3 rounded bg-light border small">
            <div class="text-muted fw-semibold">Ubicación Geográfica del Señalado:</div>
            <div class="fw-bold text-dark">{{ $e->incident_location ?: 'Sin dirección textual especificada' }}</div>
            @if ($e->incident_lat && $e->incident_lng)
              <div class="mt-2 d-flex align-items-center flex-wrap gap-2">
                <span class="badge bg-white text-dark border">
                  Coordenadas: <code>{{ $e->incident_lat }}, {{ $e->incident_lng }}</code>
                </span>
                <a href="https://www.google.com/maps?q={{ $e->incident_lat }},{{ $e->incident_lng }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold" style="font-size:0.8rem;">
                  Ver ubicación en Google Maps ↗
                </a>
              </div>
            @endif
          </div>

          @foreach ($e->respondents as $r)
            <div class="mb-2 p-2 bg-light rounded border small texto-ajustable">
              <div class="fw-bold">{{ $r->respondentType->name }}</div>
              @foreach ($r->attributes ?? [] as $k => $v)
                @if (filled($v))
                  <span class="me-3"><span class="text-muted">{{ ucfirst(str_replace('-', ' ', preg_replace('/^[a-z]{2}-/', '', $k))) }}:</span> {{ $v }}</span>
                @endif
              @endforeach
            </div>
          @endforeach
        @endif

        @if ($actual->is_terminal && ($e->closure_auto_number || $e->closure_reason || $e->dac_approved || $e->comptroller_approved))
          <div class="p-3 rounded border bg-light mb-3 small">
            <div class="fw-bold text-uppercase text-muted mb-2">Auto de Cierre / Improcedencia</div>
            <div class="row g-2">
              @if ($e->closure_auto_number)
                <div class="col-12 col-sm-4"><span class="text-muted">N° de Auto:</span> <strong>{{ $e->closure_auto_number }}</strong></div>
              @endif
              @if ($e->closure_auto_date)
                <div class="col-12 col-sm-4"><span class="text-muted">Fecha:</span> <strong>{{ $fechaCorta($e->closure_auto_date) }}</strong></div>
              @endif
              @if ($e->closure_reason)
                <div class="col-12 col-sm-4"><span class="text-muted">Causal:</span> <strong>{{ $e->closure_reason }}</strong></div>
              @endif
              <div class="col-12 col-sm-6">
                <span class="text-muted">V°B° DAC:</span>
                @if ($e->dac_approved)
                  <span class="badge bg-success">Aprobado</span> {{ $e->dac_approved_by }}
                @else
                  <span class="badge bg-secondary">No registrado</span>
                @endif
              </div>
              <div class="col-12 col-sm-6">
                <span class="text-muted">Contralor(a) Municipal:</span>
                @if ($e->comptroller_approved)
                  <span class="badge bg-success">Aprobado</span> {{ $e->comptroller_approved_by }}
                @else
                  <span class="badge bg-secondary">No registrado</span>
                @endif
              </div>
              @if ($e->closure_auto_url)
                <div class="col-12"><a href="{{ $e->closure_auto_url }}" target="_blank" rel="noopener noreferrer" class="fw-semibold">Ver soporte PDF del Auto →</a></div>
              @endif
            </div>
          </div>
        @endif

        <hr class="my-4">

        {{-- Soportes consignados --}}
        <div class="fw-bold small text-uppercase text-muted mb-2">Soportes consignados</div>

        {{-- Control de recaudos físicos en sede --}}
        <div class="p-3 rounded border bg-light mb-3 small">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
              <span class="fw-bold text-dark">Consignación de recaudos físicos en sede:</span>
              @if ($e->physical_docs_submitted)
                <span class="badge bg-success ms-1">Consignados ({{ $fechaCorta($e->physical_docs_date) }})</span>
              @else
                <span class="badge bg-warning text-dark ms-1">Pendiente</span>
              @endif
              @if ($e->physical_docs_deadline)
                <span class="text-muted ms-2">Límite: {{ $fechaCorta($e->physical_docs_deadline) }}</span>
              @endif
              @if ($e->physical_file_number)
                <span class="text-muted ms-2">Exp. físico: <strong>{{ $e->physical_file_number }}</strong></span>
              @endif
            </div>
          </div>
          @if ($puedeEscribir)
            <form method="POST" action="{{ route('oac.expedientes.recaudosFisicos', $e) }}" class="row g-2 align-items-end mt-1">
              @csrf
              <input type="hidden" name="_seccion_activa" value="seccion-expediente">
              <div class="col-12 col-md-4">
                <div class="form-check">
                  <input type="hidden" name="physical_docs_submitted" value="0">
                  <input class="form-check-input" type="checkbox" name="physical_docs_submitted" id="physical_docs_submitted" value="1" @checked(old('physical_docs_submitted', $e->physical_docs_submitted))>
                  <label class="form-check-label fw-semibold" for="physical_docs_submitted">Recaudos físicos consignados</label>
                </div>
              </div>
              <div class="col-12 col-md-3">
                <label class="form-label-sm mb-0" for="physical_docs_date">Fecha consignación</label>
                <input type="date" name="physical_docs_date" id="physical_docs_date" class="form-control form-control-sm" max="{{ now()->format('Y-m-d') }}" value="{{ old('physical_docs_date', $e->physical_docs_date ? \Illuminate\Support\Carbon::parse($e->physical_docs_date)->format('Y-m-d') : now()->format('Y-m-d')) }}">
              </div>
              <div class="col-12 col-md-3">
                <div class="d-flex justify-content-between align-items-center mb-0">
                  <label class="form-label-sm mb-0" for="physical_file_number">N° Exp. físico</label>
                  <button type="button" class="btn btn-link p-0 text-decoration-none text-primary small fw-semibold" style="font-size: 0.72rem;" onclick="generarExpFisicoAuto()" title="Autocompletar código de expediente físico">Auto</button>
                </div>
                <div class="input-group input-group-sm">
                  <input type="text" name="physical_file_number" id="physical_file_number" class="form-control form-control-sm" maxlength="50" placeholder="Ej. CMP-DAC-D-01-26" list="dl_exp_fisico" value="{{ old('physical_file_number', $e->physical_file_number ?: $codigoExpedienteFisico) }}">
                </div>
                <datalist id="dl_exp_fisico">
                  <option value="{{ $codigoExpedienteFisico }}">Correlativo expediente físico</option>
                </datalist>
              </div>
              <div class="col-12 col-md-2 d-grid">
                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">Guardar</button>
              </div>
            </form>
          @endif
        </div>
        @if ($documentos->isNotEmpty())
          <div class="mb-3">
            <div class="text-muted small fw-semibold mb-2">Documentos físicos declarados:</div>
            <div class="d-flex flex-wrap gap-2">
              @foreach ($documentos as $d_doc)
                <span class="badge bg-light text-dark border px-3 py-2 texto-ajustable">{{ $d_doc }}</span>
              @endforeach
            </div>
          </div>
        @endif

        <div class="text-muted small fw-semibold mb-2">Archivos digitales adjuntos:</div>
        @forelse ($archivos as $a)
          <div class="d-flex flex-wrap align-items-center gap-2 py-2 border-bottom">
            <div class="flex-grow-1 min-w-0">
              <a href="{{ route('oac.expedientes.archivo', [$e, $a->id]) }}" class="fw-semibold text-decoration-none texto-ajustable">{{ $a->original_name }}</a>
              <span class="text-muted small ms-2">({{ number_format($a->size_bytes / 1024, 0, ',', '.') }} KB)</span>
            </div>
          </div>
        @empty
          <p class="text-muted mb-0">El ciudadano no adjuntó archivos digitales.</p>
        @endforelse

      </div>
    </div>

    {{-- ══════════════════════════════════════════════════
         VALORACIÓN Y ASIGNACIÓN
    ══════════════════════════════════════════════════ --}}
    <div id="seccion-valoracion-asignacion" class="card-seccion seccion-expediente {{ $seccionActiva !== 'seccion-valoracion-asignacion' ? 'd-none' : '' }}" role="tabpanel">
      <div class="card-seccion-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
          <div class="seccion-titulo">Valoración Técnica y Asignación del Trámite</div>
          <p class="seccion-subtitulo">Análisis de admisibilidad/competencia y designación del área, cargo y funcionario responsable.</p>
        </div>
      </div>

      <div class="card-seccion-body">

        <div class="guia-manual-pasos mb-4">
          <div class="fw-bold text-dark">Criterios del procedimiento:</div>
          <ol>
            <li><strong>Admisibilidad y requisitos:</strong> revise hechos, soportes y requisitos mínimos (<em>Oficio Circular N° 01-00-499</em>; lapso de <strong>5 días hábiles</strong> para subsanar si faltan recaudos en denuncias/peticiones).</li>
            <li><strong>Competencia y designación:</strong> determine si compete a la Contraloría del Municipio Páez (fondos/bienes públicos) o si corresponde remitir a otra instancia, y asigne el área, cargo y funcionario responsable.</li>
          </ol>
        </div>

        {{-- Ficha actual de asignación --}}
        <div class="ficha-asignacion mb-4">
          <div class="row g-3">
            <div class="col-12 col-sm-6 min-w-0">
              <div class="dato-label">Expediente / Mecanismo</div>
              <div class="dato-valor">{{ $e->case_number }}</div>
              <div class="text-muted small texto-ajustable">{{ $e->claimType->name }}</div>
            </div>
            <div class="col-12 col-sm-6 min-w-0">
              <div class="dato-label">Área / Dirección</div>
              <div class="dato-valor">{{ $asignacionOficina }}</div>
            </div>
            <div class="col-12 col-sm-6 min-w-0">
              <div class="dato-label">Cargo Asignado</div>
              <div class="dato-valor">{{ $asignacionCargo }}</div>
            </div>
            <div class="col-12 col-sm-6 min-w-0">
              <div class="dato-label">Figura (Manual DAC)</div>
              <div class="dato-valor">{{ $asignacionFigura }}</div>
            </div>
            <div class="col-12 col-sm-6 min-w-0">
              <div class="dato-label">Funcionario Responsable</div>
              <div class="text-secondary fw-semibold texto-ajustable">{{ $asignacionUsuario }}</div>
            </div>
            <div class="col-12 col-sm-6 min-w-0">
              <div class="dato-label">Fecha de Asignación</div>
              <div class="text-muted small">{{ $fechaCorta($asignacionFecha) }}</div>
            </div>
          </div>

          @if ($e->assignment_notes)
            <div class="p-2 bg-white rounded border mt-3 small">
              <div class="text-muted fw-semibold">Instrucciones:</div>
              <div class="texto-ajustable" style="white-space: pre-wrap;">{{ $e->assignment_notes }}</div>
            </div>
          @endif
        </div>

        {{-- Formulario de Asignación / Reasignación (Tabla de Funcionarios) --}}
        @if ($puedeEscribir)
          <div class="mb-4 pb-4 border-bottom">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <button class="btn btn-sm btn-outline-primary fw-semibold" type="button"
                data-bs-toggle="collapse" data-bs-target="#collapseAsignar"
                aria-expanded="{{ $tieneErrorAsignacion ? 'true' : 'false' }}"
                aria-controls="collapseAsignar">
                Asignar / Reasignar Responsable
              </button>
              @if ($puedeCatalogos)
                <a href="{{ route('oac.funcionarios.index') }}" class="btn btn-sm btn-outline-secondary">
                  Gestionar directorio de funcionarios
                </a>
              @endif
            </div>
            <div class="collapse {{ $tieneErrorAsignacion ? 'show' : '' }}" id="collapseAsignar">
              <form method="POST" action="{{ route('oac.expedientes.asignar', $e) }}" class="p-3 bg-light rounded border">
                @csrf
                <input type="hidden" name="_seccion_activa" value="seccion-valoracion-asignacion">
                <div class="row g-3">
                  <div class="col-12 min-w-0">
                    <label class="form-label-sm">Expediente / Mecanismo</label>
                    <input type="text" class="form-control form-control-sm bg-white" value="{{ $e->case_number }} — {{ $e->claimType->name }}" readonly>
                  </div>
                  <div class="col-12 col-md-6 min-w-0">
                    <label class="form-label-sm" for="filtro_func_area">1. Área / Dirección</label>
                    <select id="filtro_func_area" class="form-select form-select-sm">
                      <option value="">Todas las áreas / direcciones…</option>
                      @foreach ($areasFuncionarios as $areaF)
                        <option value="{{ $areaF }}">{{ $areaF }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-12 col-md-6 min-w-0">
                    <label class="form-label-sm" for="filtro_func_cargo">2. Cargo (Estructura Organizativa)</label>
                    <select id="filtro_func_cargo" class="form-select form-select-sm">
                      <option value="">Todos los cargos…</option>
                      @foreach ($cargosFuncionarios as $cargoF)
                        <option value="{{ $cargoF }}">{{ $cargoF }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-12 col-md-6 min-w-0">
                    <label class="form-label-sm" for="filtro_func_figura">3. Figura (Procedimental)</label>
                    <select id="filtro_func_figura" class="form-select form-select-sm">
                      <option value="">Todas las figuras…</option>
                      @foreach ($figurasFuncionarios as $figF)
                        <option value="{{ $figF }}">{{ $figF }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-12 col-md-6 min-w-0">
                    <label class="form-label-sm" for="funcionario_id">4. Funcionario Responsable <span class="req">*</span></label>
                    <select name="funcionario_id" id="funcionario_id" class="form-select form-select-sm @error('funcionario_id') is-invalid @enderror" required>
                      <option value="">Seleccione funcionario…</option>
                      @foreach ($funcionarios as $fn)
                        <option value="{{ $fn->id }}"
                                data-area="{{ $fn->area_direccion }}"
                                data-cargo="{{ $fn->cargo }}"
                                data-figura="{{ $fn->figura }}"
                                @selected(old('funcionario_id', $e->assigned_funcionario_id) == $fn->id)>
                          {{ $fn->nombre_completo }} — {{ $fn->figura }}
                        </option>
                      @endforeach
                    </select>
                    @error('funcionario_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                  </div>
                  <div class="col-12 min-w-0">
                    <label class="form-label-sm" for="assignment_notes_inp">Instrucciones / Observación <span class="text-muted">(opcional)</span></label>
                    <textarea name="assignment_notes" id="assignment_notes_inp" class="form-control form-control-sm" rows="2" maxlength="2000"
                      placeholder="Instrucciones para la revisión o tramitación…">{{ old('assignment_notes', $e->assignment_notes) }}</textarea>
                  </div>
                </div>
                <button type="submit" class="btn btn-cgp btn-sm w-100 fw-bold mt-3">Guardar Asignación</button>
              </form>
            </div>
          </div>
        @endif

        {{-- Formulario de Clasificación y Valoración Técnica --}}
        @if ($puedeClasificar)
          <div class="p-3 rounded border" style="background: #f8fafc;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <div class="min-w-0">
                <div class="fw-bold text-dark" style="font-size: 0.95rem;">Clasificación y Valoración Técnica</div>
                <div class="text-muted small">Tipificación e Informe de Valoración (admisibilidad, competencia y norma aplicable).</div>
              </div>
              <span class="badge bg-secondary-subtle text-secondary border">Valoración DAC</span>
            </div>

            <form method="POST" action="{{ route('oac.expedientes.clasificar', $e) }}">
              @csrf
              <input type="hidden" name="_seccion_activa" value="seccion-valoracion-asignacion">
              <div class="row g-3">
                <div class="col-12 col-md-6 min-w-0">
                  <label class="form-label-sm" for="irregularity_type_id">Tipificación / Clasificación</label>
                  <select name="irregularity_type_id" id="irregularity_type_id" class="form-select form-select-sm @error('irregularity_type_id') is-invalid @enderror">
                    <option value="">Sin clasificar</option>
                    @foreach ($irregularidades as $i)
                      <option value="{{ $i->id }}" @selected((old('irregularity_type_id', $e->irregularity_type_id)) == $i->id)>{{ $i->name }}</option>
                    @endforeach
                  </select>
                  @error('irregularity_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 min-w-0">
                  <label class="form-label-sm" for="analyst_notes_inp">Informe de Valoración / Notas de análisis y competencia</label>
                  <textarea name="analyst_notes" id="analyst_notes_inp" class="form-control form-control-sm @error('analyst_notes') is-invalid @enderror" rows="3" maxlength="3000"
                    placeholder="Registre análisis de requisitos (Circular 01-00-499), competencia sobre fondos/bienes públicos y criterio jurídico…">{{ old('analyst_notes', $e->analyst_notes) }}</textarea>
                  @error('analyst_notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>
              <div class="mt-3 text-end">
                <button type="submit" class="btn btn-outline-dark btn-sm px-4 fw-bold">Guardar valoración</button>
              </div>
            </form>
          </div>
        @endif

      </div>
    </div>

    {{-- ══════════════════════════════════════════════════
         REMISIÓN Y NOTIFICACIÓN
    ══════════════════════════════════════════════════ --}}
    @if ($puedeEscribir)
    <div id="seccion-remision-notificacion" class="card-seccion seccion-expediente {{ $seccionActiva !== 'seccion-remision-notificacion' ? 'd-none' : '' }}" role="tabpanel">
      <div class="card-seccion-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
          <div class="seccion-titulo">Remisión y Notificación al Ciudadano</div>
          <p class="seccion-subtitulo">Registro de remisión a la Contraloría del Municipio Páez, Unidad de Auditoría Interna, CGR u órgano/ente con competencia, y notificación formal al ciudadano.</p>
        </div>
      </div>

      <div class="card-seccion-body">

        {{-- Sub-bloque A: Remisión / Derivación --}}
        <div class="fw-bold small text-uppercase text-muted mb-2">Remisión / Derivación del trámite</div>

        @if ($remisiones->isNotEmpty())
          <div class="mb-3">
            <div class="fw-bold small text-uppercase text-muted mb-2">Remisiones registradas ({{ $remisiones->count() }})</div>
            @foreach ($remisiones as $rem)
              <div class="ficha-asignacion mb-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                  <span class="fw-bold text-primary texto-ajustable">{{ $rem->ente_destino }}</span>
                  <span class="text-muted small">Registrada el {{ $fecha($rem->created_at) }}@if ($rem->usuario) · {{ $rem->usuario->nombre }}@endif</span>
                </div>
                <div class="row g-2 small">
                  <div class="col-12 col-sm-6 min-w-0">
                    <div class="dato-label">Ámbito de competencia</div>
                    <div class="fw-semibold texto-ajustable">{{ $rem->ambito_competencia }}</div>
                  </div>
                  @if ($rem->unidad_interna)
                    <div class="col-12 col-sm-6 min-w-0">
                      <div class="dato-label">Dirección / Unidad interna</div>
                      <div class="fw-semibold texto-ajustable">{{ $rem->unidad_interna }}</div>
                    </div>
                  @endif
                  @if ($rem->ente_externo)
                    <div class="col-12 col-sm-6 min-w-0">
                      <div class="dato-label">Órgano o ente con competencia</div>
                      <div class="fw-semibold texto-ajustable">{{ $rem->ente_externo }}</div>
                    </div>
                  @endif
                  @if ($rem->numero_oficio)
                    <div class="col-12 col-sm-6 min-w-0">
                      <div class="dato-label">N° de oficio</div>
                      <div class="fw-semibold texto-ajustable">{{ $rem->numero_oficio }}</div>
                    </div>
                  @endif
                  @if ($rem->fecha_remision)
                    <div class="col-12 col-sm-6 min-w-0">
                      <div class="dato-label">Fecha de remisión</div>
                      <div class="fw-semibold">{{ $fechaCorta($rem->fecha_remision) }}</div>
                    </div>
                  @endif
                  @if ($rem->oficio_url)
                    <div class="col-12 min-w-0">
                      <a href="{{ $rem->oficio_url }}" target="_blank" rel="noopener noreferrer" class="fw-semibold texto-ajustable">Ver soporte del oficio →</a>
                    </div>
                  @endif
                  @if ($rem->fundamento_juridico)
                    <div class="col-12 min-w-0">
                      <div class="dato-label">Fundamento jurídico</div>
                      <div class="texto-ajustable" style="white-space:pre-wrap;">{{ $rem->fundamento_juridico }}</div>
                    </div>
                  @endif
                  <div class="col-12 min-w-0">
                    <div class="dato-label">Observación</div>
                    <div class="texto-ajustable" style="white-space:pre-wrap;">{{ $rem->observacion }}</div>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @elseif ($e->deriv_scope)
          <div class="ficha-asignacion mb-3">
            <div class="fw-bold small text-uppercase text-muted mb-2">Última derivación registrada</div>
            <div class="row g-2">
              <div class="col-12 col-sm-6 min-w-0">
                <div class="dato-label">Ámbito de competencia / Ente al que se remite</div>
                <div class="dato-valor">{{ $e->deriv_scope ?: $e->deriv_dest_type }}</div>
              </div>
              @if ($e->deriv_unit)
              <div class="col-12 col-sm-6 min-w-0">
                <div class="dato-label">Dirección / Departamento / Unidad</div>
                <div class="dato-valor">{{ $e->deriv_unit }}</div>
              </div>
              @endif
              @if ($e->deriv_external_entity)
              <div class="col-12 col-sm-6 min-w-0">
                <div class="dato-label">Órgano o ente con competencia</div>
                <div class="dato-valor">{{ $e->deriv_external_entity }}</div>
              </div>
              @endif
            </div>
          </div>
        @endif

        @if ($puedeDerivar)
        <form method="POST" action="{{ route('oac.expedientes.derivar', $e) }}" id="form-derivacion" class="p-3 bg-light rounded border mb-5">
          @csrf
          <input type="hidden" name="_seccion_activa" value="seccion-remision-notificacion">

          {{-- Ámbito de competencia (Ente u Órgano al que se remitirá el trámite) --}}
          <div class="mb-3">
            <label class="form-label-sm" for="deriv_scope">Ámbito de competencia (Ente u Órgano al que se remitirá el trámite) <span class="req">*</span></label>
            <select name="deriv_scope" id="deriv_scope" class="form-select form-select-sm @error('deriv_scope') is-invalid @enderror" required>
              <option value="">Seleccione el ente u órgano de destino…</option>
              <option value="Contraloría del Municipio Páez" @selected(old('deriv_scope', $e->deriv_scope ?: $e->deriv_dest_type) === 'Contraloría del Municipio Páez' || old('deriv_scope', $e->deriv_scope) === 'Competencia de la Contraloría del Municipio Páez')>Contraloría del Municipio Páez</option>
              <option value="Contraloría General de la República Bolivariana de Venezuela (CGR)" @selected(old('deriv_scope', $e->deriv_scope ?: $e->deriv_dest_type) === 'Contraloría General de la República Bolivariana de Venezuela (CGR)')>Contraloría General de la República Bolivariana de Venezuela (CGR)</option>
              <option value="Unidad de Auditoría Interna" @selected(old('deriv_scope', $e->deriv_scope ?: $e->deriv_dest_type) === 'Unidad de Auditoría Interna' || old('deriv_scope', $e->deriv_scope) === 'Unidad de Auditoría Interna (UAI)')>Unidad de Auditoría Interna</option>
              <option value="Órgano o ente con competencia" @selected(old('deriv_scope', $e->deriv_scope ?: $e->deriv_dest_type) === 'Órgano o ente con competencia')>Órgano o ente con competencia</option>
            </select>
            <input type="hidden" name="deriv_dest_type" id="deriv_dest_type" value="{{ old('deriv_dest_type', $e->deriv_dest_type ?: $e->deriv_scope) }}">
            <div class="form-text texto-ajustable">Indique la institución u órgano al cual será remitido el presente trámite.</div>
            @error('deriv_scope') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>

          {{-- Direcciones o departamentos de la Contraloría del Municipio Páez --}}
          <div class="mb-3" id="bloque-deriv-cmp" style="display:none;">
            <label class="form-label-sm" for="deriv_unit_cmp">Dirección o departamento de la Contraloría del Municipio Páez</label>
            <select name="deriv_unit" id="deriv_unit_cmp" class="form-select form-select-sm" disabled>
              <option value="">Seleccione la dirección o departamento…</option>
              @foreach ($unidades as $un)
                <option value="{{ $un->name }}" @selected(old('deriv_unit', $e->deriv_unit) === $un->name)>{{ $un->name }}</option>
              @endforeach
            </select>
          </div>

          {{-- Unidad interna de la Contraloría (al elegir Unidad de Auditoría Interna) --}}
          <div class="mb-3" id="bloque-deriv-uai" style="display:none;">
            <label class="form-label-sm" for="deriv_unit_uai">Unidad interna de la Contraloría</label>
            <select name="deriv_unit" id="deriv_unit_uai" class="form-select form-select-sm" disabled>
              <option value="">Seleccione la unidad interna…</option>
              @foreach ($unidadesInternasContraloria as $uInterna)
                <option value="{{ $uInterna }}" @selected(old('deriv_unit', $e->deriv_unit) === $uInterna)>{{ $uInterna }}</option>
              @endforeach
            </select>
          </div>

          {{-- Órgano o ente con competencia (solo para Órgano o ente con competencia) --}}
          <div class="mb-3" id="bloque-deriv-ente-externo" style="display:none;">
            <label class="form-label-sm" for="deriv_external_entity">Órgano o ente con competencia (o detalle de la instancia)</label>
            <input type="text" name="deriv_external_entity" id="deriv_external_entity" class="form-control form-control-sm" maxlength="500"
              placeholder="Ej. Hidrológica, Alcaldía, ente prestador del servicio…"
              value="{{ old('deriv_external_entity', $e->deriv_external_entity) }}">
            <div class="form-text texto-ajustable">Indique el órgano, ente o prestador del servicio con competencia según la materia del caso.</div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 min-w-0">
              <label class="form-label-sm" for="deriv_office_number">Número de oficio de remisión</label>
              <input type="text" name="deriv_office_number" id="deriv_office_number" class="form-control form-control-sm" maxlength="80"
                placeholder="Ej. CMP-DAC-OF-001-2026"
                value="{{ old('deriv_office_number', $e->deriv_office_number ?: $codigoOficioRemision) }}">
            </div>
            <div class="col-12 col-sm-6 min-w-0">
              <label class="form-label-sm" for="deriv_office_date">Fecha de remisión</label>
              <input type="date" name="deriv_office_date" id="deriv_office_date" class="form-control form-control-sm"
                max="{{ now()->format('Y-m-d') }}"
                value="{{ old('deriv_office_date', $e->deriv_office_date ? \Illuminate\Support\Carbon::parse($e->deriv_office_date)->format('Y-m-d') : now()->format('Y-m-d')) }}">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label-sm" for="deriv_fundamento">Fundamento de valoración / Norma o criterio</label>
            <textarea name="deriv_fundamento" id="deriv_fundamento" class="form-control form-control-sm" rows="2" maxlength="3000"
              placeholder="Encuadre jurídico o razón de competencia/incompetencia…">{{ old('deriv_fundamento', $e->deriv_fundamento) }}</textarea>
          </div>

          <div class="mb-3">
            <label class="form-label-sm">7. Recaudos anexos y resguardo en archivo DAC</label>
            <div class="border rounded p-3 bg-white checklist-deriv">
              @php
                $recaudosGuardados = is_array($e->deriv_recaudos) ? $e->deriv_recaudos : (json_decode($e->deriv_recaudos ?? '[]', true) ?: []);
                $recaudosOpts = [
                  'acta_recepcion'      => 'Constancia / Acta de recepción',
                  'copia_certificada'   => 'Soporte documental / Copia certificada',
                  'informe_valoracion'  => 'Informe de valoración',
                  'nro_folios'          => 'Número de folios consignado',
                  'copia_archivo_dac'   => 'Copia certificada queda en archivo de la DAC',
                ];
              @endphp
              @foreach ($recaudosOpts as $key => $label)
                <div class="form-check mb-1">
                  <input class="form-check-input" type="checkbox" name="deriv_recaudos[]" id="rec_{{ $key }}" value="{{ $key }}"
                    @checked(in_array($key, old('deriv_recaudos', $recaudosGuardados) ?? []))>
                  <label class="form-check-label" for="rec_{{ $key }}">{{ $label }}</label>
                </div>
              @endforeach
            </div>
          </div>

          {{-- 8. Aviso / notificación previa al solicitante --}}
          <div class="mb-3">
            <label class="form-label-sm">8. Aviso / notificación al solicitante sobre la remisión</label>
            <div class="border rounded p-3 bg-white">
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="deriv_citizen_notified" id="deriv_citizen_notified" value="1"
                  @checked(old('deriv_citizen_notified', $e->deriv_citizen_notified)) onchange="toggleDerivNotif(this)">
                <label class="form-label-sm mb-0 fw-semibold" for="deriv_citizen_notified">
                  Ya se realizó un aviso previo al ciudadano/a sobre esta remisión (si aún no se ha hecho, envíelo abajo en <em>Respuesta / Notificación formal al ciudadano</em>).
                </label>
              </div>
              <div id="bloque-notif-fecha" style="{{ (old('deriv_citizen_notified', $e->deriv_citizen_notified) ? '' : 'display:none;') }}">
                <div class="row g-2">
                  <div class="col-12 col-sm-6 min-w-0">
                    <label class="form-label-sm" for="deriv_citizen_notified_at">Fecha del aviso previo</label>
                    <input type="date" name="deriv_citizen_notified_at" id="deriv_citizen_notified_at" class="form-control form-control-sm"
                      max="{{ now()->format('Y-m-d') }}"
                      value="{{ old('deriv_citizen_notified_at', $e->deriv_citizen_notified_at ? \Illuminate\Support\Carbon::parse($e->deriv_citizen_notified_at)->format('Y-m-d') : now()->format('Y-m-d')) }}">
                  </div>
                  <div class="col-12 col-sm-6 min-w-0">
                    <label class="form-label-sm" for="deriv_citizen_notified_ref">Referencia o N° de oficio / constancia</label>
                    <input type="text" name="deriv_citizen_notified_ref" id="deriv_citizen_notified_ref" class="form-control form-control-sm"
                      maxlength="200" placeholder="Ej. CMP-DAC-NOT-001-2026"
                      value="{{ old('deriv_citizen_notified_ref', $e->deriv_citizen_notified_ref ?: $codigoNotificacion) }}">
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label-sm" for="nota_derivacion">9. Observación / Motivo de la remisión <span class="req">*</span></label>
            <textarea name="nota" id="nota_derivacion" class="form-control form-control-sm @error('nota') is-invalid @enderror"
              rows="3" minlength="5" maxlength="2000" required
              placeholder="Detalle de la instrucción o motivo de la remisión…">{{ old('nota') }}</textarea>
            @error('nota') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>

          <button type="submit" class="btn btn-cgp fw-bold w-100">Guardar Derivación</button>
        </form>
        @else
          <div class="alert alert-light border small text-muted mb-5">
            Para registrar una remisión o derivación formal se requiere permiso de escritura en el módulo de <strong>Clasificación y Derivación (CLASSIFY)</strong>.
          </div>
        @endif

        <hr class="my-4">

        {{-- Sub-bloque B: Respuesta / Notificación formal al ciudadano --}}
        <div class="fw-bold small text-uppercase text-muted mb-2">Respuesta / Notificación formal al ciudadano</div>
        <p class="text-muted small mb-3 texto-ajustable">Esta comunicación quedará registrada para consulta del ciudadano con su código de expediente.</p>

        @if ($respuestasCiudadano->isNotEmpty())
          <div class="mb-4">
            <div class="fw-bold small text-uppercase text-muted mb-2">Notificaciones emitidas anteriormente</div>
            @foreach ($respuestasCiudadano as $rc)
              <div class="border rounded p-3 mb-2 bg-light">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                  <span class="fw-semibold texto-ajustable">{{ $rc->response_type }}</span>
                  <span class="text-muted small">{{ $fechaCorta($rc->response_date) }}</span>
                </div>
                @if ($rc->referred_entity || $rc->legal_basis || $rc->remision)
                  <div class="small text-muted mb-2">
                    @if ($rc->referred_entity) <div><strong>Ente al que se remite:</strong> {{ $rc->referred_entity }}</div> @endif
                    @if ($rc->remision) <div><strong>Remisión vinculada:</strong> {{ $rc->remision->ente_destino }} @if($rc->remision->numero_oficio)({{ $rc->remision->numero_oficio }})@endif</div> @endif
                    @if ($rc->legal_basis) <div><strong>Fundamento:</strong> {{ $rc->legal_basis }}</div> @endif
                  </div>
                @endif
                <div class="texto-ajustable" style="white-space:pre-wrap; font-size:0.9rem;">{{ $rc->response_text }}</div>
                <div class="text-muted small mt-2 border-top pt-2 texto-ajustable">{{ $rc->issued_by_name }} — {{ $rc->issued_by_cargo }}</div>
              </div>
            @endforeach
          </div>
        @endif

        <form method="POST" action="{{ route('oac.expedientes.respuestaCiudadana', $e) }}" id="form-respuesta">
          @csrf
          <input type="hidden" name="_seccion_activa" value="seccion-remision-notificacion">

          @if ($remisiones->isNotEmpty())
            <div class="mb-3">
              <label class="form-label-sm" for="remision_id">Vincular con remisión registrada <span class="text-muted">(opcional)</span></label>
              <select name="remision_id" id="remision_id" class="form-select form-select-sm">
                <option value="">Sin vínculo directo a una remisión</option>
                @foreach ($remisiones as $rem)
                  <option value="{{ $rem->id }}" @selected(old('remision_id') === $rem->id)>
                    {{ $rem->ente_destino }}@if($rem->unidad_interna || $rem->ente_externo) — {{ $rem->unidad_interna ?: $rem->ente_externo }}@endif ({{ $fechaCorta($rem->created_at) }})
                  </option>
                @endforeach
              </select>
            </div>
          @endif

          <div class="ficha-asignacion mb-3">
            <div class="fw-semibold small mb-1">Datos del expediente</div>
            <div class="row g-2 small">
              <div class="col-12 col-sm-4 min-w-0 texto-ajustable"><span class="text-muted">Expediente:</span> <strong>{{ $e->case_number }}</strong></div>
              <div class="col-12 col-sm-4 min-w-0 texto-ajustable"><span class="text-muted">Trámite:</span> <strong>{{ $e->claimType->name }}</strong></div>
              <div class="col-12 col-sm-4 min-w-0 texto-ajustable"><span class="text-muted">Ciudadano:</span> <strong>{{ $c->first_name }} {{ $c->last_name }}</strong> — C.I. {{ ($docTipo === 'PASSPORT' ? 'P' : $docTipo).'-'.$c->id_doc_number }}</div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label-sm" for="response_type">Tipo de respuesta / Estatus del trámite <span class="req">*</span></label>
            <select name="response_type" id="response_type" class="form-select form-select-sm @error('response_type') is-invalid @enderror" required onchange="actualizarCamposRespuesta(this.value)">
              <option value="">Seleccione el tipo de respuesta…</option>
              <option value="En tramitación / valoración"               @selected(old('response_type') === 'En tramitación / valoración')>En tramitación / valoración</option>
              <option value="Fase de subsanación (requisitos pendientes)" @selected(old('response_type') === 'Fase de subsanación (requisitos pendientes)')>En subsanación (5 días hábiles)</option>
              <option value="Remisión a otro órgano o ente competente" @selected(old('response_type') === 'Remisión a otro órgano o ente competente')>Remitido / derivado</option>
              <option value="Notificación de improcedencia y archivo"  @selected(old('response_type') === 'Notificación de improcedencia y archivo')>Improcedente / desestimado y archivado</option>
              <option value="Decisión / Resultado de la gestión"       @selected(old('response_type') === 'Decisión / Resultado de la gestión')>Cerrado / archivado</option>
              <option value="Trámite en gestión (seguimiento)"         @selected(old('response_type') === 'Trámite en gestión (seguimiento)')>Trámite en gestión (seguimiento)</option>
            </select>
            @error('response_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>

          <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 min-w-0">
              <label class="form-label-sm" for="response_date">Fecha de la comunicación <span class="req">*</span></label>
              <input type="date" name="response_date" id="response_date" class="form-control form-control-sm @error('response_date') is-invalid @enderror"
                required max="{{ now()->format('Y-m-d') }}"
                value="{{ old('response_date', now()->format('Y-m-d')) }}">
              @error('response_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
          </div>

          <div class="mb-3" id="bloque-resp-competencia" style="display:none;">
            <label class="form-label-sm">¿El trámite es competencia de la Contraloría del Municipio Páez?</label>
            <div class="d-flex flex-wrap gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="is_competencia" id="comp_si" value="si" @checked(old('is_competencia') === 'si')>
                <label class="form-check-label" for="comp_si">Sí, es competencia</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="is_competencia" id="comp_no" value="no" @checked(old('is_competencia') === 'no')>
                <label class="form-check-label" for="comp_no">No es competencia</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="is_competencia" id="comp_na" value="na" @checked(old('is_competencia', 'na') === 'na')>
                <label class="form-check-label" for="comp_na">No aplica</label>
              </div>
            </div>
          </div>

          <div class="mb-3" id="bloque-resp-remision" style="display:none;">
            <label class="form-label-sm" for="referred_entity">Órgano o ente con competencia al que se remite el caso</label>
            <input type="text" name="referred_entity" id="referred_entity" class="form-control form-control-sm"
              maxlength="500" placeholder="Ej. Órgano o ente con competencia, CGR, UAI…"
              value="{{ old('referred_entity') }}">
          </div>

          <div class="mb-3">
            <label class="form-label-sm" for="legal_basis">Motivo o fundamento de la decisión</label>
            <textarea name="legal_basis" id="legal_basis" class="form-control form-control-sm" rows="2" maxlength="1000"
              placeholder="Ej. omisión de requisitos mínimos del Oficio Circular N° 01-00-499, falta de competencia fiscal…">{{ old('legal_basis') }}</textarea>
          </div>

          @if (in_array($e->claimType->code, ['COMPLAINT', 'PETITION'], true))
          <div class="mb-3" id="bloque-resp-circular">
            <label class="form-label-sm" for="office_circular">Referencia de la Circular aplicable <span class="text-muted">(opcional)</span></label>
            <input type="text" name="office_circular" id="office_circular" class="form-control form-control-sm"
              maxlength="200" placeholder="Ej. Oficio Circular N° 01-00-499 del 31/07/2025"
              value="{{ old('office_circular', 'Oficio Circular N° 01-00-499') }}">
          </div>
          <div class="mb-3" id="bloque-resp-subsanacion">
            <label class="form-label-sm" for="subsanation_days">Días hábiles para subsanación <span class="text-muted">(si aplica)</span></label>
            <input type="number" name="subsanation_days" id="subsanation_days" class="form-control form-control-sm"
              min="1" max="30" placeholder="5"
              value="{{ old('subsanation_days', 5) }}">
            <div class="form-text texto-ajustable">El manual prevé 5 días hábiles para subsanar en denuncias y peticiones.</div>
          </div>
          @endif

          @if ($e->claimType->code === 'SUGGESTION')
          <div class="mb-3">
            <label class="form-label-sm" for="viabilidad_result">Resultado de la evaluación de viabilidad</label>
            <textarea name="viabilidad_result" id="viabilidad_result" class="form-control form-control-sm" rows="2" maxlength="1000"
              placeholder="Resultado de la evaluación por la unidad técnica correspondiente…">{{ old('viabilidad_result') }}</textarea>
          </div>
          <div class="mb-3">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="informed_max_authority" id="informed_max_authority" value="1"
                @checked(old('informed_max_authority'))>
              <label class="form-check-label form-label-sm" for="informed_max_authority">
                Se informó a la Contralora Municipal para posible inclusión en planes de mejora.
              </label>
            </div>
          </div>
          @endif

          <div class="mb-3">
            <label class="form-label-sm" for="response_text">Mensaje de respuesta al ciudadano <span class="req">*</span></label>
            <textarea name="response_text" id="response_text" class="form-control form-control-sm @error('response_text') is-invalid @enderror"
              rows="5" minlength="10" maxlength="5000" required
              placeholder="Redacte el mensaje que recibirá el ciudadano al consultar el estado de su trámite…">{{ old('response_text') }}</textarea>
            @error('response_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>

          <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 min-w-0">
              <label class="form-label-sm" for="issued_by_name">Nombre del firmante <span class="req">*</span></label>
              <input type="text" name="issued_by_name" id="issued_by_name" class="form-control form-control-sm @error('issued_by_name') is-invalid @enderror"
                maxlength="200" required
                value="{{ old('issued_by_name', auth()->user()->first_name.' '.auth()->user()->last_name) }}">
              @error('issued_by_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-6 min-w-0">
              <label class="form-label-sm" for="issued_by_cargo">Cargo del firmante <span class="req">*</span></label>
              <input type="text" name="issued_by_cargo" id="issued_by_cargo" class="form-control form-control-sm @error('issued_by_cargo') is-invalid @enderror"
                maxlength="200" required
                list="dl-cargos-organigrama-firmante"
                placeholder="Seleccione o escriba el cargo del firmante"
                value="{{ old('issued_by_cargo', auth()->user()?->jobPosition?->title ?? 'Director(a) de Atención al Ciudadano') }}">
              <datalist id="dl-cargos-organigrama-firmante">
                @foreach (\App\Support\DacEstados::CARGOS_COMPETENTES as $cgCompetente)
                  <option value="{{ $cgCompetente }}">{{ $cgCompetente }}</option>
                @endforeach
              </datalist>
              @error('issued_by_cargo') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
          </div>

          <button type="submit" class="btn btn-cgp fw-bold w-100">Emitir Respuesta Ciudadana</button>
        </form>

      </div>
    </div>
    @endif

  </div>{{-- /col-xl-9 --}}

  {{-- ══════════════════════════════════════════════════
       FICHA RESUMEN (COLUMNA LATERAL)
  ══════════════════════════════════════════════════ --}}
  <div class="col-12 col-xl-3 min-w-0">
    <div class="card-seccion mb-4">
      <div class="card-seccion-header">
        <div class="seccion-titulo">{{ $e->case_number }}</div>
        <p class="seccion-subtitulo">Fecha de ingreso: {{ $fechaCorta($e->created_at) }}</p>
      </div>
      <div class="card-seccion-body">
        <div class="mb-3">
          <div class="dato-label mb-1">Fase / Estado actual</div>
          <span class="badge-fase-estado bg-light text-dark border st-{{ $actual->code }}">{{ $etiquetasFaseEstado[$actual->code] ?? $actual->name }}</span>
        </div>
        <div class="mb-3">
          <div class="dato-label">Mecanismo</div>
          <div class="fw-semibold small text-dark texto-ajustable">{{ $e->claimType->name }}</div>
        </div>
        @if ($irregularidad)
          <div class="mb-3">
            <div class="dato-label">Clasificación</div>
            <div class="fw-semibold small text-dark texto-ajustable">{{ $irregularidad }}</div>
          </div>
        @endif
        <div class="pt-2 border-top">
          <a href="{{ route('denuncias.planilla', $e->tracking_code) }}" class="btn btn-sm btn-outline-dark w-100 ver-planilla" data-titulo="{{ $e->case_number }}">Ver Planilla PDF</a>
        </div>
      </div>
    </div>
  </div>{{-- /col-xl-3 --}}
</div>{{-- /row --}}

@include('oac._modal_planilla')
@endsection

@push('scripts')
<script>
  const accion = document.getElementById('accion');
  if (accion) {
    const ayudaAccion = document.getElementById('ayuda-accion-manual');
    const bloqueAvisoCierre = document.getElementById('bloque-aviso-cierre');
    const selectUnidad = document.querySelector('[name=referral_unit_id]');

    const ayudasPorValor = {
      '': 'Asienta una actuación o nota cronológica conservando el estado actual del expediente.',
      'PROCESSING': 'Cuando el caso fue recibido y está siendo revisado en admisibilidad, requisitos y competencia.',
      'IN_REVIEW': 'Cuando el caso fue recibido y está siendo revisado en admisibilidad, requisitos y competencia.',
      'SUBSANATION': 'Cuando faltan recaudos o requisitos mínimos (como los criterios del Oficio Circular N° 01-00-499) y corre el lapso de 5 días hábiles para que el solicitante subsane.',
      'REFERRED': 'Cuando se traslada a una dirección/unidad interna o a un órgano o ente con competencia (por ejemplo, cuando no es competencia fiscal de la Contraloría del Municipio Páez).',
      'INVALIDATED': 'Cuando no procede o no se subsana en tiempo, resolviéndose su inadmisión/improcedencia y archivo.',
      'ARCHIVED': 'Cuando concluye el trámite mediante un auto de cierre y archivo, el cual debe estar motivado, contar con la revisión/visto bueno de la DAC y la aprobación de la máxima autoridad (Contralor/a Municipal).'
    };

    const mostrarUnidad = () => {
      const derivar = accion.value === 'REFERRED';
      const esSubsanacion = accion.value === 'SUBSANATION';
      const esImprocedente = accion.value === 'INVALIDATED';
      const esArchivado = accion.value === 'ARCHIVED';
      const esCierre = esArchivado || esImprocedente;
      const bloqueLapso = document.getElementById('bloque-aviso-lapso');
      const bloqueSub = document.getElementById('bloque-subsanacion');
      const bloqueCausal = document.getElementById('bloque-causal-improcedencia');
      const bloqueAprob = document.getElementById('bloque-aprobacion-cierre');

      if (bloqueLapso) bloqueLapso.style.display = (['PROCESSING', 'IN_REVIEW'].includes(accion.value)) ? 'block' : 'none';
      if (bloqueSub) bloqueSub.hidden = !esSubsanacion;
      document.getElementById('bloque-unidad').hidden = !derivar;
      document.getElementById('bloque-oficio').hidden = !derivar;
      if (bloqueAvisoCierre) bloqueAvisoCierre.hidden = !esCierre;
      if (bloqueCausal) bloqueCausal.hidden = !esImprocedente;
      if (bloqueAprob) bloqueAprob.hidden = !esArchivado;
      if (selectUnidad) selectUnidad.required = derivar;
      if (ayudaAccion) {
        ayudaAccion.textContent = ayudasPorValor[accion.value] ?? 'Asienta la actuación en el expediente.';
      }
    };

    accion.addEventListener('change', mostrarUnidad);
    mostrarUnidad();

    accion.form.addEventListener('submit', ev => {
      if (['ARCHIVED','INVALIDATED'].includes(accion.value) && !confirm('Esta acción cierra o archiva el expediente y no se puede deshacer. ¿Continuar?')) {
        ev.preventDefault();
        ev.stopImmediatePropagation();
      }
    }, true);
  }

  const derivScope = document.getElementById('deriv_scope');
  const derivDestType = document.getElementById('deriv_dest_type');
  if (derivScope) {
    const bloqueCmp     = document.getElementById('bloque-deriv-cmp');
    const bloqueUai     = document.getElementById('bloque-deriv-uai');
    const bloqueExterno = document.getElementById('bloque-deriv-ente-externo');

    const selectCmp     = document.getElementById('deriv_unit_cmp');
    const selectUai     = document.getElementById('deriv_unit_uai');
    const inputExterno  = document.getElementById('deriv_external_entity');

    const actualizarDestino = () => {
      const v = derivScope.value || '';
      const esCmp     = v.includes('Contraloría del Municipio Páez');
      const esUai     = v.includes('Auditoría Interna');
      const esExterno = v.includes('Órgano') || v.includes('competencia');

      if (derivDestType) {
        if (esCmp) derivDestType.value = 'Contraloría del Municipio Páez';
        else if (esUai) derivDestType.value = 'Unidad de Auditoría Interna';
        else if (v.includes('Contraloría General')) derivDestType.value = 'Contraloría General de la República Bolivariana de Venezuela (CGR)';
        else if (esExterno) derivDestType.value = 'Órgano o ente con competencia';
        else derivDestType.value = v;
      }

      if (bloqueCmp) bloqueCmp.style.display     = esCmp ? '' : 'none';
      if (bloqueUai) bloqueUai.style.display     = esUai ? '' : 'none';
      if (bloqueExterno) bloqueExterno.style.display = esExterno ? '' : 'none';

      if (selectCmp) {
        selectCmp.disabled = !esCmp;
        selectCmp.required = esCmp;
      }
      if (selectUai) {
        selectUai.disabled = !esUai;
        selectUai.required = esUai;
      }
      if (inputExterno) {
        inputExterno.disabled = !esExterno;
        inputExterno.required = esExterno;
      }

      // Autocompletado automático institucional del número de oficio si está vacío
      const inputNumOficio = document.getElementById('deriv_office_number');
      if (inputNumOficio && !inputNumOficio.value.trim() && codOficioDefault) {
        inputNumOficio.value = codOficioDefault;
      }
    };

    derivScope.addEventListener('change', actualizarDestino);
    actualizarDestino();
  }

  // Filtrado y autocompletado en cascada inteligente para Valoración y Asignación
  (function () {
    const fArea   = document.getElementById('filtro_func_area');
    const fCargo  = document.getElementById('filtro_func_cargo');
    const fFigura = document.getElementById('filtro_func_figura');
    const selFunc = document.getElementById('funcionario_id');
    if (!selFunc) return;

    // Directorio completo de funcionarios activos
    const directorio = @json($directorioFuncionariosJson);
    const cargosBase = @json($cargosFuncionarios);
    const figurasBase = @json($figurasFuncionarios);

    function poblarSelect(el, lista, placeholder, valorActual) {
      if (!el) return;
      el.innerHTML = '';
      const def = document.createElement('option');
      def.value = '';
      def.textContent = placeholder;
      el.appendChild(def);
      lista.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item;
        opt.textContent = item;
        if (item === valorActual) opt.selected = true;
        el.appendChild(opt);
      });
    }

    function poblarFuncionarios(lista, valorSeleccionado) {
      selFunc.innerHTML = '';
      const def = document.createElement('option');
      def.value = '';
      def.textContent = lista.length === 1 
        ? 'Funcionario seleccionado automáticamente' 
        : (lista.length > 1 ? `Seleccione funcionario (${lista.length} disponibles)…` : 'Seleccione funcionario…');
      selFunc.appendChild(def);

      lista.forEach(fn => {
        const opt = document.createElement('option');
        opt.value = fn.id;
        opt.dataset.area = fn.area;
        opt.dataset.cargo = fn.cargo;
        opt.dataset.figura = fn.figura;
        opt.textContent = `${fn.nombre} — ${fn.figura}`;
        if (String(fn.id) === String(valorSeleccionado)) opt.selected = true;
        selFunc.appendChild(opt);
      });
    }

    let enProceso = false;

    // 1. Cuando se elige el Cargo:
    if (fCargo) {
      fCargo.addEventListener('change', function () {
        if (enProceso) return;
        enProceso = true;

        const cargo = fCargo.value;
        if (!cargo) {
          if (fArea && fArea.value) {
            filtrarPorArea(fArea.value, false);
          } else {
            poblarSelect(fCargo, cargosBase, 'Todos los cargos…', '');
            poblarSelect(fFigura, figurasBase, 'Todas las figuras…', '');
            poblarFuncionarios(directorio, '');
          }
          enProceso = false;
          return;
        }

        const funcsCargo = directorio.filter(f => f.cargo === cargo);
        if (funcsCargo.length > 0) {
          // Completar automáticamente el área y figura correspondientes al cargo
          if (fArea) fArea.value = funcsCargo[0].area;
          if (fFigura) fFigura.value = funcsCargo[0].figura;

          // Si el cargo tiene un único funcionario responsable:
          // Se llena automáticamente el nombre y figura del funcionario
          if (funcsCargo.length === 1) {
            poblarFuncionarios(funcsCargo, funcsCargo[0].id);
            selFunc.value = funcsCargo[0].id;
          } else {
            // Si hay más funcionarios responsables en la dirección/cargo:
            // Dejar disponibles en el select únicamente los que trabajan en la dirección/despacho y cargo elegido
            poblarFuncionarios(funcsCargo, '');
            selFunc.value = '';
          }
        }
        enProceso = false;
      });
    }

    // 2. Cuando se elige Área / Dirección:
    function filtrarPorArea(area, autoseleccionarUnico = true) {
      if (!area) {
        poblarSelect(fCargo, cargosBase, 'Todos los cargos…', '');
        poblarSelect(fFigura, figurasBase, 'Todas las figuras…', '');
        poblarFuncionarios(directorio, '');
        return;
      }

      const funcsArea = directorio.filter(f => f.area === area);
      const cargosArea = Array.from(new Set(funcsArea.map(f => f.cargo)));
      const figurasArea = Array.from(new Set(funcsArea.map(f => f.figura)));

      poblarSelect(fCargo, cargosArea, 'Todos los cargos de la dirección…', '');
      poblarSelect(fFigura, figurasArea, 'Todas las figuras de la dirección…', '');

      // Si en la dirección hay un único funcionario responsable:
      // se llena automáticamente con la figura y nombre del funcionario responsable
      if (funcsArea.length === 1 && autoseleccionarUnico) {
        if (fCargo) fCargo.value = funcsArea[0].cargo;
        if (fFigura) fFigura.value = funcsArea[0].figura;
        poblarFuncionarios(funcsArea, funcsArea[0].id);
        selFunc.value = funcsArea[0].id;
      } else {
        // En los casos donde hay más funcionarios responsables en la dirección:
        // solo dejar disponibles en el select los que trabajan en la dirección o despacho elegido
        poblarFuncionarios(funcsArea, '');
        selFunc.value = '';
      }
    }

    if (fArea) {
      fArea.addEventListener('change', function () {
        if (enProceso) return;
        enProceso = true;
        filtrarPorArea(fArea.value, true);
        enProceso = false;
      });
    }

    // 3. Cuando se elige Figura:
    if (fFigura) {
      fFigura.addEventListener('change', function () {
        if (enProceso) return;
        enProceso = true;
        const figura = fFigura.value;
        if (figura) {
          const funcsFig = directorio.filter(f => f.figura === figura);
          if (funcsFig.length === 1) {
            if (fArea) fArea.value = funcsFig[0].area;
            if (fCargo) fCargo.value = funcsFig[0].cargo;
            poblarFuncionarios(funcsFig, funcsFig[0].id);
            selFunc.value = funcsFig[0].id;
          } else if (funcsFig.length > 1) {
            if (fArea) fArea.value = funcsFig[0].area;
            poblarFuncionarios(funcsFig, '');
            selFunc.value = '';
          }
        }
        enProceso = false;
      });
    }

    // 4. Cuando se elige el Funcionario directamente:
    selFunc.addEventListener('change', function () {
      if (enProceso) return;
      enProceso = true;
      const fnId = selFunc.value;
      if (fnId) {
        const fn = directorio.find(x => x.id === fnId);
        if (fn) {
          if (fArea) fArea.value = fn.area;
          if (fCargo) {
            if (!Array.from(fCargo.options).some(o => o.value === fn.cargo)) {
              const opt = document.createElement('option');
              opt.value = fn.cargo;
              opt.textContent = fn.cargo;
              fCargo.appendChild(opt);
            }
            fCargo.value = fn.cargo;
          }
          if (fFigura) {
            if (!Array.from(fFigura.options).some(o => o.value === fn.figura)) {
              const opt = document.createElement('option');
              opt.value = fn.figura;
              opt.textContent = fn.figura;
              fFigura.appendChild(opt);
            }
            fFigura.value = fn.figura;
          }
        }
      }
      enProceso = false;
    });

    // Inicializar filtros si ya hay un funcionario seleccionado
    if (selFunc.value) {
      const fnActual = directorio.find(x => x.id === selFunc.value);
      if (fnActual) {
        if (fArea) fArea.value = fnActual.area;
        if (fCargo) fCargo.value = fnActual.cargo;
        if (fFigura) fFigura.value = fnActual.figura;
      }
    }
  })();

  const codOficioDefault = @json($codigoOficioRemision ?? '');
  const codAutoCierreDefault = @json($codigoAutoCierre ?? '');
  const codNotifDefault = @json($codigoNotificacion ?? '');
  const codExpFisicoDefault = @json($codigoExpedienteFisico ?? '');

  function generarOficioAuto() {
    const el = document.getElementById('deriv_office_number');
    if (el) {
      el.value = codOficioDefault;
      el.classList.add('is-valid');
      setTimeout(() => el.classList.remove('is-valid'), 1200);
      el.focus();
    }
  }

  function generarNotifRefAuto() {
    const el = document.getElementById('deriv_citizen_notified_ref');
    if (el) {
      el.value = codNotifDefault;
      el.classList.add('is-valid');
      setTimeout(() => el.classList.remove('is-valid'), 1200);
      el.focus();
    }
  }

  function generarAutoCierreAuto() {
    const el = document.getElementById('closure_auto_number');
    if (el) {
      el.value = codAutoCierreDefault;
      el.classList.add('is-valid');
      setTimeout(() => el.classList.remove('is-valid'), 1200);
      el.focus();
    }
  }

  function generarExpFisicoAuto() {
    const el = document.getElementById('physical_file_number');
    if (el) {
      el.value = codExpFisicoDefault;
      el.classList.add('is-valid');
      setTimeout(() => el.classList.remove('is-valid'), 1200);
      el.focus();
    }
  }

  function toggleDerivNotif(cb) {
    const bloque = document.getElementById('bloque-notif-fecha');
    if (bloque) bloque.style.display = cb.checked ? '' : 'none';
  }

  function actualizarCamposRespuesta(tipo) {
    const bloqueComp     = document.getElementById('bloque-resp-competencia');
    const bloqueRemision = document.getElementById('bloque-resp-remision');

    const tiposConComp = [
      'Notificación de improcedencia y archivo',
      'Remisión a otro órgano o ente competente',
      'Decisión / Resultado de la gestión',
      'Trámite en gestión (seguimiento)',
    ];
    const tiposConRemision = ['Remisión a otro órgano o ente competente'];

    if (bloqueComp)     bloqueComp.style.display     = tiposConComp.includes(tipo)     ? '' : 'none';
    if (bloqueRemision) bloqueRemision.style.display = tiposConRemision.includes(tipo) ? '' : 'none';
  }

  const selectResponseType = document.getElementById('response_type');
  if (selectResponseType) {
    actualizarCamposRespuesta(selectResponseType.value);
  }

  const botonesSeccion = document.querySelectorAll('.barra-acciones .btn-accion[data-target]');
  const panelesSeccion = document.querySelectorAll('.seccion-expediente');

  function activarSeccion(seccionId, actualizarHash = true) {
    const panelObjetivo = document.getElementById(seccionId);
    if (!panelObjetivo) return;

    panelesSeccion.forEach(panel => {
      panel.classList.toggle('d-none', panel.id !== seccionId);
    });

    botonesSeccion.forEach(btn => {
      const esActivo = btn.dataset.target === seccionId;
      btn.classList.toggle('activo', esActivo);
      btn.setAttribute('aria-selected', esActivo ? 'true' : 'false');
    });

    if (actualizarHash && history.replaceState) {
      history.replaceState(null, '', '#' + seccionId);
    }
  }

  botonesSeccion.forEach(btn => {
    btn.addEventListener('click', () => {
      activarSeccion(btn.dataset.target, true);
    });
  });

  const tieneErroresServidor = {{ $errors->any() ? 'true' : 'false' }};
  const seccionDesdeServidor = @json($seccionActiva);
  const hashInicial = window.location.hash ? window.location.hash.substring(1) : '';

  if (tieneErroresServidor) {
    activarSeccion(seccionDesdeServidor, true);
  } else if (hashInicial && document.getElementById(hashInicial)) {
    activarSeccion(hashInicial, false);
  }

  // Persistencia del estado desplegado/cerrado de los avisos institucionales
  ['collapseAvisoAnticipacion', 'collapseAvisoSubsanacion'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    try {
      const isClosed = localStorage.getItem('aviso_' + id) === 'closed';
      if (isClosed) {
        el.classList.remove('show');
        const trigger = document.querySelector(`[data-bs-target="#${id}"]`);
        if (trigger) {
          trigger.classList.add('collapsed');
          trigger.setAttribute('aria-expanded', 'false');
        }
      }
      el.addEventListener('hidden.bs.collapse', () => {
        try { localStorage.setItem('aviso_' + id, 'closed'); } catch(e) {}
      });
      el.addEventListener('shown.bs.collapse', () => {
        try { localStorage.setItem('aviso_' + id, 'open'); } catch(e) {}
      });
    } catch (e) {}
  });
</script>
@endpush