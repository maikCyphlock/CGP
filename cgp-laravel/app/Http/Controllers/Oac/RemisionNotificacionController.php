<?php

namespace App\Http\Controllers\Oac;

use App\Http\Controllers\Controller;
use App\Models\CaseFile;
use App\Models\CaseNotificacion;
use App\Models\CaseRemision;
use App\Support\DacEstados;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Controlador dedicado para registrar remisiones/derivaciones de expedientes
 * y notificaciones formales al ciudadano en la base de datos.
 */
class RemisionNotificacionController extends Controller
{
    public function storeRemision(Request $request, CaseFile $expediente)
    {
        if (empty($request->input('deriv_dest_type')) && $request->filled('deriv_scope')) {
            $scope = $request->input('deriv_scope');
            if (str_contains($scope, 'Contraloría del Municipio Páez')) {
                $dest = 'Contraloría del Municipio Páez';
            } elseif (str_contains($scope, 'Contraloría General')) {
                $dest = 'Contraloría General de la República Bolivariana de Venezuela (CGR)';
            } elseif (str_contains($scope, 'Auditoría Interna')) {
                $dest = 'Unidad de Auditoría Interna';
            } else {
                $dest = 'Órgano o ente con competencia';
            }
            $request->merge(['deriv_dest_type' => $dest]);
        }

        $d = $request->validate([
            'deriv_scope' => 'required|string|max:255',
            'deriv_dest_type' => ['nullable', 'string', 'max:255', Rule::in(DacEstados::ENTES_REMISION)],
            'deriv_unit' => 'nullable|string|max:255',
            'deriv_external_entity' => 'nullable|required_if:deriv_dest_type,Órgano o ente con competencia|string|max:500',
            'deriv_office_number' => 'nullable|string|max:100',
            'deriv_office_date' => 'nullable|date',
            'deriv_letter_url' => 'nullable|url:http,https|max:500',
            'deriv_fundamento' => 'nullable|string|max:3000',
            'deriv_recaudos' => 'nullable|array',
            'deriv_recaudos.*' => 'string|max:80',
            'deriv_citizen_notified' => 'nullable|boolean',
            'deriv_citizen_notified_at' => 'nullable|date',
            'deriv_citizen_notified_ref' => 'nullable|string|max:255',
            'nota' => 'required|string|min:5|max:2000',
        ], [
            'deriv_scope.required' => 'Seleccione el ámbito de competencia.',
            'deriv_dest_type.required' => 'Seleccione el ente o destino de remisión.',
            'deriv_dest_type.in' => 'El ente o destino de remisión seleccionado no es válido.',
            'deriv_external_entity.required_if' => 'Indique el órgano o ente competente al que se remite.',
            'deriv_letter_url.url' => 'El enlace del oficio debe ser una URL válida (http:// o https://).',
            'nota.required' => 'La observación o motivo de la remisión es obligatorio.',
            'nota.min' => 'La observación debe tener al menos 5 caracteres.',
        ]);

        if (in_array($d['deriv_dest_type'], ['Contraloría del Municipio Páez', 'Unidad de Auditoría Interna'], true)
            && empty($d['deriv_unit'])) {
            return back()
                ->withInput()
                ->withErrors(['deriv_unit' => 'Seleccione la dirección o unidad interna correspondiente.']);
        }

        CaseRemision::registrarParaExpediente($expediente, $d, $request->user());

        return redirect()
            ->route('oac.expedientes.show', $expediente)
            ->with('seccion_activa', 'seccion-remision-notificacion')
            ->with('ok', 'Remisión formal guardada en base de datos y registrada en el historial.');
    }

    public function storeNotificacion(Request $request, CaseFile $expediente)
    {
        $d = $request->validate([
            'remision_id' => [
                'nullable',
                'uuid',
                Rule::exists('case_remisiones', 'id')->where('case_file_id', $expediente->id),
            ],
            'response_type' => 'required|string|max:100',
            'response_date' => 'required|date',
            'is_competencia' => 'nullable|in:si,no,na',
            'referred_entity' => 'nullable|string|max:500',
            'legal_basis' => 'nullable|string|max:1000',
            'office_circular' => 'nullable|string|max:200',
            'subsanation_days' => 'nullable|integer|min:1|max:30',
            'viabilidad_result' => 'nullable|string|max:1000',
            'informed_max_authority' => 'nullable|boolean',
            'response_text' => 'required|string|min:10|max:5000',
            'issued_by_name' => 'required|string|max:200',
            'issued_by_cargo' => 'required|string|max:200',
        ], [
            'response_type.required' => 'Seleccione el tipo de respuesta o estatus del trámite.',
            'response_date.required' => 'Indique la fecha de la comunicación.',
            'response_text.required' => 'El mensaje de notificación al ciudadano es obligatorio.',
            'response_text.min' => 'El mensaje debe tener al menos 10 caracteres.',
            'issued_by_name.required' => 'Indique el nombre del firmante.',
            'issued_by_cargo.required' => 'Indique el cargo del firmante.',
        ]);

        CaseNotificacion::registrarParaExpediente($expediente, $d, $request->user());

        return redirect()
            ->route('oac.expedientes.show', $expediente)
            ->with('seccion_activa', 'seccion-remision-notificacion')
            ->with('ok', 'Notificación formal al ciudadano guardada y registrada exitosamente.');
    }
}
