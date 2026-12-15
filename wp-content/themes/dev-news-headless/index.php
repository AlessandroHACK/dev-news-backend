<?php
/**
 * Toda petición al frontend de WordPress se redirige a Next.js.
 * /wp-admin y /wp-json no pasan por aquí, siguen funcionando.
 */

defined( 'ABSPATH' ) || exit;

$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';

// 302 en desarrollo: el navegador no cachea la redirección. Cambiar a 301 en producción.
wp_redirect( esc_url_raw( untrailingslashit( HEADLESS_FRONTEND_URL ) . $path ), 302 );
exit;
