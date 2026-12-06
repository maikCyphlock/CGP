<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Contenido de la página web (noticias, misión, visión…) con historial de versiones. */
class ContenidoController extends Controller
{
    public function index()
    {
        return view('admin.contenidos', [
            'items' => CmsContent::listarConAutor(),
        ]);
    }

    public function create()
    {
        return view('admin.contenido', ['item' => null, 'tipos' => $this->tipos(), 'versiones' => collect()]);
    }

    public function store(Request $request)
    {
        $d = $this->validar($request);
        $id = CmsContent::crearContenido($d, $request->user()->id);

        return redirect()->route('admin.contenidos.edit', $id)->with('ok', $d['published'] ? 'Contenido creado y publicado.' : 'Contenido guardado como borrador.');
    }

    public function edit(string $id)
    {
        $item = $this->buscar($id);
        $orgTypeId = \Illuminate\Support\Facades\DB::table('cms_content_type')->where('code', 'ORG_CHART')->value('id');
        if ($orgTypeId && (int) $item->content_type_id === (int) $orgTypeId) {
            return redirect()->route('admin.organigrama.index');
        }

        return view('admin.contenido', [
            'item' => $item,
            'tipos' => $this->tipos(),
            'versiones' => CmsContent::versionesDe($id),
        ]);
    }

    public function update(Request $request, string $id)
    {
        abort_unless(Str::isUuid($id), 404);
        $d = $this->validar($request);

        $actualizado = CmsContent::actualizarConVersion($id, $d, $request->user()->id);
        abort_unless($actualizado, 404);

        return redirect()->route('admin.contenidos.edit', $id)->with('ok', 'Contenido actualizado.');
    }

    public function destroy(string $id)
    {
        abort_unless(Str::isUuid($id), 404);
        abort_unless(CmsContent::eliminarConVersiones($id), 404);

        return redirect()->route('admin.contenidos.index')->with('ok', 'Contenido eliminado.');
    }

    private function validar(Request $request): array
    {
        $d = $request->validate([
            'content_type_id' => ['required', Rule::in($this->tipos()->pluck('id'))],
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:50000',
        ], [
            'required' => 'Falta el campo :attribute.',
            'title.max' => 'El título es demasiado largo.',
            'body.max' => 'El contenido es demasiado largo.',
        ], ['content_type_id' => 'tipo de contenido', 'title' => 'título', 'body' => 'contenido']);

        return $d + ['published' => $request->boolean('published')];
    }

    private function tipos()
    {
        return CmsContent::tiposPublicables();
    }

    private function buscar(string $id): object
    {
        abort_unless(Str::isUuid($id), 404);

        return CmsContent::findOrFail($id);
    }
}
