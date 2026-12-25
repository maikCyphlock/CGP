<?php

namespace Tests\Feature;

use App\Models\CaseFile;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Corre contra Postgres (cgp_test): el esquema usa triggers y JSONB.
class PanelAdminTest extends TestCase
{
    use RefreshDatabase;

    /** Crea un usuario; por defecto con acceso total, o con los permisos indicados ['CASES' => 'read', ...]. */
    private function usuario(array $extra = [], ?array $permisos = null): StaffUser
    {
        $u = StaffUser::create($extra + [
            'job_position_id' => DB::table('job_position')->value('id'),
            'id_doc_type_id' => DB::table('id_document_type')->where('code', 'V')->value('id'),
            'id_doc_number' => (string) random_int(1000000, 99999999),
            'first_name' => 'María Laura',
            'last_name' => 'Pérez',
            'email' => 'oac'.random_int(1, 99999).'@cgp.test',
            'password_hash' => 'clave-segura',
        ]);

        foreach (DB::table('app_module')->get() as $m) {
            $nivel = $permisos === null ? 'delete' : ($permisos[$m->code] ?? null);
            if ($nivel === null) {
                continue;
            }
            DB::table('staff_privilege')->insert([
                'user_id' => $u->id, 'module_id' => $m->id, 'can_read' => true,
                'can_write' => in_array($nivel, ['write', 'delete']), 'can_delete' => $nivel === 'delete',
            ]);
        }

        return $u;
    }

    /** C.I. y carta: obligatorias en todo trámite salvo la sugerencia. */
    private function docs(): array
    {
        \Illuminate\Support\Facades\Storage::fake();
        $pdf = function ($n) {
            $ruta = tempnam(sys_get_temp_dir(), 'ev');
            file_put_contents($ruta, "%PDF-1.4\n%prueba\n");

            return new \Illuminate\Http\UploadedFile($ruta, $n, null, null, true);
        };

        return ['evidencias' => ['ci_denunciante' => [$pdf('cedula.pdf')], 'carta_exposicion' => [$pdf('carta.pdf')]]];
    }

    private function expediente(): CaseFile
    {
        $r = $this->post('/denuncias', $this->docs() + ['datos' => json_encode([
            'tipo_tramite' => 'queja',
            'ciudadano' => [
                'tipo_doc' => 'V', 'nro_doc' => '12345678', 'primer_nombre' => 'Ana', 'primer_apellido' => 'Díaz',
                'sexo' => 'F', 'correo' => 'ana@gmail.com', 'telf_cel' => '04141234567',
                'direccion' => 'Calle 1, Acarigua, Portuguesa',
            ],
            'senalados' => [['tipo' => 'persona_natural', 'campos' => ['pn-nombres' => 'Luis Pérez']]],
            'ubicacion_senalado' => 'Plaza Bolívar, Acarigua',
            'narracion' => str_repeat('Hechos narrados por la ciudadana. ', 3),
            'otra_instancia' => 'no',
            'acepta_declaracion' => true,
        ])], ['Accept' => 'application/json'])->assertCreated();

        return CaseFile::where('case_number', $r->json('case_number'))->firstOrFail();
    }

    public function test_el_servidor_valida_el_envio_publico(): void
    {
        \Illuminate\Support\Facades\Storage::fake();
        $datos = [
            'tipo_tramite' => 'denuncia',
            'ciudadano' => [
                'tipo_doc' => 'V', 'nro_doc' => '12345678', 'primer_nombre' => 'Ana', 'primer_apellido' => 'Díaz',
                'sexo' => 'F', 'correo' => 'ana@gmail.com', 'telf_cel' => '04141234567',
                'direccion' => 'Calle 1, Acarigua, Portuguesa',
            ],
            'senalados' => [['tipo' => 'persona_natural', 'campos' => ['pn-nombres' => 'Luis Pérez']]],
            'ubicacion_senalado' => 'Plaza Bolívar, Acarigua',
            'narracion' => str_repeat('Hechos narrados por la ciudadana. ', 3),
            'otra_instancia' => 'no',
            'acepta_declaracion' => true,
        ];
        $enviar = fn ($d, $f = []) => $this->post('/denuncias', ['datos' => json_encode($d)] + $f, ['Accept' => 'application/json']);
        // Archivo real: el falso de Laravel se identifica por el nombre y no por el contenido.
        $archivo = function ($n, $c) {
            $ruta = tempnam(sys_get_temp_dir(), 'ev');
            file_put_contents($ruta, $c);

            return new \Illuminate\Http\UploadedFile($ruta, $n, null, null, true);
        };

        $mal = $datos;
        $mal['ciudadano']['nro_doc'] = '12AB';
        $enviar($mal)->assertUnprocessable()->assertJsonValidationErrors('ciudadano.nro_doc');

        $mal = $datos;
        unset($mal['senalados'], $mal['ubicacion_senalado']);
        $enviar($mal)->assertUnprocessable()->assertJsonValidationErrors('senalados');

        $enviar($datos, ['evidencias' => ['otros_docs' => [$archivo('virus.exe', "MZ\x90\0".str_repeat("\0", 200))]]])->assertUnprocessable();
        $enviar($datos, ['evidencias' => ['fotografias' => [$archivo('virus.pdf', "MZ\x90\0".str_repeat("\0", 200))]]])->assertUnprocessable();

        // Los tipos que no piden señalado (petición) y los archivos permitidos siguen entrando.
        // La pregunta de otro organismo solo es obligatoria en denuncia.
        $sinOtraDenuncia = $datos;
        unset($sinOtraDenuncia['otra_instancia']);
        $enviar($sinOtraDenuncia, $this->docs())->assertUnprocessable()->assertJsonValidationErrors('otra_instancia');

        $peticion = $datos;
        $peticion['tipo_tramite'] = 'peticion';
        unset($peticion['senalados'], $peticion['ubicacion_senalado'], $peticion['otra_instancia']);
        $enviar($peticion)->assertUnprocessable()->assertJsonValidationErrors(['evidencias.ci_denunciante']);
        $enviar($peticion, $this->docs())->assertCreated();
        // Solo la C.I. del denunciante es obligatoria; la carta de exposición es opcional.
        $enviar($datos)->assertUnprocessable()->assertJsonValidationErrors('evidencias.ci_denunciante');
        $enviar($datos, ['evidencias' => ['ci_denunciante' => [$archivo('cedula.pdf', "%PDF-1.4\n%prueba\n")]]])->assertCreated();
        $sugerencia = $datos;
        $sugerencia['tipo_tramite'] = 'sugerencia';
        unset($sugerencia['senalados'], $sugerencia['ubicacion_senalado'], $sugerencia['otra_instancia']);
        $enviar($sugerencia)->assertCreated();
    }

    public function test_no_permite_senalados_con_mismo_rif_situr_o_documento(): void
    {
        $base = [
            'tipo_tramite' => 'denuncia',
            'ciudadano' => [
                'tipo_doc' => 'V', 'nro_doc' => '12345678', 'primer_nombre' => 'Ana', 'primer_apellido' => 'Díaz',
                'sexo' => 'F', 'correo' => 'ana@gmail.com', 'telf_cel' => '04141234567',
                'direccion' => 'Calle 1, Acarigua, Portuguesa',
            ],
            'ubicacion_senalado' => 'Plaza Bolívar, Acarigua',
            'narracion' => str_repeat('Hechos narrados por la ciudadana. ', 3),
            'otra_instancia' => 'no',
            'acepta_declaracion' => true,
        ];
        $enviar = fn ($d) => $this->post('/denuncias', ['datos' => json_encode($d)], ['Accept' => 'application/json']);

        // 1. Mismo número de documento entre personas naturales
        $malDoc = $base + [
            'senalados' => [
                ['tipo' => 'persona_natural', 'campos' => ['pn-nombres' => 'Luis Pérez', 'pn-nro-doc' => '87654321', 'pn-tipo-doc' => 'V']],
                ['tipo' => 'persona_natural', 'campos' => ['pn-nombres' => 'Carlos Pérez', 'pn-nro-doc' => '87654321', 'pn-tipo-doc' => 'V']],
            ],
        ];
        $enviar($malDoc)->assertUnprocessable()->assertJsonValidationErrors('senalados.1.campos.pn-nro-doc');

        // 2. Mismo RIF entre personas jurídicas / entes
        $malRif = $base + [
            'senalados' => [
                ['tipo' => 'persona_juridica', 'campos' => ['pj-razon' => 'Empresa Alfa', 'pj-rif' => 'J-12345678-9']],
                ['tipo' => 'persona_juridica', 'campos' => ['pj-razon' => 'Empresa Beta', 'pj-rif' => 'J-12345678-9']],
            ],
        ];
        $enviar($malRif)->assertUnprocessable()->assertJsonValidationErrors('senalados.1.campos.pj-rif');

        // 3. Mismo código SITUR entre comunas
        $malSitur = $base + [
            'senalados' => [
                ['tipo' => 'comuna', 'campos' => ['cm-nombre' => 'Comuna Alfa', 'cm-parroquia' => 'Acarigua', 'cm-municipio' => 'Páez', 'cm-situr' => 'C-URB-2014-11-0001']],
                ['tipo' => 'comuna', 'campos' => ['cm-nombre' => 'Comuna Beta', 'cm-parroquia' => 'Payara', 'cm-municipio' => 'Páez', 'cm-situr' => 'C-URB-2014-11-0001']],
            ],
        ];
        $enviar($malSitur)->assertUnprocessable()->assertJsonValidationErrors('senalados.1.campos.cm-situr');
    }

    private function actuar(CaseFile $e, array $datos)
    {
        return $this->from(route('oac.expedientes.show', $e))
            ->post(route('oac.expedientes.actuar', $e), $datos + ['nota' => 'Revisado por la OAC.', 'ignorar_lapso_confirmacion' => 1]);
    }

    public function test_invitado_va_al_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_login_y_bloqueo_por_intentos_fallidos(): void
    {
        $u = $this->usuario();

        foreach (range(1, 5) as $_) {
            $this->post('/admin/login', ['email' => $u->email, 'password' => 'mala'])->assertSessionHasErrors('email');
        }
        $this->assertTrue($u->fresh()->locked_until->isFuture());

        // Bloqueada: ni con la clave correcta entra.
        $this->post('/admin/login', ['email' => $u->email, 'password' => 'clave-segura']);
        $this->assertGuest();

        $u->forceFill(['locked_until' => null])->save();
        \RateLimiter::clear('login|'.$u->email.'|127.0.0.1');
        $this->post('/admin/login', ['email' => strtoupper($u->email), 'password' => 'clave-segura'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
        $this->get('/admin')->assertOk()->assertSee('María Laura Pérez');
    }

    public function test_usuario_desactivado_pierde_acceso(): void
    {
        $u = $this->usuario();
        $this->actingAs($u)->get('/admin')->assertOk();

        $u->forceFill(['active' => false])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_reportes_requieren_permiso_y_cuentan_expedientes(): void
    {
        $e = $this->expediente();

        $this->actingAs($this->usuario([], ['CASES' => 'read']))->get('/oac/reportes')->assertForbidden();

        $this->actingAs($this->usuario([], ['REPORTS' => 'read']));
        $this->get('/oac/reportes')->assertOk()->assertSee('Recibidos en el período')->assertSee('Queja');
        $this->get('/oac/reportes?formato=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/oac/reportes?desde=2026-02-01&hasta=2026-01-01')->assertSessionHasErrors('hasta');
    }

    public function test_flujo_de_estatus(): void
    {
        $u = $this->usuario();
        $e = $this->expediente();
        $this->actingAs($u);

        $this->get('/oac/expedientes?estado=RECEIVED')->assertOk()->assertSee($e->case_number);
        $this->get('/oac/expedientes?q=Díaz')->assertOk()->assertSee($e->case_number);
        $this->get('/oac/expedientes?estado=HACK')->assertSessionHasErrors('estado');
        $this->get(route('oac.expedientes.show', $e))->assertOk()->assertSee('Ana Díaz');

        // Salto no permitido: de Recibido no se puede archivar.
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => 'ARCHIVED'])->assertSessionHasErrors('estatus');

        // Protocolizar (pasa a PROCESSING).
        $statusInit = DB::table('case_status')->where('code', 'PROCESSING')->exists() ? 'PROCESSING' : 'IN_REVIEW';
        // Con el lapso de confirmación de datos vigente, no se formaliza sin marcar la excepción.
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => $statusInit, 'ignorar_lapso_confirmacion' => 0])->assertSessionHasErrors('estatus');
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => $statusInit])->assertSessionHas('ok');
        $e->refresh();
        $this->assertSame($statusInit, DB::table('case_status')->where('id', $e->status_id)->value('code'));
        $this->assertNotNull($e->protocolized_at);
        $this->assertSame($u->id, $e->received_by);
        $this->assertSame($u->id, DB::table('case_status_log')->where('case_file_id', $e->id)->orderByDesc('id')->value('changed_by'));

        // Formulario viejo (otra pestaña todavía decía "Recibido"): se rechaza.
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => $statusInit])->assertSessionHasErrors('estatus');

        // Derivar exige la unidad.
        $this->actuar($e, ['desde' => $statusInit, 'estatus' => 'REFERRED'])->assertSessionHasErrors('referral_unit_id');
        $this->actuar($e, ['desde' => $statusInit, 'estatus' => 'REFERRED', 'referral_unit_id' => DB::table('referral_unit')->value('id')])->assertSessionHas('ok');

        // Nota sin cambio de estatus, y cierre.
        $this->actuar($e, ['desde' => 'REFERRED'])->assertSessionHas('ok');
        $this->actuar($e, ['desde' => 'REFERRED', 'estatus' => 'ARCHIVED'])->assertSessionHas('ok');

        // Archivado es final.
        $this->actuar($e, ['desde' => 'ARCHIVED', 'estatus' => $statusInit])->assertSessionHasErrors('estatus');

        $this->assertSame(
            ['STATUS_CHANGE', 'STATUS_CHANGE', 'NOTE', 'STATUS_CHANGE'],
            DB::table('case_action')->where('case_file_id', $e->id)->orderBy('id')->pluck('action_type')->all(),
        );
        $this->get('/oac')->assertOk()->assertSee($e->case_number);
    }

    public function test_consulta_publica_de_estado_lee_la_base_de_datos(): void
    {
        $e = $this->expediente();
        $recibido = DB::table('case_status')->where('code', 'RECEIVED')->value('name');

        $this->getJson('/denuncias/estado?codigo='.strtolower($e->case_number))->assertOk()
            ->assertJson(['case_number' => $e->case_number, 'estatus' => $recibido])
            ->assertJsonMissing(['Ana']);
        $this->getJson('/denuncias/estado?codigo='.$e->tracking_code)->assertOk()->assertJsonPath('case_number', $e->case_number);
        $this->getJson('/denuncias/estado?codigo=OAC-1999-00001')->assertNotFound();

        $this->actingAs($this->usuario());
        $statusInit = DB::table('case_status')->where('code', 'PROCESSING')->exists() ? 'PROCESSING' : 'IN_REVIEW';
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => $statusInit])->assertSessionHas('ok');
        $this->getJson('/denuncias/estado?codigo='.$e->case_number)
            ->assertJsonPath('estatus', DB::table('case_status')->where('code', $statusInit)->value('name'));
    }

    public function test_sin_permiso_se_bloquea_y_se_registra(): void
    {
        $solo = $this->usuario([], ['CASES' => 'read']);
        $e = $this->expediente();
        $this->actingAs($solo);

        $this->get('/oac/expedientes')->assertOk();
        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/oac/catalogos')->assertForbidden();
        $this->get('/admin/contenidos')->assertForbidden();
        // Solo lectura: no puede registrar actuaciones ni clasificar.
        $statusInit = DB::table('case_status')->where('code', 'PROCESSING')->exists() ? 'PROCESSING' : 'IN_REVIEW';
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => $statusInit])->assertForbidden();
        $this->post(route('oac.expedientes.clasificar', $e), [])->assertForbidden();
        $this->assertSame(5, DB::table('unauthorized_access_log')->where('user_id', $solo->id)->count());
        $this->get('/oac')->assertOk()->assertDontSee('Usuarios y accesos');
    }

    public function test_derivar_exige_permiso_de_clasificacion(): void
    {
        $e = $this->expediente();
        $this->actingAs($this->usuario([], ['CASES' => 'write']));
        $statusInit = DB::table('case_status')->where('code', 'PROCESSING')->exists() ? 'PROCESSING' : 'IN_REVIEW';
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => $statusInit])->assertSessionHas('ok');
        $this->actuar($e, ['desde' => $statusInit, 'estatus' => 'REFERRED', 'referral_unit_id' => DB::table('referral_unit')->value('id')])->assertForbidden();
        $this->get(route('oac.expedientes.show', $e))->assertOk()->assertDontSee('Derivar a otra unidad');
    }

    public function test_clasificacion_y_oficio(): void
    {
        $e = $this->expediente();
        $this->actingAs($this->usuario());
        DB::table('irregularity_type')->insert(['code' => 'T1', 'name' => 'Irregularidad de prueba']);
        $tipo = DB::table('irregularity_type')->where('code', 'T1')->value('id');

        $this->post(route('oac.expedientes.clasificar', $e), ['irregularity_type_id' => 9999])->assertSessionHasErrors('irregularity_type_id');
        $this->post(route('oac.expedientes.clasificar', $e), ['irregularity_type_id' => $tipo, 'analyst_notes' => 'Revisar obra'])->assertSessionHas('ok');
        $this->assertSame($tipo, $e->fresh()->irregularity_type_id);

        $statusInit = DB::table('case_status')->where('code', 'PROCESSING')->exists() ? 'PROCESSING' : 'IN_REVIEW';
        $this->actuar($e, ['desde' => 'RECEIVED', 'estatus' => $statusInit]);
        $unidad = DB::table('referral_unit')->value('id');
        $this->actuar($e, ['desde' => $statusInit, 'estatus' => 'REFERRED', 'referral_unit_id' => $unidad, 'referral_letter_url' => 'javascript:alert(1)'])->assertSessionHasErrors('referral_letter_url');
        $this->actuar($e, ['desde' => $statusInit, 'estatus' => 'REFERRED', 'referral_unit_id' => $unidad, 'referral_letter_url' => 'https://oficios.test/1.pdf'])->assertSessionHas('ok');
        $this->assertSame('https://oficios.test/1.pdf', $e->fresh()->referral_letter_url);

        // Cerrado: ya no se clasifica.
        $this->actuar($e, ['desde' => 'REFERRED', 'estatus' => 'ARCHIVED']);
        $this->post(route('oac.expedientes.clasificar', $e), ['analyst_notes' => 'tarde'])->assertStatus(422);
        $this->get(route('oac.expedientes.show', $e))->assertOk()->assertSee('Irregularidad de prueba');
    }

    public function test_usuarios_y_permisos_con_auditoria(): void
    {
        $admin = $this->usuario();
        $this->actingAs($admin);
        $datos = [
            'first_name' => 'Pedro', 'last_name' => 'Gil', 'id_doc_type_id' => DB::table('id_document_type')->where('code', 'V')->value('id'),
            'id_doc_number' => '9876543', 'email' => 'Pedro@Cgp.test', 'job_position_id' => DB::table('job_position')->value('id'),
            'password' => 'clave-larga-1', 'password_confirmation' => 'clave-larga-1',
        ];

        $this->post('/admin/usuarios', ['password_confirmation' => 'otra'] + $datos)->assertSessionHasErrors('password');
        $this->post('/admin/usuarios', ['password' => '123', 'password_confirmation' => '123'] + $datos)->assertSessionHasErrors('password');
        $this->post('/admin/usuarios', $datos)->assertRedirect();
        $pedro = StaffUser::where('email', 'pedro@cgp.test')->firstOrFail();
        $this->post('/admin/usuarios', ['id_doc_number' => '1'] + $datos)->assertSessionHasErrors('email');

        // Nace sin permisos.
        $this->assertSame(0, DB::table('staff_privilege')->where('user_id', $pedro->id)->count());

        $cases = DB::table('app_module')->where('code', 'CASES')->value('id');
        // "Eliminar" implica editar y ver.
        $this->post("/admin/usuarios/{$pedro->id}/permisos", ['p' => [$cases => ['delete' => 1]]])->assertSessionHas('ok');
        $this->assertTrue($pedro->fresh()->puede('CASES', 'read') && $pedro->fresh()->puede('CASES', 'write') && $pedro->fresh()->puede('CASES', 'delete'));
        $this->post("/admin/usuarios/{$pedro->id}/permisos", ['p' => [$cases => ['read' => 1]]]);
        $this->assertFalse($pedro->fresh()->puede('CASES', 'write'));
        $this->post("/admin/usuarios/{$pedro->id}/permisos", []);
        $this->assertFalse($pedro->fresh()->puede('CASES', 'read'));
        $this->assertSame(['GRANT', 'MODIFY', 'REVOKE'], DB::table('access_audit_log')->where('affected_user_id', $pedro->id)->orderBy('id')->pluck('action')->all());
        $this->get("/admin/usuarios/{$pedro->id}")->assertOk()->assertSee('Retiró');

        // Desactivar: pierde el acceso. Uno mismo, no.
        $this->post("/admin/usuarios/{$pedro->id}/estado", ['active' => 0])->assertSessionHas('ok');
        $this->assertFalse((bool) DB::table('staff_user')->where('id', $pedro->id)->value('active'));
        $this->post("/admin/usuarios/{$admin->id}/estado", ['active' => 0])->assertSessionHasErrors('active');
        $this->post("/admin/usuarios/{$admin->id}/permisos", [])->assertSessionHasErrors('permisos');
        $this->get("/admin/usuarios/{$pedro->id}")->assertOk()->assertSee('Desactivado');
    }

    public function test_no_se_puede_dejar_el_sistema_sin_administrador(): void
    {
        $uno = $this->usuario();
        $dos = $this->usuario([], ['USERS' => 'write']);
        $this->actingAs($dos);
        // "dos" gestiona usuarios pero no accesos, y "uno" es el único con ACCESS: no se puede desactivar.
        $this->post("/admin/usuarios/{$uno->id}/estado", ['active' => 0])->assertSessionHasErrors('active');
        $this->assertTrue((bool) DB::table('staff_user')->where('id', $uno->id)->value('active'));
    }

    public function test_catalogos(): void
    {
        $this->actingAs($this->usuario());
        $this->get('/oac/catalogos')->assertOk()->assertSee('Tipos de trámite')->assertDontSee('Cargos del personal');
        $this->get('/admin/catalogos')->assertOk()->assertSee('Cargos del personal')->assertDontSee('Tipos de trámite');
        $this->get('/admin/catalogos/irregularidades')->assertNotFound(); // cada módulo ve solo sus listas
        $this->get('/oac/catalogos/cargos')->assertNotFound();
        $this->get('/oac/catalogos/no-existe')->assertNotFound();
        $this->get('/oac/catalogos/case-status')->assertNotFound();

        $this->post('/oac/catalogos/irregularidades', ['code' => 'minuscula', 'name' => 'X'])->assertSessionHasErrors('code');
        $this->post('/oac/catalogos/irregularidades', ['code' => 'MALVERSACION', 'name' => 'Malversación', 'legal_basis' => 'Art. 91'])->assertSessionHas('ok');
        $this->post('/oac/catalogos/irregularidades', ['code' => 'MALVERSACION', 'name' => 'Otra'])->assertSessionHasErrors('code');

        $id = DB::table('irregularity_type')->where('code', 'MALVERSACION')->value('id');
        // El código no cambia; el resto sí; se puede desactivar.
        $this->post("/oac/catalogos/irregularidades/$id", ['code' => 'OTRO', 'name' => 'Malversación de fondos', 'active' => 0])->assertSessionHasErrors('code');
        $this->post("/oac/catalogos/irregularidades/$id", ['name' => 'Malversación de fondos', 'active' => 0])->assertSessionHas('ok');
        $fila = DB::table('irregularity_type')->find($id);
        $this->assertSame(['MALVERSACION', 'Malversación de fondos', false], [$fila->code, $fila->name, (bool) $fila->active]);

        // JSON inválido en tipos de señalado.
        $this->post('/oac/catalogos/tipos-senalado', ['code' => 'NUEVO', 'name' => 'Nuevo', 'field_schema' => '{no'])->assertSessionHasErrors('field_schema');
        $this->post('/oac/catalogos/tipos-senalado', ['code' => 'NUEVO', 'name' => 'Nuevo', 'field_schema' => '"texto"'])->assertStatus(422);

        // No se puede desactivar un cargo con personal activo.
        $cargo = DB::table('job_position')->value('id');
        $this->post("/admin/catalogos/cargos/$cargo", ['title' => 'Jefe de OAC', 'active' => 0])->assertSessionHasErrors('active');
    }

    public function test_contenido_web_con_versiones(): void
    {
        $this->actingAs($this->usuario());
        $tipo = DB::table('cms_content_type')->value('id');

        $this->post('/admin/contenidos', ['content_type_id' => $tipo, 'title' => '', 'body' => 'x'])->assertSessionHasErrors('title');
        $this->post('/admin/contenidos', ['content_type_id' => $tipo, 'title' => 'Primera noticia', 'body' => 'Texto 1'])->assertRedirect();
        $id = DB::table('cms_content')->value('id');
        $this->assertFalse((bool) DB::table('cms_content')->value('published'));

        $this->post("/admin/contenidos/$id", ['content_type_id' => $tipo, 'title' => 'Noticia editada', 'body' => 'Texto 2', 'published' => 1])->assertSessionHas('ok');
        $c = DB::table('cms_content')->find($id);
        $this->assertTrue($c->published && $c->published_at !== null && $c->title === 'Noticia editada');
        $this->assertSame(['Primera noticia'], DB::table('cms_content_version')->where('content_id', $id)->pluck('title')->all());

        $this->post("/admin/contenidos/$id", ['content_type_id' => $tipo, 'title' => 'Noticia editada', 'body' => 'Texto 2'])->assertSessionHas('ok');
        $this->assertNotNull(DB::table('cms_content')->find($id)->unpublished_at);
        $this->get("/admin/contenidos/$id")->assertOk()->assertSee('Primera noticia');
        $this->get('/admin/contenidos/no-es-uuid')->assertNotFound();

        // Quien solo lee no puede eliminar; quien puede editar en el panel también puede eliminar el contenido y sus versiones.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['CMS' => 'read']));
        $this->post("/admin/contenidos/$id/eliminar")->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['CMS' => 'write']));
        $this->post("/admin/contenidos/$id/eliminar")->assertRedirect('/admin/contenidos')->assertSessionHas('ok');
        $this->assertNull(DB::table('cms_content')->find($id));
        $this->assertSame(0, DB::table('cms_content_version')->where('content_id', $id)->count());
    }

    public function test_portada_muestra_solo_contenido_publicado(): void
    {
        $u = $this->usuario();
        $this->get('/admin/contenidos/nuevo'); // asegura tipo IMPORTANT_NOTICE si no está sembrado
        $fila = fn (string $tipo, string $titulo, string $cuerpo, bool $pub) => DB::table('cms_content')->insert([
            'content_type_id' => DB::table('cms_content_type')->where('code', $tipo)->value('id'),
            'title' => $titulo, 'body' => $cuerpo, 'published' => $pub, 'author_id' => $u->id, 'published_at' => $pub ? now() : null,
        ]);

        $this->get('/')->assertOk()->assertSee('Juramentación del nuevo Contralor'); // sin CMS: texto fijo

        $fila('NEWS', 'Noticia del CMS', 'Cuerpo **nuevo** <script>alert(1)</script> [web](javascript:alert(1))', true);
        $fila('IMPORTANT_NOTICE', 'Aviso urgente', 'Texto del aviso importante', true);
        $fila('NEWS', 'Borrador secreto', 'x', false);
        $fila('MISSION', 'Misión', 'Misión desde el CMS', true);

        $this->get('/')->assertOk()
            ->assertSee('Noticia del CMS')->assertSee('<strong>nuevo</strong>', false)->assertDontSee('<script>alert', false)->assertDontSee('href="javascript:', false)
            ->assertSee('Aviso urgente')->assertSee('Aviso Importante')->assertSee('#e63946', false)
            ->assertSee('Misión desde el CMS')
            ->assertDontSee('Borrador secreto')->assertDontSee('Juramentación del nuevo Contralor')
            ->assertSee('A cinco años ejerceremos'); // visión sin publicar: texto fijo
    }

    public function test_editar_mision_antigua_actualiza_la_portada_y_tipos_sin_lugar_no_se_ofrecen(): void
    {
        $this->actingAs($u = $this->usuario());
        $tipo = fn (string $c) => DB::table('cms_content_type')->where('code', $c)->value('id');
        $mision = fn (string $titulo, $fecha) => DB::table('cms_content')->insertGetId([
            'content_type_id' => $tipo('MISSION'), 'title' => $titulo, 'body' => $titulo, 'published' => true, 'author_id' => $u->id, 'published_at' => $fecha,
        ]);
        $vieja = $mision('Misión vieja', now()->subDays(5));
        $mision('Misión nueva', now()->subDay());

        $this->post("/admin/contenidos/$vieja", ['content_type_id' => $tipo('MISSION'), 'title' => 'Misión', 'body' => 'Texto recién editado', 'published' => 1])->assertSessionHas('ok');
        $this->get('/')->assertSee('Texto recién editado')->assertDontSee('Misión nueva');

        $this->post('/admin/contenidos', ['content_type_id' => $tipo('ORG_CHART'), 'title' => 'x', 'body' => 'x'])->assertSessionHasErrors('content_type_id');
        $this->get('/admin/contenidos/nuevo')->assertSee('Noticia institucional')->assertSee('Historia')->assertDontSee('>Organigrama</option>', false);
    }

    public function test_historia_editable_en_cms_y_reflejada_en_portal(): void
    {
        $this->actingAs($this->usuario([], ['CMS' => 'write']));
        $this->get('/admin/contenidos/nuevo')->assertOk()->assertSee('Historia');
        $tipoHistoria = DB::table('cms_content_type')->where('code', 'HISTORY')->value('id');
        $this->assertNotNull($tipoHistoria);

        $this->get('/')->assertOk()->assertSee('42 años');

        $this->post('/admin/contenidos', [
            'content_type_id' => $tipoHistoria,
            'title' => 'Historia Institucional',
            'body' => 'Historia actualizada desde el panel **CMS**.',
            'published' => 1,
        ])->assertRedirect();

        $this->get('/')->assertOk()
            ->assertSee('Historia actualizada desde el panel')
            ->assertSee('<strong>CMS</strong>', false)
            ->assertDontSee('42 años');
    }

    public function test_base_normativa_precargada_y_gestionable(): void
    {
        \Illuminate\Support\Facades\Storage::fake();
        $this->actingAs($this->usuario([], ['CMS' => 'read']));

        $this->get('/admin/base-normativa')
            ->assertOk()
            ->assertSee('Constitución de la República Bolivariana de Venezuela')
            ->assertSee('Ordenanza Municipal de Control Fiscal del Municipio Páez');

        $this->post('/admin/base-normativa', [
            'title' => 'Intento sin permiso',
            'gazette' => 'G.O. 1',
            'source_type' => 'url',
            'external_url' => 'https://example.com/ley.pdf',
        ])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['CMS' => 'write']));

        $ruta = tempnam(sys_get_temp_dir(), 'norm');
        file_put_contents($ruta, "%PDF-1.4\n%normativa\n");
        $pdf = new \Illuminate\Http\UploadedFile($ruta, 'nueva_ley.pdf', 'application/pdf', null, true);

        $this->post('/admin/base-normativa', [
            'title' => 'Reglamento Interno de Control Fiscal',
            'gazette' => 'G.M. N° 100',
            'source_type' => 'pdf',
            'pdf' => $pdf,
        ])->assertSessionHas('ok');

        $creada = DB::table('web_normativa')->where('title', 'Reglamento Interno de Control Fiscal')->first();
        $this->assertNotNull($creada);
        $this->assertNotNull($creada->pdf_path);

        $this->get('/')->assertOk()->assertSee('Reglamento Interno de Control Fiscal')->assertSee('G.M. N° 100');
        $this->get("/media/normativas/{$creada->pdf_path}")->assertOk();

        $this->post("/admin/base-normativa/{$creada->id}", [
            'title' => 'Reglamento Interno Actualizado',
            'gazette' => 'G.M. N° 101',
            'source_type' => 'keep',
        ])->assertSessionHas('ok');

        $this->get('/')->assertOk()->assertSee('Reglamento Interno Actualizado')->assertSee('G.M. N° 101');

        $this->post("/admin/base-normativa/{$creada->id}/eliminar")->assertSessionHas('ok');
        $this->assertNull(DB::table('web_normativa')->find($creada->id));
    }

    public function test_organigrama_se_edita_y_refleja_en_el_portal(): void
    {
        $this->actingAs($this->usuario([], ['CMS' => 'read']));
        $this->get('/admin/organigrama')->assertOk()->assertSee('DESPACHO DEL CONTRALOR');
        $this->post('/admin/organigrama', [])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['CMS' => 'write']));

        $nodos = [];
        foreach (\App\Support\OrganigramaData::defaults() as $id => $def) {
            $nodos[$id] = [
                'etiqueta' => $id === 'contralor' ? 'CONTRALORÍA MUNICIPAL' : $def['etiqueta'],
                'titulo' => $def['titulo'],
                'nombre' => $id === 'contralor' ? 'ABG. PEDRO PÉREZ' : $def['nombre'],
                'desc' => $id === 'contralor' ? 'Descripción institucional actualizada.' : $def['desc'],
                'foto_actual' => $def['foto'],
                'subperfiles' => $def['subperfiles'],
            ];
        }

        $this->post('/admin/organigrama', ['nodos' => $nodos])->assertSessionHas('ok');
        $this->get('/admin/contenidos')->assertOk()->assertDontSee('CONTRALORÍA MUNICIPAL');
        $orgId = DB::table('cms_content as c')
            ->join('cms_content_type as t', 't.id', '=', 'c.content_type_id')
            ->where('t.code', 'ORG_CHART')->value('c.id');
        $this->get("/admin/contenidos/$orgId")->assertRedirect('/admin/organigrama');
        $this->get('/admin/organigrama')->assertOk()->assertSee('Cambios realizados')->assertSee('ABG. LEONEL LUCENA');
        $this->get('/organigrama')->assertOk()
            ->assertSee('CONTRALORÍA MUNICIPAL')
            ->assertSee('ABG. PEDRO PÉREZ')
            ->assertSee('Descripción institucional actualizada.');
    }

    public function test_modulos_separados_oac_y_admin(): void
    {
        $oac = $this->usuario([], ['CASES' => 'write']);
        $adm = $this->usuario([], ['USERS' => 'read', 'STATS' => 'read']);

        // Cada módulo tiene su login; sin sesión, cada URL manda a su propio login.
        auth()->logout();
        $this->get('/oac')->assertRedirect('/oac/login');
        $this->get('/oac/expedientes')->assertRedirect('/oac/login');
        $this->get('/admin/monitoreo')->assertRedirect('/admin/login');
        $this->get('/oac/login')->assertOk()->assertSee('value="oac" checked', false);
        $this->get('/admin/login')->assertOk()->assertSee('value="admin" checked', false);

        // Personal de la OAC: entra a /oac, no a /admin (y queda registrado).
        $this->actingAs($oac);
        $this->get('/oac')->assertOk()->assertDontSee('Monitoreo');
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/monitoreo')->assertForbidden();
        $this->assertSame(2, DB::table('unauthorized_access_log')->where('user_id', $oac->id)->count());

        // Administración: entra a /admin, no a /oac.
        $this->app['auth']->forgetGuards();
        $this->actingAs($adm);
        $this->get('/admin')->assertOk()->assertSee('Monitoreo')->assertDontSee('Página web');
        $this->get('/oac')->assertForbidden();
        $this->get('/oac/expedientes')->assertForbidden();

        // Un usuario con ambos ve el enlace para cambiar de módulo.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario());
        $this->get('/oac')->assertOk()->assertSee('Cambiar de módulo');
        $this->get('/admin')->assertOk()->assertSee('Cambiar de módulo');
    }

    public function test_login_por_modulo_y_registro_de_ingresos(): void
    {
        $oac = $this->usuario([], ['CASES' => 'read']);
        $adm = $this->usuario([], ['USERS' => 'read']);

        // Cada quien es llevado al módulo que le corresponde.
        $this->post('/oac/login', ['email' => $oac->email, 'password' => 'clave-segura'])->assertRedirect('/oac');
        $this->post('/oac/logout')->assertRedirect('/oac/login');
        $this->post('/oac/login', ['email' => $adm->email, 'password' => 'clave-segura'])->assertRedirect('/admin'); // no es de la OAC: se le lleva a Administración
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        // El selector de rol del login manda sobre la URL.
        $this->post('/admin/login', ['email' => $oac->email, 'password' => 'clave-segura', 'rol' => 'oac'])->assertRedirect('/oac');
        $this->post('/oac/logout');
        $web = $this->usuario([], ['CMS' => 'read']);
        $this->post('/oac/login', ['email' => $web->email, 'password' => 'clave-segura', 'rol' => 'web'])->assertRedirect('/admin');
        $this->post('/admin/logout');

        // Quien no tiene ningún módulo no queda dentro.
        $nadie = $this->usuario([], []);
        $this->post('/admin/login', ['email' => $nadie->email, 'password' => 'clave-segura'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Queda historial de ingresos (el cierre se enlaza por la cookie de sesión, que estas pruebas no envían;
        // sí se cierra en el mismo request, como el de quien no tiene ningún módulo), y los fallos se registran.
        $this->assertSame(5, DB::table('session_log')->count());
        $this->assertSame(1, DB::table('session_log')->whereNotNull('closed_at')->count());
        $this->post('/admin/login', ['email' => $adm->email, 'password' => 'mala']);
        $this->assertSame(1, DB::table('unauthorized_access_log')->where('user_id', $adm->id)->where('endpoint', 'like', 'LOGIN FALLIDO%')->count());
    }

    public function test_login_web_redirige_a_inicio_y_formulario_denuncias_renderiza(): void
    {
        $web = $this->usuario([], ['CMS' => 'read']);
        $this->post('/admin/login', ['email' => $web->email, 'password' => 'clave-segura', 'rol' => 'web'])
            ->assertRedirect('/admin');

        $this->get('/denuncias')
            ->assertOk()
            ->assertSee('btn-info-codigo-expediente')
            ->assertSee('modalAvisoCodigoExpediente')
            ->assertSee('modalCartaExposicionDenuncia')
            ->assertSee('bloque-otra-instancia')
            ->assertSee('badge bg-primary')
            ->assertSee('background:#dc2626', false);
    }

    public function test_planilla_pdf_siempre_en_una_sola_pagina(): void
    {
        \Illuminate\Support\Facades\Storage::fake();
        $larga = str_repeat("Descripción extensa de hechos presuntamente irregulares ocurridos en la entidad.\n", 40);
        $larga = mb_substr($larga, 0, 3450);

        $r = $this->post('/denuncias', $this->docs() + ['datos' => json_encode([
            'tipo_tramite' => 'denuncia',
            'ciudadano' => [
                'tipo_doc' => 'V', 'nro_doc' => '19876543', 'primer_nombre' => 'Carlos', 'primer_apellido' => 'Méndez',
                'sexo' => 'M', 'correo' => 'carlos@gmail.com', 'telf_cel' => '04141234567',
                'direccion' => 'Avenida Libertador, Acarigua, Estado Portuguesa',
            ],
            'senalados' => [
                ['tipo' => 'persona_natural', 'campos' => ['pn-nombres' => 'Pedro Uno', 'pn-tipo-doc' => 'V', 'pn-nro-doc' => '11223344']],
                ['tipo' => 'comuna', 'campos' => ['cm-nombre' => 'Comuna Central', 'cm-situr' => 'C-URB-2014-11-0001']],
                ['tipo' => 'persona_juridica', 'campos' => ['pj-razon' => 'Empresa Tres', 'pj-rif' => 'J-12345678-9']],
            ],
            'ubicacion_senalado' => 'Sector Centro, Acarigua, Municipio Páez',
            'narracion' => $larga,
            'otra_instancia' => 'no',
            'acepta_declaracion' => true,
        ])], ['Accept' => 'application/json'])->assertCreated();

        $tracking = $r->json('tracking_code');
        $resp = $this->get(route('denuncias.planilla', $tracking))->assertOk();
        $pdfBytes = $resp->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        // En los PDF de DomPDF cada hoja emite "/Type /Page" (sin contar "/Pages"); debe haber exactamente 1.
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $pdfBytes));
    }

    public function test_monitoreo(): void
    {
        $admin = $this->usuario();
        $otro = $this->usuario(['locked_until' => now()->addMinutes(10), 'first_name' => 'Bloqueado', 'last_name' => 'Pérez']);

        // Sin STATS no se ve el monitoreo.
        $this->actingAs($this->usuario([], ['USERS' => 'read']))->get('/admin/monitoreo')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actingAs($admin);

        foreach (['sesiones', 'bloqueos', 'denegados', 'permisos', 'historial', 'raro'] as $ver) {
            $this->get("/admin/monitoreo?ver=$ver")->assertOk();
        }
        $this->get('/admin/monitoreo?ver=bloqueos')->assertSee('Bloqueado Pérez');

        // Desbloquear deja constancia en la auditoría de accesos.
        $this->post("/admin/monitoreo/usuarios/{$otro->id}/desbloquear")->assertSessionHas('ok');
        $this->assertNull($otro->fresh()->locked_until);
        $this->assertSame(1, DB::table('access_audit_log')->where('affected_user_id', $otro->id)->where('admin_id', $admin->id)->count());
        $this->get('/admin/monitoreo?ver=permisos')->assertSee('Cuenta desbloqueada');

        // Cerrar una sesión ajena la elimina; la propia no.
        $ajena = $this->usuario();
        DB::table('sessions')->insert(['id' => 'ajena123', 'user_id' => $ajena->id, 'ip_address' => '10.0.0.5', 'user_agent' => 'Mozilla Firefox/120.0 Linux', 'payload' => '', 'last_activity' => time()]);
        $this->get('/admin/monitoreo?ver=sesiones')->assertSee('10.0.0.5')->assertSee('Firefox Linux');
        $this->post('/admin/monitoreo/sesiones/ajena123/cerrar')->assertSessionHas('ok');
        $this->assertSame(0, DB::table('sessions')->where('id', 'ajena123')->count());
        $this->post('/admin/monitoreo/sesiones/no-existe/cerrar')->assertNotFound();

        // Solo lectura de STATS: ve, pero no puede cerrar sesiones ni desbloquear.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['STATS' => 'read', 'USERS' => 'read']));
        $this->get('/admin/monitoreo')->assertOk();
        $this->post("/admin/monitoreo/usuarios/{$otro->id}/desbloquear")->assertForbidden();
    }

    public function test_comando_crea_administrador_con_acceso_total(): void
    {
        $this->artisan('cgp:admin')
            ->expectsQuestion('Correo', 'Ana@CGP.test')
            ->expectsQuestion('Nombres', 'Ana')
            ->expectsQuestion('Apellidos', 'Pérez')
            ->expectsQuestion('Cédula (solo números)', '12345678')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'clave-segura')
            ->expectsQuestion('Repita la contraseña', 'clave-segura')
            ->assertSuccessful();

        $u = StaffUser::where('email', 'ana@cgp.test')->firstOrFail();
        $this->assertTrue($u->accede('oac') && $u->accede('admin'));
    }

    public function test_comando_defecto_crea_admin_y_se_puede_repetir(): void
    {
        $this->artisan('cgp:admin --defecto')->assertSuccessful();
        $this->artisan('cgp:admin --defecto')->expectsOutputToContain('Ya existe')->assertSuccessful();

        $u = StaffUser::where('email', 'admin@admin.com')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('admin', $u->password_hash));
        $this->assertTrue($u->accede('oac') && $u->accede('admin'));
    }

    public function test_informes_tres_modulos_participacion_ciudadana(): void
    {
        \Illuminate\Support\Facades\Storage::fake();
        $this->actingAs($this->usuario([], ['CMS' => 'write']));

        $this->get('/admin/informes')
            ->assertOk()
            ->assertSee('Sistema Educativo')
            ->assertSee('Organizaciones e Instancias del Poder Popular (O.I.P.P)')
            ->assertSee('Administración Activa (A.A)');

        $pdf = function (string $nombre) {
            $ruta = tempnam(sys_get_temp_dir(), 'inf');
            file_put_contents($ruta, "%PDF-1.4\n%informe\n");

            return new \Illuminate\Http\UploadedFile($ruta, $nombre, 'application/pdf', null, true);
        };

        foreach (['escolar', 'gestion', 'activa'] as $idx => $seccion) {
            $this->post('/admin/informes', [
                'section' => $seccion,
                'period' => $idx === 2 ? 'semestral' : 'mensual',
                'year' => 2026,
                'label' => "Informe-$seccion-$idx",
                'pdf' => $pdf("inf-$seccion.pdf"),
            ])->assertSessionHas('ok');
        }

        $this->get('/sistema-educativo')->assertOk()->assertSee('Sistema Educativo')->assertSee('data-period="todos"', false)->assertSee('Informe-escolar-0');
        $this->get('/organizaciones-poder-popular')->assertOk()->assertSee('Organizaciones e Instancias del Poder Popular (O.I.P.P)')->assertSee('data-period="todos"', false)->assertSee('Informe-gestion-1');
        $this->get('/administracion-activa')->assertOk()->assertSee('Administración Activa (A.A)')->assertSee('data-period="todos"', false)->assertSee('Informe-activa-2');
    }

    public function test_crud_completo_informes_en_panel_web(): void
    {
        \Illuminate\Support\Facades\Storage::fake();

        $pdf = function (string $nombre) {
            $ruta = tempnam(sys_get_temp_dir(), 'inf');
            file_put_contents($ruta, "%PDF-1.4\n%$nombre\n");

            return new \Illuminate\Http\UploadedFile($ruta, $nombre, 'application/pdf', null, true);
        };

        $img = function (string $nombre) {
            $ruta = tempnam(sys_get_temp_dir(), 'img');
            file_put_contents($ruta, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

            return new \Illuminate\Http\UploadedFile($ruta, $nombre, 'image/png', null, true);
        };

        // Solo lectura no puede crear, editar ni eliminar.
        $this->actingAs($this->usuario([], ['CMS' => 'read']));
        $this->post('/admin/informes', [
            'section' => 'escolar',
            'period' => 'mensual',
            'year' => 2026,
            'label' => 'Bloqueado',
            'pdf' => $pdf('no.pdf'),
        ])->assertForbidden();

        // Con permiso de escritura crea y edita, pero no elimina.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['CMS' => 'write']));

        $this->post('/admin/informes', [
            'section' => 'escolar',
            'period' => 'mensual',
            'year' => 2026,
            'label' => 'Enero Inicial',
            'pdf' => $pdf('v1.pdf'),
            'imagen' => $img('portada1.png'),
        ])->assertSessionHas('ok');

        $creado = DB::table('web_report')->where('label', 'Enero Inicial')->first();
        $this->assertNotNull($creado);
        $this->assertNotNull($creado->image_path);
        $pdfOriginal = $creado->pdf_path;

        $this->get('/admin/informes')
            ->assertOk()
            ->assertSee('data-edit-informe', false)
            ->assertSee('data-confirm-delete', false)
            ->assertSee('Enero Inicial');

        // Editar metadatos sin subir nuevo PDF y quitando la imagen.
        $this->post("/admin/informes/{$creado->id}", [
            'section' => 'activa',
            'period' => 'semestral',
            'year' => 2025,
            'label' => 'I Semestre Editado',
            'quitar_imagen' => 1,
        ])->assertSessionHas('ok');

        $actualizado = DB::table('web_report')->find($creado->id);
        $this->assertSame('activa', $actualizado->section);
        $this->assertSame('semestral', $actualizado->period);
        $this->assertSame(2025, (int) $actualizado->year);
        $this->assertSame('I Semestre Editado', $actualizado->label);
        $this->assertSame($pdfOriginal, $actualizado->pdf_path);
        $this->assertNull($actualizado->image_path);

        $this->get('/administracion-activa')->assertOk()->assertSee('I Semestre Editado');
        $this->get('/sistema-educativo')->assertOk()->assertDontSee('I Semestre Editado');

        // Editar reemplazando el PDF.
        $this->post("/admin/informes/{$creado->id}", [
            'section' => 'gestion',
            'period' => 'trimestral',
            'year' => 2026,
            'label' => 'II Trimestre Nuevo PDF',
            'pdf' => $pdf('v2.pdf'),
        ])->assertSessionHas('ok');

        $conNuevoPdf = DB::table('web_report')->find($creado->id);
        $this->assertNotSame($pdfOriginal, $conNuevoPdf->pdf_path);
        \Illuminate\Support\Facades\Storage::assertMissing("informes/$pdfOriginal");
        \Illuminate\Support\Facades\Storage::assertExists("informes/{$conNuevoPdf->pdf_path}");

        // Solo lectura no puede eliminar.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['CMS' => 'read']));
        $this->post("/admin/informes/{$creado->id}/eliminar")->assertForbidden();

        // Con permiso de escritura en CMS sí se elimina el registro y su PDF.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->usuario([], ['CMS' => 'write']));
        $this->post("/admin/informes/{$creado->id}/eliminar")->assertSessionHas('ok');

        $this->assertNull(DB::table('web_report')->find($creado->id));
        \Illuminate\Support\Facades\Storage::assertMissing("informes/{$conNuevoPdf->pdf_path}");
    }
}
