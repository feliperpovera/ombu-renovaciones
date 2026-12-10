<?php
/**
 * Direcciones del sitio. Se mantienen las del sitio estático (/nosotros.html, /servicios/diseno.html…)
 * para no perder enlaces ni posiciones en Google. El admin de WordPress (/wp-admin) sigue igual.
 */
defined('ABSPATH') || exit;

function ombu_ruta($ruta) {
    $ruta = trim($ruta, '/');
    $ruta = preg_replace('#(^|/)index\.html$#', '', $ruta);

    // Direcciones del WordPress anterior y del sitio estático
    $viejas = ['proyectos' => 'proyectos.html', 'proyectoss' => 'proyectos.html', 'contacto' => 'contacto.html',
        'por-que-elegirnos' => 'nosotros.html', 'inicio' => '', 'sitio' => '', 'admin' => 'wp-admin/admin.php?page=ombu'];
    if (isset($viejas[$ruta])) return ['redirigir', home_url('/' . $viejas[$ruta])];

    if ($ruta === '') return ['html', 'pag_inicio'];
    if ($ruta === 'nosotros.html') return ['html', 'pag_nosotros'];
    if ($ruta === 'proyectos.html') return ['html', 'pag_proyectos'];
    if ($ruta === 'contacto.html') return ['html', 'pag_contacto'];
    if ($ruta === 'servicios') return ['html', 'pag_servicios'];
    if ($ruta === 'blog') return ['html', 'pag_blog_indice'];
    if ($ruta === 'sitemap.xml') return ['xml', 'ombu_sitemap'];
    if (preg_match('#^servicios/([a-z0-9-]+)\.html$#', $ruta, $m)) {
        foreach (ombu_servicios() as $s) if ($s['url'] === $m[1]) return ['html', fn() => pag_servicio($s)];
    }
    if (preg_match('#^blog/([a-z0-9-]+)\.html$#', $ruta, $m)) {
        foreach (ombu_articulos() as $a) if ($a['url'] === $m[1]) return ['html', fn() => pag_articulo($a)];
    }
    if (preg_match('#^legal/([a-z-]+)\.html$#', $ruta, $m) && isset(OMBU_LEGALES[$m[1]])) return ['html', fn() => pag_legal($m[1])];
    return null;
}

// Antes de que WordPress busque entradas: si la dirección es del sitio, se arma y se envía.
add_action('parse_request', function ($wp) {
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) return;
    $ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = parse_url(home_url('/'), PHP_URL_PATH) ?: '/';
    if (str_starts_with($ruta, $base)) $ruta = substr($ruta, strlen($base));
    if (preg_match('#^(wp-|xmlrpc|feed|robots\.txt|favicon\.ico)#', $ruta)) return;

    $r = ombu_ruta(rawurldecode($ruta));
    if ($r && $r[0] === 'redirigir') { wp_safe_redirect($r[1], 301); exit; }
    if ($r) {
        status_header(200);
        nocache_headers(); // si no, Hostinger guarda la página 7 días y los cambios del editor no se ven
        header($r[0] === 'xml' ? 'Content-Type: application/xml; charset=utf-8' : 'Content-Type: text/html; charset=utf-8');
        echo ($r[1])();
        exit;
    }
    // Cualquier otra dirección (entradas, páginas o archivos viejos de WordPress): página «no encontrada»
    status_header(404);
    nocache_headers();
    echo pag_404();
    exit;
}, 0);

// WordPress manda /sitemap.xml a su propio sitemap antes de leer la dirección: se responde aquí primero
add_action('init', function () {
    $ruta = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($ruta !== parse_url(home_url('/sitemap.xml'), PHP_URL_PATH)) return;
    status_header(200);
    header('Content-Type: application/xml; charset=utf-8');
    echo ombu_sitemap();
    exit;
}, 0);

add_filter('robots_txt', function () {
    return "User-agent: *\nAllow: /\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: " . home_url('/sitemap.xml') . "\n";
}, 99);
add_filter('wp_sitemaps_enabled', '__return_false');
