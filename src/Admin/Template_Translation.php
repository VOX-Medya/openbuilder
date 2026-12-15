<?php
/**
 * "+" next to a missing language on the Theme Builder: makes that language's version
 * of a template and opens it in Elementor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates template translations for WPML and Polylang.
 */
final class Template_Translation {

	const ACTION = 'openbuilder_translate_template';

	/**
	 * Meta that belongs to the original only. Display conditions stay on the original:
	 * WPML and Polylang swap in the right language version when the page is built.
	 *
	 * @var string[]
	 */
	const SKIP_META = array( '_edit_lock', '_edit_last', '_elementor_conditions', '_elementor_css', '_wp_old_slug', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug' );

	/**
	 * Hooks the handler.
	 */
	public static function register() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * Nonce-checked link that creates the version of a template in a language.
	 *
	 * @param int    $post_id Template ID.
	 * @param string $lang    Language code.
	 * @return string
	 */
	public static function url( $post_id, $lang ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'post'   => (int) $post_id,
					'to'     => $lang, // Not "lang": WPML and Polylang would switch the admin language.
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION . '_' . (int) $post_id . '_' . $lang
		);
	}

	/**
	 * Whether the current user may create translations of a template.
	 *
	 * @param int $post_id Template ID.
	 * @return bool
	 */
	public static function can( $post_id ) {
		$type = get_post_type_object( 'elementor_library' );
		return $type && current_user_can( 'edit_post', $post_id ) && current_user_can( $type->cap->create_posts );
	}

	/**
	 * Creates the translation and opens it in Elementor.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- check_admin_referer() below, once the arguments are known.
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$to = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		// phpcs:enable
		check_admin_referer( self::ACTION . '_' . $id . '_' . $to );

		$source = get_post( $id );
		if ( ! $source || 'elementor_library' !== $source->post_type || ! self::can( $id ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'openbuilder' ), 403 );
		}
		$ctx       = new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
		$languages = $ctx->languages();
		$from      = $ctx->post_language( $id );
		if ( ! isset( $languages[ $to ] ) || '' === $from || $from === $to ) {
			wp_die( esc_html__( 'This language cannot be used here.', 'openbuilder' ), 400 );
		}
		$existing = $ctx->translations( $id );
		if ( isset( $existing[ $to ] ) ) {
			wp_safe_redirect( $ctx->edit_url( $existing[ $to ] ) );
			exit;
		}

		$new_id = self::copy( $source, $languages[ $to ]['label'] );
		if ( ! $new_id ) {
			wp_die( esc_html__( 'The translation could not be created.', 'openbuilder' ), 500 );
		}
		self::link( $id, $new_id, $from, $to );
		wp_safe_redirect( $ctx->edit_url( $new_id ) );
		exit;
	}

	/**
	 * Copies a template as a draft: content, Elementor data and settings, template type and categories.
	 *
	 * @param \WP_Post $source Original.
	 * @param string   $label  Short language label for the title.
	 * @return int New ID, 0 on failure.
	 */
	public static function copy( $source, $label ) {
		$new_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'elementor_library',
					'post_status'  => 'draft',
					'post_title'   => $source->post_title . ' (' . $label . ')',
					'post_content' => $source->post_content,
					'post_excerpt' => $source->post_excerpt,
					'post_author'  => get_current_user_id(),
				)
			),
			true
		);
		if ( is_wp_error( $new_id ) || ! $new_id ) {
			return 0;
		}
		foreach ( get_post_meta( $source->ID ) as $key => $values ) {
			if ( in_array( $key, self::SKIP_META, true ) ) {
				continue;
			}
			delete_post_meta( $new_id, $key );
			foreach ( $values as $value ) {
				// Slashed, because add_post_meta() unslashes and _elementor_data is JSON with backslashes.
				add_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
		foreach ( array( 'elementor_library_type', 'elementor_library_category' ) as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				$terms = wp_get_object_terms( $source->ID, $taxonomy, array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $terms ) && $terms ) {
					wp_set_object_terms( $new_id, array_map( 'intval', $terms ), $taxonomy );
				}
			}
		}
		return (int) $new_id;
	}

	/**
	 * Records the copy as the original's translation in WPML or Polylang.
	 *
	 * @param int    $source_id Original.
	 * @param int    $new_id    Copy.
	 * @param string $from      Original's language.
	 * @param string $to        Copy's language.
	 */
	public static function link( $source_id, $new_id, $from, $to ) {
		$trid = apply_filters( 'wpml_element_trid', null, $source_id, 'post_elementor_library' );
		if ( $trid ) {
			do_action(
				'wpml_set_element_language_details',
				array(
					'element_id'           => $new_id,
					'element_type'         => 'post_elementor_library',
					'trid'                 => $trid,
					'language_code'        => $to,
					'source_language_code' => $from,
				)
			);
			return;
		}
		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_save_post_translations' ) ) {
			pll_set_post_language( $new_id, $to );
			$group          = function_exists( 'pll_get_post_translations' ) ? (array) pll_get_post_translations( $source_id ) : array();
			$group[ $from ] = $source_id;
			$group[ $to ]   = $new_id;
			pll_save_post_translations( $group );
		}
	}
}
