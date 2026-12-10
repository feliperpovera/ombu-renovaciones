<?php
/**
 * Plantillas del sitio (mismo HTML que el sitio estático anterior).
 * Formato en los textos: **negrita**, *cursiva*, [texto](enlace), {pendiente}.
 */
defined('ABSPATH') || exit;

const OMBU_LEGALES = [
    'terminos-y-condiciones' => 'Términos y condiciones',
    'politica-de-datos' => 'Política de datos',
    'aviso-de-privacidad' => 'Aviso de privacidad',
    'politica-de-cookies' => 'Política de cookies',
];
const OMBU_ICONOS_ATRIBUTOS = ['i-shield', 'i-design', 'i-compare', 'i-chat', 'i-people'];
const OMBU_ICONOS_PASOS = ['i-chat', 'i-plan', 'i-build', 'i-key'];
const OMBU_MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

/* ---------------------------------------------------------------- utilidades */

function e($s) { return htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function ombu_a($p = '') { return OMBU_URI . '/assets/' . $p; }
function ombu_u($p = '') {
    $p = preg_replace('#(^|/)index\.html$#', '$1', $p);
    return home_url('/' . $p);
}
function ombu_gen() { return ombu_pag('general'); }
function ombu_c() { return ombu_gen()['contacto'] ?? []; }
function ombu_wa() { return 'https://wa.me/' . preg_replace('/\D/', '', ombu_c()['whatsapp'] ?? ''); }
function ombu_wa_cotizar() { return ombu_wa() . '?text=' . rawurlencode(ombu_c()['mensaje_whatsapp'] ?? ''); }

function en_linea($t) {
    $t = str_replace('&#039;', "'", e($t));
    $t = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t);
    $t = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $t);
    $t = preg_replace('/\{(.+?)\}/', '<mark class="pend">$1</mark>', $t);
    return preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
        $url = html_entity_decode($m[2]);
        $afuera = preg_match('#^https?://#', $url) ? ' target="_blank" rel="noopener"' : '';
        return '<a href="' . e($url) . '"' . $afuera . '>' . $m[1] . '</a>';
    }, $t);
}

function ombu_stem($f) { return preg_replace('/\.[a-zA-Z]+$/', '', basename((string) $f)); }

/** [url grande, ancho, alto, url de 800 px] de una foto: del tema (fotos/) o subida al admin (biblioteca de medios) */
function ombu_foto_info($f) {
    static $medidas = null;
    if (!$f) return null;
    if (preg_match('#^https?://#', $f)) {
        $id = attachment_url_to_postid($f);
        if ($id) {
            $g = wp_get_attachment_image_src($id, 'full');
            $c = wp_get_attachment_image_src($id, 'medium_large');
            return [$g[0], (int) $g[1], (int) $g[2], $c ? $c[0] : $g[0]];
        }
        return [$f, 1600, 1067, $f];
    }
    if ($medidas === null) $medidas = json_decode(@file_get_contents(OMBU_DIR . '/fotos/medidas.json'), true) ?: [];
    $s = ombu_stem($f);
    $m = $medidas[$s] ?? [1600, 1067];
    $base = OMBU_URI . '/fotos/' . rawurlencode($s);
    return [$base . '.webp', (int) $m[0], (int) $m[1], $base . '-800.webp'];
}

function foto($f, $alt = '', $sizes = '(min-width: 960px) 560px, 100vw', $lazy = true) {
    $i = ombu_foto_info($f);
    if (!$i) return '';
    [$g, $w, $h, $c] = $i;
    $carga = $lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"';
    return '<img src="' . e($c) . '" srcset="' . e($c) . ' ' . min($w, 800) . 'w, ' . e($g) . ' ' . $w . 'w" sizes="' . $sizes . '" width="' . $w . '" height="' . $h . '"' . $carga . ' alt="' . e($alt) . '">';
}

function md($texto, $lead = false) {
    $salida = [];
    foreach (preg_split('/\n{2,}/', str_replace("\r", '', (string) $texto)) as $b) {
        $b = trim($b);
        if ($b === '') continue;
        $lineas = explode("\n", $b);
        $fotos = [];
        foreach ($lineas as $l) $fotos[] = preg_match('/^!\[(.*?)\]\((\S+?)(?: "(.*)")?\)$/', trim($l), $m) ? $m : null;
        if (!in_array(null, $fotos, true)) {
            if (count($fotos) === 2) {
                $caja = '';
                foreach ($fotos as $m) $caja .= '<div>' . foto($m[2], $m[1], '(min-width: 600px) 400px, 50vw') . '<span>' . e($m[3] ?? '') . '</span></div>';
                $salida[] = '<figure class="prose__pair">' . $caja . '</figure>';
            } else {
                foreach ($fotos as $m) {
                    $pie = !empty($m[3]) ? '<figcaption>' . e($m[3]) . '</figcaption>' : '';
                    $salida[] = '<figure class="prose__fig">' . foto($m[2], $m[1], '(min-width: 960px) 760px, 100vw') . $pie . '</figure>';
                }
            }
        } elseif ($b === '[[responsable]]') {
            $salida[] = ombu_responsable();
        } elseif ($b === '[[cookies]]') {
            $salida[] = '<p><button class="btn" type="button" data-cookies>Preferencias de cookies</button></p>';
        } elseif (str_starts_with($b, '### ')) {
            $salida[] = '<h3>' . en_linea(substr($b, 4)) . '</h3>';
        } elseif (str_starts_with($b, '## ')) {
            $salida[] = '<h2' . (str_contains($b, 'Cookies') ? ' id="cookies"' : '') . '>' . en_linea(substr($b, 3)) . '</h2>';
        } elseif (str_starts_with($b, '> ')) {
            $salida[] = '<blockquote class="prose__quote">' . en_linea(preg_replace('/^> ?/m', '', $b)) . '</blockquote>';
        } elseif (preg_match('/^[-*] /', $b)) {
            $salida[] = '<ul>' . implode('', array_map(fn($l) => '<li>' . en_linea(substr($l, 2)) . '</li>', $lineas)) . '</ul>';
        } else {
            $clase = ($lead && !$salida) ? ' class="prose__lead"' : '';
            $salida[] = '<p' . $clase . '>' . implode('<br>', array_map('en_linea', $lineas)) . '</p>';
        }
    }
    return implode("\n", $salida);
}

function ombu_responsable() {
    $L = ombu_gen()['legal'] ?? [];
    $C = ombu_c();
    $p = fn($v) => $v ? e($v) : '<mark class="pend">por confirmar</mark>';
    return '<ul>
  <li><strong>Responsable:</strong> ' . e($L['responsable'] ?? '') . '</li>
  <li><strong>NIT:</strong> ' . $p($L['nit'] ?? '') . '</li>
  <li><strong>Domicilio:</strong> ' . e($C['ubicacion'] ?? '') . ', Colombia. Dirección: ' . $p($L['direccion'] ?? '') . '</li>
  <li><strong>Correo:</strong> ' . $p($L['correo'] ?? '') . '</li>
  <li><strong>WhatsApp:</strong> <a href="' . ombu_wa() . '" target="_blank" rel="noopener">' . e($C['whatsapp'] ?? '') . '</a></li>
</ul>';
}

function fecha_larga($f) {
    $p = explode('-', (string) $f);
    if (count($p) !== 3) return e($f);
    return (int) $p[2] . ' de ' . OMBU_MESES[(int) $p[1] - 1] . ' de ' . $p[0];
}
function ico($i) { return '<svg aria-hidden="true"><use href="#' . $i . '"/></svg>'; }
function tit($o) { return e($o['titulo'] ?? '') . ' <em>' . e($o['titulo_em'] ?? '') . '</em>'; }
function pendiente($texto, $clase = '') {
    return '<div class="ph ' . $clase . '" role="img" aria-label="' . e($texto) . '">' . ico('i-camera') . '<span>' . e($texto) . '</span></div>';
}
function ombu_sprite() {
    return '<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>'
        . file_get_contents(OMBU_DIR . '/iconos.svg.txt') . '</defs></svg>';
}

/* ---------------------------------------------------------------- partes comunes */

const OMBU_MENU = [
    ['inicio', 'Inicio', 'index.html'], ['nosotros', 'Nosotros', 'nosotros.html'], ['servicios', 'Servicios', 'servicios/index.html'],
    ['proyectos', 'Proyectos', 'proyectos.html'], ['blog', 'Blog', 'blog/index.html'], ['contacto', 'Contacto', 'contacto.html'],
];

function ombu_head($seo, $og = 'website', $extra = '') {
    $t = e($seo['titulo'] ?? 'OMBU Renovaciones');
    $d = e($seo['descripcion'] ?? '');
    $A = ombu_a();
    $og_img = ombu_a('img/og-sitio.jpg');
    $v = OMBU_VERSION;
    return <<<HTML
<!doctype html>
<html lang="es" class="no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>{$t}</title>
  <meta name="description" content="{$d}">
  <meta name="theme-color" content="#363840">
  <meta property="og:type" content="{$og}">
  <meta property="og:locale" content="es_CO">
  <meta property="og:site_name" content="OMBU Renovaciones">
  <meta property="og:title" content="{$t}">
  <meta property="og:description" content="{$d}">
  <meta property="og:image" content="{$og_img}">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="{$A}img/favicon.svg" type="image/svg+xml">
  <link rel="icon" href="{$A}img/favicon-48.png" sizes="48x48" type="image/png">
  <link rel="apple-touch-icon" href="{$A}img/apple-touch-icon.png">
  <link rel="preload" href="{$A}fonts/poppins-900.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="{$A}fonts/poppins-300.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="{$A}css/brand.css?v={$v}">
  <link rel="stylesheet" href="{$A}css/sitio.css?v={$v}">
  <link rel="stylesheet" href="{$A}css/blog.css?v={$v}">
{$extra}  <script>document.documentElement.classList.replace('no-js', 'js');</script>
</head>

HTML;
}

function ombu_redes() {
    $C = ombu_c();
    return '<a href="' . e($C['instagram_url'] ?? '') . '" target="_blank" rel="noopener" aria-label="Instagram de OMBU">' . ico('i-ig') . '</a>
      <a href="' . e($C['facebook_url'] ?? '') . '" target="_blank" rel="noopener" aria-label="Facebook de OMBU">' . ico('i-fb') . '</a>';
}

function ombu_cabecera($activo) {
    $cur = fn($k) => $k === $activo ? ' aria-current="page"' : '';
    $svc_drop = $svc_menu = '';
    foreach (ombu_servicios() as $s) {
        $href = ombu_u('servicios/' . $s['url'] . '.html');
        $svc_drop .= '              <li><a href="' . $href . '"' . $cur('svc-' . $s['url']) . '><span class="drop__ico">' . ico($s['icono'] ?? 'i-design') . '</span><span><strong>' . e($s['nombre']) . '</strong>' . e($s['resumen'] ?? '') . "</span></a></li>\n";
        $svc_menu .= '          <li><a href="' . $href . '">' . e($s['nombre']) . "</a></li>\n";
    }
    $nav = $menu = '';
    foreach (OMBU_MENU as [$k, $t, $p]) {
        $href = ombu_u($p);
        if ($k === 'servicios') {
            $es = (str_starts_with($activo, 'svc') || $activo === 'servicios') ? ' is-current' : '';
            $flecha = ico('i-arrow');
            $nav .= <<<HTML
        <li class="has-drop">
          <button class="hdr__drop-btn{$es}" type="button" aria-expanded="false" aria-controls="drop-servicios">Servicios <svg class="chev" aria-hidden="true"><use href="#i-chev-d"/></svg></button>
          <div class="drop" id="drop-servicios" hidden>
            <div class="drop__head">
              <p class="drop__title">Nuestros servicios</p>
              <a class="link-arrow" href="{$href}">Ver todos {$flecha}</a>
            </div>
            <ul class="drop__grid drop__grid--svc" role="list">
{$svc_drop}            </ul>
          </div>
        </li>

HTML;
            $menu .= <<<HTML
      <li>
        <button class="menu__acc" type="button" aria-expanded="false" aria-controls="menu-servicios">Servicios <svg class="chev" aria-hidden="true"><use href="#i-chev-d"/></svg></button>
        <ul class="menu__sub" id="menu-servicios" role="list" hidden>
{$svc_menu}          <li><a href="{$href}">Ver todos</a></li>
        </ul>
      </li>

HTML;
        } else {
            if ($k !== 'contacto') $nav .= '        <li><a href="' . $href . '"' . $cur($k) . '>' . $t . "</a></li>\n";
            $menu .= '      <li><a href="' . $href . '"' . $cur($k) . '>' . $t . "</a></li>\n";
        }
    }
    $estado = $activo === 'inicio' ? 'top' : 'solid';
    $inicio = ombu_u('index.html');
    $contacto = ombu_u('contacto.html');
    $c_cur = $cur('contacto');
    $logo = ombu_a('img/marca.svg#ombu-logo');
    $wa = e(ombu_wa_cotizar());
    $i_wa = ico('i-wa');
    $redes = ombu_redes();
    return <<<HTML
<!-- ============ Encabezado ============ -->
<header class="hdr" id="hdr" data-state="{$estado}">
  <div class="hdr__in wrap">
    <a class="hdr__logo" href="{$inicio}" aria-label="OMBU Renovaciones, ir al inicio">
      <svg class="logo" viewBox="0 0 156 41" aria-hidden="true"><use href="{$logo}"/></svg>
    </a>
    <nav class="hdr__nav" aria-label="Principal">
      <ul>
{$nav}      </ul>
    </nav>
    <a class="btn hdr__cta" href="{$contacto}"{$c_cur}>Contacto</a>
    <button class="hdr__burger" id="burger" type="button" aria-expanded="false" aria-controls="menu" aria-label="Abrir menú">
      <span></span><span></span>
    </button>
  </div>
</header>

<!-- Menú móvil -->
<div class="menu on-dark" id="menu" hidden>
  <nav class="menu__nav" aria-label="Menú">
    <ul>
{$menu}    </ul>
  </nav>
  <div class="menu__foot">
    <a class="btn btn--light btn--lg btn--block" href="{$wa}" target="_blank" rel="noopener">
      {$i_wa} Escríbenos por WhatsApp
    </a>
    <div class="menu__social">
      {$redes}
    </div>
  </div>
</div>

HTML;
}

function ombu_pie() {
    $P = ombu_gen()['pie'] ?? [];
    $links = '';
    // Al formulario solo lleva el «Contacto» del encabezado; el del pie abre WhatsApp
    foreach (OMBU_MENU as [$k, $t, $p]) $links .= '        <li><a href="' . ($k === 'contacto' ? e(ombu_wa_cotizar()) . '" target="_blank" rel="noopener' : ombu_u($p)) . '">' . $t . "</a></li>\n";
    $legales = '';
    foreach (OMBU_LEGALES as $f => $t) $legales .= '<a href="' . ombu_u('legal/' . $f . '.html') . '">' . $t . '</a>';
    $logo = ombu_a('img/marca.svg#ombu-logo');
    $frase = e($P['frase'] ?? '');
    $frase_em = e($P['frase_em'] ?? '');
    $derechos = e($P['derechos'] ?? '');
    $redes = ombu_redes();
    $wa = e(ombu_wa_cotizar());
    $i_wa = ico('i-wa');
    $admin = admin_url('admin.php?page=ombu');
    return <<<HTML
<!-- ============ Pie ============ -->
<footer class="ftr on-dark">
  <div class="wrap ftr__grid">
    <div class="ftr__brand">
      <svg class="logo" viewBox="0 0 156 41" role="img" aria-label="OMBU"><use href="{$logo}"/></svg>
      <p>{$frase} <em>{$frase_em}</em></p>
    </div>
    <nav class="ftr__nav" aria-label="Pie de página">
      <ul>
{$links}      </ul>
    </nav>
    <div class="ftr__social">
      <p>Síguenos</p>
      <div>
      {$redes}
        <a href="{$wa}" target="_blank" rel="noopener" aria-label="WhatsApp de OMBU">{$i_wa}</a>
      </div>
    </div>
  </div>
  <div class="wrap ftr__bottom">
    <p>{$derechos}</p>
    <p class="ftr__legal">{$legales}<button type="button" data-cookies>Preferencias de cookies</button><a href="{$admin}" rel="nofollow">Panel</a></p>
  </div>
</footer>

HTML;
}

function ombu_fab() {
    return '<a class="fab" id="fab" href="' . e(ombu_wa_cotizar()) . '" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp">
  ' . ico('i-wa') . '
</a>
';
}

function ombu_dialogos() {
    $back = ico('i-arrow-l'); $wa = ico('i-wa'); $x = ico('i-close'); $l = ico('i-chev-l'); $r = ico('i-chev-r');
    return <<<HTML

<!-- ============ Ficha de proyecto ============ -->
<dialog class="sheet" id="sheet" aria-labelledby="sheet-title">
  <div class="sheet__bar">
    <button class="icon-btn" type="button" data-close aria-label="Cerrar proyecto">{$back}</button>
    <p class="sheet__bar-title" aria-hidden="true"></p>
    <button class="icon-btn sheet__share" type="button" data-share aria-label="Compartir proyecto"><svg aria-hidden="true" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3M7 8l5-5 5 5"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></g></svg></button>
  </div>
  <div class="sheet__scroll">
    <div class="sheet__hero"><img alt="" id="sheet-cover"></div>
    <div class="sheet__body">
      <p class="eyebrow">Proyecto OMBU</p>
      <h2 class="title sheet__title" id="sheet-title"></h2>
      <p class="sheet__meta" id="sheet-meta"></p>
      <div class="sheet__ficha" id="sheet-ficha"></div>
      <div class="tabs" role="tablist" aria-label="Fotos del proyecto">
        <button class="tab" role="tab" type="button" id="tab-d" aria-controls="panel-gal" aria-selected="true" data-tab="despues">Después <span></span></button>
        <button class="tab" role="tab" type="button" id="tab-a" aria-controls="panel-gal" aria-selected="false" data-tab="antes">Antes <span></span></button>
      </div>
      <div class="gal" id="panel-gal" role="tabpanel" aria-labelledby="tab-d"></div>
    </div>
  </div>
  <div class="sheet__cta">
    <a class="btn btn--lg btn--block" id="sheet-wa" href="#" target="_blank" rel="noopener">
      {$wa} Quiero un proyecto así
    </a>
  </div>
</dialog>

<!-- ============ Visor de fotos ============ -->
<dialog class="lb" id="lb" aria-label="Visor de fotos">
  <div class="lb__top">
    <p class="lb__count" id="lb-count" aria-live="polite"></p>
    <button class="icon-btn icon-btn--dark" type="button" data-close aria-label="Cerrar visor">{$x}</button>
  </div>
  <ul class="lb__track" id="lb-track" role="list"></ul>
  <button class="icon-btn icon-btn--dark lb__nav lb__nav--prev" type="button" data-lb-prev aria-label="Foto anterior">{$l}</button>
  <button class="icon-btn icon-btn--dark lb__nav lb__nav--next" type="button" data-lb-next aria-label="Foto siguiente">{$r}</button>
</dialog>

HTML;
}

/** Datos de proyectos para inicio.js (tarjetas, ficha y visor) */
function ombu_datos_proyectos() {
    $ph = fn($f) => ombu_foto_info($f);
    $lista = [];
    foreach (ombu_proyectos() as $p) {
        $lista[] = [
            'slug' => $p['url'], 'nombre' => $p['nombre'], 'tipo' => $p['tipo'] ?? '', 'servicios' => $p['servicios'] ?? '', 'descripcion' => $p['descripcion'] ?? '',
            'par' => (!empty($p['foto_antes']) && !empty($p['foto_despues'])) ? [$ph($p['foto_antes']), $ph($p['foto_despues'])] : null,
            'despues' => array_values(array_filter(array_map($ph, $p['despues'] ?? []))),
            'antes' => array_values(array_filter(array_map($ph, $p['antes'] ?? []))),
        ];
    }
    return '<script>window.OMBU_PROYECTOS = ' . wp_json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ";</script>\n";
}

function ombu_pagina($seo, $activo, $pagina_id, $cuerpo, $js = [], $og = 'website', $extra_head = '', $extra_body = '') {
    $scripts = ombu_datos_proyectos();
    foreach (array_merge(['comun.js'], $js) as $j) $scripts .= '<script src="' . ombu_a('js/' . $j) . '?v=' . OMBU_VERSION . '"></script>' . "\n";
    $wa = preg_replace('/\D/', '', ombu_c()['whatsapp'] ?? '');
    $form = esc_url(rest_url('ombu/v1/solicitud'));
    $root = e(home_url('/'));
    return ombu_head($seo, $og, $extra_head)
        . '<body data-page="' . $pagina_id . '" data-root="' . $root . '" data-wa="' . $wa . '" data-form="' . $form . '">' . "\n"
        . ombu_sprite() . "\n\n" . '<a class="skip" href="#contenido">Saltar al contenido</a>' . "\n\n" . ombu_cabecera($activo)
        . "\n<main id=\"contenido\">\n" . $cuerpo . "\n</main>\n\n" . ombu_pie() . ombu_fab() . $extra_body
        . "\n" . $scripts . "</body>\n</html>\n";
}

function ombu_phero($o, $migas, $extra = '') {
    $m = [];
    foreach ($migas as [$t, $h]) $m[] = $h ? '<a href="' . $h . '">' . $t . '</a>' : '<span aria-current="page">' . $t . '</span>';
    $m = implode('<span aria-hidden="true">/</span>', $m);
    $titulo = tit($o);
    $texto = en_linea($o['texto'] ?? '');
    $clase = $media = '';
    if (!empty($o['foto'])) {
        $clase = ' bhero--foto on-dark';
        $media = '<div class="bhero__media" aria-hidden="true">' . foto($o['foto'], '', '100vw', false) . '</div>';
    }
    return <<<HTML
  <section class="bhero{$clase}" aria-labelledby="page-title">
    {$media}
    <div class="wrap">
      <nav class="crumbs" aria-label="Ruta">{$m}</nav>
      <h1 class="display bhero__title" id="page-title">{$titulo}</h1>
      <p class="lead">{$texto}</p>{$extra}
    </div>
  </section>

HTML;
}

/* ---------------------------------------------------------------- secciones reutilizables */

function sec_servicios($o, $boton = '', $ocultar = []) {
    $cards = '';
    foreach (ombu_servicios() as $i => $s) {
        if (in_array($s['url'], $ocultar, true)) continue;
        $n = sprintf('%02d', $i + 1);
        $cards .= '        <li class="svc reveal">
          <a class="svc__link" href="' . ombu_u('servicios/' . $s['url'] . '.html') . '">
            <span class="svc__top"><span class="svc__ico">' . ico($s['icono'] ?? 'i-design') . '</span><span class="svc__n" aria-hidden="true">' . $n . '</span></span>
            <h3 class="svc__name">' . e($s['nombre']) . '</h3>
            <p>' . e($s['resumen'] ?? '') . '</p>
            <span class="svc__more">Ver servicio ' . ico('i-arrow') . '</span>
          </a>
        </li>' . "\n";
    }
    if ($cards === '') return '';
    $pie = $boton ? "\n" . '      <a class="btn btn--lg sec__cta" href="' . ombu_u('servicios/index.html') . '">' . e($boton) . ' ' . ico('i-arrow') . '</a>' : '';
    return '  <section class="sec svcs" id="servicios" aria-labelledby="svc-title">
    <div class="wrap">
      <div class="sec__head reveal">
        <p class="eyebrow">' . e($o['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="svc-title">' . tit($o) . '</h2>
      </div>
      <ul class="svc__grid" role="list">
' . $cards . '      </ul>' . $pie . '
    </div>
  </section>
';
}

function sec_por_que($o) {
    $cards = '';
    foreach (ombu_gen()['atributos']['lista'] ?? [] as $i => $a) {
        $cards .= '        <li class="why__card reveal">
          <span class="why__ico">' . ico(OMBU_ICONOS_ATRIBUTOS[$i % 5]) . '</span>
          <h3>' . e($a['titulo']) . '</h3>
          <p>' . e($a['texto']) . '</p>
        </li>' . "\n";
    }
    return '  <section class="sec why on-dark" id="por-que" aria-labelledby="why-title">
    <svg class="why__ring" viewBox="0 0 2250 2250" aria-hidden="true"><use href="' . ombu_a('img/marca.svg#ombu-mark') . '"/></svg>
    <div class="wrap">
      <div class="sec__head reveal">
        <p class="eyebrow">' . e($o['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="why-title">' . tit($o) . '</h2>
      </div>
      <ul class="why__grid why__grid--5" role="list">
' . $cards . '      </ul>
    </div>
  </section>
';
}

function sec_pasos() {
    $o = ombu_pag('inicio')['proceso'] ?? [];
    $pasos = '';
    foreach (ombu_gen()['pasos']['lista'] ?? [] as $i => $p) {
        $pasos .= '        <li class="step reveal">
          <span class="step__n" aria-hidden="true">' . sprintf('%02d', $i + 1) . '</span>
          <span class="step__ico">' . ico(OMBU_ICONOS_PASOS[$i % 4]) . '</span>
          <h3>' . e($p['titulo']) . '</h3>
          <p>' . e($p['texto']) . '</p>
        </li>' . "\n";
    }
    return '  <section class="sec process" id="proceso" aria-labelledby="process-title">
    <div class="wrap process__grid">
      <div class="process__intro reveal">
        <p class="eyebrow">' . e($o['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="process-title">' . tit($o) . '</h2>
        <p class="lead">' . e($o['texto'] ?? '') . '</p>
        <a class="btn btn--lg process__cta" href="' . ombu_u('nosotros.html') . '#proceso">' . e($o['boton'] ?? '') . ' ' . ico('i-arrow') . '</a>
      </div>
      <ol class="steps" role="list">
' . $pasos . '      </ol>
    </div>
  </section>
';
}

function ombu_carril($slugs, $etiqueta) {
    return '    <div class="rail" data-rail>
      <ul class="rail__track" data-proj="' . e(implode(',', $slugs)) . '" role="list" tabindex="0" aria-label="' . $etiqueta . '. Desliza para ver más."></ul>
    </div>
    <div class="wrap projects__foot">
      <div class="rail__progress" aria-hidden="true"><span></span></div>
      <div class="rail__arrows">
        <button class="icon-btn" type="button" data-rail-prev aria-label="Anterior">' . ico('i-chev-l') . '</button>
        <button class="icon-btn" type="button" data-rail-next aria-label="Siguiente">' . ico('i-chev-r') . '</button>
      </div>
    </div>';
}

function ombu_iniciales($n) {
    $out = '';
    foreach (array_slice(preg_split('/\s+/', trim($n)), 0, 2) as $p) $out .= mb_substr($p, 0, 1);
    return mb_strtoupper($out);
}

function sec_testimonios() {
    $o = ombu_gen()['testimonios'] ?? [];
    if (empty($o['lista'])) return '';
    $items = '';
    foreach ($o['lista'] as $t) {
        $items .= '        <li class="quote">
          <svg class="quote__mark" aria-hidden="true"><use href="#i-quote"/></svg>
          <p class="quote__lead">' . e($t['cita']) . '</p>
          <p class="quote__text">' . e($t['texto']) . '</p>
          <p class="quote__who"><span class="quote__avatar" aria-hidden="true">' . e(ombu_iniciales($t['nombre'])) . '</span><span><strong>' . e($t['nombre']) . '</strong> ' . e($t['detalle']) . '</span></p>
        </li>' . "\n";
    }
    return '  <section class="sec quotes" id="testimonios" aria-labelledby="quotes-title">
    <div class="wrap">
      <div class="sec__head reveal">
        <p class="eyebrow">' . e($o['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="quotes-title">' . tit($o) . '</h2>
      </div>
    </div>
    <div class="rail rail--quotes" data-rail>
      <ul class="rail__track" role="list" tabindex="0" aria-label="Testimonios. Desliza para ver más.">
' . $items . '      </ul>
    </div>
    <div class="wrap projects__foot">
      <div class="rail__progress" aria-hidden="true"><span></span></div>
      <div class="rail__arrows">
        <button class="icon-btn" type="button" data-rail-prev aria-label="Testimonio anterior">' . ico('i-chev-l') . '</button>
        <button class="icon-btn" type="button" data-rail-next aria-label="Testimonio siguiente">' . ico('i-chev-r') . '</button>
      </div>
    </div>
  </section>
';
}

function sec_faq($enlace = false) {
    $o = ombu_gen()['faq'] ?? [];
    $items = '';
    foreach ($o['lista'] ?? [] as $f) {
        $items .= '        <details class="faq__item">
          <summary>' . e($f['pregunta']) . '<svg class="chev" aria-hidden="true"><use href="#i-chev-d"/></svg></summary>
          <p>' . en_linea($f['respuesta']) . '</p>
        </details>' . "\n";
    }
    $mas = $enlace ? "\n" . '        <p class="faq__more">¿Tienes otra pregunta? <a href="' . e(ombu_wa_cotizar()) . '" target="_blank" rel="noopener">Escríbenos</a></p>' : '';
    return '  <section class="sec faq" id="preguntas" aria-labelledby="faq-title">
    <div class="wrap faq__grid">
      <div class="sec__head reveal">
        <p class="eyebrow">' . e($o['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="faq-title">' . tit($o) . '</h2>' . $mas . '
      </div>
      <div class="faq__list reveal">
' . $items . '      </div>
    </div>
  </section>
';
}

/** Banda final: el botón abre WhatsApp con un mensaje ya escrito ($mensaje, o el de «Datos generales»). */
function ombu_banda($cta = null, $mensaje = '') {
    $o = ombu_gen()['banda'] ?? [];
    $img = '';
    if ($i = ombu_foto_info($o['foto'] ?? '')) $img = '<img src="' . e($i[3]) . '" width="' . $i[1] . '" height="' . $i[2] . '" loading="lazy" decoding="async" alt="">';
    return '  <section class="band on-dark" aria-labelledby="band-title">
    <picture class="band__media" aria-hidden="true">
      ' . $img . '
    </picture>
    <div class="wrap band__in reveal">
      <h2 class="band__title display" id="band-title">' . tit($o) . '</h2>
      <p class="lead">' . e($o['texto'] ?? '') . '</p>
      <a class="btn btn--light btn--lg" href="' . e($mensaje ? ombu_wa() . '?text=' . rawurlencode($mensaje) : ombu_wa_cotizar()) . '" target="_blank" rel="noopener">' . ico('i-wa') . ' ' . e($cta ?: ($o['boton'] ?? '')) . '</a>
    </div>
  </section>
';
}

function ombu_tarjeta($a, $cabeza = 'h3') {
    $i = ombu_foto_info($a['foto'] ?? '');
    $img = $i ? '<img src="' . e($i[3]) . '" width="' . $i[1] . '" height="' . $i[2] . '" loading="lazy" decoding="async" alt="">' : '';
    return '<li class="post" data-cat="' . e($a['categoria'] ?? '') . '">
  <a class="post__link" href="' . ombu_u('blog/' . $a['url'] . '.html') . '">
    <div class="post__media">' . $img . '</div>
    <div class="post__body">
      <p class="post__meta"><span class="post__cat">' . e($a['categoria'] ?? '') . '</span><span>' . (int) ($a['lectura'] ?? 5) . ' min de lectura</span></p>
      <' . $cabeza . ' class="post__title">' . tit($a) . '</' . $cabeza . '>
      <p class="post__excerpt">' . e($a['resumen'] ?? '') . '</p>
      <span class="post__more">Leer artículo ' . ico('i-arrow') . '</span>
    </div>
  </a>
</li>';
}

function sec_blog($o, $lista) {
    if (!$lista) return '';
    $t = implode("\n", array_map('ombu_tarjeta', $lista));
    return '  <section class="sec blog-teaser" aria-labelledby="bt-title">
    <div class="wrap">
      <div class="sec__head bt__head reveal">
        <div>
          <p class="eyebrow">' . e($o['eyebrow'] ?? '') . '</p>
          <h2 class="title" id="bt-title">' . tit($o) . '</h2>
        </div>
        <a class="link-arrow" href="' . ombu_u('blog/index.html') . '">' . e($o['enlace'] ?? '') . ' ' . ico('i-arrow') . '</a>
      </div>
    </div>
    <div class="rail rail--posts" data-rail>
      <ul class="rail__track" role="list" tabindex="0" aria-label="Artículos del blog. Desliza para ver más.">
' . $t . '
      </ul>
    </div>
  </section>
';
}

function ombu_historia($o, $id, $boton = '') {
    $parrafos = '';
    foreach ($o['parrafos'] ?? [] as $p) $parrafos .= '        <p>' . en_linea($p) . "</p>\n";
    $cta = $boton ? '        <a class="btn btn--lg story__cta" href="' . ombu_u('nosotros.html') . '">' . e($boton) . ' ' . ico('i-arrow') . "</a>\n" : '';
    return '  <section class="sec story" aria-labelledby="' . $id . '">
    <div class="wrap story__grid">
      <figure class="story__media reveal">
        ' . foto($o['foto'] ?? '', $o['alt'] ?? '') . '
        <div class="story__badge" aria-hidden="true">
          <svg viewBox="0 0 2250 2250"><use href="' . ombu_a('img/marca.svg#ombu-mark') . '"/></svg>
        </div>
      </figure>
      <div class="story__copy reveal">
        <p class="eyebrow">' . e($o['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="' . $id . '">' . tit($o) . '</h2>
' . $parrafos . $cta . '      </div>
    </div>
  </section>
';
}

/* ---------------------------------------------------------------- páginas */

function pag_inicio() {
    $P = ombu_pag('inicio');
    $h = $P['portada']; $pr = $P['proyectos'];
    $C = ombu_c();
    $hero = ombu_foto_info($h['foto'] ?? '') ?: ['', 1600, 1067, ''];
    $ld = wp_json_encode(['@context' => 'https://schema.org', '@type' => 'GeneralContractor', 'name' => 'OMBU Renovaciones', 'url' => home_url('/'),
        'logo' => ombu_a('img/icon-512.png'), 'image' => ombu_a('img/og-sitio.jpg'), 'description' => $P['seo']['descripcion'] ?? '',
        'telephone' => $C['whatsapp'] ?? '', 'areaServed' => $C['ubicacion'] ?? '',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Medellín', 'addressRegion' => 'Antioquia', 'addressCountry' => 'CO'],
        'sameAs' => [$C['instagram_url'] ?? '', $C['facebook_url'] ?? '']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $preload = '  <link rel="preload" as="image" href="' . e($hero[3]) . '" imagesrcset="' . e($hero[3]) . ' 800w, ' . e($hero[0]) . ' ' . $hero[1] . 'w" imagesizes="100vw">
  <script type="application/ld+json">' . $ld . '</script>
';
    $garantias = '';
    foreach ($h['garantias'] ?? [] as $g) $garantias .= '        <li>' . ico('i-check') . ' ' . e($g) . "</li>\n";
    $destacados = array_map(fn($p) => $p['url'], array_filter(ombu_proyectos(), fn($p) => !empty($p['destacado'])));
    $cuerpo = '
  <!-- ============ Hero ============ -->
  <section class="hero on-dark" id="inicio" aria-labelledby="hero-title">
    <picture class="hero__media">
      <img src="' . e($hero[3]) . '" srcset="' . e($hero[3]) . ' 800w, ' . e($hero[0]) . ' ' . $hero[1] . 'w" sizes="100vw" width="' . $hero[1] . '" height="' . $hero[2] . '" fetchpriority="high" alt="' . e($h['alt'] ?? '') . '">
    </picture>
    <div class="hero__body wrap">
      <p class="eyebrow">' . e($h['eyebrow'] ?? '') . '</p>
      <h1 class="hero__title display" id="hero-title">' . tit($h) . '</h1>
      <p class="hero__lead">' . e($h['texto'] ?? '') . '</p>
      <div class="hero__ctas">
        <a class="btn btn--light btn--lg" href="' . e(ombu_wa_cotizar()) . '" target="_blank" rel="noopener">' . ico('i-wa') . ' ' . e($h['boton'] ?? '') . '</a>
        <a class="btn btn--ghost btn--lg" href="' . ombu_u('proyectos.html') . '">' . e($h['boton2'] ?? '') . '</a>
      </div>
      <ul class="hero__trust" aria-label="Garantías">
' . $garantias . '      </ul>
    </div>
  </section>

' . ombu_historia($P['sobre'], 'story-title', $P['sobre']['boton'] ?? '') . '
' . sec_servicios($P['servicios'], $P['servicios']['boton'] ?? '') . '
' . sec_pasos() . '
  <!-- ============ Proyectos destacados ============ -->
  <section class="sec projects" id="proyectos" aria-labelledby="projects-title">
    <div class="wrap">
      <div class="sec__head projects__head reveal">
        <div>
          <p class="eyebrow">' . e($pr['eyebrow'] ?? '') . '</p>
          <h2 class="title" id="projects-title">' . tit($pr) . '</h2>
        </div>
        <div class="badge" aria-hidden="true"><strong>' . e($pr['cifra'] ?? '') . '</strong><span>' . e($pr['cifra_txt'] ?? '') . '</span></div>
      </div>
      <p class="lead projects__lead reveal">' . e($pr['texto'] ?? '') . ' <span class="sr-only">' . e($pr['cifra'] ?? '') . ' ' . e($pr['cifra_txt'] ?? '') . '.</span></p>
    </div>
' . ombu_carril($destacados, 'Proyectos destacados') . '
    <div class="wrap"><a class="btn btn--lg sec__cta" href="' . ombu_u('proyectos.html') . '">' . e($pr['boton'] ?? '') . ' ' . ico('i-arrow') . '</a></div>
  </section>

' . sec_por_que($P['por_que']) . '
' . sec_testimonios() . '
' . sec_faq(true) . '
' . sec_blog($P['blog'], array_slice(ombu_articulos(), 0, 3)) . '
' . ombu_banda();
    return ombu_pagina($P['seo'], 'inicio', 'inicio', $cuerpo, ['inicio.js'], 'website', $preload, ombu_dialogos());
}

function pag_nosotros() {
    $P = ombu_pag('nosotros');
    $etapas = ''; $k = 0;
    foreach ($P['proceso']['etapas'] ?? [] as $i => $et) {
        $items = '';
        foreach ($et['pasos'] ?? [] as $j => $p) $items .= '<li value="' . ($k + $j + 1) . '">' . e($p) . '</li>';
        $k += count($et['pasos'] ?? []);
        $etapas .= '        <li class="stage reveal">
          <p class="stage__n">Etapa ' . ($i + 1) . '</p>
          <h3 class="stage__title">' . e($et['titulo']) . '</h3>
          <ol class="stage__list">' . $items . '</ol>
        </li>' . "\n";
    }
    $equipo = '';
    foreach ($P['equipo']['fotos'] ?? [] as $x) {
        $equipo .= '        <li>' . (!empty($x['foto']) ? foto($x['foto'], $x['texto'], '(min-width: 600px) 33vw, 100vw') : pendiente('Foto pendiente: ' . $x['texto'])) . '<p>' . e($x['texto']) . "</p></li>\n";
    }
    $pr = $P['proceso']; $eq = $P['equipo'];
    $cuerpo = ombu_phero($P['portada'], [['Inicio', ombu_u()], ['Nosotros', null]]) . '
' . ombu_historia($P['quienes'], 'who-title') . '
' . sec_por_que($P['diferencia']) . '
  <!-- ============ Cómo trabajamos ============ -->
  <section class="sec stages" id="proceso" aria-labelledby="stages-title">
    <div class="wrap">
      <div class="sec__head reveal">
        <p class="eyebrow">' . e($pr['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="stages-title">' . tit($pr) . '</h2>
        <p class="lead">' . e($pr['texto'] ?? '') . '</p>
      </div>
      <ol class="stages__grid" role="list">
' . $etapas . '      </ol>
    </div>
  </section>

  <!-- ============ Equipo ============ -->
  <section class="sec team" aria-labelledby="team-title">
    <div class="wrap">
      <div class="sec__head reveal">
        <p class="eyebrow">' . e($eq['eyebrow'] ?? '') . '</p>
        <h2 class="title" id="team-title">' . tit($eq) . '</h2>
        <p class="lead">' . e($eq['texto'] ?? '') . '</p>
      </div>
      <ul class="team__grid reveal" role="list">
' . $equipo . '      </ul>
    </div>
  </section>

' . ombu_banda($P['cta']['boton'] ?? null);
    return ombu_pagina($P['seo'], 'nosotros', 'nosotros', $cuerpo);
}

function pag_servicios() {
    $P = ombu_pag('servicios');
    $cuerpo = ombu_phero($P['portada'], [['Inicio', ombu_u()], ['Servicios', null]]) . sec_servicios($P['lista']) . sec_pasos() . sec_faq(true) . ombu_banda();
    return ombu_pagina($P['seo'], 'servicios', 'servicios', $cuerpo);
}

function pag_servicio($s) {
    $lista = '';
    foreach ($s['lista'] ?? [] as $x) $lista .= '        <li>' . ico('i-check') . '<span>' . e($x) . "</span></li>\n";
    $catalogo = '';
    if (!empty($s['piezas'])) {
        $piezas = '';
        foreach ($s['piezas'] as $p) {
            $piezas .= '        <li>' . (!empty($p['foto']) ? foto($p['foto'], $p['nombre'], '(min-width: 600px) 33vw, 100vw') : pendiente('Foto pendiente', 'ph--sq')) . '<p>' . e($p['nombre']) . "</p></li>\n";
        }
        $catalogo = '
  <section class="sec catalog" aria-labelledby="cat-title">
    <div class="wrap">
      <div class="sec__head reveal">
        <p class="eyebrow">Catálogo</p>
        <h2 class="title" id="cat-title">' . e($s['catalogo_titulo'] ?? '') . ' <em>' . e($s['catalogo_titulo_em'] ?? '') . '</em></h2>
        <p class="lead">' . e($s['catalogo_texto'] ?? '') . '</p>
      </div>
      <ul class="team__grid team__grid--3" role="list">
' . $piezas . '      </ul>
    </div>
  </section>
';
    }
    $mensaje = 'Hola OMBU, quiero hablar con ustedes sobre el servicio de ' . $s['nombre'] . ' para mi espacio. ¿Cómo empezamos?';
    $media = !empty($s['foto']) ? foto($s['foto'], $s['alt'] ?? '', '(min-width: 960px) 560px, 100vw', false) : pendiente('Foto pendiente');
    $n = 1;
    foreach (ombu_servicios() as $i => $x) if ($x['url'] === $s['url']) $n = $i + 1;
    $cuerpo = '  <section class="shero" aria-labelledby="page-title">
    <div class="wrap shero__grid">
      <div class="shero__copy">
        <nav class="crumbs" aria-label="Ruta"><a href="' . ombu_u() . '">Inicio</a><span aria-hidden="true">/</span><a href="' . ombu_u('servicios/') . '">Servicios</a><span aria-hidden="true">/</span><span aria-current="page">' . e($s['nombre']) . '</span></nav>
        <p class="eyebrow">' . sprintf('%02d', $n) . ' · ' . e($s['nombre']) . '</p>
        <h1 class="display shero__title" id="page-title">' . tit($s) . '</h1>
        <p class="lead">' . e($s['texto'] ?? '') . '</p>
        <a class="btn btn--lg shero__cta" href="' . e(ombu_wa() . '?text=' . rawurlencode($mensaje)) . '" target="_blank" rel="noopener">' . ico('i-wa') . ' ' . e($s['cta'] ?? '') . '</a>
      </div>
      <figure class="shero__media">' . $media . '</figure>
    </div>
  </section>

  <section class="sec incl" aria-labelledby="incl-title">
    <div class="wrap incl__grid">
      <div class="sec__head reveal">
        <span class="svc__ico svc__ico--lg">' . ico($s['icono'] ?? 'i-design') . '</span>
        <h2 class="title" id="incl-title">' . e($s['lista_titulo'] ?? '') . '</h2>
      </div>
      <ul class="incl__list reveal" role="list">
' . $lista . '      </ul>
    </div>
  </section>
' . $catalogo . '
' . sec_servicios(ombu_pag('servicios')['otros'], '', array_merge([$s['url']], $s['ocultar'] ?? [])) . '
' . ombu_banda($s['cta'] ?? null, $mensaje);
    return ombu_pagina(['titulo' => $s['nombre'] . ' · Servicios OMBU Renovaciones', 'descripcion' => $s['texto'] ?? ''], 'svc-' . $s['url'], 'servicio', $cuerpo);
}

function pag_proyectos() {
    $P = ombu_pag('proyectos');
    $o = $P['portada'];
    $badge = "\n" . '      <div class="badge bhero__badge" aria-hidden="true"><strong>' . e($o['cifra'] ?? '') . '</strong><span>' . e($o['cifra_txt'] ?? '') . '</span></div>';
    $slugs = implode(',', array_map(fn($p) => $p['url'], ombu_proyectos()));
    $cuerpo = ombu_phero($o, [['Inicio', ombu_u()], ['Proyectos', null]], $badge) . '  <section class="sec projects pgal" id="todos" aria-label="Proyectos">
    <div class="wrap">
      <ul class="pgrid" data-proj="' . e($slugs) . '" role="list"></ul>
    </div>
  </section>
' . ombu_banda($P['cta']['boton'] ?? null);
    return ombu_pagina($P['seo'], 'proyectos', 'proyectos', $cuerpo, ['inicio.js'], 'website', '', ombu_dialogos());
}

function pag_contacto() {
    $P = ombu_pag('contacto');
    $o = $P['portada']; $f = $P['formulario'];
    $C = ombu_c();
    $chips = '';
    foreach ($f['opciones'] ?? [] as $i => $v) $chips .= '            <label class="chip"><input type="radio" name="espacio" value="' . e($v) . '"' . ($i === 0 ? ' checked' : '') . '><span>' . e($v) . "</span></label>\n";
    $campo = function ($id, $nombre, $label, $tipo, $auto, $extra = '') {
        return '          <div class="field">
            <label for="f-' . $id . '">' . $label . '</label>
            <input id="f-' . $id . '" name="' . $nombre . '" type="' . $tipo . '" autocomplete="' . $auto . '" required aria-describedby="e-' . $id . '"' . $extra . '>
            <p class="field__err" id="e-' . $id . '" aria-live="polite"></p>
          </div>';
    };
    $cuerpo = '  <section class="sec contact contact--page" id="contacto" aria-labelledby="page-title">
    <div class="wrap contact__grid">
      <div class="contact__copy">
        <nav class="crumbs" aria-label="Ruta"><a href="' . ombu_u() . '">Inicio</a><span aria-hidden="true">/</span><span aria-current="page">Contacto</span></nav>
        <h1 class="display bhero__title" id="page-title">' . tit($o) . '</h1>
        <p class="lead">' . e($o['texto'] ?? '') . '</p>
        <ul class="channels" role="list">
          <li><a class="channel" href="' . e(ombu_wa_cotizar()) . '" target="_blank" rel="noopener"><span class="channel__ico">' . ico('i-wa') . '</span><span><small>WhatsApp</small>' . e($C['whatsapp'] ?? '') . '</span></a></li>
          <li><a class="channel" href="' . e($C['instagram_url'] ?? '') . '" target="_blank" rel="noopener"><span class="channel__ico">' . ico('i-ig') . '</span><span><small>Instagram</small>' . e($C['instagram_txt'] ?? '') . '</span></a></li>
          <li><div class="channel"><span class="channel__ico">' . ico('i-pin') . '</span><span><small>Ubicación</small>' . e($C['ubicacion'] ?? '') . '</span></div></li>
        </ul>
      </div>

      <div class="form-wrap">
        <form class="form" id="form" novalidate>
          <h2 class="form__title">' . e($f['titulo'] ?? '') . '</h2>
          <p class="form__hint">' . e($f['ayuda'] ?? '') . '</p>
          <div class="form__row">
' . $campo('name', 'nombre', 'Nombre', 'text', 'given-name') . '
' . $campo('last', 'apellido', 'Apellido', 'text', 'family-name') . '
          </div>
          <div class="form__row">
' . $campo('phone', 'celular', 'Celular', 'tel', 'tel', ' inputmode="tel" placeholder="300 123 4567"') . '
' . $campo('city', 'ciudad', 'Ciudad', 'text', 'address-level2', ' placeholder="Medellín"') . '
          </div>
          <fieldset class="field">
            <legend>' . e($f['pregunta_espacio'] ?? '') . '</legend>
            <div class="chips">
' . $chips . '            </div>
          </fieldset>
          <div class="field">
            <label for="f-msg">' . e($f['idea'] ?? '') . ' <span class="field__opt">(opcional)</span></label>
            <textarea id="f-msg" name="mensaje" rows="4" placeholder="' . e($f['idea_ejemplo'] ?? '') . '"></textarea>
          </div>
          <div class="field">
            <label class="check"><input id="f-ok" type="checkbox" name="autorizo" required aria-describedby="e-ok"><span>Acepto los <a href="' . ombu_u('legal/terminos-y-condiciones.html') . '" target="_blank">términos y condiciones</a> y autorizo a OMBU Renovaciones a tratar mis datos personales según su <a href="' . ombu_u('legal/politica-de-datos.html') . '" target="_blank">política de tratamiento de datos</a>.</span></label>
            <p class="field__err" id="e-ok" aria-live="polite"></p>
          </div>
          <button class="btn btn--lg btn--block form__submit" type="submit">' . e($f['boton'] ?? '') . ' ' . ico('i-arrow') . '</button>
          <p class="form__note">' . e($f['nota'] ?? '') . '</p>
        </form>
        <div class="form form--ok" id="form-ok" tabindex="-1" hidden>
          <span class="form__ok-ico">' . ico('i-check') . '</span>
          <h2 class="form__title">' . e($f['gracias_titulo'] ?? '') . '</h2>
          <p>' . e($f['gracias_texto'] ?? '') . '</p>
          <p class="form__note">¿No se abrió WhatsApp? <a id="form-wa" href="' . ombu_wa() . '" target="_blank" rel="noopener">Envía tu mensaje aquí</a>.</p>
        </div>
      </div>
    </div>
  </section>

' . sec_faq();
    return ombu_pagina($P['seo'], 'contacto', 'contacto', $cuerpo, ['inicio.js']);
}

function pag_blog_indice() {
    $P = ombu_pag('blog');
    $migas = [['Inicio', ombu_u()], ['Blog', null]];
    $art = ombu_articulos();
    if (!$art) return ombu_pagina($P['seo'], 'blog', 'blog', ombu_phero($P['portada'], $migas) . ombu_banda(), ['blog.js']);
    $d = $art[0];
    $resto = implode("\n", array_map(fn($a) => str_replace(['<h3 class="post__title">', '</h3>'], ['<h2 class="post__title">', '</h2>'], ombu_tarjeta($a)), array_slice($art, 1)));
    $cats = array_unique(array_map(fn($a) => $a['categoria'] ?? '', $art));
    sort($cats);
    $chips = '';
    foreach ($cats as $c) $chips .= '          <button class="filter" type="button" aria-pressed="false" data-filter="' . e($c) . '">' . e($c) . "</button>\n";
    $cuerpo = ombu_phero($P['portada'], $migas) . '
  <section class="wrap blist" aria-label="Artículos">
    <article class="feature reveal" data-cat="' . e($d['categoria'] ?? '') . '">
      <a class="feature__link" href="' . ombu_u('blog/' . $d['url'] . '.html') . '">
        <div class="feature__media">' . foto($d['foto'] ?? '', $d['alt'] ?? '', '(min-width: 960px) 700px, 100vw', false) . '</div>
        <div class="feature__body">
          <p class="post__meta"><span class="post__cat">' . e($d['categoria'] ?? '') . '</span><span>' . fecha_larga($d['fecha'] ?? '') . '</span><span>' . (int) ($d['lectura'] ?? 5) . ' min</span></p>
          <h2 class="feature__title">' . tit($d) . '</h2>
          <p class="post__excerpt">' . e($d['resumen'] ?? '') . '</p>
          <span class="btn">Leer artículo ' . ico('i-arrow') . '</span>
        </div>
      </a>
    </article>

    <div class="filters" role="group" aria-label="Filtrar por tema">
      <button class="filter" type="button" aria-pressed="true" data-filter="">Todos</button>
' . $chips . '    </div>
    <ul class="posts" id="posts" role="list">
' . str_replace('<li class="post"', '<li class="post post--dup"', ombu_tarjeta($d, 'h2')) . '
' . $resto . '
    </ul>
    <p class="posts__empty" id="posts-empty" hidden>Todavía no hay artículos en este tema.</p>
  </section>

' . ombu_banda();
    return ombu_pagina($P['seo'], 'blog', 'blog', $cuerpo, ['blog.js']);
}

function pag_articulo($a) {
    $otros = array_values(array_filter(ombu_articulos(), fn($x) => $x['url'] !== $a['url']));
    $titulo_txt = ($a['titulo'] ?? '') . ' ' . ($a['titulo_em'] ?? '');
    $img = ombu_foto_info($a['foto'] ?? '');
    $ld = '  <script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $titulo_txt,
        'description' => $a['resumen'] ?? '', 'datePublished' => $a['fecha'] ?? '', 'image' => $img ? $img[0] : '',
        'author' => ['@type' => 'Organization', 'name' => 'OMBU Renovaciones']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    $share = rawurlencode($titulo_txt . ' · OMBU Renovaciones');
    $pie = !empty($a['pie_foto']) ? '<figcaption>' . e($a['pie_foto']) . '</figcaption>' : '';
    $mark = ombu_a('img/marca.svg#ombu-mark');
    $cuerpo = '  <article class="art">
    <header class="art__head wrap">
      <nav class="crumbs" aria-label="Ruta"><a href="' . ombu_u() . '">Inicio</a><span aria-hidden="true">/</span><a href="' . ombu_u('blog/') . '">Blog</a><span aria-hidden="true">/</span><span aria-current="page">' . e($a['categoria'] ?? '') . '</span></nav>
      <p class="post__meta"><span class="post__cat">' . e($a['categoria'] ?? '') . '</span><span><time datetime="' . e($a['fecha'] ?? '') . '">' . fecha_larga($a['fecha'] ?? '') . '</time></span><span>' . (int) ($a['lectura'] ?? 5) . ' min de lectura</span></p>
      <h1 class="display art__title">' . tit($a) . '</h1>
      <p class="lead art__lead">' . e($a['resumen'] ?? '') . '</p>
      <p class="art__by"><span class="art__avatar" aria-hidden="true"><svg viewBox="0 0 2250 2250"><use href="' . $mark . '"/></svg></span><span><strong>' . e($a['autor'] ?? 'Equipo OMBU') . '</strong>Diseño y construcción</span></p>
    </header>
    <figure class="art__cover wrap">
      ' . foto($a['foto'] ?? '', $a['alt'] ?? '', '(min-width: 960px) 1100px, 100vw', false) . '
      ' . $pie . '
    </figure>
    <div class="art__layout wrap">
      <div class="prose">
' . md($a['cuerpo'] ?? '', true) . '
      </div>
      <aside class="art__side">
        <div class="share" aria-label="Compartir">
          <p>Compartir</p>
          <a class="icon-btn" href="https://wa.me/?text=' . $share . '%20" data-share-wa target="_blank" rel="noopener" aria-label="Compartir por WhatsApp">' . ico('i-wa') . '</a>
          <button class="icon-btn" type="button" data-copy aria-label="Copiar enlace">' . ico('i-link') . '</button>
          <span class="share__ok" role="status"></span>
        </div>
      </aside>
    </div>
    <section class="wrap art__cta reveal" aria-labelledby="cta-title">
      <div class="cta-box on-dark">
        <svg class="cta-box__mark" viewBox="0 0 2250 2250" aria-hidden="true"><use href="' . $mark . '"/></svg>
        <h2 class="cta-box__title" id="cta-title">¿Quieres transformar <em>tu espacio?</em></h2>
        <p>Cuéntanos qué tienes en mente. La primera reunión es gratuita.</p>
        <div class="cta-box__btns">
          <a class="btn btn--light btn--lg" href="' . e(ombu_wa_cotizar()) . '" target="_blank" rel="noopener">' . ico('i-wa') . ' Empezar mi proyecto</a>
        </div>
      </div>
    </section>
  </article>

' . sec_blog(['eyebrow' => 'Sigue leyendo', 'titulo' => 'Más ideas', 'titulo_em' => 'del blog', 'enlace' => 'Ver todo el blog'], $otros);
    return ombu_pagina(['titulo' => $titulo_txt . ' · Blog OMBU', 'descripcion' => $a['resumen'] ?? ''], 'blog', 'articulo', $cuerpo, ['blog.js'], 'article', $ld);
}

function pag_legal($archivo) {
    $o = ombu_pag($archivo)['documento'] ?? [];
    $nombre = OMBU_LEGALES[$archivo];
    $otros = '';
    foreach (OMBU_LEGALES as $f => $t) $otros .= '<li><a href="' . ombu_u('legal/' . $f . '.html') . '"' . ($f === $archivo ? ' aria-current="page"' : '') . '>' . $t . '</a></li>';
    $cuerpo = '  <article class="art legal">
    <header class="art__head wrap">
      <nav class="crumbs" aria-label="Ruta"><a href="' . ombu_u() . '">Inicio</a><span aria-hidden="true">/</span><span aria-current="page">' . $nombre . '</span></nav>
      <h1 class="display art__title">' . tit($o) . '</h1>
      <p class="lead art__lead">' . e($o['texto'] ?? '') . '</p>
      <p class="post__meta"><span>Vigente desde el ' . e($o['vigencia'] ?? '') . '</span></p>
    </header>
    <div class="wrap legal__body">
      <div class="prose">
' . md($o['cuerpo'] ?? '') . '
      </div>
      <nav class="legal__nav" aria-label="Documentos legales">
        <p>Documentos legales</p>
        <ul role="list">' . $otros . '</ul>
      </nav>
    </div>
  </article>
';
    return ombu_pagina(['titulo' => ($o['titulo'] ?? '') . ' ' . ($o['titulo_em'] ?? '') . ' · OMBU Renovaciones', 'descripcion' => $o['texto'] ?? ''], '', 'legal', $cuerpo);
}

function pag_404() {
    $cuerpo = ombu_phero(['titulo' => 'No encontramos', 'titulo_em' => 'esta página.', 'texto' => 'Puede que la dirección haya cambiado. Vuelve al [inicio](' . ombu_u() . ') o mira nuestros [proyectos](' . ombu_u('proyectos.html') . ').'],
        [['Inicio', ombu_u()], ['Página no encontrada', null]]) . ombu_banda();
    return ombu_pagina(['titulo' => 'Página no encontrada · OMBU Renovaciones', 'descripcion' => ''], '', 'error', $cuerpo);
}

function ombu_sitemap() {
    $urls = ['', 'nosotros.html', 'proyectos.html', 'contacto.html', 'servicios/', 'blog/'];
    foreach (ombu_servicios() as $s) $urls[] = 'servicios/' . $s['url'] . '.html';
    foreach (ombu_articulos() as $a) $urls[] = 'blog/' . $a['url'] . '.html';
    foreach (array_keys(OMBU_LEGALES) as $f) $urls[] = 'legal/' . $f . '.html';
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) $x .= '  <url><loc>' . e(home_url('/' . $u)) . "</loc></url>\n";
    return $x . "</urlset>\n";
}
