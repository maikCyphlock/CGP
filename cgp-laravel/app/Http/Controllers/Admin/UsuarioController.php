<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuarioController extends Controller
{
    public function index()
    {
        return view('admin.usuarios', [
            'usuarios' => StaffUser::withoutGlobalScopes()
                ->join('job_position as j', 'j.id', '=', 'staff_user.job_position_id')
                ->orderByDesc('staff_user.active')->orderBy('staff_user.first_name')
                ->get(['staff_user.*', 'j.title as cargo']),
        ]);
    }

    public function create()
    {
        return view('admin.usuario_nuevo', [
            'cargos' => DB::table('job_position')->where('active', true)->orderBy('title')->get(),
            'tiposDoc' => DB::table('id_document_type')->whereIn('code', ['V', 'E'])->get(),
        ]);
    }

    public function store(Request $request)
    {
        // Antes de validar, para que Pedro@X y pedro@x cuenten como el mismo correo.
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $d = $request->validate([
            'first_name' => 'required|string|max:80',
            'last_name' => 'required|string|max:80',
            'id_doc_type_id' => 'required|exists:id_document_type,id',
            'id_doc_number' => ['required', 'string', 'max:12', Rule::unique('staff_user')->where('id_doc_type_id', $request->input('id_doc_type_id'))],
            'email' => 'required|email|max:150|unique:staff_user,email',
            'job_position_id' => ['required', Rule::exists('job_position', 'id')->where('active', true)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'required' => 'Falta el campo :attribute.',
            'email.unique' => 'Ya existe un usuario con ese correo.',
            'id_doc_number.unique' => 'Ya existe un usuario con esa cédula.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ], [
            'first_name' => 'nombres', 'last_name' => 'apellidos', 'id_doc_type_id' => 'tipo de cédula',
            'id_doc_number' => 'cédula', 'email' => 'correo', 'job_position_id' => 'cargo', 'password' => 'contraseña',
        ]);

        // Nace sin permisos: se le asignan en la ficha del usuario.
        $u = new StaffUser($d);
                $u->password_hash = $d['password'];
        $u->save();

        return redirect()->route('admin.usuarios.show', $u->id)->with('ok', 'Usuario creado. Ahora asígnele los permisos que necesite.');
    }

    public function show(Request $request, string $usuario)
    {
        $u = $this->buscar($usuario);

        return view('admin.usuario', [
            'u' => $u,
            'cargo' => $u->cargo(),
            'esYo' => $u->id === $request->user()->id,
            'modulos' => DB::table('app_module')->orderBy('id')->get(),
            'gruposModulos' => StaffUser::MODULOS,
            'permisos' => $u->permisosPorModulo(),
            'cambios' => $u->historialCambiosAcceso(),
        ]);
    }

    public function estado(Request $request, string $usuario)
    {
        $u = $this->buscar($usuario);
        $activar = $request->boolean('active');

        if (! $activar && $u->id === $request->user()->id) {
            return back()->withErrors(['active' => 'No puede desactivar su propia cuenta.']);
        }
        if (! $activar && $u->esUltimoAdministrador()) {
            return back()->withErrors(['active' => 'No se puede desactivar: es el único usuario que administra los accesos.']);
        }

        $u->forceFill(['active' => $activar] + ($activar ? ['failed_attempts' => 0, 'locked_until' => null] : []))->save();

        return back()->with('ok', $activar ? 'Usuario activado.' : 'Usuario desactivado. Ya no puede entrar al panel.');
    }

    public function permisos(Request $request, string $usuario)
    {
        $u = $this->buscar($usuario);
        if ($u->id === $request->user()->id) {
            return back()->withErrors(['permisos' => 'No puede cambiar sus propios permisos; pídaselo a otro administrador.']);
        }

        $u->actualizarPermisos($request->input('p', []), $request->user()->id);

        return back()->with('ok', 'Permisos actualizados. Rigen desde la próxima página que abra el usuario.');
    }

    private function buscar(string $id): StaffUser
    {
        abort_unless(\Illuminate\Support\Str::isUuid($id), 404);

        return StaffUser::withoutGlobalScopes()->findOrFail($id);
    }
}
