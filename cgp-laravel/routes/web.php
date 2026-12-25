<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\Admin\ContenidoController;
use App\Http\Controllers\Admin\InformeController;
use App\Http\Controllers\Admin\InicioController;
use App\Http\Controllers\Admin\MonitoreoController;
use App\Http\Controllers\Admin\NormativaController;
use App\Http\Controllers\Admin\OrganigramaController;
use App\Support\OrganigramaData;
use App\Http\Controllers\Oac\ExpedienteController;
use App\Http\Controllers\Oac\FuncionarioController;
use App\Http\Controllers\Oac\MensajesEstadoController;
use App\Http\Controllers\Oac\RemisionNotificacionController;
use App\Http\Controllers\Oac\ReporteController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\DenunciaController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Route::get('/', function () {
    // Contenido publicado desde el CMS; si no hay, la portada usa su texto fijo.
    $cms = DB::table('cms_content as c')
        ->join('cms_content_type as t', 't.id', '=', 'c.content_type_id')
        ->where('c.published', true)
        ->orderByDesc('c.published_at')
        ->get(['t.code', 'c.title', 'c.body', 'c.published_at'])
        ->groupBy('code');

    // El cuerpo se guarda como Markdown; se descarta el HTML crudo y los enlaces peligrosos.
    $md = ['html_input' => 'strip', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => "<br>\n"]];
    $html = fn ($c) => $c ? tap($c, fn ($c) => $c->html = Str::markdown($c->body, $md)) : null;

    return view('home', [
        'noticias' => $cms->get('NEWS', collect())
            ->concat($cms->get('IMPORTANT_NOTICE', collect()))
            ->sortByDesc('published_at')
            ->values()
            ->map($html),
        'mision' => $html($cms->get('MISSION')?->first()),
        'vision' => $html($cms->get('VISION')?->first()),
        'historia' => $html($cms->get('HISTORY')?->first()),
        'normativas' => NormativaController::publicas(),
    ]);
});

Route::get('/denuncias', [DenunciaController::class, 'create'])->name('denuncias.create');
Route::post('/denuncias', [DenunciaController::class, 'store'])->middleware('throttle:10,1')->name('denuncias.store');
Route::get('/denuncias/estado', [DenunciaController::class, 'estado'])->middleware('throttle:30,1')->name('denuncias.estado');
Route::match(['get', 'post'], '/denuncias/plantilla-exposicion/docx', [DenunciaController::class, 'descargarPlantillaDocx'])->middleware('throttle:30,1')->name('denuncias.plantilla.docx');
Route::match(['get', 'post'], '/denuncias/plantilla-exposicion/odt', [DenunciaController::class, 'descargarPlantillaOdt'])->middleware('throttle:30,1')->name('denuncias.plantilla.odt');
Route::post('/denuncias/{trackingCode}/confirmar-datos', [DenunciaController::class, 'confirmarDatos'])->middleware('throttle:10,1')->name('denuncias.confirmar-datos');
Route::get('/denuncias/{trackingCode}/planilla', [DenunciaController::class, 'planilla'])->middleware('throttle:10,1')->name('denuncias.planilla');

Route::get('/sistema-educativo', fn () => view('sistema_educativo', ['informes' => InformeController::publicos('escolar')]));
Route::get('/organizaciones-poder-popular', fn () => view('organizaciones_poder_popular', ['informes' => InformeController::publicos('gestion')]));
Route::get('/administracion-activa', fn () => view('administracion_activa', ['informes' => InformeController::publicos('activa')]));

// Compatibilidad con rutas anteriores
Route::get('/contraloria-escolar', fn () => view('sistema_educativo', ['informes' => InformeController::publicos('escolar')]));
Route::get('/gestion-comunitaria', fn () => view('organizaciones_poder_popular', ['informes' => InformeController::publicos('gestion')]));

// Archivos de informes publicados (PDF e imagen de vista previa).
Route::get('/media/informes/{archivo}', function (string $archivo) {
    abort_unless(DB::table('web_report')->where('pdf_path', $archivo)->orWhere('image_path', $archivo)->exists(), 404);

    return Storage::response("informes/$archivo", null, ['Cache-Control' => 'public, max-age=86400']);
})->where('archivo', '[A-Za-z0-9]{20,60}\.(pdf|jpg|jpeg|png|webp)')->name('media.informe');

// Documentos PDF subidos para la Base Normativa.
Route::get('/media/normativas/{archivo}', function (string $archivo) {
    abort_unless(DB::table('web_normativa')->where('pdf_path', $archivo)->exists(), 404);

    return Storage::response("normativas/$archivo", null, ['Cache-Control' => 'public, max-age=86400']);
})->where('archivo', '[A-Za-z0-9]{20,60}\.pdf')->name('media.normativa');

// Fotografías subidas para el Organigrama institucional.
Route::get('/media/organigrama/{archivo}', function (string $archivo) {
    abort_unless(Storage::exists("organigrama/$archivo"), 404);

    return Storage::response("organigrama/$archivo", null, ['Cache-Control' => 'public, max-age=86400']);
})->where('archivo', '[A-Za-z0-9]{20,60}\.(jpg|jpeg|png|webp)')->name('media.organigrama');

Route::get('/organigrama', fn () => view('organigrama', ['nodos' => OrganigramaData::actual()]));

// Dos backoffice separados, cada uno con su URL, su login y su inicio:
//   /oac   → Oficina de Atención al Ciudadano (denuncias, quejas y reclamos)
//   /admin → Administración del sistema (accesos, usuarios, portal web y monitoreo)
// La misma cuenta puede entrar a ambos si tiene privilegios en los dos.
Route::redirect('/login', '/admin/login');
foreach (['oac', 'admin'] as $mod) {
    Route::middleware('guest')->prefix($mod)->group(function () use ($mod) {
        Route::get('/login', [AuthController::class, 'create'])->name("$mod.login");
        Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:20,1');
    });
    Route::post("/$mod/logout", [AuthController::class, 'destroy'])->middleware('auth')->name("$mod.logout");
}

// ───────────── OAC ─────────────
Route::middleware(['auth', 'modulo:oac'])->prefix('oac')->name('oac.')->group(function () {
    Route::get('/', [ExpedienteController::class, 'inicio'])->name('inicio');

    Route::middleware('permiso:CASES,read')->group(function () {
        Route::get('/expedientes', [ExpedienteController::class, 'index'])->name('expedientes.index');
        Route::get('/expedientes/{expediente}', [ExpedienteController::class, 'show'])->whereUuid('expediente')->name('expedientes.show');
        Route::get('/expedientes/{expediente}/archivos/{archivo}', [ExpedienteController::class, 'archivo'])->whereUuid(['expediente', 'archivo'])->name('expedientes.archivo');
        Route::get('/expedientes/{expediente}/informe-valoracion', [ExpedienteController::class, 'informeValoracion'])->whereUuid('expediente')->name('expedientes.informeValoracion');
        Route::get('/expedientes/{expediente}/planillas/{version}/pdf', [ExpedienteController::class, 'planillaVersion'])->whereUuid('expediente')->whereNumber('version')->name('expedientes.planillaVersion');
    });
    Route::post('/expedientes/{expediente}/actuar', [ExpedienteController::class, 'actuar'])->whereUuid('expediente')->middleware('permiso:CASES,write')->name('expedientes.actuar');
    Route::post('/expedientes/{expediente}/confirmar-datos', [ExpedienteController::class, 'confirmarDatos'])->whereUuid('expediente')->middleware('permiso:CASES,write')->name('expedientes.confirmarDatos');
    Route::post('/expedientes/{expediente}/completar-planilla', [ExpedienteController::class, 'completarPlanilla'])->whereUuid('expediente')->middleware('permiso:CASES,write')->name('expedientes.completarPlanilla');
    Route::post('/expedientes/{expediente}/clasificar', [ExpedienteController::class, 'clasificar'])->whereUuid('expediente')->middleware('permiso:CLASSIFY,write')->name('expedientes.clasificar');
    Route::post('/expedientes/{expediente}/asignar', [ExpedienteController::class, 'asignar'])->whereUuid('expediente')->middleware('permiso:CASES,write')->name('expedientes.asignar');
    Route::post('/expedientes/{expediente}/recaudos-fisicos', [ExpedienteController::class, 'recaudosFisicos'])->whereUuid('expediente')->middleware('permiso:CASES,write')->name('expedientes.recaudosFisicos');
    Route::post('/expedientes/{expediente}/validar-comparecencia', [ExpedienteController::class, 'validarComparecencia'])->whereUuid('expediente')->middleware('permiso:CASES,write')->name('expedientes.validarComparecencia');
    Route::post('/expedientes/{expediente}/derivar', [RemisionNotificacionController::class, 'storeRemision'])->whereUuid('expediente')->middleware('permiso:CLASSIFY,write')->name('expedientes.derivar');
    Route::post('/expedientes/{expediente}/respuesta-ciudadana', [RemisionNotificacionController::class, 'storeNotificacion'])->whereUuid('expediente')->middleware('permiso:CASES,write')->name('expedientes.respuestaCiudadana');

    Route::get('/reportes', [ReporteController::class, 'index'])->middleware('permiso:REPORTS,read')->name('reportes');

    // Mensajes al ciudadano por estado (sin costo) y directorio de funcionarios
    Route::middleware('permiso:CATALOGS,read')->group(function () {
        Route::get('/mensajes-estado', [MensajesEstadoController::class, 'index'])->name('mensajes_estado.index');
        Route::get('/funcionarios', [FuncionarioController::class, 'index'])->name('funcionarios.index');
    });
    Route::middleware('permiso:CATALOGS,write')->group(function () {
        Route::post('/mensajes-estado/{codigo}', [MensajesEstadoController::class, 'update'])->name('mensajes_estado.update');
        Route::post('/funcionarios', [FuncionarioController::class, 'store'])->name('funcionarios.store');
        Route::post('/funcionarios/{funcionario}', [FuncionarioController::class, 'update'])->whereNumber('funcionario')->name('funcionarios.update');
    });

    // Catálogos de la OAC (tipos de trámite, irregularidades, unidades de derivación…)
    Route::middleware('permiso:CATALOGS,read')->group(function () {
        Route::get('/catalogos', [CatalogoController::class, 'index'])->name('catalogos.index');
        Route::get('/catalogos/{slug}', [CatalogoController::class, 'show'])->name('catalogos.show');
    });
    Route::middleware('permiso:CATALOGS,write')->group(function () {
        Route::post('/catalogos/{slug}', [CatalogoController::class, 'store'])->name('catalogos.store');
        Route::post('/catalogos/{slug}/{id}', [CatalogoController::class, 'update'])->whereNumber('id')->name('catalogos.update');
    });
});

// ───────────── Administración ─────────────
Route::middleware(['auth', 'modulo:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [InicioController::class, 'index'])->name('inicio');

    // Monitoreo del sistema
    Route::middleware('permiso:STATS,read')->group(function () {
        Route::get('/monitoreo', [MonitoreoController::class, 'index'])->name('monitoreo');
    });
    Route::middleware('permiso:ACCESS,write')->group(function () {
        Route::post('/monitoreo/sesiones/{id}/cerrar', [MonitoreoController::class, 'cerrarSesion'])->name('monitoreo.cerrar');
        Route::post('/monitoreo/usuarios/{usuario}/desbloquear', [MonitoreoController::class, 'desbloquear'])->whereUuid('usuario')->name('monitoreo.desbloquear');
    });

    // Usuarios y accesos
    Route::middleware('permiso:USERS,read')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/nuevo', [UsuarioController::class, 'create'])->middleware('permiso:USERS,write')->name('usuarios.create');
        Route::get('/usuarios/{usuario}', [UsuarioController::class, 'show'])->whereUuid('usuario')->name('usuarios.show');
    });
    Route::middleware('permiso:USERS,write')->group(function () {
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::post('/usuarios/{usuario}/estado', [UsuarioController::class, 'estado'])->whereUuid('usuario')->name('usuarios.estado');
    });
    Route::post('/usuarios/{usuario}/permisos', [UsuarioController::class, 'permisos'])->whereUuid('usuario')->middleware('permiso:ACCESS,write')->name('usuarios.permisos');

    // Cargos del personal (los administra quien gestiona usuarios)
    Route::middleware('permiso:USERS,read')->group(function () {
        Route::get('/catalogos', [CatalogoController::class, 'index'])->name('catalogos.index');
        Route::get('/catalogos/{slug}', [CatalogoController::class, 'show'])->name('catalogos.show');
    });
    Route::middleware('permiso:USERS,write')->group(function () {
        Route::post('/catalogos/{slug}', [CatalogoController::class, 'store'])->name('catalogos.store');
        Route::post('/catalogos/{slug}/{id}', [CatalogoController::class, 'update'])->whereNumber('id')->name('catalogos.update');
    });

    // Contenido de la página web
    Route::middleware('permiso:CMS,read')->group(function () {
        Route::get('/contenidos', [ContenidoController::class, 'index'])->name('contenidos.index');
        Route::get('/contenidos/nuevo', [ContenidoController::class, 'create'])->middleware('permiso:CMS,write')->name('contenidos.create');
        Route::get('/contenidos/{id}', [ContenidoController::class, 'edit'])->whereUuid('id')->name('contenidos.edit');
    });
    Route::middleware('permiso:CMS,write')->group(function () {
        Route::post('/contenidos', [ContenidoController::class, 'store'])->name('contenidos.store');
        Route::post('/contenidos/{id}', [ContenidoController::class, 'update'])->whereUuid('id')->name('contenidos.update');
        Route::post('/contenidos/{id}/eliminar', [ContenidoController::class, 'destroy'])->whereUuid('id')->name('contenidos.destroy');
        Route::post('/informes', [InformeController::class, 'store'])->name('informes.store');
        Route::post('/informes/{id}', [InformeController::class, 'update'])->whereNumber('id')->name('informes.update');
        Route::post('/informes/{id}/eliminar', [InformeController::class, 'destroy'])->whereNumber('id')->name('informes.destroy');
    });
    Route::get('/informes', [InformeController::class, 'index'])->middleware('permiso:CMS,read')->name('informes.index');

    // Base Normativa
    Route::get('/base-normativa', [NormativaController::class, 'index'])->middleware('permiso:CMS,read')->name('normativas.index');
    Route::middleware('permiso:CMS,write')->group(function () {
        Route::post('/base-normativa', [NormativaController::class, 'store'])->name('normativas.store');
        Route::post('/base-normativa/{id}', [NormativaController::class, 'update'])->whereNumber('id')->name('normativas.update');
        Route::post('/base-normativa/{id}/eliminar', [NormativaController::class, 'destroy'])->whereNumber('id')->name('normativas.destroy');
    });

    // Organigrama institucional
    Route::get('/organigrama', [OrganigramaController::class, 'index'])->middleware('permiso:CMS,read')->name('organigrama.index');
    Route::middleware('permiso:CMS,write')->group(function () {
        Route::post('/organigrama', [OrganigramaController::class, 'update'])->name('organigrama.update');
        Route::post('/organigrama/restablecer', [OrganigramaController::class, 'reset'])->name('organigrama.reset');
    });
});
