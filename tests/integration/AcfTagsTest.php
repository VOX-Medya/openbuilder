<?php
/**
 * ACF tags against real SCF fields and source contexts.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Tags\Acf\Integration;
use PHPUnit\Framework\TestCase;

class AcfTagsTest extends TestCase {
	private $post_id;
	private $user_id;
	private $second_user_id;
	private $attachment_id;
	private $url;
	private $fields = array();
	private $globals = array();

	protected function setUp(): void {
		if ( '8082' !== getenv( 'OB_SITE_PORT' ) || ! function_exists( 'acf_add_local_field_group' ) ) {
			$this->markTestSkipped( 'SCF test site 8082 is required.' );
		}
		foreach ( array( 'wp_query', 'wp_the_query', 'post' ) as $name ) {
			$this->globals[ $name ] = $GLOBALS[ $name ] ?? null;
		}
		$this->user_id = wp_insert_user( array( 'user_login' => 'ob_acf_' . wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'display_name' => 'ACF Fixture Author' ) );
		$this->assertIsInt( $this->user_id );
		$this->second_user_id = wp_insert_user( array( 'user_login' => 'ob_acf_' . wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'display_name' => 'Second Fixture Author' ) );
		$this->post_id = wp_insert_post( array( 'post_title' => 'OB ACF fixture', 'post_status' => 'publish', 'post_author' => $this->user_id ) );
		$this->attachment_id = wp_insert_attachment( array( 'post_title' => 'OB ACF fixture image', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg' ), false, $this->post_id );
		$file = 'ob-acf-fixtures/' . $this->attachment_id . '.jpg';
		update_attached_file( $this->attachment_id, $file );
		wp_update_attachment_metadata( $this->attachment_id, array( 'width' => 20, 'height' => 20, 'file' => $file, 'sizes' => array() ) );
		$this->url = wp_get_attachment_url( $this->attachment_id );
		$definitions = array(
			'select_many' => array( 'select', 'array', 'multiple' => 1 ),
			'select_one' => array( 'select', 'array' ),
			'checkbox' => array( 'checkbox', 'array' ),
			'radio' => array( 'radio', 'array' ),
			'map' => array( 'google_map', '' ),
			'embed' => array( 'oembed', '' ),
			'range' => array( 'range', '' ),
		);
		foreach ( array( 'array', 'url', 'id' ) as $format ) {
			foreach ( array( 'gallery', 'image', 'file' ) as $type ) {
				$definitions[ $type . '_' . $format ] = array( $type, $format, 'preview_size' => 'full' );
			}
		}
		foreach ( array( 'value', 'label', 'array' ) as $format ) {
			$definitions[ 'button_' . $format ] = array( 'button_group', $format );
		}
		foreach ( array( 'array', 'url' ) as $format ) {
			$definitions[ 'link_' . $format ] = array( 'link', $format );
		}
		foreach ( array( 'array', 'object', 'id' ) as $format ) {
			$definitions[ 'user_' . $format ] = array( 'user', $format );
			$definitions[ 'users_' . $format ] = array( 'user', $format, 'multiple' => 1 );
		}
		foreach ( array( 'array', 'string' ) as $format ) {
			$definitions[ 'icon_' . $format ] = array( 'icon_picker', $format, 'tabs' => array( 'media_library', 'dashicons', 'url' ) );
		}
		foreach ( $definitions as $name => $definition ) {
			$type = $definition[0];
			$format = $definition[1];
			unset( $definition[0], $definition[1] );
			$this->fields[] = array_merge( array( 'key' => 'field_ob_acf_test_' . $name, 'name' => 'ob_acf_test_' . $name, 'label' => $name, 'type' => $type, 'return_format' => $format, 'choices' => array( 'a' => 'Alpha', 'b' => 'Beta' ) ), $definition );
		}
		$this->fields[] = array( 'key' => 'field_ob_acf_test_group', 'name' => 'ob_acf_test_group', 'label' => 'Fixture group', 'type' => 'group', 'sub_fields' => array(
			array( 'key' => 'field_ob_acf_test_child', 'name' => 'caption', 'label' => 'Caption', 'type' => 'text' ),
			array( 'key' => 'field_ob_acf_test_child_map', 'name' => 'map', 'label' => 'Map', 'type' => 'google_map' ),
			array( 'key' => 'field_ob_acf_test_nested', 'name' => 'nested', 'label' => 'Nested', 'type' => 'group', 'sub_fields' => array(
				array( 'key' => 'field_ob_acf_test_leaf', 'name' => 'link', 'label' => 'Link', 'type' => 'link', 'return_format' => 'array' ),
			) ),
			array( 'key' => 'field_ob_acf_test_rows', 'name' => 'rows', 'label' => 'Rows', 'type' => 'repeater', 'sub_fields' => array(
				array( 'key' => 'field_ob_acf_test_row', 'name' => 'row', 'label' => 'Row', 'type' => 'text' ),
			) ),
		) );
		acf_add_local_field_group( array( 'key' => 'group_ob_acf_tag_tests', 'title' => 'OB ACF tests', 'fields' => $this->fields, 'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ) ) );
		$this->query( array( 'p' => $this->post_id ) );
	}

	protected function tearDown(): void {
		if ( ! $this->post_id ) {
			return;
		}
		foreach ( $this->fields as $field ) {
			delete_field( $field['key'], 'options' );
			delete_field( $field['key'], 'user_' . $this->user_id );
		}
		// Group child option metadata is stored separately from the parent.
		foreach ( array( 'caption', 'map', 'nested_link', 'rows' ) as $name ) {
			delete_option( 'options_ob_acf_test_group_' . $name );
			delete_option( '_options_ob_acf_test_group_' . $name );
		}
		acf_remove_local_field_group( 'group_ob_acf_tag_tests' );
		$this->remove_fields( $this->fields );
		// The attachment has metadata only; no user upload or fixture file is deleted.
		delete_post_meta( $this->attachment_id, '_wp_attached_file' );
		delete_post_meta( $this->attachment_id, '_wp_attachment_metadata' );
		wp_delete_attachment( $this->attachment_id, true );
		wp_delete_post( $this->post_id, true );
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		wp_delete_user( $this->user_id );
		wp_delete_user( $this->second_user_id );
		foreach ( $this->globals as $name => $value ) {
			$GLOBALS[ $name ] = $value;
		}
		wp_reset_postdata();
	}

	private function remove_fields( array $fields ) {
		foreach ( $fields as $field ) {
			$this->remove_fields( $field['sub_fields'] ?? array() );
			acf_remove_local_field( $field['key'] );
			acf_get_store( 'fields' )->remove( $field['key'] );
		}
	}

	private function query( array $args ) {
		$GLOBALS['wp_query'] = new WP_Query( $args );
		$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
		if ( $GLOBALS['wp_query']->have_posts() ) {
			$GLOBALS['wp_query']->the_post();
		}
		$GLOBALS['wp_query']->get_queried_object();
	}

	private function save( $name, $value, $source = null ) {
		update_field( 'field_ob_acf_test_' . $name, $value, $source ?? $this->post_id );
	}

	private function tag( $tag, $name, $options = false ) {
		$key = $options ? 'options:ob_acf_test_' . $name : 'field_ob_acf_test_' . $name . ':ob_acf_test_' . $name;
		return $this->value( $tag, $key );
	}

	private function value( $tag, $key ) {
		$warnings = array();
		set_error_handler( static function ( $level, $message ) use ( &$warnings ) {
			if ( error_reporting() & $level ) {
				$warnings[] = $message;
			}
			return true;
		} );
		try {
			$value = Elementor\Plugin::$instance->dynamic_tags->create_tag( 'ob-acf-test', $tag, array( 'key' => $key ) )->get_content();
		} finally {
			restore_error_handler();
		}
		$this->assertSame( array(), $warnings, 'ACF tags must render without PHP warnings.' );
		return $value;
	}

	public function test_choice_arrays_print_labels() {
		foreach ( array( 'select_many', 'checkbox' ) as $name ) {
			$this->save( $name, array( 'a', 'b' ) );
			$this->assertSame( 'Alpha, Beta', $this->tag( 'acf-text', $name ) );
		}
		foreach ( array( 'select_one', 'radio' ) as $name ) {
			$this->save( $name, 'a' );
			$this->assertSame( 'Alpha', $this->tag( 'acf-text', $name ) );
		}
	}

	public function test_gallery_formats_resolve_and_skip_unknown_items() {
		foreach ( array( 'array', 'url', 'id' ) as $format ) {
			$name = 'gallery_' . $format;
			$this->save( $name, array( $this->attachment_id ) );
			$expected = array( 'id' => $this->attachment_id );
			if ( 'array' !== $format ) {
				$expected['url'] = $this->url;
			}
			$this->assertSame( array( $expected ), $this->tag( 'acf-gallery', $name ) );
			$invalid = static function () use ( $format ) { return array( 'id' === $format ? 999999999 : 'https://example.invalid/missing.jpg', null, array() ); };
			add_filter( 'acf/format_value/key=field_ob_acf_test_' . $name, $invalid, 99 );
			acf_flush_value_cache( $this->post_id, 'ob_acf_test_' . $name );
			try {
				$this->assertSame( array(), $this->tag( 'acf-gallery', $name ) );
			} finally {
				remove_filter( 'acf/format_value/key=field_ob_acf_test_' . $name, $invalid, 99 );
				acf_flush_value_cache( $this->post_id, 'ob_acf_test_' . $name );
			}
		}
	}

	public function test_media_formats_and_files_without_image_previews() {
		foreach ( array( 'image', 'file' ) as $type ) {
			$this->assertSame( array( 'id' => false, 'url' => null ), $this->tag( 'acf-' . $type, $type . '_id' ), 'Preserve Pro output for an empty ID field.' );
		}
		foreach ( array( 'array', 'url', 'id' ) as $format ) {
			foreach ( array( 'image', 'file' ) as $type ) {
				$name = $type . '_' . $format;
				$this->save( $name, $this->attachment_id );
				$this->assertSame( array( 'id' => 'url' === $format ? 0 : $this->attachment_id, 'url' => $this->url ), $this->tag( 'acf-' . $type, $name ) );
				$this->assertSame( $this->url, $this->tag( 'acf-url', $name ) );
			}
		}
		wp_update_post( array( 'ID' => $this->attachment_id, 'post_mime_type' => 'application/pdf' ) );
		$this->assertSame( $this->url, $this->tag( 'acf-file', 'file_id' )['url'] );
	}

	public function test_maps_and_oembed_read_user_and_options_contexts() {
		foreach ( array( 'user', 'options', 'suboptions' ) as $context ) {
			$source = 'user' === $context ? 'user_' . $this->user_id : 'options';
			$this->query( 'user' === $context ? array( 'author' => $this->user_id ) : array( 'p' => $this->post_id ) );
			$this->save( 'map', array( 'address' => 'Fixture Square', 'lat' => 41, 'lng' => 29 ), $source );
			$this->save( 'embed', 'https://example.invalid/video', $source );
			$options = 'user' !== $context;
			$this->assertSame( 'Fixture Square', $this->tag( 'acf-text', 'map', $options ) );
			$this->assertSame( 'https://example.invalid/video', $this->tag( 'acf-text', 'embed', $options ) );
			$this->assertSame( 'https://example.invalid/video', $this->tag( 'acf-url', 'embed', $options ) );
		}
	}

	public function test_additional_text_and_url_types() {
		$this->save( 'range', 42 );
		$this->assertSame( '42', $this->tag( 'acf-text', 'range' ) );
		foreach ( array( 'value' => 'a', 'label' => 'Alpha', 'array' => 'Alpha' ) as $format => $expected ) {
			$this->save( 'button_' . $format, 'a' );
			$this->assertSame( $expected, $this->tag( 'acf-text', 'button_' . $format ) );
		}
		foreach ( array( 'array', 'url' ) as $format ) {
			$name = 'link_' . $format;
			$this->save( $name, array( 'title' => 'Fixture link', 'url' => 'https://example.invalid/link', 'target' => '' ) );
			$this->assertSame( 'array' === $format ? 'Fixture link' : 'https://example.invalid/link', $this->tag( 'acf-text', $name ) );
			$this->assertSame( 'https://example.invalid/link', $this->tag( 'acf-url', $name ) );
			$this->save( $name, array( 'title' => '', 'url' => 'https://example.invalid/link', 'target' => '' ) );
			$this->assertSame( 'https://example.invalid/link', $this->tag( 'acf-text', $name ) );
		}
		foreach ( array( 'array', 'object', 'id' ) as $format ) {
			foreach ( array( 'user_', 'users_' ) as $prefix ) {
				$name = $prefix . $format;
				$this->save( $name, 'user_' === $prefix ? $this->user_id : array( $this->user_id, $this->second_user_id ) );
				$this->assertSame( 'user_' === $prefix ? 'ACF Fixture Author' : 'ACF Fixture Author, Second Fixture Author', $this->tag( 'acf-text', $name ) );
				$this->assertSame( 'user_' === $prefix ? get_author_posts_url( $this->user_id ) : '', $this->tag( 'acf-url', $name ) );
			}
		}
	}

	public function test_icons_only_offer_media_as_images() {
		foreach ( array( 'array', 'string' ) as $format ) {
			$name = 'icon_' . $format;
			foreach ( array( 'dashicons' => 'dashicons-calendar', 'url' => 'https://example.invalid/icon.svg', 'media_library' => $this->attachment_id ) as $type => $value ) {
				$this->save( $name, array( 'type' => $type, 'value' => $value ) );
				$this->assertSame( (string) $value, $this->tag( 'acf-text', $name ) );
				$this->assertSame( 'media_library' === $type ? array( 'id' => $this->attachment_id, 'url' => $this->url ) : array( 'id' => '', 'url' => '' ), $this->tag( 'acf-image', $name ) );
			}
		}
	}

	public function test_picker_and_group_children_use_parent_values() {
		foreach ( array( false, true ) as $options ) {
			$source = $options ? 'options' : $this->post_id;
			$this->save( 'group', array( 'caption' => 'Group caption', 'map' => array( 'address' => 'Group Square', 'lat' => 41, 'lng' => 29 ), 'nested' => array( 'link' => array( 'title' => 'Nested link', 'url' => 'https://example.invalid/nested' ) ) ), $source );
			$prefix = ( $options ? 'options:' : '' ) . 'field_ob_acf_test_group:';
			$this->assertSame( 'Group caption', $this->value( 'acf-text', $prefix . 'field_ob_acf_test_child' ) );
			$this->assertSame( 'Group Square', $this->value( 'acf-text', $prefix . 'field_ob_acf_test_child_map' ) );
			$this->assertSame( 'https://example.invalid/nested', $this->value( 'acf-url', $prefix . 'field_ob_acf_test_nested:field_ob_acf_test_leaf' ) );
		}
		$groups = Integration::field_groups( array( 'text', 'link' ) );
		$options = array();
		foreach ( $groups as $group ) {
			$options += $group['options'];
		}
		$this->assertArrayHasKey( 'field_ob_acf_test_group:field_ob_acf_test_child', $options );
		$this->assertArrayHasKey( 'field_ob_acf_test_group:field_ob_acf_test_nested:field_ob_acf_test_leaf', $options );
		$this->assertArrayNotHasKey( 'field_ob_acf_test_group:field_ob_acf_test_rows:field_ob_acf_test_row', $options );
		foreach ( array( 'acf-text' => array( 'range', 'button_group', 'link', 'user', 'icon_picker' ), 'acf-url' => array( 'link', 'user', 'oembed' ), 'acf-image' => array( 'icon_picker' ) ) as $name => $types ) {
			$tag = Elementor\Plugin::$instance->dynamic_tags->create_tag( 'ob-acf-picker', $name, array() );
			foreach ( $types as $type ) {
				$this->assertContains( $type, $tag->get_supported_fields() );
			}
		}
	}
}
