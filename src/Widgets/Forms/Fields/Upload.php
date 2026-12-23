<?php
/**
 * File upload field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * File input. Files are checked by extension, size and content, then stored
 * in uploads/elementor/forms (the folder saved submissions already link to).
 */
class Upload extends Field_Base {

	const MODE_LINK   = 'link';
	const MODE_ATTACH = 'attach';
	const MODE_BOTH   = 'both';

	const DEFAULT_FILE_TYPES = 'jpg,jpeg,png,gif,pdf,doc,docx,ppt,pptx,odt,avi,ogg,m4a,mov,mp3,mp4,mpg,wav,wmv';

	/**
	 * Files this request has stored so far.
	 *
	 * @var string[]
	 */
	private $stored = array();

	/**
	 * Uploaded files regrouped per field, built once per request.
	 *
	 * @var array|null
	 */
	private $files = null;

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'upload';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$key = 'input' . $index;
		$form->add_render_attribute( $key, 'class', 'elementor-upload-field' );
		$form->add_render_attribute( $key, 'type', 'file', true );

		if ( ! empty( $item['allow_multiple_upload'] ) ) {
			$form->add_render_attribute( $key, 'multiple', 'multiple' );
			$form->add_render_attribute( $key, 'name', $form->get_attribute_name( $item ) . '[]', true );
		}

		if ( ! empty( $item['file_sizes'] ) ) {
			$form->add_render_attribute(
				$key,
				array(
					'data-maxsize'         => $item['file_sizes'],
					'data-maxsize-message' => esc_html__( 'This file exceeds the maximum allowed size.', 'openbuilder' ),
				)
			);
		}

		echo "\t\t<input " . $form->get_render_attribute_string( $key ) . ">\n\n\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Extensions never accepted.
	 *
	 * @return string[]
	 */
	private function blocked_extensions() {
		$list = array( 'php', 'php2', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phps', 'phpt', 'phtml', 'phtm', 'pht', 'phar', 'hphp', 'shtml', 'swf', 'html', 'htm', 'hta', 'asp', 'aspx', 'cmd', 'csh', 'bat', 'jar', 'exe', 'com', 'js', 'lnk', 'htaccess', 'htpasswd', 'ps1', 'ps2', 'py', 'rb', 'tmp', 'cgi', 'svg', 'svgz' );

		/**
		 * Filters the blocked upload extensions.
		 *
		 * @param string[] $list Extensions.
		 */
		return apply_filters( 'openbuilder/forms/upload/blocked_extensions', $list );
	}

	/**
	 * Allowed extensions for a field.
	 *
	 * @param array $field Field.
	 * @return string[]
	 */
	private function allowed_extensions( $field ) {
		$types = empty( $field['file_types'] ) ? self::DEFAULT_FILE_TYPES : $field['file_types'];
		$list  = array_map( 'trim', explode( ',', strtolower( $types ) ) );
		return array_values( array_diff( $list, $this->blocked_extensions() ) );
	}

	/**
	 * Files posted for each field ID, as lists of single file arrays.
	 *
	 * @return array
	 */
	private function posted_files() {
		if ( null !== $this->files ) {
			return $this->files;
		}
		$this->files = array();
		if ( empty( $_FILES['form_fields'] ) || ! is_array( $_FILES['form_fields'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $this->files;
		}
		$raw = $_FILES['form_fields']; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- each file is validated below.
		foreach ( array( 'name', 'type', 'tmp_name', 'error', 'size' ) as $part ) {
			if ( empty( $raw[ $part ] ) || ! is_array( $raw[ $part ] ) ) {
				continue;
			}
			foreach ( $raw[ $part ] as $id => $value ) {
				if ( is_array( $value ) ) {
					foreach ( $value as $i => $inner ) {
						$this->files[ $id ][ $i ][ $part ] = $inner;
					}
				} else {
					$this->files[ $id ][0][ $part ] = $value;
				}
			}
		}
		return $this->files;
	}

	/**
	 * Upload error messages.
	 *
	 * @param int $code PHP upload error.
	 * @return string
	 */
	private function upload_error( $code ) {
		$messages = array(
			UPLOAD_ERR_INI_SIZE   => esc_html__( 'The file is larger than the server allows.', 'openbuilder' ),
			UPLOAD_ERR_FORM_SIZE  => esc_html__( 'The file is larger than the form allows.', 'openbuilder' ),
			UPLOAD_ERR_PARTIAL    => esc_html__( 'The file was only partly uploaded.', 'openbuilder' ),
			UPLOAD_ERR_NO_FILE    => esc_html__( 'No file was uploaded.', 'openbuilder' ),
			UPLOAD_ERR_NO_TMP_DIR => esc_html__( 'The server has no temporary folder.', 'openbuilder' ),
			UPLOAD_ERR_CANT_WRITE => esc_html__( 'The server could not save the file.', 'openbuilder' ),
			UPLOAD_ERR_EXTENSION  => esc_html__( 'A server extension stopped the upload.', 'openbuilder' ),
		);
		return isset( $messages[ $code ] ) ? $messages[ $code ] : esc_html__( 'The upload failed.', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function validation( $field, Form_Record $record, Ajax_Handler $handler ) {
		$id    = $field['id'];
		$files = $this->posted_files();
		$list  = isset( $files[ $id ] ) ? $files[ $id ] : array();

		if ( empty( $list ) ) {
			if ( $field['required'] ) {
				$handler->add_error( $id, $this->upload_error( UPLOAD_ERR_NO_FILE ) );
			}
			return;
		}

		if ( ! empty( $field['max_files'] ) && count( $list ) > $field['max_files'] ) {
			$max = (int) $field['max_files'];
			/* translators: %d: maximum number of files. */
			$handler->add_error( $id, sprintf( _n( 'You can upload only %d file.', 'You can upload up to %d files.', $max, 'openbuilder' ), $max ) );
			return;
		}

		$max_size = ( ! empty( $field['file_sizes'] ) ? $field['file_sizes'] : wp_max_upload_size() / pow( 1024, 2 ) ) * pow( 1024, 2 );

		foreach ( $list as $file ) {
			$error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
			if ( UPLOAD_ERR_NO_FILE === $error ) {
				if ( $field['required'] ) {
					$handler->add_error( $id, $this->upload_error( $error ) );
					return;
				}
				continue;
			}
			if ( $error > UPLOAD_ERR_OK ) {
				$handler->add_error( $id, $this->upload_error( $error ) );
				return;
			}
			$extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			if ( ! in_array( $extension, $this->allowed_extensions( $field ), true ) ) {
				$handler->add_error( $id, esc_html__( 'This file type is not allowed.', 'openbuilder' ) );
			}
			if ( $file['size'] >= $max_size ) {
				$handler->add_error( $id, esc_html__( 'This file exceeds the maximum allowed size.', 'openbuilder' ) );
			}
		}
	}

	/**
	 * Whether the file content matches its extension. Images must be real
	 * images and must not hide an archive.
	 *
	 * @param string $path  Temporary path.
	 * @param string $name  Original name.
	 * @param array  $field Field.
	 * @return bool
	 */
	private function is_content_allowed( $path, $name, $field ) {
		$extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( ! in_array( $extension, $this->allowed_extensions( $field ), true ) ) {
			return false;
		}
		if ( ! in_array( $extension, array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tif', 'tiff' ), true ) ) {
			return true; // Custom types WordPress does not know (CAD files...) stay allowed.
		}
		$checked = wp_check_filetype_and_ext( $path, $name );
		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
			return false;
		}
		return ! $this->contains_archive( $path );
	}

	/**
	 * Detects ZIP or PHAR content inside a file.
	 *
	 * @param string $path File.
	 * @return bool
	 */
	private function contains_archive( $path ) {
		$handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return true;
		}
		$stub  = '__HALT_COMPILER();';
		$tail  = '';
		$first = true;
		while ( ! feof( $handle ) ) {
			$chunk = fread( $handle, 1048576 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			if ( false === $chunk || ( $first && 0 === strpos( $chunk, 'PK' ) ) || false !== strpos( $tail . $chunk, $stub ) ) {
				fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				return true;
			}
			$first = false;
			$tail  = substr( $chunk, -( strlen( $stub ) - 1 ) );
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return false;
	}

	/**
	 * Storage folder, created with protection files.
	 *
	 * @return string
	 */
	private function upload_dir() {
		$uploads = wp_upload_dir();
		$path    = apply_filters( 'openbuilder/forms/upload_path', $uploads['basedir'] . '/elementor/forms' );
		if ( ! file_exists( $path . '/index.php' ) ) {
			wp_mkdir_p( $path );
			$files = array(
				'index.php' => "<?php\n// Silence is golden.",
				'.htaccess' => "Options -Indexes\n<ifModule mod_headers.c>\n\t<Files *.*>\n       Header set Content-Disposition attachment\n\t</Files>\n</IfModule>",
			);
			foreach ( $files as $name => $content ) {
				if ( ! file_exists( trailingslashit( $path ) . $name ) ) {
					@file_put_contents( trailingslashit( $path ) . $name, $content ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
				}
			}
		}
		return $path;
	}

	/**
	 * Moves an uploaded file that passed the field's own checks into the storage folder.
	 *
	 * @param array  $file One entry of $_FILES.
	 * @param string $dir  Storage folder.
	 * @param string $name File name in that folder.
	 * @return string Path of the stored file, empty when WordPress refused it.
	 */
	private function store( array $file, $dir, $name ) {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$folder = static function ( $uploads ) use ( $dir ) {
			$uploads['path']   = untrailingslashit( $dir );
			$uploads['subdir'] = '';
			$uploads['error']  = false;
			return $uploads;
		};

		add_filter( 'upload_dir', $folder, PHP_INT_MAX );
		try {
			// Type and size were checked against the field's own settings; the name is ours, never the visitor's.
			$result = wp_handle_upload(
				$file,
				array(
					'test_form'                => false,
					'test_type'                => false,
					'test_size'                => false,
					'unique_filename_callback' => static function () use ( $name ) {
						return $name;
					},
				)
			);
		} finally {
			remove_filter( 'upload_dir', $folder, PHP_INT_MAX );
		}

		if ( empty( $result['file'] ) || ! empty( $result['error'] ) ) {
			return '';
		}
		// Another plugin may have converted the file, but it has to stay in the protected folder.
		if ( untrailingslashit( wp_normalize_path( dirname( $result['file'] ) ) ) !== untrailingslashit( wp_normalize_path( $dir ) ) ) {
			wp_delete_file( $result['file'] );
			wp_delete_file( trailingslashit( $dir ) . $name );
			return '';
		}
		@chmod( $result['file'], 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		$this->stored[] = $result['file'];
		return $result['file'];
	}

	/**
	 * Public URL of a stored file.
	 *
	 * @param string $name File name.
	 * @return string
	 */
	private function file_url( $name ) {
		$uploads = wp_upload_dir();
		return apply_filters( 'openbuilder/forms/upload_url', $uploads['baseurl'] . '/elementor/forms/' . $name, $name );
	}

	/**
	 * {@inheritdoc}
	 */
	public function process_field( $field, Form_Record $record, Ajax_Handler $handler ) {
		$id    = $field['id'];
		$files = $this->posted_files();
		if ( empty( $files[ $id ] ) ) {
			return;
		}

		foreach ( $files[ $id ] as $index => $file ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
				continue;
			}
			$extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			if ( in_array( $extension, $this->blocked_extensions(), true ) ) {
				continue;
			}
			if ( ! is_uploaded_file( $file['tmp_name'] ) || ! $this->is_content_allowed( $file['tmp_name'], $file['name'], $field ) ) {
				$handler->add_error( $id, esc_html__( 'This file type is not allowed.', 'openbuilder' ) );
				continue;
			}

			$dir = $this->upload_dir();
			if ( ! is_dir( $dir ) || ! wp_is_writable( $dir ) ) {
				$handler->add_admin_error_message( esc_html__( 'The upload folder is missing or not writable.', 'openbuilder' ) );
				continue;
			}

			$target = $this->store( $file, $dir, wp_unique_filename( $dir, uniqid() . '.' . $extension ) );
			if ( $target ) {
				$record->add_file(
					$id,
					$index,
					array(
						'path' => $target,
						'url'  => $this->file_url( wp_basename( $target ) ),
					)
				);
			} else {
				// The submission fails as a whole: files of it that were stored already must not stay behind.
				array_map( 'wp_delete_file', $this->stored );
				$this->stored = array();
				$handler->add_error( $id, esc_html__( 'The file could not be saved.', 'openbuilder' ) );
			}
		}
	}

	/**
	 * Stores file URLs (value) and paths (raw value) on the record.
	 *
	 * {@inheritdoc}
	 *
	 * @param Form_Record  $record  Record.
	 * @param Ajax_Handler $handler Handler.
	 */
	public function process_record( Form_Record $record, Ajax_Handler $handler ) {
		$files = $record->get( 'files' );
		if ( empty( $files ) ) {
			return;
		}
		foreach ( $files as $id => $list ) {
			$record->update_field( $id, 'value', implode( ' , ', $list['url'] ) );
			$record->update_field( $id, 'raw_value', implode( ' , ', $list['path'] ) );
		}
	}
}
