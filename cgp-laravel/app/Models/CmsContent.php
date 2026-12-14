<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Modelo del contenido CMS de la página web y su historial de versiones. */
class CmsContent extends Model
{
    use HasUuids;

    protected $table = 'cms_content';

    protected $fillable = [
        'id',
        'content_type_id',
        'author_id',
        'title',
        'body',
        'published',
        'published_at',
        'unpublished_at',
    ];

    protected $casts = [
        'published' => 'boolean',
        'published_at' => 'datetime',
        'unpublished_at' => 'datetime',
    ];

    public static function listarConAutor(): Collection
    {
        return DB::table('cms_content as c')
            ->join('cms_content_type as t', 't.id', '=', 'c.content_type_id')
            ->join('staff_user as s', 's.id', '=', 'c.author_id')
            ->where('t.code', '!=', 'ORG_CHART')
            ->orderByDesc('c.updated_at')
            ->get([
                'c.id',
                'c.title',
                'c.published',
                'c.updated_at',
                't.code as tipo_code',
                't.name as tipo',
                DB::raw("s.first_name || ' ' || s.last_name as autor"),
            ]);
    }

    public static function tiposPublicables(): Collection
    {
        foreach ([
            ['code' => 'IMPORTANT_NOTICE', 'name' => 'Aviso importante'],
            ['code' => 'HISTORY', 'name' => 'Historia'],
        ] as $tipo) {
            if (! DB::table('cms_content_type')->where('code', $tipo['code'])->exists()) {
                DB::table('cms_content_type')->insertOrIgnore($tipo);
            }
        }

        // Solo los tipos que la portada muestra; organigrama, cartelera y guía no salen del CMS.
        return DB::table('cms_content_type')
            ->whereIn('code', ['NEWS', 'IMPORTANT_NOTICE', 'MISSION', 'VISION', 'HISTORY'])
            ->orderByRaw("CASE code WHEN 'NEWS' THEN 1 WHEN 'IMPORTANT_NOTICE' THEN 2 WHEN 'MISSION' THEN 3 WHEN 'VISION' THEN 4 WHEN 'HISTORY' THEN 5 ELSE 6 END")
            ->get();
    }

    public static function versionesDe(string $id): Collection
    {
        return DB::table('cms_content_version as v')
            ->join('staff_user as s', 's.id', '=', 'v.modified_by')
            ->where('v.content_id', $id)
            ->orderByDesc('v.modified_at')
            ->orderByDesc('v.id')
            ->get(['v.title', 'v.modified_at', DB::raw("s.first_name || ' ' || s.last_name as autor")]);
    }

    public static function crearContenido(array $d, string $authorId): string
    {
        $id = (string) Str::uuid();

        DB::table('cms_content')->insert([
            'id' => $id,
            'author_id' => $authorId,
            'published_at' => $d['published'] ? now() : null,
        ] + $d);

        return $id;
    }

    /** Actualiza un contenido guardando su versión anterior dentro de una transacción. */
    public static function actualizarConVersion(string $id, array $d, string $userId): bool
    {
        return DB::transaction(function () use ($id, $d, $userId) {
            $actual = DB::table('cms_content')->where('id', $id)->lockForUpdate()->first();
            if (! $actual) {
                return false;
            }

            // Se guarda la versión anterior antes de sobrescribir.
            DB::table('cms_content_version')->insert([
                'content_id' => $id,
                'title' => $actual->title,
                'body' => $actual->body,
                'modified_by' => $userId,
            ]);

            DB::table('cms_content')->where('id', $id)->update($d + [
                // Al publicar, o al cambiar de tipo (p. ej. Misión → Noticia), cuenta como publicación nueva.
                // Misión y Visión muestran un solo registro (el más reciente): editarlas siempre lo pone al frente.
                'published_at' => $d['published'] && (! $actual->published || $d['content_type_id'] != $actual->content_type_id || self::esTipoUnico($d['content_type_id']))
                    ? now()
                    : $actual->published_at,
                'unpublished_at' => $actual->published && ! $d['published']
                    ? now()
                    : $actual->unpublished_at,
            ]);

            return true;
        });
    }

    public static function esTipoUnico($tipoId): bool
    {
        return DB::table('cms_content_type')
            ->where('id', $tipoId)
            ->whereIn('code', ['MISSION', 'VISION', 'HISTORY'])
            ->exists();
    }

    /** Elimina un contenido junto con su historial de versiones dentro de una transacción. */
    public static function eliminarConVersiones(string $id): bool
    {
        return DB::transaction(function () use ($id) {
            $actual = DB::table('cms_content')->where('id', $id)->lockForUpdate()->first();
            if (! $actual) {
                return false;
            }

            DB::table('cms_content_version')->where('content_id', $id)->delete();
            DB::table('cms_content')->where('id', $id)->delete();

            return true;
        });
    }
}
