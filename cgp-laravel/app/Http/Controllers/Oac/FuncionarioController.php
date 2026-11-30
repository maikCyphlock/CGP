<?php

namespace App\Http\Controllers\Oac;

use App\Http\Controllers\Controller;
use App\Models\Funcionario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Directorio de funcionarios responsables (área/dirección, cargo, figura y funcionario)
 * usado en la pestaña de Valoración y Asignación de expedientes.
 */
class FuncionarioController extends Controller
{
    public function index(Request $request)
    {
        $editarId = $request->query('editar');

        try {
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
            // Silencioso si aún no está creada la tabla
        }

        return view('oac.funcionarios', [
            'funcionarios' => Funcionario::orderByDesc('activo')
                ->orderBy('area_direccion')
                ->orderBy('nombre_completo')
                ->get(),
            'fila' => $editarId ? Funcionario::find((int) $editarId) : null,
            'unidades' => DB::table('referral_unit')->where('active', true)->orderBy('name')->get(),
            'cargos' => DB::table('job_position')->where('active', true)->orderBy('title')->get(),
            'usuarios' => DB::table('staff_user')->where('active', true)->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
        ]);
    }

    public function store(Request $request)
    {
        $d = $this->validar($request);
        Funcionario::create($d + ['activo' => true]);

        return redirect()
            ->route('oac.funcionarios.index')
            ->with('ok', 'Funcionario agregado al directorio.');
    }

    public function update(Request $request, Funcionario $funcionario)
    {
        $d = $this->validar($request);
        $funcionario->update($d + ['activo' => $request->boolean('activo')]);

        return redirect()
            ->route('oac.funcionarios.index')
            ->with('ok', 'Datos del funcionario actualizados.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'area_direccion' => 'required|string|max:180',
            'cargo' => 'required|string|max:150',
            'figura' => 'required|string|max:150',
            'nombre_completo' => 'required|string|min:3|max:160',
            'cedula' => 'nullable|string|max:20',
            'referral_unit_id' => 'nullable|integer|exists:referral_unit,id',
            'job_position_id' => 'nullable|integer|exists:job_position,id',
            'staff_user_id' => 'nullable|uuid|exists:staff_user,id',
        ], [
            'area_direccion.required' => 'Indique el área o dirección.',
            'cargo.required' => 'Indique el cargo del funcionario.',
            'figura.required' => 'Indique la figura procedimental.',
            'nombre_completo.required' => 'Indique el nombre completo del funcionario.',
            'nombre_completo.min' => 'El nombre del funcionario debe tener al menos 3 caracteres.',
        ]);
    }
}
