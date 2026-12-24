<?php

namespace App\Models;

use App\Support\DacEstados;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CaseFile extends Model
{
    use HasFactory;

    // Valores del formulario → códigos de catálogo en la base de datos.
    const TIPOS_TRAMITE = [
        'denuncia' => 'COMPLAINT',
        'queja' => 'GRIEVANCE',
        'reclamo' => 'CLAIM',
        'peticion' => 'PETITION',
        'sugerencia' => 'SUGGESTION',
    ];

    const TIPOS_DOC = ['V' => 'V', 'E' => 'E', 'P' => 'PASSPORT'];

    const TIPOS_SENALADO = [
        'persona_natural' => 'NATURAL_PERSON',
        'persona_juridica' => 'LEGAL_ENTITY',
        'organo_ente' => 'GOV_AGENCY',
        'comuna' => 'COMMUNE',
        'consejo_comunal' => 'COMMUNAL_COUNCIL',
        'juez_paz' => 'JUSTICE_OF_PEACE',
        'otro' => 'OTHER',
    ];

    const EVIDENCIAS = [
        'ci_testigo' => 'WITNESS_ID',
        'ci_denunciante' => 'CLAIMANT_ID',
        'carta_exposicion' => 'COVER_LETTER',
        'fotografias' => 'PHOTOS',
        'video' => 'VIDEO',
        'grabacion_voz' => 'AUDIO',
        'otros_docs' => 'OTHER',
    ];

    const EVIDENCIAS_LABELS = [
        'ci_testigo' => 'Cédula de identidad del testigo',
        'ci_denunciante' => 'Cédula de identidad del denunciante',
        'carta_exposicion' => 'Carta de exposición de motivos',
        'fotografias' => 'Fotografías',
        'video' => 'Video',
        'grabacion_voz' => 'Grabación de voz',
        'otros_docs' => 'Otros documentos',
    ];

    protected $table = 'case_file';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'case_number',
        'tracking_code',
        'claim_type_id',
        'status_id',
        'citizen_id',
        'narrative',
        'incident_date',
        'incident_location',
        'other_instance',
        'other_instance_name',
        'is_popular_consultation',
        'sworn_declaration',
        'declaration_date',
        'protocolized_at',
        'qr_payload',
        'receipt_pdf_url',
        'physical_docs_deadline',
        'physical_docs_submitted',
        'physical_docs_date',
        'physical_file_number',
        'analyst_notes',
        'irregularity_type_id',
        'referral_unit_id',
        'referred_at',
        'referred_by',
        'referral_letter_url',
        'sigece_reference',
        'received_by',
        'assigned_unit_id',
        'assigned_position_id',
        'assigned_user_id',
        'assigned_funcionario_id',
        'assigned_area',
        'assigned_cargo',
        'assigned_figura',
        'assigned_funcionario_nombre',
        'assigned_at',
        'assigned_by',
        'assignment_notes',
        'deriv_scope',
        'deriv_dest_type',
        'deriv_unit',
        'deriv_external_entity',
        'deriv_office_number',
        'deriv_office_date',
        'deriv_letter_url',
        'deriv_fundamento',
        'deriv_recaudos',
        'deriv_citizen_notified',
        'deriv_citizen_notified_at',
        'deriv_citizen_notified_ref',
        'incident_lat',
        'incident_lng',
        'data_confirmation_days',
        'data_confirmation_deadline',
        'processing_started_at',
        'data_confirmed_at',
        'data_confirmation_identity_valid',
        'data_confirmation_evidences',
        'data_confirmation_other',
        'data_confirmed_by',
        'valuation_report_path',
        'valuation_report_name',
        'valuation_report_generated_at',
        'subsanation_started_at',
        'subsanation_deadline',
        'subsanation_completed_at',
        'subsanation_missing_docs',
        'closure_auto_number',
        'closure_auto_date',
        'closure_auto_url',
        'closure_reason',
        'improcedencia_otro_motivo',
        'expired_notified_at',
        'dac_approved',
        'dac_approved_by',
        'dac_approved_at',
        'comptroller_approved',
        'comptroller_approved_by',
        'comptroller_approved_at',
    ];

    protected $casts = [
        'incident_date' => 'date',
        'incident_lat' => 'decimal:7',
        'incident_lng' => 'decimal:7',
        'data_confirmation_days' => 'integer',
        'data_confirmation_deadline' => 'date',
        'processing_started_at' => 'datetime',
        'data_confirmed_at' => 'datetime',
        'data_confirmation_identity_valid' => 'boolean',
        'data_confirmation_evidences' => 'array',
        'valuation_report_generated_at' => 'datetime',
        'expired_notified_at' => 'datetime',
        'subsanation_started_at' => 'datetime',
        'subsanation_deadline' => 'date',
        'subsanation_completed_at' => 'datetime',
        'closure_auto_date' => 'date',
        'dac_approved' => 'boolean',
        'dac_approved_at' => 'datetime',
        'comptroller_approved' => 'boolean',
        'comptroller_approved_at' => 'datetime',
        'other_instance' => 'boolean',
        'is_popular_consultation' => 'boolean',
        'sworn_declaration' => 'boolean',
        'declaration_date' => 'datetime',
        'protocolized_at' => 'datetime',
        'physical_docs_deadline' => 'date',
        'physical_docs_submitted' => 'boolean',
        'physical_docs_date' => 'date',
        'referred_at' => 'datetime',
        'assigned_at' => 'datetime',
        'deriv_office_date' => 'date',
        'deriv_citizen_notified' => 'boolean',
        'deriv_citizen_notified_at' => 'date',
        'deriv_recaudos' => 'array',
    ];

    public function citizen()
    {
        return $this->belongsTo(Citizen::class, 'citizen_id');
    }

    public function claimType()
    {
        return $this->belongsTo(ClaimType::class, 'claim_type_id');
    }

    public function respondents()
    {
        return $this->hasMany(Respondent::class, 'case_file_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(StaffUser::class, 'assigned_user_id')->withoutGlobalScopes();
    }

    public function assignedFuncionario()
    {
        return $this->belongsTo(Funcionario::class, 'assigned_funcionario_id');
    }

    public function remisiones()
    {
        return $this->hasMany(CaseRemision::class, 'case_file_id')->orderByDesc('created_at');
    }

    public function notificacionesCiudadanas()
    {
        return $this->hasMany(CaseNotificacion::class, 'case_file_id')
            ->orderByDesc('response_date')
            ->orderByDesc('created_at');
    }

    public function planillaVersiones()
    {
        return $this->hasMany(CasePlanillaVersion::class, 'case_file_id')
            ->orderByDesc('version_number');
    }

    /**
     * Registra una nueva denuncia/trámite ciudadano dentro de una transacción,
     * verificando duplicados recientes y guardando ciudadano, señalados, consulta y evidencias.
     *
     * @return array{case: ?self, duplicado: ?self}
     */
    public static function registrarDenuncia(array $d, array $archivosEvidencias, ?string $solicitudId = null): array
    {
        return DB::transaction(function () use ($d, $archivosEvidencias, $solicitudId) {
            $c = $d['ciudadano'];
            $esConsulta = $d['tipo_tramite'] === 'denuncia' && ($d['es_consulta'] ?? false);

            $docTypeId = self::catalogId('id_document_type', self::TIPOS_DOC[$c['tipo_doc']]);
            $claimTypeId = self::catalogId('claim_type', self::TIPOS_TRAMITE[$d['tipo_tramite']]);

            // Verificación de duplicado reciente (Anti-doble clic / Spam / Idempotencia)
            $existingCitizen = Citizen::where('id_doc_type_id', $docTypeId)
                ->where('id_doc_number', $c['nro_doc'])
                ->lockForUpdate()
                ->first();

            if ($existingCitizen) {
                $duplicado = self::where('citizen_id', $existingCitizen->id)
                    ->where('claim_type_id', $claimTypeId)
                    ->where('created_at', '>=', now()->subMinutes(5))
                    ->whereRaw('TRIM(narrative) = ?', [trim($d['narracion'])])
                    ->first();

                if ($duplicado) {
                    return ['case' => null, 'duplicado' => $duplicado];
                }
            }

            $citLatVal = isset($d['cit_lat']) && is_numeric($d['cit_lat']) ? (float) $d['cit_lat'] : null;
            $citLngVal = isset($d['cit_lng']) && is_numeric($d['cit_lng']) ? (float) $d['cit_lng'] : null;

            $citizen = Citizen::guardarDesdeDenuncia(
                $docTypeId,
                $c['nro_doc'],
                $c,
                $citLatVal,
                $citLngVal,
                $existingCitizen
            );

            $esDenuncia = ($d['tipo_tramite'] ?? '') === 'denuncia';
            $otraInstVal = $esDenuncia ? ($d['otra_instancia'] ?? 'no') : 'no';
            $isOtraInstanciaSi = $esDenuncia && ($otraInstVal === 'si' || $otraInstVal === true || $otraInstVal === 1 || $otraInstVal === '1');

            // El lapso de 5 días hábiles improrrogables inicia cuando el trámite pasa a "En tramitación" (PROCESSING).
            $diasConfirmacion = 5;
            $fechaLimiteConfirmacion = null;

            $lat = isset($d['ubicacion_lat']) && is_numeric($d['ubicacion_lat'])
                ? (float) $d['ubicacion_lat']
                : (isset($d['sen_lat']) && is_numeric($d['sen_lat']) ? (float) $d['sen_lat'] : null);
            $lng = isset($d['ubicacion_lng']) && is_numeric($d['ubicacion_lng'])
                ? (float) $d['ubicacion_lng']
                : (isset($d['sen_lng']) && is_numeric($d['sen_lng']) ? (float) $d['sen_lng'] : null);

            $extraCode = [];
            if (DB::getDriverName() !== 'pgsql') {
                $letra = match (self::TIPOS_TRAMITE[$d['tipo_tramite']] ?? 'COMPLAINT') {
                    'GRIEVANCE' => 'Q',
                    'CLAIM' => 'R',
                    'PETITION' => 'P',
                    'SUGGESTION' => 'S',
                    default => 'D',
                };
                $anio = (int) now()->format('Y');
                $yy = now()->format('y');
                $tipoSeq = (int) (self::whereYear('created_at', $anio)->where('claim_type_id', $claimTypeId)->count()) + 1;
                $globalSeq = (int) (self::whereYear('created_at', $anio)->count()) + 1;
                $codigoGenerado = sprintf('CMP-DAC-%s-%02d-%s-%03d', $letra, $tipoSeq, $yy, $globalSeq);
                $extraCode = ['case_number' => $codigoGenerado, 'tracking_code' => $codigoGenerado];
            }

            $case = self::create(array_merge([
                'id' => $solicitudId ?: (string) Str::uuid(),
                'claim_type_id' => $claimTypeId,
                'status_id' => self::catalogId('case_status', 'RECEIVED'),
                'citizen_id' => $citizen->id,
                'narrative' => $d['narracion'],
                'incident_location' => $d['ubicacion_senalado'] ?? null,
                'incident_lat' => $lat,
                'incident_lng' => $lng,
                'data_confirmation_days' => $diasConfirmacion,
                'data_confirmation_deadline' => $fechaLimiteConfirmacion,
                'data_confirmed_at' => null,
                'other_instance' => $isOtraInstanciaSi,
                'other_instance_name' => $isOtraInstanciaSi ? ($d['cual_instancia'] ?? null) : null,
                'is_popular_consultation' => $esConsulta,
                'sworn_declaration' => true,
                'declaration_date' => now(),
            ], $extraCode));

            foreach ($d['senalados'] ?? [] as $s) {
                $case->respondents()->create([
                    'respondent_type_id' => self::catalogId('respondent_type', self::TIPOS_SENALADO[$s['tipo']]),
                    'location' => $d['ubicacion_senalado'],
                    'attributes' => $s['campos'] ?? [],
                ]);
            }

            if ($esConsulta) {
                DB::table('popular_consultation')->insert([
                    'case_file_id' => $case->id,
                    'project_name' => $d['proyecto']['nombre'],
                    'approval_date' => $d['proyecto']['fecha'],
                    'project_amount' => $d['proyecto']['monto'],
                    'funding_entity' => $d['proyecto']['financiador'],
                    'situr_code' => $d['proyecto']['situr'] ?? null,
                ]);
            }

            foreach ($archivosEvidencias as $tipo => $archivos) {
                if (! isset(self::EVIDENCIAS[$tipo])) {
                    continue;
                }
                DB::table('case_physical_doc')->insert([
                    'case_file_id' => $case->id,
                    'physical_doc_type_id' => self::catalogId('physical_doc_type', self::EVIDENCIAS[$tipo]),
                ]);
                foreach ($archivos as $archivo) {
                    DB::table('evidence_file')->insert([
                        'case_file_id' => $case->id,
                        'original_name' => $archivo->getClientOriginalName(),
                        'mime_type' => $archivo->getMimeType(),
                        'size_bytes' => $archivo->getSize(),
                        'storage_url' => $archivo->store("evidencias/{$case->id}"),
                    ]);
                }
            }

            return ['case' => $case->refresh(), 'duplicado' => null];
        });
    }

    /** La confirmación de datos se realiza presencialmente en la Contraloría por un funcionario. */
    public function confirmarDatosPublico(string $rectificacion = ''): array
    {
        return [
            'http' => 403,
            'body' => [
                'ok' => false,
                'mensaje' => 'La confirmación de datos y validación de evidencias se realiza de forma presencial en la sede de la Contraloría del Municipio Páez ante un funcionario autorizado.',
            ],
        ];
    }

    /** Registra la confirmación presencial de datos y evidencias desde el panel OAC. */
    public function confirmarDatosPanel(array $d, StaffUser $user): void
    {
        DB::transaction(function () use ($d, $user) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            $identidadValidada = (bool) ($d['identidad_validada'] ?? false);
            $evidencias = array_values(array_filter((array) ($d['evidencias'] ?? [])));
            $tieneOtrosDocs = in_array('otros_docs', $evidencias, true);
            $otroTexto = $tieneOtrosDocs ? trim((string) ($d['otro_texto'] ?? '')) : '';

            $e->update([
                'data_confirmed_at' => now(),
                'data_confirmed_by' => $user->id,
                'data_confirmation_identity_valid' => $identidadValidada,
                'data_confirmation_evidences' => $evidencias,
                'data_confirmation_other' => $otroTexto !== '' ? $otroTexto : null,
                'physical_docs_submitted' => true,
                'physical_docs_date' => now()->toDateString(),
            ]);

            $resumen = [];
            if ($identidadValidada) {
                $resumen[] = 'Identidad validada';
            }
            if (! empty($evidencias)) {
                $etiquetas = array_map(fn ($k) => self::EVIDENCIAS_LABELS[$k] ?? $k, $evidencias);
                $resumen[] = 'Evidencias consignadas: '.implode(', ', $etiquetas);
            }
            if ($otroTexto !== '') {
                $resumen[] = 'Otro: '.$otroTexto;
            }

            $e->registrarAccion($user->id, 'DOCUMENT_CHECK', [
                'accion' => 'DATA_CONFIRMATION_PANEL',
                'identidad_validada' => $identidadValidada,
                'evidencias' => $evidencias,
                'otro' => $otroTexto !== '' ? $otroTexto : null,
                'nota' => 'Confirmación presencial de datos registrada: '.(! empty($resumen) ? implode(' | ', $resumen) : 'Sin observaciones adicionales.'),
            ]);
        });
    }

    /** Consulta pública del estatus y observaciones del trámite por número de expediente o tracking code. */
    public static function consultarEstadoPublico(string $codigo): ?array
    {
        $case = DB::table('case_file as c')
            ->join('claim_type as t', 't.id', '=', 'c.claim_type_id')
            ->join('case_status as s', 's.id', '=', 'c.status_id')
            ->where(fn ($q) => $q->whereRaw('UPPER(c.case_number) = ?', [strtoupper($codigo)])
                ->orWhereRaw('LOWER(c.tracking_code) = ?', [strtolower($codigo)]))
            ->first([
                'c.id', 'c.case_number', 'c.tracking_code', 't.name as tipo', 't.code as tipo_codigo',
                'c.created_at', 's.name as estatus', 's.code as estatus_codigo', 's.is_terminal',
                'c.analyst_notes', 'c.incident_location', 'c.incident_lat', 'c.incident_lng',
                'c.data_confirmation_days', 'c.data_confirmation_deadline', 'c.data_confirmed_at',
                'c.data_confirmation_identity_valid', 'c.data_confirmation_evidences', 'c.data_confirmation_other',
                'c.expired_notified_at',
                'c.subsanation_deadline', 'c.subsanation_completed_at', 'c.subsanation_missing_docs',
                'c.closure_auto_number', 'c.closure_auto_date', 'c.closure_reason', 'c.improcedencia_otro_motivo',
            ]);

        if (! $case) {
            return null;
        }

        // Las observaciones/motivaciones de Actuaciones son internas de la OAC;
        // en Consultar Trámite solo se muestran las notificaciones formales al ciudadano.
        $observaciones = [];
        $ultimaObservacion = null;

        $deadline = $case->data_confirmation_deadline ? Carbon::parse($case->data_confirmation_deadline)->endOfDay() : null;
        $diasRestantes = $deadline ? DacEstados::diasHabilesRestantes($deadline) : 0;
        $esEnTramitacion = ($case->estatus_codigo === 'PROCESSING');
        $confirmacionVigente = ($esEnTramitacion && $deadline && now()->lte($deadline) && empty($case->data_confirmed_at));
        $lapsoVencido = ($esEnTramitacion && $deadline && now()->gt($deadline) && empty($case->data_confirmed_at));

        $evidenciasConfirmadasRaw = is_array($case->data_confirmation_evidences)
            ? $case->data_confirmation_evidences
            : (json_decode((string) $case->data_confirmation_evidences, true) ?: []);
        $evidenciasConfirmadas = array_map(fn ($k) => self::EVIDENCIAS_LABELS[$k] ?? $k, $evidenciasConfirmadasRaw);

        $subDeadline = $case->subsanation_deadline ? Carbon::parse($case->subsanation_deadline)->endOfDay() : null;
        $diasSubsanacion = $subDeadline ? DacEstados::diasHabilesRestantes($subDeadline) : 0;
        $subsanacionVigente = ($case->estatus_codigo === 'SUBSANATION' && $subDeadline && now()->lte($subDeadline));
        $subsanacionVencida = ($case->estatus_codigo === 'SUBSANATION' && $subDeadline && now()->gt($subDeadline));

        $respuestasCiudadano = collect();
        try {
            $respuestasCiudadano = DB::table('case_citizen_response')
                ->where('case_file_id', $case->id)
                ->orderByDesc('response_date')
                ->orderByDesc('created_at')
                ->get(['response_type', 'response_date', 'referred_entity', 'legal_basis', 'office_circular', 'subsanation_days', 'response_text', 'issued_by_name', 'issued_by_cargo']);
        } catch (\Throwable $th) {
            $respuestasCiudadano = collect();
        }

        $mensajeEstado = null;
        try {
            $msgRow = DB::table('mensajes_estado')
                ->where('estado_codigo', $case->estatus_codigo)
                ->where('activo', true)
                ->first(['titulo', 'mensaje']);
            if ($msgRow && trim((string) $msgRow->mensaje) !== '') {
                $mensajeEstado = ['titulo' => $msgRow->titulo, 'texto' => $msgRow->mensaje];
            }
        } catch (\Throwable $th) {
            $mensajeEstado = null;
        }

        $remisionActual = null;
        try {
            $remRow = DB::table('case_remisiones')
                ->where('case_file_id', $case->id)
                ->orderByDesc('created_at')
                ->first(['ente_destino', 'unidad_interna', 'ente_externo', 'numero_oficio', 'fecha_remision']);
            if ($remRow) {
                $remisionActual = [
                    'ente_destino' => $remRow->ente_destino,
                    'destino_especifico' => $remRow->unidad_interna ?: $remRow->ente_externo,
                    'numero_oficio' => $remRow->numero_oficio,
                    'fecha_remision' => $remRow->fecha_remision ? date('d/m/Y', strtotime($remRow->fecha_remision)) : null,
                ];
            }
        } catch (\Throwable $th) {
            $remisionActual = null;
        }

        return [
            'case_number' => $case->case_number,
            'tracking_code' => $case->tracking_code,
            'tipo' => $case->tipo,
            'tipo_codigo' => $case->tipo_codigo,
            'fecha' => date('d/m/Y', strtotime($case->created_at)),
            'estatus' => $case->estatus,
            'estatus_codigo' => $case->estatus_codigo,
            'cerrado' => (bool) $case->is_terminal,
            'mensaje_estado' => $mensajeEstado,
            'remision_actual' => $remisionActual,
            'observacion' => $ultimaObservacion,
            'observaciones' => $observaciones,
            'incident_location' => $case->incident_location,
            'incident_lat' => $case->incident_lat,
            'incident_lng' => $case->incident_lng,
            'google_maps_url' => ($case->incident_lat && $case->incident_lng) ? "https://www.google.com/maps?q={$case->incident_lat},{$case->incident_lng}" : null,
            'data_confirmation_days' => $case->data_confirmation_days ?? 5,
            'data_confirmation_deadline' => $case->data_confirmation_deadline ? date('d/m/Y', strtotime($case->data_confirmation_deadline)) : null,
            'data_confirmed_at' => $case->data_confirmed_at ? date('d/m/Y h:i a', strtotime($case->data_confirmed_at)) : null,
            'dias_restantes_confirmacion' => max(0, $diasRestantes),
            'confirmacion_vigente' => $confirmacionVigente,
            'lapso_vencido' => $lapsoVencido,
            'bloqueado_por_lapso' => $confirmacionVigente,
            'confirmacion_completada' => ! empty($case->data_confirmed_at),
            'confirmacion_identidad_validada' => (bool) ($case->data_confirmation_identity_valid ?? false),
            'confirmacion_evidencias' => $evidenciasConfirmadas,
            'confirmacion_otro' => $case->data_confirmation_other ?? null,
            'subsanation_deadline' => $case->subsanation_deadline ? date('d/m/Y', strtotime($case->subsanation_deadline)) : null,
            'subsanation_missing_docs' => $case->subsanation_missing_docs,
            'dias_restantes_subsanacion' => $diasSubsanacion,
            'subsanacion_vigente' => $subsanacionVigente,
            'subsanacion_vencida' => $subsanacionVencida,
            'closure_auto_number' => $case->closure_auto_number,
            'closure_auto_date' => $case->closure_auto_date ? date('d/m/Y', strtotime($case->closure_auto_date)) : null,
            'closure_reason' => ($case->closure_reason === 'Otro motivo' && ! empty($case->improcedencia_otro_motivo))
                ? 'Otro motivo: '.$case->improcedencia_otro_motivo
                : $case->closure_reason,
            'respuestas_ciudadano' => $respuestasCiudadano->map(fn ($r) => [
                'tipo' => $r->response_type,
                'fecha' => date('d/m/Y', strtotime($r->response_date)),
                'ente_remitido' => $r->referred_entity,
                'fundamento' => $r->legal_basis,
                'circular' => $r->office_circular,
                'dias_subsanacion' => $r->subsanation_days,
                'firmante' => trim(($r->issued_by_name ?? '').' — '.($r->issued_by_cargo ?? '')),
                'mensaje' => $r->response_text,
            ])->values()->all(),
        ];
    }

    /** Carga todos los datos necesarios para generar la planilla PDF del expediente. */
    public static function datosParaPlanilla(string $trackingCode): array
    {
        $case = self::with(['citizen', 'claimType', 'respondents.respondentType'])
            ->where(fn ($q) => $q->where('tracking_code', $trackingCode)->orWhere('case_number', $trackingCode))
            ->firstOrFail();

        return [
            'case' => $case,
            'c' => $case->citizen,
            'docTipo' => DB::table('id_document_type')->where('id', $case->citizen->id_doc_type_id)->value('code'),
            'consulta' => DB::table('popular_consultation')->where('case_file_id', $case->id)->first(),
            'evidencias' => DB::table('case_physical_doc')
                ->join('physical_doc_type', 'physical_doc_type.id', '=', 'case_physical_doc.physical_doc_type_id')
                ->where('case_file_id', $case->id)
                ->pluck('physical_doc_type.code')
                ->all(),
            'senalados' => $case->respondents->map(fn ($r) => self::filaSenalado($r->attributes ?? []))->all(),
            'tiposSenalado' => $case->respondents->pluck('respondentType.code')->all(),
        ];
    }

    /** Cambia el estatus o registra una observación en el expediente dentro de una transacción. */
    public function cambiarEstado(
        array $d,
        StaffUser $user,
        bool $ignorarLapsoConfirmacion = false,
        bool $dacOk = false,
        bool $contralorOk = false
    ): array {
        return DB::transaction(function () use ($d, $user, $ignorarLapsoConfirmacion, $dacOk, $contralorOk) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $estatus = self::estatusCatalogo();
            $actual = $estatus->firstWhere('id', $e->status_id);

            if ($actual->code !== $d['desde']) {
                return ['error' => "Otro usuario actualizó este expediente mientras usted lo revisaba (ahora está en {$actual->name}). Revise los cambios e intente de nuevo."];
            }

            // Tipificación hecha desde Actuaciones: vacío = conservar la actual.
            $tipo = $d['irregularity_type_id'] ?? null;
            $tipificar = fn () => $tipo && (int) $tipo !== (int) $e->irregularity_type_id
                && $e->clasificar(['irregularity_type_id' => $tipo, 'analyst_notes' => $e->analyst_notes], $user);

            $destino = $d['estatus'] ?? null;
            if (! $destino) {
                $tipificar();
                $e->registrarAccion($user->id, 'NOTE', ['nota' => $d['nota']]);

                return ['ok' => 'Observación registrada.'];
            }

            if (! in_array($destino, DacEstados::TRANSICIONES[$actual->code] ?? [], true)) {
                return ['error' => "Un expediente en {$actual->name} no puede pasar a ese estatus."];
            }

            // Bloqueo obligatorio durante los 5 días hábiles improrrogables de "En tramitación":
            // no se permite avanzar a otro estatus hasta que venza el lapso o se confirme la comparecencia en sede.
            if ($actual->code === 'PROCESSING' && $destino !== 'PROCESSING' && empty($e->data_confirmed_at)) {
                $deadlineCheck = $e->data_confirmation_deadline
                    ? Carbon::parse($e->data_confirmation_deadline)->endOfDay()
                    : null;
                if ($deadlineCheck && now()->lte($deadlineCheck)) {
                    $restantes = DacEstados::diasHabilesRestantes($deadlineCheck);

                    return ['error' => "El trámite se encuentra bloqueado durante el lapso de 5 días hábiles improrrogables de \"En tramitación\" (vence el {$deadlineCheck->format('d/m/Y')}, quedan {$restantes} día(s) hábil(es)). No puede avanzar de estatus hasta que transcurra dicho lapso o el ciudadano confirme sus datos y consigne las evidencias en sede."];
                }
            }

            // Regla del sistema: No se valora si falta documentación
            if ($destino === 'VALUATION' && ! $e->physical_docs_submitted && empty($d['documentacion_completa'])) {
                return ['error' => 'No se valora si falta documentación. Confirme primero los datos y la consignación completa de los recaudos físicos.'];
            }

            $nuevo = $estatus->firstWhere('code', $destino);
            if (! $nuevo) {
                return ['error' => "El estatus destino {$destino} no se encuentra disponible en el catálogo del sistema."];
            }

            $cambios = ['status_id' => $nuevo->id];
            if ($destino === 'PROCESSING' && $actual->code !== 'PROCESSING') {
                // Al pasar a "En tramitación" arranca oficialmente el lapso de 5 días hábiles improrrogables.
                $cambios['processing_started_at'] = $e->processing_started_at ?: now();
                $cambios['data_confirmation_days'] = 5;
                if (empty($e->data_confirmation_deadline) || empty($e->processing_started_at)) {
                    $cambios['data_confirmation_deadline'] = DacEstados::sumarDiasHabiles(now(), 5)->toDateString();
                }
            }
            if (in_array($destino, ['PROCESSING', 'VALUATION', 'IN_REVIEW'], true) && ! $e->protocolized_at) {
                $cambios += ['protocolized_at' => now(), 'received_by' => $user->id];
            }
            if ($destino === 'VALUATION' && ! empty($d['documentacion_completa']) && ! $e->physical_docs_submitted) {
                $cambios['physical_docs_submitted'] = true;
                $cambios['physical_docs_date'] = now()->toDateString();
            }
            if (! empty($d['valuation_report_path'])) {
                $cambios['valuation_report_path'] = $d['valuation_report_path'];
                $cambios['valuation_report_name'] = $d['valuation_report_name'] ?? 'Informe de Valoración';
                $cambios['valuation_report_generated_at'] = now();
            }

            $unidadNombre = null;
            if (in_array($destino, ['REMITTED', 'REFERRED'], true)) {
                $unidadNombre = ! empty($d['referral_unit_id'])
                    ? DB::table('referral_unit')->where('id', $d['referral_unit_id'])->value('name')
                    : ($d['assigned_area'] ?? $e->assigned_area);

                $cambios += [
                    'referral_unit_id' => $d['referral_unit_id'] ?? $e->referral_unit_id,
                    'assigned_unit_id' => $d['referral_unit_id'] ?? $e->assigned_unit_id,
                    'referred_at' => now(),
                    'referred_by' => $user->id,
                    'referral_letter_url' => $d['referral_letter_url'] ?? null,
                    'assigned_area' => $d['assigned_area'] ?? $unidadNombre ?? $e->assigned_area,
                    'assigned_cargo' => $d['assigned_cargo'] ?? $e->assigned_cargo,
                    'assigned_figura' => $d['assigned_figura'] ?? $e->assigned_figura,
                    'assigned_funcionario_id' => $d['assigned_funcionario_id'] ?? $e->assigned_funcionario_id,
                    'assigned_funcionario_nombre' => $d['assigned_funcionario_nombre'] ?? $e->assigned_funcionario_nombre,
                    'assigned_user_id' => $d['assigned_user_id'] ?? $e->assigned_user_id,
                    'assigned_at' => now(),
                    'assigned_by' => $user->id,
                    'assignment_notes' => $d['assignment_notes'] ?? $d['nota'] ?? $e->assignment_notes,
                    'deriv_scope' => 'Competencia de la Contraloría del Municipio Páez',
                    'deriv_dest_type' => 'Contraloría del Municipio Páez',
                    'deriv_unit' => $d['assigned_area'] ?? $unidadNombre,
                    'deriv_office_date' => now()->toDateString(),
                    'deriv_letter_url' => $d['referral_letter_url'] ?? null,
                ];
            }

            if ($destino === 'DERIVED') {
                $ambito = $d['deriv_dest_type'] ?? 'Contraloría del Municipio Páez';
                $cambios += [
                    'referred_at' => now(),
                    'referred_by' => $user->id,
                    'deriv_scope' => $ambito,
                    'deriv_dest_type' => $ambito,
                    'deriv_unit' => $d['deriv_unit'] ?? null,
                    'deriv_external_entity' => $d['deriv_external_entity'] ?? null,
                    'deriv_office_number' => $d['deriv_office_number'] ?? null,
                    'deriv_office_date' => $d['deriv_office_date'] ?? now()->toDateString(),
                    'deriv_fundamento' => $d['deriv_fundamento'] ?? null,
                    'deriv_letter_url' => $d['referral_letter_url'] ?? null,
                ];
            }

            if (in_array($destino, ['ARCHIVED', 'INVALIDATED'], true)) {
                $causal = $d['closure_reason'] ?? $e->closure_reason;
                $otroMotivo = ($causal === 'Otro motivo') ? trim((string) ($d['improcedencia_otro_motivo'] ?? '')) : null;
                $cambios += [
                    'closure_auto_number' => $d['closure_auto_number'] ?? $e->closure_auto_number,
                    'closure_auto_date' => $d['closure_auto_date'] ?? now()->toDateString(),
                    'closure_auto_url' => $d['closure_auto_url'] ?? $e->closure_auto_url,
                    'closure_reason' => $causal,
                    'improcedencia_otro_motivo' => $otroMotivo,
                    'dac_approved' => $dacOk,
                    'dac_approved_by' => $dacOk ? ($d['dac_approved_by'] ?? $user->nombre) : null,
                    'dac_approved_at' => $dacOk ? now() : null,
                    'comptroller_approved' => $contralorOk,
                    'comptroller_approved_by' => $contralorOk ? ($d['comptroller_approved_by'] ?? 'Contralor(a) Municipal') : null,
                    'comptroller_approved_at' => $contralorOk ? now() : null,
                ];
            }

            $tipificar(); // antes de cambiar el estatus: un expediente cerrado ya no se tipifica
            $e->update($cambios);

            if (in_array($destino, ['REMITTED', 'REFERRED', 'DERIVED'], true)) {
                $ambitoRem = $destino === 'DERIVED'
                    ? ($d['deriv_dest_type'] ?? 'Contraloría del Municipio Páez')
                    : 'Competencia de la Contraloría del Municipio Páez';

                CaseRemision::create([
                    'case_file_id' => $e->id,
                    'user_id' => $user->id,
                    'ambito_competencia' => $ambitoRem,
                    'ente_destino' => $ambitoRem,
                    'unidad_interna' => $destino === 'DERIVED' ? ($d['deriv_unit'] ?? null) : ($d['assigned_area'] ?? $unidadNombre),
                    'ente_externo' => $destino === 'DERIVED' ? ($d['deriv_external_entity'] ?? null) : null,
                    'referral_unit_id' => $d['referral_unit_id'] ?? null,
                    'numero_oficio' => $d['deriv_office_number'] ?? null,
                    'fecha_remision' => $d['deriv_office_date'] ?? now()->toDateString(),
                    'fundamento_valoracion' => $d['deriv_fundamento'] ?? null,
                    'oficio_url' => $d['referral_letter_url'] ?? null,
                    'observacion' => $d['nota'],
                ]);
            }

            if ($destino === 'INVALIDATED' && ! empty($d['notificar_improcedencia'])) {
                $motivoTexto = ($cambios['closure_reason'] === 'Otro motivo' && ! empty($cambios['improcedencia_otro_motivo']))
                    ? 'Otro motivo: '.$cambios['improcedencia_otro_motivo']
                    : ($cambios['closure_reason'] ?? 'Improcedente');

                CaseNotificacion::create([
                    'case_file_id' => $e->id,
                    'user_id' => $user->id,
                    'response_type' => 'Auto de cierre / Improcedencia',
                    'response_date' => now()->toDateString(),
                    'referred_entity' => 'Contraloría del Municipio Páez',
                    'response_text' => "Se declara improcedente el expediente {$e->case_number}. Causal: {$motivoTexto}. Notificado al Contralor(a) Municipal y al ciudadano denunciante.",
                    'issued_by_name' => $user->nombre,
                    'issued_by_cargo' => $user->cargo() ?? 'Dirección de Atención al Ciudadano',
                    'notificacion_efectiva' => true,
                    'medio_notificacion' => 'Sistema / Sede DAC',
                    'fecha_notificacion' => now()->toDateString(),
                ]);
            }

            $logId = DB::table('case_status_log')->where('case_file_id', $e->id)->where('new_status', $nuevo->id)->max('id');
            if ($logId) {
                DB::table('case_status_log')->where('id', $logId)->update(['changed_by' => $user->id]);
            }

            $e->registrarAccion($user->id, 'STATUS_CHANGE', [
                'de' => $actual->code,
                'a' => $destino,
                'nota' => $d['nota'],
                'unidad' => in_array($destino, ['REMITTED', 'REFERRED'], true) ? ($d['assigned_area'] ?? $unidadNombre) : ($d['deriv_dest_type'] ?? null),
                'responsable' => in_array($destino, ['REMITTED', 'REFERRED'], true) ? ($d['assigned_funcionario_nombre'] ?? null) : null,
                'cargo' => in_array($destino, ['REMITTED', 'REFERRED'], true) ? ($d['assigned_cargo'] ?? null) : null,
                'figura' => in_array($destino, ['REMITTED', 'REFERRED'], true) ? ($d['assigned_figura'] ?? null) : null,
                'ambito' => $destino === 'DERIVED' ? ($d['deriv_dest_type'] ?? null) : null,
                'oficio' => $d['referral_letter_url'] ?? null,
                'informe_valoracion' => $d['valuation_report_name'] ?? null,
                'auto_numero' => in_array($destino, ['ARCHIVED', 'INVALIDATED'], true) ? ($d['closure_auto_number'] ?? null) : null,
                'causal' => $destino === 'INVALIDATED' ? ($d['closure_reason'] ?? null) : null,
                'otro_motivo' => $destino === 'INVALIDATED' ? ($cambios['improcedencia_otro_motivo'] ?? null) : null,
            ]);

            return ['ok' => "Expediente actualizado a {$nuevo->name}."];
        });
    }

    /** Registra la consignación de recaudos físicos y número de expediente físico. */
    public function actualizarRecaudosFisicos(array $d, bool $consignados, StaffUser $user): void
    {
        DB::transaction(function () use ($d, $consignados, $user) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $e->update([
                'physical_docs_submitted' => $consignados,
                'physical_docs_date' => $consignados ? ($d['physical_docs_date'] ?? now()->toDateString()) : null,
                'physical_file_number' => filled($d['physical_file_number'] ?? null) ? trim($d['physical_file_number']) : $e->physical_file_number,
            ]);

            $e->registrarAccion($user->id, 'DOCUMENT_CHECK', [
                'consignados' => $consignados ? 'Sí' : 'No',
                'expediente_fisico' => $e->physical_file_number,
                'nota' => $consignados
                    ? 'Se registró la consignación física de los recaudos en sede.'
                    : 'Se marcó pendiente la consignación física de los recaudos.',
            ]);
        });
    }

    /** Registra la comparecencia presencial del ciudadano y concluye el lapso de confirmación/subsanación. */
    public function registrarComparecencia(StaffUser $user): void
    {
        DB::transaction(function () use ($user) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            $cambios = [
                'data_confirmed_at' => now(),
                'physical_docs_submitted' => true,
                'physical_docs_date' => now()->toDateString(),
            ];

            if (! empty($e->subsanation_deadline) && empty($e->subsanation_completed_at)) {
                $cambios['subsanation_completed_at'] = now();
            }

            $e->update($cambios);

            $e->registrarAccion($user->id, 'DOCUMENT_CHECK', [
                'nota' => 'Comparecencia presencial del ciudadano: Se presentó en sede OAC, verificó la conformidad de sus datos y consignó los recaudos requeridos.',
                'fecha_confirmacion' => now()->toDateTimeString(),
            ]);
        });
    }

    /** Tipifica la irregularidad y guarda las notas del analista. */
    public function clasificar(array $d, StaffUser $user): bool
    {
        return DB::transaction(function () use ($d, $user) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $cerrado = (bool) DB::table('case_status')->where('id', $e->status_id)->value('is_terminal');
            if ($cerrado) {
                return false;
            }

            $e->update([
                'irregularity_type_id' => $d['irregularity_type_id'] ?? null,
                'analyst_notes' => $d['analyst_notes'] ?? null,
            ]);
            $e->registrarAccion($user->id, 'CLASSIFICATION', [
                'irregularidad' => DB::table('irregularity_type')->where('id', $d['irregularity_type_id'] ?? null)->value('name'),
                'nota' => $d['analyst_notes'] ?? null,
            ]);

            return true;
        });
    }

    /** Asigna el expediente a un funcionario del directorio. */
    public function asignarPorFuncionario(Funcionario $func, ?string $notes, StaffUser $user): void
    {
        DB::transaction(function () use ($func, $notes, $user) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            $e->update([
                'assigned_funcionario_id' => $func->id,
                'assigned_area' => $func->area_direccion,
                'assigned_cargo' => $func->cargo,
                'assigned_figura' => $func->figura,
                'assigned_funcionario_nombre' => $func->nombre_completo,
                'assigned_unit_id' => $func->referral_unit_id ?? $e->assigned_unit_id,
                'assigned_position_id' => $func->job_position_id ?? $e->assigned_position_id,
                'assigned_user_id' => $func->staff_user_id,
                'assigned_at' => now(),
                'assigned_by' => $user->id,
                'assignment_notes' => $notes,
            ]);

            $e->registrarAccion($user->id, 'ASSIGNMENT', [
                'tipo_accion' => 'Asignación de trámite',
                'caso' => $e->case_number,
                'oficina' => $func->area_direccion,
                'cargo' => $func->cargo,
                'figura' => $func->figura,
                'funcionario' => $func->nombre_completo,
                'nota' => $notes,
            ]);
        });
    }

    /** Asigna el expediente manualmente por unidad, cargo y usuario de staff. */
    public function asignarManual(array $d, StaffUser $user): void
    {
        DB::transaction(function () use ($d, $user) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            $nombreOficina = DB::table('referral_unit')->where('id', $d['assigned_unit_id'])->value('name') ?? 'Oficina designada';
            $nombreCargo = DB::table('job_position')->where('id', $d['assigned_position_id'])->value('title') ?? 'Cargo designado';
            $nombreFuncionario = ! empty($d['assigned_user_id'])
                ? (DB::table('staff_user')->where('id', $d['assigned_user_id'])->selectRaw("first_name || ' ' || last_name as nombre")->value('nombre') ?? null)
                : null;

            $e->update([
                'assigned_unit_id' => $d['assigned_unit_id'],
                'assigned_position_id' => $d['assigned_position_id'],
                'assigned_user_id' => $d['assigned_user_id'] ?? null,
                'assigned_area' => $nombreOficina,
                'assigned_cargo' => $nombreCargo,
                'assigned_funcionario_nombre' => $nombreFuncionario,
                'assigned_at' => now(),
                'assigned_by' => $user->id,
                'assignment_notes' => $d['assignment_notes'] ?? null,
            ]);

            $e->registrarAccion($user->id, 'ASSIGNMENT', [
                'tipo_accion' => 'Asignación de trámite',
                'caso' => $e->case_number,
                'oficina' => $nombreOficina,
                'cargo' => $nombreCargo,
                'funcionario' => $nombreFuncionario,
                'nota' => $d['assignment_notes'] ?? null,
            ]);
        });
    }

    /** Registra una acción en la bitácora del expediente. */
    public function registrarAccion(int|string $userId, string $tipo, array $payload): void
    {
        DB::table('case_action')->insert([
            'case_file_id' => $this->id,
            'user_id' => $userId,
            'action_type' => $tipo,
            'payload' => json_encode(array_filter($payload, fn ($v) => $v !== null)),
        ]);
    }

    /**
     * Genera la planilla PDF asegurando que siempre entre completa en 1 sola hoja carta.
     */
    public static function generarPlanillaUnaPagina(array $datos)
    {
        $narrativa = (string) ($datos['case']->narrative ?? '');
        $extractoLen = min(mb_strlen($narrativa), 900);
        $peso = $extractoLen + (max(0, count($datos['senalados']) - 3) * 140);

        $dpi = match (true) {
            $peso > 1100 => 116,
            default => 104,
        };

        $margenMm = $peso > 1100 ? 9 : 10;
        $narrFontPx = $peso > 700 ? 9.0 : 9.8;

        for ($intento = 0; $intento < 10; $intento++) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.planilla', $datos + [
                'margenMm' => $margenMm,
                'narrFontPx' => $narrFontPx,
            ])
                ->setPaper('letter')
                ->setOption('dpi', $dpi);

            $dompdf = $pdf->getDomPDF();
            $dompdf->render();

            if ($dompdf->get_canvas()->get_page_count() <= 1) {
                return $pdf;
            }

            $dpi += 10;
            $margenMm = max(6, $margenMm - 1);
            $narrFontPx = max(6.8, $narrFontPx - 0.4);
        }

        return $pdf;
    }

    /**
     * Lista estructurada de los campos de la planilla con su valor actual y si están vacíos
     * (solo los vacíos pueden ser completados desde el panel OAC).
     */
    public function estructuraCamposPlanilla(): array
    {
        $this->loadMissing(['citizen', 'respondents.respondentType']);
        $c = $this->citizen;
        $cd = is_array($c->contact_data) ? $c->contact_data : [];
        $consulta = DB::table('popular_consultation')->where('case_file_id', $this->id)->first();

        $mk = fn (string $key, string $label, mixed $val, string $type = 'text', ?array $options = null, array $meta = []) => array_merge([
            'key' => $key,
            'label' => $label,
            'value' => $val !== null ? trim((string) $val) : '',
            'editable' => ($val === null || trim((string) $val) === ''),
            'type' => $type,
            'options' => $options,
        ], $meta);

        $profesiones = [];
        try {
            $profesiones = Profesion::nombresParaSelect();
        } catch (\Throwable $th) {
            $profesiones = [];
        }

        $geoRuta = resource_path('data/venezuela_geo.json');
        $geoData = file_exists($geoRuta) ? (json_decode(file_get_contents($geoRuta), true) ?: []) : [];
        $municipiosPortuguesa = array_keys($geoData['Portuguesa'] ?? []);
        sort($municipiosPortuguesa);
        $parroquiasPortuguesa = collect($geoData['Portuguesa'] ?? [])->flatten()->unique()->sort()->values()->all();

        $ciudadesVenezuela = [
            'Acarigua', 'Anaco', 'Araure', 'Barcelona', 'Barinas', 'Barquisimeto', 'Cabimas', 'Cagua',
            'Calabozo', 'Caraballeda', 'Caracas', 'Carúpano', 'Catia La Mar', 'Ciudad Bolívar',
            'Ciudad Guayana (Puerto Ordaz / San Félix)', 'Ciudad Ojeda', 'Coro', 'Cumaná',
            'El Tigre', 'El Tocuyo', 'Guanare', 'Guarenas', 'Guatire', 'La Asunción', 'La Guaira',
            'La Victoria', 'Los Teques', 'Maiquetía', 'Maracaibo', 'Maracay', 'Maturín', 'Mérida',
            'Ocumare del Tuy', 'Porlamar', 'Puerto Cabello', 'Puerto La Cruz', 'Punto Fijo',
            'San Carlos', 'San Cristóbal', 'San Felipe', 'San Fernando de Apure',
            'San Juan de los Morros', 'Trujillo', 'Tucupita', 'Turmero', 'Upata', 'Valencia',
            'Valera', 'Valle de la Pascua',
        ];

        $ciudadano = [
            $mk('citizen.birth_date', 'Fecha de nacimiento', $c->birth_date?->format('Y-m-d'), 'date', null, [
                'max' => now()->subYears(18)->format('Y-m-d'),
            ]),
            $mk('citizen.birth_place', 'Lugar de nacimiento', $cd['birth_place'] ?? '', 'geo_birth_place'),
            $mk('citizen.marital_status', 'Estado civil', $cd['marital_status'] ?? '', 'select_other', [
                'Soltero(a)', 'Casado(a)', 'Divorciado(a)', 'Viudo(a)',
            ], [
                'other_value' => 'Otro',
                'other_label' => 'Otro',
                'other_placeholder' => 'Especifique estado civil...',
            ]),
            $mk('citizen.education_level', 'Nivel educativo', $cd['education_level'] ?? '', 'select', [
                'Sin instrucción / Ninguno',
                'Educación Inicial / Preescolar',
                'Primaria',
                'Secundaria / Bachillerato',
                'Técnico Medio',
                'Técnico Superior Universitario (TSU)',
                'Universitario',
                'Postgrado',
                'Especialización',
                'Maestría',
                'Doctorado',
                'Formación Profesional / Oficios',
            ]),
            $mk('citizen.profession', 'Profesión', $cd['profession'] ?? '', 'select_other', $profesiones, [
                'other_value' => 'Otra',
                'other_label' => 'Otra',
                'other_placeholder' => 'Especifique su profesión...',
            ]),
            $mk('citizen.occupation', 'Ocupación', $cd['occupation'] ?? '', 'text', null, [
                'placeholder' => 'Ej. Comerciante',
            ]),
            $mk('citizen.parish', 'Parroquia', $c->parish, 'select_other', $parroquiasPortuguesa, [
                'other_value' => 'Otra',
                'other_label' => 'Otra Parroquia',
                'other_placeholder' => 'Especifique parroquia...',
            ]),
            $mk('citizen.municipality', 'Municipio', $c->municipality, 'select_other', $municipiosPortuguesa, [
                'other_value' => 'Otro',
                'other_label' => 'Otro Municipio',
                'other_placeholder' => 'Especifique municipio...',
            ]),
            $mk('citizen.city', 'Ciudad', $c->city, 'select_other', $ciudadesVenezuela, [
                'other_value' => 'Otra',
                'other_label' => 'Otra Ciudad',
                'other_placeholder' => 'Especifique su ciudad...',
            ]),
            $mk('citizen.home_phone', 'Teléfono habitación', $cd['home_phone'] ?? '', 'phone', [
                '0255', '0257', '0212', '0241', '0251', '0273', '0261', '0243', '0274', '0276', '0281', '0286',
            ]),
            $mk('citizen.mobile_phone', 'Teléfono celular', $c->mobile_phone, 'phone', [
                '0412', '0414', '0416', '0422', '0424', '0426',
            ]),
            $mk('citizen.work_phone', 'Teléfono trabajo', $cd['work_phone'] ?? '', 'phone', [
                '0255', '0257', '0212', '0241', '0251', '0273', '0261', '0243', '3301',
            ]),
        ];

        $senaladosCampos = [];
        $etiquetasAttr = [
            'pn-tipo-doc' => 'Tipo doc. (V/E/P)',
            'pn-nro-doc' => 'Documento de identidad del señalado',
            'pn-nombres' => 'Apellidos y nombres del señalado',
            'jp-tipo-doc' => 'Tipo doc. Juez de Paz',
            'jp-nro-doc' => 'Cédula Juez de Paz',
            'jp-nombres' => 'Apellidos y nombres Juez de Paz',
            'pj-rif' => 'R.I.F. Persona Jurídica',
            'pj-razon' => 'Razón social Persona Jurídica',
            'oe-rif' => 'R.I.F. Órgano o Ente',
            'oe-nombre' => 'Nombre del Órgano o Ente',
            'cm-nombre' => 'Nombre de la Comuna',
            'cm-situr' => 'Código SITUR Comuna',
            'cc-nombre' => 'Nombre del Consejo Comunal',
            'cc-situr' => 'Código SITUR Consejo Comunal',
            'cc-rif' => 'R.I.F. Consejo Comunal',
            'ot-tipo' => 'Tipo (Otro señalado)',
            'ot-documento' => 'Cédula / R.I.F. (Otro)',
            'ot-nombre' => 'Nombre o denominación (Otro)',
        ];
        $porTipo = [
            'NATURAL_PERSON' => ['pn-tipo-doc', 'pn-nro-doc', 'pn-nombres'],
            'JUSTICE_OF_PEACE' => ['jp-tipo-doc', 'jp-nro-doc', 'jp-nombres'],
            'LEGAL_ENTITY' => ['pj-rif', 'pj-razon'],
            'GOV_AGENCY' => ['oe-rif', 'oe-nombre'],
            'COMMUNE' => ['cm-nombre', 'cm-situr'],
            'COMMUNAL_COUNCIL' => ['cc-nombre', 'cc-situr', 'cc-rif'],
            'OTHER' => ['ot-tipo', 'ot-documento', 'ot-nombre'],
        ];

        foreach ($this->respondents as $r) {
            $attrs = is_array($r->attributes) ? $r->attributes : [];
            $code = $r->respondentType?->code ?? 'OTHER';
            $keys = $porTipo[$code] ?? ['ot-tipo', 'ot-documento', 'ot-nombre'];

            $camposR = [
                $mk("respondent.{$r->id}.location", 'Ubicación geográfica del señalado', $r->location),
            ];
            foreach ($keys as $k) {
                $camposR[] = $mk(
                    "respondent.{$r->id}.{$k}",
                    $etiquetasAttr[$k] ?? $k,
                    $attrs[$k] ?? '',
                    str_ends_with($k, '-tipo-doc') ? 'select' : 'text',
                    str_ends_with($k, '-tipo-doc') ? ['V', 'E', 'P'] : null
                );
            }

            $senaladosCampos[] = [
                'id' => $r->id,
                'tipo_codigo' => $code,
                'tipo_nombre' => $r->respondentType?->name ?? $code,
                'campos' => $camposR,
            ];
        }

        $proyectoCampos = [];
        if ($consulta) {
            $proyectoCampos = [
                $mk('consulta.situr_code', 'Código SITUR del proyecto', $consulta->situr_code ?? ''),
            ];
        }

        return [
            'ciudadano' => $ciudadano,
            'senalados' => $senaladosCampos,
            'proyecto' => $proyectoCampos,
        ];
    }

    /**
     * Completa ÚNICAMENTE los campos vacíos de la planilla, archiva la planilla anterior (v1 si no existía)
     * y genera una nueva versión predominante registrada en la bitácora.
     *
     * @return array{ok?: string, error?: string, version?: CasePlanillaVersion}
     */
    public function completarPlanillaYVersionar(array $input, StaffUser $user, ?string $observacion = null): array
    {
        return DB::transaction(function () use ($input, $user, $observacion) {
            $e = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $e->loadMissing(['citizen', 'claimType', 'respondents.respondentType']);
            $c = $e->citizen;
            $cd = is_array($c->contact_data) ? $c->contact_data : [];

            $estructura = $e->estructuraCamposPlanilla();
            $camposCompletados = [];

            // Asegurar que exista snapshot v1 (planilla original antes del primer llenado OAC)
            $versionActualMax = (int) CasePlanillaVersion::where('case_file_id', $e->id)->max('version_number');
            if ($versionActualMax === 0) {
                $datosOrig = self::datosParaPlanilla($e->tracking_code);
                $pdfOrig = self::generarPlanillaUnaPagina($datosOrig);
                $rutaOrig = "planillas/{$e->id}/planilla-{$e->case_number}-v1.pdf";
                Storage::put($rutaOrig, $pdfOrig->output());

                CasePlanillaVersion::create([
                    'case_file_id' => $e->id,
                    'version_number' => 1,
                    'es_vigente' => true,
                    'pdf_path' => $rutaOrig,
                    'pdf_name' => "planilla-{$e->case_number}-v1.pdf",
                    'snapshot_datos' => self::construirSnapshotPlanilla($datosOrig),
                    'campos_completados' => [],
                    'observacion' => 'Planilla original registrada por el portal público.',
                    'created_by' => null,
                ]);
                $versionActualMax = 1;
            }

            // 1. Ciudadano — solo aceptar campos que estén VACÍOS actualmente
            $citUpdates = [];
            $cdUpdates = $cd;
            $cdModificado = false;
            $mapCitDirect = ['birth_date', 'parish', 'municipality', 'city', 'mobile_phone'];
            $mapCitCd = ['birth_place', 'marital_status', 'education_level', 'profession', 'occupation', 'home_phone', 'work_phone'];

            foreach ($estructura['ciudadano'] as $campo) {
                if (! $campo['editable']) {
                    continue;
                }
                $subKey = substr($campo['key'], strlen('citizen.'));
                $nuevoVal = trim((string) ($input['citizen'][$subKey] ?? ''));
                if ($nuevoVal === '') {
                    continue;
                }
                if (in_array($subKey, $mapCitDirect, true)) {
                    $citUpdates[$subKey] = $nuevoVal;
                    $camposCompletados[$campo['label']] = $nuevoVal;
                } elseif (in_array($subKey, $mapCitCd, true)) {
                    $cdUpdates[$subKey] = $nuevoVal;
                    $cdModificado = true;
                    $camposCompletados[$campo['label']] = $nuevoVal;
                }
            }
            if ($cdModificado) {
                $citUpdates['contact_data'] = $cdUpdates;
            }
            if (! empty($citUpdates)) {
                $c->update($citUpdates);
            }

            // 2. Señalados — solo aceptar campos vacíos de cada señalado
            foreach ($estructura['senalados'] as $grupoSen) {
                $rId = $grupoSen['id'];
                $resp = $e->respondents->firstWhere('id', $rId);
                if (! $resp) {
                    continue;
                }
                $attrs = is_array($resp->attributes) ? $resp->attributes : [];
                $locNuevo = null;
                $respMod = false;

                foreach ($grupoSen['campos'] as $campo) {
                    if (! $campo['editable']) {
                        continue;
                    }
                    $prefix = "respondent.{$rId}.";
                    $subKey = substr($campo['key'], strlen($prefix));
                    $nuevoVal = trim((string) ($input['respondent'][$rId][$subKey] ?? ''));
                    if ($nuevoVal === '') {
                        continue;
                    }
                    if ($subKey === 'location') {
                        $locNuevo = $nuevoVal;
                        $respMod = true;
                    } else {
                        $attrs[$subKey] = $nuevoVal;
                        $respMod = true;
                    }
                    $camposCompletados["Señalado ({$grupoSen['tipo_nombre']}): {$campo['label']}"] = $nuevoVal;
                }

                if ($respMod) {
                    $updateResp = ['attributes' => $attrs];
                    if ($locNuevo !== null) {
                        $updateResp['location'] = $locNuevo;
                    }
                    $resp->update($updateResp);
                }
            }

            // 3. Proyecto Consulta Popular
            foreach ($estructura['proyecto'] as $campo) {
                if (! $campo['editable']) {
                    continue;
                }
                $subKey = substr($campo['key'], strlen('consulta.'));
                $nuevoVal = trim((string) ($input['consulta'][$subKey] ?? ''));
                if ($nuevoVal === '') {
                    continue;
                }
                if ($subKey === 'situr_code') {
                    DB::table('popular_consultation')
                        ->where('case_file_id', $e->id)
                        ->update(['situr_code' => $nuevoVal]);
                    $camposCompletados[$campo['label']] = $nuevoVal;
                }
            }

            if (empty($camposCompletados)) {
                return ['error' => 'No se ingresó ningún dato nuevo en los campos vacíos disponibles. Los campos ya llenados por el ciudadano no pueden ser modificados.'];
            }

            // Generar nueva versión predominante de la planilla
            $nuevaVersionNum = $versionActualMax + 1;
            $datosNuevos = self::datosParaPlanilla($e->tracking_code);
            $pdfNuevo = self::generarPlanillaUnaPagina($datosNuevos);
            $rutaNueva = "planillas/{$e->id}/planilla-{$e->case_number}-v{$nuevaVersionNum}.pdf";
            Storage::put($rutaNueva, $pdfNuevo->output());

            CasePlanillaVersion::where('case_file_id', $e->id)->update(['es_vigente' => false]);

            $version = CasePlanillaVersion::create([
                'case_file_id' => $e->id,
                'version_number' => $nuevaVersionNum,
                'es_vigente' => true,
                'pdf_path' => $rutaNueva,
                'pdf_name' => "planilla-{$e->case_number}-v{$nuevaVersionNum}.pdf",
                'snapshot_datos' => self::construirSnapshotPlanilla($datosNuevos),
                'campos_completados' => $camposCompletados,
                'observacion' => filled($observacion) ? trim($observacion) : 'Completado de campos vacíos por funcionario OAC.',
                'created_by' => $user->id,
            ]);

            $resumenLista = collect($camposCompletados)
                ->map(fn ($v, $k) => "{$k}: {$v}")
                ->implode(' | ');

            $e->registrarAccion($user->id, 'NOTE', [
                'accion' => 'PLANILLA_COMPLETADA',
                'version' => $nuevaVersionNum,
                'campos' => $camposCompletados,
                'nota' => "Planilla actualizada a v{$nuevaVersionNum} (campos vacíos completados): {$resumenLista}"
                    .(filled($observacion) ? " — Observación: ".trim($observacion) : ''),
            ]);

            return [
                'ok' => "Se generó la nueva planilla actualizada (v{$nuevaVersionNum}) y se registró en la bitácora de cambios. La planilla anterior (v{$versionActualMax}) quedó archivada para trazabilidad.",
                'version' => $version,
            ];
        });
    }

    private static function construirSnapshotPlanilla(array $datos): array
    {
        return [
            'case_number' => $datos['case']->case_number,
            'ciudadano' => [
                'nombre' => trim($datos['c']->first_name.' '.$datos['c']->last_name),
                'doc' => $datos['docTipo'].'-'.$datos['c']->id_doc_number,
                'birth_date' => $datos['c']->birth_date?->format('Y-m-d'),
                'parish' => $datos['c']->parish,
                'municipality' => $datos['c']->municipality,
                'city' => $datos['c']->city,
                'mobile_phone' => $datos['c']->mobile_phone,
                'contact_data' => $datos['c']->contact_data ?? [],
            ],
            'senalados' => $datos['senalados'],
            'consulta' => $datos['consulta'] ? (array) $datos['consulta'] : null,
        ];
    }

    public static function estatusCatalogo()
    {
        return DB::table('case_status')->orderBy('sort_order')->get();
    }

    private static function catalogId(string $table, string $code): int
    {
        $id = DB::table($table)->where('code', $code)->value('id');
        if ($id === null) {
            throw new \RuntimeException("Falta el código {$code} en el catálogo {$table}");
        }

        return $id;
    }

    private static function filaSenalado(array $a): array
    {
        $doc = fn ($tipo, $nro) => isset($a[$nro]) ? trim(($a[$tipo] ?? '').'-'.$a[$nro], '-') : null;

        return [
            'cedula' => $doc('pn-tipo-doc', 'pn-nro-doc') ?? $doc('jp-tipo-doc', 'jp-nro-doc') ?? $a['ot-documento'] ?? '',
            'nombre' => $a['pn-nombres'] ?? $a['jp-nombres'] ?? $a['pj-razon'] ?? $a['oe-nombre'] ?? $a['ot-nombre'] ?? '',
            'comuna' => $a['cm-nombre'] ?? $a['cc-nombre'] ?? '',
            'situr' => $a['cm-situr'] ?? $a['cc-situr'] ?? '',
            'rif' => $a['pj-rif'] ?? $a['oe-rif'] ?? $a['cc-rif'] ?? '',
            'otro' => $a['ot-tipo'] ?? null,
        ];
    }
}
