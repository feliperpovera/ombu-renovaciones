<?php
/**
 * «Contenido OMBU» en el admin de WordPress: el mismo editor que tenía el sitio (panel/),
 * con los datos guardados en la base de WordPress y las fotos en la biblioteca de medios.
 * Lo pueden usar los usuarios que editan páginas (Administrador o Editor).
 */
defined('ABSPATH') || exit;

const OMBU_CAP = 'edit_pages';

add_action('admin_menu', function () {
    add_menu_page('Contenido OMBU', 'Contenido OMBU', OMBU_CAP, 'ombu', '__return_null', 'dashicons-admin-home', 2);
});

// El editor ocupa la pantalla completa (sin el marco del admin)
add_action('admin_init', function () {
    if (($_GET['page'] ?? '') !== 'ombu' || !current_user_can(OMBU_CAP)) return;
    $u = wp_get_current_user();
    $cfg = [
        'rest' => esc_url_raw(rest_url('ombu/v1/')),
        'media' => esc_url_raw(rest_url('wp/v2/media')),
        'nonce' => wp_create_nonce('wp_rest'),
        'sitio' => home_url('/'),
        'fotos' => OMBU_URI . '/fotos/',
        'admin' => admin_url(),
        'usuario' => $u->user_email ?: $u->user_login,
    ];
    $P = OMBU_URI . '/panel/';
    $v = OMBU_VERSION;
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Contenido · OMBU</title>
<link rel="icon" href="' . $P . 'logo.svg">
<link rel="stylesheet" href="' . $P . 'panel.css?v=' . $v . '">
</head>
<body>
<div id="app"></div>
<div id="toast" role="status" aria-live="polite"></div>
<script>window.OMBU_WP = ' . wp_json_encode($cfg) . ';</script>
<script type="module" src="' . $P . 'panel.js?v=' . $v . '"></script>
</body>
</html>';
    exit;
});

/* ---------------------------------------------------------------- API del editor */

add_action('rest_api_init', function () {
    $puede = fn() => current_user_can(OMBU_CAP);
    $tablas = '(?P<t>paginas|servicios|proyectos|blog|solicitudes)';

    register_rest_route('ombu/v1', '/' . $tablas, [
        ['methods' => 'GET', 'permission_callback' => $puede, 'callback' => function ($r) {
            $t = $r['t'];
            $v = ombu_tabla($t);
            if ($t === 'paginas') return array_map(fn($id) => ['id' => $id, 'contenido' => $v[$id]], array_keys($v));
            return array_values($v);
        }],
        ['methods' => 'POST', 'permission_callback' => $puede, 'callback' => function ($r) {
            $t = $r['t'];
            if ($t === 'solicitudes') return new WP_Error('ombu', 'Las solicitudes no se editan.', ['status' => 400]);
            $b = $r->get_json_params();
            $filas = $b['filas'] ?? [];
            if (isset($filas['id']) || isset($filas['url'])) $filas = [$filas];
            $v = ombu_tabla($t);
            foreach ($filas as $f) {
                if ($t === 'paginas') {
                    if (empty($f['id']) || !preg_match('/^[a-z0-9-]+$/', $f['id'])) return new WP_Error('ombu', 'Página no válida.', ['status' => 400]);
                    $v[$f['id']] = $f['contenido'] ?? [];
                    continue;
                }
                if (empty($f['url']) || !preg_match('/^[a-z0-9-]+$/', $f['url'])) {
                    return new WP_Error('ombu', 'La dirección (url) solo admite minúsculas, números y guiones.', ['status' => 400]);
                }
                $i = array_search($f['url'], array_column($v, 'url'), true);
                if ($i !== false && !empty($b['nuevo'])) return new WP_Error('ombu', 'Ya existe un registro con esa dirección (url).', ['status' => 409]);
                if ($i === false) $v[] = $f; else $v[$i] = array_merge($v[$i], $f);
            }
            ombu_guardar_tabla($t, $t === 'paginas' ? $v : array_values($v));
            return ['ok' => true];
        }],
        ['methods' => 'DELETE', 'permission_callback' => $puede, 'callback' => function ($r) {
            $t = $r['t'];
            $url = (string) $r->get_param('url');
            if ($t === 'paginas' || $t === 'solicitudes') return new WP_Error('ombu', 'No se puede borrar.', ['status' => 400]);
            ombu_guardar_tabla($t, array_values(array_filter(ombu_tabla($t), fn($f) => ($f['url'] ?? '') !== $url)));
            return ['ok' => true];
        }],
    ]);

    // Formulario de contacto del sitio (público)
    register_rest_route('ombu/v1', '/solicitud', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function ($r) {
            $b = $r->get_json_params() ?: [];
            $campo = fn($k, $max) => mb_substr(sanitize_textarea_field((string) ($b[$k] ?? '')), 0, $max);
            $s = ['creado' => current_time('c'), 'nombre' => $campo('nombre', 200), 'whatsapp' => $campo('whatsapp', 40),
                'ciudad' => $campo('ciudad', 120), 'tipo' => $campo('tipo', 120), 'mensaje' => $campo('mensaje', 4000)];
            if (trim($s['nombre']) === '') return new WP_Error('ombu', 'Falta el nombre.', ['status' => 400]);
            // Límite: 5 envíos cada 10 minutos por dirección IP
            $llave = 'ombu_sol_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
            $n = (int) get_transient($llave);
            if ($n >= 5) return new WP_Error('ombu', 'Demasiados envíos. Intenta más tarde.', ['status' => 429]);
            set_transient($llave, $n + 1, 10 * MINUTE_IN_SECONDS);

            $lista = ombu_tabla('solicitudes');
            array_unshift($lista, $s);
            update_option('ombu_solicitudes', array_slice($lista, 0, 500), false);

            // Aviso por correo al correo de «Datos generales» (o al del administrador)
            $para = ombu_gen()['legal']['correo'] ?? '';
            if (!is_email($para)) $para = get_option('admin_email');
            wp_mail($para, 'Nueva solicitud desde la web: ' . $s['nombre'],
                "Nombre: {$s['nombre']}\nCelular: {$s['whatsapp']}\nCiudad: {$s['ciudad']}\nEspacio: {$s['tipo']}\n\n{$s['mensaje']}\n\nVer todas: " . admin_url('admin.php?page=ombu#solicitudes'));
            return ['ok' => true];
        },
    ]);
});
