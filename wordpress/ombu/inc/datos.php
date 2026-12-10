<?php
/**
 * Contenido del sitio en la base de WordPress.
 *   ombu_paginas      [id => contenido]  (general, inicio, nosotros, servicios, proyectos, contacto, blog y los 4 legales)
 *   ombu_servicios    [ {url, orden, publicado, …}, … ]
 *   ombu_proyectos    [ {url, orden, publicado, destacado, …}, … ]
 *   ombu_blog         [ {url, publicado, fecha, …}, … ]
 *   ombu_solicitudes  [ {creado, nombre, whatsapp, ciudad, tipo, mensaje}, … ]
 * Si una opción no existe todavía, se crea con el contenido inicial de contenido/.
 */
defined('ABSPATH') || exit;

const OMBU_TABLAS = ['paginas', 'servicios', 'proyectos', 'blog', 'solicitudes'];

function ombu_semilla($tabla) {
    $base = OMBU_DIR . '/contenido/';
    if ($tabla === 'solicitudes') return [];
    if ($tabla === 'paginas') {
        $out = [];
        foreach (glob($base . 'paginas/*.json') as $f) $out[basename($f, '.json')] = json_decode(file_get_contents($f), true);
        return $out;
    }
    $out = [];
    foreach (glob($base . $tabla . '/*.json') as $f) $out[] = json_decode(file_get_contents($f), true);
    return $out;
}

/** Campos que se agregaron al tema después de guardar el contenido: toman el valor inicial hasta que se editen. */
function ombu_completar($guardado, $inicial, $nivel = 0) {
    foreach ($inicial as $k => $x) {
        if (!array_key_exists($k, $guardado)) $guardado[$k] = $x;
        elseif ($nivel < 2 && is_array($x) && is_array($guardado[$k]) && !array_is_list($x)) $guardado[$k] = ombu_completar($guardado[$k], $x, $nivel + 1);
    }
    return $guardado;
}

function ombu_tabla($tabla) {
    static $cache = [];
    if (isset($cache[$tabla])) return $cache[$tabla];
    $v = get_option('ombu_' . $tabla, null);
    if ($v === null) {
        $v = ombu_semilla($tabla);
        add_option('ombu_' . $tabla, $v, '', false);
    } elseif ($tabla === 'paginas') {
        $ini = ombu_semilla('paginas');
        $v = ombu_completar($v, $ini);
        // Mensaje de WhatsApp inicial anterior, si OMBU no lo ha cambiado: pasa al nuevo
        if (($v['general']['contacto']['mensaje_whatsapp'] ?? '') === 'Hola OMBU, quiero cotizar la renovación de mi espacio.') {
            $v['general']['contacto']['mensaje_whatsapp'] = $ini['general']['contacto']['mensaje_whatsapp'];
        }
        // «Nuestro equipo»: las casillas sin foto muestran una genérica hasta que OMBU suba la suya
        foreach ($v['nosotros']['equipo']['fotos'] ?? [] as $i => $x) {
            if (empty($x['foto'])) $v['nosotros']['equipo']['fotos'][$i]['foto'] = $ini['nosotros']['equipo']['fotos'][$i]['foto'] ?? '';
        }
    }
    return $cache[$tabla] = $v;
}

function ombu_guardar_tabla($tabla, $valor) {
    update_option('ombu_' . $tabla, $valor, false);
    // Que el sitio muestre el cambio enseguida (caché de LiteSpeed y de Hostinger)
    do_action('litespeed_purge_all');
    if (function_exists('wp_cache_flush')) wp_cache_flush();
}

/* Listas ya ordenadas y solo lo publicado (para el sitio) */
function ombu_pag($id) { $p = ombu_tabla('paginas'); return $p[$id] ?? []; }
function ombu_servicios() {
    $l = array_values(array_filter(ombu_tabla('servicios'), fn($s) => $s['publicado'] ?? true));
    usort($l, fn($a, $b) => ($a['orden'] ?? 0) <=> ($b['orden'] ?? 0));
    return $l;
}
function ombu_proyectos() {
    $l = array_values(array_filter(ombu_tabla('proyectos'), fn($p) => $p['publicado'] ?? true));
    usort($l, fn($a, $b) => ($a['orden'] ?? 0) <=> ($b['orden'] ?? 0));
    return $l;
}
function ombu_articulos() {
    $l = array_values(array_filter(ombu_tabla('blog'), fn($a) => $a['publicado'] ?? true));
    usort($l, fn($a, $b) => strcmp($b['fecha'] ?? '', $a['fecha'] ?? ''));
    return $l;
}
