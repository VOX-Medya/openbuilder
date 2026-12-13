<?php
/**
 * Prints floating elements (contact buttons and floating bars documents)
 * on the pages their display conditions match.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor prints floating elements set for the entire site on its own.
 * Sites built with the premium add-on also used full display conditions
 * (include/exclude by page, post type, archive...). This class takes over
 * the footer printing and honours all of them, using the theme builder's
 * condition classes.
 */
class Boot {

	const CPT      = 'e-floating-buttons';
	const LOCATION = 'floating_buttons';

	/**
	 * Whether a floating element is being printed (for the wrapper class).
	 *
	 * @var bool
	 */
	private $printing = false;

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		add_action( 'wp', array( $this, 'take_over_footer' ) );
		add_filter( 'elementor/document/wrapper_attributes', array( $this, 'wrapper_attributes' ), 10, 2 );
	}

	/**
	 * Replaces Elementor's entire-site-only printer with ours.
	 */
	public function take_over_footer() {
		if ( is_admin() || ! class_exists( '\OpenBuilder\ThemeBuilder\Module' ) || ! ( new \OpenBuilder\Modules() )->is_active( 'theme-builder' ) ) {
			return; // Elementor's own printer (entire site only) stays in charge.
		}
		$this->remove_core_printer();
		add_action( 'wp_footer', array( $this, 'print_floating_elements' ) );
	}

	/**
	 * Removes Elementor's own footer callback for floating elements.
	 */
	private function remove_core_printer() {
		global $wp_filter;

		if ( empty( $wp_filter['wp_footer'] ) ) {
			return;
		}

		foreach ( $wp_filter['wp_footer']->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( ! $callback['function'] instanceof \Closure ) {
					continue;
				}
				$owner = ( new \ReflectionFunction( $callback['function'] ) )->getClosureThis();
				if ( $owner instanceof \Elementor\Modules\FloatingButtons\Module ) {
					remove_action( 'wp_footer', $callback['function'], $priority );
				}
			}
		}
	}

	/**
	 * Prints every published floating element whose conditions match.
	 */
	public function print_floating_elements() {
		$elementor = \Elementor\Plugin::$instance;

		if ( $elementor->preview->is_preview_mode() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$preview_id = isset( $_GET['elementor-preview'] ) ? absint( $_GET['elementor-preview'] ) : 0;
			$previewed  = $preview_id ? $elementor->documents->get( $preview_id ) : null;
			if ( $previewed && 'floating-buttons' === $previewed->get_name() ) {
				return;
			}
		}

		$ids = get_posts(
			array(
				'post_type'        => self::CPT,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'fields'           => 'ids',
				'orderby'          => 'date',
				'order'            => 'ASC',
				'meta_key'         => '_elementor_conditions', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_compare'     => 'EXISTS',
				'suppress_filters' => false,
			)
		);

		foreach ( $ids as $post_id ) {
			if ( get_the_ID() === $post_id || $this->is_preview_of( $post_id ) ) {
				continue;
			}
			if ( ! $this->matches( (array) get_post_meta( $post_id, '_elementor_conditions', true ) ) ) {
				continue;
			}
			$document = $elementor->documents->get( $post_id );
			if ( ! $document ) {
				continue;
			}
			$this->printing = true;
			$document->print_content();
			$this->printing = false;
		}
	}

	/**
	 * Whether this request previews the given floating element.
	 *
	 * @param int $post_id Floating element ID.
	 * @return bool
	 */
	private function is_preview_of( $post_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$preview    = isset( $_GET['preview'] ) ? sanitize_key( wp_unslash( $_GET['preview'] ) ) : '';
		$preview_id = isset( $_GET['preview_id'] ) ? absint( $_GET['preview_id'] ) : 0;
		// phpcs:enable
		return 'true' === $preview && $preview_id === (int) $post_id;
	}

	/**
	 * Whether a list of condition strings matches the current request: at
	 * least one include passes and no exclude does.
	 *
	 * @param string[] $conditions Conditions such as include/singular/page/12.
	 * @return bool
	 */
	private function matches( array $conditions ) {
		$manager  = \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager();
		$included = false;

		foreach ( array_filter( $conditions ) as $condition ) {
			$parsed   = $manager->parse_condition( $condition );
			$instance = $manager->get_condition( $parsed['name'] );
			if ( ! $instance || ! $instance->check( array() ) ) {
				continue;
			}
			if ( $parsed['sub_name'] ) {
				$sub = $manager->get_condition( $parsed['sub_name'] );
				if ( ! $sub || ! $sub->check( array( 'id' => $parsed['sub_id'] ) ) ) {
					continue;
				}
			}
			if ( 'exclude' === $parsed['type'] ) {
				return false;
			}
			$included = true;
		}

		return $included;
	}

	/**
	 * Adds the location class to floating elements printed by this class.
	 *
	 * @param array                          $attributes Wrapper attributes.
	 * @param \Elementor\Core\Base\Document $document   Document.
	 * @return array
	 */
	public function wrapper_attributes( $attributes, $document ) {
		if ( $this->printing && 'floating-buttons' === $document->get_name() ) {
			$attributes['class'] = ( isset( $attributes['class'] ) ? $attributes['class'] . ' ' : '' ) . 'elementor-location-' . self::LOCATION;
		}
		return $attributes;
	}
}
