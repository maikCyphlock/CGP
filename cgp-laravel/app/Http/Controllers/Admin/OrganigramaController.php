<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\OrganigramaData;
use Illuminate\Http\Request;

/** Editor visual del organigrama institucional publicado en /organigrama. */
class OrganigramaController extends Controller
{
    public function index()
    {
        return view('admin.organigrama', [
            'nodos' => OrganigramaData::actual(),
            'registro' => OrganigramaData::registroActual(),
            'historial' => OrganigramaData::historialVisual(),
            'vacanteAsset' => OrganigramaData::VACANTE_ASSET,
            'vacanteUrl' => asset(OrganigramaData::VACANTE_ASSET),
        ]);
    }

    public function update(Request $request)
    {
        $defaults = OrganigramaData::defaults();
        $rules = [
            'nodos' => 'required|array',
            'fotos' => 'nullable|array',
            'fotos.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'subfotos' => 'nullable|array',
            'subfotos.*' => 'nullable|array',
            'subfotos.*.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ];
        $attrs = [];

        foreach ($defaults as $id => $def) {
            $rules["nodos.$id.etiqueta"] = 'required|string|max:100';
            $rules["nodos.$id.titulo"] = 'required|string|max:150';
            $rules["nodos.$id.nombre"] = 'required|string|max:120';
            $rules["nodos.$id.desc"] = 'required|string|max:2000';
            $rules["nodos.$id.foto_actual"] = 'nullable|string|max:200';
            $rules["nodos.$id.subperfiles"] = 'nullable|array|max:12';
            $rules["nodos.$id.subperfiles.*.nombre"] = 'required|string|max:120';
            $rules["nodos.$id.subperfiles.*.cargo"] = 'required|string|max:120';
            $rules["nodos.$id.subperfiles.*.desc"] = 'required|string|max:1000';
            $rules["nodos.$id.subperfiles.*.foto_actual"] = 'nullable|string|max:200';

            $attrs["nodos.$id.etiqueta"] = "etiqueta de {$def['etiqueta']}";
            $attrs["nodos.$id.titulo"] = "título de {$def['etiqueta']}";
            $attrs["nodos.$id.nombre"] = "nombre en {$def['etiqueta']}";
            $attrs["nodos.$id.desc"] = "descripción de {$def['etiqueta']}";
        }

        $request->validate($rules, [
            'required' => 'Falta el campo :attribute.',
            'max' => 'El campo :attribute es demasiado largo.',
            'image' => 'La fotografía debe ser una imagen válida.',
            'mimes' => 'La fotografía debe ser JPG, PNG o WebP.',
            'fotos.*.max' => 'Cada fotografía puede pesar como máximo 4 MB.',
            'subfotos.*.*.max' => 'Cada fotografía de subperfil puede pesar como máximo 4 MB.',
        ], $attrs);

        $permitidas = collect($defaults)
            ->flatMap(fn ($d) => array_merge([$d['foto']], array_column($d['subperfiles'], 'foto')))
            ->unique()
            ->values()
            ->all();

        $actuales = OrganigramaData::actual();
        $nodosIn = $request->input('nodos', []);
        $limpios = [];

        foreach ($defaults as $id => $def) {
            $in = $nodosIn[$id] ?? [];
            $fotoActual = (string) ($in['foto_actual'] ?? ($actuales[$id]['foto'] ?? $def['foto']));
            if (! OrganigramaData::esFotoValida($fotoActual, $permitidas)) {
                $fotoActual = $def['foto'];
            }
            if ($request->hasFile("fotos.$id")) {
                $fotoActual = 'storage:'.basename($request->file("fotos.$id")->store('organigrama'));
            }

            $subsLimpios = [];
            foreach (array_values($in['subperfiles'] ?? []) as $idx => $sub) {
                $defSubFoto = $def['subperfiles'][$idx]['foto'] ?? OrganigramaData::VACANTE_ASSET;
                $subFotoActual = (string) ($sub['foto_actual'] ?? $defSubFoto);
                if (! OrganigramaData::esFotoValida($subFotoActual, $permitidas)) {
                    $subFotoActual = $defSubFoto;
                }
                if ($request->hasFile("subfotos.$id.$idx")) {
                    $subFotoActual = 'storage:'.basename($request->file("subfotos.$id.$idx")->store('organigrama'));
                }
                $subsLimpios[] = [
                    'nombre' => trim((string) ($sub['nombre'] ?? '')),
                    'cargo' => trim((string) ($sub['cargo'] ?? '')),
                    'desc' => trim((string) ($sub['desc'] ?? '')),
                    'foto' => $subFotoActual,
                ];
            }

            $limpios[$id] = [
                'etiqueta' => trim((string) ($in['etiqueta'] ?? $def['etiqueta'])),
                'titulo' => trim((string) ($in['titulo'] ?? $def['titulo'])),
                'nombre' => trim((string) ($in['nombre'] ?? $def['nombre'])),
                'desc' => trim((string) ($in['desc'] ?? $def['desc'])),
                'foto' => $fotoActual,
                'subperfiles' => $subsLimpios,
            ];
        }

        $cambios = OrganigramaData::guardar($limpios, $request->user()->id);
        $etiquetas = array_column($cambios, 'cargo');
        $mensaje = $etiquetas !== []
            ? 'Organigrama actualizado: '.implode(', ', $etiquetas).'.'
            : 'Organigrama guardado sin cambios pendientes.';

        return back()
            ->with('ok', $mensaje)
            ->with('org_foco', $cambios[0]['id'] ?? null);
    }

    public function reset(Request $request)
    {
        $defaults = OrganigramaData::defaults();
        $limpios = [];
        foreach ($defaults as $id => $def) {
            $limpios[$id] = [
                'etiqueta' => $def['etiqueta'],
                'titulo' => $def['titulo'],
                'nombre' => $def['nombre'],
                'desc' => $def['desc'],
                'foto' => $def['foto'],
                'subperfiles' => $def['subperfiles'],
            ];
        }

        OrganigramaData::guardar($limpios, $request->user()->id, true);

        return back()->with('ok', 'Organigrama restablecido a los datos institucionales originales.');
    }
}
