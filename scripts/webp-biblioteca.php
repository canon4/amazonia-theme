<?php
/**
 * Genera copias WebP de las imágenes que ya existen en wp-content/uploads.
 *
 * Por cada foto.jpg / foto.png (originales y miniaturas) crea foto.jpg.webp al
 * lado, y con una regla en uploads/.htaccess Apache entrega esa copia a los
 * navegadores que aceptan WebP. Las URL no cambian, la base de datos no se toca
 * y los originales no se modifican.
 *
 * Es PHP suelto (no carga WordPress). Sin --apply solo simula.
 *
 *   php webp-biblioteca.php [opciones]
 *
 *   --dir=RUTA     Carpeta de subidas (por defecto /var/www/html/wp-content/uploads)
 *   --apply        Escribe las copias y la regla de Apache
 *   --quality=N    Calidad WebP de 1 a 100 (por defecto 80)
 *   --force        Vuelve a generar las copias (para cambiar la calidad)
 *   --revert       Quita las copias y la regla (también necesita --apply)
 *
 * En producción, sin copiar el archivo al contenedor:
 *
 *   docker exec -i -u www-data CONTENEDOR php -- --quality=80 < webp-biblioteca.php
 */

if ( PHP_SAPI !== 'cli' ) {
	exit;
}

const MARK_BEGIN = '# BEGIN amazonia-webp';
const MARK_END   = '# END amazonia-webp';

$options = array(
	'dir'     => '/var/www/html/wp-content/uploads',
	'quality' => '80',
	'apply'   => false,
	'force'   => false,
	'revert'  => false,
);

foreach ( array_slice( $argv, 1 ) as $arg ) {
	$parts = explode( '=', $arg, 2 );
	$name  = substr( $parts[0], 2 );
	if ( 0 !== strpos( $parts[0], '--' ) || ! array_key_exists( $name, $options ) ) {
		fail( "Opción desconocida: $arg" );
	}
	$takes_value = is_string( $options[ $name ] );
	if ( $takes_value !== isset( $parts[1] ) ) {
		fail( "Opción mal escrita: $arg" );
	}
	$options[ $name ] = $takes_value ? $parts[1] : true;
}

$dir     = rtrim( $options['dir'], '/\\' );
$quality = (int) $options['quality'];
$apply   = $options['apply'];

if ( ! is_dir( $dir ) ) {
	fail( "No existe la carpeta: $dir" );
}
if ( $quality < 1 || $quality > 100 ) {
	fail( 'La calidad debe estar entre 1 y 100.' );
}
if ( ! $options['revert'] && ! function_exists( 'imagewebp' ) ) {
	fail( 'Este PHP no puede generar WebP (falta GD con soporte WebP).' );
}

function fail( $message ) {
	fwrite( STDERR, $message . PHP_EOL );
	exit( 1 );
}

function files_in( $dir ) {
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			yield $file->getPathname();
		}
	}
}

/** Reescribe el bloque propio de uploads/.htaccess sin tocar el resto. */
function write_htaccess( $dir, $enable ) {
	$path    = $dir . '/.htaccess';
	$current = file_exists( $path ) ? file_get_contents( $path ) : '';
	$pattern = '/' . preg_quote( MARK_BEGIN, '/' ) . '.*?' . preg_quote( MARK_END, '/' ) . '\R?/s';
	$rest    = preg_replace( $pattern, '', $current );

	if ( $enable ) {
		// mod_rewrite añade "Vary: Accept" solo, por la condición sobre esa cabecera.
		$block = MARK_BEGIN . "\n"
			. "<IfModule mod_rewrite.c>\n"
			. "AddType image/webp .webp\n"
			. "RewriteEngine On\n"
			. "RewriteCond %{HTTP_ACCEPT} image/webp\n"
			. "RewriteCond %{REQUEST_FILENAME}.webp -f\n"
			. "RewriteRule ^(.+)\\.(jpe?g|png)$ $1.$2.webp [NC,T=image/webp,L]\n"
			. "</IfModule>\n"
			. MARK_END . "\n";
		$rest = $block . $rest;
	}

	if ( $rest === $current ) {
		return;
	}
	if ( '' === trim( $rest ) ) {
		unlink( $path );
	} elseif ( false === file_put_contents( $path, $rest ) ) {
		fail( "No se pudo escribir $path" );
	}
}

/** Carga la imagen con la rotación EXIF aplicada (el WebP no conserva EXIF). */
function load_image( $path ) {
	$info = @getimagesize( $path );
	// Los JPEG CMYK salen con los colores alterados en GD: se dejan como están.
	if ( ! $info || ( isset( $info['channels'] ) && 4 === $info['channels'] && IMAGETYPE_JPEG === $info[2] ) ) {
		return false;
	}

	if ( IMAGETYPE_PNG === $info[2] ) {
		$image = @imagecreatefrompng( $path );
		if ( $image ) {
			imagepalettetotruecolor( $image );
			imagealphablending( $image, false );
			imagesavealpha( $image, true );
		}
		return $image;
	}

	if ( IMAGETYPE_JPEG !== $info[2] ) {
		return false;
	}
	$image = @imagecreatefromjpeg( $path );
	if ( $image && function_exists( 'exif_read_data' ) ) {
		$exif        = @exif_read_data( $path );
		$orientation = isset( $exif['Orientation'] ) ? (int) $exif['Orientation'] : 1;
		$angles      = array( 3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90 );
		if ( isset( $angles[ $orientation ] ) ) {
			$image = imagerotate( $image, $angles[ $orientation ], 0 );
		}
		if ( in_array( $orientation, array( 2, 4, 5, 7 ), true ) ) {
			imageflip( $image, IMG_FLIP_HORIZONTAL );
		}
	}
	return $image;
}

$sidecar = '/\.(jpe?g|png)\.webp$/i';
$source  = '/\.(jpe?g|png)$/i';

if ( $options['revert'] ) {
	$count = 0;
	// Primero la regla, para que nada apunte a copias que se van a borrar.
	if ( $apply ) {
		write_htaccess( $dir, false );
	}
	foreach ( files_in( $dir ) as $path ) {
		if ( preg_match( $sidecar, $path ) ) {
			++$count;
			if ( $apply ) {
				unlink( $path );
			}
		}
	}
	echo ( $apply ? 'Copias borradas: ' : '[simulación] Copias que se borrarían: ' ) . $count . PHP_EOL;
	exit;
}

$stats = array( 'creadas' => 0, 'ya_estaban' => 0, 'sin_ahorro' => 0, 'errores' => 0, 'huerfanas' => 0 );
$before = 0;
$after  = 0;

foreach ( iterator_to_array( files_in( $dir ), false ) as $path ) {
	// Copias cuyo original ya se borró desde WordPress.
	if ( preg_match( $sidecar, $path ) ) {
		if ( ! file_exists( substr( $path, 0, -5 ) ) ) {
			++$stats['huerfanas'];
			if ( $apply ) {
				unlink( $path );
			}
		}
		continue;
	}
	if ( ! preg_match( $source, $path ) ) {
		continue;
	}

	$target = $path . '.webp';
	if ( ! $options['force'] && file_exists( $target ) && filemtime( $target ) >= filemtime( $path ) ) {
		++$stats['ya_estaban'];
		continue;
	}

	$image = load_image( $path );
	if ( ! $image ) {
		++$stats['errores'];
		echo "No se pudo leer: $path" . PHP_EOL;
		continue;
	}

	// Se escribe en un temporal: Apache nunca debe ver una copia a medias.
	// En la simulación va a la carpeta temporal del sistema, solo para medir.
	$tmp = $apply ? $target . '.tmp' : tempnam( sys_get_temp_dir(), 'webp' );
	$ok  = imagewebp( $image, $tmp, $quality );
	unset( $image );
	clearstatcache();

	if ( ! $ok || ! file_exists( $tmp ) || 0 === filesize( $tmp ) ) {
		@unlink( $tmp );
		++$stats['errores'];
		echo "No se pudo convertir: $path" . PHP_EOL;
		continue;
	}

	$original = filesize( $path );
	$webp     = filesize( $tmp );

	if ( $webp >= $original ) {
		unlink( $tmp );
		if ( $apply && file_exists( $target ) ) {
			unlink( $target );
		}
		++$stats['sin_ahorro'];
		continue;
	}

	if ( ! $apply ) {
		unlink( $tmp );
	} elseif ( ! rename( $tmp, $target ) ) {
		@unlink( $tmp );
		++$stats['errores'];
		echo "No se pudo guardar: $target" . PHP_EOL;
		continue;
	}

	++$stats['creadas'];
	$before += $original;
	$after  += $webp;
}

if ( $apply ) {
	write_htaccess( $dir, true );
}

echo ( $apply ? '' : '[simulación, no se escribió nada] ' ) . "Calidad $quality" . PHP_EOL;
foreach ( $stats as $name => $value ) {
	echo str_pad( $name, 12 ) . $value . PHP_EOL;
}
if ( $before ) {
	printf( "Peso: %.1f MB -> %.1f MB (-%d%%)\n", $before / 1048576, $after / 1048576, round( 100 - 100 * $after / $before ) );
}
exit( $stats['errores'] ? 2 : 0 );
