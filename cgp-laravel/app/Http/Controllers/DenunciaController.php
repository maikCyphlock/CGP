<?php

namespace App\Http\Controllers;

use App\Models\CaseFile;
use App\Models\CasePlanillaVersion;
use App\Models\Profesion;
use App\Support\PlantillaExposicionGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DenunciaController extends Controller
{
    // Código SITUR (Ministerio de las Comunas): comuna, circuito comunal, consejo comunal o formato territorial.
    const RE_SITUR = '/^(?:C-(?:MIX|RUR|URB)-(?:19|20)\d{2}-(?:0[1-9]|1[0-2])-\d{4}|CC-(?:MIX|RUR|URB)-(?:19|20)\d{2}-\d{2,4}-\d{4}|CEC-[A-Z]{2,3}-\d{3,4}|(?:0[1-9]|1\d|2[0-5])-(?:0[1-9]|[1-9]\d)(?:-\d{2,4}){1,3})$/';

    const TIPOS_TRAMITE = CaseFile::TIPOS_TRAMITE;

    const TIPOS_DOC = CaseFile::TIPOS_DOC;

    const TIPOS_SENALADO = CaseFile::TIPOS_SENALADO;

    const EVIDENCIAS = CaseFile::EVIDENCIAS;

    public function create()
    {
        $geoRuta = resource_path('data/venezuela_geo.json');
        $venezuelaGeo = file_exists($geoRuta) ? json_decode(file_get_contents($geoRuta), true) : [];

        return view('denuncias', [
            'venezuelaGeo' => $venezuelaGeo,
            'profesiones' => Profesion::nombresParaSelect(),
            'profesionNinguna' => Profesion::NINGUNA,
        ]);
    }

    public function store(Request $request)
    {
        $datos = json_decode($request->input('datos', '{}'), true) ?: [];

        // ── IDEMPOTENCIA ──────────────────────────────────────────────────────
        // El cliente envía un UUID generado antes del primer intento y lo
        // reutiliza en cada reintento tras un fallo de red.  Si ya existe un
        // CaseFile con ese UUID significa que el primer envío llegó al servidor
        // y se procesó correctamente, pero la respuesta se perdió en tránsito.
        // En ese caso devolvemos los datos del expediente original con HTTP 200,
        // sin crear ningún duplicado.
        $solicitudId = trim((string) $request->input('solicitud_id', ''));
        $reUUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';
        $tieneSolicitudIdValido = $solicitudId !== '' && preg_match($reUUID, $solicitudId) === 1;
        if ($tieneSolicitudIdValido) {
            $existente = CaseFile::find($solicitudId);
            if ($existente) {
                return $this->respuestaExpediente($existente, 200);
            }
        }
        // ─────────────────────────────────────────────────────────────────────

        $v = Validator::make($datos, [
            'tipo_tramite' => ['required', Rule::in(array_keys(self::TIPOS_TRAMITE))],
            'es_consulta' => 'boolean',
            'ciudadano.tipo_doc' => ['required', Rule::in(array_keys(self::TIPOS_DOC))],
            'ciudadano.nro_doc' => ['required', 'string', 'regex:/^\d{5,10}$/'],
            'ciudadano.primer_nombre' => 'required|string|max:40',
            'ciudadano.segundo_nombre' => 'nullable|string|max:39',
            'ciudadano.primer_apellido' => 'required|string|max:40',
            'ciudadano.segundo_apellido' => 'nullable|string|max:39',
            'ciudadano.sexo' => 'required|in:M,F',
            'ciudadano.fecha_nac' => 'nullable|date|before:today',
            'ciudadano.lugar_nac' => 'nullable|string|max:120',
            'ciudadano.telf_trab' => 'nullable|string|max:15',
            'ciudadano.estado_civil' => 'nullable|string|max:40',
            'ciudadano.nivel_educativo' => 'nullable|string|max:40',
            'ciudadano.profesion' => ['nullable', 'string', 'max:80', Rule::exists('profesiones', 'nombre')->where('activo', true)],
            'ciudadano.ocupacion' => 'nullable|string|max:80',
            'ciudadano.correo' => ['required', 'email', 'max:150', 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i'],
            'ciudadano.telf_cel' => 'required|string|max:15',
            'ciudadano.telf_hab' => 'nullable|string|max:15',
            'ciudadano.direccion' => 'required|string|min:10|max:250',
            'ciudadano.parroquia' => 'nullable|string|max:80',
            'ciudadano.municipio' => 'nullable|string|max:80',
            'ciudadano.ciudad' => 'nullable|string|max:80',
            'senalados' => 'required_if:tipo_tramite,denuncia,queja|array',
            'senalados.*.tipo' => ['required', Rule::in(array_keys(self::TIPOS_SENALADO))],
            'senalados.*.campos' => 'array',
            'senalados.*.campos.*' => 'nullable|string|max:250',
            'senalados.*.campos.cm-situr' => ['nullable', 'regex:'.self::RE_SITUR],
            'senalados.*.campos.cc-situr' => ['nullable', 'regex:'.self::RE_SITUR],
            'ubicacion_senalado' => 'required_with:senalados.0|nullable|string|min:5|max:250',
            'ubicacion_lat' => 'nullable|numeric',
            'ubicacion_lng' => 'nullable|numeric',
            'sen_lat' => 'nullable|numeric',
            'sen_lng' => 'nullable|numeric',
            'cit_lat' => 'nullable|numeric',
            'cit_lng' => 'nullable|numeric',
            'proyecto.nombre' => 'exclude_unless:es_consulta,true|required|string|min:4|max:200',
            'proyecto.fecha' => [
                'exclude_unless:es_consulta,true',
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:'.now()->subYears(5)->format('Y-m-d'),
            ],
            'proyecto.monto' => 'exclude_unless:es_consulta,true|required|numeric|gt:0',
            'proyecto.financiador' => 'exclude_unless:es_consulta,true|required|string|min:3|max:200',
            'proyecto.situr' => ['nullable', 'string', 'regex:'.self::RE_SITUR],
            'narracion' => 'required|string|min:50|max:20000',
            'otra_instancia' => ['exclude_unless:tipo_tramite,denuncia', 'required', Rule::in(['si', 'no', true, false, 1, 0, '1', '0'])],
            'cual_instancia' => 'exclude_unless:tipo_tramite,denuncia|required_if:otra_instancia,si,true,1|nullable|string|max:200',
            'acepta_declaracion' => 'accepted',
        ], [
            'required' => 'Falta el campo :attribute.',
            'required_if' => 'Falta el campo :attribute.',
            'required_with' => 'Falta el campo :attribute.',
            'min' => 'El campo :attribute debe tener al menos :min caracteres.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
            'email' => 'El :attribute no es válido.',
            'in' => 'El valor de :attribute no es válido.',
            'date' => 'La fecha de :attribute no es válida.',
            'before' => 'La fecha de :attribute debe ser anterior a hoy.',
            'before_or_equal' => 'La fecha de :attribute no puede ser futura.',
            'after_or_equal' => 'La fecha de :attribute no puede exceder los 5 años de antigüedad.',
            'numeric' => 'El :attribute debe ser un número.',
            'gt' => 'El :attribute debe ser mayor que cero.',
            'regex' => 'El código SITUR no es válido. Ej.: C-URB-2014-11-0001, CEC-POR-015 o 18-04-0001.',
            'accepted' => 'Debe aceptar la declaración jurada.',
            'ciudadano.nro_doc.regex' => 'El número de documento debe tener entre 5 y 10 dígitos.',
            'ciudadano.correo.regex' => 'Por ley, el correo electrónico a utilizar debe pertenecer al dominio @gmail.com.',
            'senalados.required_if' => 'Debe agregar al menos un señalado.',
        ], [
            'tipo_tramite' => 'tipo de trámite',
            'ciudadano.tipo_doc' => 'tipo de documento',
            'ciudadano.fecha_nac' => 'nacimiento',
            'proyecto.nombre' => 'nombre del proyecto',
            'proyecto.fecha' => 'fecha estimada de aprobación',
            'proyecto.monto' => 'monto del proyecto',
            'proyecto.financiador' => 'ente financiador',
            'ciudadano.nro_doc' => 'número de documento',
            'ciudadano.primer_nombre' => 'primer nombre',
            'ciudadano.primer_apellido' => 'primer apellido',
            'ciudadano.sexo' => 'sexo',
            'ciudadano.correo' => 'correo electrónico',
            'ciudadano.telf_cel' => 'teléfono celular',
            'ciudadano.direccion' => 'dirección de habitación',
            'ubicacion_senalado' => 'ubicación del señalado',
            'narracion' => 'narración de los hechos',
            'cual_instancia' => 'instancia u organismo',
        ]);

        $v->after(function ($validator) use ($datos) {
            $citNroDoc = preg_replace('/\D/', '', $datos['ciudadano']['nro_doc'] ?? '');
            $citTipoDoc = $datos['ciudadano']['tipo_doc'] ?? '';
            if ($citNroDoc !== '') {
                foreach ($datos['senalados'] ?? [] as $index => $s) {
                    $c = $s['campos'] ?? [];
                    $pnNro = preg_replace('/\D/', '', $c['pn-nro-doc'] ?? '');
                    $pnTipo = $c['pn-tipo-doc'] ?? '';
                    if ($pnNro !== '' && $pnNro === $citNroDoc && (empty($pnTipo) || $pnTipo === $citTipoDoc)) {
                        $validator->errors()->add("senalados.{$index}.campos.pn-nro-doc", 'La persona señalada no puede tener la misma cédula que el denunciante.');
                    }
                    $jpNro = preg_replace('/\D/', '', $c['jp-nro-doc'] ?? '');
                    $jpTipo = $c['jp-tipo-doc'] ?? '';
                    if ($jpNro !== '' && $jpNro === $citNroDoc && (empty($jpTipo) || $jpTipo === $citTipoDoc)) {
                        $validator->errors()->add("senalados.{$index}.campos.jp-nro-doc", 'El juez de paz señalado no puede tener la misma cédula que el denunciante.');
                    }
                    $otDoc = trim($c['ot-documento'] ?? '');
                    $otNro = preg_replace('/\D/', '', $otDoc);
                    if ($otNro !== '' && $otNro === $citNroDoc && !preg_match('/^[JjGgCc]/', $otDoc)) {
                        $validator->errors()->add("senalados.{$index}.campos.ot-documento", 'El documento del señalado no puede coincidir con la cédula del denunciante.');
                    }
                }
            }

            // Validación entre señalados: no puede existir el mismo RIF, código SITUR, número de documento
            $senalados = $datos['senalados'] ?? [];
            $count = count($senalados);
            for ($i = 0; $i < $count; $i++) {
                $cA = $senalados[$i]['campos'] ?? [];

                // 1. RIF A
                $rifFieldA = null;
                $rifA = '';
                if (!empty($cA['pj-rif'])) {
                    $rifFieldA = 'pj-rif';
                    $rifA = $cA['pj-rif'];
                } elseif (!empty($cA['oe-rif'])) {
                    $rifFieldA = 'oe-rif';
                    $rifA = $cA['oe-rif'];
                } elseif (!empty($cA['cc-rif'])) {
                    $rifFieldA = 'cc-rif';
                    $rifA = $cA['cc-rif'];
                } elseif (!empty($cA['ot-documento']) && preg_match('/^[JGVECjgvec]-?\d{8,9}-?\d?$/', trim($cA['ot-documento']))) {
                    $rifFieldA = 'ot-documento';
                    $rifA = trim($cA['ot-documento']);
                }
                $normRifA = $rifA !== '' ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rifA)) : '';

                // 2. SITUR A
                $siturFieldA = null;
                $siturA = '';
                if (!empty($cA['cm-situr'])) {
                    $siturFieldA = 'cm-situr';
                    $siturA = trim($cA['cm-situr']);
                } elseif (!empty($cA['cc-situr'])) {
                    $siturFieldA = 'cc-situr';
                    $siturA = trim($cA['cc-situr']);
                }
                $normSiturA = $siturA !== '' ? strtoupper(trim($siturA)) : '';

                // 3. Documento A
                $docFieldA = null;
                $docA = '';
                $tipoDocA = '';
                if (!empty($cA['pn-nro-doc'])) {
                    $docFieldA = 'pn-nro-doc';
                    $docA = $cA['pn-nro-doc'];
                    $tipoDocA = trim($cA['pn-tipo-doc'] ?? '');
                } elseif (!empty($cA['jp-nro-doc'])) {
                    $docFieldA = 'jp-nro-doc';
                    $docA = $cA['jp-nro-doc'];
                    $tipoDocA = trim($cA['jp-tipo-doc'] ?? '');
                } elseif (!empty($cA['ot-documento']) && !preg_match('/^[JjGgCc]/', trim($cA['ot-documento']))) {
                    $docFieldA = 'ot-documento';
                    $docA = trim($cA['ot-documento']);
                    $tipoDocA = '';
                }
                $normDocA = preg_replace('/\D/', '', $docA);

                for ($j = $i + 1; $j < $count; $j++) {
                    $cB = $senalados[$j]['campos'] ?? [];

                    // RIF B
                    $rifFieldB = null;
                    $rifB = '';
                    if (!empty($cB['pj-rif'])) {
                        $rifFieldB = 'pj-rif';
                        $rifB = $cB['pj-rif'];
                    } elseif (!empty($cB['oe-rif'])) {
                        $rifFieldB = 'oe-rif';
                        $rifB = $cB['oe-rif'];
                    } elseif (!empty($cB['cc-rif'])) {
                        $rifFieldB = 'cc-rif';
                        $rifB = $cB['cc-rif'];
                    } elseif (!empty($cB['ot-documento']) && preg_match('/^[JGVECjgvec]-?\d{8,9}-?\d?$/', trim($cB['ot-documento']))) {
                        $rifFieldB = 'ot-documento';
                        $rifB = trim($cB['ot-documento']);
                    }
                    $normRifB = $rifB !== '' ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rifB)) : '';

                    if ($normRifA !== '' && $normRifB !== '' && $normRifA === $normRifB) {
                        $validator->errors()->add("senalados.{$j}.campos.{$rifFieldB}", "No puede existir el mismo R.I.F. ({$rifB}) entre señalados.");
                    }

                    // SITUR B
                    $siturFieldB = null;
                    $siturB = '';
                    if (!empty($cB['cm-situr'])) {
                        $siturFieldB = 'cm-situr';
                        $siturB = trim($cB['cm-situr']);
                    } elseif (!empty($cB['cc-situr'])) {
                        $siturFieldB = 'cc-situr';
                        $siturB = trim($cB['cc-situr']);
                    }
                    $normSiturB = $siturB !== '' ? strtoupper(trim($siturB)) : '';

                    if ($normSiturA !== '' && $normSiturB !== '' && $normSiturA === $normSiturB) {
                        $validator->errors()->add("senalados.{$j}.campos.{$siturFieldB}", "No puede existir el mismo código SITUR ({$siturB}) entre señalados.");
                    }

                    // Documento B
                    $docFieldB = null;
                    $docB = '';
                    $tipoDocB = '';
                    if (!empty($cB['pn-nro-doc'])) {
                        $docFieldB = 'pn-nro-doc';
                        $docB = $cB['pn-nro-doc'];
                        $tipoDocB = trim($cB['pn-tipo-doc'] ?? '');
                    } elseif (!empty($cB['jp-nro-doc'])) {
                        $docFieldB = 'jp-nro-doc';
                        $docB = $cB['jp-nro-doc'];
                        $tipoDocB = trim($cB['jp-tipo-doc'] ?? '');
                    } elseif (!empty($cB['ot-documento']) && !preg_match('/^[JjGgCc]/', trim($cB['ot-documento']))) {
                        $docFieldB = 'ot-documento';
                        $docB = trim($cB['ot-documento']);
                        $tipoDocB = '';
                    }
                    $normDocB = preg_replace('/\D/', '', $docB);

                    if ($normDocA !== '' && $normDocB !== '' && strlen($normDocA) >= 5 && $normDocA === $normDocB && (empty($tipoDocA) || empty($tipoDocB) || $tipoDocA === $tipoDocB)) {
                        $validator->errors()->add("senalados.{$j}.campos.{$docFieldB}", "No puede existir el mismo número de documento ({$docB}) entre señalados.");
                    }
                }
            }
        });

        // Igual que en wizard.js: solo la C.I. del denunciante es obligatoria salvo en la sugerencia.
        // Va en $v para que salga junto con los demás errores de datos.
        $v->after(function ($validator) use ($datos, $request) {
            if (($datos['tipo_tramite'] ?? '') === 'sugerencia') {
                return;
            }
            if (! $request->file('evidencias.ci_denunciante')) {
                $validator->errors()->add('evidencias.ci_denunciante', 'Falta la copia de la cédula de identidad.');
            }

            // Validar que las coordenadas seleccionadas en el mapa se encuentren en Venezuela
            $senLat = $datos['ubicacion_lat'] ?? $datos['sen_lat'] ?? null;
            $senLng = $datos['ubicacion_lng'] ?? $datos['sen_lng'] ?? null;
            if ($senLat !== null && $senLng !== null && is_numeric($senLat) && is_numeric($senLng)) {
                $fLat = (float) $senLat;
                $fLng = (float) $senLng;
                if ($fLat < 0.5 || $fLat > 16.0 || $fLng < -73.6 || $fLng > -59.7) {
                    $validator->errors()->add('ubicacion_senalado', 'La ubicación del señalado fijada en el mapa debe estar dentro del territorio de Venezuela.');
                }
            }

            $citLat = $datos['cit_lat'] ?? null;
            $citLng = $datos['cit_lng'] ?? null;
            if ($citLat !== null && $citLng !== null && is_numeric($citLat) && is_numeric($citLng)) {
                $fCitLat = (float) $citLat;
                $fCitLng = (float) $citLng;
                if ($fCitLat < 0.5 || $fCitLat > 16.0 || $fCitLng < -73.6 || $fCitLng > -59.7) {
                    $validator->errors()->add('ciudadano.direccion', 'La ubicación del denunciante fijada en el mapa debe estar dentro del territorio de Venezuela.');
                }
            }
        });

        $request->validate([
            'evidencias' => 'array',
            'evidencias.*' => 'array',
            // Formatos que ofrece el formulario; `mimes` revisa el contenido, no solo la extensión.
            'evidencias.*.*' => 'file|max:10240|mimes:pdf,png,jpg,jpeg,doc,docx,mp4,avi,mov,qt,mkv,webm,mp3,mpga,wav,ogg,oga,m4a,aac',
        ], [
            'evidencias.*.*.uploaded' => 'El archivo no se pudo cargar: el máximo es de 10 MB.',
            'evidencias.*.*.max' => 'El archivo supera el máximo de 10 MB.',
            'evidencias.*.*.mimes' => 'Formato no permitido. Se admiten PDF, Word, imagen, video o audio.',
        ]);

        $d = $v->validate();

        try {
            $resultado = CaseFile::registrarDenuncia(
                $d,
                $request->file('evidencias', []),
                $tieneSolicitudIdValido ? $solicitudId : null
            );
        } catch (QueryException $e) {
            // Condición de carrera: otro request concurrente con el mismo solicitud_id
            // (o mismo ciudadano nuevo) ganó la carrera y ya insertó el registro.
            if ($tieneSolicitudIdValido && ($existente = CaseFile::find($solicitudId))) {
                return $this->respuestaExpediente($existente, 200);
            }
            throw $e;
        }

        if ($resultado['duplicado']) {
            $duplicado = $resultado['duplicado'];

            return response()->json([
                'duplicado' => true,
                'case_number' => $duplicado->case_number,
                'tracking_code' => $duplicado->tracking_code,
                'planilla_url' => route('denuncias.planilla', $duplicado->tracking_code),
                'dias_confirmacion' => $duplicado->data_confirmation_days ?? 5,
                'fecha_limite_confirmacion' => $duplicado->data_confirmation_deadline
                    ? date('d/m/Y', strtotime($duplicado->data_confirmation_deadline))
                    : null,
                'message' => 'Ya existe un trámite idéntico registrado recientemente con el expediente N° '.$duplicado->case_number.'. Si se trató de un error de envío involuntario, no se preocupe: su solicitud original ya fue recibida exitosamente.',
            ], 422);
        }

        return $this->respuestaExpediente($resultado['case'], 201);
    }

    private function respuestaExpediente(CaseFile $case, int $status = 201)
    {
        return response()->json([
            'case_number' => $case->case_number,
            'tracking_code' => $case->tracking_code,
            'dias_confirmacion' => $case->data_confirmation_days ?? 5,
            'fecha_limite_confirmacion' => $case->data_confirmation_deadline
                ? date('d/m/Y', strtotime($case->data_confirmation_deadline))
                : null,
            'planilla_url' => route('denuncias.planilla', $case->tracking_code),
        ], $status);
    }

    /** Permite al denunciante validar/confirmar la conformidad de sus datos durante el lapso de anticipación. */
    public function confirmarDatos(Request $request, string $trackingCode)
    {
        $case = CaseFile::where('tracking_code', strtolower(trim($trackingCode)))->firstOrFail();
        $rectificacion = trim((string) $request->input('observacion_rectificacion', ''));
        $resultado = $case->confirmarDatosPublico($rectificacion);

        return response()->json($resultado['body'], $resultado['http']);
    }

    /** Consulta pública del estatus y observaciones del trámite: tipo, fecha, estatus y observaciones (sin datos sensibles del ciudadano). */
    public function estado(Request $request)
    {
        $codigo = strtoupper(trim((string) $request->query('codigo')));
        $datos = CaseFile::consultarEstadoPublico($codigo);

        abort_unless($datos !== null, 404, 'No existe un trámite con ese código.');

        return response()->json($datos);
    }

    public function planilla(string $trackingCode)
    {
        $datos = CaseFile::datosParaPlanilla($trackingCode);
        $case = $datos['case'];

        // Si existe una versión vigente (actualizada desde OAC), esa predomina al mostrarse.
        try {
            $vigente = CasePlanillaVersion::where('case_file_id', $case->id)
                ->where('es_vigente', true)
                ->orderByDesc('version_number')
                ->first();
            if ($vigente && $vigente->pdf_path && Storage::exists($vigente->pdf_path)) {
                return Storage::response($vigente->pdf_path, $vigente->pdf_name ?: "planilla-{$case->case_number}.pdf");
            }
        } catch (\Throwable $th) {
            // Si la tabla aún no existe en algún entorno, se genera al vuelo normalmente.
        }

        $pdf = CaseFile::generarPlanillaUnaPagina($datos);

        return $pdf->stream("planilla-{$case->case_number}.pdf");
    }

    /** Descarga la plantilla formal editable de Carta de Exposición de Motivos en Word (.docx). */
    public function descargarPlantillaDocx(Request $request)
    {
        $datos = $request->only(['nombre', 'cedula', 'direccion', 'telefono', 'correo', 'expediente', 'narracion']);
        $binario = PlantillaExposicionGenerator::generarDocx($datos);

        return response($binario, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="Carta-Exposicion-de-Motivos-CMP.docx"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /** Descarga la plantilla formal editable de Carta de Exposición de Motivos en LibreOffice (.odt). */
    public function descargarPlantillaOdt(Request $request)
    {
        $datos = $request->only(['nombre', 'cedula', 'direccion', 'telefono', 'correo', 'expediente', 'narracion']);
        $binario = PlantillaExposicionGenerator::generarOdt($datos);

        return response($binario, 200, [
            'Content-Type' => 'application/vnd.oasis.opendocument.text',
            'Content-Disposition' => 'attachment; filename="Carta-Exposicion-de-Motivos-CMP.odt"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
