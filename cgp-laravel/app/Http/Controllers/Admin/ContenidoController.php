<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Contenido de la página web (noticias, misión, visión…) con historial de versiones. */
class ContenidoController extends Controller
{
    public function index()
    {
        return view('admin.contenidos', [
            'items' => CmsContent::listarConTipoYAutor(),
        ]);
    }

    public function create()
    {
        return view('admin.contenido', [
            'item' => null,
            'tipos' => CmsContent::tiposPublicos(),
            'versiones' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $this->validar($request);
        $id = CmsContent::crearContenido($d, $request->user());

        return redirect()
            ->route('admin.contenidos.edit', $id)
            ->with('ok', $d['published'] ? 'Contenido creado y publicado.' : 'Contenido guardado como borrador.');
    }

    public function edit(string $id)
    {
        return view('admin.contenido', [
            'item' => CmsContent::buscarPorUuid($id),
            'tipos' => CmsContent::tiposPublicos(),
            'versiones' => CmsContent::versionesDe($id),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $d = $this->validar($request);
        CmsContent::actualizarConVersion($id, $d, $request->user());

        return redirect()->route('admin.contenidos.edit', $id)->with('ok', 'Contenido actualizado.');
    }

    private function validar(Request $request): array
    {
        $d = $request->validate([
            'content_type_id' => ['required', Rule::in(CmsContent::tiposPublicos()->pluck('id'))],
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:50000',
        ], [
            'required' => 'Falta el campo :attribute.',
            'title.max' => 'El título es demasiado largo.',
            'body.max' => 'El contenido es demasiado largo.',
        ], ['content_type_id' => 'tipo de contenido', 'title' => 'título', 'body' => 'contenido']);

        return $d + ['published' => $request->boolean('published')];
    }
}
