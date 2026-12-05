<?php
/**
 * Conversión automática de las fotos subidas a WebP.
 *
 * Cuando alguien sube un JPEG o PNG (biblioteca de medios, galería de tienda,
 * fotos de producto en WCFM, panel de comunidad, gestor de contenido...) el
 * archivo original se reemplaza por su versión WebP antes de crear el adjunto.
 * Todo el sitio lo sirve más liviano sin tocar plantillas ni plugins.
 *
 *  1. 'wp_handle_upload': convierte el archivo original (JPEG/PNG → WebP).
 *     Es el único punto por el que pasan todas las subidas de WordPress.
 *  2. 'image_editor_output_format': los tamaños derivados (miniatura, medium,
 *     large...) que WordPress genera después también salen en WebP.
 *
 * A prueba de fallos: si el servidor no puede generar WebP, si la conversión
 * falla o si el WebP resultante no pesa menos, se conserva el archivo original
 * tal cual. Los GIF (pueden ser animados) y los SVG no se tocan.
 *
 * Solo afecta a subidas NUEVAS: la biblioteca existente no se modifica.
 *
 * @package Amazonia_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Formatos que se convierten. GIF queda fuera a propósito (animación).
 *
 * @return string[]
 */
function amazonia_webp_source_mimes() {
	return (array) apply_filters( 'amazonia_webp_source_mimes', array( 'image/jpeg', 'image/png' ) );
}

/**
 * ¿Este servidor puede generar WebP? (GD con imagewebp o Imagick con WebP)
 */
function amazonia_webp_supported() {
	static $supported = null;
	if ( null === $supported ) {
		$supported = (bool) wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	}
	return $supported;
}

/**
 * Convierte el archivo recién subido a WebP.
 *
 * @param array  $upload  { file, url, type } tal como lo deja WordPress.
 * @param string $context 'upload' o 'sideload'.
 * @return array El mismo arreglo, con file/url/type apuntando al WebP si se convirtió.
 */
function amazonia_convert_upload_to_webp( $upload, $context = 'upload' ) {
	if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['file'] ) || empty( $upload['type'] ) ) {
		return $upload;
	}
	if ( ! in_array( $upload['type'], amazonia_webp_source_mimes(), true ) ) {
		return $upload;
	}
	if ( ! apply_filters( 'amazonia_convert_upload_to_webp', true, $upload, $context ) ) {
		return $upload;
	}
	if ( ! amazonia_webp_supported() || ! is_readable( $upload['file'] ) ) {
		return $upload;
	}

	$editor = wp_get_image_editor( $upload['file'] );
	if ( is_wp_error( $editor ) ) {
		return $upload;
	}

	// Aplica la rotación EXIF (fotos de celular) antes de que se pierdan los metadatos.
	if ( method_exists( $editor, 'maybe_exif_rotate' ) ) {
		$editor->maybe_exif_rotate();
	}
	$editor->set_quality( (int) apply_filters( 'amazonia_webp_quality', 82, $upload ) );

	$dir      = dirname( $upload['file'] );
	$basename = wp_unique_filename( $dir, pathinfo( $upload['file'], PATHINFO_FILENAME ) . '.webp' );
	$saved    = $editor->save( $dir . '/' . $basename, 'image/webp' );

	if ( is_wp_error( $saved ) || empty( $saved['path'] ) || ! file_exists( $saved['path'] ) ) {
		return $upload;
	}

	// Si el WebP no es más liviano, no vale la pena: se queda el original.
	if ( filesize( $saved['path'] ) >= filesize( $upload['file'] ) ) {
		wp_delete_file( $saved['path'] );
		return $upload;
	}

	wp_delete_file( $upload['file'] );

	$upload['file'] = $saved['path'];
	$upload['url']  = trailingslashit( dirname( $upload['url'] ) ) . wp_basename( $saved['path'] );
	$upload['type'] = 'image/webp';

	return $upload;
}
add_filter( 'wp_handle_upload', 'amazonia_convert_upload_to_webp', 10, 2 );

/**
 * Tamaños derivados en WebP (miniaturas, medium, large...).
 *
 * @param array $formats Mapa mime origen => mime destino.
 * @return array
 */
function amazonia_webp_output_formats( $formats ) {
	if ( amazonia_webp_supported() ) {
		foreach ( amazonia_webp_source_mimes() as $mime ) {
			$formats[ $mime ] = 'image/webp';
		}
	}
	return $formats;
}
add_filter( 'image_editor_output_format', 'amazonia_webp_output_formats' );
