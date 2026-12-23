<?php
/**
 * Font metadata, control groups and CSS generation.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom fonts: upload, validation, catalog and CSS output.
 */
final class Fonts {
	const FILES = 'elementor_font_files';
	const FACE  = 'elementor_font_face';
	const FONTS = 'elementor_fonts_manager_fonts';
	const TYPES = 'elementor_fonts_manager_font_types';

	/**
	 * Fonts whose CSS was already enqueued, by name.
	 *
	 * @var array
	 */
	private $printed = array();

	/**
	 * Catalog of this request, so one page load reads it once.
	 *
	 * @var array|null
	 */
	private static $catalog = null;

	/** Forgets the catalog of this request (a font was saved, trashed or deleted). */
	public static function flush() {
		self::$catalog = null;
	}

	/**
	 * Registers the hooks.
	 */
	public function register() {
		add_action( 'save_post_elementor_font', array( $this, 'save' ) );
		add_action( 'elementor/css-file/post/parse', array( $this, 'parse' ) );
		add_action( 'elementor/css-file/global/parse', array( $this, 'parse' ) );
		add_filter( 'elementor/fonts/groups', array( $this, 'groups' ) );
		add_filter( 'elementor/fonts/additional_fonts', array( $this, 'control' ) );
		add_filter( 'elementor/typography/font_variables', array( $this, 'variables' ) );
		add_filter( 'elementor/typography/font_variable_ranges', array( $this, 'ranges' ) );
		add_action( 'elementor/fonts/register_styles', array( $this, 'styles' ) );
		add_action( 'elementor/fonts/print_font_links/custom', array( $this, 'print_font' ) );
		add_action( 'elementor/fonts/print_font_links/variable', array( $this, 'print_font' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'preview' ) );
		add_filter( 'upload_mimes', array( $this, 'mimes' ) );
		add_filter( 'wp_check_filetype_and_ext', array( $this, 'filetype' ), 10, 4 );
		add_filter( 'wp_handle_upload_prefilter', array( $this, 'validate_upload' ) );
	}

	/**
	 * Returns the supported font file extensions and their MIME types.
	 *
	 * @return array
	 */
	public static function formats() {
		return array(
			'woff2' => 'font/woff2',
			'woff'  => 'font/woff',
			'ttf'   => 'font/ttf',
			'svg'   => 'image/svg+xml',
			'eot'   => 'application/vnd.ms-fontobject',
		);
	}

	/**
	 * Whether the current request is an authorized font upload.
	 *
	 * @return mixed
	 */
	private function font_upload() {
		return current_user_can( 'manage_options' ) && isset( $_POST['openbuilder_font_nonce'] ) && is_string( $_POST['openbuilder_font_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['openbuilder_font_nonce'] ) ), 'openbuilder-font-upload' );
	}

	/**
	 * Allows the font MIME types during a font upload.
	 *
	 * @param mixed $mimes Allowed MIME types.
	 * @return mixed
	 */
	public function mimes( $mimes ) {
		return $this->font_upload() ? array_merge( $mimes, self::formats() ) : $mimes;
	}

	/**
	 * Validate binary headers before allowing WordPress's font MIME workaround.
	 *
	 * @param mixed $bytes Bytes.
	 * @param mixed $ext   Ext.
	 * @return mixed
	 */
	public static function valid_binary( $bytes, $ext ) {
		$magic    = substr( $bytes, 0, 4 );
		$expected = array(
			'woff'  => array( 'wOFF' ),
			'woff2' => array( 'wOF2' ),
			'ttf'   => array( "\x00\x01\x00\x00", 'true', 'ttcf' ),
			'otf'   => array( 'OTTO' ),
		);
		if ( isset( $expected[ $ext ] ) ) {
			return in_array( $magic, $expected[ $ext ], true );
		}
		return 'eot' === $ext && strlen( $bytes ) >= 36 && 'LP' === substr( $bytes, 34, 2 );
	}

	/**
	 * Validates the type of an uploaded font file.
	 *
	 * @param mixed $data     Data.
	 * @param mixed $file     File.
	 * @param mixed $filename Filename.
	 * @param mixed $mimes    Allowed MIME types.
	 * @return mixed
	 */
	public function filetype( $data, $file, $filename, $mimes ) {
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( $this->font_upload() && isset( self::formats()[ $ext ] ) && 'svg' !== $ext && self::valid_binary( (string) file_get_contents( $file, false, null, 0, 64 ), $ext ) ) {
			$data['ext']  = $ext;
			$data['type'] = self::formats()[ $ext ];
		}
		return $data;
	}

	/**
	 * SVG fonts pass Elementor's sanitizer before WordPress can store them.
	 *
	 * @param mixed $file File.
	 * @return mixed
	 */
	public function validate_upload( $file ) {
		if ( ! $this->font_upload() ) {
			return $file;
		}
		$extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( ! isset( self::formats()[ $extension ] ) ) {
			$file['error'] = __( 'Choose a supported font format.', 'openbuilder' );
		} elseif ( 'svg' !== $extension && ! self::valid_binary( (string) file_get_contents( $file['tmp_name'], false, null, 0, 64 ), $extension ) ) {
			$file['error'] = __( 'Invalid font file.', 'openbuilder' );
		} elseif ( 'svg' === $extension ) {
			$handler = \Elementor\Plugin::$instance->assets_manager->get_asset( 'svg-handler' );
			if ( ! $handler || ! $handler->sanitize_svg( $file['tmp_name'] ) ) {
				$file['error'] = __( 'The SVG font could not be sanitized.', 'openbuilder' );
			}
		}
		return $file;
	}

	/**
	 * Whitelist the persisted schema, including Pro's variable font fields.
	 *
	 * @param mixed $row Row.
	 * @return mixed
	 */
	public static function clean_row( $row ) {
		$row   = is_array( $row ) ? $row : array();
		$clean = array(
			'font_type'   => isset( $row['font_type'] ) && 'variable' === $row['font_type'] ? 'variable' : '',
			'font_weight' => isset( $row['font_weight'] ) && in_array( (string) $row['font_weight'], array( 'normal', 'bold', '100', '200', '300', '400', '500', '600', '700', '800', '900' ), true ) ? (string) $row['font_weight'] : 'normal',
			'font_style'  => isset( $row['font_style'] ) && in_array( $row['font_style'], array( 'normal', 'italic', 'oblique' ), true ) ? $row['font_style'] : 'normal',
		);
		foreach ( array( 'weight', 'width' ) as $axis ) {
			$clean[ 'variable_' . $axis ] = ! empty( $row[ 'variable_' . $axis ] ) ? 'yes' : '';
			foreach ( array( 'min', 'max' ) as $end ) {
				$key           = 'variable_' . $axis . '_' . $end;
				$clean[ $key ] = isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) && is_numeric( $row[ $key ] ) ? (string) max( 0, min( 1000, (int) $row[ $key ] ) ) : '';
			}
		}
		foreach ( self::formats() as $ext => $mime ) {
			$file = isset( $row[ $ext ] ) && is_array( $row[ $ext ] ) ? $row[ $ext ] : array();
			$url  = isset( $file['url'] ) && is_string( $file['url'] ) ? esc_url_raw( $file['url'], array( 'http', 'https' ) ) : '';
			if ( $url && strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) !== $ext ) {
				$url = '';
			}
			$clean[ $ext ] = array(
				'id'  => isset( $file['id'] ) && is_scalar( $file['id'] ) ? absint( $file['id'] ) : 0,
				'url' => $url,
			);
		}
		return $clean;
	}

	/**
	 * CSS strings cannot terminate their quoted value or the containing style.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	private static function css_string( $value ) {
		return str_replace( array( '\\', "'", '<', '>', "\r", "\n" ), array( '\\\\', '\\27 ', '\\3c ', '\\3e ', '', '' ), $value );
	}

	/**
	 * Builds the @font-face CSS for a font family.
	 *
	 * @param mixed $family Font family.
	 * @param mixed $rows   Rows.
	 * @return mixed
	 */
	public static function face( $family, $rows ) {
		$css = '';
		foreach ( (array) $rows as $row ) {
			$data    = self::clean_row( $row );
			$sources = array();
			foreach ( array(
				'eot'   => 'embedded-opentype',
				'woff2' => 'woff2',
				'woff'  => 'woff',
				'ttf'   => 'truetype',
				'svg'   => 'svg',
			) as $ext => $format ) {
				$url = $data[ $ext ]['url'];
				if ( ! $url ) {
					continue;
				}
				if ( 'eot' === $ext ) {
					$url .= '?#iefix';
				} elseif ( 'svg' === $ext ) {
					$url .= '#' . str_replace( ' ', '', $family );
				}
				$sources[] = "url('" . self::css_string( $url ) . "') format('" . $format . "')";
			}
			if ( ! $sources ) {
				continue;
			}
			$display = \OpenBuilder\Compat\ProHooks::filter( 'elementor_pro/custom_fonts/font_display', 'auto', $family, $data );
			$display = in_array( $display, array( 'auto', 'block', 'swap', 'fallback', 'optional' ), true ) ? $display : 'auto';
			$css    .= "@font-face {\n\tfont-family: '" . self::css_string( $family ) . "';\n";
			if ( 'variable' !== $data['font_type'] ) {
				$css .= "\tfont-style: " . $data['font_style'] . ";\n\tfont-weight: " . $data['font_weight'] . ";\n";
			}
			$css .= "\tfont-display: " . $display . ";\n";
			if ( $data['eot']['url'] ) {
				$css .= "\tsrc: url('" . self::css_string( $data['eot']['url'] ) . "');\n";
			}
			$css .= "\tsrc: " . implode( ",\n\t\t", $sources ) . ";\n}\n";
		}
		return $css;
	}

	/**
	 * Saves the font files posted with the font post.
	 *
	 * @param mixed $id ID.
	 */
	public function save( $id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Manager::can_save() verifies the asset nonce first.
		if ( ! Manager::can_save( $id ) || ! isset( $_POST['font_face'] ) || ! is_array( $_POST['font_face'] ) ) {
			return;
		}
		$rows = array_map( array( __CLASS__, 'clean_row' ), array_slice( wp_unslash( $_POST['font_face'] ), 0, 100 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every row is rebuilt field by field by clean_row().
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		self::store( $id, $rows );
	}

	/**
	 * Stores the variations of a font post, rebuilds its @font-face CSS and the catalog.
	 *
	 * Shared by the font screen and the kit import, so both leave the same data behind.
	 *
	 * @param int   $id   Font post ID.
	 * @param array $rows Variations (cleaned here).
	 */
	public static function store( $id, array $rows ) {
		$rows = array_map( array( __CLASS__, 'clean_row' ), array_slice( array_values( $rows ), 0, 100 ) );
		update_post_meta( $id, self::FILES, $rows );
		update_post_meta( $id, self::FACE, wp_slash( self::face( get_the_title( $id ), $rows ) ) );
		wp_set_object_terms( $id, 'custom', 'elementor_font_type' );
		( new self() )->catalog( true );
		// Invalidate Elementor's generated page CSS when an existing font changes.
		if ( isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}

	/**
	 * Fonts keyed by name. Read from the stored option; rebuilt from the published records only when
	 * asked to or when the option is missing (saving, trashing and deleting a font clear it).
	 *
	 * @param bool $rebuild Whether to rebuild from the records.
	 * @return array
	 */
	public function catalog( $rebuild = false ) {
		if ( ! $rebuild ) {
			if ( null !== self::$catalog ) {
				return self::$catalog;
			}
			$stored = get_option( self::FONTS, null );
			if ( is_array( $stored ) && is_array( get_option( self::TYPES, null ) ) ) {
				self::$catalog = $stored;
				return $stored;
			}
		}
		$fonts = array();
		$types = array();
		foreach ( get_posts(
			array(
				'post_type'   => 'elementor_font',
				'post_status' => 'publish',
				'numberposts' => -1,
			)
		) as $post ) {
			$rows = get_post_meta( $post->ID, self::FILES, true );
			if ( ! is_array( $rows ) ) {
				continue;
			}
			$first                      = $rows ? self::clean_row( reset( $rows ) ) : array();
			$types[ $post->post_title ] = isset( $first['font_type'] ) && 'variable' === $first['font_type'] ? 'variable' : 'custom';
			$data                       = array(
				'font_face' => self::face( $post->post_title, $rows ),
				'post_id'   => $post->ID,
			);
			foreach ( array(
				'weight' => array( 1, 1000 ),
				'width'  => array( 0, 150 ),
			) as $axis => $limits ) {
				if ( ! empty( $first[ 'variable_' . $axis ] ) ) {
					$data['variables'][]              = $axis;
					$data['variable_ranges'][ $axis ] = array(
						'min' => ! empty( $first[ 'variable_' . $axis . '_min' ] ) ? (int) $first[ 'variable_' . $axis . '_min' ] : $limits[0],
						'max' => ! empty( $first[ 'variable_' . $axis . '_max' ] ) ? (int) $first[ 'variable_' . $axis . '_max' ] : $limits[1],
					);
				}
			}
			$fonts[ $post->post_title ] = $data;
		}
		if ( get_option( self::FONTS ) !== $fonts ) {
			update_option( self::FONTS, $fonts );
		}
		if ( get_option( self::TYPES ) !== $types ) {
			update_option( self::TYPES, $types );
		}
		self::$catalog = $fonts;
		return $fonts;
	}

	/**
	 * Adds the custom font groups to the font group list.
	 *
	 * @param mixed $groups Groups.
	 * @return mixed
	 */
	public function groups( $groups ) {
		return array_replace(
			array(
				'custom'   => __( 'Custom Fonts', 'openbuilder' ),
				'typekit'  => __( 'Adobe Fonts (TypeKit)', 'openbuilder' ),
				'variable' => __( 'Variable Fonts', 'openbuilder' ),
			),
			$groups
		);
	}

	/**
	 * Adds the custom fonts to the typography font list.
	 *
	 * @param mixed $fonts Fonts.
	 * @return mixed
	 */
	public function control( $fonts ) {
		$this->catalog();
		return array_replace( get_option( self::TYPES, array() ), $fonts );
	}

	/**
	 * Merges one metadata key of the custom fonts into the existing values.
	 *
	 * @param mixed $existing Existing values.
	 * @param mixed $key      Key.
	 * @return mixed
	 */
	private function metadata( $existing, $key ) {
		foreach ( $this->catalog() as $name => $data ) {
			if ( ! empty( $data[ $key ] ) ) {
				$existing[ $name ] = $data[ $key ];
			}
		}
		return $existing;
	}

	/**
	 * Adds the variable font flags.
	 *
	 * @param mixed $existing Existing values.
	 * @return mixed
	 */
	public function variables( $existing ) {
		return $this->metadata( $existing, 'variables' );
	}

	/**
	 * Adds the variable font axis ranges.
	 *
	 * @param mixed $existing Existing values.
	 * @return mixed
	 */
	public function ranges( $existing ) {
		return $this->metadata( $existing, 'variable_ranges' );
	}

	/**
	 * Adds the font CSS of the fonts used in a generated stylesheet.
	 *
	 * @param mixed $file File.
	 */
	public function parse( $file ) {
		$fonts = $this->catalog();
		foreach ( $file->get_fonts() as $name ) {
			if ( isset( $fonts[ $name ] ) ) {
				$file->get_stylesheet()->add_raw_css( '/* Start Custom Fonts CSS */' . $fonts[ $name ]['font_face'] . '/* End Custom Fonts CSS */' );
			}
		}
	}

	/**
	 * Prints the CSS of the given fonts.
	 *
	 * @param mixed $fonts Fonts.
	 */
	public function styles( $fonts ) {
		foreach ( $fonts as $font ) {
			$this->print_font( $font );
		}
	}

	/**
	 * Enqueues the CSS of one custom font once.
	 *
	 * @param mixed $font Font.
	 */
	public function print_font( $font ) {
		if ( isset( $this->printed[ $font ] ) ) {
			return;
		}
		$fonts = $this->catalog();
		if ( isset( $fonts[ $font ] ) ) {
			wp_register_style( 'elementor-pro-custom-fonts', false, array(), OPENBUILDER_VERSION );
			wp_enqueue_style( 'elementor-pro-custom-fonts' );
			wp_add_inline_style( 'elementor-pro-custom-fonts', $fonts[ $font ]['font_face'] );
			$this->printed[ $font ] = true;
		}
	}

	/** Preview must support selecting fonts that are not yet used by a page. */
	public function preview() {
		$this->styles( array_keys( $this->catalog() ) );
	}
}
