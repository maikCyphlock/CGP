<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('annual_claim_type_sequence')) {
            Schema::create('annual_claim_type_sequence', function (Blueprint $table) {
                $table->smallInteger('year');
                $table->unsignedInteger('claim_type_id');
                $table->unsignedInteger('last_number')->default(0);
                $table->primary(['year', 'claim_type_id']);
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            // Inicializar el contador actual por año y tipo de trámite con la cantidad real de registros existentes.
            DB::unprepared(<<<'SQL'
                INSERT INTO annual_claim_type_sequence (year, claim_type_id, last_number)
                SELECT EXTRACT(YEAR FROM created_at)::SMALLINT AS yr,
                       claim_type_id,
                       COUNT(*)::INT AS total
                FROM case_file
                GROUP BY EXTRACT(YEAR FROM created_at)::SMALLINT, claim_type_id
                ON CONFLICT (year, claim_type_id) DO UPDATE
                    SET last_number = GREATEST(annual_claim_type_sequence.last_number, EXCLUDED.last_number);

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

                    INSERT INTO annual_claim_type_sequence (year, claim_type_id, last_number)
                    VALUES (v_year, NEW.claim_type_id, 1)
                    ON CONFLICT (year, claim_type_id) DO UPDATE
                        SET last_number = annual_claim_type_sequence.last_number + 1
                    RETURNING last_number INTO v_seq;

                    NEW.case_number := 'CMP-DAC-' || v_letra || '-01-' || v_yy || '-' || LPAD(v_seq::TEXT, 3, '0');
                    NEW.tracking_code := NEW.case_number;
                    RETURN NEW;
                END;
                $$;
            SQL);
        }
    }

    public function down(): void
    {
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

        Schema::dropIfExists('annual_claim_type_sequence');
    }
};
