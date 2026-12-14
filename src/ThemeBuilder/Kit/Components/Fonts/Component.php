<?php
/**
 * Kit component: custom font families and their variations.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components\Fonts;

use OpenBuilder\ThemeBuilder\Kit\Components\Abstract_Component;
use OpenBuilder\ThemeBuilder\Kit\Components\Safe_Input;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\Widgets\Assets\Fonts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pro's `customFonts` part of a kit (`custom-fonts`).
 *
 * Pro's runner writes the font records and the URLs of the files, and an import then makes attachments that
 * point back to the source site, so the fonts keep loading from the old server. A kit here is plain JSON (the
 * import extracts nothing else), so the font files travel inside `custom-fonts.json`, base64 encoded, and an
 * import writes them into the uploads folder as new attachments. The variations are rebuilt with the new
 * attachment IDs and URLs and the @font-face CSS is generated again, exactly as the font screen does.
 *
 * Nothing is trusted from the kit: a file must be a woff2, woff, ttf or eot with the matching binary header
 * and stay within the size caps; SVG fonts are not carried. An existing font family of the same name is never
 * touched, and a revert removes only the posts and attachments this import created.
 */
class Component extends Abstract_Component {

	/**
	 * Kit file and manifest key.
	 */
	const FILE_NAME = 'custom-fonts';

	/**
	 * Largest font file carried, in bytes.
	 */
	const MAX_FILE_BYTES = 2097152;

	/**
	 * Largest sum of font files carried in one kit, in bytes (base64 grows it by a third; the JSON cap is 5 MB).
	 */
	const MAX_TOTAL_BYTES = 3145728;

	/**
	 * Most families and variations read from a kit.
	 */
	const MAX_FONTS      = 50;
	const MAX_VARIATIONS = 100;

	/**
	 * Formats carried: SVG fonts are obsolete and would need the SVG sanitizer.
	 *
	 * @var string[]
	 */
	const EXTENSIONS = array( 'woff2', 'woff', 'ttf', 'eot' );

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'custom-fonts';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return __( 'Custom fonts', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_description(): string {
		return __( 'Font families you uploaded, with their weights and styles. The font files travel inside the template.', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_flag(): string {
		return 'customFonts';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_manifest_keys(): array {
		return array( self::FILE_NAME );
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_available(): bool {
		return class_exists( Fonts::class ) && post_type_exists( 'elementor_font' );
	}

	/**
	 * Published font family posts, oldest first.
	 *
	 * @return \WP_Post[]
	 */
	private function font_posts(): array {
		return get_posts(
			array(
				'post_type'   => 'elementor_font',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
	}

	/**
	 * Path of a stored font file inside the uploads folder, empty when it is missing or lies elsewhere.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	private function stored_path( $attachment_id ): string {
		$path    = $attachment_id ? get_attached_file( $attachment_id ) : false;
		$uploads = wp_get_upload_dir();
		$base    = empty( $uploads['basedir'] ) ? false : realpath( $uploads['basedir'] );
		$real    = is_string( $path ) && '' !== $path && ! is_link( $path ) ? realpath( $path ) : false;
		if ( false === $base || false === $real || 0 !== strpos( $real, rtrim( $base, '/\\' ) . DIRECTORY_SEPARATOR ) || ! is_file( $real ) ) {
			return '';
		}
		return $real;
	}

	/**
	 * {@inheritdoc}
	 */
	public function export( array $data ): array {
		unset( $data );
		$fonts    = array();
		$manifest = array();
		$total    = 0;

		foreach ( $this->font_posts() as $post ) {
			$rows = get_post_meta( $post->ID, Fonts::FILES, true );
			if ( ! is_array( $rows ) || ! $rows ) {
				continue;
			}

			$variations = array();
			$skipped    = array();
			$bytes      = 0;
			foreach ( array_slice( array_values( $rows ), 0, self::MAX_VARIATIONS ) as $row ) {
				$clean = Fonts::clean_row( $row );
				$files = array();
				foreach ( self::EXTENSIONS as $ext ) {
					$id = $clean[ $ext ]['id'];
					if ( ! $id && ! $clean[ $ext ]['url'] ) {
						continue;
					}
					$path = $this->stored_path( $id );
					$raw  = '' !== $path ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the uploads folder.
					if ( ! is_string( $raw ) || strlen( $raw ) > self::MAX_FILE_BYTES || ! Fonts::valid_binary( $raw, $ext ) ) {
						$skipped[] = $ext . ' (' . ( is_string( $raw ) ? 'not a valid font file or too large' : 'file not available' ) . ')';
						continue;
					}
					$bytes        += strlen( $raw );
					$files[ $ext ] = array(
						'name' => sanitize_file_name( basename( $path ) ),
						'size' => strlen( $raw ),
						'data' => base64_encode( $raw ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary font inside a JSON kit file.
					);
				}
				if ( $files ) {
					$variation          = array_diff_key( $clean, array_flip( self::EXTENSIONS ) );
					$variation['files'] = $files;
					$variations[]       = $variation;
				}
			}

			if ( ! $variations ) {
				$manifest[ $post->post_title ] = array(
					'title'   => $post->post_title,
					'skipped' => $skipped ? $skipped : array( 'no font file' ),
				);
				continue;
			}
			if ( $total + $bytes > self::MAX_TOTAL_BYTES ) {
				$manifest[ $post->post_title ] = array(
					'title'   => $post->post_title,
					'skipped' => array( 'the kit would grow too large' ),
				);
				continue;
			}
			$total += $bytes;

			$fonts[]                       = array(
				'ID'         => (int) $post->ID,
				'post_title' => $post->post_title,
				'variations' => $variations,
			);
			$manifest[ $post->post_title ] = array(
				'title'      => $post->post_title,
				'variations' => count( $variations ),
				'skipped'    => $skipped,
			);
		}

		if ( ! $fonts ) {
			return array(
				'files'    => array(),
				'manifest' => array(),
			);
		}
		return array(
			'files'    => array(
				array(
					'path' => self::FILE_NAME,
					'data' => $fonts,
				),
			),
			'manifest' => array( array( self::FILE_NAME => $manifest ) ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function validate_import( array $data, Session $session ): array {
		unset( $session );
		try {
			Safe_Input::read_json( $data, self::FILE_NAME . '.json' );
		} catch ( \InvalidArgumentException $error ) {
			return array( __( 'The font file of the kit cannot be read.', 'openbuilder' ) );
		}
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function import( array $data, array $imported_data, Session $session ): array {
		unset( $imported_data );
		$kit     = Safe_Input::read_json( $data, self::FILE_NAME . '.json' );
		$succeed = array();
		$failed  = array();
		$count   = 0;

		foreach ( array_slice( array_values( $kit ), 0, self::MAX_FONTS ) as $index => $font ) {
			$key = is_array( $font ) && isset( $font['ID'] ) && Safe_Input::id( $font['ID'] ) ? (string) Safe_Input::id( $font['ID'] ) : 'font-' . ( $index + 1 );
			try {
				$new = $this->import_font( is_array( $font ) ? $font : array(), $session );
				if ( $new ) {
					$succeed[ $key ] = $new;
					++$count;
				}
			} catch ( \Throwable $error ) {
				$failed[ $key ] = $error->getMessage();
			}
		}

		return array(
			'succeed' => $succeed,
			'failed'  => $failed,
			'summary' => $count ? array( 'Fonts' => $count ) : array(),
		);
	}

	/**
	 * Whether a published font family of this name exists.
	 *
	 * @param string $title Family name.
	 * @return bool
	 */
	private function family_exists( $title ): bool {
		foreach ( $this->font_posts() as $post ) {
			if ( $post->post_title === $title ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Creates one font family with its attachments. Whatever it made is removed again when it fails.
	 *
	 * @param array   $font    Kit entry.
	 * @param Session $session Session.
	 * @return int New font post ID.
	 * @throws \UnexpectedValueException When the entry is not valid.
	 * @throws \RuntimeException        When WordPress cannot create the post.
	 * @throws \Throwable                Whatever fails while the family is written.
	 */
	private function import_font( array $font, Session $session ): int {
		$title = isset( $font['post_title'] ) ? Safe_Input::text( $font['post_title'], 100 ) : '';
		if ( '' === $title ) {
			throw new \UnexpectedValueException( 'The font has no name.' );
		}
		if ( ! isset( $font['variations'] ) || ! is_array( $font['variations'] ) ) {
			throw new \UnexpectedValueException( 'The font has no files in the kit.' );
		}
		if ( $this->family_exists( $title ) ) {
			throw new \UnexpectedValueException( 'A font with this name already exists; it was left as it is.' );
		}

		// Decode and check everything before anything is written.
		$prepared = array();
		foreach ( array_slice( array_values( $font['variations'] ), 0, self::MAX_VARIATIONS ) as $variation ) {
			if ( ! is_array( $variation ) || ! isset( $variation['files'] ) || ! is_array( $variation['files'] ) ) {
				continue;
			}
			$files = array();
			foreach ( self::EXTENSIONS as $ext ) {
				if ( ! isset( $variation['files'][ $ext ]['data'] ) ) {
					continue;
				}
				$raw = is_string( $variation['files'][ $ext ]['data'] ) ? base64_decode( $variation['files'][ $ext ]['data'], true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Binary font inside a JSON kit file, strict decoding.
				if ( ! is_string( $raw ) || '' === $raw || strlen( $raw ) > self::MAX_FILE_BYTES || ! Fonts::valid_binary( $raw, $ext ) ) {
					throw new \UnexpectedValueException( esc_html( 'A ' . $ext . ' file of the font is not a valid font file.' ) );
				}
				$files[ $ext ] = $raw;
			}
			if ( $files ) {
				$prepared[] = array(
					'row'   => array_diff_key( $variation, array_flip( array_merge( self::EXTENSIONS, array( 'svg', 'files' ) ) ) ),
					'files' => $files,
				);
			}
		}
		if ( ! $prepared ) {
			throw new \UnexpectedValueException( 'The font files are not in the kit.' );
		}

		$font_id = 0;
		$made    = array();
		add_filter( 'upload_mimes', array( $this, 'allow_font_mimes' ) );
		try {
			$font_id = wp_insert_post(
				array(
					'post_type'   => 'elementor_font',
					'post_status' => 'publish',
					'post_title'  => $title,
				),
				true
			);
			if ( is_wp_error( $font_id ) ) {
				throw new \RuntimeException( esc_html( $font_id->get_error_message() ) );
			}
			$session->track_post( $font_id );

			$rows  = array();
			$slug  = sanitize_title( $title );
			$index = 0;
			foreach ( $prepared as $item ) {
				$row = $item['row'];
				foreach ( $item['files'] as $ext => $raw ) {
					++$index;
					$attachment_id = $this->write_attachment( $font_id, ( '' === $slug ? 'font' : $slug ) . '-' . $index . '.' . $ext, $ext, $raw, $title, $session );
					$made[]        = $attachment_id;
					$row[ $ext ]   = array(
						'id'  => $attachment_id,
						'url' => wp_get_attachment_url( $attachment_id ),
					);
				}
				$rows[] = $row;
			}
			Fonts::store( $font_id, $rows );
		} catch ( \Throwable $error ) {
			foreach ( $made as $attachment_id ) {
				wp_delete_attachment( $attachment_id, true );
			}
			if ( $font_id && ! is_wp_error( $font_id ) ) {
				wp_delete_post( $font_id, true );
			}
			( new Fonts() )->catalog( true );
			throw $error;
		} finally {
			remove_filter( 'upload_mimes', array( $this, 'allow_font_mimes' ) );
		}

		return (int) $font_id;
	}

	/**
	 * Writes one font file into the uploads folder as a new attachment of the font post.
	 *
	 * @param int     $font_id  Font post.
	 * @param string  $name     File name.
	 * @param string  $ext      Extension.
	 * @param string  $raw      Bytes.
	 * @param string  $title    Family name.
	 * @param Session $session  Session.
	 * @return int Attachment ID.
	 * @throws \RuntimeException When the file cannot be stored.
	 */
	private function write_attachment( $font_id, $name, $ext, $raw, $title, Session $session ): int {
		$upload = wp_upload_bits( sanitize_file_name( $name ), null, $raw );
		if ( ! empty( $upload['error'] ) ) {
			throw new \RuntimeException( 'The font file could not be stored.' );
		}
		$attachment_id = wp_insert_attachment(
			array(
				'post_title'     => $title . ' ' . strtoupper( $ext ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_mime_type' => Fonts::formats()[ $ext ],
				'guid'           => $upload['url'],
			),
			$upload['file'],
			$font_id
		);
		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			wp_delete_file( $upload['file'] );
			throw new \RuntimeException( 'The font attachment could not be created.' );
		}
		$session->track_post( $attachment_id );
		return (int) $attachment_id;
	}

	/**
	 * Lets the font types through while the import writes validated font files.
	 *
	 * @param array $mimes Allowed types.
	 * @return array
	 */
	public function allow_font_mimes( $mimes ) {
		return array_merge( (array) $mimes, array_intersect_key( Fonts::formats(), array_flip( self::EXTENSIONS ) ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function revert( Session $session ): void {
		unset( $session );
		// The posts and attachments are gone: rebuild the catalog and the generated CSS.
		( new Fonts() )->catalog( true );
		if ( isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}
}
