<?php
/**
 * Kit component: custom icon packs.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components\Icons;

use OpenBuilder\ThemeBuilder\Kit\Components\Abstract_Component;
use OpenBuilder\ThemeBuilder\Kit\Components\Safe_Input;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\Widgets\Assets\Icon_Importer;
use OpenBuilder\Widgets\Assets\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Moves the custom icon packs (`elementor_icons` posts) in a kit.
 *
 * Pro's runners only list the pack's attachments and source URLs; this one carries the pack itself. The
 * kit extractor keeps only JSON and XML, so a pack travels as a small zip (glyph data and font files, both
 * already validated when the pack was imported) encoded in the kit's JSON. On import nothing from the kit is
 * published as it is: the archive goes through the same reader as an uploaded pack (Icon_Importer), which
 * checks every entry and the font files and compiles the stylesheet and glyph data itself, under a
 * destination path it chooses. Source paths and URLs are never read from the kit.
 */
class Component extends Abstract_Component {

	/**
	 * Kit file and manifest key (Pro's name).
	 */
	const FILE_NAME = 'custom-icons';

	/**
	 * Most packs in a kit.
	 */
	const MAX_PACKS = 20;

	/**
	 * Largest archive of one pack, in bytes.
	 */
	const MAX_ARCHIVE_BYTES = 2097152;

	/**
	 * Most archive bytes in a kit (the kit's JSON file is limited to 5 MB and base64 adds a third).
	 */
	const MAX_TOTAL_BYTES = 3145728;

	/**
	 * {@inheritdoc}
	 */
	public function get_name(): string {
		return 'custom-icons';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return __( 'Custom icon packs', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_description(): string {
		return __( 'Icon packs you uploaded (Fontello, IcoMoon, Fontastic). The icon fonts travel inside the template and are checked again on import.', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_flag(): string {
		return 'customIcons';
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
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return false;
		}
		return class_exists( Icon_Importer::class ) && class_exists( '\ZipArchive' ) && post_type_exists( 'elementor_icons' );
	}

	/**
	 * Published icon pack posts, oldest first.
	 *
	 * @return \WP_Post[]
	 */
	private function pack_posts(): array {
		return get_posts(
			array(
				'post_type'        => 'elementor_icons',
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * Folder of a pack when it lies inside uploads/elementor/custom-icons, otherwise an empty string.
	 *
	 * @param int $post_id Pack post.
	 * @return string Real path without a trailing slash.
	 */
	private function pack_dir( $post_id ): string {
		$path    = (string) get_post_meta( $post_id, '_elementor_icon_set_path', true );
		$uploads = wp_get_upload_dir();
		$base    = empty( $uploads['basedir'] ) ? false : realpath( trailingslashit( $uploads['basedir'] ) . 'elementor/custom-icons' );
		$real    = '' !== $path && ! is_link( rtrim( $path, '/\\' ) ) ? realpath( $path ) : false;
		if ( false === $base || false === $real || ! is_dir( $real ) || 0 !== strpos( $real, rtrim( $base, '/\\' ) . DIRECTORY_SEPARATOR ) ) {
			return '';
		}
		return $real;
	}

	/**
	 * {@inheritdoc}
	 */
	public function export( array $data ): array {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		unset( $data );
		$packs    = array();
		$manifest = array();
		$total    = 0;

		foreach ( array_slice( $this->pack_posts(), 0, self::MAX_PACKS ) as $post ) {
			$archive = $this->build_archive( $post );
			if ( ! is_string( $archive ) ) {
				$manifest[ $post->ID ] = array(
					'title'   => $post->post_title,
					'skipped' => $archive,
				);
				continue;
			}
			if ( $total + strlen( $archive ) > self::MAX_TOTAL_BYTES ) {
				$manifest[ $post->ID ] = array(
					'title'   => $post->post_title,
					'skipped' => 'the kit would grow too large',
				);
				continue;
			}
			$total += strlen( $archive );

			$config = json_decode( (string) get_post_meta( $post->ID, Icons::META, true ), true );
			$type   = is_array( $config ) && isset( $config['custom_icon_type'] ) ? Safe_Input::text( $config['custom_icon_type'], 20 ) : '';

			$packs[]               = array(
				'ID'         => (int) $post->ID,
				'post_title' => $post->post_title,
				'icon_type'  => $type,
				'archive'    => base64_encode( $archive ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- A zip inside a JSON kit file.
			);
			$manifest[ $post->ID ] = array(
				'title' => $post->post_title,
				'type'  => $type,
				'count' => is_array( $config ) && isset( $config['count'] ) ? (int) $config['count'] : 0,
			);
		}

		if ( ! $packs ) {
			return array(
				'files'    => array(),
				'manifest' => array(),
			);
		}
		return array(
			'files'    => array(
				array(
					'path' => self::FILE_NAME,
					'data' => $packs,
				),
			),
			'manifest' => array( array( self::FILE_NAME => $manifest ) ),
		);
	}

	/**
	 * Zip of a pack: its glyph data file and font files, nothing else.
	 *
	 * @param \WP_Post $post Pack.
	 * @return string Zip bytes, or the reason the pack is left out.
	 */
	private function build_archive( \WP_Post $post ) {
		$dir    = $this->pack_dir( $post->ID );
		$config = json_decode( (string) get_post_meta( $post->ID, Icons::META, true ), true );
		if ( '' === $dir || ! is_array( $config ) ) {
			return 'the pack files are not available';
		}

		$entries = array();
		foreach ( array( 'selection.json', 'config.json' ) as $name ) {
			$file = $dir . '/' . $name;
			if ( is_file( $file ) && ! is_link( $file ) && filesize( $file ) <= 1048576 ) {
				$json = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the pack folder.
				if ( is_array( $json ) ) {
					if ( 'selection.json' === $name ) {
						// Keep what the importer reads for the pack's name and class prefix.
						$json['metadata']['name'] = isset( $config['name'] ) ? (string) $config['name'] : 'icomoon';
						if ( ! empty( $config['displayPrefix'] ) && is_string( $config['displayPrefix'] ) ) {
							$json['preferences']['fontPref']['classSelector'] = '.' . $config['displayPrefix'];
						}
					} else {
						$json['name'] = isset( $config['name'] ) ? (string) $config['name'] : 'fontello';
					}
					$entries[ $name ] = wp_json_encode( $json );
					break;
				}
			}
		}
		if ( ! $entries ) {
			return 'the pack has no glyph data';
		}

		foreach ( (array) glob( $dir . '/fonts/*' ) as $file ) {
			if ( ! is_file( $file ) || is_link( $file ) || ! preg_match( '/\.(woff2?|ttf|otf|eot|svg)$/i', $file ) || filesize( $file ) > self::MAX_ARCHIVE_BYTES ) {
				continue;
			}
			$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the pack folder.
			if ( is_string( $raw ) ) {
				$entries[ 'fonts/' . basename( $file ) ] = $raw;
			}
		}
		if ( 1 === count( $entries ) ) {
			return 'the pack has no font files';
		}

		$temp = wp_tempnam( 'ob-icons' );
		$zip  = new \ZipArchive();
		if ( ! $temp || true !== $zip->open( $temp, \ZipArchive::OVERWRITE ) ) {
			return 'the archive could not be built';
		}
		foreach ( $entries as $name => $bytes ) {
			$zip->addFromString( $name, $bytes );
		}
		$zip->close();
		$bytes = file_get_contents( $temp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Own temporary file.
		wp_delete_file( $temp );
		if ( ! is_string( $bytes ) || strlen( $bytes ) > self::MAX_ARCHIVE_BYTES ) {
			return 'the pack is too large';
		}
		return $bytes;
	}

	/**
	 * {@inheritdoc}
	 */
	public function validate_import( array $data, Session $session ): array {
		unset( $session );
		try {
			Safe_Input::read_json( $data, self::FILE_NAME . '.json' );
		} catch ( \InvalidArgumentException $error ) {
			return array( __( 'The icon pack file of the kit cannot be read.', 'openbuilder' ) );
		}
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function import( array $data, array $imported_data, Session $session ): array {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		unset( $imported_data );
		$kit     = Safe_Input::read_json( $data, self::FILE_NAME . '.json' );
		$succeed = array();
		$failed  = array();
		$count   = 0;
		$total   = 0;

		foreach ( array_slice( array_values( $kit ), 0, self::MAX_PACKS ) as $index => $pack ) {
			$key = is_array( $pack ) && isset( $pack['ID'] ) && Safe_Input::id( $pack['ID'] ) ? (string) Safe_Input::id( $pack['ID'] ) : 'pack-' . ( $index + 1 );
			try {
				$new = $this->import_pack( is_array( $pack ) ? $pack : array(), $session, $total );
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
			'summary' => $count ? array( 'Icon packs' => $count ) : array(),
		);
	}

	/**
	 * Whether a pack with the title exists (any status but trash).
	 *
	 * @param string $title Title.
	 * @return bool
	 */
	private function pack_exists( $title ): bool {
		return (bool) get_posts(
			array(
				'post_type'        => 'elementor_icons',
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'title'            => $title,
				'numberposts'      => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * Creates one pack. Whatever it made is removed again when it fails.
	 *
	 * @param array   $pack    Kit entry.
	 * @param Session $session Session.
	 * @param int     $total   Archive bytes read so far in this kit.
	 * @return int New pack post ID.
	 * @throws \UnexpectedValueException When the entry is not valid or the pack is already there.
	 * @throws \RuntimeException        When WordPress cannot create the post or the archive is refused.
	 * @throws \Throwable               Whatever fails while the pack is written.
	 */
	private function import_pack( array $pack, Session $session, &$total ): int {
		$title = isset( $pack['post_title'] ) ? Safe_Input::text( $pack['post_title'], 100 ) : '';
		if ( '' === $title ) {
			throw new \UnexpectedValueException( 'The icon pack has no name.' );
		}
		if ( $this->pack_exists( $title ) ) {
			throw new \UnexpectedValueException( 'An icon pack with this name already exists; it was left as it is.' );
		}
		$raw = isset( $pack['archive'] ) && is_string( $pack['archive'] ) ? base64_decode( $pack['archive'], true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- A zip inside a JSON kit file, strict decoding.
		if ( ! is_string( $raw ) || strlen( $raw ) < 22 || 0 !== strpos( $raw, 'PK' ) ) {
			throw new \UnexpectedValueException( 'The icon files are not in the kit.' );
		}
		if ( strlen( $raw ) > self::MAX_ARCHIVE_BYTES || $total + strlen( $raw ) > self::MAX_TOTAL_BYTES ) {
			throw new \UnexpectedValueException( 'The icon pack is too large.' );
		}
		$total += strlen( $raw );

		$temp = wp_tempnam( 'ob-icons' );
		if ( ! $temp || false === file_put_contents( $temp, $raw ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Own temporary file.
			throw new \RuntimeException( 'The icon pack could not be unpacked.' );
		}

		$post_id = 0;
		try {
			$post_id = wp_insert_post(
				array(
					'post_type'   => 'elementor_icons',
					'post_status' => 'draft',
					'post_title'  => $title,
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				throw new \RuntimeException( esc_html( $post_id->get_error_message() ) );
			}
			$session->track_post( $post_id );

			$config = ( new Icon_Importer() )->import_path( $temp, $post_id );
			if ( is_wp_error( $config ) ) {
				throw new \RuntimeException( 'The icon pack is not valid.' );
			}
			$dir = (string) get_post_meta( $post_id, '_elementor_icon_set_path', true );
			$session->track_directory( $dir );

			$icons = new Icons();
			foreach ( $icons->catalog( true ) as $existing ) {
				if ( isset( $existing['prefix'] ) && $existing['prefix'] === $config['prefix'] ) {
					$config['duplicate_prefix'] = true;
				}
			}
			update_post_meta( $post_id, Icons::META, wp_slash( wp_json_encode( $config ) ) );
			wp_update_post(
				array(
					'ID'          => $post_id,
					'post_status' => 'publish',
				)
			);
			$icons->catalog( true );
		} catch ( \Throwable $error ) {
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				// Deleting the post also removes the folder its path meta names.
				wp_delete_post( $post_id, true );
			}
			Icons::flush();
			throw $error;
		} finally {
			wp_delete_file( $temp );
		}

		return (int) $post_id;
	}

	/**
	 * {@inheritdoc}
	 */
	public function revert( Session $session ): void {
		unset( $session );
		( new Icons() )->catalog( true );
	}
}
