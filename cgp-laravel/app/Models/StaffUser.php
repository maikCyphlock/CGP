<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffUser extends Authenticatable
{
    use HasUuids;

    protected $table = 'staff_user';

    protected $fillable = [
        'job_position_id', 'id_doc_type_id', 'id_doc_number', 'first_name', 'last_name',
        'email', 'password_hash', 'active', 'failed_attempts', 'locked_until', 'last_login',
    ];

    protected $hidden = ['password_hash'];

    private ?Collection $privilegios = null;

    protected $casts = [
        'password_hash' => 'hashed',
        'active' => 'boolean',
        'locked_until' => 'datetime',
        'last_login' => 'datetime',
    ];

    // Un usuario desactivado no puede entrar y pierde la sesión que tuviera abierta.
    protected static function booted(): void
    {
        static::addGlobalScope('activo', fn ($q) => $q->where('active', true));
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    // staff_user no tiene columna remember_token.
    public function getRememberTokenName(): string
    {
        return '';
    }

    /** ¿Tiene permiso `read|write|delete` sobre el módulo (código de app_module)? */
    public function puede(string $modulo, string $accion = 'read'): bool
    {
        $this->privilegios ??= DB::table('staff_privilege as p')
            ->join('app_module as m', 'm.id', '=', 'p.module_id')
            ->where('p.user_id', $this->id)
            ->get(['m.code', 'p.can_read', 'p.can_write', 'p.can_delete'])
            ->keyBy('code');

        return (bool) ($this->privilegios[$modulo]->{"can_$accion"} ?? false);
    }

    /** Módulos del sistema (cada uno con su URL) y los privilegios que dan entrada a ellos. */
    const MODULOS = [
        'oac' => ['CASES', 'CLASSIFY', 'CATALOGS', 'REPORTS'],
        'admin' => ['USERS', 'ACCESS', 'STATS', 'CMS'],
    ];

    /** ¿Puede entrar al módulo `oac` o `admin`? Basta con leer alguna de sus secciones. */
    public function accede(string $modulo): bool
    {
        foreach (self::MODULOS[$modulo] as $codigo) {
            if ($this->puede($codigo)) {
                return true;
            }
        }

        return false;
    }

    public function getNombreAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function cargo(): ?string
    {
        return DB::table('job_position')->where('id', $this->job_position_id)->value('title');
    }

    public static function listarConCargo(): Collection
    {
        return static::withoutGlobalScopes()
            ->join('job_position as j', 'j.id', '=', 'staff_user.job_position_id')
            ->orderByDesc('staff_user.active')
            ->orderBy('staff_user.first_name')
            ->get(['staff_user.*', 'j.title as cargo']);
    }

    public static function cargosActivos(): Collection
    {
        return DB::table('job_position')->where('active', true)->orderBy('title')->get();
    }

    public static function tiposDocumentoBasicos(): Collection
    {
        return DB::table('id_document_type')->whereIn('code', ['V', 'E'])->get();
    }

    public static function buscarInclusoInactivo(string $id): self
    {
        abort_unless(Str::isUuid($id), 404);

        return static::withoutGlobalScopes()->findOrFail($id);
    }

    /** Datos completos para la ficha de usuario y permisos en el panel admin. */
    public function datosFicha(self $actual): array
    {
        return [
            'u' => $this,
            'cargo' => $this->cargo(),
            'esYo' => $this->id === $actual->id,
            'modulos' => DB::table('app_module')->orderBy('id')->get(),
            'permisos' => DB::table('staff_privilege')->where('user_id', $this->id)->get()->keyBy('module_id'),
            'cambios' => DB::table('access_audit_log as a')
                ->join('app_module as m', 'm.id', '=', 'a.module_id')
                ->join('staff_user as s', 's.id', '=', 'a.admin_id')
                ->where('a.affected_user_id', $this->id)
                ->orderByDesc('a.logged_at')->orderByDesc('a.id')->limit(15)
                ->get([
                    'a.action',
                    'a.logged_at',
                    'a.after_state',
                    'm.name as modulo',
                    DB::raw("s.first_name || ' ' || s.last_name as admin"),
                ]),
        ];
    }

    /**
     * Activa o desactiva la cuenta validando que no sea la propia ni el último administrador.
     *
     * @return array{ok: bool, mensaje: string}
     */
    public function cambiarEstado(bool $activar, self $actual): array
    {
        if (! $activar && $this->id === $actual->id) {
            return ['ok' => false, 'mensaje' => 'No puede desactivar su propia cuenta.'];
        }
        if (! $activar && $this->esUltimoAdministrador()) {
            return ['ok' => false, 'mensaje' => 'No se puede desactivar: es el único usuario que administra los accesos.'];
        }

        $this->forceFill(['active' => $activar] + ($activar ? ['failed_attempts' => 0, 'locked_until' => null] : []))->save();

        return [
            'ok' => true,
            'mensaje' => $activar ? 'Usuario activado.' : 'Usuario desactivado. Ya no puede entrar al panel.',
        ];
    }

    /** Actualiza los privilegios del usuario y registra los cambios en access_audit_log dentro de una transacción. */
    public function actualizarPermisos(array $marcados, self $admin): void
    {
        DB::transaction(function () use ($marcados, $admin) {
            foreach (DB::table('app_module')->get() as $m) {
                $m_ = $marcados[$m->id] ?? [];
                $escribir = ! empty($m_['write']) || ! empty($m_['delete']);
                // Un permiso mayor implica los menores: borrar ⊂ escribir ⊂ leer.
                $nuevo = [
                    'can_read' => $escribir || ! empty($m_['read']),
                    'can_write' => $escribir,
                    'can_delete' => ! empty($m_['delete']),
                ];

                $antes = DB::table('staff_privilege')->where('user_id', $this->id)->where('module_id', $m->id)->first();
                $antesFlags = $antes ? ['can_read' => $antes->can_read, 'can_write' => $antes->can_write, 'can_delete' => $antes->can_delete] : null;
                if (($antesFlags ?? ['can_read' => false, 'can_write' => false, 'can_delete' => false]) == $nuevo) {
                    continue;
                }

                DB::table('staff_privilege')->updateOrInsert(
                    ['user_id' => $this->id, 'module_id' => $m->id],
                    $nuevo + ['granted_by' => $admin->id, 'granted_at' => now()],
                );
                DB::table('access_audit_log')->insert([
                    'affected_user_id' => $this->id,
                    'module_id' => $m->id,
                    'admin_id' => $admin->id,
                    'action' => ! $antes ? 'GRANT' : (in_array(true, $nuevo, true) ? 'MODIFY' : 'REVOKE'),
                    'before_state' => $antesFlags ? json_encode($antesFlags) : null,
                    'after_state' => json_encode($nuevo),
                ]);
            }
        });
    }

    /** ¿Es el único usuario activo que puede administrar accesos? Evita dejar el sistema sin administrador. */
    public function esUltimoAdministrador(): bool
    {
        $admins = DB::table('staff_privilege as p')
            ->join('app_module as m', 'm.id', '=', 'p.module_id')
            ->join('staff_user as s', 's.id', '=', 'p.user_id')
            ->where('m.code', 'ACCESS')->where('p.can_write', true)->where('s.active', true)
            ->pluck('s.id');

        return $admins->contains($this->id) && $admins->count() === 1;
    }
}
