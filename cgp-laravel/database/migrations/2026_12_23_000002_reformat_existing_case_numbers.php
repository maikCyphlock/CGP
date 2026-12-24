<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::transaction(function () {
                // Paso 1: Asignar códigos temporales únicos (<= 20 chars) para evitar colisiones de índice UNIQUE.
                DB::unprepared(<<<'SQL'
                    WITH ordenados AS (
                        SELECT id, ROW_NUMBER() OVER (ORDER BY created_at ASC, id ASC) AS rn
                        FROM case_file
                    )
                    UPDATE case_file cf
                    SET case_number = 'TMP-' || LPAD(o.rn::TEXT, 12, '0'),
                        tracking_code = 'TMP-' || LPAD(o.rn::TEXT, 12, '0')
                    FROM ordenados o
                    WHERE cf.id = o.id;

                    -- Paso 2: Calcular el correlativo anual por tipo y el correlativo global anual.
                    WITH recalculados AS (
                        SELECT
                            cf.id,
                            'CMP-DAC-' ||
                            (CASE ct.code
                                WHEN 'COMPLAINT'  THEN 'D'
                                WHEN 'GRIEVANCE'  THEN 'Q'
                                WHEN 'CLAIM'      THEN 'R'
                                WHEN 'PETITION'   THEN 'P'
                                WHEN 'SUGGESTION' THEN 'S'
                                ELSE 'D'
                            END) || '-' ||
                            LPAD((ROW_NUMBER() OVER (
                                PARTITION BY EXTRACT(YEAR FROM cf.created_at)::SMALLINT, cf.claim_type_id
                                ORDER BY cf.created_at ASC, cf.id ASC
                            ))::TEXT, 2, '0') || '-' ||
                            RIGHT(EXTRACT(YEAR FROM cf.created_at)::TEXT, 2) || '-' ||
                            LPAD((ROW_NUMBER() OVER (
                                PARTITION BY EXTRACT(YEAR FROM cf.created_at)::SMALLINT
                                ORDER BY cf.created_at ASC, cf.id ASC
                            ))::TEXT, 3, '0') AS nuevo_codigo
                        FROM case_file cf
                        JOIN claim_type ct ON ct.id = cf.claim_type_id
                    )
                    UPDATE case_file cf
                    SET case_number = r.nuevo_codigo,
                        tracking_code = r.nuevo_codigo
                    FROM recalculados r
                    WHERE cf.id = r.id;

                    -- Paso 3: Resincronizar las tablas de secuencias anuales.
                    INSERT INTO annual_sequence (year, last_number)
                    SELECT EXTRACT(YEAR FROM created_at)::SMALLINT AS yr,
                           COUNT(*)::INT AS total
                    FROM case_file
                    GROUP BY EXTRACT(YEAR FROM created_at)::SMALLINT
                    ON CONFLICT (year) DO UPDATE
                        SET last_number = EXCLUDED.last_number;

                    INSERT INTO annual_claim_type_sequence (year, claim_type_id, last_number)
                    SELECT EXTRACT(YEAR FROM created_at)::SMALLINT AS yr,
                           claim_type_id,
                           COUNT(*)::INT AS total
                    FROM case_file
                    GROUP BY EXTRACT(YEAR FROM created_at)::SMALLINT, claim_type_id
                    ON CONFLICT (year, claim_type_id) DO UPDATE
                        SET last_number = EXCLUDED.last_number;
                SQL);
            });

            return;
        }

        // Respaldo para SQLite / MySQL
        DB::transaction(function () {
            $tipos = DB::table('claim_type')->pluck('code', 'id');
            $casos = DB::table('case_file')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get(['id', 'claim_type_id', 'created_at']);

            foreach ($casos as $idx => $caso) {
                $tmp = sprintf('TMP-%012d', $idx + 1);
                DB::table('case_file')->where('id', $caso->id)->update([
                    'case_number' => $tmp,
                    'tracking_code' => $tmp,
                ]);
            }

            $contGlobal = [];
            $contTipo = [];

            foreach ($casos as $caso) {
                $anio = date('Y', strtotime((string) $caso->created_at));
                $yy = substr($anio, -2);
                $code = $tipos[$caso->claim_type_id] ?? 'COMPLAINT';
                $letra = match ($code) {
                    'GRIEVANCE' => 'Q',
                    'CLAIM' => 'R',
                    'PETITION' => 'P',
                    'SUGGESTION' => 'S',
                    default => 'D',
                };

                $contGlobal[$anio] = ($contGlobal[$anio] ?? 0) + 1;
                $contTipo[$anio][$caso->claim_type_id] = ($contTipo[$anio][$caso->claim_type_id] ?? 0) + 1;

                $nuevo = sprintf(
                    'CMP-DAC-%s-%02d-%s-%03d',
                    $letra,
                    $contTipo[$anio][$caso->claim_type_id],
                    $yy,
                    $contGlobal[$anio]
                );

                DB::table('case_file')->where('id', $caso->id)->update([
                    'case_number' => $nuevo,
                    'tracking_code' => $nuevo,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Los códigos reformateados se conservan para mantener la consistencia referencial.
    }
};
