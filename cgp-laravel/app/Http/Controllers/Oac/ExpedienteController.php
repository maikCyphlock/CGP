<?php

namespace App\Http\Controllers\Oac;

use App\Http\Controllers\Controller;
use App\Models\CaseFile;
use App\Models\CasePlanillaVersion;
use App\Models\Funcionario;
use App\Support\DacEstados;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExpedienteController extends Controller
{
    // Único flujo permitido entre estatus. Lo que no está aquí se rechaza en el servidor.
    const TRANSICIONES = DacEstados::TRANSICIONES;

    // Texto del botón/opción para cada estatus destino.
    const ACCIONES = DacEstados::ACCIONES;

    public function inicio(Request $request)
    {
        if (! $request->user()->puede('CASES')) {
            return view('oac.inicio', ['kpi' => null, 'movimientos' => collect()]);
        }

        $id = $this->estatus()->pluck('id', 'code');
        $recibidosId = $id['RECEIVED'] ?? 0;
        $revisionIds = array_values(array_filter([
            $id['PROCESSING'] ?? null,
            $id['VALUATION'] ?? null,
            $id['REMITTED'] ?? null,
            $id['DERIVED'] ?? null,
            $id['SUBSANATION'] ?? null,
            $id['REFERRED'] ?? null,
            $id['IN_REVIEW'] ?? null,
            $id['PROCESSED'] ?? null,
        ]));
        $cerradosIds = array_values(array_filter([
            $id['INVALIDATED'] ?? null,
            $id['ARCHIVED'] ?? null,
        ]));

        return view('oac.inicio', [
            'kpi' => [
                'mes' => CaseFile::where('created_at', '>=', now()->startOfMonth())->count(),
                'recibidos' => CaseFile::where('status_id', $recibidosId)->count(),
                'revision' => CaseFile::whereIn('status_id', $revisionIds)->count(),
                'cerrados' => CaseFile::whereIn('status_id', $cerradosIds)->count(),
            ],
            'movimientos' => DB::table('case_status_log as l')
                ->join('case_file as c', 'c.id', '=', 'l.case_file_id')
                ->join('case_status as s', 's.id', '=', 'l.new_status')
                ->leftJoin('staff_user as u', 'u.id', '=', 'l.changed_by')
                ->orderByDesc('l.changed_at')->orderByDesc('l.id')
                ->limit(10)
                ->get(['l.changed_at', 'l.previous_status', 's.name as estatus', 'c.id', 'c.case_number',
                    DB::raw("COALESCE(u.first_name || ' ' || u.last_name, 'Portal público') as usuario")]),
        ]);
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::in($this->estatus()->pluck('code'))],
            'tipo' => ['nullable', Rule::in(DB::table('claim_type')->pluck('code'))],
            'q' => 'nullable|string|max:80',
        ]);
        $estatus = $this->estatus();

        $expedientes = CaseFile::with(['citizen', 'claimType'])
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

        return view('oac.expedientes', [
            'expedientes' => $expedientes,
            'estatus' => $estatus->keyBy('id'),
            'tipos' => DB::table('claim_type')->orderBy('id')->get(),
            'conteo' => CaseFile::select('status_id', DB::raw('count(*) as n'))->groupBy('status_id')->pluck('n', 'status_id'),
            'filtros' => $filtros,
        ]);
    }

    public function show(Request $request, CaseFile $expediente)
    {
        $expediente->load([
            'citizen',
            'claimType',
            'respondents.respondentType',
            'assignedFuncionario',
            'remisiones.usuario',
            'notificacionesCiudadanas.remision',
        ]);
        $estatus = $this->estatus()->keyBy('id');
        $actual = $estatus[$expediente->status_id];

        // Asegurar que OAC exista en las unidades/oficinas disponibles
        try {
            if (! DB::table('referral_unit')->where('code', 'OAC')->exists()) {
                DB::table('referral_unit')->insert(['code' => 'OAC', 'name' => 'Oficina de Atención al Ciudadano', 'active' => true]);
            }
        } catch (\Throwable $th) {
            // No crítico si ya existe o falla por permisos
        }

        // Asegurar que el personal competente del organigrama esté registrado y limpiar duplicados/redundancias
        try {
            // Desactivar registros obsoletos o redundantes de migraciones anteriores
            Funcionario::where('nombre_completo', 'ilike', '%por designar%')
                ->orWhere('nombre_completo', 'ilike', '%responsable de%')
                ->orWhere('nombre_completo', 'Contralor(a) Municipal del Municipio Páez')
                ->orWhere('area_direccion', 'ilike', '%AAD%')
                ->orWhere('area_direccion', 'ilike', '%AIP%')
                ->orWhere('area_direccion', 'ilike', '%/ Potestad%')
                ->orWhere('cargo', 'ilike', '%/ Auditor%')
                ->orWhere('cargo', 'ilike', '%/ Abogado%')
                ->orWhere('cargo', 'Contralor(a) Municipal')
                ->orWhere('cargo', 'Director analista')
                ->orWhere('cargo', 'Promotor(a) de Participación Ciudadana')
                ->orWhere('cargo', 'Analista de Atención al Ciudadano')
                ->update(['activo' => false]);

            $organigramaInicial = [
                ['area_direccion' => 'Despacho del Contralor(a) Municipal', 'cargo' => 'Contralor del Municipio Páez', 'figura' => 'Contralor(a) Municipal', 'nombre_completo' => 'Leonel Lucena'],
                ['area_direccion' => 'Unidad de Auditoría Interna (UAI)', 'cargo' => 'Director(a) de Auditoría Interna', 'figura' => 'Director(a) de Auditoría Interna', 'nombre_completo' => 'Merys Tovar'],
                ['area_direccion' => 'Dirección de Servicios Jurídicos', 'cargo' => 'Director(a) de Servicios Jurídicos', 'figura' => 'Director(a) de Servicios Jurídicos', 'nombre_completo' => 'Esther Jiménez'],
                ['area_direccion' => 'Dirección de Atención al Ciudadano (DAC)', 'cargo' => 'Director(a) de Atención al Ciudadano', 'figura' => 'Director(a) de la Dirección de Atención al Ciudadano (DAC)', 'nombre_completo' => 'Juan Romero'],
                ['area_direccion' => 'Dirección de Atención al Ciudadano (DAC)', 'cargo' => 'Promotor(a) de Atención al Ciudadano', 'figura' => 'Promotor(a) de Atención al Ciudadano', 'nombre_completo' => 'Maribel Chirinos'],
                ['area_direccion' => 'Dirección de Atención al Ciudadano (DAC)', 'cargo' => 'Promotor(a) de Atención al Ciudadano', 'figura' => 'Promotor(a) de Atención al Ciudadano', 'nombre_completo' => 'Juan Aranguren'],
                ['area_direccion' => 'Dirección de Control Posterior', 'cargo' => 'Director(a) de Control Posterior', 'figura' => 'Director(a) de Control Posterior', 'nombre_completo' => 'Yanni Leal'],
                ['area_direccion' => 'Dirección de Control Posterior', 'cargo' => 'Jefe de Actuaciones', 'figura' => 'Jefe de Actuaciones', 'nombre_completo' => 'Lusbely Verde'],
                ['area_direccion' => 'Dirección de Control Posterior', 'cargo' => 'Auditor(a) de Control Posterior', 'figura' => 'Auditor(a) de Control Posterior', 'nombre_completo' => 'Diana Gutiérrez'],
                ['area_direccion' => 'Dirección de Control Posterior', 'cargo' => 'Auditor(a) de Control Posterior', 'figura' => 'Auditor(a) de Control Posterior', 'nombre_completo' => 'Dierésis Aldana'],
                ['area_direccion' => 'Dirección de Control Posterior', 'cargo' => 'Auditor(a) de Control Posterior', 'figura' => 'Auditor(a) de Control Posterior', 'nombre_completo' => 'José Ramirez'],
                ['area_direccion' => 'Dirección de Control Posterior', 'cargo' => 'Auditor(a) de Control Posterior', 'figura' => 'Auditor(a) de Control Posterior', 'nombre_completo' => 'Darlin Alvarado'],
                ['area_direccion' => 'Dirección de Potestad Investigativa', 'cargo' => 'Director(a) de Potestad Investigativa', 'figura' => 'Director(a) de Potestad Investigativa', 'nombre_completo' => 'Juan Tejea'],
                ['area_direccion' => 'Dirección de Determinación de Responsabilidades', 'cargo' => 'Director(a) de Determinación de Responsabilidades', 'figura' => 'Director(a) de Determinación de Responsabilidades', 'nombre_completo' => 'Gustavo Montes'],
            ];
            foreach ($organigramaInicial as $funcData) {
                Funcionario::updateOrCreate(
                    ['nombre_completo' => $funcData['nombre_completo']],
                    $funcData + ['activo' => true]
                );
            }
        } catch (\Throwable $th) {
            // No crítico si la tabla no existe o error temporal
        }

        // Catálogos y directorio de funcionarios para Valoración y Asignación
        $oficinas = DB::table('referral_unit')->where('active', true)->orderBy('name')->get();
        $cargos = DB::table('job_position')->where('active', true)->orderBy('title')->get();
        $funcionarios = Funcionario::activos()
            ->orderBy('area_direccion')
            ->orderBy('cargo')
            ->orderBy('figura')
            ->orderBy('nombre_completo')
            ->get();

        // Valores resueltos de la asignación actual (prioriza la tabla de funcionarios)
        $funcActual = $expediente->assignedFuncionario;
        $asignacionOficina = $expediente->assigned_area ?: $funcActual?->area_direccion;
        if (! $asignacionOficina && ! empty($expediente->assigned_unit_id)) {
            $asignacionOficina = DB::table('referral_unit')->where('id', $expediente->assigned_unit_id)->value('name');
        }
        if (! $asignacionOficina && ! empty($expediente->referral_unit_id)) {
            $asignacionOficina = DB::table('referral_unit')->where('id', $expediente->referral_unit_id)->value('name');
        }
        $asignacionOficina = $asignacionOficina ?: 'Oficina de Atención al Ciudadano (OAC)';

        $asignacionCargo = $expediente->assigned_cargo ?: $funcActual?->cargo;
        if (! $asignacionCargo && ! empty($expediente->assigned_position_id)) {
            $asignacionCargo = DB::table('job_position')->where('id', $expediente->assigned_position_id)->value('title');
        }
        $asignacionCargo = $asignacionCargo ?: 'Analista de OAC';

        $asignacionFigura = $expediente->assigned_figura ?: $funcActual?->figura ?: 'Sin figura asignada';

        $asignacionUsuario = $expediente->assigned_funcionario_nombre ?: $funcActual?->nombre_completo;
        if (! $asignacionUsuario && ! empty($expediente->assigned_user_id)) {
            $asignacionUsuario = DB::table('staff_user')->where('id', $expediente->assigned_user_id)
                ->selectRaw("first_name || ' ' || last_name as nombre")->value('nombre');
        }
        $asignacionUsuario = $asignacionUsuario ?: 'Sin funcionario asignado';

        $asignacionFecha = $expediente->assigned_at ?? $expediente->protocolized_at ?? $expediente->created_at;

        $remisiones = $expediente->remisiones;
        $respuestasCiudadano = $expediente->notificacionesCiudadanas;

        $esEnTramitacion = ($actual->code === 'PROCESSING');
        $deadlineConfirmacion = $expediente->data_confirmation_deadline
            ? \Illuminate\Support\Carbon::parse($expediente->data_confirmation_deadline)->endOfDay()
            : null;
        $diasRestantesConfirmacion = $deadlineConfirmacion ? DacEstados::diasHabilesRestantes($deadlineConfirmacion) : 0;
        $confirmacionVigente = ($esEnTramitacion && $deadlineConfirmacion && now()->lte($deadlineConfirmacion) && empty($expediente->data_confirmed_at));
        $confirmacionVencida = ($esEnTramitacion && $deadlineConfirmacion && now()->gt($deadlineConfirmacion) && empty($expediente->data_confirmed_at));
        $bloqueadoPorLapso = $confirmacionVigente;

        // Si el lapso de 5 días hábiles improrrogables venció en "En tramitación" sin confirmación, marcar "Lapso vencido" y avisar al funcionario
        if ($confirmacionVencida && empty($expediente->expired_notified_at) && $actual->code === 'PROCESSING') {
            $expediente->update(['expired_notified_at' => now()]);
            $expediente->registrarAccion($request->user()->id, 'NOTE', [
                'accion' => 'LAPSO_VENCIDO',
                'nota' => 'Lapso vencido: transcurrieron los 5 días hábiles improrrogables desde que el trámite pasó a "En tramitación" sin que el ciudadano confirmara sus datos ni consignara recaudos en sede. Puede declarar la improcedencia desde Actuaciones.',
            ]);
        }

        // Estructura de campos vacíos editables de la planilla y bitácora de versiones
        $estructuraPlanilla = $expediente->estructuraCamposPlanilla();
        $planillaVersiones = collect();
        try {
            $planillaVersiones = CasePlanillaVersion::with('creador')
                ->where('case_file_id', $expediente->id)
                ->orderByDesc('version_number')
                ->get();
        } catch (\Throwable $th) {
            $planillaVersiones = collect();
        }

        $deadlineSubsanacion = $expediente->subsanation_deadline ? \Illuminate\Support\Carbon::parse($expediente->subsanation_deadline)->endOfDay() : null;
        $diasHabilesSubsanacion = $deadlineSubsanacion ? DacEstados::diasHabilesRestantes($deadlineSubsanacion) : 0;
        $subsanacionVigente = ($actual->code === 'SUBSANATION' && $deadlineSubsanacion && now()->lte($deadlineSubsanacion));
        $subsanacionVencida = ($actual->code === 'SUBSANATION' && $deadlineSubsanacion && now()->gt($deadlineSubsanacion));

        // Códigos institucionales correlativos automáticos para documentos y oficios DAC
        $anioActual = now()->year;
        $totalRemisiones = DB::table('case_remisiones')->count();
        $numRemisionAuto = str_pad($totalRemisiones + 1, 3, '0', STR_PAD_LEFT);
        $codigoOficioRemision = "CMP-DAC-OF-{$numRemisionAuto}-{$anioActual}";

        $totalCierres = DB::table('case_file')->whereNotNull('closure_auto_number')->count();
        $numCierreAuto = str_pad($totalCierres + 1, 3, '0', STR_PAD_LEFT);
        $codigoAutoCierre = "CMP-DAC-AC-{$numCierreAuto}-{$anioActual}";

        $totalNotif = DB::table('case_citizen_response')->count();
        $numNotifAuto = str_pad($totalNotif + 1, 3, '0', STR_PAD_LEFT);
        $codigoNotificacion = "CMP-DAC-NOT-{$numNotifAuto}-{$anioActual}";

        $codigoExpedienteFisico = $expediente->case_number;

        $geoRuta = resource_path('data/venezuela_geo.json');
        $venezuelaGeo = file_exists($geoRuta) ? (json_decode(file_get_contents($geoRuta), true) ?: []) : [];

        return view('oac.expediente', [
            'venezuelaGeo' => $venezuelaGeo,
            'e' => $expediente,
            'c' => $expediente->citizen,
            'actual' => $actual,
            'opciones' => collect(self::TRANSICIONES[$actual->code] ?? [])
                ->reject(fn ($code) => in_array($code, ['REMITTED', 'DERIVED', 'REFERRED'], true) && ! $request->user()->puede('CLASSIFY', 'write'))
                ->mapWithKeys(fn ($code) => [$code => self::ACCIONES[$code]]),
            'puedeEscribir' => $request->user()->puede('CASES', 'write'),
            'puedeClasificar' => $request->user()->puede('CLASSIFY', 'write') && ! $actual->is_terminal,
            'puedeDerivar' => $request->user()->puede('CLASSIFY', 'write'),
            'puedeCatalogos' => $request->user()->puede('CATALOGS'),
            'causalesImprocedencia' => DacEstados::CAUSALES_IMPROCEDENCIA,
            'entesRemision' => DacEstados::ENTES_REMISION,
            'evidenciasLabels' => CaseFile::EVIDENCIAS_LABELS,
            'irregularidades' => DB::table('irregularity_type')->where('active', true)->orderBy('name')->get(),
            'irregularidad' => DB::table('irregularity_type')->where('id', $expediente->irregularity_type_id)->value('name'),
            'unidades' => $oficinas,
            'unidad' => DB::table('referral_unit')->where('id', $expediente->referral_unit_id)->value('name'),
            'docTipo' => DB::table('id_document_type')->where('id', $expediente->citizen->id_doc_type_id)->value('code'),
            'consulta' => DB::table('popular_consultation')->where('case_file_id', $expediente->id)->first(),
            'archivos' => DB::table('evidence_file')->where('case_file_id', $expediente->id)->orderBy('created_at')->get(),
            'documentos' => DB::table('case_physical_doc as d')
                ->join('physical_doc_type as t', 't.id', '=', 'd.physical_doc_type_id')
                ->where('d.case_file_id', $expediente->id)->pluck('t.name'),
            'historial' => DB::table('case_action as a')
                ->join('staff_user as u', 'u.id', '=', 'a.user_id')
                ->where('a.case_file_id', $expediente->id)
                ->orderByDesc('a.performed_at')->orderByDesc('a.id')
                ->get(['a.action_type', 'a.payload', 'a.performed_at', DB::raw("u.first_name || ' ' || u.last_name as usuario")])
                ->map(fn ($a) => tap($a, fn ($a) => $a->payload = json_decode($a->payload, true))),
            'estatus' => $estatus,
            'oficinas' => $oficinas,
            'cargos' => $cargos,
            'funcionarios' => $funcionarios,
            'areasFuncionarios' => $funcionarios->pluck('area_direccion')->unique()->values(),
            'cargosFuncionarios' => $funcionarios->pluck('cargo')->unique()->values(),
            'figurasFuncionarios' => $funcionarios->pluck('figura')->unique()->values(),
            'directorioFuncionariosJson' => $funcionarios->map(fn ($f) => [
                'id' => (string) $f->id,
                'nombre' => $f->nombre_completo,
                'area' => $f->area_direccion,
                'cargo' => $f->cargo,
                'figura' => $f->figura,
            ])->values()->all(),
            'asignacionOficina' => $asignacionOficina,
            'asignacionCargo' => $asignacionCargo,
            'asignacionFigura' => $asignacionFigura,
            'asignacionUsuario' => $asignacionUsuario,
            'asignacionFecha' => $asignacionFecha,
            'remisiones' => $remisiones,
            'respuestasCiudadano' => $respuestasCiudadano,
            'deadlineConfirmacion' => $deadlineConfirmacion,
            'diasRestantesConfirmacion' => max(0, $diasRestantesConfirmacion),
            'confirmacionVigente' => $confirmacionVigente,
            'confirmacionVencida' => $confirmacionVencida,
            'bloqueadoPorLapso' => $bloqueadoPorLapso,
            'estructuraPlanilla' => $estructuraPlanilla,
            'planillaVersiones' => $planillaVersiones,
            'deadlineSubsanacion' => $deadlineSubsanacion,
            'diasHabilesSubsanacion' => $diasHabilesSubsanacion,
            'subsanacionVigente' => $subsanacionVigente,
            'subsanacionVencida' => $subsanacionVencida,
            'codigoOficioRemision' => $codigoOficioRemision,
            'codigoAutoCierre' => $codigoAutoCierre,
            'codigoNotificacion' => $codigoNotificacion,
            'codigoExpedienteFisico' => $codigoExpedienteFisico,
            'totalRemisiones' => $totalRemisiones,
            'anioActual' => $anioActual,
        ]);
    }

    /** Registra una actuación: nota sola, o nota + cambio de estatus. */
    public function actuar(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'desde' => 'required|string',
            'estatus' => ['nullable', Rule::in(array_keys(self::ACCIONES))],
            'nota' => 'required|string|min:5|max:2000',
            // Remitido (direcciones internas + asignar/reasignar responsable)
            'referral_unit_id' => 'nullable|integer|exists:referral_unit,id',
            'referral_letter_url' => 'nullable|url:http,https|max:300',
            'assigned_area' => 'nullable|string|max:160',
            'assigned_cargo' => 'nullable|string|max:160',
            'assigned_figura' => 'nullable|string|max:160',
            'assigned_funcionario_id' => 'nullable|integer|exists:funcionarios,id',
            'assigned_funcionario_nombre' => 'nullable|string|max:160',
            'assignment_notes' => 'nullable|string|max:1000',
            // Derivado (ámbito competente)
            'deriv_dest_type' => 'nullable|string|max:160',
            'deriv_unit' => 'nullable|string|max:160',
            'deriv_external_entity' => 'nullable|string|max:200',
            'deriv_office_number' => 'nullable|string|max:100',
            'deriv_office_date' => 'nullable|date',
            'deriv_fundamento' => 'nullable|string|max:2000',
            // Valoración e Informe de Valoración
            'documentacion_completa' => 'nullable|boolean',
            'generar_informe_valoracion' => 'nullable|boolean',
            'informe_valoracion' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'irregularity_type_id' => ['nullable', 'integer', Rule::exists('irregularity_type', 'id')->where('active', true)],
            // Improcedente
            'closure_auto_number' => 'nullable|string|max:100',
            'closure_auto_date' => 'nullable|date',
            'closure_auto_url' => 'nullable|url:http,https|max:500',
            'closure_reason' => 'nullable|string|max:200',
            'improcedencia_otro_motivo' => 'nullable|string|max:500',
            'notificar_improcedencia' => 'nullable|boolean',
            'dac_approved' => 'nullable|boolean',
            'dac_approved_by' => 'nullable|string|max:160',
            'comptroller_approved' => 'nullable|boolean',
            'comptroller_approved_by' => 'nullable|string|max:160',
        ], [
            'referral_letter_url.url' => 'El enlace del oficio no es válido (debe empezar por http:// o https://).',
            'closure_auto_url.url' => 'El enlace del auto de cierre no es válido (debe empezar por http:// o https://).',
            'nota.required' => 'Escriba una observación.',
            'nota.min' => 'La observación debe tener al menos 5 caracteres.',
            'nota.max' => 'La observación no puede superar 2000 caracteres.',
            'estatus.in' => 'La acción seleccionada no es válida.',
            'informe_valoracion.mimes' => 'El Informe de Valoración debe ser un archivo PDF o Word.',
            'informe_valoracion.max' => 'El Informe de Valoración no puede superar 10 MB.',
            'irregularity_type_id.*' => 'El tipo de irregularidad seleccionado no es válido.',
        ]);
        $user = $request->user();

        if (! empty($d['irregularity_type_id']) && ! $user->puede('CLASSIFY', 'write')) {
            abort(403);
        }

        if (in_array($d['estatus'] ?? null, ['REMITTED', 'DERIVED', 'REFERRED'], true) && ! $user->puede('CLASSIFY', 'write')) {
            abort(403);
        }

        if (($d['estatus'] ?? null) === 'INVALIDATED' && ($d['closure_reason'] ?? null) === 'Otro motivo' && trim((string) ($d['improcedencia_otro_motivo'] ?? '')) === '') {
            return back()->withErrors(['improcedencia_otro_motivo' => 'Especifique el motivo de la improcedencia cuando selecciona "Otro motivo".'])->withInput();
        }

        // Adjuntar o generar Informe de Valoración desde Actuaciones
        if ($request->hasFile('informe_valoracion')) {
            $archivo = $request->file('informe_valoracion');
            $d['valuation_report_path'] = $archivo->store("informes_valoracion/{$expediente->id}");
            $d['valuation_report_name'] = $archivo->getClientOriginalName();
        } elseif ($request->boolean('generar_informe_valoracion')) {
            $expediente->loadMissing(['citizen', 'claimType']);
            $pdf = Pdf::loadView('pdf.informe_valoracion', [
                'e' => $expediente,
                'nota' => $d['nota'],
                'usuario' => $user,
            ])->setPaper('letter');
            $ruta = "informes_valoracion/{$expediente->id}/informe-valoracion-{$expediente->case_number}.pdf";
            Storage::put($ruta, $pdf->output());
            $d['valuation_report_path'] = $ruta;
            $d['valuation_report_name'] = "Informe-Valoracion-{$expediente->case_number}.pdf";
        }

        if (! empty($d['assigned_funcionario_id'])) {
            $func = Funcionario::find($d['assigned_funcionario_id']);
            if ($func) {
                $d['assigned_area'] = $d['assigned_area'] ?: $func->area_direccion;
                $d['assigned_cargo'] = $d['assigned_cargo'] ?: $func->cargo;
                $d['assigned_figura'] = $d['assigned_figura'] ?: $func->figura;
                $d['assigned_funcionario_nombre'] = $func->nombre_completo;
            }
        }

        $d['documentacion_completa'] = $request->boolean('documentacion_completa');
        $d['notificar_improcedencia'] = $request->boolean('notificar_improcedencia');

        $mensaje = $expediente->cambiarEstado(
            $d,
            $user,
            $request->boolean('ignorar_lapso_confirmacion'),
            $request->boolean('dac_approved'),
            $request->boolean('comptroller_approved')
        );

        return isset($mensaje['error'])
            ? back()->withErrors(['estatus' => $mensaje['error']])->withInput()
            : redirect()->route('oac.expedientes.show', $expediente)->with('ok', $mensaje['ok']);
    }

    /** Botón "Confirmación de datos": valida identidad, evidencias consignadas y campo "Otro". */
    public function confirmarDatos(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'identidad_validada' => 'nullable|boolean',
            'evidencias' => 'nullable|array',
            'evidencias.*' => ['string', Rule::in(array_keys(CaseFile::EVIDENCIAS_LABELS))],
            'otro_texto' => 'nullable|string|max:1000',
        ]);

        $d['identidad_validada'] = $request->boolean('identidad_validada');
        $expediente->confirmarDatosPanel($d, $request->user());

        return redirect()->route('oac.expedientes.show', $expediente)
            ->with('ok', 'Confirmación presencial de datos y evidencias registrada. Ya se refleja en Consultar Trámite.');
    }

    /** Descarga o visualiza el Informe de Valoración adjunto o generado en el expediente. */
    public function informeValoracion(CaseFile $expediente)
    {
        abort_unless($expediente->valuation_report_path && Storage::exists($expediente->valuation_report_path), 404);

        return Storage::response($expediente->valuation_report_path, $expediente->valuation_report_name ?? 'informe-valoracion.pdf');
    }

    /** Registra la consignación de recaudos físicos y número de expediente físico. */
    public function recaudosFisicos(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'physical_docs_submitted' => 'nullable|boolean',
            'physical_docs_date' => 'nullable|date|before_or_equal:today',
            'physical_file_number' => 'nullable|string|max:50',
        ], [
            'physical_docs_date.before_or_equal' => 'La fecha de consignación no puede ser futura.',
        ]);

        $expediente->actualizarRecaudosFisicos(
            $d,
            $request->boolean('physical_docs_submitted'),
            $request->user()
        );

        return redirect()->route('oac.expedientes.show', $expediente)
            ->with('seccion_activa', 'seccion-expediente')
            ->with('ok', 'Control de recaudos físicos actualizado.');
    }

    /**
     * Registra la comparecencia presencial del ciudadano para verificar/validar datos
     * y entregar recaudos, concluyendo el lapso de anticipación y subsanación activo.
     */
    public function validarComparecencia(Request $request, CaseFile $expediente)
    {
        $expediente->registrarComparecencia($request->user());

        return redirect()->route('oac.expedientes.show', $expediente)
            ->with('ok', 'Se registró satisfactoriamente la comparecencia del ciudadano. Se verificaron sus datos y entrega de recaudos.');
    }

    /** Tipifica la irregularidad y guarda las notas del analista (módulo CLASSIFY). */
    public function clasificar(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'irregularity_type_id' => ['nullable', Rule::exists('irregularity_type', 'id')->where('active', true)],
            'analyst_notes' => 'nullable|string|max:3000',
        ], ['analyst_notes.max' => 'Las notas no pueden superar 3000 caracteres.']);

        abort_unless($expediente->clasificar($d, $request->user()), 422, 'El expediente está cerrado y no se puede clasificar.');

        return redirect()->route('oac.expedientes.show', $expediente)->with('ok', 'Clasificación guardada.');
    }

    /** Asigna o reasigna el trámite desde la tabla de funcionarios (área/dirección, cargo, figura y funcionario). */
    public function asignar(Request $request, CaseFile $expediente)
    {
        if ($request->filled('funcionario_id') || ! $request->hasAny(['assigned_unit_id', 'assigned_position_id'])) {
            $d = $request->validate([
                'funcionario_id' => ['required', 'integer', Rule::exists('funcionarios', 'id')->where('activo', true)],
                'assignment_notes' => 'nullable|string|max:2000',
            ], [
                'funcionario_id.required' => 'Seleccione el funcionario responsable desde el directorio.',
                'funcionario_id.exists' => 'El funcionario seleccionado no existe o está inactivo.',
                'assignment_notes.max' => 'Las notas de asignación no pueden superar 2000 caracteres.',
            ]);

            $func = Funcionario::findOrFail($d['funcionario_id']);
            $expediente->asignarPorFuncionario($func, $d['assignment_notes'] ?? null, $request->user());

            return redirect()->route('oac.expedientes.show', $expediente)
                ->with('seccion_activa', 'seccion-valoracion-asignacion')
                ->with('ok', 'Asignación del trámite guardada y registrada en el historial.');
        }

        $d = $request->validate([
            'assigned_unit_id' => 'required|integer|exists:referral_unit,id',
            'assigned_position_id' => 'required|integer|exists:job_position,id',
            'assigned_user_id' => 'nullable|uuid|exists:staff_user,id',
            'assignment_notes' => 'nullable|string|max:2000',
        ], [
            'assigned_unit_id.required' => 'Seleccione la oficina o departamento.',
            'assigned_unit_id.exists' => 'La oficina seleccionada no es válida.',
            'assigned_position_id.required' => 'Seleccione el cargo asignado.',
            'assigned_position_id.exists' => 'El cargo seleccionado no es válido.',
            'assigned_user_id.exists' => 'El funcionario seleccionado no es válido.',
            'assignment_notes.max' => 'Las notas de asignación no pueden superar 2000 caracteres.',
        ]);

        $expediente->asignarManual($d, $request->user());

        return redirect()->route('oac.expedientes.show', $expediente)
            ->with('seccion_activa', 'seccion-valoracion-asignacion')
            ->with('ok', 'Asignación del trámite guardada y registrada en el historial.');
    }

    public function archivo(CaseFile $expediente, string $archivo)
    {
        $f = DB::table('evidence_file')->where('case_file_id', $expediente->id)->where('id', $archivo)->first();
        abort_unless($f && Storage::exists($f->storage_url), 404, 'El archivo no existe.');

        return Storage::download($f->storage_url, $f->original_name);
    }

    /** Completa únicamente los campos vacíos de la planilla final y genera una nueva versión en bitácora. */
    public function completarPlanilla(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'citizen' => 'nullable|array',
            'citizen.*' => 'nullable|string|max:250',
            'respondent' => 'nullable|array',
            'respondent.*' => 'nullable|array',
            'respondent.*.*' => 'nullable|string|max:250',
            'consulta' => 'nullable|array',
            'consulta.*' => 'nullable|string|max:100',
            'observacion_planilla' => 'nullable|string|max:1000',
        ]);

        $resultado = $expediente->completarPlanillaYVersionar(
            $d,
            $request->user(),
            $d['observacion_planilla'] ?? null
        );

        if (isset($resultado['error'])) {
            return redirect()->route('oac.expedientes.show', $expediente)
                ->with('seccion_activa', 'seccion-planilla')
                ->withErrors(['planilla' => $resultado['error']])
                ->withInput();
        }

        return redirect()->route('oac.expedientes.show', $expediente)
            ->with('seccion_activa', 'seccion-planilla')
            ->with('ok', $resultado['ok']);
    }

    /** Descarga/visualiza el PDF de una versión específica de la planilla (vigente o histórica). */
    public function planillaVersion(CaseFile $expediente, int $version)
    {
        $reg = CasePlanillaVersion::where('case_file_id', $expediente->id)
            ->where('version_number', $version)
            ->firstOrFail();

        abort_unless($reg->pdf_path && Storage::exists($reg->pdf_path), 404, 'El archivo PDF de esta versión no está disponible.');

        return Storage::response($reg->pdf_path, $reg->pdf_name ?: "planilla-{$expediente->case_number}-v{$version}.pdf");
    }

    private function estatus()
    {
        return CaseFile::estatusCatalogo();
    }
}
