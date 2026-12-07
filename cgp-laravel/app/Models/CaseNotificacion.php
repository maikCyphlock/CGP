<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CaseNotificacion extends Model
{
    use HasUuids;

    protected $table = 'case_citizen_response';

    protected $fillable = [
        'case_file_id',
        'user_id',
        'remision_id',
        'response_type',
        'response_date',
        'is_competencia',
        'referred_entity',
        'legal_basis',
        'office_circular',
        'subsanation_days',
        'viabilidad_result',
        'informed_max_authority',
        'response_text',
        'issued_by_name',
        'issued_by_cargo',
    ];

    protected $casts = [
        'response_date' => 'date',
        'subsanation_days' => 'integer',
        'informed_max_authority' => 'boolean',
    ];

    public function caseFile()
    {
        return $this->belongsTo(CaseFile::class, 'case_file_id');
    }

    public function remision()
    {
        return $this->belongsTo(CaseRemision::class, 'remision_id');
    }

    public function usuario()
    {
        return $this->belongsTo(StaffUser::class, 'user_id')->withoutGlobalScopes();
    }

    /** Registra una notificación formal al ciudadano y la bitácora del expediente en una transacción. */
    public static function registrarParaExpediente(CaseFile $expediente, array $d, StaffUser $user): void
    {
        DB::transaction(function () use ($expediente, $d, $user) {
            $e = CaseFile::whereKey($expediente->id)->lockForUpdate()->firstOrFail();

            self::create([
                'case_file_id' => $e->id,
                'user_id' => $user->id,
                'remision_id' => $d['remision_id'] ?? null,
                'response_type' => $d['response_type'],
                'response_date' => $d['response_date'],
                'is_competencia' => $d['is_competencia'] ?? null,
                'referred_entity' => $d['referred_entity'] ?? null,
                'legal_basis' => $d['legal_basis'] ?? null,
                'office_circular' => $d['office_circular'] ?? null,
                'subsanation_days' => $d['subsanation_days'] ?? null,
                'viabilidad_result' => $d['viabilidad_result'] ?? null,
                'informed_max_authority' => ! empty($d['informed_max_authority']),
                'response_text' => $d['response_text'],
                'issued_by_name' => $d['issued_by_name'],
                'issued_by_cargo' => $d['issued_by_cargo'],
            ]);

            $e->registrarAccion($user->id, 'CITIZEN_RESPONSE', [
                'accion' => 'CITIZEN_RESPONSE',
                'tipo_accion' => 'Notificación formal al ciudadano emitida',
                'caso' => $e->case_number,
                'tipo_respuesta' => $d['response_type'],
                'ente_remitido' => $d['referred_entity'] ?? null,
                'firmante' => $d['issued_by_name'].' — '.$d['issued_by_cargo'],
                'nota' => $d['response_text'],
            ]);
        });
    }
}
