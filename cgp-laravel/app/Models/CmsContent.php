<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Modelo del contenido CMS (noticias, misión, visión) y su historial de versiones. */
class CmsContent extends Model
{
    protected $table = 'cms_content';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'content_type_id',
        'title',
        'body',
        'published',
        'published_at',
        'unpublished_at',
        'author_id',
    ];

    protected $casts = [
        'published' => 'boolean',
        'published_at' => 'datetime',
        'unpublished_at' => 'datetime',
    ];

    public static function listarConTipoYAutor(): Collection
    {
        return DB::table('cms_content as c')
            ->join('cms_content_type as t', 't.id', '=', 'c.content_type_id')
            ->join('staff_user as s', 's.id', '=', 'c.author_id')
            ->orderByDesc('c.updated_at')
            ->get([
                'c.id',
                'c.title',
                'c.published',
                'c.updated_at',
                't.name as tipo',
                DB::raw("s.first_name || ' ' || s.last_name as autor"),
            ]);
    }

    public static function tiposPublicos(): Collection
    {
        // Solo los tipos que la portada muestra; organigrama, cartelera y guía no salen del CMS.
        return DB::table('cms_content_type')
            ->whereIn('code', ['NEWS', 'MISSION', 'VISION'])
            ->orderBy('name')
            ->get();
    }

    public static function buscarPorUuid(string $id): object
    {
        abort_unless(Str::isUuid($id), 404);

        return DB::table('cms_content')->where('id', $id)->first() ?? abort(404);
    }

    public static function versionesDe(string $id): Collection
    {
        return DB::table('cms_content_version as v')
            ->join('staff_user as s', 's.id', '=', 'v.modified_by')
            ->where('v.content_id', $id)
            ->orderByDesc('v.modified_at')
            ->orderByDesc('v.id')
            ->get([
                'v.title',
                'v.modified_at',
                DB::raw("s.first_name || ' ' || s.last_name as autor"),
            ]);
    }

    public static function crearContenido(array $d, StaffUser $autor): string
    {
        $id = (string) Str::uuid();

        DB::table('cms_content')->insert([
            'id' => $id,
            'author_id' => $autor->id,
            'published_at' => $d['published'] ? now() : null,
        ] + $d);

        return $id;
    }

    /** Actualiza el contenido guardando la versión anterior en cms_content_version dentro de una transacción. */
    public static function actualizarConVersion(string $id, array $d, StaffUser $editor): void
    {
        abort_unless(Str::isUuid($id), 404);

        DB::transaction(function () use ($id, $d, $editor) {
            $actual = DB::table('cms_content')->where('id', $id)->lockForUpdate()->first() ?? abort(404);

            // Se guarda la versión anterior antes de sobrescribir.
            DB::table('cms_content_version')->insert([
                'content_id' => $id,
                'title' => $actual->title,
                'body' => $actual->body,
                'modified_by' => $editor->id,
            ]);

            DB::table('cms_content')->where('id', $id)->update($d + [
                // Al publicar, o al cambiar de tipo (p. ej. Misión → Noticia), cuenta como publicación nueva.
                // Misión y Visión muestran un solo registro (el más reciente): editarlas siempre lo pone al frente.
                'published_at' => $d['published'] && (! $actual->published || $d['content_type_id'] != $actual->content_type_id || static::esUnico($d['content_type_id']))
                    ? now()
                    : $actual->published_at,
                'unpublished_at' => $actual->published && ! $d['published'] ? now() : $actual->unpublished_at,
            ]);
        });
    }

    private static function esUnico($tipoId): bool
    {
        return DB::table('cms_content_type')
            ->where('id', $tipoId)
            ->whereIn('code', ['MISSION', 'VISION'])
            ->exists();
    }
}
