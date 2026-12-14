<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Gestión de leyes, reglamentos y ordenanzas de la Base Normativa del portal público. */
class NormativaController extends Controller
{
    public function index()
    {
        return view('admin.normativas', [
            'items' => DB::table('web_normativa')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($r) => $this->presentar($r)),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'title' => 'required|string|max:250',
            'gazette' => 'required|string|max:120',
            'source_type' => 'required|in:pdf,url',
            'pdf' => 'required_if:source_type,pdf|nullable|file|mimes:pdf|max:20480',
            'external_url' => 'required_if:source_type,url|nullable|url|max:500',
        ], [
            'required' => 'Falta el campo :attribute.',
            'required_if' => 'Debe adjuntar o indicar el :attribute según la opción seleccionada.',
            'pdf.mimes' => 'La normativa debe ser un archivo PDF.',
            'pdf.max' => 'El PDF pesa más de 20 MB.',
            'external_url.url' => 'Ingrese un enlace válido (debe comenzar con http:// o https://).',
        ], [
            'title' => 'título de la normativa',
            'gazette' => 'gaceta o referencia',
            'source_type' => 'tipo de documento',
            'pdf' => 'archivo PDF',
            'external_url' => 'enlace externo',
        ]);

        $pdfPath = null;
        $externalUrl = null;
        if ($d['source_type'] === 'pdf' && $request->hasFile('pdf')) {
            $pdfPath = basename($request->file('pdf')->store('normativas'));
        } else {
            $externalUrl = trim((string) $d['external_url']);
        }

        DB::table('web_normativa')->insert([
            'title' => trim($d['title']),
            'gazette' => trim($d['gazette']),
            'pdf_path' => $pdfPath,
            'external_url' => $externalUrl,
            'sort_order' => 0,
            'author_id' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('ok', 'Normativa publicada en el portal.');
    }

    public function update(Request $request, int $id)
    {
        $actual = DB::table('web_normativa')->where('id', $id)->first() ?? abort(404);

        $d = $request->validate([
            'title' => 'required|string|max:250',
            'gazette' => 'required|string|max:120',
            'source_type' => 'required|in:keep,pdf,url',
            'pdf' => 'required_if:source_type,pdf|nullable|file|mimes:pdf|max:20480',
            'external_url' => 'required_if:source_type,url|nullable|url|max:500',
        ], [
            'required' => 'Falta el campo :attribute.',
            'required_if' => 'Debe adjuntar o indicar el :attribute según la opción seleccionada.',
            'pdf.mimes' => 'La normativa debe ser un archivo PDF.',
            'pdf.max' => 'El PDF pesa más de 20 MB.',
            'external_url.url' => 'Ingrese un enlace válido (debe comenzar con http:// o https://).',
        ], [
            'title' => 'título de la normativa',
            'gazette' => 'gaceta o referencia',
            'source_type' => 'tipo de documento',
            'pdf' => 'archivo PDF',
            'external_url' => 'enlace externo',
        ]);

        $pdfPath = $actual->pdf_path;
        $externalUrl = $actual->external_url;

        if ($d['source_type'] === 'pdf' && $request->hasFile('pdf')) {
            if ($actual->pdf_path) {
                Storage::delete("normativas/{$actual->pdf_path}");
            }
            $pdfPath = basename($request->file('pdf')->store('normativas'));
            $externalUrl = null;
        } elseif ($d['source_type'] === 'url') {
            if ($actual->pdf_path) {
                Storage::delete("normativas/{$actual->pdf_path}");
            }
            $pdfPath = null;
            $externalUrl = trim((string) $d['external_url']);
        }

        DB::table('web_normativa')->where('id', $id)->update([
            'title' => trim($d['title']),
            'gazette' => trim($d['gazette']),
            'pdf_path' => $pdfPath,
            'external_url' => $externalUrl,
            'author_id' => $request->user()->id,
            'updated_at' => now(),
        ]);

        return back()->with('ok', 'Normativa actualizada.');
    }

    public function destroy(int $id)
    {
        $r = DB::table('web_normativa')->where('id', $id)->first() ?? abort(404);
        DB::table('web_normativa')->where('id', $id)->delete();
        if ($r->pdf_path) {
            Storage::delete("normativas/{$r->pdf_path}");
        }

        return back()->with('ok', 'Normativa eliminada.');
    }

    /** Normativas ordenadas para la sección Base Normativa del portal público. */
    public static function publicas(): Collection
    {
        if (! Schema::hasTable('web_normativa')) {
            return collect();
        }

        return DB::table('web_normativa')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(function ($r) {
                $url = self::resolverUrl($r);

                return [
                    'titulo' => $r->title,
                    'gaceta' => $r->gazette,
                    'url' => $url,
                    'es_pdf' => str_ends_with(strtolower($url), '.pdf'),
                ];
            });
    }

    private function presentar(object $r): object
    {
        $url = self::resolverUrl($r);
        $r->resolved_url = $url;
        $r->es_pdf = str_ends_with(strtolower($url), '.pdf');
        $r->tipo_fuente = $r->pdf_path
            ? 'pdf_subido'
            : (str_starts_with((string) $r->external_url, 'http') ? 'enlace' : 'archivo_portal');

        return $r;
    }

    private static function resolverUrl(object $r): string
    {
        if ($r->pdf_path) {
            return route('media.normativa', $r->pdf_path);
        }

        $ext = (string) ($r->external_url ?? '');
        if ($ext !== '' && (str_starts_with($ext, 'http://') || str_starts_with($ext, 'https://'))) {
            return $ext;
        }

        return $ext !== '' ? asset(ltrim($ext, '/')) : '#';
    }
}
