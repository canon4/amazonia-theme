<?php
/**
 * Prepara la base de datos de la copia offline. Se ejecuta UNA vez desde
 * setup-offline.ps1, con internet, después de importar el volcado:
 *
 *   php prepare-db.php <ruta-wordpress-offline> <url-nueva> [--purge-orders]
 *
 * 1. Reemplaza la URL del sitio de origen por la nueva (respetando datos serializados).
 * 2. Desactiva los plugins que dependen de internet.
 * 3. Borra credenciales de Mercado Pago, Envia e IA de la copia.
 * 4. Activa transferencia bancaria y "Recogida local".
 * 5. Opcional: borra pedidos y clientes de producción.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( "Solo por línea de comandos.\n" );
}

$wp_dir  = rtrim( $argv[1] ?? '', '\\/' );
$new_url = rtrim( $argv[2] ?? '', '/' );
$purge   = in_array( '--purge-orders', $argv, true );

if ( ! $wp_dir || ! $new_url || ! file_exists( $wp_dir . '/wp-load.php' ) ) {
	exit( "Uso: php prepare-db.php <ruta-wordpress-offline> <url-nueva> [--purge-orders]\n" );
}

$host                    = parse_url( $new_url, PHP_URL_HOST ) ?: 'localhost';
$_SERVER['HTTP_HOST']    = $host;
$_SERVER['SERVER_NAME']  = $host;
$_SERVER['REQUEST_URI']  = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';

require $wp_dir . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

global $wpdb;

function amz_log( $msg ) {
	echo $msg . "\n";
}

// ─── 1. Reemplazo de URL ──────────────────────────────────────────────────────
$old_url = rtrim( (string) $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'home'" ), '/' );

function amz_replace_deep( $data, $from, $to ) {
	if ( is_string( $data ) ) {
		if ( is_serialized( $data ) ) {
			$un = @unserialize( $data, [ 'allowed_classes' => false ] );
			if ( false !== $un || 'b:0;' === $data ) {
				return serialize( amz_replace_deep( $un, $from, $to ) );
			}
		}
		return str_replace( $from, $to, $data );
	}
	if ( is_array( $data ) ) {
		foreach ( $data as $k => $v ) {
			$data[ $k ] = amz_replace_deep( $v, $from, $to );
		}
	}
	return $data;
}

// La BD es compartida entre producción y el entorno local, así que puede haber
// URLs de ambos orígenes.
foreach ( array_unique( array_filter( [ $old_url, 'http://localhost/wordpress' ] ) ) as $old_url ) {
	if ( $old_url === $new_url ) {
		continue;
	}
	$old_host = preg_replace( '#^https?:#', '', $old_url );
	$from     = [ 'https:' . $old_host, 'http:' . $old_host, str_replace( '/', '\\/', 'https:' . $old_host ), str_replace( '/', '\\/', 'http:' . $old_host ) ];
	$to       = [ $new_url, $new_url, str_replace( '/', '\\/', $new_url ), str_replace( '/', '\\/', $new_url ) ];
	amz_log( "URL: {$old_url} -> {$new_url}" );

	$targets = [
		$wpdb->options  => [ 'option_id', [ 'option_value' ] ],
		$wpdb->posts    => [ 'ID', [ 'post_content', 'post_excerpt', 'guid' ] ],
		$wpdb->postmeta => [ 'meta_id', [ 'meta_value' ] ],
		$wpdb->usermeta => [ 'umeta_id', [ 'meta_value' ] ],
		$wpdb->termmeta => [ 'meta_id', [ 'meta_value' ] ],
		$wpdb->comments => [ 'comment_ID', [ 'comment_content', 'comment_author_url' ] ],
	];

	foreach ( $targets as $table => [ $pk, $cols ] ) {
		foreach ( $cols as $col ) {
			$like = '%' . $wpdb->esc_like( $old_host ) . '%';
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$pk} AS id, {$col} AS val FROM {$table} WHERE {$col} LIKE %s", $like ) );
			$n    = 0;
			foreach ( $rows as $row ) {
				$new = amz_replace_deep( $row->val, $from, $to );
				if ( $new !== $row->val ) {
					$wpdb->update( $table, [ $col => $new ], [ $pk => $row->id ] );
					$n++;
				}
			}
			if ( $n ) {
				amz_log( "  {$table}.{$col}: {$n} filas" );
			}
		}
	}
}

// ─── 2. Plugins que necesitan internet ────────────────────────────────────────
$offline_disabled = [
	'shipping-system-live-rates-fulfillment-envia',
	'amazonia-vendor-shipping',
	'amazonia-mercadopago-split',
	'woocommerce-mercadopago',
	'wcfm-ai-assistant',
	'wcfm-ai-insights',
];
$to_deactivate = array_filter( (array) get_option( 'active_plugins', [] ), function ( $plugin ) use ( $offline_disabled ) {
	return in_array( strtok( $plugin, '/' ), $offline_disabled, true );
} );
if ( $to_deactivate ) {
	deactivate_plugins( $to_deactivate, true );
	amz_log( 'Plugins desactivados: ' . implode( ', ', $to_deactivate ) );
}

// ─── 3. Credenciales de servicios externos ────────────────────────────────────
$secret_options = [ 'amps_settings', 'woocommerce_envia_shipping_settings', 'envia_oauth_connection', 'wcfm_ai_api_key' ];
foreach ( $secret_options as $opt ) {
	delete_option( $opt );
}
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_mp\\_%' OR option_name LIKE 'woocommerce\\_woo-mercado-pago%'" );

foreach ( get_users( [ 'role' => 'wcfm_vendor', 'fields' => 'ID' ] ) as $vendor_id ) {
	$profile = get_user_meta( $vendor_id, 'wcfmmp_profile_settings', true );
	if ( is_array( $profile ) && isset( $profile['payment']['mercado_pago'] ) ) {
		unset( $profile['payment']['mercado_pago'] );
		update_user_meta( $vendor_id, 'wcfmmp_profile_settings', $profile );
	}
}
amz_log( 'Credenciales de Mercado Pago, Envia e IA eliminadas.' );

// ─── 4. Pagos y envío ─────────────────────────────────────────────────────────
$bacs            = (array) get_option( 'woocommerce_bacs_settings', [] );
$bacs['enabled'] = 'yes';
$bacs['title']   = $bacs['title'] ?? 'Transferencia bancaria directa';
update_option( 'woocommerce_bacs_settings', $bacs );

if ( class_exists( 'WC_Shipping_Zones' ) ) {
	$zone    = WC_Shipping_Zones::get_zone( 0 ); // "Ubicaciones no cubiertas por otras zonas"
	$methods = wp_list_pluck( $zone->get_shipping_methods(), 'id' );
	if ( ! in_array( 'local_pickup', $methods, true ) ) {
		$zone->add_shipping_method( 'local_pickup' );
	}
	amz_log( 'Transferencia bancaria activada y "Recogida local" agregada.' );
}

update_option( 'blog_public', '0' );
update_option( 'show_avatars', '0' );

// ─── 5. Datos de producción (opcional) ────────────────────────────────────────
if ( $purge && function_exists( 'wc_get_orders' ) ) {
	$orders = wc_get_orders( [ 'limit' => -1, 'return' => 'ids', 'status' => array_keys( wc_get_order_statuses() ) ] );
	foreach ( $orders as $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->delete( true );
		}
	}
	$customers = get_users( [ 'role' => 'customer', 'fields' => 'ID' ] );
	foreach ( $customers as $uid ) {
		wp_delete_user( $uid );
	}
	amz_log( sprintf( 'Borrados %d pedidos y %d clientes.', count( $orders ), count( $customers ) ) );
}

wp_cache_flush();
flush_rewrite_rules();
amz_log( 'Listo.' );
