{{-- Planilla de Recepción (Res. CMP-013-2024) en tabla única de 36 columnas conectadas para DomPDF.
     Mantiene intacto el pie de página institucional y ajusta la densidad para permanecer en una sola hoja carta. --}}
@php
    $x = fn (bool $marcado) => '<span class="box">'.($marcado ? 'X' : '').'</span>';
    $chk = fn (bool $marcado, string $texto) => '<span class="chk">'.$x($marcado).' '.e($texto).'</span>';
    $tipo = $case->claimType->code;
    $cd = $c->contact_data ?? [];
    $fecha = $case->created_at->timezone('America/Caracas');
    $otroTipo = collect($senalados)->pluck('otro')->filter()->first();

    $narracionTexto = trim((string) ($case->narrative ?? ''));
    $narracionTotalChars = mb_strlen($narracionTexto);
    $maxCharsPdf = 850;
    $maxLineasPdf = 9;
    $narracionRecortada = false;

    $lineasNarr = preg_split('/\r\n|\r|\n/', $narracionTexto) ?: [$narracionTexto];
    if (count($lineasNarr) > $maxLineasPdf) {
        $narracionPdf = implode("\n", array_slice($lineasNarr, 0, $maxLineasPdf));
        $narracionRecortada = true;
    } else {
        $narracionPdf = $narracionTexto;
    }
    if (mb_strlen($narracionPdf) > $maxCharsPdf) {
        $corte = mb_substr($narracionPdf, 0, $maxCharsPdf);
        $ultimoEspacio = mb_strrpos($corte, ' ');
        $narracionPdf = ($ultimoEspacio !== false && $ultimoEspacio > 400 ? mb_substr($corte, 0, $ultimoEspacio) : $corte);
        $narracionRecortada = true;
    }

    $narracionPeso = mb_strlen($narracionPdf) + (substr_count($narracionPdf, "\n") * 75);
    $esLarga = $narracionPeso > 650;
    $esMuyLarga = false;
    $esExtrema = false;

    $margenMm = $margenMm ?? 9;
    $narrFontPx = $narrFontPx ?? ($esLarga ? 9.0 : 9.8);
    $narrLineHeight = 1.18;
    $filasSenalados = max(3, count($senalados));

    $cols = [
        4.2, 2.3, 4.0, 3.5, 5.5, 2.5, 2.0, 1.5, 4.5, 3.5, 4.5, 2.0,
        3.0, 2.0, 1.5, 1.5, 2.0, 2.0, 1.5, 1.5, 3.0, 3.0, 3.5, 2.5,
        2.5, 3.5, 2.5, 2.5, 2.5, 3.5, 1.0, 1.0, 1.5, 1.5, 5.5, 5.5,
    ];
    $otrosDocs = collect(['WRITTEN_TESTIMONY' => 'Testimonio escrito', 'OTHER' => 'Otros documentos'])
        ->only($evidencias)
        ->join(', ');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Planilla {{ $case->case_number }}</title>
<style>
    @page { margin: {{ $margenMm }}mm; }
    body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 10px; line-height: 1.18; color: #000; }
    table.planilla { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.planilla td { border: 1px solid #333; padding: {{ $esExtrema ? '2.5px 4px' : ($esMuyLarga ? '3px 4.5px' : '4px 5px') }}; vertical-align: top; word-wrap: break-word; overflow-wrap: break-word; }
    .bg-blue { background: #a9d0f5; text-align: center; font-weight: bold; text-transform: uppercase; font-size: 9px; padding: {{ $esExtrema ? '3px 4px' : '4.5px 5px' }} !important; vertical-align: middle !important; }
    .label { font-weight: bold; font-size: 9px; display: block; margin-bottom: 1.5px; color: #111; }
    .val { min-height: {{ $esExtrema ? '12px' : ($esMuyLarga ? '14px' : '16px') }}; font-size: 9.5px; }
    .val-tall { min-height: {{ $esExtrema ? '18px' : ($esMuyLarga ? '24px' : '30px') }}; font-size: 9.5px; }
    .narr-box { min-height: {{ $esExtrema ? '18px' : ($esMuyLarga ? '26px' : '34px') }}; font-size: {{ $narrFontPx }}px; line-height: {{ $narrLineHeight }}; text-align: justify; word-wrap: break-word; overflow-wrap: break-word; }
    .chk { font-size: 9px; white-space: nowrap; }
    .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #333; background: #fff;
           margin-right: 3px; vertical-align: middle; text-align: center; font-size: 8.5px; line-height: 10px; font-weight: bold; }
    .center { text-align: center; }
    .middle { vertical-align: middle !important; }
    .cell-chk { font-size: 9px; vertical-align: middle !important; }
    .cell-box { text-align: center; vertical-align: middle !important; padding: 3px 2px !important; }
    .sig { width: 100%; border-collapse: collapse; margin-top: {{ $esExtrema ? '10px' : '18px' }}; table-layout: fixed; }
    .sig td { border: none; padding: 0; text-align: center; vertical-align: bottom; font-size: 9.2px; }
    .sig-line { border-top: 1px solid #000; margin-top: {{ $esExtrema ? '26px' : '38px' }}; padding-top: 3px; }
</style>
</head>
<body>

<table class="planilla">
    <colgroup>
        @foreach ($cols as $w)
            <col style="width: {{ $w }}%;">
        @endforeach
    </colgroup>

    {{-- FILAS 1-2: ENCABEZADO INSTITUCIONAL + FECHA + HORA --}}
    <tr>
        <td colspan="17" rowspan="2" class="middle" style="padding: 3px 5px;">
            <table style="width:100%; border-collapse:collapse; border:none;">
                <tr>
                    <td style="width:24%; border:none; padding:0 4px 0 0; text-align:center; vertical-align:middle;">
                        <img src="{{ public_path('assets/img/logoletrasnegras.png') }}" style="width:54px; height:auto;">
                    </td>
                    <td style="width:76%; border:none; padding:0; text-align:center; vertical-align:middle;">
                        <div style="font-size:9px; line-height:1.25;">Contraloría del Municipio Páez<br>Del Estado Portuguesa</div>
                        <div style="font-size:8.5px; line-height:1.25;">Dirección de Atención al Ciudadano</div>
                        <div style="font-weight:bold; font-size:10px; margin-top:2px;">PLANILLA DE RECEPCIÓN</div>
                    </td>
                </tr>
            </table>
        </td>
        <td colspan="17"><span class="label" style="margin:0;">2. Fecha de solicitud:</span></td>
        <td colspan="2"><span class="label" style="margin:0;">3. Hora:</span></td>
    </tr>
    <tr>
        <td colspan="5" class="center middle"><span class="label" style="margin:0;">Día</span></td>
        <td colspan="4" class="center middle"><span class="label" style="margin:0;">Mes</span></td>
        <td colspan="8" class="center middle"><span class="label" style="margin:0;">Año</span></td>
        <td colspan="2" rowspan="2" class="center middle" style="font-size:8.5px;">{{ $fecha->format('h:i a') }}</td>
    </tr>

    {{-- FILA 3: 1. TIPO DE RECEPCIÓN (TÍTULO) + VALORES DE FECHA --}}
    <tr>
        <td colspan="17"><span class="label" style="margin:0;">1. Tipo de Recepción:</span></td>
        <td colspan="5" class="center middle" style="font-size:9px;">{{ $fecha->format('d') }}</td>
        <td colspan="4" class="center middle" style="font-size:9px;">{{ $fecha->format('m') }}</td>
        <td colspan="8" class="center middle" style="font-size:9px;">{{ $fecha->format('Y') }}</td>
    </tr>

    {{-- FILAS 4-5: OPCIONES DE TIPO DE RECEPCIÓN + 4. NRO. EXPEDIENTE / REGISTRO --}}
    <tr>
        <td colspan="7" class="cell-chk">{!! $chk($tipo === 'COMPLAINT', 'Denuncia') !!}</td>
        <td colspan="10" class="cell-chk">{!! $chk($tipo === 'GRIEVANCE', 'Queja') !!}</td>
        <td colspan="19"><span class="label" style="margin:0;">4. Nro. Expediente / Registro:</span></td>
    </tr>
    <tr>
        <td colspan="7" class="cell-chk">{!! $chk($tipo === 'CLAIM', 'Reclamo') !!}</td>
        <td colspan="10" class="cell-chk">
            {!! $chk($tipo === 'PETITION', 'Petición') !!}
            @if ($tipo === 'SUGGESTION') &nbsp;{!! $chk(true, 'Sugerencia') !!}@endif
        </td>
        <td colspan="19" class="middle" style="font-size:9.5px;"><b>{{ $case->case_number }}</b></td>
    </tr>

    {{-- DATOS DEL CIUDADANO (SOLICITANTE) --}}
    <tr>
        <td colspan="36" class="bg-blue">DATOS DEL CIUDADANO (SOLICITANTE)</td>
    </tr>
    <tr>
        <td colspan="12"><span class="label" style="margin:0;">5. Cédula de Identidad/Pasaporte:</span></td>
        <td colspan="24"><span class="label" style="margin:0;">6. Apellidos y Nombres:</span></td>
    </tr>
    <tr>
        <td colspan="2" class="cell-chk">{!! $chk($docTipo === 'V', 'V') !!}</td>
        <td colspan="10" class="middle" style="font-size:9px;">{{ $docTipo === 'V' ? $c->id_doc_number : ($docTipo === 'PASSPORT' ? 'Pasaporte: '.$c->id_doc_number : '') }}</td>
        <td colspan="24" rowspan="2" class="middle" style="font-size:9.2px;">{{ $c->last_name }}, {{ $c->first_name }}</td>
    </tr>
    <tr>
        <td colspan="2" class="cell-chk">{!! $chk($docTipo === 'E', 'E') !!}</td>
        <td colspan="10" class="middle" style="font-size:9px;">{{ $docTipo === 'E' ? $c->id_doc_number : '' }}</td>
    </tr>

    <tr>
        <td colspan="3"><span class="label" style="margin:0;">7. Sexo:</span></td>
        <td colspan="5"><span class="label" style="margin:0;">8. Edad:</span></td>
        <td colspan="28"><span class="label" style="margin:0;">9. Estado Civil:</span></td>
    </tr>
    <tr>
        <td colspan="1" class="cell-chk">{!! $chk($c->sex === 'M', 'M') !!}</td>
        <td colspan="2" class="cell-chk">{!! $chk($c->sex === 'F', 'F') !!}</td>
        <td colspan="5" class="center middle" style="font-size:9px;">{{ $c->birth_date?->age }}</td>
        <td colspan="5" class="cell-chk">{!! $chk(($cd['marital_status'] ?? '') === 'Soltero(a)', 'Soltero(a)') !!}</td>
        <td colspan="8" class="cell-chk">{!! $chk(($cd['marital_status'] ?? '') === 'Casado(a)', 'Casado(a)') !!}</td>
        <td colspan="10" class="cell-chk">
            {!! $chk(($cd['marital_status'] ?? '') === 'Divorciado(a)', 'Divorciado(a)') !!}
            @if (($cd['marital_status'] ?? '') === 'Unión estable') &nbsp;{!! $chk(true, 'Unión estable') !!}@endif
        </td>
        <td colspan="5" class="cell-chk">{!! $chk(($cd['marital_status'] ?? '') === 'Viudo(a)', 'Viudo(a)') !!}</td>
    </tr>

    <tr>
        <td colspan="11"><span class="label" style="margin:0;">10. Lugar y fecha de nacimiento:</span></td>
        <td colspan="14"><span class="label" style="margin:0;">11. Nivel Educativo:</span></td>
        <td colspan="11"><span class="label" style="margin:0;">12. Profesión y/u ocupación:</span></td>
    </tr>
    <tr>
        <td colspan="11"><div class="val">{{ collect([$cd['birth_place'] ?? null, $c->birth_date?->format('d/m/Y')])->filter()->join(', ') }}</div></td>
        <td colspan="14"><div class="val">{{ $cd['education_level'] ?? '' }}</div></td>
        <td colspan="11"><div class="val">{{ collect([$cd['profession'] ?? null, $cd['occupation'] ?? null])->filter()->join(' / ') }}</div></td>
    </tr>

    <tr>
        <td colspan="36"><span class="label" style="margin:0;">13. Dirección de habitación:</span></td>
    </tr>
    <tr>
        <td colspan="36"><div class="val">{{ $c->address }}</div></td>
    </tr>

    <tr>
        <td colspan="9"><span class="label" style="margin:0;">14. Parroquia:</span></td>
        <td colspan="16"><span class="label" style="margin:0;">15. Municipio:</span></td>
        <td colspan="11"><span class="label" style="margin:0;">16. Ciudad:</span></td>
    </tr>
    <tr>
        <td colspan="9"><div class="val">{{ $c->parish }}</div></td>
        <td colspan="16"><div class="val">{{ $c->municipality }}</div></td>
        <td colspan="11"><div class="val">{{ $c->city }}</div></td>
    </tr>

    <tr>
        <td colspan="9"><span class="label" style="margin:0;">17. Correo Electrónico:</span></td>
        <td colspan="10"><span class="label" style="margin:0;">18. Telf. Hab.:</span></td>
        <td colspan="10"><span class="label" style="margin:0;">19. Telf. Celular:</span></td>
        <td colspan="7"><span class="label" style="margin:0;">20. Telf. Trabajo:</span></td>
    </tr>
    <tr>
        <td colspan="9"><div class="val">{{ $c->email }}</div></td>
        <td colspan="10"><div class="val">{{ $cd['home_phone'] ?? '' }}</div></td>
        <td colspan="10"><div class="val">{{ $c->mobile_phone ?: 'No posee' }}</div></td>
        <td colspan="7"><div class="val">{{ $cd['work_phone'] ?? '' }}</div></td>
    </tr>

    {{-- DATOS DE IDENTIFICACIÓN Y/O UBICACIÓN DEL SEÑALADO(S) --}}
    <tr>
        <td colspan="36" class="bg-blue">DATOS DE IDENTIFICACIÓN Y/O UBICACIÓN DEL SEÑALADO(S) SEGÚN SEA EL CASO</td>
    </tr>
    <tr>
        <td colspan="36"><span class="label" style="margin:0;">21. Tipo del señalado(a):</span></td>
    </tr>
    <tr>
        <td colspan="9" class="cell-chk">{!! $chk(in_array('NATURAL_PERSON', $tiposSenalado), 'Persona Natural') !!}</td>
        <td colspan="19" class="cell-chk">{!! $chk(in_array('LEGAL_ENTITY', $tiposSenalado), 'Persona Jurídica') !!}</td>
        <td colspan="8" class="cell-chk">{!! $chk(in_array('GOV_AGENCY', $tiposSenalado), 'Órgano o Ente') !!}</td>
    </tr>
    <tr>
        <td colspan="9" class="cell-chk">{!! $chk(in_array('COMMUNE', $tiposSenalado), 'Comuna') !!}</td>
        <td colspan="19" class="cell-chk">{!! $chk(in_array('COMMUNAL_COUNCIL', $tiposSenalado), 'Consejo Comunal') !!}</td>
        <td colspan="8" class="cell-chk">{!! $chk(in_array('JUSTICE_OF_PEACE', $tiposSenalado), 'Juez de Paz') !!}</td>
    </tr>
    <tr>
        <td colspan="36" class="cell-chk">{!! $chk(in_array('OTHER', $tiposSenalado), 'Otro:') !!} {{ $otroTipo ?? '__________________________________________________________________________________' }}</td>
    </tr>

    <tr>
        <td colspan="14"><span class="label" style="margin:0;">22. Ubicación Geográfica del señalado(a) (Comuna y/o Consejo Comunal, Órgano, Ente, Dirección de habitación)</span></td>
        <td colspan="22" class="middle" style="font-size:8.8px;">{{ $case->respondents->first()?->location }}</td>
    </tr>

    <tr>
        <td colspan="4"><span class="label" style="margin:0;">23. Cédula de Identidad (V/E):</span></td>
        <td colspan="6"><span class="label" style="margin:0;">24. Apellidos y Nombres:</span></td>
        <td colspan="13"><span class="label" style="margin:0;">25. Nombre de la Comuna o Consejo Comunal:</span></td>
        <td colspan="9"><span class="label" style="margin:0;">26. Código SITUR:</span></td>
        <td colspan="4"><span class="label" style="margin:0;">27. R.I.F.:</span></td>
    </tr>
    @for ($idx = 0; $idx < $filasSenalados; $idx++)
        @php($s = $senalados[$idx] ?? null)
        <tr>
            <td colspan="4"><div class="val">{{ $s['cedula'] ?? '' }}</div></td>
            <td colspan="6"><div class="val">{{ $s['nombre'] ?? '' }}</div></td>
            <td colspan="13"><div class="val">{{ $s['comuna'] ?? '' }}</div></td>
            <td colspan="9"><div class="val">{{ $s['situr'] ?? '' }}</div></td>
            <td colspan="4"><div class="val">{{ $s['rif'] ?? '' }}</div></td>
        </tr>
    @endfor

    {{-- PROYECTO DE LA CONSULTA POPULAR NACIONAL --}}
    <tr>
        <td colspan="36" class="bg-blue">PROYECTO DE LA CONSULTA POPULAR NACIONAL (DE SER EL CASO)</td>
    </tr>
    <tr>
        <td colspan="25"><span class="label" style="margin:0;">28. Nombre del Proyecto:</span></td>
        <td colspan="11"><span class="label" style="margin:0;">29. Fecha de aprobación</span></td>
    </tr>
    <tr>
        <td colspan="25"><div class="val">{{ $consulta?->project_name }}</div></td>
        <td colspan="11"><div class="val">{{ $consulta ? \Carbon\Carbon::parse($consulta->approval_date)->format('d/m/Y') : '' }}</div></td>
    </tr>
    <tr>
        <td colspan="15"><span class="label" style="margin:0;">30. Monto estimado del Proyecto:</span></td>
        <td colspan="21"><span class="label" style="margin:0;">31. Ente financiador:</span></td>
    </tr>
    <tr>
        <td colspan="15"><div class="val">{{ $consulta ? 'Bs. '.number_format($consulta->project_amount, 2, ',', '.') : '' }}</div></td>
        <td colspan="21"><div class="val">{{ $consulta?->funding_entity }}</div></td>
    </tr>

    {{-- DESCRIPCIÓN Y SEÑALAMIENTO --}}
    <tr>
        <td colspan="36" class="bg-blue">DESCRIPCIÓN Y SEÑALAMIENTO:</td>
    </tr>
    <tr>
        <td colspan="36"><span class="label" style="margin:0;">32. Narración circunstanciada de los hechos:</span></td>
    </tr>
    <tr>
        <td colspan="36">
            <div class="narr-box">
                {!! nl2br(e($narracionPdf)) !!}@if ($narracionRecortada)...@endif
                @if ($narracionRecortada)
                    <div style="margin-top:4px; padding:3px 5px; border-top:1px dashed #666; font-size:7.6px; font-style:italic; color:#222; text-align:left;">
                        Nota: Extracto mostrado para mantener la planilla en una sola página ({{ number_format($narracionTotalChars, 0, ',', '.') }} caracteres registrados en total). El relato íntegro reposa en el sistema y en la Carta de Exposición de Motivos debidamente firmada y con huella dactilar.
                    </div>
                @endif
            </div>
        </td>
    </tr>

    <tr>
        <td colspan="33" class="middle">
            <span class="label" style="margin:0;">33. ¿Esta situación y/o problemática ha sido presentada ante otra instancia en fecha anterior o en la presente fecha?</span>
        </td>
        <td colspan="2" class="center middle cell-chk">
            {!! $chk($case->other_instance && $case->other_instance_name !== 'No sé', 'SÍ') !!}
        </td>
        <td colspan="1" class="center middle cell-chk">
            {!! $chk(! $case->other_instance && $case->other_instance_name !== 'No sé', 'NO') !!}
        </td>
    </tr>
    <tr>
        <td colspan="5" class="middle"><span class="label" style="margin:0;">34. Indique a cuál:</span></td>
        <td colspan="31" class="middle" style="font-size:8.8px;">
            {{ $case->other_instance && $case->other_instance_name !== 'No sé' ? $case->other_instance_name : ($case->other_instance_name === 'No sé' ? 'No sé' : '') }}
        </td>
    </tr>

    <tr>
        <td colspan="5" rowspan="3"><span class="label" style="margin:0;">35. Documentos que anexa como prueba de los hechos:</span></td>
        <td colspan="1" class="cell-box">{!! $x(in_array('WITNESS_ID', $evidencias)) !!}</td>
        <td colspan="12" class="cell-chk">Copia de C.I. del testigo</td>
        <td colspan="2" class="cell-box">{!! $x(in_array('COVER_LETTER', $evidencias)) !!}</td>
        <td colspan="10" class="cell-chk">Carta de exposición de motivo</td>
        <td colspan="3" class="cell-box">{!! $x(in_array('PHOTOS', $evidencias)) !!}</td>
        <td colspan="3" class="cell-chk">Fotografías</td>
    </tr>
    <tr>
        <td colspan="1" class="cell-box">{!! $x(in_array('CLAIMANT_ID', $evidencias)) !!}</td>
        <td colspan="12" class="cell-chk">Copia de C.I. del denunciante</td>
        <td colspan="2" class="cell-box">{!! $x(in_array('VIDEO', $evidencias)) !!}</td>
        <td colspan="10" class="cell-chk">Vídeo</td>
        <td colspan="3" class="cell-box">{!! $x(in_array('AUDIO', $evidencias)) !!}</td>
        <td colspan="3" class="cell-chk">Grabación de voz</td>
    </tr>
    <tr>
        <td colspan="1" class="cell-box">{!! $x(in_array('WRITTEN_TESTIMONY', $evidencias) || in_array('OTHER', $evidencias)) !!}</td>
        <td colspan="30" class="cell-chk">Otros: {{ $otrosDocs !== '' ? $otrosDocs : '________________________________________________________________' }}</td>
    </tr>

    <tr>
        <td colspan="16"><span class="label" style="margin:0; text-align:justify;">36. Declaro que los datos suministrados son fidedignos, y estoy en conocimiento que cualquier falta o falsedad en los mismos, involucra sanciones o a la no aceptación de la solicitud</span></td>
        <td colspan="11" class="center"><span class="label" style="margin:0;">37. Firma del interesado</span></td>
        <td colspan="9" class="center"><span class="label" style="margin:0;">38. Huella dactilar:</span></td>
    </tr>
    <tr>
        <td colspan="16"><div class="val-tall"></div></td>
        <td colspan="11"><div class="val-tall"></div></td>
        <td colspan="9"><div class="val-tall"></div></td>
    </tr>

    <tr>
        <td colspan="36" class="bg-blue">DESCRIPCIÓN Y SEÑALAMIENTO:</td>
    </tr>
    <tr>
        <td colspan="24"><span class="label" style="margin:0;">39. Descripción del trámite</span></td>
        <td colspan="12"><span class="label" style="margin:0;">40. Sello y firma del funcionario receptor:</span></td>
    </tr>
    <tr>
        <td colspan="24"><div class="val-tall"></div></td>
        <td colspan="12"><div class="val-tall"></div></td>
    </tr>
</table>

{{-- FIRMAS INFERIORES (SIN MODIFICAR) --}}
<table class="sig">
    <tr>
        <td style="width:18%">Elaborado por:<div class="sig-line">&nbsp;</div></td>
        <td style="width:8%"></td>
        <td style="width:18%">Revisado por:<div class="sig-line">Abg. Esther Jiménez</div></td>
        <td style="width:8%"></td>
        <td style="width:22%">Aprobado y autorizado por:<div class="sig-line">Abg. Leonel O. Lucena H.</div></td>
        <td style="width:8%"></td>
        <td style="width:18%"><b>Resolución<br>Administrativa N°</b><div style="margin-top:10px; font-weight:bold">CMP-013-2024<br>05/03/2024</div></td>
    </tr>
</table>

</body>
</html>
