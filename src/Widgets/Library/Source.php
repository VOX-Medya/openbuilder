<?php
/**
 * Read-only Elementor source for OpenBuilder's bundled starter templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Library;

use Elementor\TemplateLibrary\Source_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serves checked-in Elementor template exports.
 */
class Source extends Source_Base {

	const ID = 'openbuilder';

	/**
	 * Source identifier used by Elementor.
	 *
	 * @return string
	 */
	public function get_id() {
		return self::ID;
	}

	/**
	 * Source title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'OpenBuilder', 'openbuilder' );
	}

	/**
	 * This source registers no WordPress post types or taxonomies.
	 */
	public function register_data() {}

	/**
	 * Lists valid template folders.
	 *
	 * @param array $args Optional source arguments.
	 * @return array
	 */
	public function get_items( $args = array() ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return array();
		}

		$root      = $this->templates_path();
		$templates = array();

		foreach ( (array) glob( $root . '*/template.json' ) as $file ) {
			$slug = basename( dirname( $file ) );
			$item = $this->get_item( $slug );
			if ( ! is_wp_error( $item ) ) {
				$templates[] = $item;
			}
		}

		return $templates;
	}

	/**
	 * Returns one template summary.
	 *
	 * @param string $template_id Template folder slug.
	 * @return array|\WP_Error
	 */
	public function get_item( $template_id ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return new \WP_Error( 'template_source_disabled', esc_html__( 'The OpenBuilder template source is disabled.', 'openbuilder' ) );
		}

		$directory = $this->template_directory( $template_id );
		if ( is_wp_error( $directory ) ) {
			return $directory;
		}

		$data = $this->read_template( $directory );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$meta      = $this->read_meta( $directory );
		$thumbnail = $this->thumbnail_url( $template_id, $directory );

		return array(
			'template_id'     => $template_id,
			'source'          => self::ID,
			'type'            => $data['type'],
			'title'           => $data['title'],
			'thumbnail'       => $thumbnail,
			'status'          => 'publish',
			'author'          => 'OpenBuilder',
			'hasPageSettings' => ! empty( $data['page_settings'] ),
			'category'        => $meta['category'],
			'tags'            => $meta['tags'],
		);
	}

	/**
	 * Returns import-ready template data for Elementor's native insert command.
	 *
	 * @param array $args Elementor template request.
	 * @return array|\WP_Error
	 */
	public function get_data( array $args ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) ) {
			return new \WP_Error( 'template_access_denied', esc_html__( 'You cannot access this template.', 'openbuilder' ) );
		}

		$template_id = isset( $args['template_id'] ) ? $args['template_id'] : '';
		$directory   = $this->template_directory( $template_id );
		if ( is_wp_error( $directory ) ) {
			return $directory;
		}

		$data = $this->read_template( $directory );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$content = $this->replace_relative_images( $data['content'], $template_id, $directory );
		$content = $this->replace_elements_ids( $content );
		$content = $this->process_export_import_content( $content, 'on_import' );

		return array(
			'content'       => $content,
			'page_settings' => isset( $data['page_settings'] ) && is_array( $data['page_settings'] ) ? $data['page_settings'] : array(),
			'title'         => $data['title'],
			'type'          => $data['type'],
		);
	}

	/**
	 * Templates are read-only.
	 *
	 * @param string $template_id Template folder slug.
	 * @return \WP_Error
	 */
	public function delete_template( $template_id ) {
		return new \WP_Error( 'template_read_only', esc_html__( 'OpenBuilder starter templates cannot be deleted.', 'openbuilder' ) );
	}

	/**
	 * Templates are read-only.
	 *
	 * @param array $template_data Template data.
	 * @return \WP_Error
	 */
	public function save_item( $template_data ) {
		return new \WP_Error( 'template_read_only', esc_html__( 'OpenBuilder starter templates cannot be changed.', 'openbuilder' ) );
	}

	/**
	 * Templates are read-only.
	 *
	 * @param array $new_data Updated template data.
	 * @return \WP_Error
	 */
	public function update_item( $new_data ) {
		return new \WP_Error( 'template_read_only', esc_html__( 'OpenBuilder starter templates cannot be changed.', 'openbuilder' ) );
	}

	/**
	 * Templates are shipped with the plugin rather than exported from storage.
	 *
	 * @param string $template_id Template folder slug.
	 * @return \WP_Error
	 */
	public function export_template( $template_id ) {
		return new \WP_Error( 'template_read_only', esc_html__( 'OpenBuilder starter templates cannot be exported from storage.', 'openbuilder' ) );
	}

	/**
	 * Validates a folder slug and ensures its resolved path remains in library.
	 *
	 * @param mixed $slug Candidate folder name.
	 * @return string|\WP_Error
	 */
	private function template_directory( $slug ) {
		if ( ! is_string( $slug ) || ! preg_match( '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug ) ) {
			return new \WP_Error( 'invalid_template_slug', esc_html__( 'Invalid template slug.', 'openbuilder' ) );
		}

		$root      = realpath( $this->templates_path() );
		$directory = realpath( $this->templates_path() . $slug );
		if ( ! $root || ! $directory || 0 !== strpos( $directory, $root . DIRECTORY_SEPARATOR ) || ! is_dir( $directory ) || ! is_readable( $directory . '/template.json' ) ) {
			return new \WP_Error( 'template_not_found', esc_html__( 'Template not found.', 'openbuilder' ) );
		}

		return $directory;
	}

	/**
	 * Decodes and validates the Elementor export file.
	 *
	 * @param string $directory Validated template folder.
	 * @return array|\WP_Error
	 */
	private function read_template( $directory ) {
		$json = file_get_contents( $directory . '/template.json' );
		$data = false === $json ? null : json_decode( $json, true );
		if ( ! is_array( $data ) || empty( $data['title'] ) || ! is_string( $data['title'] ) || empty( $data['type'] ) || ! is_string( $data['type'] ) || ! isset( $data['content'] ) || ! is_array( $data['content'] ) ) {
			return new \WP_Error( 'invalid_template', esc_html__( 'The template export is invalid.', 'openbuilder' ) );
		}

		return $data;
	}

	/**
	 * Reads optional category and tag metadata.
	 *
	 * @param string $directory Validated template folder.
	 * @return array
	 */
	private function read_meta( $directory ) {
		$meta = array(
			'category' => '',
			'tags'     => array(),
		);
		$file = $directory . '/meta.json';
		if ( ! is_readable( $file ) ) {
			return $meta;
		}

		$json = file_get_contents( $file );
		$data = false === $json ? null : json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			return $meta;
		}

		if ( isset( $data['category'] ) && is_string( $data['category'] ) ) {
			$meta['category'] = sanitize_text_field( $data['category'] );
		}
		if ( isset( $data['tags'] ) && is_array( $data['tags'] ) ) {
			$meta['tags'] = array_values(
				array_filter(
					array_map(
						'sanitize_text_field',
						array_filter( $data['tags'], 'is_string' )
					)
				)
			);
		}

		return $meta;
	}

	/**
	 * Resolves the preferred existing thumbnail.
	 *
	 * @param string $slug Template slug.
	 * @param string $directory Validated folder.
	 * @return string
	 */
	private function thumbnail_url( $slug, $directory ) {
		foreach ( array( 'thumbnail.png', 'thumbnail.svg' ) as $file ) {
			if ( is_readable( $directory . '/' . $file ) ) {
				return OPENBUILDER_URL . 'templates/library/' . rawurlencode( $slug ) . '/' . $file;
			}
		}

		return '';
	}

	/**
	 * Rewrites relative image URL values to their bundled plugin URLs.
	 *
	 * @param mixed  $value Template data.
	 * @param string $slug Template slug.
	 * @param string $directory Validated folder.
	 * @return mixed
	 */
	private function replace_relative_images( $value, $slug, $directory ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}

		foreach ( $value as $key => $child ) {
			if ( 'url' === $key && is_string( $child ) ) {
				$value[ $key ] = $this->resolve_image_url( $child, $slug, $directory );
			} elseif ( is_array( $child ) ) {
				$value[ $key ] = $this->replace_relative_images( $child, $slug, $directory );
			}
		}

		return $value;
	}

	/**
	 * Resolves an image file only when it is a safe, existing relative path.
	 *
	 * @param string $url URL in the Elementor export.
	 * @param string $slug Template slug.
	 * @param string $directory Validated template directory.
	 * @return string
	 */
	private function resolve_image_url( $url, $slug, $directory ) {
		if ( '' === $url || preg_match( '#\A(?:[a-z][a-z0-9+.-]*:|//|/)#i', $url ) || false !== strpos( $url, '\\' ) ) {
			return $url;
		}

		$path = rawurldecode( $url );
		if ( preg_match( '#(?:\A|/)\.\.?(/|\z)#', $path ) ) {
			return '';
		}
		if ( ! preg_match( '/\.(?:avif|gif|jpe?g|png|svg|webp)\z/i', $path ) ) {
			return $url;
		}

		$file = realpath( $directory . '/' . $path );
		if ( ! $file || 0 !== strpos( $file, $directory . DIRECTORY_SEPARATOR ) || ! is_file( $file ) ) {
			return '';
		}

		$segments = array_map( 'rawurlencode', explode( '/', str_replace( DIRECTORY_SEPARATOR, '/', $path ) ) );
		return OPENBUILDER_URL . 'templates/library/' . rawurlencode( $slug ) . '/' . implode( '/', $segments );
	}

	/**
	 * Bundled template folder.
	 *
	 * @return string
	 */
	private function templates_path() {
		return OPENBUILDER_PATH . 'templates/library/';
	}
}
