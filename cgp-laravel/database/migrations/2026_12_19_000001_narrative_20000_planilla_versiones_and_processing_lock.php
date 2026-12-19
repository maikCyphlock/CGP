<?php

use App\Support\DacEstados;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ampliar el límite de la narración de los hechos de 3.500 a 20.000 caracteres en PostgreSQL.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE case_file DROP CONSTRAINT IF EXISTS case_file_narrative_check');
            DB::statement('ALTER TABLE case_file ADD CONSTRAINT case_file_narrative_check CHECK (char_length(narrative) BETWEEN 50 AND 20000)');
        }

        // 2. Fecha en que el trámite pasó a "En tramitación" (inicio del lapso de 5 días hábiles improrrogables).
        Schema::table('case_file', function (Blueprint $table) {
            if (! Schema::hasColumn('case_file', 'processing_started_at')) {
                $table->timestamp('processing_started_at')->nullable();
            }
        });

        // 3. Tabla de trazabilidad / bitácora de versiones de la planilla final.
        if (! Schema::hasTable('case_planilla_versiones')) {
            Schema::create('case_planilla_versiones', function (Blueprint $table) {
                $table->id();
                $table->uuid('case_file_id')->index();
                $table->unsignedInteger('version_number');
                $table->boolean('es_vigente')->default(false);
                $table->string('pdf_path', 300)->nullable();
                $table->string('pdf_name', 200)->nullable();
                $table->json('snapshot_datos')->nullable();
                $table->json('campos_completados')->nullable();
                $table->text('observacion')->nullable();
                $table->uuid('created_by')->nullable();
                $table->timestamps();

                $table->unique(['case_file_id', 'version_number']);
            });
        }

        // 4. Actualizar mensajes por defecto de RECEIVED y PROCESSING para reflejar
        // que los 5 días hábiles improrrogables aplican al pasar a "En tramitación".
        if (Schema::hasTable('mensajes_estado')) {
            foreach (['RECEIVED', 'PROCESSING'] as $codigo) {
                $info = DacEstados::MENSAJES_POR_DEFECTO[$codigo] ?? null;
                if (! $info) {
                    continue;
                }
                if (DB::table('mensajes_estado')->where('estado_codigo', $codigo)->exists()) {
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
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('case_planilla_versiones');

        Schema::table('case_file', function (Blueprint $table) {
            if (Schema::hasColumn('case_file', 'processing_started_at')) {
                $table->dropColumn('processing_started_at');
            }
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE case_file DROP CONSTRAINT IF EXISTS case_file_narrative_check');
            DB::statement('ALTER TABLE case_file ADD CONSTRAINT case_file_narrative_check CHECK (char_length(narrative) BETWEEN 50 AND 3500)');
        }
    }
};
