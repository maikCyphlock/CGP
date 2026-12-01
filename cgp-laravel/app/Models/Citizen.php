<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Citizen extends Model
{
    use HasFactory;

    protected $table = 'citizen';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'id_doc_type_id',
        'id_doc_number',
        'first_name',
        'last_name',
        'sex',
        'birth_date',
        'email',
        'mobile_phone',
        'address',
        'parish',
        'municipality',
        'city',
        'contact_data',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'contact_data' => 'array',
    ];

    public function caseFiles()
    {
        return $this->hasMany(CaseFile::class, 'citizen_id');
    }

    /** Crea o actualiza los datos de un ciudadano a partir del formulario de denuncia. */
    public static function guardarDesdeDenuncia(
        int $docTypeId,
        string $docNumber,
        array $c,
        ?float $lat = null,
        ?float $lng = null,
        ?self $existente = null
    ): self {
        $citizen = ($existente ?? new self([
            'id_doc_type_id' => $docTypeId,
            'id_doc_number' => $docNumber,
        ]))->fill([
            'first_name' => trim($c['primer_nombre'].' '.($c['segundo_nombre'] ?? '')),
            'last_name' => trim($c['primer_apellido'].' '.($c['segundo_apellido'] ?? '')),
            'sex' => $c['sexo'],
            'birth_date' => $c['fecha_nac'] ?? null,
            'email' => $c['correo'],
            'mobile_phone' => ($c['telf_cel'] ?? null) ?: null,
            'address' => $c['direccion'],
            'parish' => $c['parroquia'] ?? null,
            'municipality' => ($c['municipio'] ?? null) ?: 'Páez',
            'city' => $c['ciudad'] ?? null,
            'contact_data' => array_filter([
                'home_phone' => $c['telf_hab'] ?? null,
                'work_phone' => $c['telf_trab'] ?? null,
                'birth_place' => $c['lugar_nac'] ?? null,
                'marital_status' => $c['estado_civil'] ?? null,
                'education_level' => $c['nivel_educativo'] ?? null,
                'profession' => $c['profesion'] ?? null,
                'occupation' => $c['ocupacion'] ?? null,
                'lat' => $lat,
                'lng' => $lng,
            ], fn ($v) => $v !== null && $v !== ''),
        ]);

        $citizen->id ??= (string) Str::uuid();
        $citizen->save();

        return $citizen;
    }
}
