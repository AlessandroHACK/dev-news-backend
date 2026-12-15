<?php
/**
 * Dev News Headless: funciones mínimas del tema.
 *
 * La lógica de negocio (CPT, endpoints, CORS, revalidación) va en el plugin,
 * no aquí. Este archivo solo activa soportes que el panel necesita.
 */

defined( 'ABSPATH' ) || exit;

// URL del frontend de Next.js. Se puede sobrescribir definiéndola en wp-config.php.
if ( ! defined( 'HEADLESS_FRONTEND_URL' ) ) {
	define( 'HEADLESS_FRONTEND_URL', 'http://localhost:3000' );
}

add_action( 'after_setup_theme', function () {
	// Imagen destacada en el editor y en la REST API (featured_media / _embed).
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'title-tag' );
} );

