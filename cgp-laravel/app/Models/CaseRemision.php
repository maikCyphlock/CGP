<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CaseRemision extends Model
{
    use HasUuids;

    protected $table = 'case_remisiones';

    protected $fillable = [
        'case_file_id',
        'user_id',
        'ambito_competencia',
        'ente_destino',
        'unidad_interna',
        'ente_externo',
        'referral_unit_id',
        'numero_oficio',
        'fecha_remision',
        'oficio_url',
        'fundamento_juridico',
        'recaudos',
        'ciudadano_notificado',
        'fecha_notificacion_previa',
        'referencia_notificacion',
        'observacion',
    ];

    protected $casts = [
        'recaudos' => 'array',
        'fecha_remision' => 'date',
        'ciudadano_notificado' => 'boolean',
        'fecha_notificacion_previa' => 'date',
    ];

    public function caseFile()
    {
        return $this->belongsTo(CaseFile::class, 'case_file_id');
    }

    public function usuario()
    {
        return $this->belongsTo(StaffUser::class, 'user_id')->withoutGlobalScopes();
    }

    public function notificaciones()
    {
        return $this->hasMany(CaseNotificacion::class, 'remision_id');
    }

    /** Registra una remisión/derivación formal, actualiza el expediente y su historial en una transacción. */
    public static function registrarParaExpediente(CaseFile $expediente, array $d, StaffUser $user): void
    {
        DB::transaction(function () use ($expediente, $d, $user) {
            $e = CaseFile::whereKey($expediente->id)->lockForUpdate()->firstOrFail();

            $destType = $d['deriv_dest_type'];
            $unidadInterna = in_array($destType, ['Contraloría del Municipio Páez', 'Unidad de Auditoría Interna'], true)
                ? ($d['deriv_unit'] ?? null)
                : null;
            $enteExterno = $destType === 'Órgano o ente con competencia'
                ? ($d['deriv_external_entity'] ?? null)
                : null;

            $refUnitId = $unidadInterna
                ? DB::table('referral_unit')->where('name', $unidadInterna)->value('id')
                : null;

            $ciudadanoNotificado = ! empty($d['deriv_citizen_notified']);
            $fechaNotifPrevia = $ciudadanoNotificado
                ? ($d['deriv_citizen_notified_at'] ?? now()->toDateString())
                : null;

            self::create([
                'case_file_id' => $e->id,
                'user_id' => $user->id,
                'ambito_competencia' => $d['deriv_scope'],
                'ente_destino' => $destType,
                'unidad_interna' => $unidadInterna,
                'ente_externo' => $enteExterno,
                'referral_unit_id' => $refUnitId,
                'numero_oficio' => $d['deriv_office_number'] ?? null,
                'fecha_remision' => $d['deriv_office_date'] ?? null,
                'oficio_url' => $d['deriv_letter_url'] ?? null,
                'fundamento_juridico' => $d['deriv_fundamento'] ?? null,
                'recaudos' => $d['deriv_recaudos'] ?? [],
                'ciudadano_notificado' => $ciudadanoNotificado,
                'fecha_notificacion_previa' => $fechaNotifPrevia,
                'referencia_notificacion' => $ciudadanoNotificado ? ($d['deriv_citizen_notified_ref'] ?? null) : null,
                'observacion' => $d['nota'],
            ]);

            $cambios = [
                'deriv_scope' => $d['deriv_scope'],
                'deriv_dest_type' => $destType,
                'deriv_unit' => $unidadInterna,
                'deriv_external_entity' => $enteExterno,
                'deriv_office_number' => $d['deriv_office_number'] ?? null,
                'deriv_office_date' => $d['deriv_office_date'] ?? null,
                'deriv_letter_url' => $d['deriv_letter_url'] ?? null,
                'deriv_fundamento' => $d['deriv_fundamento'] ?? null,
                'deriv_recaudos' => $d['deriv_recaudos'] ?? [],
                'deriv_citizen_notified' => $ciudadanoNotificado,
                'deriv_citizen_notified_at' => $fechaNotifPrevia,
                'deriv_citizen_notified_ref' => $ciudadanoNotificado ? ($d['deriv_citizen_notified_ref'] ?? null) : null,
                'referred_at' => now(),
                'referred_by' => $user->id,
            ];

            if ($refUnitId) {
                $cambios['referral_unit_id'] = $refUnitId;
                $cambios['assigned_unit_id'] = $refUnitId;
            }
            if (! empty($d['deriv_letter_url'])) {
                $cambios['referral_letter_url'] = $d['deriv_letter_url'];
            }

            $statusReferred = DB::table('case_status')->where('code', 'REFERRED')->first();
            $currentStatus = DB::table('case_status')->where('id', $e->status_id)->first();
            $cambioEstado = $statusReferred && $currentStatus && ! $currentStatus->is_terminal && $currentStatus->id !== $statusReferred->id;
            if ($cambioEstado) {
                $cambios['status_id'] = $statusReferred->id;
            }

            $e->update($cambios);

            if ($cambioEstado) {
                $logId = DB::table('case_status_log')
                    ->where('case_file_id', $e->id)
                    ->where('new_status', $statusReferred->id)
                    ->max('id');
                if ($logId) {
                    DB::table('case_status_log')->where('id', $logId)->update(['changed_by' => $user->id]);
                }
            }

            $destinoTexto = $unidadInterna ?: ($enteExterno ?: $destType);

            $e->registrarAccion($user->id, 'DERIVATION', [
                'accion' => 'DERIVATION',
                'tipo_accion' => 'Remisión / derivación formal registrada',
                'caso' => $e->case_number,
                'ambito' => $d['deriv_scope'],
                'tipo_destino' => $destType,
                'unidad' => $destinoTexto,
                'nro_oficio' => $d['deriv_office_number'] ?? null,
                'oficio' => $d['deriv_letter_url'] ?? null,
                'nota' => $d['nota'],
            ]);
        });
    }
}
