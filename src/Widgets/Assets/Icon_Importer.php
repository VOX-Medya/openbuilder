<?php
/**
 * Bounded archive reader and independent icon stylesheet compiler.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Assets;

use OpenBuilder\Widgets\Atomic\Icons\Icomoon_Converter;
use OpenBuilder\Widgets\Atomic\Icons\Svg_Guard;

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
		return $this->import_path( $file['tmp_name'], $post_id );
	}

	/**
	 * Imports an archive that is already on disk (a kit import rebuilds it from the kit's own data). Every
	 * check of an upload applies except the one that the file came through an HTTP upload.
	 *
	 * @param string $path    Absolute path of the zip file.
	 * @param mixed  $post_id Post ID.
	 * @return mixed Icon set config, or WP_Error.
	 */
	public function import_path( $path, $post_id ) {
		if ( ! class_exists( '\ZipArchive' ) || ! is_string( $path ) || ! is_file( $path ) || filesize( $path ) > 20 * MB_IN_BYTES ) {
			return new \WP_Error( 'invalid_archive' );
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $path ) ) {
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
		$shapes  = array();
		$data    = array();
		$display = '';
		if ( $get( 'config.json' ) ) {
			$data   = json_decode( $get( 'config.json' ), true );
			$type   = 'Fontello';
			$name   = isset( $data['name'] ) && is_string( $data['name'] ) && '' !== trim( $data['name'] ) ? $data['name'] : 'fontello';
			$prefix = $data['css_prefix_text'] ?? null;
			foreach ( (array) ( $data['glyphs'] ?? array() ) as $glyph ) {
				$css            = $this->token( $glyph['css'] ?? null );
				$glyphs[ $css ] = $glyph['code'] ?? null;
				$shapes[ $css ] = $glyph['svg'] ?? null;
			}
		} elseif ( $get( 'selection.json' ) ) {
			$data    = json_decode( $get( 'selection.json' ), true );
			$type    = 'Icomoon';
			$name    = isset( $data['metadata']['name'] ) && is_string( $data['metadata']['name'] ) && '' !== trim( $data['metadata']['name'] ) ? $data['metadata']['name'] : 'icomoon';
			$prefix  = $data['preferences']['fontPref']['prefix'] ?? null;
			$display = str_replace( '.', '', $data['preferences']['fontPref']['classSelector'] ?? '' );
			foreach ( (array) ( $data['icons'] ?? array() ) as $glyph ) {
				$icon_name            = $this->token( $glyph['properties']['name'] ?? null );
				$glyphs[ $icon_name ] = $glyph['properties']['code'] ?? null;
				$shapes[ $icon_name ] = isset( $glyph['icon'] ) && is_array( $glyph['icon'] ) ? $glyph['icon'] : null;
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
		$metadata = $this->metadata( $type, $data, (string) $prefix, $glyphs, $shapes );
		$upload   = wp_upload_dir();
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
				$bytes   = $zip->getFromIndex( $index );
				$is_font = false;
				if ( 'svg' !== $ext && ! Fonts::valid_binary( (string) $bytes, $ext ) ) {
					$this->fail();
				}
				if ( 'svg' === $ext && false !== $bytes ) {
					// Elementor's sanitizer drops <font> and <glyph>, so an SVG font is rebuilt from validated values instead.
					$normalized = $this->normalize_svg_font( $bytes );
					if ( null !== $normalized ) {
						$bytes   = $normalized;
						$is_font = true;
					}
				}
				$written[ $target ] = true;
				if ( false === $bytes || false === file_put_contents( $target, $bytes ) ) {
					$this->fail();
				}
				$written[ $target ] = true;
				if ( 'svg' === $ext && ! $is_font ) {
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
			// Validated glyph data (config.json or selection.json, as the vendors name them) lets atomic elements render the icons as SVG.
			$metadata['data']['name']                  = $unique;
			$written[ $directory . $metadata['file'] ] = true;
			if ( false === file_put_contents( $directory . $metadata['file'], wp_json_encode( $metadata['data'] ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Same as the other pack files.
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
			rmdir( $directory . 'fonts' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Empty folder this import created a moment ago.
			rmdir( $directory ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Same.
			throw $error;
		}
	}

	/**
	 * Glyph data in the shape the vendor writes it, rebuilt from validated values only: names and codes already
	 * passed token and range checks, and an outline is kept only when it is plain SVG path data. Nothing else from
	 * the archive's JSON is kept.
	 *
	 * @param string $type   Fontello, Icomoon or Fontastic.
	 * @param mixed  $data   Decoded archive JSON (empty for Fontastic).
	 * @param string $prefix Class prefix.
	 * @param array  $glyphs Code point by icon name.
	 * @param array  $shapes Outline data by icon name.
	 * @return array{file: string, data: array}
	 */
	private function metadata( $type, $data, $prefix, $glyphs, $shapes ) {
		if ( 'Icomoon' === $type ) {
			$icons = array();
			foreach ( $glyphs as $icon_name => $code ) {
				$icon  = array();
				$shape = $shapes[ $icon_name ] ?? null;
				if ( is_array( $shape ) && isset( $shape['paths'] ) && is_array( $shape['paths'] ) && count( $shape['paths'] ) <= Icomoon_Converter::MAX_PATHS && array() === array_filter( $shape['paths'], static fn( $path ) => ! Svg_Guard::is_path( $path ) ) ) {
					// An icon whose outline is not plain path data keeps its font glyph but gets no SVG geometry.
					$icon['paths'] = array_values( $shape['paths'] );
					$width         = Svg_Guard::side( $shape['width'] ?? null, 0 );
					if ( $width > 0 ) {
						$icon['width'] = $width;
					}
				}
				$entry = array(
					'properties' => array(
						'name' => $icon_name,
						'code' => (int) $code,
					),
				);
				if ( $icon ) {
					$entry['icon'] = $icon;
				}
				$icons[] = $entry;
			}
			$font_pref = array( 'prefix' => $prefix );
			$em_size   = Svg_Guard::side( $data['preferences']['fontPref']['metrics']['emSize'] ?? null, 0 );
			if ( $em_size > 0 ) {
				$font_pref['metrics'] = array( 'emSize' => $em_size );
			}
			return array(
				'file' => 'selection.json',
				'data' => array(
					'icons'       => $icons,
					'preferences' => array( 'fontPref' => $font_pref ),
				),
			);
		}
		$list = array();
		foreach ( $glyphs as $icon_name => $code ) {
			$entry = array(
				'css'  => $icon_name,
				'code' => (int) $code,
			);
			$shape = $shapes[ $icon_name ] ?? null;
			$path  = is_array( $shape ) ? ( $shape['path'] ?? null ) : $shape;
			if ( Svg_Guard::is_path( $path ) ) {
				$entry['svg'] = array(
					'path'  => $path,
					'width' => Svg_Guard::side( is_array( $shape ) ? ( $shape['width'] ?? null ) : null, 1000 ),
				);
			}
			$list[] = $entry;
		}
		return array(
			'file' => 'config.json',
			'data' => array(
				'css_prefix_text' => $prefix,
				'glyphs'          => $list,
			),
		);
	}

	/**
	 * Rebuilds an SVG font from its validated glyph data. External entities, DTDs and network access are never
	 * used; a glyph whose outline is not plain path data is left out, a DTD with entities aborts the import.
	 *
	 * @param string $bytes SVG file contents.
	 * @return string|null The rebuilt font, or null when the file is not an SVG font.
	 */
	private function normalize_svg_font( $bytes ) {
		if ( false === stripos( $bytes, '<font' ) && false === stripos( $bytes, '<glyph' ) ) {
			return null;
		}
		if ( false !== stripos( $bytes, '<!ENTITY' ) ) {
			$this->fail();
		}
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $document->loadXML( (string) preg_replace( '/<!DOCTYPE[^>]*>/si', '', $bytes ), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $loaded ) {
			$this->fail();
		}
		$xpath = new \DOMXPath( $document );
		$font  = $xpath->query( '//*[local-name()="font"]' )->item( 0 );
		if ( ! $font instanceof \DOMElement ) {
			return null;
		}
		$face    = $xpath->query( '//*[local-name()="font-face"]' )->item( 0 );
		$advance = Svg_Guard::side( $font->getAttribute( 'horiz-adv-x' ), 1000 );
		$units   = $face instanceof \DOMElement ? Svg_Guard::side( $face->getAttribute( 'units-per-em' ), $advance ) : $advance;
		$ascent  = $face instanceof \DOMElement ? Svg_Guard::side( $face->getAttribute( 'ascent' ), 0 ) : 0;
		$descent = $face instanceof \DOMElement && is_numeric( $face->getAttribute( 'descent' ) ) ? max( -Svg_Guard::MAX_SIDE, min( Svg_Guard::MAX_SIDE, (int) $face->getAttribute( 'descent' ) ) ) : null;
		$out     = '<?xml version="1.0" standalone="no"?>' . "\n" . '<svg xmlns="http://www.w3.org/2000/svg"><defs><font horiz-adv-x="' . $advance . '"><font-face units-per-em="' . $units . '"'
			. ( $ascent > 0 ? ' ascent="' . $ascent . '"' : '' ) . ( null !== $descent ? ' descent="' . $descent . '"' : '' ) . '></font-face>';
		$count   = 0;
		foreach ( $xpath->query( '//*[local-name()="glyph"]' ) as $node ) {
			if ( ++$count > 20000 ) {
				$this->fail();
			}
			$d = $node->getAttribute( 'd' );
			if ( '' === $d ) {
				continue;
			}
			if ( ! Svg_Guard::is_path( $d ) ) {
				continue;
			}
			$glyph = '<glyph d="' . htmlspecialchars( $d, ENT_QUOTES | ENT_XML1, 'UTF-8' ) . '"';
			$name  = $node->getAttribute( 'glyph-name' );
			if ( preg_match( '/^[A-Za-z0-9_.:-]{1,100}$/D', $name ) ) {
				$glyph .= ' glyph-name="' . $name . '"';
			}
			$unicode = $node->getAttribute( 'unicode' );
			$code    = Svg_Guard::codepoint( $unicode );
			if ( null !== $code && $code >= 0x20 && $code < 0xfffe ) {
				$glyph .= ' unicode="&#x' . dechex( $code ) . ';"';
			}
			if ( $node->hasAttribute( 'horiz-adv-x' ) ) {
				$glyph .= ' horiz-adv-x="' . Svg_Guard::side( $node->getAttribute( 'horiz-adv-x' ), $advance ) . '"';
			}
			$out .= $glyph . '></glyph>';
		}
		return $out . '</font></defs></svg>';
	}
}
