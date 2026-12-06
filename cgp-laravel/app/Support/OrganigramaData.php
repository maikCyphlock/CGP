<?php

namespace App\Support;

use App\Models\CmsContent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Estructura y persistencia del Organigrama institucional (sincronizado con /organigrama y /admin/organigrama). */
class OrganigramaData
{
    public const VACANTE_ASSET = 'assets/img/siluetavacante.jpeg';

    public static function defaults(): array
    {
        return [
            'contralor' => [
                'id' => 'contralor',
                'nivel' => 1,
                'estilo' => 'superior',
                'etiqueta' => 'DESPACHO DEL CONTRALOR',
                'titulo' => 'Órgano Rector Superior – Despacho del Contralor',
                'nombre' => 'ABG. LEONEL LUCENA',
                'desc' => 'El vértice estratégico y la máxima instancia de gobernanza institucional. Ejerce el liderazgo directivo, la representación legal y la toma de decisiones vinculantes, dictando las directrices maestras que orientan la política de control fiscal hacia la transparentación y eficiencia de la gestión pública municipal.',
                'foto' => 'assets/img/despachocontralor.jpg',
                'subperfiles' => [],
            ],
            'auditoria' => [
                'id' => 'auditoria',
                'nivel' => 2,
                'estilo' => 'normal',
                'etiqueta' => 'UNIDAD DE AUDITORÍA INTERNA',
                'titulo' => 'Unidad de Soporte, Asesoría y Enlace Ciudadano',
                'nombre' => 'LIC. MERYS TOVAR',
                'desc' => 'El mecanismo de autogobierno y control endógeno. Vela con absoluta independencia funcional por la probidad en el manejo de los recursos propios de la Contraloría, blindando sus procesos internos contra cualquier desviación operativa o financiera.',
                'foto' => 'assets/img/despachoauditoria.jpg',
                'subperfiles' => [],
            ],
            'juridico' => [
                'id' => 'juridico',
                'nivel' => 2,
                'estilo' => 'normal',
                'etiqueta' => 'DIRECCIÓN DE SERVICIOS JURÍDICOS',
                'titulo' => 'Dirección de Servicios Jurídicos',
                'nombre' => 'ABG. ESTHER JIMÉNEZ',
                'desc' => 'El blindaje normativo de la institución. Actúa como el núcleo de consultoría legal encargado de dotar de seguridad jurídica a cada acto administrativo, auditoría y resolución, asegurando la perfecta sincronía con el ordenamiento legal venezolano.',
                'foto' => 'assets/img/despachoserviciosjuridicos.jpg',
                'subperfiles' => [],
            ],
            'oac' => [
                'id' => 'oac',
                'nivel' => 2,
                'estilo' => 'normal',
                'etiqueta' => 'OFICINA DE ATENCIÓN AL CIUDADANO',
                'titulo' => 'Oficina de Atención al Ciudadano (OAC)',
                'nombre' => 'ING. JUAN ROMERO',
                'desc' => 'La interfaz de participación popular y democratización del control fiscal. Canaliza, procesa y da trazabilidad a las denuncias y peticiones de la comunidad, sirviendo como el puente operativo inicial donde el clamor social se transforma en materia prima para la investigación institucional.',
                'foto' => 'assets/img/despachooac.jpg',
                'subperfiles' => [],
            ],
            'planificacion' => [
                'id' => 'planificacion',
                'nivel' => 3,
                'estilo' => 'normal',
                'etiqueta' => 'DIR. DE PLANIFICACIÓN Y ARCHIVO',
                'titulo' => 'Dirección de Planificación y Archivo',
                'nombre' => 'LIC. YOLANDA RIVERO',
                'desc' => 'El cerebro logístico y la memoria histórica del órgano. Diseña la brújula operativa de la institución mediante el seguimiento del Plan Operativo Anual (POA), al tiempo que resguarda el acervo documental e informacional bajo estrictos estándares de preservación y acceso.',
                'foto' => 'assets/img/despachoplanificacion.jpg',
                'subperfiles' => [],
            ],
            'administrativo' => [
                'id' => 'administrativo',
                'nivel' => 3,
                'estilo' => 'normal',
                'etiqueta' => 'DIRECCIÓN ADMINISTRATIVA',
                'titulo' => 'Dirección Administrativa',
                'nombre' => 'LIC. MARY URRIOLA',
                'desc' => 'El motor financiero y de suministros. Gestiona el flujo de recursos presupuestarios, las contrataciones públicas y la infraestructura material, garantizando la sostenibilidad y el soporte operativo continuo de todo el engranaje institucional.',
                'foto' => 'assets/img/despachoadministrativo.jpg',
                'subperfiles' => [
                    [
                        'nombre' => 'LIC. JENIFER PEÑA',
                        'cargo' => 'Jefe de Presupuesto',
                        'desc' => 'Encargada de la administración, control y ejecución del presupuesto financiero asignado a la institución.',
                        'foto' => 'assets/img/despachoadministrativosubperfil1.jpg',
                    ],
                    [
                        'nombre' => 'ING. BETSAIDA SUÁREZ',
                        'cargo' => 'Jefe de Bienes e Informática',
                        'desc' => 'Responsable del registro y control de los bienes institucionales, así como de la gestión y soporte tecnológico.',
                        'foto' => 'assets/img/despachoadministrativosubperfil2.jpg',
                    ],
                ],
            ],
            'rrhh' => [
                'id' => 'rrhh',
                'nivel' => 3,
                'estilo' => 'normal',
                'etiqueta' => 'DIRECCIÓN DE TALENTO HUMANO',
                'titulo' => 'Dirección de Talento Humano',
                'nombre' => 'ING. LUIS JIMÉNEZ',
                'desc' => 'El núcleo de ingeniería social y desarrollo del personal. Administra el ciclo de vida de los funcionarios públicos, optimizando el rendimiento, la capacitación, el clima organizacional y el bienestar integral del capital humano que da vida a la Contraloría.',
                'foto' => 'assets/img/despachotalentohumano.jpg',
                'subperfiles' => [],
            ],
            'posterior' => [
                'id' => 'posterior',
                'nivel' => 4,
                'estilo' => 'control',
                'etiqueta' => 'DIR. DE CONTROL POSTERIOR',
                'titulo' => 'Dirección de Control Posterior',
                'nombre' => 'ABG. YANNI LEAL',
                'desc' => 'La línea de fiscalización ex post. Evalúa con rigor técnico y financiero la ejecución presupuestaria de los entes públicos después de haber sido ejecutada, midiendo la legalidad, exactitud y eficacia del gasto mediante auditorías e inspecciones exhaustivas.',
                'foto' => 'assets/img/despachoposterior.jpg',
                'subperfiles' => [
                    [
                        'nombre' => 'LIC. LUSBELY VERDE',
                        'cargo' => 'Jefe de Actuaciones',
                        'desc' => 'Coordina y supervisa la ejecución de las actuaciones fiscales y auditorías programadas.',
                        'foto' => 'assets/img/despachoposteriorsubperfil1.jpg',
                    ],
                ],
            ],
            'investigativa' => [
                'id' => 'investigativa',
                'nivel' => 4,
                'estilo' => 'control',
                'etiqueta' => 'DIR. POTESTAD INVESTIGATIVA',
                'titulo' => 'Dirección de Potestad Investigativa',
                'nombre' => 'ABG. JUAN TEJEA',
                'desc' => 'La instancia de instrucción y averiguación preliminar. Actúa de oficio o por indicios derivados del control posterior y la OAC para recabar evidencias, armar expedientes técnicos y configurar los elementos probatorios ante posibles irregularidades administrativas.',
                'foto' => 'assets/img/despachoinvestigativo.jpg',
                'subperfiles' => [],
            ],
            'responsabilidades' => [
                'id' => 'responsabilidades',
                'nivel' => 4,
                'estilo' => 'control',
                'etiqueta' => 'DIR. DETERMINACIÓN DE RESPONSABILIDADES',
                'titulo' => 'Dirección de Determinación de Responsabilidades',
                'nombre' => 'DIR. GUSTAVO MONTES DE OCA',
                'desc' => 'El tribunal administrativo sancionatorio. Con base en los expedientes de investigación, sustancia los juicios administrativos garantizando rigurosamente el debido proceso, culminando con la emisión de declaratorias de responsabilidad, multas, reparos o inhabilitaciones según corresponda.',
                'foto' => 'assets/img/despachodeterminacionderesponsabilidades.jpg',
                'subperfiles' => [],
            ],
        ];
    }

    public static function fotoUrl(?string $foto, string $fallbackAsset = self::VACANTE_ASSET): string
    {
        $foto = trim((string) $foto);
        if (preg_match('/^storage:([A-Za-z0-9]{20,60}\.(jpg|jpeg|png|webp))$/', $foto, $m)) {
            return route('media.organigrama', $m[1]);
        }
        if ($foto !== '' && str_starts_with($foto, 'assets/img/')) {
            return asset($foto);
        }

        return asset($fallbackAsset);
    }

    public static function esFotoValida(?string $foto, array $permitidos): bool
    {
        $foto = trim((string) $foto);
        if ($foto === '' || $foto === self::VACANTE_ASSET || in_array($foto, $permitidos, true)) {
            return true;
        }

        return (bool) preg_match('/^storage:[A-Za-z0-9]{20,60}\.(jpg|jpeg|png|webp)$/', $foto);
    }

    public static function registroActual(): ?object
    {
        return DB::table('cms_content as c')
            ->join('cms_content_type as t', 't.id', '=', 'c.content_type_id')
            ->leftJoin('staff_user as s', 's.id', '=', 'c.author_id')
            ->where('t.code', 'ORG_CHART')
            ->orderByDesc('c.updated_at')
            ->select([
                'c.id',
                'c.title',
                'c.body',
                'c.created_at',
                'c.updated_at',
                DB::raw("COALESCE(s.first_name || ' ' || s.last_name, 'Sistema') as autor"),
            ])
            ->first();
    }

    public static function normalizar(?array $guardado): array
    {
        $defaults = self::defaults();
        if (! is_array($guardado)) {
            $guardado = [];
        }

        $nodos = [];
        foreach ($defaults as $id => $def) {
            $in = is_array($guardado[$id] ?? null) ? $guardado[$id] : [];
            $foto = isset($in['foto']) && is_string($in['foto']) && $in['foto'] !== '' ? $in['foto'] : $def['foto'];

            $subRaw = array_key_exists('subperfiles', $in) && is_array($in['subperfiles'])
                ? $in['subperfiles']
                : $def['subperfiles'];

            $subperfiles = [];
            foreach ($subRaw as $idx => $sub) {
                if (! is_array($sub)) {
                    continue;
                }
                $defSubFoto = $def['subperfiles'][$idx]['foto'] ?? self::VACANTE_ASSET;
                $subFoto = isset($sub['foto']) && is_string($sub['foto']) && $sub['foto'] !== '' ? $sub['foto'] : $defSubFoto;
                $subperfiles[] = [
                    'nombre' => (string) ($sub['nombre'] ?? ''),
                    'cargo' => (string) ($sub['cargo'] ?? ''),
                    'desc' => (string) ($sub['desc'] ?? ''),
                    'foto' => $subFoto,
                    'foto_url' => self::fotoUrl($subFoto, $defSubFoto),
                    'default_foto' => $defSubFoto,
                    'default_foto_url' => asset($defSubFoto),
                ];
            }

            $nodos[$id] = [
                'id' => $id,
                'nivel' => $def['nivel'],
                'estilo' => $def['estilo'],
                'etiqueta' => (string) ($in['etiqueta'] ?? $def['etiqueta']),
                'titulo' => (string) ($in['titulo'] ?? $def['titulo']),
                'nombre' => (string) ($in['nombre'] ?? $def['nombre']),
                'desc' => (string) ($in['desc'] ?? $def['desc']),
                'foto' => $foto,
                'foto_url' => self::fotoUrl($foto, $def['foto']),
                'default_foto' => $def['foto'],
                'default_foto_url' => asset($def['foto']),
                'subperfiles' => $subperfiles,
            ];
        }

        return $nodos;
    }

    public static function actual(): array
    {
        $reg = self::registroActual();
        $guardado = $reg ? json_decode((string) $reg->body, true) : null;

        return self::normalizar(is_array($guardado) ? $guardado : null);
    }

    private static function etiquetaFoto(?string $foto, string $defaultFoto): string
    {
        $foto = trim((string) $foto);
        if ($foto === self::VACANTE_ASSET) {
            return 'Vacante';
        }
        if ($foto === $defaultFoto) {
            return 'Foto institucional';
        }
        if (str_starts_with($foto, 'storage:')) {
            return 'Foto personalizada';
        }

        return 'Imagen actualizada';
    }

    /** Devuelve solo los cargos y campos que cambiaron entre dos estados del organigrama. */
    public static function resumenCambios(array $antes, array $despues): array
    {
        $cambios = [];
        foreach (self::defaults() as $id => $def) {
            $a = $antes[$id] ?? $def;
            $d = $despues[$id] ?? $def;
            $campos = [];

            if (($a['etiqueta'] ?? '') !== ($d['etiqueta'] ?? '')) {
                $campos[] = ['campo' => 'Etiqueta', 'antes' => $a['etiqueta'] ?? '', 'despues' => $d['etiqueta'] ?? ''];
            }
            if (($a['nombre'] ?? '') !== ($d['nombre'] ?? '')) {
                $campos[] = ['campo' => 'Nombre', 'antes' => $a['nombre'] ?? '', 'despues' => $d['nombre'] ?? ''];
            }
            if (($a['titulo'] ?? '') !== ($d['titulo'] ?? '')) {
                $campos[] = ['campo' => 'Título', 'antes' => $a['titulo'] ?? '', 'despues' => $d['titulo'] ?? ''];
            }
            if (($a['desc'] ?? '') !== ($d['desc'] ?? '')) {
                $campos[] = [
                    'campo' => 'Descripción',
                    'antes' => Str::limit((string) ($a['desc'] ?? ''), 85),
                    'despues' => Str::limit((string) ($d['desc'] ?? ''), 85),
                ];
            }
            if (($a['foto'] ?? '') !== ($d['foto'] ?? '')) {
                $campos[] = [
                    'campo' => 'Fotografía',
                    'antes' => self::etiquetaFoto($a['foto'] ?? '', $def['foto']),
                    'despues' => self::etiquetaFoto($d['foto'] ?? '', $def['foto']),
                ];
            }

            $subNorm = fn (array $subs) => array_map(fn ($s) => [
                'nombre' => $s['nombre'] ?? '',
                'cargo' => $s['cargo'] ?? '',
                'desc' => $s['desc'] ?? '',
                'foto' => $s['foto'] ?? '',
            ], $subs);
            $sa = $subNorm($a['subperfiles'] ?? []);
            $sd = $subNorm($d['subperfiles'] ?? []);
            if ($sa !== $sd) {
                $nombres = collect($sd)->pluck('nombre')->filter()->implode(', ');
                $campos[] = [
                    'campo' => 'Subperfiles',
                    'antes' => count($sa).' '.(count($sa) === 1 ? 'jefatura' : 'jefaturas'),
                    'despues' => count($sd).' '.(count($sd) === 1 ? 'jefatura' : 'jefaturas').($nombres ? " ($nombres)" : ''),
                ];
            }

            if ($campos !== []) {
                $cambios[] = [
                    'id' => $id,
                    'cargo' => $d['etiqueta'] ?? $def['etiqueta'],
                    'nombre' => $d['nombre'] ?? $def['nombre'],
                    'foto_url' => $d['foto_url'] ?? self::fotoUrl($d['foto'] ?? $def['foto'], $def['foto']),
                    'campos' => $campos,
                ];
            }
        }

        return $cambios;
    }

    /** Historial visual de actualizaciones: muestra únicamente los cargos modificados en cada edición. */
    public static function historialVisual(int $limite = 6): Collection
    {
        $reg = self::registroActual();
        if (! $reg) {
            return collect();
        }

        $versiones = DB::table('cms_content_version as v')
            ->leftJoin('staff_user as s', 's.id', '=', 'v.modified_by')
            ->where('v.content_id', $reg->id)
            ->orderByDesc('v.modified_at')
            ->orderByDesc('v.id')
            ->limit($limite)
            ->get([
                'v.body',
                'v.modified_at',
                DB::raw("COALESCE(s.first_name || ' ' || s.last_name, 'Sistema') as autor"),
            ])
            ->values();

        $base = self::normalizar(null);
        $actual = self::normalizar(json_decode((string) $reg->body, true));
        $entradas = collect();

        if ($versiones->isEmpty()) {
            $cambios = self::resumenCambios($base, $actual);
            if ($cambios !== []) {
                $entradas->push([
                    'version' => 1,
                    'autor' => $reg->autor,
                    'fecha' => $reg->updated_at,
                    'cambios' => $cambios,
                ]);
            }

            return $entradas;
        }

        $totalVersiones = DB::table('cms_content_version')->where('content_id', $reg->id)->count();
        $despues = $actual;

        foreach ($versiones as $idx => $v) {
            $antes = self::normalizar(json_decode((string) $v->body, true));
            $cambios = self::resumenCambios($antes, $despues);
            $entradas->push([
                'version' => $totalVersiones + 1 - $idx,
                'autor' => $v->autor,
                'fecha' => $v->modified_at,
                'cambios' => $cambios,
            ]);
            $despues = $antes;
        }

        if ($totalVersiones < $limite) {
            $cambiosIniciales = self::resumenCambios($base, $despues);
            if ($cambiosIniciales !== []) {
                $entradas->push([
                    'version' => 1,
                    'autor' => $reg->autor,
                    'fecha' => $reg->created_at ?? $reg->updated_at,
                    'cambios' => $cambiosIniciales,
                ]);
            }
        }

        return $entradas;
    }

    public static function guardar(array $nodosLimpias, string $userId, bool $esRestablecimiento = false): array
    {
        $typeId = DB::table('cms_content_type')->where('code', 'ORG_CHART')->value('id');
        if (! $typeId) {
            $typeId = DB::table('cms_content_type')->insertGetId([
                'code' => 'ORG_CHART',
                'name' => 'Organigrama',
            ]);
        }

        $antes = self::actual();
        $despues = self::normalizar($nodosLimpias);
        $cambios = self::resumenCambios($antes, $despues);
        $etiquetas = array_column($cambios, 'cargo');

        $titulo = match (true) {
            $esRestablecimiento => 'Organigrama Institucional (restablecido)',
            count($etiquetas) === 1 => 'Organigrama: '.$etiquetas[0],
            count($etiquetas) > 1 && count($etiquetas) <= 3 => 'Organigrama: '.implode(', ', $etiquetas),
            count($etiquetas) > 3 => 'Organigrama: '.count($etiquetas).' cargos actualizados',
            default => 'Organigrama Institucional',
        };

        $payload = [
            'content_type_id' => $typeId,
            'title' => Str::limit($titulo, 200, ''),
            'body' => json_encode($nodosLimpias, JSON_UNESCAPED_UNICODE),
            'published' => true,
        ];

        $actual = self::registroActual();
        if ($actual) {
            CmsContent::actualizarConVersion($actual->id, $payload, $userId);
        } else {
            CmsContent::crearContenido($payload, $userId);
        }

        return $cambios;
    }
}
