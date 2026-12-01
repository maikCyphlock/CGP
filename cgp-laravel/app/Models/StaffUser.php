<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

    /** Actualiza los privilegios del usuario por módulo y registra la auditoría en una transacción. */
    public function actualizarPermisos(array $marcados, string $adminId): void
    {
        DB::transaction(function () use ($marcados, $adminId) {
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
                    $nuevo + ['granted_by' => $adminId, 'granted_at' => now()],
                );
                DB::table('access_audit_log')->insert([
                    'affected_user_id' => $this->id,
                    'module_id' => $m->id,
                    'admin_id' => $adminId,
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
            ->where('m.code', 'ACCESS')
            ->where('p.can_write', true)
            ->where('s.active', true)
            ->pluck('s.id');

        return $admins->contains($this->id) && $admins->count() === 1;
    }

    public function permisosPorModulo(): Collection
    {
        return DB::table('staff_privilege')->where('user_id', $this->id)->get()->keyBy('module_id');
    }

    public function historialCambiosAcceso(int $limite = 15): Collection
    {
        return DB::table('access_audit_log as a')
            ->join('app_module as m', 'm.id', '=', 'a.module_id')
            ->join('staff_user as s', 's.id', '=', 'a.admin_id')
            ->where('a.affected_user_id', $this->id)
            ->orderByDesc('a.logged_at')
            ->orderByDesc('a.id')
            ->limit($limite)
            ->get(['a.action', 'a.logged_at', 'a.after_state', 'm.name as modulo', DB::raw("s.first_name || ' ' || s.last_name as admin")]);
    }
}
