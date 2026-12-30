<?php
/**
 * Storage of files visitors send with forms.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps submitted files in a folder the web server refuses to serve, under
 * names nobody can guess, and hands them out through a download address.
 *
 * The address is the key: whoever received it (the email of the form, the
 * submissions screen, a webhook) can open the file, nobody can find it by
 * trying names. Servers that do not read .htaccess (nginx) are covered by the
 * random part of the name, 128 bits from a cryptographic source.
 *
 * Files stored by older versions stay where they are, so links already sent keep working.
 */
class Upload_Storage {

	/**
	 * AJAX action of the download address.
	 */
	const ACTION = 'openbuilder_form_file';

	/**
	 * Folder under the uploads folder.
	 */
	const SUBDIR = 'elementor/forms/protected';

	/**
	 * Hooks the download address.
	 */
	public function register() {
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'download' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( __CLASS__, 'download' ) );
	}

	/**
	 * Our own folder, before a site changes it.
	 *
	 * @return string
	 */
	private static function default_dir() {
		$uploads = wp_upload_dir( null, false );
		return trailingslashit( $uploads['basedir'] ) . self::SUBDIR;
	}

	/**
	 * Storage folder.
	 *
	 * @return string
	 */
	private static function dir() {
		/**
		 * Filters the folder form uploads are stored in.
		 *
		 * @param string $path Absolute path.
		 */
		return untrailingslashit( (string) apply_filters( 'openbuilder/forms/upload_path', self::default_dir() ) );
	}

	/**
	 * Storage folder, created with its protection files.
	 *
	 * @return string
	 */
	public static function prepare() {
		$dir = self::dir();
		wp_mkdir_p( $dir );

		// A folder the site chose itself may be served on purpose: it only gets the listing and download rules.
		$rules = untrailingslashit( self::default_dir() ) === $dir
			? "Options -Indexes\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n"
			: "Options -Indexes\n<IfModule mod_headers.c>\n\tHeader set Content-Disposition attachment\n</IfModule>\n";
		$files = array(
			'index.php' => "<?php\n// Silence is golden.\n",
			'.htaccess' => $rules,
		);
		foreach ( $files as $name => $content ) {
			if ( is_dir( $dir ) && ! file_exists( $dir . '/' . $name ) ) {
				@file_put_contents( $dir . '/' . $name, $content ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions -- Visitors' requests have no file system credentials.
			}
		}
		return $dir;
	}

	/**
	 * Moves an uploaded file into the storage folder. The caller has checked type and size.
	 *
	 * @param array  $file      One entry of $_FILES.
	 * @param array  $overrides Overrides of wp_handle_upload().
	 * @param string $label     Name to keep readable after the random part.
	 * @return array path and url, or error.
	 */
	public static function store( array $file, array $overrides, $label = '' ) {
		$dir = self::prepare();
		if ( ! is_dir( $dir ) || ! wp_is_writable( $dir ) ) {
			return array( 'error' => __( 'The upload folder is missing or not writable.', 'openbuilder' ) );
		}
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$label = trim( substr( preg_replace( '/[^A-Za-z0-9_]+/', '-', remove_accents( (string) $label ) ), 0, 60 ), '-' );
		$base  = bin2hex( random_bytes( 16 ) ) . ( '' === $label ? '' : '-' . $label );

		$overrides['unique_filename_callback'] = static function ( $folder, $name, $extension ) use ( $base ) {
			return $base . strtolower( $extension );
		};
		$folder                                = static function ( $uploads ) use ( $dir ) {
			$uploads['path']   = $dir;
			$uploads['subdir'] = '';
			$uploads['error']  = false;
			return $uploads;
		};

		add_filter( 'upload_dir', $folder, PHP_INT_MAX );
		try {
			$result = wp_handle_upload( $file, $overrides );
		} finally {
			remove_filter( 'upload_dir', $folder, PHP_INT_MAX );
		}

		if ( ! is_array( $result ) || ! empty( $result['error'] ) || empty( $result['file'] ) ) {
			return array( 'error' => is_array( $result ) && ! empty( $result['error'] ) ? (string) $result['error'] : __( 'Could not upload the file.', 'openbuilder' ) );
		}
		// Another plugin may have converted the file, but it has to stay in the protected folder.
		if ( untrailingslashit( wp_normalize_path( dirname( $result['file'] ) ) ) !== wp_normalize_path( $dir ) ) {
			wp_delete_file( $result['file'] );
			return array( 'error' => __( 'Could not upload the file.', 'openbuilder' ) );
		}
		@chmod( $result['file'], 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions

		return array(
			'path' => (string) $result['file'],
			'url'  => self::url( wp_basename( $result['file'] ) ),
		);
	}

	/**
	 * Address of a stored file.
	 *
	 * @param string $name File name.
	 * @return string
	 */
	public static function url( $name ) {
		// The file comes last, so the address still ends in the file's extension.
		$url = admin_url( 'admin-ajax.php?action=' . self::ACTION . '&file=' . rawurlencode( $name ) );

		/**
		 * Filters the address of a form upload.
		 *
		 * @param string $url  Address.
		 * @param string $name File name.
		 */
		return apply_filters( 'openbuilder/forms/upload_url', $url, $name );
	}

	/**
	 * Path of a stored file.
	 *
	 * @param string $name File name.
	 * @return string Empty when the name is not one of ours or the file is gone.
	 */
	public static function locate( $name ) {
		if ( ! is_string( $name ) || ! preg_match( '/^[a-f0-9]{32}(-[A-Za-z0-9_-]+)?\.[A-Za-z0-9_-]+$/D', $name ) ) {
			return '';
		}
		$path = self::dir() . '/' . $name;
		return is_file( $path ) && ! is_link( $path ) ? $path : '';
	}

	/**
	 * Sends a stored file as a download.
	 */
	public static function download() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only; the links are opened from emails, days later and without a login, so the unguessable name is the key.
		$name = isset( $_GET['file'] ) && is_string( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		$path = self::locate( $name );

		/**
		 * Whether this visitor may download a form upload. Return false to ask for more
		 * than the address, for example a login.
		 *
		 * @param bool   $allowed Whether the download is allowed.
		 * @param string $name    File name.
		 */
		if ( '' === $path || ! apply_filters( 'openbuilder/forms/upload_download_allowed', true, $name ) ) {
			wp_die( esc_html__( 'File not found.', 'openbuilder' ), '', array( 'response' => 404 ) );
		}

		// A buffer that cannot be removed stays; ob_end_clean() says so with false.
		while ( ob_get_level() && @ob_end_clean() ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,Generic.CodeAnalysis.EmptyStatement
			continue;
		}
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streams the file without loading it into memory.
		exit;
	}
}
