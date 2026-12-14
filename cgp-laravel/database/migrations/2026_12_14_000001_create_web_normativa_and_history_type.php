<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cms_content_type') && ! DB::table('cms_content_type')->where('code', 'HISTORY')->exists()) {
            DB::table('cms_content_type')->insertOrIgnore([
                'code' => 'HISTORY',
                'name' => 'Historia',
            ]);
        }

        if (! Schema::hasTable('web_normativa')) {
            Schema::create('web_normativa', function (Blueprint $table) {
                $table->id();
                $table->string('title', 250);
                $table->string('gazette', 120);
                $table->string('pdf_path', 120)->nullable();
                $table->string('external_url', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->uuid('author_id')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();

                $table->foreign('author_id')->references('id')->on('staff_user')->nullOnDelete();
            });
        }

        if (DB::table('web_normativa')->count() === 0) {
            $iniciales = [
                ['Constitución de la República Bolivariana de Venezuela', 'Ext. 5.908 (18/2/2009)', 'https://www.asambleanacional.gob.ve/storage/documentos/botones/constitucion-nacional-20191205135853.PDF'],
                ['Ley Orgánica de la Contraloría General de la República y del Sistema Nacional de Control Fiscal', 'Ext. 6.013 (23/12/2010)', 'https://www.oas.org/juridico/spanish/cr_res9.htm'],
                ['Ley Contra la Corrupción', 'Ext. 6.699 (2/5/2022)', 'https://www.saren.gob.ve/wp-content/uploads/2025/01/15.-Ley-Contra-la-Corrupcion.pdf'],
                ['Ley Orgánica del Poder Ciudadano', 'G.O. 37.310 (25/10/2011)', 'assets/pdf/ley-organica-del-poder-ciudadano.pdf'],
                ['Ley Orgánica de Procedimientos Administrativos', 'Ext. 2.818 (1/7/1981)', 'assets/pdf/ley_org_procedimientos_administrativos.pdf'],
                ['Decreto Ley Orgánica de la Administración Pública', 'Ext. 6.147 (17/11/2010)', 'assets/pdf/Ley-Organica-de-Administracion-Publica.pdf'],
                ['Ley Orgánica de los consejos Comunales', 'Ext. 6.759 (15/7/2022)', 'https://mppp.gob.ve/wp-content/uploads/2023/07/Ley-organica-de-los-Consejos-Comunales.pdf'],
                ['Ley Orgánica del Poder Popular', 'Ext. 6.812 (6/6/2024)', 'assets/pdf/ley_organica_del_poder_popular.pdf'],
                ['Ley Orgánica de las Comunas', 'Ext. 6.872 (30/12/2024)', 'assets/pdf/ley_organica_de_las_comunas.pdf'],
                ['Ley Orgánica de Planificación Pública y Popular', 'Ext. 6.148 (18/11/2014)', 'assets/pdf/Ley-Orgánica-de-Planificación-Pública-y-Popular.pdf'],
                ['Ley Orgánica de la Contraloría Social', 'Ext. 6.748 (9/6/2023)', 'assets/pdf/ley_organica_de_contraloria_social.pdf'],
                ['Normas para Fomentar la Participación Ciudadana', 'G.O. 38.750 (20/8/2007)', 'assets/pdf/GO_38750_NORMAS_PARA_FOMENTAR_LA_PARTICIPACION_CIUDADANA.pdf'],
                ['Ley Orgánica del Poder Público Municipal (LOPPM)', 'Poder Público Municipal', 'https://www.cmldc.gob.ve/wp-content/uploads/2024/04/Ley-Organica-del-Poder-Publico-Municipal.pdf'],
                ['Ley de Infogobierno', 'G.O. N° 40.274', 'assets/pdf/LEY-INFOGOBIERNO.pdf'],
                ['Ley para el Respeto de los Derechos Humanos en el Ejercicio de la Función Pública', 'G.O. N° 6.658', 'assets/pdf/ley-para-el-respeto-de-los-derechos-humanos-en-el-ejercicio-de-la-funcion-publica.pdf'],
                ['Ordenanza Municipal de Control Fiscal del Municipio Páez, Estado Portuguesa', 'Municipio Páez', 'assets/pdf/ordenanza_municipal_de_control_fiscal_del_municipio_páez_estado_portuguesa.pdf'],
            ];

            $now = now();
            $rows = [];
            foreach ($iniciales as $idx => [$titulo, $gaceta, $url]) {
                $rows[] = [
                    'title' => $titulo,
                    'gazette' => $gaceta,
                    'pdf_path' => null,
                    'external_url' => $url,
                    'sort_order' => $idx + 1,
                    'author_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('web_normativa')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('web_normativa');
    }
};
