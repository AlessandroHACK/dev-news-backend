<?php
/**
 * Plugin Name: Dev News Core
 * Description: Lógica headless de Dev News (REST, CORS, revalidación).
 * Version:     1.0.0
 */

// Evita que el archivo se ejecute fuera de WordPress.
defined( 'ABSPATH' ) || exit;

// Devuelve la imagen destacada del post (alt + tamaños) o null si no tiene.
function devnews_get_featured_image( $post ) {
	// ID de la imagen destacada del post.
	$id = get_post_thumbnail_id( $post['id'] );

	// Sin imagen: devuelve null.
	if ( ! $id ) {
		return null;
	}

	$images = array();

	// Tamaños que se mandan a Next.
	$image_sizes = array( 'thumbnail', 'medium', 'large', 'full' );

	// Obtiene url, ancho y alto de cada tamaño.
	foreach ( $image_sizes as $size ) {
		$image = wp_get_attachment_image_src( $id, $size );

		// Si el tamaño no existe, pasa al siguiente.
		if ( ! $image ) {
			continue;
		}

		$images[ $size ] = array(
			'url'    => $image[0],
			'width'  => $image[1],
			'height' => $image[2],
		);
	}

	return array(
		'alt'   => get_post_meta( $id, '_wp_attachment_image_alt', true ), // Texto alternativo.
		'sizes' => $images,
	);
}

// Devuelve la categoría principal del post (id, nombre, slug) o null si no tiene.
function devnews_get_post_category( $post ) {
	$categories = get_the_category( $post['id'] );

	if ( empty( $categories ) ) {
		return null;
	}

	// Se usa la primera categoría para armar la URL en Next (/categoria/post).
	$category = $categories[0];

	return array(
		'id'   => $category->term_id,
		'name' => html_entity_decode( $category->name ), // "Cloud &amp; DevOps" → "Cloud & DevOps".
		'slug' => $category->slug,
	);
}

// Agrega los campos "featured_image" y "category" a la respuesta de /wp-json/wp/v2/posts.
add_action( 'rest_api_init', function () {
	register_rest_field( 'post', 'featured_image', [
		'get_callback' => 'devnews_get_featured_image',
		'schema'       => null,
	] );

	register_rest_field( 'post', 'category', [
		'get_callback' => 'devnews_get_post_category',
		'schema'       => null,
	] );
} );


// Categorías fijas del sitio (slug => nombre).
function devnews_get_categories() {
	return array(
		'desarrollo'   => 'Desarrollo',
		'ia'           => 'IA',
		'industria'    => 'Industria',
		'cloud-devops' => 'Cloud & DevOps',
	);
}

// Crea las categorías si no existen.
function devnews_create_categories() {
	foreach ( devnews_get_categories() as $slug => $name ) {
		if ( ! term_exists( $slug, 'category' ) ) {
			wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		}
	}
}

// Se ejecuta al activar el plugin.
register_activation_hook( __FILE__, 'devnews_create_categories' );

// Permite filtrar posts por slug de categoría: /posts?category_slug=ia
function devnews_filter_posts_by_category_slug( $args, $request ) {
	$slug = $request->get_param( 'category_slug' );

	// Sin el parámetro, la consulta queda igual.
	if ( empty( $slug ) ) {
		return $args;
	}

	// Busca la categoría por slug (no por ID).
	$args['tax_query'][] = array(
		'taxonomy' => 'category',
		'field'    => 'slug',
		'terms'    => sanitize_title( $slug ),
	);

	return $args;
}

// Se aplica a la consulta de /wp-json/wp/v2/posts (2 = recibe $args y $request).
add_filter( 'rest_post_query', 'devnews_filter_posts_by_category_slug', 10, 2 );