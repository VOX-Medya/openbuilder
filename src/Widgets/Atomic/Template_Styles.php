<?php
/**
 * Atomic styles of templates placed inside a page.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

use Elementor\Modules\AtomicWidgets\Styles\CacheValidity\Cache_Validity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When a page renders, the templates it embeds (template widget, loop item
 * templates, `[elementor-template]` shortcodes) are announced as rendered too,
 * so Elementor enqueues their atomic style files.
 */
class Template_Styles {

	/**
	 * Cache root; same key as before, so cached lists stay valid.
	 */
	const CACHE_ROOT = 'template-styles-related-posts';

	const SHORTCODE = 'elementor-template';

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( ! class_exists( Cache_Validity::class ) || ! class_exists( '\Elementor\Modules\AtomicWidgets\Utils\Utils' ) ) {
			return;
		}

		add_action( 'elementor/post/render', array( $this, 'on_post_render' ) );
		add_filter( 'pre_do_shortcode_tag', array( $this, 'on_shortcode' ), 10, 3 );
		add_action( 'elementor/shortcode/render', array( $this, 'on_shortcode_action' ), 10, 2 );
		add_action(
			'elementor/document/after_save',
			function ( $document ) {
				$this->invalidate( array( $document->get_main_post()->ID ) );
			},
			20
		);
		add_action(
			'elementor/core/files/clear_cache',
			function () {
				$this->invalidate();
			}
		);
		if ( version_compare( ELEMENTOR_VERSION, '4.2', '>=' ) ) {
			add_filter( 'elementor/document/related_posts', array( $this, 'related_posts' ), 10, 2 );
		}
	}

	/**
	 * Announces the templates of a rendered post.
	 *
	 * @param int $post_id Post id.
	 */
	public function on_post_render( $post_id ) {
		try {
			$this->announce( $this->template_ids( $post_id ) );
		} catch ( \Throwable $e ) {
			unset( $e ); // A broken document must not break the page.
		}
	}

	/**
	 * Announces a template rendered from a shortcode in ordinary content.
	 *
	 * @param mixed  $return Short-circuit value (passed through).
	 * @param string $tag    Shortcode tag.
	 * @param array  $attr   Attributes.
	 * @return mixed
	 */
	public function on_shortcode( $return, $tag, $attr ) {
		$this->on_shortcode_action( $tag, (array) $attr );
		return $return;
	}

	/**
	 * Same, for plugins that fire the shortcode render action.
	 *
	 * @param string $tag  Shortcode tag.
	 * @param array  $attr Attributes.
	 */
	public function on_shortcode_action( $tag, $attr ) {
		if ( self::SHORTCODE === $tag && ! empty( $attr['id'] ) && is_numeric( $attr['id'] ) ) {
			$this->announce( array( (int) $attr['id'] ) );
		}
	}

	/**
	 * Adds embedded templates to a document's related posts.
	 *
	 * @param array $related Related post ids.
	 * @param int   $post_id Post id.
	 * @return array
	 */
	public function related_posts( $related, $post_id ) {
		try {
			return array_values( array_unique( array_merge( (array) $related, $this->template_ids( $post_id ) ) ) );
		} catch ( \Throwable $e ) {
			return $related;
		}
	}

	/**
	 * Template ids of a post, cached.
	 *
	 * @param int $post_id Post id.
	 * @return int[]
	 */
	private function template_ids( $post_id ) {
		$cache = new Cache_Validity();
		$keys  = array( self::CACHE_ROOT, $post_id );
		if ( $cache->is_valid( $keys ) ) {
			$ids = $cache->get_meta( $keys );
			return is_array( $ids ) ? $ids : array();
		}

		$ids = array();
		\Elementor\Modules\AtomicWidgets\Utils\Utils::traverse_post_elements(
			(string) $post_id,
			function ( $element ) use ( &$ids ) {
				$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
				$ids      = array_merge( $ids, $this->ids_in_settings( $settings ) );
			}
		);
		$ids = array_values( array_unique( $ids ) );

		$cache->validate( $keys, $ids );
		return $ids;
	}

	/**
	 * Template ids referenced by element settings.
	 *
	 * @param array $settings Settings.
	 * @return int[]
	 */
	private function ids_in_settings( array $settings ) {
		$ids = array();
		foreach ( array( 'template_id', 'additional_template_select' ) as $key ) {
			if ( ! empty( $settings[ $key ] ) && is_numeric( $settings[ $key ] ) ) {
				$ids[] = $settings[ $key ];
			}
		}
		if ( ! empty( $settings['alternate_templates'] ) && is_array( $settings['alternate_templates'] ) ) {
			foreach ( $settings['alternate_templates'] as $item ) {
				if ( ! empty( $item['template_id'] ) && is_numeric( $item['template_id'] ) ) {
					$ids[] = $item['template_id'];
				}
			}
		}
		$ids = array_merge( $ids, $this->ids_in_shortcodes( $settings ) );
		return array_map( 'intval', $ids );
	}

	/**
	 * Template ids of `[elementor-template id="…"]` shortcodes in setting values.
	 *
	 * @param array $values Values.
	 * @return int[]
	 */
	private function ids_in_shortcodes( array $values ) {
		$ids = array();
		foreach ( $values as $value ) {
			if ( is_array( $value ) ) {
				$ids = array_merge( $ids, $this->ids_in_shortcodes( $value ) );
				continue;
			}
			if ( ! is_string( $value ) || false === strpos( $value, '[' . self::SHORTCODE ) ) {
				continue;
			}
			if ( preg_match_all( '/\[' . preg_quote( self::SHORTCODE, '/' ) . '\b[^\]]*\]/', $value, $found ) ) {
				foreach ( $found[0] as $shortcode ) {
					if ( preg_match( '/\bid=["\']?(\d+)["\']?/i', $shortcode, $id ) ) {
						$ids[] = (int) $id[1];
					}
				}
			}
		}
		return $ids;
	}

	/**
	 * Fires the render action for each template, which also walks nested templates.
	 *
	 * @param array $ids Post ids.
	 */
	private function announce( array $ids ) {
		foreach ( $ids as $id ) {
			if ( ! is_numeric( $id ) || (int) $id <= 0 || isset( $this->announced[ (int) $id ] ) ) {
				continue;
			}
			// Once per request, which also stops templates that embed each other.
			$this->announced[ (int) $id ] = true;
			do_action( 'elementor/post/render', (int) $id );
		}
	}

	/**
	 * Templates already announced in this request.
	 *
	 * @var array<int, bool>
	 */
	private $announced = array();

	/**
	 * Drops cached lists.
	 *
	 * @param int[]|null $post_ids Posts, or null for all.
	 */
	private function invalidate( $post_ids = null ) {
		$cache = new Cache_Validity();
		if ( empty( $post_ids ) ) {
			$cache->invalidate( array( self::CACHE_ROOT ) );
			return;
		}
		foreach ( $post_ids as $post_id ) {
			$cache->invalidate( array( self::CACHE_ROOT, $post_id ) );
		}
	}
}
