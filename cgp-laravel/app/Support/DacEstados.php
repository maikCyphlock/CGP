<?php

namespace App\Support;

/**
 * Definición centralizada de los estados del flujo OAC/DAC según el Manual de la
 * Dirección de Atención al Ciudadano de la Contraloría del Municipio Páez.
 */
final class DacEstados
{
    public const TRANSICIONES = [
        'RECEIVED'    => ['PROCESSING', 'INVALIDATED'],
        'PROCESSING'  => ['VALUATION', 'REMITTED', 'DERIVED', 'INVALIDATED'],
        'VALUATION'   => ['REMITTED', 'DERIVED', 'INVALIDATED'],
        'REMITTED'    => ['VALUATION', 'DERIVED', 'INVALIDATED'],
        'DERIVED'     => ['REMITTED', 'INVALIDATED'],
        // Compatibilidad con expedientes heredados
        'IN_REVIEW'   => ['PROCESSING', 'VALUATION', 'REMITTED', 'DERIVED', 'INVALIDATED'],
        'PROCESSED'   => ['PROCESSING', 'VALUATION', 'REMITTED', 'DERIVED', 'INVALIDATED'],
        'SUBSANATION' => ['PROCESSING', 'VALUATION', 'REMITTED', 'DERIVED', 'INVALIDATED'],
        'REFERRED'    => ['VALUATION', 'REMITTED', 'DERIVED', 'INVALIDATED'],
    ];

    public const ACCIONES = [
        'PROCESSING'  => 'En tramitación',
        'VALUATION'   => 'En valoración',
        'REMITTED'    => 'Remitido',
        'DERIVED'     => 'Derivado',
        'INVALIDATED' => 'Improcedente / Cerrado / Archivado',
    ];

    public const ETIQUETAS = [
        'RECEIVED'    => 'Recibido',
        'PROCESSING'  => 'En tramitación',
        'VALUATION'   => 'En valoración',
        'REMITTED'    => 'Remitido',
        'DERIVED'     => 'Derivado',
        'INVALIDATED' => 'Improcedente / Cerrado / Archivado',
        'IN_REVIEW'   => 'En tramitación',
        'PROCESSED'   => 'En tramitación',
        'SUBSANATION' => 'En tramitación',
        'REFERRED'    => 'Remitido',
        'ARCHIVED'    => 'Improcedente / Cerrado / Archivado',
    ];

    public const DESCRIPCIONES = [
        'RECEIVED'    => 'Ingreso inicial por el portal público; en espera de revisión inicial por la DAC. El lapso de 5 días hábiles improrrogables inicia cuando el trámite pasa a "En tramitación".',
        'PROCESSING'  => 'El trámite se encuentra en tramitación en la DAC. Rige el lapso de 5 días hábiles improrrogables para comparecer con las evidencias y confirmar datos; el proceso permanece bloqueado durante este lapso.',
        'VALUATION'   => 'El expediente cuenta con la documentación completa y se encuentra en revisión y valoración jurídica/técnica.',
        'REMITTED'    => 'Se pasa a una dirección o unidad interna de la Contraloría con asignación de responsable.',
        'DERIVED'     => 'Se envía al ámbito competente (Contraloría del Municipio Páez, CGR, Unidad de Auditoría Interna u otro órgano o ente).',
        'INVALIDATED' => 'Trámite declarado improcedente y archivado conforme a las causales del manual.',
    ];

    public const MENSAJES_POR_DEFECTO = [
        'RECEIVED' => [
            'titulo' => 'Solicitud recibida',
            'mensaje' => 'Su solicitud ha sido recibida en el sistema de la Dirección de Atención al Ciudadano (DAC). En esta etapa inicial aún no inicia el conteo de días hábiles; una vez que su trámite pase a estatus "En tramitación", dispondrá de cinco (5) días hábiles improrrogables para presentarse en la Contraloría a confirmar sus datos y consignar sus evidencias.',
        ],
        'PROCESSING' => [
            'titulo' => 'En tramitación',
            'mensaje' => 'Su trámite ha pasado a "En tramitación" ante la Dirección de Atención al Ciudadano (DAC). A partir de este momento corre el lapso de cinco (5) días hábiles improrrogables para presentarse en la sede de la Contraloría a confirmar sus datos y consignar las evidencias y soportes físicos (incluyendo la Carta de Exposición de Motivos firmada y con huella, de ser el caso). Durante este lapso el proceso permanece bloqueado.',
        ],
        'VALUATION' => [
            'titulo' => 'En valoración',
            'mensaje' => 'Su expediente cuenta con los recaudos consignados y se encuentra en etapa de valoración técnica y jurídica para determinar las acciones correspondientes.',
        ],
        'REMITTED' => [
            'titulo' => 'Expediente remitido',
            'mensaje' => 'Su expediente fue remitido a la dirección o unidad interna correspondiente de la Contraloría del Municipio Páez con responsable asignado para su atención.',
        ],
        'DERIVED' => [
            'titulo' => 'Expediente derivado',
            'mensaje' => 'Su expediente fue derivado al ámbito competente correspondiente para su conocimiento, sustanciación y seguimiento conforme a la ley.',
        ],
        'INVALIDATED' => [
            'titulo' => 'Trámite improcedente',
            'mensaje' => 'Luego de la revisión del expediente, el trámite fue declarado improcedente y archivado conforme a la normativa vigente de la Dirección de Atención al Ciudadano.',
        ],
    ];

    public const ENTES_REMISION = [
        'Contraloría del Municipio Páez',
        'Contraloría General de la República Bolivariana de Venezuela (CGR)',
        'Unidad de Auditoría Interna',
        'Órgano o ente con competencia',
    ];

    public const CAUSALES_IMPROCEDENCIA = [
        'Falta de requisitos de forma',
        'Extemporaneidad',
        'Incompetencia',
        'Falsa o infundada',
        'Otro motivo',
    ];

    /**
     * Cargos de la estructura organizativa de la Contraloría Municipal de Páez
     * que tienen competencia técnica, directiva y sustantiva en el proyecto (OAC y control fiscal).
     */
    public const CARGOS_COMPETENTES = [
        'Contralor del Municipio Páez',
        'Director(a) de Auditoría Interna',
        'Director(a) de Control Posterior',
        'Jefe de Actuaciones',
        'Auditor(a) de Control Posterior',
        'Director(a) de Potestad Investigativa',
        'Abogado(a) Adscrito(a)',
        'Director(a) de Determinación de Responsabilidades',
        'Director(a) de Atención al Ciudadano',
        'Promotor(a) de Atención al Ciudadano',
        'Analista de Atención al Ciudadano',
        'Director(a) de Servicios Jurídicos',
    ];

    /**
     * Áreas y direcciones competentes en materia de denuncias, valoración y control.
     */
    public const AREAS_COMPETENTES = [
        'Despacho del Contralor(a) Municipal',
        'Dirección de Atención al Ciudadano (DAC)',
        'Unidad de Auditoría Interna (UAI)',
        'Dirección de Control Posterior',
        'Dirección de Potestad Investigativa',
        'Dirección de Determinación de Responsabilidades',
        'Dirección de Servicios Jurídicos',
    ];

    /**
     * Figuras del procedimiento según manual de la DAC y organigrama.
     */
    public const FIGURAS_COMPETENTES = [
        'Contralor(a) Municipal',
        'Director(a) de la Dirección de Atención al Ciudadano (DAC)',
        'Director(a) de Auditoría Interna',
        'Director(a) de Control Posterior',
        'Jefe de Actuaciones',
        'Auditor(a) de Control Posterior',
        'Director(a) de Potestad Investigativa',
        'Abogado(a) Adscrito(a)',
        'Director(a) de Determinación de Responsabilidades',
        'Promotor(a) de Atención al Ciudadano',
        'Analista de Atención al Ciudadano',
        'Director(a) de Servicios Jurídicos',
    ];

    public static function nombre(string $codigo, ?string $fallback = null): string
    {
        return self::ETIQUETAS[$codigo] ?? ($fallback ?? $codigo);
    }

    /** Suma días hábiles (lunes a viernes) a partir de la fecha indicada. */
    public static function sumarDiasHabiles(\Carbon\CarbonInterface $fecha, int $dias = 5): \Illuminate\Support\Carbon
    {
        $cursor = \Illuminate\Support\Carbon::instance($fecha)->copy();
        $restantes = max(0, $dias);

        while ($restantes > 0) {
            $cursor->addDay();
            if (! $cursor->isWeekend()) {
                $restantes--;
            }
        }

        return $cursor;
    }

    /** Cuenta días hábiles (lunes a viernes) restantes entre hoy y la fecha límite. */
    public static function diasHabilesRestantes(\Carbon\CarbonInterface $limite): int
    {
        $hoy = now()->startOfDay();
        $fin = \Illuminate\Support\Carbon::instance($limite)->startOfDay();
        if ($fin->lt($hoy)) {
            return 0;
        }

        $dias = 0;
        $cursor = $hoy->copy();
        while ($cursor->lt($fin)) {
            $cursor->addDay();
            if (! $cursor->isWeekend()) {
                $dias++;
            }
        }

        return $dias;
    }
}
