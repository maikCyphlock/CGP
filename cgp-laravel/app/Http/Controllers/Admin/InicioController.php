<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InicioController extends Controller
{
    public function index(Request $request)
    {
        $cms = $request->user()->puede('CMS');
        $conteo = fn (bool $pub) => DB::table('cms_content as c')
            ->join('cms_content_type as t', 't.id', '=', 'c.content_type_id')
            ->where('t.code', '!=', 'ORG_CHART')
            ->where('c.published', $pub)
            ->count();

        return view('admin.inicio', [
            'r' => $request->user()->puede('STATS') ? MonitoreoController::resumen() : null,
            'publicados' => $cms ? $conteo(true) : null,
            'borradores' => $cms ? $conteo(false) : null,
            // Bitácora: últimas ediciones del contenido web y organigrama.
            'actividad' => $cms ? DB::table('cms_content as c')
                ->join('cms_content_type as t', 't.id', '=', 'c.content_type_id')
                ->join('staff_user as s', 's.id', '=', 'c.author_id')
                ->orderByDesc('c.updated_at')->limit(5)
                ->get(['c.id', 'c.title', 'c.published', 'c.updated_at', 't.code as tipo_code', DB::raw("s.first_name || ' ' || s.last_name as autor")]) : collect(),
        ]);
    }
}
