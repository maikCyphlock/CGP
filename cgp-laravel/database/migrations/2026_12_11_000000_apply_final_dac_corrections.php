<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Asegurar los 6 estados del flujo DAC
        $estados = [
            'RECEIVED'    => ['name' => 'Recibido',       'sort_order' => 1, 'is_terminal' => false],
            'PROCESSING'  => ['name' => 'En tramitación', 'sort_order' => 2, 'is_terminal' => false],
            'VALUATION'   => ['name' => 'En valoración',  'sort_order' => 3, 'is_terminal' => false],
            'REMITTED'    => ['name' => 'Remitido',       'sort_order' => 4, 'is_terminal' => false],
            'DERIVED'     => ['name' => 'Derivado',       'sort_order' => 5, 'is_terminal' => false],
            'INVALIDATED' => ['name' => 'Improcedente',   'sort_order' => 6, 'is_terminal' => true],
        ];

        foreach ($estados as $code => $meta) {
            $exists = DB::table('case_status')->where('code', $code)->exists();
            if ($exists) {
                DB::table('case_status')->where('code', $code)->update($meta);
            } else {
                DB::table('case_status')->insert(array_merge(['code' => $code], $meta));
            }
        }

        // Migrar expedientes en estados anteriores hacia los 6 estados vigentes
        $ids = DB::table('case_status')->pluck('id', 'code');
        $mapeo = [
            'IN_REVIEW'   => 'PROCESSING',
            'PROCESSED'   => 'PROCESSING',
            'SUBSANATION' => 'PROCESSING',
            'REFERRED'    => 'REMITTED',
            'ARCHIVED'    => 'INVALIDATED',
        ];
        foreach ($mapeo as $viejo => $nuevo) {
            if (isset($ids[$viejo], $ids[$nuevo])) {
                DB::table('case_file')->where('status_id', $ids[$viejo])->update(['status_id' => $ids[$nuevo]]);
                DB::table('case_status_log')->where('previous_status', $ids[$viejo])->update(['previous_status' => $ids[$nuevo]]);
                DB::table('case_status_log')->where('new_status', $ids[$viejo])->update(['new_status' => $ids[$nuevo]]);
                DB::table('case_status')->where('id', $ids[$viejo])->delete();
            }
        }

        // 2. Nuevas columnas en case_file (case_number VARCHAR(20) ya soporta CMP-DAC-D-01-26-001 = 19 chars)
        Schema::table('case_file', function (Blueprint $table) {
            if (! Schema::hasColumn('case_file', 'data_confirmation_identity_valid')) {
                $table->boolean('data_confirmation_identity_valid')->default(false);
            }
            if (! Schema::hasColumn('case_file', 'data_confirmation_evidences')) {
                $table->json('data_confirmation_evidences')->nullable();
            }
            if (! Schema::hasColumn('case_file', 'data_confirmation_other')) {
                $table->text('data_confirmation_other')->nullable();
            }
            if (! Schema::hasColumn('case_file', 'data_confirmed_by')) {
                $table->uuid('data_confirmed_by')->nullable();
            }
            if (! Schema::hasColumn('case_file', 'valuation_report_path')) {
                $table->string('valuation_report_path', 255)->nullable();
            }
            if (! Schema::hasColumn('case_file', 'valuation_report_name')) {
                $table->string('valuation_report_name', 255)->nullable();
            }
            if (! Schema::hasColumn('case_file', 'valuation_report_generated_at')) {
                $table->timestamp('valuation_report_generated_at')->nullable();
            }
            if (! Schema::hasColumn('case_file', 'improcedencia_otro_motivo')) {
                $table->text('improcedencia_otro_motivo')->nullable();
            }
            if (! Schema::hasColumn('case_file', 'expired_notified_at')) {
                $table->timestamp('expired_notified_at')->nullable();
            }
        });

        // 3. Actualizar trigger de numeración al formato del manual: CMP-DAC-{D|Q|R|P}-01-{AA}-{CCC}
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION fn_generate_case_number()
                RETURNS TRIGGER LANGUAGE plpgsql AS $$
                DECLARE
                    v_year      SMALLINT := EXTRACT(YEAR FROM now())::SMALLINT;
                    v_yy        TEXT := RIGHT(EXTRACT(YEAR FROM now())::TEXT, 2);
                    v_seq       INT;
                    v_tipo_code TEXT;
                    v_letra     TEXT := 'D';
                BEGIN
                    SELECT code INTO v_tipo_code FROM claim_type WHERE id = NEW.claim_type_id;
                    v_letra := CASE v_tipo_code
                        WHEN 'COMPLAINT'  THEN 'D'
                        WHEN 'GRIEVANCE'  THEN 'Q'
                        WHEN 'CLAIM'      THEN 'R'
                        WHEN 'PETITION'   THEN 'P'
                        WHEN 'SUGGESTION' THEN 'S'
                        ELSE 'D'
                    END;

                    INSERT INTO annual_sequence (year, last_number) VALUES (v_year, 1)
                    ON CONFLICT (year) DO UPDATE
                        SET last_number = annual_sequence.last_number + 1
                    RETURNING last_number INTO v_seq;

                    NEW.case_number := 'CMP-DAC-' || v_letra || '-01-' || v_yy || '-' || LPAD(v_seq::TEXT, 3, '0');
                    NEW.tracking_code := NEW.case_number;
                    RETURN NEW;
                END;
                $$;
            SQL);
        }

        // 4. Actualizar mensajes_estado si la tabla existe
        if (Schema::hasTable('mensajes_estado')) {
            foreach (\App\Support\DacEstados::MENSAJES_POR_DEFECTO as $codigo => $info) {
                $existe = DB::table('mensajes_estado')->where('estado_codigo', $codigo)->exists();
                if ($existe) {
                    DB::table('mensajes_estado')->where('estado_codigo', $codigo)->update([
                        'titulo' => $info['titulo'],
                        'mensaje' => $info['mensaje'],
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('mensajes_estado')->insert([
                        'estado_codigo' => $codigo,
                        'titulo' => $info['titulo'],
                        'mensaje' => $info['mensaje'],
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            DB::table('mensajes_estado')->whereIn('estado_codigo', ['SUBSANATION', 'REFERRED', 'ARCHIVED'])->delete();
        }

        // 5. Eliminar evidencia "WRITTEN_TESTIMONY" del catálogo si no está referenciada, o desactivarla
        if (Schema::hasTable('physical_doc_type')) {
            $wtId = DB::table('physical_doc_type')->where('code', 'WRITTEN_TESTIMONY')->value('id');
            if ($wtId && ! DB::table('case_physical_doc')->where('physical_doc_type_id', $wtId)->exists()) {
                DB::table('physical_doc_type')->where('id', $wtId)->delete();
            }
        }
    }

    public function down(): void
    {
        // Reversible en columnas agregadas; los estados y el trigger se mantienen consistentes.
        Schema::table('case_file', function (Blueprint $table) {
            $cols = [
                'data_confirmation_identity_valid',
                'data_confirmation_evidences',
                'data_confirmation_other',
                'data_confirmed_by',
                'valuation_report_path',
                'valuation_report_name',
                'valuation_report_generated_at',
                'improcedencia_otro_motivo',
                'expired_notified_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('case_file', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
