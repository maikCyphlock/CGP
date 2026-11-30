<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sincroniza la estructura organizativa de la Contraloría Municipal de Páez
     * registrando los cargos y funcionarios competentes en materia de control fiscal
     * y atención ciudadana (UAI, Despacho, DAC, Control Posterior, Potestad Investigativa, etc.)
     */
    public function up(): void
    {
        // 1. Asegurar unidades de derivación e instancias competentes
        $unidades = [
            ['code' => 'OAC', 'name' => 'Dirección de Atención al Ciudadano (DAC)'],
            ['code' => 'UAI', 'name' => 'Unidad de Auditoría Interna (UAI)'],
            ['code' => 'SUBSEQUENT_CONTROL', 'name' => 'Dirección de Control Posterior'],
            ['code' => 'INVESTIGATIVE_POWER', 'name' => 'Dirección de Potestad Investigativa'],
            ['code' => 'RESPONSIBILITIES', 'name' => 'Dirección de Determinación de Responsabilidades'],
            ['code' => 'LEGAL_SERVICES', 'name' => 'Dirección de Servicios Jurídicos'],
        ];

        foreach ($unidades as $u) {
            DB::table('referral_unit')->updateOrInsert(
                ['code' => $u['code']],
                ['name' => $u['name'], 'active' => true]
            );
        }

        // 2. Registrar cargos competentes en el catálogo de cargos (job_position)
        $cargos = [
            'Contralor del Municipio Páez' => 'Máxima autoridad jerárquica de la Contraloría Municipal de Páez',
            'Director(a) de Auditoría Interna' => 'Dirección de la Unidad de Auditoría Interna',
            'Director(a) de Control Posterior' => 'Dirección técnica de auditorías y exámenes posteriores',
            'Jefe de Actuaciones' => 'Jefatura operativa de actuaciones de Control Posterior',
            'Auditor(a) de Control Posterior' => 'Auditor fiscal de Control Posterior',
            'Director(a) de Potestad Investigativa' => 'Dirección encargada de sustanciación de expedientes de potestad investigativa',
            'Abogado(a) Adscrito(a)' => 'Abogado sustanciador en Potestad Investigativa',
            'Director(a) de Determinación de Responsabilidades' => 'Dirección de procedimientos para determinación de responsabilidades',
            'Director(a) de Atención al Ciudadano' => 'Dirección responsable de la OAC/DAC y recepción de denuncias',
            'Promotor(a) de Atención al Ciudadano' => 'Promotor de participación y atención de usuarios en la DAC',
            'Analista de Atención al Ciudadano' => 'Analista de admisibilidad y tramitación en la DAC',
            'Director(a) de Servicios Jurídicos' => 'Dirección asesora legal de la Contraloría',
        ];

        foreach ($cargos as $title => $desc) {
            DB::table('job_position')->updateOrInsert(
                ['title' => $title],
                ['description' => $desc, 'active' => true, 'updated_at' => now()]
            );
        }

        // 3. Obtener IDs de referencia
        $oacId = DB::table('referral_unit')->where('code', 'OAC')->value('id');
        $uaiId = DB::table('referral_unit')->where('code', 'UAI')->value('id');
        $cpId  = DB::table('referral_unit')->where('code', 'SUBSEQUENT_CONTROL')->value('id');
        $piId  = DB::table('referral_unit')->where('code', 'INVESTIGATIVE_POWER')->value('id');
        $drId  = DB::table('referral_unit')->where('code', 'RESPONSIBILITIES')->value('id');
        $sjId  = DB::table('referral_unit')->where('code', 'LEGAL_SERVICES')->value('id');

        // Desactivar registros genéricos temporales antiguos (los que decían "Por designar" o genéricos sin nombre)
        DB::table('funcionarios')
            ->where('nombre_completo', 'ilike', '%por designar%')
            ->orWhere('nombre_completo', 'ilike', '%responsable de%')
            ->update(['activo' => false]);

        // 4. Registrar funcionarios reales del organigrama con competencia sustantiva
        $personalOrganigrama = [
            [
                'area_direccion'  => 'Despacho del Contralor(a) Municipal',
                'cargo'           => 'Contralor del Municipio Páez',
                'figura'          => 'Contralor(a) Municipal',
                'nombre_completo' => 'Leonel Lucena',
                'referral_unit_id'=> null,
            ],
            [
                'area_direccion'  => 'Unidad de Auditoría Interna (UAI)',
                'cargo'           => 'Director(a) de Auditoría Interna',
                'figura'          => 'Director(a) de Auditoría Interna',
                'nombre_completo' => 'Merys Tovar',
                'referral_unit_id'=> $uaiId,
            ],
            [
                'area_direccion'  => 'Dirección de Servicios Jurídicos',
                'cargo'           => 'Director(a) de Servicios Jurídicos',
                'figura'          => 'Director(a) de Servicios Jurídicos',
                'nombre_completo' => 'Esther Jiménez',
                'referral_unit_id'=> $sjId,
            ],
            [
                'area_direccion'  => 'Dirección de Atención al Ciudadano (DAC)',
                'cargo'           => 'Director(a) de Atención al Ciudadano',
                'figura'          => 'Director(a) de la Dirección de Atención al Ciudadano (DAC)',
                'nombre_completo' => 'Juan Romero',
                'referral_unit_id'=> $oacId,
            ],
            [
                'area_direccion'  => 'Dirección de Atención al Ciudadano (DAC)',
                'cargo'           => 'Promotor(a) de Atención al Ciudadano',
                'figura'          => 'Promotor(a) de Atención al Ciudadano',
                'nombre_completo' => 'Maribel Chirinos',
                'referral_unit_id'=> $oacId,
            ],
            [
                'area_direccion'  => 'Dirección de Atención al Ciudadano (DAC)',
                'cargo'           => 'Promotor(a) de Atención al Ciudadano',
                'figura'          => 'Promotor(a) de Atención al Ciudadano',
                'nombre_completo' => 'Juan Aranguren',
                'referral_unit_id'=> $oacId,
            ],
            [
                'area_direccion'  => 'Dirección de Control Posterior',
                'cargo'           => 'Director(a) de Control Posterior',
                'figura'          => 'Director(a) de Control Posterior',
                'nombre_completo' => 'Yanni Leal',
                'referral_unit_id'=> $cpId,
            ],
            [
                'area_direccion'  => 'Dirección de Control Posterior',
                'cargo'           => 'Jefe de Actuaciones',
                'figura'          => 'Jefe de Actuaciones',
                'nombre_completo' => 'Lusbely Verde',
                'referral_unit_id'=> $cpId,
            ],
            [
                'area_direccion'  => 'Dirección de Control Posterior',
                'cargo'           => 'Auditor(a) de Control Posterior',
                'figura'          => 'Auditor(a) de Control Posterior',
                'nombre_completo' => 'Diana Gutiérrez',
                'referral_unit_id'=> $cpId,
            ],
            [
                'area_direccion'  => 'Dirección de Control Posterior',
                'cargo'           => 'Auditor(a) de Control Posterior',
                'figura'          => 'Auditor(a) de Control Posterior',
                'nombre_completo' => 'Dierésis Aldana',
                'referral_unit_id'=> $cpId,
            ],
            [
                'area_direccion'  => 'Dirección de Control Posterior',
                'cargo'           => 'Auditor(a) de Control Posterior',
                'figura'          => 'Auditor(a) de Control Posterior',
                'nombre_completo' => 'José Ramirez',
                'referral_unit_id'=> $cpId,
            ],
            [
                'area_direccion'  => 'Dirección de Control Posterior',
                'cargo'           => 'Auditor(a) de Control Posterior',
                'figura'          => 'Auditor(a) de Control Posterior',
                'nombre_completo' => 'Darlin Alvarado',
                'referral_unit_id'=> $cpId,
            ],
            [
                'area_direccion'  => 'Dirección de Potestad Investigativa',
                'cargo'           => 'Director(a) de Potestad Investigativa',
                'figura'          => 'Director(a) de Potestad Investigativa',
                'nombre_completo' => 'Juan Tejea',
                'referral_unit_id'=> $piId,
            ],
            [
                'area_direccion'  => 'Dirección de Determinación de Responsabilidades',
                'cargo'           => 'Director(a) de Determinación de Responsabilidades',
                'figura'          => 'Director(a) de Determinación de Responsabilidades',
                'nombre_completo' => 'Gustavo Montes',
                'referral_unit_id'=> $drId,
            ],
        ];

        foreach ($personalOrganigrama as $p) {
            $jpId = DB::table('job_position')->where('title', $p['cargo'])->value('id');

            DB::table('funcionarios')->updateOrInsert(
                [
                    'area_direccion'  => $p['area_direccion'],
                    'cargo'           => $p['cargo'],
                    'nombre_completo' => $p['nombre_completo'],
                ],
                [
                    'figura'          => $p['figura'],
                    'referral_unit_id'=> $p['referral_unit_id'],
                    'job_position_id' => $jpId,
                    'activo'          => true,
                    'updated_at'      => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        // Revertir si fuese necesario
    }
};
