<?php

namespace App\Http\Controllers\Oac;

use App\Http\Controllers\Controller;
use App\Models\CaseFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExpedienteController extends Controller
{
    public function inicio(Request $request)
    {
        if (! $request->user()->puede('CASES')) {
            return view('oac.inicio', ['kpi' => null, 'movimientos' => collect()]);
        }

        return view('oac.inicio', [
            'kpi' => CaseFile::kpiResumen(),
            'movimientos' => CaseFile::movimientosRecientes(10),
        ]);
    }

    public function index(Request $request)
    {
        $estatus = CaseFile::estatusCatalogo();
        $tipos = CaseFile::tiposTramiteCatalogo();

        $filtros = $request->validate([
            'estado' => ['nullable', Rule::in($estatus->pluck('code'))],
            'tipo' => ['nullable', Rule::in($tipos->pluck('code'))],
            'q' => 'nullable|string|max:80',
            'papelera' => 'nullable|in:1,true',
        ]);
        $esPapelera = ! empty($filtros['papelera']);

        return view('oac.expedientes', [
            'expedientes' => CaseFile::buscarParaOac($filtros, $esPapelera),
            'estatus' => $estatus->keyBy('id'),
            'tipos' => $tipos,
            'conteo' => CaseFile::conteoPorEstatus(),
            'conteoPapelera' => CaseFile::onlyTrashed()->count(),
            'filtros' => $filtros,
            'esPapelera' => $esPapelera,
            'puedeEscribir' => $request->user()->puede('CASES', 'write'),
        ]);
    }

    public function show(Request $request, CaseFile $expediente)
    {
        return view('oac.expediente', $expediente->datosDetalle($request->user()));
    }

    /** Muestra el formulario para editar los datos de la denuncia (sin modificar expediente ni fecha de ingreso). */
    public function edit(Request $request, CaseFile $expediente)
    {
        abort_unless($request->user()->puede('CASES', 'write'), 403);

        return view('oac.expediente_edit', $expediente->datosEdicion());
    }

    /** Actualiza los datos de la denuncia. NUNCA modifica el número de expediente ni la fecha de ingreso. */
    public function update(Request $request, CaseFile $expediente)
    {
        abort_unless($request->user()->puede('CASES', 'write'), 403);

        $d = $request->validate([
            // Datos del ciudadano
            'ciudadano.id_doc_type_id' => 'required|integer|exists:id_document_type,id',
            'ciudadano.id_doc_number' => 'required|string|regex:/^\d{5,10}$/',
            'ciudadano.first_name' => 'required|string|max:80',
            'ciudadano.last_name' => 'required|string|max:80',
            'ciudadano.sex' => 'required|in:M,F',
            'ciudadano.birth_date' => 'nullable|date|before:today',
            'ciudadano.birth_place' => 'nullable|string|max:120',
            'ciudadano.email' => 'required|email|max:150',
            'ciudadano.mobile_phone' => 'nullable|string|max:20',
            'ciudadano.home_phone' => 'nullable|string|max:20',
            'ciudadano.work_phone' => 'nullable|string|max:20',
            'ciudadano.marital_status' => 'nullable|string|max:40',
            'ciudadano.education_level' => 'nullable|string|max:40',
            'ciudadano.profession' => 'nullable|string|max:80',
            'ciudadano.occupation' => 'nullable|string|max:80',
            'ciudadano.address' => 'required|string|min:5|max:250',
            'ciudadano.parish' => 'nullable|string|max:80',
            'ciudadano.municipality' => 'nullable|string|max:80',
            'ciudadano.city' => 'nullable|string|max:80',

            // Datos de la denuncia / trámite
            'tramite.claim_type_id' => 'required|integer|exists:claim_type,id',
            'tramite.narrative' => 'required|string|min:50|max:3500',
            'tramite.incident_location' => 'nullable|string|max:250',
            'tramite.other_instance' => 'required|in:si,no,no_se',
            'tramite.other_instance_name' => 'required_if:tramite.other_instance,si|nullable|string|max:200',

            // Proyecto Consulta Popular
            'consulta.es_consulta' => 'nullable|boolean',
            'consulta.project_name' => 'required_if:consulta.es_consulta,1,true|nullable|string|min:4|max:200',
            'consulta.approval_date' => 'required_if:consulta.es_consulta,1,true|nullable|date|before_or_equal:today',
            'consulta.project_amount' => 'required_if:consulta.es_consulta,1,true|nullable|numeric|gt:0',
            'consulta.funding_entity' => 'required_if:consulta.es_consulta,1,true|nullable|string|min:3|max:200',
            'consulta.situr_code' => ['nullable', 'string', 'regex:'.CaseFile::RE_SITUR],

            // Señalados
            'senalados' => 'nullable|array',
            'senalados.*.id' => 'nullable|integer',
            'senalados.*.respondent_type_id' => 'required|integer|exists:respondent_type,id',
            'senalados.*.location' => 'nullable|string|max:250',
            'senalados.*.attributes' => 'nullable|array',
            'senalados.*.attributes.*' => 'nullable|string|max:250',

            // Observación obligatoria para el historial
            'nota_edicion' => 'required|string|min:5|max:250',
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'required_if' => 'El campo :attribute es requerido cuando aplica la opción.',
            'min' => 'El campo :attribute debe tener al menos :min caracteres.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
            'email' => 'El correo electrónico no es válido.',
            'date' => 'La fecha ingresada no es válida.',
            'before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'before_or_equal' => 'La fecha no puede ser futura.',
            'numeric' => 'El monto debe ser un valor numérico.',
            'gt' => 'El monto debe ser mayor que cero.',
            'regex' => 'El formato del campo :attribute no es válido.',
            'ciudadano.id_doc_number.regex' => 'El número de documento debe tener entre 5 y 10 dígitos numéricos.',
            'consulta.situr_code.regex' => 'El código SITUR no es válido (Ej: C-URB-2014-11-0001 o CEC-ZU-205).',
            'nota_edicion.required' => 'Debe indicar el motivo o resumen de la corrección para el historial.',
            'nota_edicion.min' => 'El motivo de la corrección debe tener al menos 5 caracteres.',
            'nota_edicion.max' => 'El motivo de la corrección no puede superar los 250 caracteres.',
        ]);

        try {
            $expediente->actualizarExpediente($d, $request->user());

            return redirect()
                ->route('oac.expedientes.show', $expediente)
                ->with('ok', "Los datos del expediente «{$expediente->case_number}» fueron actualizados exitosamente.");
        } catch (\Throwable $th) {
            report($th);

            return back()
                ->withInput()
                ->withErrors(['error' => 'Ocurrió un error al actualizar los datos del expediente. Intente nuevamente.']);
        }
    }

    /** Realiza el eliminado lógico de un expediente. */
    public function destroy(Request $request, CaseFile $expediente)
    {
        abort_unless($request->user()->puede('CASES', 'write'), 403);

        $motivo = $request->input('motivo') ?: 'Eliminado lógico realizado desde el panel OAC';
        $expediente->eliminarConMotivo($request->user(), $motivo);

        return redirect()
            ->route('oac.expedientes.index')
            ->with('ok', "El expediente «{$expediente->case_number}» ha sido eliminado (eliminado lógico).");
    }

    /** Restaura un expediente previamente eliminado lógicamente. */
    public function restore(Request $request, string $id)
    {
        abort_unless($request->user()->puede('CASES', 'write'), 403);

        $expediente = CaseFile::onlyTrashed()->findOrFail($id);
        $expediente->restaurarConRegistro($request->user());

        return redirect()
            ->route('oac.expedientes.show', $expediente)
            ->with('ok', "El expediente «{$expediente->case_number}» ha sido restaurado exitosamente.");
    }

    /** Registra una actuación: nota sola, o nota + cambio de estatus. */
    public function actuar(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'desde' => 'required|string',
            'estatus' => ['nullable', Rule::in(array_keys(CaseFile::ACCIONES))],
            'nota' => 'required|string|min:5|max:2000',
            'referral_unit_id' => 'exclude_unless:estatus,REFERRED|required|integer|exists:referral_unit,id',
            'referral_letter_url' => 'exclude_unless:estatus,REFERRED|nullable|url:http,https|max:300',
        ], [
            'referral_letter_url.url' => 'El enlace del oficio no es válido (debe empezar por http:// o https://).',
            'nota.required' => 'Escriba una observación.',
            'nota.min' => 'La observación debe tener al menos 5 caracteres.',
            'nota.max' => 'La observación no puede superar 2000 caracteres.',
            'referral_unit_id.required' => 'Seleccione la unidad a la que se deriva.',
            'estatus.in' => 'La acción seleccionada no es válida.',
        ]);

        if (($d['estatus'] ?? null) === 'REFERRED' && ! $request->user()->puede('CLASSIFY', 'write')) {
            abort(403);
        }

        $resultado = $expediente->registrarActuacion($d, $request->user());

        if (! $resultado['ok']) {
            $respuesta = back();
            if (! empty($resultado['conInput'])) {
                $respuesta = $respuesta->withInput();
            }

            return $respuesta->withErrors(['estatus' => $resultado['mensaje']]);
        }

        return redirect()->route('oac.expedientes.show', $expediente)->with('ok', $resultado['mensaje']);
    }

    /** Tipifica la irregularidad y guarda las notas del analista (módulo CLASSIFY). */
    public function clasificar(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'irregularity_type_id' => ['nullable', Rule::exists('irregularity_type', 'id')->where('active', true)],
            'analyst_notes' => 'nullable|string|max:3000',
        ], ['analyst_notes.max' => 'Las notas no pueden superar 3000 caracteres.']);

        $expediente->clasificar($d, $request->user());

        return redirect()->route('oac.expedientes.show', $expediente)->with('ok', 'Clasificación guardada.');
    }

    public function archivo(CaseFile $expediente, string $archivo)
    {
        $f = $expediente->archivoEvidencia($archivo);
        abort_unless($f && Storage::exists($f->storage_url), 404, 'El archivo no existe.');

        return Storage::download($f->storage_url, $f->original_name);
    }
}
