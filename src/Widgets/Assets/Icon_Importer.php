<?php
/**
 * Bounded archive reader and independent icon stylesheet compiler.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imports a Fontello, IcoMoon or Fontastic icon archive.
 */
final class Icon_Importer {
	/**
	 * No archive paths are extracted; only selected, validated font files are written.
	 *
	 * @param mixed $file    File.
	 * @param mixed $post_id Post ID.
	 * @return mixed
	 */
	public function import( $file, $post_id ) {
		if ( ! class_exists( '\ZipArchive' ) || ! isset( $file['error'], $file['tmp_name'], $file['name'], $file['size'] ) || UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) || $file['size'] > 20 * MB_IN_BYTES || 'zip' !== strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) ) {
			return new \WP_Error( 'invalid_archive' );
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $file['tmp_name'] ) ) {
			return new \WP_Error( 'invalid_archive' );
		}
		try {
			return $this->read( $zip, $post_id );
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'invalid_archive', $error->getMessage() );
		} finally {
			$zip->close();
		}
	}

	/**
	 * Aborts the import with an invalid archive error.
	 *
	 * @throws \RuntimeException Always.
	 */
	private function fail() {
		throw new \RuntimeException( 'Invalid icon archive.' );
	}

	/**
	 * Returns the text when it is a safe token, otherwise aborts the import.
	 *
	 * @param mixed $text  Text.
	 * @param bool  $empty Empty.
	 * @return mixed
	 */
	private function token( $text, $empty = false ) {
		if ( ! is_string( $text ) || ( ! $empty && '' === $text ) || ( '' !== $text && ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $text ) ) ) {
			$this->fail();
		}
		return $text;
	}

	/**
	 * Reads and validates the entries of the archive.
	 *
	 * @param mixed $zip     Zip.
	 * @param mixed $post_id Post ID.
	 * @return mixed
	 * @throws \RuntimeException When the archive is invalid.
	 * @throws \Throwable Rethrown after the extracted files are removed.
	 */
	private function read( $zip, $post_id ) {
		if ( $zip->numFiles > 1000 ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive property name.
			$this->fail();
		}
		$entries = array();
		$total   = 0;
		$root    = null;
		for ( $i = 0; $i < $zip->numFiles; ++$i ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase,Generic.CodeAnalysis.ForLoopWithTestFunctionCall.NotAllowed -- ZipArchive property name; it is a property, not a function call.
			$stat       = $zip->statIndex( $i );
			$path       = $stat['name'];
			$total     += $stat['size'];
			$opsys      = 0;
			$attributes = 0;
			$zip->getExternalAttributesIndex( $i, $opsys, $attributes );
			if ( $total > 50 * MB_IN_BYTES || $stat['size'] > 10 * MB_IN_BYTES || strlen( $path ) > 240 || preg_match( '~(^/|\\\\|\x00|:|(^|/)\.\.?(/|$))~', $path ) || ( ( $attributes >> 16 ) & 0170000 ) === 0120000 ) {
				$this->fail();
			}
			if ( '/' === substr( $path, -1 ) || 0 === strpos( $path, '__MACOSX/' ) || '.DS_Store' === basename( $path ) ) {
				continue;
			}
			$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, array( 'css', 'json', 'html', 'txt', 'woff', 'woff2', 'ttf', 'otf', 'eot', 'svg' ), true ) || isset( $entries[ $path ] ) ) {
				$this->fail();
			}
			$entries[ $path ] = $i;
			if ( in_array( basename( $path ), array( 'config.json', 'selection.json', 'icons-reference.html' ), true ) ) {
				$new_root = dirname( $path );
				$new_root = '.' === $new_root ? '' : $new_root . '/';
				if ( null !== $root && $new_root !== $root ) {
					$this->fail();
				}
				$root = $new_root;
			}
		}
		if ( null === $root ) {
			$this->fail();
		}
		$get     = function ( $name ) use ( $zip, $entries, $root ) {
			return isset( $entries[ $root . $name ] ) ? $zip->getFromIndex( $entries[ $root . $name ] ) : '';
		};
		$glyphs  = array();
		$display = '';
		if ( $get( 'config.json' ) ) {
			$data   = json_decode( $get( 'config.json' ), true );
			$type   = 'Fontello';
			$name   = isset( $data['name'] ) && is_string( $data['name'] ) && '' !== trim( $data['name'] ) ? $data['name'] : 'fontello';
			$prefix = $data['css_prefix_text'] ?? null;
			foreach ( (array) ( $data['glyphs'] ?? array() ) as $glyph ) {
				$glyphs[ $this->token( $glyph['css'] ?? null ) ] = $glyph['code'] ?? null;
			}
		} elseif ( $get( 'selection.json' ) ) {
			$data    = json_decode( $get( 'selection.json' ), true );
			$type    = 'Icomoon';
			$name    = isset( $data['metadata']['name'] ) && is_string( $data['metadata']['name'] ) && '' !== trim( $data['metadata']['name'] ) ? $data['metadata']['name'] : 'icomoon';
			$prefix  = $data['preferences']['fontPref']['prefix'] ?? null;
			$display = str_replace( '.', '', $data['preferences']['fontPref']['classSelector'] ?? '' );
			foreach ( (array) ( $data['icons'] ?? array() ) as $glyph ) {
				$glyphs[ $this->token( $glyph['properties']['name'] ?? null ) ] = $glyph['properties']['code'] ?? null;
			}
		} elseif ( $get( 'icons-reference.html' ) && $get( 'styles.css' ) ) {
			$type = 'Fontastic';
			$css  = $get( 'styles.css' );
			preg_match( '/font-family\s*:\s*["\x27]([^"\x27]+)["\x27]/i', $css, $match );
			$name = $match[1] ?? 'fontastic';
			preg_match( '/class\^=["\x27]([^"\x27]*)["\x27]/', $css, $match );
			$prefix = $match[1] ?? null;
			$this->token( $prefix, true );
			preg_match_all( '/\.(' . preg_quote( $prefix, '/' ) . '[a-zA-Z0-9_-]+):before\s*\{\s*content\s*:\s*["\x27](?:\\\\([a-fA-F0-9]+)|([a-zA-Z0-9]))["\x27]\s*;?\s*\}/', $css, $matches, PREG_SET_ORDER );
			foreach ( $matches as $match ) {
				$glyphs[ $this->token( substr( $match[1], strlen( $prefix ) ) ) ] = ! empty( $match[2] ) ? hexdec( $match[2] ) : ord( $match[3] );
			}
		} else {
			$this->fail();
		}
		$this->token( $prefix, true );
		$this->token( $display, true );
		if ( ! is_string( $name ) || preg_match( '~[/\\\\\x00]|\.\.~', $name ) || 0 === strpos( strtolower( trim( $name ) ), 'fa-' ) || ! $glyphs || count( $glyphs ) > 10000 ) {
			$this->fail();
		}
		$name = sanitize_file_name( $name );
		if ( ! $name || '.' === $name[0] ) {
			$this->fail();
		}
		foreach ( $glyphs as $code ) {
			if ( ! is_numeric( $code ) || (int) $code < 1 || (int) $code > 0x10ffff || ( (int) $code >= 0xd800 && (int) $code <= 0xdfff ) ) {
				$this->fail();
			}
		}
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) ) {
			$this->fail();
		}
		$base   = $upload['basedir'] . '/elementor/custom-icons/';
		$unique = $name;
		for ( $suffix = 1; file_exists( $base . $unique ); ++$suffix ) {
			$unique = $name . '-' . $suffix;
		}
		$directory = $base . $unique . '/';
		if ( ! wp_mkdir_p( $directory . 'fonts' ) ) {
			$this->fail();
		}
		$written = array();
		try {
			$sources = array();
			foreach ( $entries as $path => $index ) {
				if ( 0 !== strpos( $path, $root ) ) {
					continue;
				}
				$relative = substr( $path, strlen( $root ) );
				if ( ! preg_match( '~^(font|fonts)/([^/]+)\.(woff2?|ttf|eot|otf|svg)$~i', $relative, $match ) ) {
					continue;
				}
				$ext      = strtolower( $match[3] );
				$filename = sanitize_file_name( basename( $path ) );
				$target   = $directory . 'fonts/' . $filename;
				if ( isset( $written[ $target ] ) ) {
					$this->fail();
				}
				$bytes = $zip->getFromIndex( $index );
				if ( 'svg' !== $ext && ! Fonts::valid_binary( (string) $bytes, $ext ) ) {
					$this->fail();
				}
				$written[ $target ] = true;
				if ( false === $bytes || false === file_put_contents( $target, $bytes ) ) {
					$this->fail();
				}
				$written[ $target ] = true;
				if ( 'svg' === $ext ) {
					$handler = \Elementor\Plugin::$instance->assets_manager->get_asset( 'svg-handler' );
					if ( ! $handler || ! $handler->sanitize_svg( $target ) ) {
						$this->fail();
					}
				}
				$format    = array(
					'ttf' => 'truetype',
					'otf' => 'opentype',
					'eot' => 'embedded-opentype',
				);
				$sources[] = 'url("fonts/' . rawurlencode( $filename ) . '") format("' . ( $format[ $ext ] ?? $ext ) . '")';
			}
			if ( ! $sources ) {
				$this->fail();
			}
			// Compile only known declarations: archive CSS and HTML are never published.
			$family    = 'ob-icons-' . sanitize_key( $unique );
			$css       = '@font-face{font-family:"' . $family . '";src:' . implode( ',', $sources ) . ';font-weight:normal;font-style:normal;font-display:block;}' . "\n";
			$selectors = array();
			foreach ( $glyphs as $icon => $code ) {
				$class       = preg_replace_callback(
					'/^(-?)([0-9])/',
					static function ( $match ) {
						return $match[1] . '\\3' . $match[2] . ' ';
					},
					$prefix . $icon
				);
				$selector    = '.' . $class . ':before';
				$selectors[] = $selector;
				$css        .= $selector . '{content:"\\' . dechex( (int) $code ) . '";}' . "\n";
			}
			$css                                .= implode( ',', $selectors ) . '{font-family:"' . $family . '"!important;font-style:normal;font-weight:normal;font-variant:normal;text-transform:none;line-height:1;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;}' . "\n";
			$written[ $directory . 'style.css' ] = true;
			if ( false === file_put_contents( $directory . 'style.css', $css ) ) {
				$this->fail();
			}
			$url    = trailingslashit( $upload['baseurl'] ) . 'elementor/custom-icons/' . rawurlencode( $unique );
			$config = array(
				'name'             => $unique,
				'label'            => ucwords( str_replace( array( '-', '_' ), ' ', $unique ) ),
				'url'              => $url . '/style.css',
				'enqueue'          => false,
				'prefix'           => $prefix,
				'displayPrefix'    => $display,
				'labelIcon'        => 'eicon eicon-folder',
				'ver'              => '1.0.0',
				'custom_icon_type' => $type,
				'count'            => count( $glyphs ),
				'icons'            => array_keys( $glyphs ),
			);
			if ( count( $glyphs ) > 25 ) {
				$written[ $directory . 'e_icons.js' ] = true;
				if ( false === file_put_contents( $directory . 'e_icons.js', wp_json_encode( array( 'icons' => $config['icons'] ) ) ) ) {
					$this->fail();
				}
				$config['fetchJson'] = $url . '/e_icons.js';
			}
			update_post_meta( $post_id, '_elementor_icon_set_path', $directory );
			return $config;
		} catch ( \Throwable $error ) {
			foreach ( array_keys( $written ) as $path ) {
				wp_delete_file( $path );
			}
			rmdir( $directory . 'fonts' );
			rmdir( $directory );
			throw $error;
		}
	}
}
