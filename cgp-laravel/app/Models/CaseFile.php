<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CaseFile extends Model
{
    use HasFactory, SoftDeletes;

    // Código SITUR para validación de proyectos y organizaciones comunales.
    public const RE_SITUR = '/^(?:C-(?:MIX|RUR|URB)-(?:19|20)\d{2}-(?:0[1-9]|1[0-2])-\d{4}|CEC-[A-Z]{2,3}-\d{3,4}|(?:0[1-9]|1\d|2[0-5])-(?:0[1-9]|[1-9]\d)-\d{4})$/';

    // Único flujo permitido entre estatus. Lo que no está aquí se rechaza en el servidor.
    public const TRANSICIONES = [
        'RECEIVED'    => ['PROCESSING', 'INVALIDATED'],
        'PROCESSING'  => ['SUBSANATION', 'REFERRED', 'INVALIDATED', 'ARCHIVED'],
        'SUBSANATION' => ['PROCESSING', 'REFERRED', 'INVALIDATED', 'ARCHIVED'],
        'REFERRED'    => ['ARCHIVED'],
        'IN_REVIEW'   => ['PROCESSING', 'SUBSANATION', 'REFERRED', 'INVALIDATED', 'ARCHIVED'],
        'PROCESSED'   => ['PROCESSING', 'SUBSANATION', 'REFERRED', 'INVALIDATED', 'ARCHIVED'],
    ];

    // Texto del botón/opción para cada estatus destino.
    public const ACCIONES = [
        'PROCESSING'  => 'En tramitación / valoración',
        'SUBSANATION' => 'En subsanación',
        'REFERRED'    => 'Remitido / derivado',
        'INVALIDATED' => 'Improcedente / desestimado y archivado',
        'ARCHIVED'    => 'Cerrado / archivado',
    ];

    // Valores del formulario público → códigos de catálogo en la base de datos.
    public const TIPOS_TRAMITE = [
        'denuncia' => 'COMPLAINT',
        'queja' => 'GRIEVANCE',
        'reclamo' => 'CLAIM',
        'peticion' => 'PETITION',
        'sugerencia' => 'SUGGESTION',
    ];

    public const TIPOS_DOC = ['V' => 'V', 'E' => 'E', 'P' => 'PASSPORT'];

    public const TIPOS_SENALADO = [
        'persona_natural' => 'NATURAL_PERSON',
        'persona_juridica' => 'LEGAL_ENTITY',
        'organo_ente' => 'GOV_AGENCY',
        'comuna' => 'COMMUNE',
        'consejo_comunal' => 'COMMUNAL_COUNCIL',
        'juez_paz' => 'JUSTICE_OF_PEACE',
        'otro' => 'OTHER',
    ];

    public const EVIDENCIAS = [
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
    ];

    protected $casts = [
        'incident_date' => 'date',
        'other_instance' => 'boolean',
        'is_popular_consultation' => 'boolean',
        'sworn_declaration' => 'boolean',
        'declaration_date' => 'datetime',
        'protocolized_at' => 'datetime',
        'physical_docs_deadline' => 'date',
        'physical_docs_submitted' => 'boolean',
        'physical_docs_date' => 'date',
        'referred_at' => 'datetime',
        'deleted_at' => 'datetime',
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

    public static function estatusCatalogo(): Collection
    {
        return DB::table('case_status')->orderBy('sort_order')->get();
    }

    public static function tiposTramiteCatalogo(): Collection
    {
        return DB::table('claim_type')->orderBy('id')->get();
    }

    public static function catalogId(string $table, string $code): int
    {
        return DB::table($table)->where('code', $code)->value('id')
            ?? abort(500, "Falta el código {$code} en el catálogo {$table}");
    }

    /** KPIs del tablero inicial de OAC. */
    public static function kpiResumen(): array
    {
        $id = static::estatusCatalogo()->pluck('id', 'code');
        $recibidosId = $id['RECEIVED'] ?? 0;
        $revisionIds = array_values(array_filter([
            $id['PROCESSING'] ?? null,
            $id['SUBSANATION'] ?? null,
            $id['REFERRED'] ?? null,
            $id['IN_REVIEW'] ?? null,
            $id['PROCESSED'] ?? null,
        ]));
        $cerradosIds = array_values(array_filter([
            $id['ARCHIVED'] ?? null,
            $id['INVALIDATED'] ?? null,
        ]));

        return [
            'mes' => static::where('created_at', '>=', now()->startOfMonth())->count(),
            'recibidos' => static::where('status_id', $recibidosId)->count(),
            'revision' => static::whereIn('status_id', $revisionIds)->count(),
            'cerrados' => static::whereIn('status_id', $cerradosIds)->count(),
        ];
    }

    /** Últimos movimientos de estatus para el tablero inicial de OAC. */
    public static function movimientosRecientes(int $limit = 10): Collection
    {
        return DB::table('case_status_log as l')
            ->join('case_file as c', 'c.id', '=', 'l.case_file_id')
            ->join('case_status as s', 's.id', '=', 'l.new_status')
            ->leftJoin('staff_user as u', 'u.id', '=', 'l.changed_by')
            ->whereNull('c.deleted_at')
            ->orderByDesc('l.changed_at')->orderByDesc('l.id')
            ->limit($limit)
            ->get([
                'l.changed_at',
                'l.previous_status',
                's.name as estatus',
                'c.id',
                'c.case_number',
                DB::raw("COALESCE(u.first_name || ' ' || u.last_name, 'Portal público') as usuario"),
            ]);
    }

    /** Listado paginado con filtros para el panel OAC. */
    public static function buscarParaOac(array $filtros, bool $esPapelera)
    {
        $estatus = static::estatusCatalogo();
        $query = $esPapelera ? static::onlyTrashed() : static::query();

        return $query->with(['citizen', 'claimType'])
            ->when($filtros['estado'] ?? null, fn ($q, $e) => $q->where('status_id', $estatus->firstWhere('code', $e)->id))
            ->when($filtros['tipo'] ?? null, fn ($q, $t) => $q->whereHas('claimType', fn ($q) => $q->where('code', $t)))
            ->when($filtros['q'] ?? null, function ($q, $texto) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $texto).'%';
                $q->where(fn ($q) => $q->where('case_number', 'ilike', $like)
                    ->orWhereHas('citizen', fn ($q) => $q->where('id_doc_number', 'ilike', $like)
                        ->orWhereRaw("first_name || ' ' || last_name ilike ?", [$like])));
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();
    }

    public static function conteoPorEstatus(): Collection
    {
        return static::select('status_id', DB::raw('count(*) as n'))
            ->groupBy('status_id')
            ->pluck('n', 'status_id');
    }

    /** Datos completos del expediente para la vista de detalle en OAC. */
    public function datosDetalle(StaffUser $usuario): array
    {
        $this->load(['citizen', 'claimType', 'respondents.respondentType']);
        $estatus = static::estatusCatalogo()->keyBy('id');
        $actual = $estatus[$this->status_id];

        return [
            'e' => $this,
            'c' => $this->citizen,
            'actual' => $actual,
            'esEliminado' => $this->trashed(),
            'opciones' => collect(self::TRANSICIONES[$actual->code] ?? [])
                ->reject(fn ($code) => $code === 'REFERRED' && ! $usuario->puede('CLASSIFY', 'write'))
                ->mapWithKeys(fn ($code) => [$code => self::ACCIONES[$code]]),
            'puedeEscribir' => $usuario->puede('CASES', 'write'),
            'puedeClasificar' => $usuario->puede('CLASSIFY', 'write') && ! $actual->is_terminal && ! $this->trashed(),
            'irregularidades' => DB::table('irregularity_type')->where('active', true)->orderBy('name')->get(),
            'irregularidad' => DB::table('irregularity_type')->where('id', $this->irregularity_type_id)->value('name'),
            'unidades' => DB::table('referral_unit')->where('active', true)->orderBy('name')->get(),
            'unidad' => DB::table('referral_unit')->where('id', $this->referral_unit_id)->value('name'),
            'docTipo' => DB::table('id_document_type')->where('id', $this->citizen->id_doc_type_id)->value('code'),
            'consulta' => DB::table('popular_consultation')->where('case_file_id', $this->id)->first(),
            'archivos' => DB::table('evidence_file')->where('case_file_id', $this->id)->orderBy('created_at')->get(),
            'documentos' => DB::table('case_physical_doc as d')
                ->join('physical_doc_type as t', 't.id', '=', 'd.physical_doc_type_id')
                ->where('d.case_file_id', $this->id)->pluck('t.name'),
            'historial' => DB::table('case_action as a')
                ->join('staff_user as u', 'u.id', '=', 'a.user_id')
                ->where('a.case_file_id', $this->id)
                ->orderByDesc('a.performed_at')->orderByDesc('a.id')
                ->get(['a.action_type', 'a.payload', 'a.performed_at', DB::raw("u.first_name || ' ' || u.last_name as usuario")])
                ->map(fn ($a) => tap($a, fn ($a) => $a->payload = json_decode($a->payload, true))),
            'estatus' => $estatus,
        ];
    }

    /** Datos del expediente y catálogos para el formulario de edición en OAC. */
    public function datosEdicion(): array
    {
        $this->load(['citizen', 'claimType', 'respondents.respondentType']);
        $estatus = static::estatusCatalogo()->keyBy('id');

        return [
            'e' => $this,
            'c' => $this->citizen,
            'actual' => $estatus[$this->status_id],
            'consulta' => DB::table('popular_consultation')->where('case_file_id', $this->id)->first(),
            'tiposDoc' => DB::table('id_document_type')->orderBy('id')->get(),
            'tiposTramite' => static::tiposTramiteCatalogo(),
            'tiposSenalado' => DB::table('respondent_type')->where('active', true)->orderBy('name')->get(),
            'profesiones' => DB::table('profesiones')->where('activo', true)->orderBy('nombre')->get(),
            'parroquias' => DB::table('parroquias')->orderBy('nombre')->get(),
            'docTipo' => DB::table('id_document_type')->where('id', $this->citizen->id_doc_type_id)->value('code'),
        ];
    }

    public function archivoEvidencia(string $archivoId): ?object
    {
        return DB::table('evidence_file')
            ->where('case_file_id', $this->id)
            ->where('id', $archivoId)
            ->first();
    }

    /**
     * Registra una nueva denuncia/trámite desde el portal público dentro de una transacción.
     *
     * @param  array<string, mixed>  $d
     * @param  array<string, array>  $archivosEvidencia
     */
    public static function registrarDenunciaPublica(array $d, array $archivosEvidencia): self
    {
        $c = $d['ciudadano'];
        $esConsulta = $d['tipo_tramite'] === 'denuncia' && ($d['es_consulta'] ?? false);

        return DB::transaction(function () use ($d, $c, $esConsulta, $archivosEvidencia) {
            $docTypeId = static::catalogId('id_document_type', self::TIPOS_DOC[$c['tipo_doc']]);
            $claimTypeId = static::catalogId('claim_type', self::TIPOS_TRAMITE[$d['tipo_tramite']]);

            // Verificación de duplicado reciente (Anti-doble clic / Spam / Idempotencia)
            $existingCitizen = Citizen::where('id_doc_type_id', $docTypeId)
                ->where('id_doc_number', $c['nro_doc'])
                ->lockForUpdate()
                ->first();

            if ($existingCitizen) {
                $duplicado = static::where('citizen_id', $existingCitizen->id)
                    ->where('claim_type_id', $claimTypeId)
                    ->where('created_at', '>=', now()->subMinutes(5))
                    ->whereRaw('TRIM(narrative) = ?', [trim($d['narracion'])])
                    ->first();

                if ($duplicado) {
                    abort(response()->json([
                        'message' => 'Ya existe un trámite idéntico registrado recientemente con el expediente N° '.$duplicado->case_number.'. Si se trató de un error de envío involuntario, no se preocupe: su solicitud original ya fue recibida exitosamente.',
                    ], 422));
                }
            }

            // Si el ciudadano ya existe (misma cédula) se actualizan sus datos.
            $citizen = ($existingCitizen ?? new Citizen([
                'id_doc_type_id' => $docTypeId,
                'id_doc_number' => $c['nro_doc'],
            ]))->fill([
                'first_name' => trim($c['primer_nombre'].' '.($c['segundo_nombre'] ?? '')),
                'last_name' => trim($c['primer_apellido'].' '.($c['segundo_apellido'] ?? '')),
                'sex' => $c['sexo'],
                'birth_date' => $c['fecha_nac'] ?? null,
                'email' => $c['correo'],
                'mobile_phone' => ($c['telf_cel'] ?? null) ?: null,
                'address' => $c['direccion'],
                'parish' => $c['parroquia'] ?? null,
                'municipality' => ($c['municipio'] ?? null) ?: 'Páez',
                'city' => $c['ciudad'] ?? null,
                'contact_data' => array_filter([
                    'home_phone' => $c['telf_hab'] ?? null,
                    'work_phone' => $c['telf_trab'] ?? null,
                    'birth_place' => $c['lugar_nac'] ?? null,
                    'marital_status' => $c['estado_civil'] ?? null,
                    'education_level' => $c['nivel_educativo'] ?? null,
                    'profession' => $c['profesion'] ?? null,
                    'occupation' => $c['ocupacion'] ?? null,
                ]),
            ]);
            $citizen->id ??= (string) Str::uuid();
            $citizen->save();

            $otraInstVal = $d['otra_instancia'] ?? 'no';
            $isOtraInstanciaSi = ($otraInstVal === 'si' || $otraInstVal === true || $otraInstVal === 1 || $otraInstVal === '1');
            $isOtraInstanciaNoSe = ($otraInstVal === 'no_se');

            $case = static::create([
                'id' => (string) Str::uuid(),
                'claim_type_id' => $claimTypeId,
                'status_id' => static::catalogId('case_status', 'RECEIVED'),
                'citizen_id' => $citizen->id,
                'narrative' => $d['narracion'],
                'incident_location' => $d['ubicacion_senalado'] ?? null,
                'other_instance' => $isOtraInstanciaSi,
                'other_instance_name' => $isOtraInstanciaSi ? ($d['cual_instancia'] ?? null) : ($isOtraInstanciaNoSe ? 'No sé' : null),
                'is_popular_consultation' => $esConsulta,
                'sworn_declaration' => true,
                'declaration_date' => now(),
            ]);

            foreach ($d['senalados'] ?? [] as $s) {
                $case->respondents()->create([
                    'respondent_type_id' => static::catalogId('respondent_type', self::TIPOS_SENALADO[$s['tipo']]),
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

            foreach ($archivosEvidencia as $tipo => $archivos) {
                if (! isset(self::EVIDENCIAS[$tipo])) {
                    continue;
                }
                DB::table('case_physical_doc')->insert([
                    'case_file_id' => $case->id,
                    'physical_doc_type_id' => static::catalogId('physical_doc_type', self::EVIDENCIAS[$tipo]),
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

            return $case->refresh(); // trae case_number y tracking_code generados por la BD
        });
    }

    /** Consulta pública de estatus y observaciones por número de expediente o código de seguimiento. */
    public static function consultarEstadoPublico(string $codigo): ?array
    {
        $codigo = strtoupper(trim($codigo));

        $case = DB::table('case_file as c')
            ->join('claim_type as t', 't.id', '=', 'c.claim_type_id')
            ->join('case_status as s', 's.id', '=', 'c.status_id')
            ->where(fn ($q) => $q->where('c.case_number', $codigo)->orWhere('c.tracking_code', strtolower($codigo)))
            ->whereNull('c.deleted_at')
            ->first([
                'c.id',
                'c.case_number',
                't.name as tipo',
                't.code as tipo_codigo',
                'c.created_at',
                's.name as estatus',
                's.code as estatus_codigo',
                's.is_terminal',
                'c.analyst_notes',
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

        return [
            'case_number' => $case->case_number,
            'tipo' => $case->tipo,
            'tipo_codigo' => $case->tipo_codigo,
            'fecha' => date('d/m/Y', strtotime($case->created_at)),
            'estatus' => $case->estatus,
            'estatus_codigo' => $case->estatus_codigo,
            'cerrado' => (bool) $case->is_terminal,
            'observacion' => $observaciones[0]['texto'] ?? null,
            'observaciones' => $observaciones,
        ];
    }

    /** Prepara los datos para la planilla PDF a partir del código de seguimiento. */
    public static function datosPlanillaPorTracking(string $trackingCode): array
    {
        $case = static::with(['citizen', 'claimType', 'respondents.respondentType'])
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
            'senalados' => $case->respondents->map(fn ($r) => static::filaSenalado($r->attributes ?? []))->all(),
            'tiposSenalado' => $case->respondents->pluck('respondentType.code')->all(),
        ];
    }

    /** Reparte los campos libres del señalado en las columnas 23–27 de la planilla. */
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

    /**
     * Actualiza los datos del expediente (ciudadano, trámite, consulta y señalados) de forma transaccional.
     * NUNCA modifica case_number ni created_at.
     */
    public function actualizarExpediente(array $d, StaffUser $usuario): void
    {
        DB::beginTransaction();

        try {
            $e = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $c = $d['ciudadano'];
            $t = $d['tramite'];

            // 1. Manejo del ciudadano denunciante
            $citTipoDoc = $c['id_doc_type_id'];
            $citNroDoc = $c['id_doc_number'];

            $otroCiudadano = Citizen::where('id_doc_type_id', $citTipoDoc)
                ->where('id_doc_number', $citNroDoc)
                ->where('id', '!=', $e->citizen_id)
                ->first();

            $ciudadanoActual = $otroCiudadano ?: $e->citizen;

            $ciudadanoActual->update([
                'id_doc_type_id' => $citTipoDoc,
                'id_doc_number' => $citNroDoc,
                'first_name' => $c['first_name'],
                'last_name' => $c['last_name'],
                'sex' => $c['sex'],
                'birth_date' => $c['birth_date'] ?? null,
                'email' => $c['email'],
                'mobile_phone' => ($c['mobile_phone'] ?? null) ?: null,
                'address' => $c['address'],
                'parish' => $c['parish'] ?? null,
                'municipality' => ($c['municipality'] ?? null) ?: 'Páez',
                'city' => $c['city'] ?? null,
                'contact_data' => array_filter([
                    'home_phone' => $c['home_phone'] ?? null,
                    'work_phone' => $c['work_phone'] ?? null,
                    'birth_place' => $c['birth_place'] ?? null,
                    'marital_status' => $c['marital_status'] ?? null,
                    'education_level' => $c['education_level'] ?? null,
                    'profession' => $c['profession'] ?? null,
                    'occupation' => $c['occupation'] ?? null,
                ]),
            ]);

            if ($otroCiudadano && $e->citizen_id !== $otroCiudadano->id) {
                $e->citizen_id = $otroCiudadano->id;
            }

            // 2. Actualizar datos de la denuncia (case_file)
            $otraInstVal = $t['other_instance'];
            $isOtraInstanciaSi = ($otraInstVal === 'si');
            $isOtraInstanciaNoSe = ($otraInstVal === 'no_se');
            $esConsulta = ! empty($d['consulta']['es_consulta']);

            $e->update([
                'claim_type_id' => $t['claim_type_id'],
                'narrative' => $t['narrative'],
                'incident_location' => $t['incident_location'] ?? null,
                'other_instance' => $isOtraInstanciaSi,
                'other_instance_name' => $isOtraInstanciaSi ? ($t['other_instance_name'] ?? null) : ($isOtraInstanciaNoSe ? 'No sé' : null),
                'is_popular_consultation' => $esConsulta,
            ]);

            // 3. Proyecto Consulta Popular
            if ($esConsulta && ! empty($d['consulta']['project_name'])) {
                DB::table('popular_consultation')->updateOrInsert(
                    ['case_file_id' => $e->id],
                    [
                        'project_name' => $d['consulta']['project_name'],
                        'approval_date' => $d['consulta']['approval_date'],
                        'project_amount' => $d['consulta']['project_amount'],
                        'funding_entity' => $d['consulta']['funding_entity'],
                        'situr_code' => $d['consulta']['situr_code'] ?? null,
                    ]
                );
            } else {
                DB::table('popular_consultation')->where('case_file_id', $e->id)->delete();
            }

            // 4. Señalados
            $senaladosEnviados = $d['senalados'] ?? [];
            $idsConservados = [];
            foreach ($senaladosEnviados as $s) {
                $attrs = array_filter($s['attributes'] ?? [], fn ($v) => $v !== null && $v !== '');
                if (! empty($s['id'])) {
                    $respondent = $e->respondents()->find($s['id']);
                    if ($respondent) {
                        $respondent->update([
                            'respondent_type_id' => $s['respondent_type_id'],
                            'location' => $s['location'] ?? $t['incident_location'] ?? 'Municipio Páez',
                            'attributes' => $attrs,
                        ]);
                        $idsConservados[] = $respondent->id;
                        continue;
                    }
                }
                $nuevo = $e->respondents()->create([
                    'respondent_type_id' => $s['respondent_type_id'],
                    'location' => $s['location'] ?? $t['incident_location'] ?? 'Municipio Páez',
                    'attributes' => $attrs,
                ]);
                $idsConservados[] = $nuevo->id;
            }
            $e->respondents()->whereNotIn('id', $idsConservados)->delete();

            // 5. Registrar actuación en el historial
            $e->registrarAccion($usuario, 'NOTE', [
                'tipo_accion' => 'EDITION',
                'nota' => $d['nota_edicion'],
                'usuario' => $usuario->nombre,
                'fecha' => now()->toIso8601String(),
            ]);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    /** Realiza el eliminado lógico del expediente con registro en el historial. */
    public function eliminarConMotivo(StaffUser $usuario, string $motivo): void
    {
        DB::transaction(function () use ($usuario, $motivo) {
            $this->registrarAccion($usuario, 'NOTE', [
                'tipo_accion' => 'SOFT_DELETED',
                'motivo' => $motivo,
                'nota' => "Expediente eliminado lógicamente. Motivo: {$motivo}",
                'fecha' => now()->toIso8601String(),
            ]);
            $this->delete();
        });
    }

    /** Restaura un expediente previamente eliminado lógicamente y registra la acción. */
    public function restaurarConRegistro(StaffUser $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $this->restore();
            $this->registrarAccion($usuario, 'NOTE', [
                'tipo_accion' => 'RESTORED',
                'nota' => 'Expediente restaurado a las listas activas.',
                'fecha' => now()->toIso8601String(),
            ]);
        });
    }

    /**
     * Registra una actuación (nota sola o nota + cambio de estatus) con bloqueo pesimista.
     *
     * @return array{ok: bool, mensaje: string, conInput?: bool}
     */
    public function registrarActuacion(array $d, StaffUser $usuario): array
    {
        DB::beginTransaction();

        try {
            $e = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $estatus = static::estatusCatalogo();
            $actual = $estatus->firstWhere('id', $e->status_id);

            if ($actual->code !== $d['desde']) {
                DB::rollBack();

                return [
                    'ok' => false,
                    'mensaje' => "Otro usuario actualizó este expediente mientras usted lo revisaba (ahora está «{$actual->name}»). Revise los cambios e intente de nuevo.",
                ];
            }

            $destino = $d['estatus'] ?? null;
            if (! $destino) {
                $e->registrarAccion($usuario, 'NOTE', ['nota' => $d['nota']]);
                DB::commit();

                return ['ok' => true, 'mensaje' => 'Observación registrada.'];
            }

            if (! in_array($destino, self::TRANSICIONES[$actual->code] ?? [], true)) {
                DB::rollBack();

                return [
                    'ok' => false,
                    'mensaje' => "Un expediente «{$actual->name}» no puede pasar a ese estatus.",
                ];
            }

            $nuevo = $estatus->firstWhere('code', $destino);
            if (! $nuevo) {
                DB::rollBack();

                return [
                    'ok' => false,
                    'mensaje' => "El estatus destino «{$destino}» no se encuentra disponible en el catálogo del sistema.",
                ];
            }

            $cambios = ['status_id' => $nuevo->id];
            if (in_array($destino, ['PROCESSING', 'IN_REVIEW'], true) && ! $e->protocolized_at) {
                $cambios += ['protocolized_at' => now(), 'received_by' => $usuario->id];
            }
            if ($destino === 'REFERRED') {
                $cambios += [
                    'referral_unit_id' => $d['referral_unit_id'],
                    'referred_at' => now(),
                    'referred_by' => $usuario->id,
                    'referral_letter_url' => $d['referral_letter_url'] ?? null,
                ];
            }
            $e->update($cambios);

            // El trigger escribe el historial; aquí se completa quién hizo el cambio.
            $logId = DB::table('case_status_log')->where('case_file_id', $e->id)->where('new_status', $nuevo->id)->max('id');
            DB::table('case_status_log')->where('id', $logId)->update(['changed_by' => $usuario->id]);

            $e->registrarAccion($usuario, 'STATUS_CHANGE', [
                'de' => $actual->code,
                'a' => $destino,
                'nota' => $d['nota'],
                'unidad' => $destino === 'REFERRED' ? DB::table('referral_unit')->where('id', $d['referral_unit_id'])->value('name') : null,
                'oficio' => $destino === 'REFERRED' ? ($d['referral_letter_url'] ?? null) : null,
            ]);

            DB::commit();

            return ['ok' => true, 'mensaje' => "Expediente actualizado a «{$nuevo->name}»."];
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return [
                'ok' => false,
                'conInput' => true,
                'mensaje' => 'Ocurrió un error al procesar la actuación del expediente. Intente nuevamente.',
            ];
        }
    }

    /** Tipifica la irregularidad y guarda las notas del analista dentro de una transacción. */
    public function clasificar(array $d, StaffUser $usuario): void
    {
        DB::transaction(function () use ($d, $usuario) {
            $e = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $cerrado = DB::table('case_status')->where('id', $e->status_id)->value('is_terminal');
            abort_if($cerrado, 422, 'El expediente está cerrado y no se puede clasificar.');

            $e->update([
                'irregularity_type_id' => $d['irregularity_type_id'] ?? null,
                'analyst_notes' => $d['analyst_notes'] ?? null,
            ]);
            $e->registrarAccion($usuario, 'CLASSIFICATION', [
                'irregularidad' => DB::table('irregularity_type')->where('id', $d['irregularity_type_id'] ?? null)->value('name'),
                'nota' => $d['analyst_notes'] ?? null,
            ]);
        });
    }

    public function registrarAccion(StaffUser $usuario, string $tipo, array $payload): void
    {
        DB::table('case_action')->insert([
            'case_file_id' => $this->id,
            'user_id' => $usuario->id,
            'action_type' => $tipo,
            'payload' => json_encode(array_filter($payload, fn ($v) => $v !== null)),
        ]);
    }
}
