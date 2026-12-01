<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Modelo de informes públicos (PDF + imagen de vista previa). */
class WebReport extends Model
{
    public const SECCIONES = ['escolar' => 'Contraloría Escolar', 'gestion' => 'Gestión Comunitaria'];

    public const PERIODOS = ['mensual' => 'Mensual', 'trimestral' => 'Trimestral', 'semestral' => 'Semestral', 'anual' => 'Anual'];

    protected $table = 'web_report';

    public static function listarOrdenados(): Collection
    {
        return DB::table('web_report')
            ->orderBy('section')
            ->orderByDesc('year')
            ->orderByDesc('created_at')
            ->get();
    }

    public static function crearInforme(array $d, string $pdfPath, ?string $imagePath, StaffUser $autor): void
    {
        DB::table('web_report')->insert([
            'section' => $d['section'],
            'period' => $d['period'],
            'year' => $d['year'],
            'label' => $d['label'],
            'pdf_path' => $pdfPath,
            'image_path' => $imagePath,
            'author_id' => $autor->id,
        ]);
    }

    public static function eliminarConArchivos(int $id): void
    {
        $r = DB::table('web_report')->where('id', $id)->first() ?? abort(404);
        DB::table('web_report')->where('id', $id)->delete();
        Storage::delete(array_filter([
            "informes/{$r->pdf_path}",
            $r->image_path ? "informes/{$r->image_path}" : null,
        ]));
    }

    /** Filas para la tabla pública de una sección, agrupadas por período. */
    public static function publicosPorSeccion(string $seccion): array
    {
        $url = fn ($f) => $f ? route('media.informe', $f) : null;

        return DB::table('web_report')
            ->where('section', $seccion)
            ->orderByDesc('year')
            ->orderBy('created_at')
            ->get()
            ->groupBy('period')
            ->map(fn ($rows) => $rows->map(fn ($r) => [
                'year' => $r->year,
                'month' => $r->label,
                'pdf' => $url($r->pdf_path),
                'img' => $url($r->image_path),
            ])->values())
            ->toArray() + array_fill_keys(array_keys(self::PERIODOS), []);
    }
}
