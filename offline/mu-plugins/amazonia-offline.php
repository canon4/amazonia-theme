<?php
/**
 * Plugin Name: Amazonia — Modo offline
 * Description: Ajustes para usar el marketplace sin internet: solo transferencia bancaria, recogida local, sin mapas ni servicios externos.
 * Version:     1.0.0
 *
 * Solo actúa si wp-config.php define AMAZONIA_OFFLINE. Se instala copiándolo a
 * wp-content/mu-plugins/ de la copia offline (ver offline/README.md).
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'AMAZONIA_OFFLINE' ) || ! AMAZONIA_OFFLINE ) {
	return;
}

// ─── Pagos: solo transferencia bancaria directa ───────────────────────────────
add_filter( 'woocommerce_available_payment_gateways', function ( $gateways ) {
	return isset( $gateways['bacs'] ) ? [ 'bacs' => $gateways['bacs'] ] : $gateways;
}, 999 );

// ─── Envío: solo recogida local ───────────────────────────────────────────────
add_filter( 'woocommerce_package_rates', function ( $rates ) {
	$pickup = array_filter( $rates, function ( $rate ) {
		return in_array( $rate->get_method_id(), [ 'local_pickup', 'pickup_location' ], true );
	} );
	return $pickup ?: $rates;
}, 999 );

// ─── Mapas de WCFM (tiles y geocodificación necesitan internet) ───────────────
// Prioridad > 500 porque WCFM registra su propio filtro de capacidad en 500.
foreach ( [
	'wcfm_is_allow_show_map',
	'wcfm_is_allow_store_map_location',
	'wcfm_is_allow_wc_geolocate',
	'wcfm_is_allow_product_location_display',
	'wcfmmp_is_allow_store_list_map',
	'wcfmmp_is_allow_product_list_map',
	'wcfmmp_is_allow_checkout_user_location',
	'wcfmmp_is_allow_store_list_by_user_location',
] as $hook ) {
	add_filter( $hook, '__return_false', 999 );
}

// ─── Servicios externos de WordPress / WooCommerce ────────────────────────────
add_filter( 'pre_option_show_avatars', '__return_zero' );
add_filter( 'pre_option_woocommerce_allow_tracking', function () { return 'no'; } );
add_filter( 'woocommerce_allow_marketplace_suggestions', '__return_false' );
add_filter( 'woocommerce_admin_features', function ( $features ) {
	return array_values( array_diff( $features, [ 'remote-inbox-notifications', 'remote-free-extensions', 'payment-gateway-suggestions', 'shipping-label-banner', 'marketing' ] ) );
} );

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

add_action( 'wp_dashboard_setup', function () {
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_site_health', 'dashboard', 'normal' );
} );

// Sin internet, los chequeos de actualizaciones solo producen esperas.
add_filter( 'pre_site_transient_update_core', '__return_null' );
add_filter( 'pre_site_transient_update_plugins', '__return_null' );
add_filter( 'pre_site_transient_update_themes', '__return_null' );
remove_action( 'init', 'wp_schedule_update_checks' );

// ─── Aviso en la barra de administración ──────────────────────────────────────
add_action( 'admin_bar_menu', function ( $bar ) {
	$bar->add_node( [
		'id'    => 'amazonia-offline',
		'title' => 'Modo offline',
		'meta'  => [ 'title' => 'Sitio local sin internet: pagos por transferencia y recogida local.' ],
	] );
}, 100 );
