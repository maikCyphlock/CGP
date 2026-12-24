<?php

namespace Database\Seeders;

use App\Models\CaseFile;
use Illuminate\Database\Seeder;

class ExpedientesPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            'denuncia' => 'Denuncia',
            'queja' => 'Queja',
            'reclamo' => 'Reclamo',
            'peticion' => 'Petición',
            'sugerencia' => 'Sugerencia',
        ];

        $nombres = ['Carlos', 'María', 'José', 'Ana', 'Luis', 'Carmen', 'Pedro', 'Laura', 'Miguel', 'Elena'];
        $apellidos = ['Pérez', 'Rodríguez', 'González', 'Hernández', 'López', 'Martínez', 'García', 'Sánchez', 'Ramírez', 'Torres'];
        $parroquias = ['Acarigua', 'Payara', 'Pimpinela', 'Ramón Peraza'];
        $operadoras = ['0412', '0414', '0416', '0424', '0426'];
        $profesiones = ['Abogado(a)', 'Ingeniero(a)', 'Administrador(a)', 'Contador(a) Público', 'Docente', 'Ninguna / No aplica'];
        $nivelesEdu = ['Universitario', 'Técnico Superior Universitario (TSU)', 'Secundaria / Bachillerato', 'Postgrado'];
        $estadosCiviles = ['Soltero(a)', 'Casado(a)', 'Divorciado(a)', 'Viudo(a)'];

        $totalCreados = 0;

        foreach ($tipos as $tipoKey => $tipoNombre) {
            for ($i = 1; $i <= 10; $i++) {
                $idx = ($i - 1) % 10;
                $cedula = (string) (20000000 + ($totalCreados * 137) + $i);
                $nombre = $nombres[$idx];
                $apellido = $apellidos[($idx + $totalCreados) % 10];
                $parroquia = $parroquias[$i % count($parroquias)];
                $op = $operadoras[$i % count($operadoras)];
                $telNum = str_pad((string) (1000000 + ($totalCreados * 7919) % 8999999), 7, '0', STR_PAD_LEFT);

                $incluyeSenalado = in_array($tipoKey, ['denuncia', 'queja'], true);

                $datos = [
                    'tipo_tramite' => $tipoKey,
                    'es_consulta' => false,
                    'ciudadano' => [
                        'tipo_doc' => 'V',
                        'nro_doc' => $cedula,
                        'primer_nombre' => $nombre,
                        'segundo_nombre' => '',
                        'primer_apellido' => $apellido,
                        'segundo_apellido' => '',
                        'sexo' => $i % 2 === 0 ? 'F' : 'M',
                        'fecha_nac' => sprintf('%04d-%02d-%02d', 1975 + ($i * 2), ($i % 12) + 1, ($i % 28) + 1),
                        'lugar_nac' => "{$parroquia}, Páez, Portuguesa",
                        'estado_civil' => $estadosCiviles[$i % count($estadosCiviles)],
                        'nivel_educativo' => $nivelesEdu[$i % count($nivelesEdu)],
                        'profesion' => $profesiones[$i % count($profesiones)],
                        'ocupacion' => 'Comerciante',
                        'correo' => strtolower("{$nombre}.{$apellido}.{$tipoKey}{$i}@gmail.com"),
                        'telf_cel' => "{$op}-{$telNum}",
                        'telf_hab' => ($i % 2 === 0) ? "0255-{$telNum}" : null,
                        'telf_trab' => ($i % 3 === 0) ? "0255-{$telNum}" : null,
                        'direccion' => "Av. Libertador, Sector Centro, Casa N° {$i}, Parroquia {$parroquia}, Acarigua",
                        'parroquia' => $parroquia,
                        'municipio' => 'Páez',
                        'ciudad' => 'Acarigua',
                    ],
                    'senalados' => $incluyeSenalado ? [[
                        'tipo' => 'organo_ente',
                        'campos' => [
                            'oe-rif' => 'G-20000' . str_pad((string) ($i + 100), 4, '0', STR_PAD_LEFT) . '-1',
                            'oe-nombre' => "Dependencia Municipal {$i} - {$tipoNombre}",
                        ],
                    ]] : [],
                    'ubicacion_senalado' => $incluyeSenalado ? "Calle 30 con Av. 35, Acarigua, Municipio Páez" : null,
                    'narracion' => sprintf(
                        'Expediente de prueba #%d correspondiente al trámite de %s. El ciudadano %s %s expone los hechos ocurridos en la parroquia %s del municipio Páez, estado Portuguesa, solicitando la atención y revisión oportuna conforme a la normativa vigente de la Contraloría Municipal.',
                        $i,
                        $tipoNombre,
                        $nombre,
                        $apellido,
                        $parroquia
                    ),
                    'otra_instancia' => 'no',
                ];

                CaseFile::registrarDenuncia($datos, []);
                $totalCreados++;
            }
        }

        $this->command?->info("Se crearon {$totalCreados} expedientes de prueba (10 por cada tipo de trámite).");
    }
}
