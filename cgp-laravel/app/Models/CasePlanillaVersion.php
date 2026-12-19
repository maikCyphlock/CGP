<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CasePlanillaVersion extends Model
{
    protected $table = 'case_planilla_versiones';

    protected $fillable = [
        'case_file_id',
        'version_number',
        'es_vigente',
        'pdf_path',
        'pdf_name',
        'snapshot_datos',
        'campos_completados',
        'observacion',
        'created_by',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'es_vigente' => 'boolean',
        'snapshot_datos' => 'array',
        'campos_completados' => 'array',
    ];

    public function caseFile()
    {
        return $this->belongsTo(CaseFile::class, 'case_file_id');
    }

    public function creador()
    {
        return $this->belongsTo(StaffUser::class, 'created_by')->withoutGlobalScopes();
    }
}
