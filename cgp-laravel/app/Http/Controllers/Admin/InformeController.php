<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebReport;
use Illuminate\Http\Request;

/** Informes (PDF + imagen de vista previa) de Contraloría Escolar y Gestión Comunitaria. */
class InformeController extends Controller
{
    public function index()
    {
        return view('admin.informes', [
            'items' => WebReport::listarOrdenados(),
            'secciones' => WebReport::SECCIONES,
            'periodos' => WebReport::PERIODOS,
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'section' => 'required|in:'.implode(',', array_keys(WebReport::SECCIONES)),
            'period' => 'required|in:'.implode(',', array_keys(WebReport::PERIODOS)),
            'year' => 'required|integer|between:2000,2100',
            'label' => 'required|string|max:60',
            'pdf' => 'required|file|mimes:pdf|max:20480',
            'imagen' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'required' => 'Falta el campo :attribute.',
            'pdf.mimes' => 'El informe debe ser un PDF.',
            'pdf.max' => 'El PDF pesa más de 20 MB.',
            'imagen.max' => 'La imagen pesa más de 4 MB.',
            'imagen.mimes' => 'La imagen debe ser JPG, PNG o WebP.',
        ], ['section' => 'sección', 'period' => 'período', 'year' => 'año', 'label' => 'nombre del período']);

        $pdfPath = basename($request->file('pdf')->store('informes'));
        $imagePath = $request->file('imagen') ? basename($request->file('imagen')->store('informes')) : null;

        WebReport::crearInforme($d, $pdfPath, $imagePath, $request->user());

        return back()->with('ok', 'Informe publicado.');
    }

    public function destroy(int $id)
    {
        WebReport::eliminarConArchivos($id);

        return back()->with('ok', 'Informe eliminado.');
    }

    /** Filas para la tabla pública de una sección, agrupadas por período. */
    public static function publicos(string $seccion): array
    {
        return WebReport::publicosPorSeccion($seccion);
    }
}
