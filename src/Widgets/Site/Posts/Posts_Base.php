<?php
/**
 * Shared base of the post listing widgets (posts, archive posts).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pagination controls, page links and the load more button. The listing
 * itself is printed by the active skin.
 */
abstract class Posts_Base extends Widget_Base {

	use Load_More_Button;

	const LOAD_ON_CLICK = 'load_more_on_click';
	const INFINITE      = 'load_more_infinite_scroll';

	/**
	 * Query of the current render.
	 *
	 * @var \WP_Query|null
	 */
	protected $query = null;

	/**
	 * Skins print everything; there is no JS template.
	 *
	 * @var bool
	 */
	protected $_has_template_content = false; // phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-post-list';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'imagesloaded', 'ob-site-posts' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-posts' );
	}

	/**
	 * Query of the current render.
	 *
	 * @return \WP_Query|null
	 */
	public function get_query() {
		return $this->query;
	}

	/**
	 * Runs the listing query.
	 */
	abstract public function query_posts();

	/**
	 * Skins render the listing.
	 */
	public function render() {}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * Layout section; skins add their controls to it.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Pagination types.
	 *
	 * @return array
	 */
	protected function pagination_type_choices() {
		return array(
			''                      => __( 'None', 'openbuilder' ),
			'numbers'               => __( 'Numbers', 'openbuilder' ),
			'prev_next'             => __( 'Previous/Next', 'openbuilder' ),
			'numbers_and_prev_next' => __( 'Numbers + Previous/Next', 'openbuilder' ),
			self::LOAD_ON_CLICK     => __( 'Load on Click', 'openbuilder' ),
			self::INFINITE          => __( 'Infinite Scroll', 'openbuilder' ),
		);
	}

	/**
	 * Pagination content and style sections.
	 */
	protected function register_pagination_section_controls() {
		$this->start_controls_section(
			'section_pagination',
			array(
				'label'     => __( 'Pagination', 'openbuilder' ),
				// Skins of the loop builder have no pagination.
				'condition' => array( '_skin!' => array( 'post_taxonomy', 'product_taxonomy' ) ),
			)
		);

		$ajax      = array( self::LOAD_ON_CLICK, self::INFINITE );
		$links     = array( 'numbers', 'numbers_and_prev_next', 'prev_next' );
		$no_links  = array( 'pagination_type!' => array( self::LOAD_ON_CLICK, self::INFINITE, '' ) );
		$prev_next = array( 'pagination_type' => array( 'prev_next', 'numbers_and_prev_next' ) );
		$is_ajax   = array( 'pagination_type' => $ajax );
		$on_click  = array( 'pagination_type' => self::LOAD_ON_CLICK );

		$this->add_control(
			'pagination_type',
			array(
				'label'              => __( 'Pagination', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => '',
				'options'            => $this->pagination_type_choices(),
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'pagination_page_limit',
			array(
				'label'     => __( 'Page Limit', 'openbuilder' ),
				'default'   => '5',
				'condition' => $no_links,
			)
		);

		$this->add_control(
			'pagination_numbers_shorten',
			array(
				'label'     => __( 'Shorten', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => array( 'pagination_type' => array( 'numbers', 'numbers_and_prev_next' ) ),
			)
		);

		$this->add_control(
			'pagination_prev_label',
			array(
				'label'     => __( 'Previous Label', 'openbuilder' ),
				'dynamic'   => array( 'active' => true ),
				'default'   => __( '&laquo; Previous', 'openbuilder' ),
				'condition' => $prev_next,
			)
		);

		$this->add_control(
			'pagination_next_label',
			array(
				'label'     => __( 'Next Label', 'openbuilder' ),
				'default'   => __( 'Next &raquo;', 'openbuilder' ),
				'condition' => $prev_next,
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control(
			'pagination_align',
			array(
				'label'                => __( 'Alignment', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'              => 'center',
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => is_rtl() ? 'end' : 'start',
					'right' => is_rtl() ? 'start' : 'end',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-pagination' => 'text-align: {{VALUE}};' ),
				'condition'            => $no_links,
			)
		);

		$this->add_control(
			'pagination_individual_divider',
			array(
				'type'      => Controls_Manager::DIVIDER,
				'condition' => array( 'pagination_type' => $links ),
			)
		);

		$this->add_control(
			'pagination_individual_handle',
			array(
				'label'     => __( 'Individual Pagination', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => __( 'On', 'openbuilder' ),
				'label_off' => __( 'Off', 'openbuilder' ),
				'default'   => '',
				'condition' => array( 'pagination_type' => $links ),
			)
		);

		$this->add_control(
			'pagination_individual_handle_message',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'With several listings on one page, turn this on so each one pages on its own. The page URLs then carry a parameter per listing.', 'openbuilder' ),
				'content_classes' => 'elementor-control-field-description',
				'condition'       => array( 'pagination_type' => $links ),
			)
		);

		$this->add_control(
			'load_more_spinner',
			array(
				'label'                  => __( 'Spinner', 'openbuilder' ),
				'type'                   => Controls_Manager::ICONS,
				'fa4compatibility'       => 'icon',
				'default'                => array(
					'value'   => 'fas fa-spinner',
					'library' => 'fa-solid',
				),
				'exclude_inline_options' => array( 'svg' ),
				'recommended'            => array( 'fa-solid' => array( 'spinner', 'cog', 'sync', 'sync-alt', 'asterisk', 'circle-notch' ) ),
				'skin'                   => 'inline',
				'label_block'            => false,
				'condition'              => $is_ajax,
				'frontend_available'     => true,
			)
		);

		$this->add_control(
			'heading_load_more_button',
			array(
				'label'     => __( 'Button', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $on_click,
			)
		);

		$this->add_button_content_controls( $on_click, __( 'Load More', 'openbuilder' ) );

		$this->add_control(
			'heading_load_more_no_posts_message',
			array(
				'label'     => __( 'No More Posts Message', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $is_ajax,
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_responsive_control(
			'load_more_no_posts_message_align',
			array(
				'label'     => __( 'Alignment', 'openbuilder' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'    => array(
						'title' => __( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'   => array(
						'title' => __( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => __( 'Justified', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'selectors' => array( '{{WRAPPER}}' => '--load-more-message-alignment: {{VALUE}};' ),
				'condition' => $is_ajax,
			)
		);

		$this->add_control(
			'load_more_no_posts_message_switcher',
			array(
				'label'     => __( 'Custom Messages', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => $is_ajax,
			)
		);

		$this->add_control(
			'load_more_no_posts_custom_message',
			array(
				'label'       => __( 'No more posts message', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No more posts to show', 'openbuilder' ),
				'condition'   => $is_ajax + array( 'load_more_no_posts_message_switcher' => 'yes' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		$this->register_pagination_style_controls( $no_links );
		$this->register_load_more_style_controls( $is_ajax, $on_click );
	}

	/**
	 * Style of the page links.
	 *
	 * @param array $condition Section condition.
	 */
	private function register_pagination_style_controls( $condition ) {
		$this->start_controls_section(
			'section_pagination_style',
			array(
				'label'     => __( 'Pagination', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'pagination_typography',
				'selector' => '{{WRAPPER}} .elementor-pagination',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_SECONDARY ),
			)
		);

		$this->add_control(
			'pagination_color_heading',
			array(
				'label'     => __( 'Colors', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$states = array(
			'normal' => array( __( 'Normal', 'openbuilder' ), 'pagination_color', '{{WRAPPER}} .elementor-pagination .page-numbers:not(.dots)' ),
			'hover'  => array( __( 'Hover', 'openbuilder' ), 'pagination_hover_color', '{{WRAPPER}} .elementor-pagination a.page-numbers:hover' ),
			'active' => array( __( 'Active', 'openbuilder' ), 'pagination_active_color', '{{WRAPPER}} .elementor-pagination .page-numbers.current' ),
		);

		$this->start_controls_tabs( 'pagination_colors' );
		foreach ( $states as $state => $args ) {
			$this->start_controls_tab( 'pagination_color_' . $state, array( 'label' => $args[0] ) );
			$this->add_control(
				$args[1],
				array(
					'label'     => __( 'Color', 'openbuilder' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $args[2] => 'color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$range = array(
			'px'  => array( 'max' => 100 ),
			'em'  => array( 'max' => 10 ),
			'rem' => array( 'max' => 10 ),
		);
		$num   = '{{WRAPPER}} .elementor-pagination .page-numbers';

		$this->add_responsive_control(
			'pagination_spacing',
			array(
				'label'      => __( 'Space Between', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'separator'  => 'before',
				'default'    => array( 'size' => 10 ),
				'range'      => $range,
				'selectors'  => array(
					"body:not(.rtl) $num:not(:first-child)" => 'margin-left: calc( {{SIZE}}{{UNIT}}/2 );',
					"body:not(.rtl) $num:not(:last-child)" => 'margin-right: calc( {{SIZE}}{{UNIT}}/2 );',
					"body.rtl $num:not(:first-child)"      => 'margin-right: calc( {{SIZE}}{{UNIT}}/2 );',
					"body.rtl $num:not(:last-child)"       => 'margin-left: calc( {{SIZE}}{{UNIT}}/2 );',
				),
			)
		);

		$this->add_responsive_control(
			'pagination_spacing_top',
			array(
				'label'      => __( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => $range,
				'selectors'  => array( '{{WRAPPER}} .elementor-pagination' => 'margin-top: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style of the load more button, message and spinner.
	 *
	 * @param array $is_ajax  Condition for the AJAX types.
	 * @param array $on_click Condition for load on click.
	 */
	private function register_load_more_style_controls( $is_ajax, $on_click ) {
		$this->start_controls_section(
			'section_style',
			array(
				'label'     => __( 'Pagination', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $is_ajax,
			)
		);

		$this->add_control(
			'heading_load_more_style_button',
			array(
				'label'     => __( 'Button', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'condition' => $on_click,
			)
		);

		$this->add_button_style_controls( $on_click, 'load-more-align-', 'center' );

		$this->add_control(
			'heading_load_more_on_click_no_posts_message',
			array(
				'label'     => __( 'No More Posts Message', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $on_click,
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control(
			'heading_load_more_on_click_infinity_scroll_no_posts_message',
			array(
				'label'     => __( 'No More Posts Message', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'condition' => array( 'pagination_type' => self::INFINITE ),
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'load_more_no_posts_message',
				'selector' => '{{WRAPPER}} .e-load-more-message',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_SECONDARY ),
			)
		);

		$this->add_control(
			'load_more_no_posts_message_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}}' => '--load-more-message-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'load_more_spinner_color',
			array(
				'label'     => __( 'Spinner Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}}' => '--load-more-spinner-color: {{VALUE}};' ),
				'separator' => 'before',
				'condition' => array( 'load_more_spinner[value]!' => '' ),
			)
		);

		$this->add_responsive_control(
			'load_more_spacing',
			array(
				'label'      => __( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 50 ),
					'em'  => array( 'max' => 5 ),
					'rem' => array( 'max' => 5 ),
				),
				// The property name uses an em dash, as saved pages expect.
				'selectors'  => array( '{{WRAPPER}}' => "--load-more\u{2014}spacing: {{SIZE}}{{UNIT}};" ),
				'separator'  => 'before',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Whether a pagination type loads posts over AJAX.
	 *
	 * @param string $type Pagination type.
	 * @return bool
	 */
	public static function is_ajax_type( $type ) {
		return in_array( $type, array( self::LOAD_ON_CLICK, self::INFINITE ), true );
	}

	/**
	 * Current page of this listing.
	 *
	 * @return int
	 */
	public function get_current_page() {
		if ( '' === $this->get_settings_for_display( 'pagination_type' ) ) {
			return 1;
		}
		$own = isset( $_GET[ 'e-page-' . $this->get_id() ] ) ? absint( wp_unslash( $_GET[ 'e-page-' . $this->get_id() ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ), $own );
	}

	/**
	 * Whether this request is a REST request made from a page.
	 *
	 * @return bool
	 */
	public function is_rest_request() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return false !== wp_get_referer() && '' !== $uri && ( false !== strpos( $uri, 'wp-json' ) || false !== strpos( $uri, 'rest_route' ) );
	}

	/**
	 * Whether the page parameter is `e-page-{id}` instead of /page/N/.
	 *
	 * @return bool
	 */
	public function is_allow_to_use_custom_page_option() {
		if ( 'ajax' === $this->get_settings_for_display( 'pagination_load_type' ) || 'yes' === $this->get_settings_for_display( 'pagination_individual_handle' ) ) {
			return true;
		}
		return $this->page_has_several_listings();
	}

	/**
	 * Whether the viewed document holds two or more paginating widgets.
	 *
	 * @return bool
	 */
	private function page_has_several_listings() {
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			$post_id = get_the_ID();
		}
		if ( ! $post_id ) {
			return false;
		}
		$document = \Elementor\Plugin::$instance->documents->get( $post_id, false );
		if ( ! $document ) {
			return false;
		}
		$names = Posts_Pagination::paginating_widget_names();
		$count = 0;
		\Elementor\Plugin::$instance->db->iterate_data(
			$document->get_elements_data(),
			function ( $element ) use ( &$count, $names ) {
				if ( isset( $element['widgetType'] ) && in_array( $element['widgetType'], $names, true ) ) {
					++$count;
				}
			}
		);
		return $count >= 2;
	}

	/**
	 * Whether the current URL has a loop filter parameter.
	 *
	 * @return bool
	 */
	public function current_url_contains_taxonomy_filter() {
		$query = isset( $_SERVER['QUERY_STRING'] ) ? wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return false !== strpos( (string) $query, 'e-filter-' );
	}

	/**
	 * URL of the listing's base page, without paging.
	 *
	 * @return string
	 */
	public function get_base_url() {
		if ( is_page() || is_single() ) {
			return get_permalink();
		}
		if ( is_year() ) {
			return get_year_link( get_query_var( 'year' ) );
		}
		if ( is_month() ) {
			return get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
		}
		if ( is_day() ) {
			return get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			return get_term_link( $term->term_id, $term->taxonomy );
		}
		if ( is_author() ) {
			return get_author_posts_url( get_the_author_meta( 'ID' ) );
		}
		if ( is_search() ) {
			return get_search_link();
		}
		if ( is_archive() ) {
			return get_post_type_archive_link( get_post_type() );
		}
		if ( is_singular() && ! in_array( get_post_type(), array( 'post', 'page' ), true ) ) {
			$type = get_post_type_object( get_post_type() );
			return $type->has_archive ? get_post_type_archive_link( get_post_type() ) : get_permalink();
		}
		if ( ! is_front_page() && is_home() ) {
			return get_permalink( get_option( 'page_for_posts' ) );
		}
		return home_url( '/' );
	}

	/**
	 * Adds `?` instead of the first `&` when the URL has no query yet.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	protected static function fix_query_separator( $url ) {
		return false === strpos( $url, '?' ) ? preg_replace( '/&/', '?', $url, 1 ) : $url;
	}

	/**
	 * Loop filter parameters of the current URL, as `&key=value` pairs.
	 *
	 * @param string $match Parameter prefix.
	 * @param string $skip  Parameter to leave out.
	 * @return string
	 */
	private static function current_params( $match, $skip = '' ) {
		$query = isset( $_SERVER['QUERY_STRING'] ) ? wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		wp_parse_str( htmlspecialchars_decode( (string) $query ), $params );
		$out = '';
		foreach ( $params as $key => $value ) {
			if ( false !== strpos( $key, $match ) && $key !== $skip && is_scalar( $value ) ) {
				$out .= '&' . $key . '=' . $value;
			}
		}
		return $out;
	}

	/**
	 * URL of a page of this listing.
	 *
	 * @param int $page Page number.
	 * @return string
	 */
	public function get_wp_link_page( $page ) {
		$custom = $this->is_allow_to_use_custom_page_option();
		$rest   = $this->is_rest_request();

		if ( ( ! is_singular() || is_front_page() ) && ! $rest && ! $custom ) {
			return get_pagenum_link( $page );
		}

		global $wp_rewrite;
		$post    = get_post();
		$url     = get_permalink();
		$post_id = 0;
		$referer = '';

		if ( $rest ) {
			$referer = wp_get_referer();
			$post_id = url_to_postid( $referer );
			if ( $post_id > 0 ) {
				$post = get_post( $post_id );
				$url  = get_permalink( $post_id );
			} else {
				$url = remove_query_arg( 'p', $url );
			}
		}

		if ( $page > 1 ) {
			if ( '' === get_option( 'permalink_structure' ) || in_array( $post->post_status, array( 'draft', 'pending' ), true ) ) {
				$url = add_query_arg( 'page', $page, $url );
			} elseif ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post->ID ) {
				$url = trailingslashit( $url ) . user_trailingslashit( "$wp_rewrite->pagination_base/" . $page, 'single_paged' );
			} else {
				$url = trailingslashit( $url ) . user_trailingslashit( $page, 'single_paged' );
			}

			if ( $custom ) {
				$key  = 'e-page-' . $this->get_id();
				$base = $rest ? ( $post_id > 0 ? get_permalink( $post_id ) : $url ) : $this->get_base_url();
				if ( 'yes' === $this->get_settings_for_display( 'pagination_individual_handle' ) ) {
					$base .= self::current_params( 'e-page', $key );
				}
				$url = self::fix_query_separator( $base . '&' . $key . '=' . $page );
			}
		} elseif ( $custom ) {
			$url = $this->get_base_url();
		}

		if ( is_preview() && 'draft' !== $post->post_status && isset( $_GET['preview_id'], $_GET['preview_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$url = get_preview_post_link(
				$post,
				array(
					'preview_id'    => absint( $_GET['preview_id'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					'preview_nonce' => sanitize_text_field( wp_unslash( $_GET['preview_nonce'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				),
				$url
			);
		}

		if ( $rest ) {
			$parts = wp_parse_url( $referer );
			$args  = array();
			if ( isset( $parts['query'] ) ) {
				wp_parse_str( $parts['query'], $args );
			}
			$url = self::fix_query_separator( $args ? $url . '&' . http_build_query( $args ) : $url );
		} elseif ( $this->current_url_contains_taxonomy_filter() && ! is_preview() ) {
			$url = self::fix_query_separator( $url . self::current_params( 'e-filter' ) );
		}

		/** Filters a listing page link (hook name kept for existing sites). */
		return esc_url( apply_filters( 'elementor/posts/wp_link_page', $url ) );
	}

	/**
	 * Previous and next links.
	 *
	 * @param int|null $page_limit Last page.
	 * @return array With `prev` and `next` markup.
	 */
	public function get_posts_nav_link( $page_limit = null ) {
		if ( ! $page_limit ) {
			$page_limit = $this->query->max_num_pages;
		}
		$page = (int) $this->get_current_page();
		$prev = $this->get_settings_for_display( 'pagination_prev_label' );
		$next = $this->get_settings_for_display( 'pagination_next_label' );

		return array(
			'prev' => $page > 1 ? sprintf( '<a class="page-numbers prev" href="%s">%s</a>', $this->get_wp_link_page( max( 1, $page - 1 ) ), $prev ) : sprintf( '<span class="page-numbers prev">%s</span>', $prev ),
			'next' => $page + 1 <= $page_limit ? sprintf( '<a class="page-numbers next" href="%s">%s</a>', $this->get_wp_link_page( $page + 1 ), $next ) : sprintf( '<span class="page-numbers next">%s</span>', $next ),
		);
	}

	/**
	 * Prints the load more button with this widget's settings.
	 */
	public function print_load_more_button() {
		// The link control is hidden; `#` keeps the button widget styles.
		$this->set_settings( 'link', array( 'url' => '#' ) );
		$this->print_button( $this );
	}
}
