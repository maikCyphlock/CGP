<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Informe de Valoración - {{ $e->case_number }}</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.5; margin: 28px; }
    .header { text-align: center; border-bottom: 2px solid #0d1b3e; padding-bottom: 10px; margin-bottom: 18px; }
    .header h1 { font-size: 14px; margin: 0; color: #0d1b3e; text-transform: uppercase; }
    .header p { font-size: 10px; margin: 3px 0 0; color: #475569; }
    .titulo { text-align: center; font-size: 13px; font-weight: bold; color: #0d1b3e; margin: 14px 0; text-transform: uppercase; }
    .tabla { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    .tabla th, .tabla td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
    .tabla th { background: #f1f5f9; width: 28%; color: #0f172a; font-weight: bold; }
    .caja { border: 1px solid #cbd5e1; border-radius: 4px; padding: 10px 12px; margin-bottom: 14px; background: #f8fafc; }
    .caja h3 { font-size: 11px; margin: 0 0 6px; color: #0d1b3e; text-transform: uppercase; }
    .firma { margin-top: 38px; text-align: center; }
    .firma-linea { width: 240px; border-top: 1px solid #334155; margin: 0 auto 4px; }
  </style>
</head>
<body>
  <div class="header">
    <h1>Contraloría del Municipio Páez — Estado Portuguesa</h1>
    <p>Dirección de Atención al Ciudadano (DAC) · Informe Técnico-Jurídico de Valoración</p>
  </div>

  <div class="titulo">Informe de Valoración de Expediente</div>

  <table class="tabla">
    <tr><th>N° de Expediente</th><td><strong>{{ $e->case_number }}</strong></td></tr>
    <tr><th>Tipo de Trámite</th><td>{{ $e->claimType->name ?? '—' }}</td></tr>
    <tr><th>Fecha de Registro</th><td>{{ optional($e->created_at)->format('d/m/Y h:i a') }}</td></tr>
    <tr><th>Fecha de Emisión</th><td>{{ now()->format('d/m/Y h:i a') }}</td></tr>
    <tr><th>Denunciante / Solicitante</th><td>{{ $e->citizen->first_name }} {{ $e->citizen->last_name }} ({{ $e->citizen->id_doc_number }})</td></tr>
    <tr><th>Confirmación de Datos</th><td>{{ $e->data_confirmed_at ? 'Confirmados en sede el ' . $e->data_confirmed_at->format('d/m/Y h:i a') : 'Pendiente' }}</td></tr>
  </table>

  <div class="caja">
    <h3>1. Síntesis de los Hechos</h3>
    <div>{{ $e->narrative }}</div>
  </div>

  <div class="caja">
    <h3>2. Análisis y Valoración de Admisibilidad, Competencia y Recaudos</h3>
    <div>{{ $nota ?: 'Expediente valorado con documentación completa conforme al Manual de la Dirección de Atención al Ciudadano.' }}</div>
  </div>

  <div class="firma">
    <div class="firma-linea"></div>
    <strong>{{ $usuario->nombre }}</strong><br>
    <span>{{ $usuario->cargo() ?? 'Dirección de Atención al Ciudadano (DAC)' }}</span>
  </div>
</body>
</html>
