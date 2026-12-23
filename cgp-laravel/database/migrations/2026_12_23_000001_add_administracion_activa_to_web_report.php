<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Amplía las secciones permitidas de web_report para incluir Administración Activa (A.A).
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE web_report DROP CONSTRAINT IF EXISTS web_report_section_check');
            DB::statement("ALTER TABLE web_report ADD CONSTRAINT web_report_section_check CHECK (section IN ('escolar', 'gestion', 'activa'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("DELETE FROM web_report WHERE section = 'activa'");
            DB::statement('ALTER TABLE web_report DROP CONSTRAINT IF EXISTS web_report_section_check');
            DB::statement("ALTER TABLE web_report ADD CONSTRAINT web_report_section_check CHECK (section IN ('escolar', 'gestion'))");
        }
    }
};
