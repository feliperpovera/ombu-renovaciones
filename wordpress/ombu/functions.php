<?php
/**
 * OMBU Renovaciones · tema de WordPress.
 *
 * El sitio no usa páginas ni entradas de WordPress: cada dirección (/, /nosotros.html, /servicios/diseno.html…)
 * la arma inc/render.php con el contenido guardado en la base (opciones «ombu_*»).
 * Ese contenido se edita en el admin: menú «Contenido OMBU» (inc/admin.php).
 * La primera vez se carga desde contenido/ (copia del contenido inicial).
 */
defined('ABSPATH') || exit;

define('OMBU_DIR', get_template_directory());
define('OMBU_URI', get_template_directory_uri());
define('OMBU_VERSION', wp_get_theme(get_template())->get('Version'));

require OMBU_DIR . '/inc/datos.php';
require OMBU_DIR . '/inc/render.php';
require OMBU_DIR . '/inc/rutas.php';
require OMBU_DIR . '/inc/admin.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
});
