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
        'testimonio_escrito' => 'WRITTEN_TESTIMONY',
        'otros_docs' => 'OTHER',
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
        'data_confirmed_at',
        'subsanation_started_at',
        'subsanation_deadline',
        'subsanation_completed_at',
        'subsanation_missing_docs',
        'closure_auto_number',
        'closure_auto_date',
        'closure_auto_url',
        'closure_reason',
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
        'data_confirmed_at' => 'datetime',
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

            $otraInstVal = $d['otra_instancia'] ?? 'no';
            $isOtraInstanciaSi = ($otraInstVal === 'si' || $otraInstVal === true || $otraInstVal === 1 || $otraInstVal === '1');
            $isOtraInstanciaNoSe = ($otraInstVal === 'no_se');

            $diasConfirmacion = 5;
            $fechaLimiteConfirmacion = now()->addDays($diasConfirmacion)->toDateString();

            $lat = isset($d['ubicacion_lat']) && is_numeric($d['ubicacion_lat'])
                ? (float) $d['ubicacion_lat']
                : (isset($d['sen_lat']) && is_numeric($d['sen_lat']) ? (float) $d['sen_lat'] : null);
            $lng = isset($d['ubicacion_lng']) && is_numeric($d['ubicacion_lng'])
                ? (float) $d['ubicacion_lng']
                : (isset($d['sen_lng']) && is_numeric($d['sen_lng']) ? (float) $d['sen_lng'] : null);

            $case = self::create([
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
                'other_instance_name' => $isOtraInstanciaSi ? ($d['cual_instancia'] ?? null) : ($isOtraInstanciaNoSe ? 'No sé' : null),
                'is_popular_consultation' => $esConsulta,
                'sworn_declaration' => true,
                'declaration_date' => now(),
            ]);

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

    /** Confirma la conformidad de los datos del denunciante durante el lapso de anticipación. */
    public function confirmarDatosPublico(string $rectificacion = ''): array
    {
        $status = DB::table('case_status')->where('id', $this->status_id)->first();
        if ($status && $status->code !== 'RECEIVED') {
            return [
                'http' => 422,
                'body' => [
                    'ok' => false,
                    'mensaje' => 'El expediente ya se encuentra en fase de '.$status->name.', por lo que el lapso inicial de confirmación ha concluido.',
                ],
            ];
        }

        if ($this->data_confirmed_at) {
            return [
                'http' => 200,
                'body' => [
                    'ok' => true,
                    'mensaje' => 'Sus datos ya fueron validados anteriormente el '.date('d/m/Y h:i a', strtotime($this->data_confirmed_at)).'.',
                    'ya_confirmado' => true,
                ],
            ];
        }

        DB::transaction(function () use ($rectificacion) {
            $this->update(['data_confirmed_at' => now()]);

            $notaHistorial = 'El denunciante revisó y confirmó la conformidad de sus datos registrados.';
            if ($rectificacion !== '') {
                $notaHistorial .= ' Detalle de rectificación indicado por el ciudadano: '.$rectificacion;
            }

            try {
                $userId = DB::table('staff_user')->where('email', 'admin@cgp.gob.ve')->value('id')
                    ?? DB::table('staff_user')->value('id');
                if ($userId) {
                    $this->registrarAccion($userId, 'NOTE', [
                        'accion' => 'DATA_CONFIRMATION',
                        'nota' => $notaHistorial,
                        'fecha_confirmacion' => now()->toIso8601String(),
                    ]);
                }
            } catch (\Throwable $th) {
                // Ignorar si falla el insert opcional de auditoría
            }
        });

        return [
            'http' => 200,
            'body' => [
                'ok' => true,
                'mensaje' => '¡Conformidad de datos registrada con éxito! El expediente continuará con su curso administrativo.',
                'data_confirmed_at' => now()->format('d/m/Y h:i a'),
            ],
        ];
    }

    /** Consulta pública del estatus y observaciones del trámite por número de expediente o tracking code. */
    public static function consultarEstadoPublico(string $codigo): ?array
    {
        $case = DB::table('case_file as c')
            ->join('claim_type as t', 't.id', '=', 'c.claim_type_id')
            ->join('case_status as s', 's.id', '=', 'c.status_id')
            ->where(fn ($q) => $q->where('c.case_number', $codigo)->orWhere('c.tracking_code', strtolower($codigo)))
            ->first([
                'c.id', 'c.case_number', 'c.tracking_code', 't.name as tipo', 't.code as tipo_codigo',
                'c.created_at', 's.name as estatus', 's.code as estatus_codigo', 's.is_terminal',
                'c.analyst_notes', 'c.incident_location', 'c.incident_lat', 'c.incident_lng',
                'c.data_confirmation_days', 'c.data_confirmation_deadline', 'c.data_confirmed_at',
                'c.subsanation_deadline', 'c.subsanation_completed_at', 'c.subsanation_missing_docs',
                'c.closure_auto_number', 'c.closure_auto_date', 'c.closure_reason',
            ]);

        if (! $case) {
            return null;
        }

        $acciones = DB::table('case_action')
            ->where('case_file_id', $case->id)
            ->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->get(['action_type', 'payload', 'performed_at']);

        $observaciones = [];
        foreach ($acciones as $a) {
            $payload = is_array($a->payload) ? $a->payload : json_decode((string) $a->payload, true);
            $texto = trim((string) ($payload['nota'] ?? ''));
            if ($texto !== '') {
                $observaciones[] = [
                    'fecha' => date('d/m/Y', strtotime($a->performed_at)),
                    'texto' => $texto,
                ];
            }
        }

        if (empty($observaciones) && ! empty($case->analyst_notes)) {
            $observaciones[] = [
                'fecha' => date('d/m/Y', strtotime($case->created_at)),
                'texto' => trim($case->analyst_notes),
            ];
        }

        $ultimaObservacion = $observaciones[0]['texto'] ?? null;

        $deadline = $case->data_confirmation_deadline ? Carbon::parse($case->data_confirmation_deadline)->endOfDay() : null;
        $diasRestantes = $deadline ? (int) ceil(now()->diffInDays($deadline, false)) : 0;
        $confirmacionVigente = ($deadline && now()->lte($deadline) && empty($case->data_confirmed_at) && $case->estatus_codigo === 'RECEIVED');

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
            'confirmacion_completada' => ! empty($case->data_confirmed_at),
            'subsanation_deadline' => $case->subsanation_deadline ? date('d/m/Y', strtotime($case->subsanation_deadline)) : null,
            'subsanation_missing_docs' => $case->subsanation_missing_docs,
            'dias_restantes_subsanacion' => $diasSubsanacion,
            'subsanacion_vigente' => $subsanacionVigente,
            'subsanacion_vencida' => $subsanacionVencida,
            'closure_auto_number' => $case->closure_auto_number,
            'closure_auto_date' => $case->closure_auto_date ? date('d/m/Y', strtotime($case->closure_auto_date)) : null,
            'closure_reason' => $case->closure_reason,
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
            ->where('tracking_code', $trackingCode)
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

            $destino = $d['estatus'] ?? null;
            if (! $destino) {
                $e->registrarAccion($user->id, 'NOTE', ['nota' => $d['nota']]);

                return ['ok' => 'Observación registrada.'];
            }

            if (! in_array($destino, DacEstados::TRANSICIONES[$actual->code] ?? [], true)) {
                return ['error' => "Un expediente en {$actual->name} no puede pasar a ese estatus."];
            }

            $deadline = $e->data_confirmation_deadline ? Carbon::parse($e->data_confirmation_deadline)->endOfDay() : null;
            if ($actual->code === 'RECEIVED' && in_array($destino, ['PROCESSING', 'IN_REVIEW'], true) && $deadline && now()->lte($deadline) && empty($e->data_confirmed_at) && ! $ignorarLapsoConfirmacion) {
                return ['error' => 'El denunciante tiene un lapso activo de anticipación para confirmar o rectificar sus datos que vence el '.$deadline->format('d/m/Y').'. Para formalizar excepcionalmente antes de dicho vencimiento, marque la confirmación correspondiente en el formulario.'];
            }

            $nuevo = $estatus->firstWhere('code', $destino);
            if (! $nuevo) {
                return ['error' => "El estatus destino {$destino} no se encuentra disponible en el catálogo del sistema."];
            }

            $cambios = ['status_id' => $nuevo->id];
            if (in_array($destino, ['PROCESSING', 'IN_REVIEW'], true) && ! $e->protocolized_at) {
                $cambios += ['protocolized_at' => now(), 'received_by' => $user->id];
            }
            if ($actual->code === 'SUBSANATION' && $destino === 'PROCESSING') {
                $cambios['subsanation_completed_at'] = now();
            }
            if ($destino === 'SUBSANATION') {
                $diasHabiles = (int) ($d['subsanation_days'] ?? 5);
                $cambios += [
                    'subsanation_started_at' => now(),
                    'subsanation_deadline' => DacEstados::sumarDiasHabiles(now(), $diasHabiles)->toDateString(),
                    'subsanation_completed_at' => null,
                    'subsanation_missing_docs' => $d['subsanation_missing_docs'] ?? $e->subsanation_missing_docs,
                ];
            }

            $unidadNombre = null;
            if ($destino === 'REFERRED') {
                $unidadNombre = DB::table('referral_unit')->where('id', $d['referral_unit_id'])->value('name');
                $cambios += [
                    'referral_unit_id' => $d['referral_unit_id'],
                    'assigned_unit_id' => $d['referral_unit_id'],
                    'referred_at' => now(),
                    'referred_by' => $user->id,
                    'referral_letter_url' => $d['referral_letter_url'] ?? null,
                    'deriv_scope' => 'Competencia de la Contraloría del Municipio Páez',
                    'deriv_dest_type' => $unidadNombre === 'Unidad de Auditoría Interna (UAI)' ? 'Unidad de Auditoría Interna' : 'Contraloría del Municipio Páez',
                    'deriv_unit' => $unidadNombre,
                    'deriv_office_date' => now()->toDateString(),
                    'deriv_letter_url' => $d['referral_letter_url'] ?? null,
                ];
            }

            if (in_array($destino, ['ARCHIVED', 'INVALIDATED'], true)) {
                $cambios += [
                    'closure_auto_number' => $d['closure_auto_number'] ?? $e->closure_auto_number,
                    'closure_auto_date' => $d['closure_auto_date'] ?? now()->toDateString(),
                    'closure_auto_url' => $d['closure_auto_url'] ?? $e->closure_auto_url,
                    'closure_reason' => $d['closure_reason'] ?? $e->closure_reason,
                    'dac_approved' => $dacOk,
                    'dac_approved_by' => $dacOk ? ($d['dac_approved_by'] ?? $user->nombre) : null,
                    'dac_approved_at' => $dacOk ? now() : null,
                    'comptroller_approved' => $contralorOk,
                    'comptroller_approved_by' => $contralorOk ? ($d['comptroller_approved_by'] ?? 'Contralor(a) Municipal') : null,
                    'comptroller_approved_at' => $contralorOk ? now() : null,
                ];
            }

            $e->update($cambios);

            if ($destino === 'REFERRED') {
                CaseRemision::create([
                    'case_file_id' => $e->id,
                    'user_id' => $user->id,
                    'ambito_competencia' => 'Competencia de la Contraloría del Municipio Páez',
                    'ente_destino' => $unidadNombre === 'Unidad de Auditoría Interna (UAI)' ? 'Unidad de Auditoría Interna' : 'Contraloría del Municipio Páez',
                    'unidad_interna' => $unidadNombre,
                    'referral_unit_id' => $d['referral_unit_id'],
                    'fecha_remision' => now()->toDateString(),
                    'oficio_url' => $d['referral_letter_url'] ?? null,
                    'observacion' => $d['nota'],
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
                'unidad' => $destino === 'REFERRED' ? $unidadNombre : null,
                'oficio' => $destino === 'REFERRED' ? ($d['referral_letter_url'] ?? null) : null,
                'subsanacion_limite' => $destino === 'SUBSANATION' ? ($cambios['subsanation_deadline'] ?? null) : null,
                'auto_numero' => in_array($destino, ['ARCHIVED', 'INVALIDATED'], true) ? ($d['closure_auto_number'] ?? null) : null,
                'causal' => $destino === 'INVALIDATED' ? ($d['closure_reason'] ?? null) : null,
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
