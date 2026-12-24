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
    'seccion-planilla',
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
    || ($errors->hasAny(['nota', 'irregularity_type_id']) && old('_seccion_activa') === 'seccion-historial');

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
        <div>Confirmación presencial registrada el {{ $fecha($e->data_confirmed_at) }}.
          @if ($e->data_confirmation_identity_valid) <span class="badge bg-success ms-1">Identidad validada</span> @endif
        </div>
        @if (!empty($e->data_confirmation_evidences))
          <div class="small text-muted mt-1">
            <strong>Evidencias consignadas:</strong>
            {{ collect($e->data_confirmation_evidences)->map(fn($k) => $evidenciasLabels[$k] ?? $k)->implode(', ') }}
          </div>
        @endif
        @if (!empty($e->data_confirmation_other))
          <div class="small text-muted mt-1"><strong>Otro:</strong> {{ $e->data_confirmation_other }}</div>
        @endif
      </div>
    </div>
  </div>
@elseif ($confirmacionVigente)
  <div class="aviso-institucional mb-3" style="background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #d97706;">
    <button type="button" class="aviso-header-btn" data-bs-toggle="collapse" data-bs-target="#collapseAvisoAnticipacion" aria-expanded="true" aria-controls="collapseAvisoAnticipacion">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <strong class="text-warning-emphasis"><i class="fa-solid fa-lock me-1"></i> Trámite bloqueado — En tramitación (5 días hábiles improrrogables)</strong>
        <span class="badge bg-warning text-dark">{{ $diasRestantesConfirmacion }} día(s) hábil(es) restante(s)</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
        <span class="small text-muted d-none d-sm-inline" style="font-size: 0.76rem;">Desplegar / Cerrar</span>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 22px; height: 22px; background: rgba(217,119,6,0.12);">
          <i class="fa-solid fa-chevron-up aviso-chevron"></i>
        </span>
      </div>
    </button>
    <div class="collapse show" id="collapseAvisoAnticipacion">
      <div class="aviso-contenido">
        <div>El trámite se encuentra <strong>bloqueado para avanzar de estatus</strong> durante el lapso de <strong>5 días hábiles improrrogables</strong> desde que pasó a "En tramitación" (vence el <strong>{{ $fechaCorta($e->data_confirmation_deadline) }}</strong>; quedan <strong>{{ $diasRestantesConfirmacion }} día(s) hábil(es)</strong>). Puede registrar observaciones internas o desbloquearlo al confirmar la comparecencia presencial y entrega de evidencias del ciudadano en sede.</div>
        @if ($puedeEscribir)
          <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="small text-muted">¿El ciudadano se presentó en sede a confirmar sus datos y consignar evidencias?</span>
            <button type="button" class="btn btn-sm btn-cgp fw-bold py-1 px-3" data-bs-toggle="modal" data-bs-target="#modalConfirmacionDatos">
              Confirmación de datos
            </button>
          </div>
        @endif
      </div>
    </div>
  </div>
@elseif ($confirmacionVencida)
  <div class="aviso-institucional mb-3" style="background:#fef2f2; border:1px solid #fecaca; border-left:4px solid #dc2626;">
    <button type="button" class="aviso-header-btn" data-bs-toggle="collapse" data-bs-target="#collapseAvisoAnticipacion" aria-expanded="true" aria-controls="collapseAvisoAnticipacion">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <strong class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> Lapso vencido</strong>
        <span class="badge bg-danger">Venció el {{ $fechaCorta($e->data_confirmation_deadline) }}</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
        <span class="small text-muted d-none d-sm-inline" style="font-size: 0.76rem;">Desplegar / Cerrar</span>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 22px; height: 22px; background: rgba(220,38,38,0.1);">
          <i class="fa-solid fa-chevron-up aviso-chevron"></i>
        </span>
      </div>
    </button>
    <div class="collapse show" id="collapseAvisoAnticipacion">
      <div class="aviso-contenido text-danger-emphasis">
        <div><strong>Aviso al funcionario:</strong> Transcurrieron los 5 días hábiles sin confirmación presencial de datos ni consignación de recaudos. Puede declarar la <strong>Improcedencia</strong> desde <strong>Historial y Actuaciones</strong> (notificando al Contralor y al denunciante).</div>
        @if ($puedeEscribir)
          <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-end gap-2">
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold py-1 px-3" data-bs-toggle="modal" data-bs-target="#modalConfirmacionDatos">
              Confirmación de datos
            </button>
          </div>
        @endif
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
  <button type="button" data-target="seccion-planilla" class="btn-accion {{ $seccionActiva === 'seccion-planilla' ? 'activo' : '' }}" role="tab" aria-selected="{{ $seccionActiva === 'seccion-planilla' ? 'true' : 'false' }}">
    <i class="fa-solid fa-file-pen me-1"></i> Planilla y Completar Datos
    @if (isset($planillaVersiones) && $planillaVersiones->count() > 0)
      <span class="badge bg-primary ms-1">v{{ $planillaVersiones->first()->version_number }}</span>
    @endif
  </button>
  @if ($puedeEscribir)
    <button type="button" data-target="seccion-remision-notificacion" class="btn-accion {{ $seccionActiva === 'seccion-remision-notificacion' ? 'activo' : '' }}" role="tab" aria-selected="{{ $seccionActiva === 'seccion-remision-notificacion' ? 'true' : 'false' }}">Notificación</button>
    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold ms-auto" data-bs-toggle="modal" data-bs-target="#modalConfirmacionDatos">
      <i class="fa-solid fa-user-check me-1"></i> Confirmación de datos
    </button>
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

            <form method="POST" action="{{ route('oac.expedientes.actuar', $e) }}" enctype="multipart/form-data" class="bg-white p-3 rounded border">
              @csrf
              <input type="hidden" name="_seccion_activa" value="seccion-historial">
              <input type="hidden" name="desde" value="{{ $actual->code }}">

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-6 min-w-0">
                  <label class="form-label-sm" for="accion">Actuación / Fase del trámite</label>
                  <select name="estatus" id="accion" class="form-select form-select-sm @error('estatus') is-invalid @enderror">
                    <option value="">Constancia / diligencia en el trámite (sin cambiar estado)</option>
                    @foreach ($opciones as $code => $etiqueta)
                      <option value="{{ $code }}" @selected(old('estatus') === $code) @disabled(!empty($bloqueadoPorLapso))>{{ $etiqueta }}@if(!empty($bloqueadoPorLapso)) (Bloqueado: 5 d. hábiles)@endif</option>
                    @endforeach
                  </select>
                  @if (!empty($bloqueadoPorLapso))
                    <div class="alert alert-warning py-1 px-2 small mt-2 mb-0">
                      <i class="fa-solid fa-lock me-1"></i> <strong>Proceso bloqueado:</strong> quedan {{ $diasRestantesConfirmacion }} día(s) hábil(es) improrrogable(s) en "En tramitación". Solo puede registrar notas o confirmar la comparecencia en sede.
                    </div>
                  @endif
                  <div id="ayuda-accion-manual" class="form-text texto-ajustable">Asienta una actuación o nota cronológica conservando el estado actual del expediente.</div>
                  @error('estatus') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                @if ($puedeClasificar)
                  <div class="col-12 col-md-6 min-w-0">
                    <label class="form-label-sm" for="tipo_irregularidad">Tipo de irregularidad <span class="text-muted">(opcional)</span></label>
                    <select name="irregularity_type_id" id="tipo_irregularidad" class="form-select form-select-sm @error('irregularity_type_id') is-invalid @enderror">
                      <option value="">{{ $irregularidad ? 'Conservar: ' . $irregularidad : 'Sin clasificar' }}</option>
                      @foreach ($irregularidades->where('id', '!=', $e->irregularity_type_id) as $i)
                        <option value="{{ $i->id }}" @selected(old('irregularity_type_id') == $i->id)>{{ $i->name }}</option>
                      @endforeach
                    </select>
                    @error('irregularity_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if ($irregularidades->isEmpty())
                      <div class="form-text">Aún no hay tipos cargados. Agréguelos en Catálogos, Tipos de irregularidad.</div>
                    @endif
                  </div>
                @endif

                {{-- Bloque En valoración + Informe de Valoración --}}
                <div id="bloque-valoracion" class="col-12 min-w-0" hidden>
                  <div class="p-3 rounded border bg-light">
                    <div class="fw-semibold small text-primary mb-2">Valoración del Expediente e Informe de Valoración</div>
                    <div class="alert alert-info py-2 px-3 small mb-2">
                      <strong>Regla del sistema:</strong> No se valora si falta documentación. Confirme que los recaudos están completos.
                    </div>
                    <div class="form-check mb-2">
                      <input class="form-check-input" type="checkbox" name="documentacion_completa" id="documentacion_completa" value="1" @checked(old('documentacion_completa', $e->physical_docs_submitted))>
                      <label class="form-check-label small fw-semibold" for="documentacion_completa">
                        Confirmo que la documentación está completa para proceder a la valoración
                      </label>
                    </div>
                    <div class="row g-2 align-items-end">
                      <div class="col-12 col-md-6">
                        <div class="form-check">
                          <input class="form-check-input" type="checkbox" name="generar_informe_valoracion" id="generar_informe_valoracion" value="1" @checked(old('generar_informe_valoracion'))>
                          <label class="form-check-label small fw-semibold" for="generar_informe_valoracion">
                            Generar Informe de Valoración (PDF automático)
                          </label>
                        </div>
                      </div>
                      <div class="col-12 col-md-6">
                        <label class="form-label-sm" for="informe_valoracion_file">O adjuntar Informe de Valoración (PDF / Word)</label>
                        <input type="file" name="informe_valoracion" id="informe_valoracion_file" class="form-control form-control-sm @error('informe_valoracion') is-invalid @enderror" accept=".pdf,.doc,.docx">
                        @error('informe_valoracion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                      </div>
                    </div>
                    @if ($e->valuation_report_path)
                      <div class="mt-2 small">
                        <a href="{{ route('oac.expedientes.informeValoracion', $e) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2">
                          <i class="fa-solid fa-file-pdf me-1"></i> Ver Informe de Valoración adjunto ({{ $e->valuation_report_name }})
                        </a>
                      </div>
                    @endif
                  </div>
                </div>

                {{-- Bloque Remitido (direcciones internas + asignar / reasignar responsable en cascada) --}}
                <div id="bloque-remitido" class="col-12 min-w-0" hidden>
                  <div class="p-3 rounded border bg-light">
                    <div class="fw-semibold small text-primary mb-2">Remisión Interna y Asignación / Reasignación de Responsable</div>
                    <div class="row g-2">
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm" for="act_assigned_area">1. Área / Dirección</label>
                        <select name="assigned_area" id="act_assigned_area" class="form-select form-select-sm">
                          <option value="">Seleccione área…</option>
                          @foreach ($areasFuncionarios as $areaF)
                            <option value="{{ $areaF }}" @selected(old('assigned_area', $e->assigned_area) === $areaF)>{{ $areaF }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm" for="act_assigned_cargo">2. Cargo</label>
                        <select name="assigned_cargo" id="act_assigned_cargo" class="form-select form-select-sm">
                          <option value="">Seleccione cargo…</option>
                          @foreach ($cargosFuncionarios as $cargoF)
                            <option value="{{ $cargoF }}" @selected(old('assigned_cargo', $e->assigned_cargo) === $cargoF)>{{ $cargoF }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm" for="act_assigned_figura">3. Figura</label>
                        <select name="assigned_figura" id="act_assigned_figura" class="form-select form-select-sm">
                          <option value="">Seleccione figura…</option>
                          @foreach ($figurasFuncionarios as $figF)
                            <option value="{{ $figF }}" @selected(old('assigned_figura', $e->assigned_figura) === $figF)>{{ $figF }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm" for="act_assigned_funcionario_id">4. Funcionario responsable</label>
                        <select name="assigned_funcionario_id" id="act_assigned_funcionario_id" class="form-select form-select-sm">
                          <option value="">Seleccione funcionario…</option>
                          @foreach ($funcionarios as $func)
                            <option value="{{ $func->id }}" @selected(old('assigned_funcionario_id', $e->assigned_funcionario_id) == $func->id)>{{ $func->nombre_completo }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm">Unidad de remisión (opcional)</label>
                        <select name="referral_unit_id" class="form-select form-select-sm @error('referral_unit_id') is-invalid @enderror">
                          <option value="">Seleccione…</option>
                          @foreach ($unidades as $un)
                            <option value="{{ $un->id }}" @selected(old('referral_unit_id', $e->referral_unit_id) == $un->id)>{{ $un->name }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm">Enlace al oficio de remisión <span class="text-muted">(opcional)</span></label>
                        <input type="url" name="referral_letter_url" class="form-control form-control-sm @error('referral_letter_url') is-invalid @enderror" maxlength="300" placeholder="https://…" value="{{ old('referral_letter_url') }}">
                      </div>
                    </div>
                  </div>
                </div>

                {{-- Bloque Derivado (ámbito competente) --}}
                <div id="bloque-derivado" class="col-12 min-w-0" hidden>
                  <div class="p-3 rounded border bg-light">
                    <div class="fw-semibold small text-primary mb-2">Derivación al Ámbito Competente</div>
                    <div class="row g-2">
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm" for="act_deriv_dest_type">Ámbito competente <span class="req">*</span></label>
                        <select name="deriv_dest_type" id="act_deriv_dest_type" class="form-select form-select-sm">
                          <option value="">Seleccione ámbito…</option>
                          @foreach ($entesRemision as $enteR)
                            <option value="{{ $enteR }}" @selected(old('deriv_dest_type', $e->deriv_dest_type) === $enteR)>{{ $enteR }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div id="bloque-act-deriv-ente-externo" class="col-12 col-md-6 min-w-0" hidden>
                        <label class="form-label-sm" for="act_deriv_external_entity">Órgano / Ente específico (si aplica) <span class="req">*</span></label>
                        <input type="text" name="deriv_external_entity" id="act_deriv_external_entity" class="form-control form-control-sm" maxlength="200" placeholder="Nombre del órgano o ente competente…" value="{{ old('deriv_external_entity', $e->deriv_external_entity) }}">
                      </div>
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm" for="act_deriv_office_number">N° de Oficio de Derivación</label>
                        <input type="text" name="deriv_office_number" id="act_deriv_office_number" class="form-control form-control-sm" maxlength="100" value="{{ old('deriv_office_number', $e->deriv_office_number ?: $codigoOficioRemision) }}">
                      </div>
                      <div class="col-12 col-md-6 min-w-0">
                        <label class="form-label-sm" for="act_deriv_office_date">Fecha de Derivación</label>
                        <input type="date" name="deriv_office_date" id="act_deriv_office_date" class="form-control form-control-sm" max="{{ now()->format('Y-m-d') }}" value="{{ old('deriv_office_date', now()->format('Y-m-d')) }}">
                      </div>
                    </div>
                  </div>
                </div>

                {{-- Bloque Improcedente --}}
                <div id="bloque-aviso-cierre" class="col-12 min-w-0" hidden>
                  <div class="alert alert-warning py-2 px-3 mb-2 small texto-ajustable">
                    <strong>Declaratoria de Improcedencia:</strong> debe quedar motivada por escrito. Se notificará al Contralor(a) Municipal y al denunciante.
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
                      <div id="bloque-causal-improcedencia" class="col-12 min-w-0">
                        <label class="form-label-sm" for="closure_reason">Causal de improcedencia</label>
                        <select name="closure_reason" id="closure_reason" class="form-select form-select-sm">
                          <option value="">Seleccione causal…</option>
                          @foreach ($causalesImprocedencia ?? [] as $causal)
                            <option value="{{ $causal }}" @selected(old('closure_reason', $e->closure_reason) === $causal)>{{ $causal }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div id="bloque-otro-motivo-improcedencia" class="col-12 min-w-0" hidden>
                        <label class="form-label-sm" for="improcedencia_otro_motivo">Especifique el motivo <span class="req">*</span></label>
                        <input type="text" name="improcedencia_otro_motivo" id="improcedencia_otro_motivo" class="form-control form-control-sm @error('improcedencia_otro_motivo') is-invalid @enderror" maxlength="500" placeholder="Copie cuál es el motivo de la improcedencia…" value="{{ old('improcedencia_otro_motivo', $e->improcedencia_otro_motivo) }}">
                        @error('improcedencia_otro_motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                      </div>
                      <div class="col-12 min-w-0 mt-1">
                        <div class="form-check">
                          <input class="form-check-input" type="checkbox" name="notificar_improcedencia" id="notificar_improcedencia" value="1" checked>
                          <label class="form-check-label small fw-semibold" for="notificar_improcedencia">
                            Notificar al Contralor(a) Municipal y al ciudadano denunciante
                          </label>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="col-12 min-w-0">
                  <label class="form-label-sm" for="nota_actuacion">Observación o motivación <span class="req">*</span></label>
                  <textarea name="nota" id="nota_actuacion" class="form-control form-control-sm @error('nota') is-invalid @enderror" rows="3" minlength="5" maxlength="2000" required placeholder="Indique lo actuado, el análisis realizado o la motivación de la actuación…">{{ old('nota') }}</textarea>
                  @error('nota') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>

              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                @if ($opciones->isEmpty())
                  <span class="form-text m-0 texto-ajustable">Este expediente fue declarado improcedente; solo se pueden agregar constancias u observaciones.</span>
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
                  $isPlanillaUpdate = $h->action_type === 'PLANILLA_UPDATE';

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
                    $isPlanillaUpdate => 'Actualización de planilla (v' . ($h->payload['version'] ?? '?') . ')',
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
          @php
            $narrCompletaOac = (string) ($e->narrative ?? '');
            $narrExcedeOac = mb_strlen($narrCompletaOac) > 3000;
            $narrCortaOac = $narrExcedeOac ? mb_substr($narrCompletaOac, 0, 3000) : $narrCompletaOac;
          @endphp
          <div class="border rounded p-3 bg-light texto-ajustable" style="white-space: pre-wrap; font-size:0.92rem;">
            <span id="oac-narr-corta">{{ $narrCortaOac }}@if($narrExcedeOac)…@endif</span>@if($narrExcedeOac)<span id="oac-narr-completa" class="d-none">{{ $narrCompletaOac }}</span>@endif
          </div>
          @if ($narrExcedeOac)
            <button type="button" class="btn btn-sm btn-link px-0 mt-1 fw-semibold" id="btn-toggle-narr-oac" onclick="
              const c = document.getElementById('oac-narr-corta');
              const f = document.getElementById('oac-narr-completa');
              const expandido = !f.classList.contains('d-none');
              f.classList.toggle('d-none', expandido);
              c.classList.toggle('d-none', !expandido);
              this.textContent = expandido ? 'Mostrar más' : 'Mostrar menos';
            ">Mostrar más</button>
          @endif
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
          <div class="seccion-titulo">Notificación al Ciudadano</div>
          <p class="seccion-subtitulo">Registro de notificaciones formales al ciudadano sobre el avance, remisión, derivación o improcedencia del expediente.</p>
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
            @php
              $estatusNotifActual = \App\Support\DacEstados::nombre($actual->code, $actual->name);
            @endphp
            <select name="response_type" id="response_type" class="form-select form-select-sm @error('response_type') is-invalid @enderror" required onchange="actualizarCamposRespuesta(this.value)">
              <option value="{{ $estatusNotifActual }}" selected>{{ $estatusNotifActual }}</option>
            </select>
            <div class="form-text">Sincronizado automáticamente con el estatus actual del expediente ({{ $estatusNotifActual }}).</div>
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
            <select name="referred_entity" id="referred_entity" class="form-select form-select-sm">
              <option value="">Seleccione el órgano o ente competente…</option>
              @foreach ($entesRemision as $enteR)
                <option value="{{ $enteR }}" @selected(old('referred_entity') === $enteR)>{{ $enteR }}</option>
              @endforeach
            </select>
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
            <label class="form-label-sm d-block">¿Aplica lapso de subsanación / consignación?</label>
            <div class="d-flex flex-wrap gap-3 mb-2">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="aplica_subsanacion" id="subsan_no" value="no" @checked(old('aplica_subsanacion', 'no') === 'no') onchange="toggleSubsanacionNotif(false)">
                <label class="form-check-label" for="subsan_no">No</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="aplica_subsanacion" id="subsan_si" value="si" @checked(old('aplica_subsanacion') === 'si') onchange="toggleSubsanacionNotif(true)">
                <label class="form-check-label" for="subsan_si">Sí</label>
              </div>
            </div>
            <div id="bloque-dias-subsanacion" @style(['display:none;' => old('aplica_subsanacion', 'no') !== 'si'])>
              <label class="form-label-sm" for="subsanation_days">Días hábiles para consignación / subsanación</label>
              <input type="number" name="subsanation_days" id="subsanation_days" class="form-control form-control-sm"
                min="1" max="30" placeholder="5"
                value="{{ old('subsanation_days', 5) }}" @disabled(old('aplica_subsanacion', 'no') !== 'si')>
              <div class="form-text texto-ajustable">El manual prevé 5 días hábiles improrrogables en denuncias y peticiones.</div>
            </div>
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

    {{-- ══════════════════════════════════════════════════
         PLANILLA FINAL: COMPLETAR SOLO CAMPOS VACÍOS + BITÁCORA
    ══════════════════════════════════════════════════ --}}
    <div id="seccion-planilla" class="card-seccion seccion-expediente {{ $seccionActiva !== 'seccion-planilla' ? 'd-none' : '' }}" role="tabpanel">
      <div class="card-seccion-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="min-w-0">
          <div class="seccion-titulo">Planilla Final — Completar Datos Faltantes y Bitácora</div>
          <p class="seccion-subtitulo">
            Solo los campos que <strong>no fueron llenados</strong> por el ciudadano pueden ser completados aquí. Los campos con información original permanecen bloqueados.
          </p>
        </div>
        <a href="{{ route('denuncias.planilla', $e->tracking_code) }}" class="btn btn-sm btn-outline-dark ver-planilla" data-titulo="{{ $e->case_number }} (Vigente)">
          <i class="fa-solid fa-print me-1"></i> Imprimir Planilla Vigente
        </a>
      </div>

      <div class="card-seccion-body">
        @php
          $hayVaciosCit = collect($estructuraPlanilla['ciudadano'] ?? [])->contains('editable', true);
          $hayVaciosSen = collect($estructuraPlanilla['senalados'] ?? [])->contains(fn ($g) => collect($g['campos'])->contains('editable', true));
          $hayVaciosProy = collect($estructuraPlanilla['proyecto'] ?? [])->contains('editable', true);
          $hayAlgunVacio = $hayVaciosCit || $hayVaciosSen || $hayVaciosProy;
        @endphp

        <div class="alert alert-info py-2 px-3 small mb-4">
          <i class="fa-solid fa-circle-info me-1"></i>
          <strong>Trazabilidad garantizada:</strong> Al guardar los datos faltantes, se archivará la planilla anterior (solo consultable en la bitácora inferior) y se generará una <strong>nueva planilla actualizada</strong> que pasará a ser la versión predominante para impresión y consulta.
        </div>

        @if ($puedeEscribir)
          <form method="POST" action="{{ route('oac.expedientes.completarPlanilla', $e) }}" class="mb-4">
            @csrf
            <input type="hidden" name="_seccion_activa" value="seccion-planilla">

            {{-- 1. Datos del ciudadano --}}
            <div class="border rounded p-3 mb-3 bg-light">
              <div class="fw-bold small text-dark mb-2">1. Datos del Ciudadano (Solicitante)</div>
              <div class="row g-3">
                @foreach ($estructuraPlanilla['ciudadano'] ?? [] as $campo)
                  @php
                    $subKey = substr($campo['key'], strlen('citizen.'));
                    $oldVal = old("citizen.{$subKey}", '');
                  @endphp
                  <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label-sm d-flex align-items-center gap-1">
                      <span>{{ $campo['label'] }}</span>
                      @if (!$campo['editable'])
                        <span class="badge bg-secondary-subtle text-secondary ms-auto" style="font-size:0.68rem;"><i class="fa-solid fa-lock me-1"></i>Llenado</span>
                      @else
                        <span class="badge bg-success-subtle text-success ms-auto" style="font-size:0.68rem;">Vacío (editable)</span>
                      @endif
                    </label>
                    @if (!$campo['editable'])
                      <input type="text" class="form-control form-control-sm bg-white text-muted" value="{{ $campo['value'] }}" disabled readonly>
                    @elseif ($campo['type'] === 'phone' && !empty($campo['options']))
                      @php
                        $telParts = explode('-', (string) $oldVal, 2);
                        $oldCod = count($telParts) === 2 ? $telParts[0] : '';
                        $oldNum = count($telParts) === 2 ? $telParts[1] : '';
                      @endphp
                      <div class="d-flex gap-1">
                        <select class="form-select form-select-sm border-success planilla-tel-cod" style="max-width:95px; flex-shrink:0;" data-target="planilla_cit_{{ $subKey }}">
                          <option value="">Cód.</option>
                          @foreach ($campo['options'] as $codOpt)
                            <option value="{{ $codOpt }}" @selected($oldCod === $codOpt)>{{ $codOpt }}</option>
                          @endforeach
                        </select>
                        <input type="tel" class="form-control form-control-sm border-success planilla-tel-num" maxlength="7" inputmode="numeric" pattern="[0-9]*" placeholder="1234567" value="{{ $oldNum }}" data-target="planilla_cit_{{ $subKey }}">
                      </div>
                      <input type="hidden" name="citizen[{{ $subKey }}]" id="planilla_cit_{{ $subKey }}" value="{{ $oldVal }}">
                    @elseif ($campo['type'] === 'select_other' && !empty($campo['options']))
                      @php
                        $otherVal = $campo['other_value'] ?? 'Otro';
                        $otherLbl = $campo['other_label'] ?? $otherVal;
                        $esOtroOld = $oldVal !== '' && !in_array($oldVal, $campo['options'], true);
                      @endphp
                      <select class="form-select form-select-sm border-success planilla-sel-other" data-target="planilla_cit_{{ $subKey }}" data-other-val="{{ $otherVal }}">
                        <option value="">— Seleccione —</option>
                        @foreach ($campo['options'] as $opt)
                          <option value="{{ $opt }}" @selected($oldVal === $opt)>{{ $opt }}</option>
                        @endforeach
                        <option value="{{ $otherVal }}" @selected($esOtroOld)>{{ $otherLbl }}</option>
                      </select>
                      <input type="text" class="form-control form-control-sm border-success mt-1 planilla-other-input" placeholder="{{ $campo['other_placeholder'] ?? 'Especifique...' }}" maxlength="80" value="{{ $esOtroOld ? $oldVal : '' }}" data-target="planilla_cit_{{ $subKey }}" @if(!$esOtroOld) style="display:none;" @endif>
                      <input type="hidden" name="citizen[{{ $subKey }}]" id="planilla_cit_{{ $subKey }}" value="{{ $oldVal }}">
                    @elseif ($campo['type'] === 'geo_birth_place')
                      <select id="planilla_nac_estado" class="form-select form-select-sm border-success mb-1">
                        <option value="">-- Estado --</option>
                        <option value="Extranjero">Extranjero (nacido en el exterior)</option>
                      </select>
                      <select id="planilla_nac_municipio" class="form-select form-select-sm border-success mb-1" disabled>
                        <option value="">-- Municipio --</option>
                      </select>
                      <select id="planilla_nac_parroquia" class="form-select form-select-sm border-success" disabled>
                        <option value="">-- Parroquia --</option>
                      </select>
                      <input type="hidden" name="citizen[{{ $subKey }}]" id="planilla_cit_{{ $subKey }}" value="{{ $oldVal }}">
                    @elseif ($campo['type'] === 'select' && !empty($campo['options']))
                      <select name="citizen[{{ $subKey }}]" class="form-select form-select-sm border-success">
                        <option value="">— Seleccione —</option>
                        @foreach ($campo['options'] as $opt)
                          <option value="{{ $opt }}" @selected($oldVal === $opt)>{{ $opt }}</option>
                        @endforeach
                      </select>
                    @else
                      <input type="{{ $campo['type'] }}" name="citizen[{{ $subKey }}]" class="form-control form-control-sm border-success" value="{{ $oldVal }}" @if(!empty($campo['max'])) max="{{ $campo['max'] }}" @endif placeholder="{{ $campo['placeholder'] ?? 'Completar campo vacío…' }}">
                    @endif
                  </div>
                @endforeach
              </div>
            </div>

            {{-- 2. Datos del señalado(s) --}}
            @foreach ($estructuraPlanilla['senalados'] ?? [] as $idxSen => $grupoSen)
              <div class="border rounded p-3 mb-3 bg-light">
                <div class="fw-bold small text-dark mb-2">2.{{ $idxSen + 1 }} Datos del Señalado — {{ $grupoSen['tipo_nombre'] }}</div>
                <div class="row g-3">
                  @foreach ($grupoSen['campos'] as $campo)
                    @php
                      $rId = $grupoSen['id'];
                      $subKey = substr($campo['key'], strlen("respondent.{$rId}."));
                    @endphp
                    <div class="col-12 col-md-6">
                      <label class="form-label-sm d-flex align-items-center gap-1">
                        <span>{{ $campo['label'] }}</span>
                        @if (!$campo['editable'])
                          <span class="badge bg-secondary-subtle text-secondary ms-auto" style="font-size:0.68rem;"><i class="fa-solid fa-lock me-1"></i>Llenado</span>
                        @else
                          <span class="badge bg-success-subtle text-success ms-auto" style="font-size:0.68rem;">Vacío (editable)</span>
                        @endif
                      </label>
                      @if (!$campo['editable'])
                        <input type="text" class="form-control form-control-sm bg-white text-muted" value="{{ $campo['value'] }}" disabled readonly>
                      @elseif ($campo['type'] === 'select' && !empty($campo['options']))
                        <select name="respondent[{{ $rId }}][{{ $subKey }}]" class="form-select form-select-sm border-success">
                          <option value="">— Completar —</option>
                          @foreach ($campo['options'] as $opt)
                            <option value="{{ $opt }}" @selected(old("respondent.{$rId}.{$subKey}") === $opt)>{{ $opt }}</option>
                          @endforeach
                        </select>
                      @else
                        <input type="text" name="respondent[{{ $rId }}][{{ $subKey }}]" class="form-control form-control-sm border-success" value="{{ old("respondent.{$rId}.{$subKey}") }}" placeholder="Completar dato del señalado…">
                      @endif
                    </div>
                  @endforeach
                </div>
              </div>
            @endforeach

            {{-- 3. Proyecto Consulta Popular --}}
            @if (!empty($estructuraPlanilla['proyecto']))
              <div class="border rounded p-3 mb-3 bg-light">
                <div class="fw-bold small text-dark mb-2">3. Proyecto de la Consulta Popular Nacional</div>
                <div class="row g-3">
                  @foreach ($estructuraPlanilla['proyecto'] as $campo)
                    @php $subKey = substr($campo['key'], strlen('consulta.')); @endphp
                    <div class="col-12 col-md-6">
                      <label class="form-label-sm d-flex align-items-center gap-1">
                        <span>{{ $campo['label'] }}</span>
                        @if (!$campo['editable'])
                          <span class="badge bg-secondary-subtle text-secondary ms-auto" style="font-size:0.68rem;"><i class="fa-solid fa-lock me-1"></i>Llenado</span>
                        @else
                          <span class="badge bg-success-subtle text-success ms-auto" style="font-size:0.68rem;">Vacío (editable)</span>
                        @endif
                      </label>
                      @if (!$campo['editable'])
                        <input type="text" class="form-control form-control-sm bg-white text-muted" value="{{ $campo['value'] }}" disabled readonly>
                      @else
                        <input type="text" name="consulta[{{ $subKey }}]" class="form-control form-control-sm border-success" value="{{ old("consulta.{$subKey}") }}" placeholder="Completar código SITUR…">
                      @endif
                    </div>
                  @endforeach
                </div>
              </div>
            @endif

            @if ($hayAlgunVacio)
              <div class="mb-3">
                <label class="form-label-sm" for="observacion_planilla">Observación para la bitácora (opcional)</label>
                <textarea name="observacion_planilla" id="observacion_planilla" class="form-control form-control-sm" rows="2" maxlength="1000" placeholder="Ej.: Datos completados tras comparecencia presencial del denunciante…">{{ old('observacion_planilla') }}</textarea>
              </div>
              <button type="submit" class="btn btn-cgp fw-bold">
                <i class="fa-solid fa-file-circle-plus me-1"></i> Guardar y generar nueva planilla PDF
              </button>
            @else
              <div class="alert alert-success py-2 px-3 small mb-0">
                <i class="fa-solid fa-circle-check me-1"></i> Todos los campos de la planilla ya se encuentran completos. No hay campos vacíos pendientes por llenar.
              </div>
            @endif
          </form>
        @endif

        {{-- Bitácora de versiones de la planilla --}}
        <div class="border-top pt-3">
          <h6 class="fw-bold text-dark mb-2">
            <i class="fa-solid fa-clock-rotate-left me-1"></i> Bitácora de Cambios y Versiones de la Planilla
          </h6>
          @if (isset($planillaVersiones) && $planillaVersiones->count() > 0)
            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Versión</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Registrado por</th>
                    <th>Campos completados / Observación</th>
                    <th class="text-end">PDF</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($planillaVersiones as $ver)
                    <tr class="{{ $ver->es_vigente ? 'table-primary' : '' }}">
                      <td class="fw-bold">v{{ $ver->version_number }}</td>
                      <td>
                        @if ($ver->es_vigente)
                          <span class="badge bg-primary">Vigente / Predominante</span>
                        @else
                          <span class="badge bg-secondary">Histórica / Anterior</span>
                        @endif
                      </td>
                      <td class="small text-nowrap">{{ $fecha($ver->created_at) }}</td>
                      <td class="small">{{ $ver->creador ? trim($ver->creador->first_name.' '.$ver->creador->last_name) : 'Portal público' }}</td>
                      <td class="small">
                        @if (!empty($ver->campos_completados))
                          <ul class="mb-1 ps-3">
                            @foreach ($ver->campos_completados as $lbl => $val)
                              <li><strong>{{ $lbl }}:</strong> {{ $val }}</li>
                            @endforeach
                          </ul>
                        @endif
                        @if ($ver->observacion)
                          <div class="text-muted">{{ $ver->observacion }}</div>
                        @endif
                      </td>
                      <td class="text-end text-nowrap">
                        <a href="{{ route('oac.expedientes.planillaVersion', [$e, $ver->version_number]) }}" class="btn btn-sm btn-outline-dark ver-planilla" data-titulo="{{ $e->case_number }} (v{{ $ver->version_number }})">
                          <i class="fa-solid fa-file-pdf me-1"></i> Ver / Imprimir
                        </a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @else
            <p class="text-muted small mb-0">
              Aún no se han realizado actualizaciones desde el panel OAC. Actualmente predomina la planilla original generada por el portal público.
            </p>
          @endif
        </div>
      </div>
    </div>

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

@if ($puedeEscribir)
<div class="modal fade" id="modalConfirmacionDatos" tabindex="-1" aria-labelledby="modalConfirmacionDatosLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <form method="POST" action="{{ route('oac.expedientes.confirmarDatos', $e) }}">
        @csrf
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title fw-bold" id="modalConfirmacionDatosLabel">
            Confirmación de Datos en Sede
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <p class="small text-muted mb-3">
            Marque la validación presencial de identidad y las evidencias consignadas por el ciudadano. Lo que confirme aquí se reflejará en <strong>Consultar trámite</strong>.
          </p>

          <div class="p-3 rounded border bg-light mb-3">
            <div class="form-check mb-0">
              <input class="form-check-input" type="checkbox" name="identidad_validada" id="conf_identidad_validada" value="1" @checked($e->data_confirmation_identity_valid)>
              <label class="form-check-label fw-bold text-dark" for="conf_identidad_validada">
                Identidad validada (presencial en sede)
              </label>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label-sm d-block mb-2">Evidencias consignadas</label>
            <div class="row g-2">
              @php
                $evidenciasGuardadas = is_array($e->data_confirmation_evidences) ? $e->data_confirmation_evidences : [];
                $tieneOtrosDocs = in_array('otros_docs', $evidenciasGuardadas, true);
              @endphp
              @foreach ($evidenciasLabels as $evKey => $evLabel)
                <div class="col-12 col-sm-6">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="evidencias[]" id="conf_ev_{{ $evKey }}" value="{{ $evKey }}" @checked(in_array($evKey, $evidenciasGuardadas, true))>
                    <label class="form-check-label small" for="conf_ev_{{ $evKey }}">{{ $evLabel }}</label>
                  </div>
                </div>
              @endforeach
            </div>
          </div>

          <div class="mb-2" id="bloque-conf-otro-texto" @if(!$tieneOtrosDocs) hidden @endif>
            <label class="form-label-sm" for="conf_otro_texto">Otro (especifique si consignó otro soporte)</label>
            <textarea name="otro_texto" id="conf_otro_texto" class="form-control form-control-sm" rows="2" maxlength="1000" placeholder="Escriba cualquier otro documento o recaudo consignado…" @disabled(!$tieneOtrosDocs)>{{ $e->data_confirmation_other }}</textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-sm btn-cgp fw-bold px-4">Guardar Confirmación</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endif

@include('oac._modal_planilla')
@endsection

@push('scripts')
<script>
  const accion = document.getElementById('accion');
  if (accion) {
    const ayudaAccion = document.getElementById('ayuda-accion-manual');
    const bloqueValoracion = document.getElementById('bloque-valoracion');
    const bloqueRemitido = document.getElementById('bloque-remitido');
    const bloqueDerivado = document.getElementById('bloque-derivado');
    const bloqueAvisoCierre = document.getElementById('bloque-aviso-cierre');
    const selectDerivDest = document.getElementById('act_deriv_dest_type');
    const bloqueDerivExterno = document.getElementById('bloque-act-deriv-ente-externo');
    const inputDerivExterno = document.getElementById('act_deriv_external_entity');
    const selectCausal = document.getElementById('closure_reason');
    const bloqueOtroMotivo = document.getElementById('bloque-otro-motivo-improcedencia');
    const inputOtroMotivo = document.getElementById('improcedencia_otro_motivo');

    const ayudasPorValor = {
      '': 'Asienta una actuación o nota cronológica conservando el estado actual del expediente.',
      'PROCESSING': 'El trámite fue recibido y corre el lapso informativo de 5 días hábiles para consignar recaudos.',
      'VALUATION': 'El expediente cuenta con documentación completa y pasa a revisión/valoración técnica y jurídica.',
      'REMITTED': 'Se pasa a una dirección o unidad interna de la Contraloría con asignación/reasignación de responsable.',
      'DERIVED': 'Se envía al ámbito competente (Contraloría de Páez, CGR, Unidad de Auditoría Interna u otro órgano o ente).',
      'INVALIDATED': 'Se declara improcedente / cerrado / archivado el trámite y se notifica al Contralor(a) Municipal y al denunciante.'
    };

    const actualizarDerivExterno = () => {
      if (!selectDerivDest || !bloqueDerivExterno) return;
      const esOtroEnte = accion.value === 'DERIVED' && selectDerivDest.value === 'Órgano o ente con competencia';
      bloqueDerivExterno.hidden = !esOtroEnte;
      if (inputDerivExterno) inputDerivExterno.required = esOtroEnte;
    };

    if (selectDerivDest) {
      selectDerivDest.addEventListener('change', actualizarDerivExterno);
    }

    const actualizarOtroMotivo = () => {
      if (!selectCausal || !bloqueOtroMotivo) return;
      const esOtro = selectCausal.value === 'Otro motivo';
      bloqueOtroMotivo.hidden = !esOtro;
      if (inputOtroMotivo) inputOtroMotivo.required = esOtro && accion.value === 'INVALIDATED';
    };

    if (selectCausal) {
      selectCausal.addEventListener('change', actualizarOtroMotivo);
    }

    const mostrarCamposActuacion = () => {
      const val = accion.value;
      const esValoracion = val === 'VALUATION';
      const esRemitido = ['REMITTED', 'REFERRED'].includes(val);
      const esDerivado = val === 'DERIVED';
      const esImprocedente = ['INVALIDATED', 'ARCHIVED'].includes(val);

      if (bloqueValoracion) bloqueValoracion.hidden = !esValoracion;
      if (bloqueRemitido) bloqueRemitido.hidden = !esRemitido;
      if (bloqueDerivado) bloqueDerivado.hidden = !esDerivado;
      if (bloqueAvisoCierre) bloqueAvisoCierre.hidden = !esImprocedente;
      if (selectDerivDest) selectDerivDest.required = esDerivado;
      actualizarDerivExterno();
      actualizarOtroMotivo();

      if (ayudaAccion) {
        ayudaAccion.textContent = ayudasPorValor[val] ?? 'Asienta la actuación en el expediente.';
      }
    };

    accion.addEventListener('change', mostrarCamposActuacion);
    mostrarCamposActuacion();

    accion.form.addEventListener('submit', ev => {
      if (['ARCHIVED','INVALIDATED'].includes(accion.value) && !confirm('Esta acción declara el expediente como improcedente y lo archiva. ¿Continuar?')) {
        ev.preventDefault();
        ev.stopImmediatePropagation();
      }
    }, true);
  }

  // Cascada Área -> Cargo -> Figura -> Funcionario en Actuaciones (Remitido)
  (function () {
    const fArea = document.getElementById('act_assigned_area');
    const fCargo = document.getElementById('act_assigned_cargo');
    const fFigura = document.getElementById('act_assigned_figura');
    const selFunc = document.getElementById('act_assigned_funcionario_id');
    if (!selFunc) return;

    const directorio = @json($directorioFuncionariosJson);

    function poblar(el, lista, placeholder, valActual) {
      if (!el) return;
      el.innerHTML = '';
      const def = document.createElement('option');
      def.value = '';
      def.textContent = placeholder;
      el.appendChild(def);
      lista.forEach(item => {
        const opt = document.createElement('option');
        opt.value = typeof item === 'object' ? item.id : item;
        opt.textContent = typeof item === 'object' ? item.nombre : item;
        if (String(opt.value) === String(valActual)) opt.selected = true;
        el.appendChild(opt);
      });
    }

    function filtrar(origen) {
      const a = fArea ? fArea.value : '';
      const c = fCargo ? fCargo.value : '';
      const f = fFigura ? fFigura.value : '';

      if (origen === 'area') {
        const sub = a ? directorio.filter(x => x.area === a) : directorio;
        poblar(fCargo, [...new Set(sub.map(x => x.cargo))], 'Seleccione cargo…', c);
        poblar(fFigura, [...new Set(sub.map(x => x.figura))], 'Seleccione figura…', f);
      } else if (origen === 'cargo') {
        const sub = directorio.filter(x => (!a || x.area === a) && (!c || x.cargo === c));
        poblar(fFigura, [...new Set(sub.map(x => x.figura))], 'Seleccione figura…', f);
      }

      const a2 = fArea ? fArea.value : '';
      const c2 = fCargo ? fCargo.value : '';
      const f2 = fFigura ? fFigura.value : '';
      const funcs = directorio.filter(x => (!a2 || x.area === a2) && (!c2 || x.cargo === c2) && (!f2 || x.figura === f2));
      poblar(selFunc, funcs, 'Seleccione funcionario…', selFunc.value);
    }

    if (fArea) fArea.addEventListener('change', () => filtrar('area'));
    if (fCargo) fCargo.addEventListener('change', () => filtrar('cargo'));
    if (fFigura) fFigura.addEventListener('change', () => filtrar('figura'));
  })();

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

  function toggleSubsanacionNotif(aplica) {
    const bloqueDias = document.getElementById('bloque-dias-subsanacion');
    const inputDias  = document.getElementById('subsanation_days');
    if (bloqueDias) bloqueDias.style.display = aplica ? '' : 'none';
    if (inputDias)  inputDias.disabled       = !aplica;
  }

  function actualizarCamposRespuesta(tipo) {
    const bloqueComp     = document.getElementById('bloque-resp-competencia');
    const bloqueRemision = document.getElementById('bloque-resp-remision');

    const tiposConComp = ['En valoración', 'Remitido', 'Derivado', 'Improcedente / Cerrado / Archivado'];
    const tiposConRemision = ['Remitido', 'Derivado'];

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

  // Confirmación de Datos en Sede: habilitar campo "Otro" solo si marca "Otros documentos"
  (function () {
    const chkOtrosDocs = document.getElementById('conf_ev_otros_docs');
    const bloqueConfOtro = document.getElementById('bloque-conf-otro-texto');
    const txtConfOtro = document.getElementById('conf_otro_texto');
    if (!chkOtrosDocs || !bloqueConfOtro || !txtConfOtro) return;

    const actualizarOtroConf = () => {
      const activo = chkOtrosDocs.checked;
      bloqueConfOtro.hidden = !activo;
      txtConfOtro.disabled = !activo;
      if (!activo) {
        txtConfOtro.value = '';
      }
    };

    chkOtrosDocs.addEventListener('change', actualizarOtroConf);
    actualizarOtroConf();
  })();

  // Planilla Final: controles compuestos iguales al formulario público (teléfonos, select+otro, lugar de nacimiento)
  (function () {
    // 1. Teléfonos (select código + input 7 dígitos -> hidden "COD-NUM")
    document.querySelectorAll('.planilla-tel-cod').forEach(sel => {
      const targetId = sel.dataset.target;
      const hidden = document.getElementById(targetId);
      const numInp = document.querySelector(`.planilla-tel-num[data-target="${targetId}"]`);
      if (!hidden || !numInp) return;

      const syncTel = () => {
        numInp.value = numInp.value.replace(/\D/g, '').slice(0, 7);
        const cod = sel.value.trim();
        const num = numInp.value.trim();
        hidden.value = (cod && num) ? `${cod}-${num}` : '';
      };

      sel.addEventListener('change', syncTel);
      numInp.addEventListener('input', syncTel);
    });

    // 2. Select + campo condicional "Otro / Otra"
    document.querySelectorAll('.planilla-sel-other').forEach(sel => {
      const targetId = sel.dataset.target;
      const otherVal = sel.dataset.otherVal || 'Otro';
      const hidden = document.getElementById(targetId);
      const otherInp = document.querySelector(`.planilla-other-input[data-target="${targetId}"]`);
      if (!hidden || !otherInp) return;

      const syncSelOther = () => {
        if (sel.value === otherVal) {
          otherInp.style.display = 'block';
          hidden.value = otherInp.value.trim();
        } else {
          otherInp.style.display = 'none';
          otherInp.value = '';
          hidden.value = sel.value;
        }
      };

      sel.addEventListener('change', () => {
        syncSelOther();
        if (sel.value === otherVal) otherInp.focus();
      });
      otherInp.addEventListener('input', syncSelOther);
    });

    // 3. Lugar de nacimiento en cascada (Estado -> Municipio -> Parroquia)
    const selEst = document.getElementById('planilla_nac_estado');
    const selMun = document.getElementById('planilla_nac_municipio');
    const selPar = document.getElementById('planilla_nac_parroquia');
    const hiddenNac = document.getElementById('planilla_cit_birth_place');
    const geo = @json($venezuelaGeo ?? []);

    if (selEst && selMun && selPar && hiddenNac) {
      Object.keys(geo).sort((a, b) => a.localeCompare(b, 'es')).forEach(est => {
        const opt = document.createElement('option');
        opt.value = est;
        opt.textContent = est;
        selEst.appendChild(opt);
      });

      selEst.addEventListener('change', () => {
        const est = selEst.value;
        selMun.innerHTML = '<option value="">-- Municipio --</option>';
        selPar.innerHTML = '<option value="">-- Parroquia --</option>';
        selMun.disabled = true;
        selPar.disabled = true;
        hiddenNac.value = '';

        if (!est) return;
        if (est === 'Extranjero') {
          hiddenNac.value = 'Extranjero';
          return;
        }

        Object.keys(geo[est] || {}).sort((a, b) => a.localeCompare(b, 'es')).forEach(mun => {
          const opt = document.createElement('option');
          opt.value = mun;
          opt.textContent = mun;
          selMun.appendChild(opt);
        });
        selMun.disabled = false;
      });

      selMun.addEventListener('change', () => {
        const est = selEst.value;
        const mun = selMun.value;
        selPar.innerHTML = '<option value="">-- Parroquia --</option>';
        selPar.disabled = true;
        hiddenNac.value = mun ? `${mun}, ${est}` : '';

        if (!est || !mun) return;
        const parroquias = (geo[est] || {})[mun] || [];
        parroquias.forEach(par => {
          const opt = document.createElement('option');
          opt.value = par;
          opt.textContent = par;
          selPar.appendChild(opt);
        });
        if (parroquias.length > 0) selPar.disabled = false;
      });

      selPar.addEventListener('change', () => {
        const est = selEst.value;
        const mun = selMun.value;
        const par = selPar.value;
        if (par && mun && est) {
          hiddenNac.value = `${par}, ${mun}, ${est}`;
        } else if (mun && est) {
          hiddenNac.value = `${mun}, ${est}`;
        }
      });
    }
  })();
</script>
@endpush