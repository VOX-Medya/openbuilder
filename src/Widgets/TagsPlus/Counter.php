<?php
/**
 * Dynamic tag: Counter (Plus).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A count with a prefix and suffix: posts of a type, terms of a taxonomy,
 * users, or WooCommerce products (when WooCommerce is active).
 */
class Counter extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Transient that keeps the user count.
	 *
	 * @var string
	 */
	const USER_COUNT_TRANSIENT = 'openbuilder_user_count';

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-counter';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Counter (Plus)', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'source';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_settings_required() {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$sources = array(
			'posts' => __( 'Published Posts', 'openbuilder' ),
			'terms' => __( 'Terms', 'openbuilder' ),
			'users' => __( 'Users', 'openbuilder' ),
		);
		// The product count only exists with WooCommerce.
		if ( class_exists( 'WooCommerce' ) ) {
			$sources['products'] = __( 'Products (WooCommerce)', 'openbuilder' );
		}

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Count', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'posts',
				'options' => $sources,
			)
		);

		$this->add_control(
			'post_type',
			array(
				'label'     => __( 'Post Type', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => Module::post_type_options(),
				'default'   => 'post',
				'condition' => array( 'source' => 'posts' ),
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => Module::taxonomy_options(),
				'default'   => 'category',
				'condition' => array( 'source' => 'terms' ),
			)
		);

		$this->add_control(
			'prefix',
			array(
				'label' => __( 'Prefix', 'openbuilder' ),
				'ai'    => array( 'active' => false ),
			)
		);

		$this->add_control(
			'suffix',
			array(
				'label' => __( 'Suffix', 'openbuilder' ),
				'ai'    => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$count = $this->count();
		if ( null === $count ) {
			return;
		}

		echo esc_html( (string) $this->get_settings( 'prefix' ) . $count . (string) $this->get_settings( 'suffix' ) );
	}

	/**
	 * The count, or null when the source is unavailable.
	 *
	 * @return int|null
	 */
	private function count() {
		switch ( $this->get_settings( 'source' ) ) {
			case 'posts':
				return $this->published_count( $this->get_settings( 'post_type' ) );
			case 'terms':
				return $this->term_count( $this->get_settings( 'taxonomy' ) );
			case 'users':
				return $this->user_count();
			case 'products':
				return class_exists( 'WooCommerce' ) ? $this->published_count( 'product' ) : null;
		}

		return null;
	}

	/**
	 * Users of the site. count_users() reads the whole user table, so the result
	 * is kept for ten minutes.
	 *
	 * @return int|null
	 */
	private function user_count() {
		$cached = get_transient( self::USER_COUNT_TRANSIENT );
		if ( false !== $cached ) {
			return (int) $cached;
		}

		$counts = count_users();
		if ( ! isset( $counts['total_users'] ) ) {
			return null;
		}

		$total = (int) $counts['total_users'];
		set_transient( self::USER_COUNT_TRANSIENT, $total, 10 * MINUTE_IN_SECONDS );

		return $total;
	}

	/**
	 * Published posts of a post type.
	 *
	 * @param string $post_type Post type name.
	 * @return int
	 */
	private function published_count( $post_type ) {
		if ( empty( $post_type ) || ! post_type_exists( $post_type ) ) {
			return 0;
		}

		$counts = wp_count_posts( $post_type );
		return isset( $counts->publish ) ? (int) $counts->publish : 0;
	}

	/**
	 * Terms of a taxonomy, including empty ones.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return int
	 */
	private function term_count( $taxonomy ) {
		if ( empty( $taxonomy ) || ! taxonomy_exists( $taxonomy ) ) {
			return 0;
		}

		$count = wp_count_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		return is_wp_error( $count ) ? 0 : (int) $count;
	}
}
