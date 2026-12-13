<?php
/**
 * Alternate templates of the loop grid.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Skins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Picks another template for some positions of the grid (`alternate_templates`
 * repeater). A row applies once at position N, or at every Nth position. A
 * "static" row adds its own cell at that position, so the query is shifted
 * with an offset and the page counts grow to make room for those cells.
 */
trait Alternate_Templates {

	/**
	 * Items printed so far in this render (static mode).
	 *
	 * @var int
	 */
	private $alt_index = 0;

	/**
	 * Usable rows: static rows first, later rows before earlier ones.
	 *
	 * @var array
	 */
	private $alt_rows = array();

	/**
	 * Template ids printed so far.
	 *
	 * @var array
	 */
	private $alt_printed = array();

	/**
	 * Whether rows exist.
	 *
	 * @var bool
	 */
	private $alt_enabled = false;

	/**
	 * Whether static rows exist.
	 *
	 * @var bool
	 */
	private $alt_has_static = false;

	/**
	 * Whether the current query places static cells.
	 *
	 * @var bool
	 */
	private $alt_static_active = false;

	/**
	 * Template per absolute position and query offsets per page.
	 *
	 * @var array
	 */
	private $alt_plan = array();

	/**
	 * Query that makes room for static cells, or false when not needed.
	 *
	 * @return false|\WP_Query
	 */
	public function query_posts_for_alternate_templates() {
		if ( ! $this->alt_has_static ) {
			return false;
		}

		$widget = $this->parent;
		$probe  = $this->query_loop_posts(
			array(
				'posts_per_page' => 1,
				'paged'          => 1,
			)
		);
		$this->plan_static_positions( $probe->found_posts );

		if ( ! $this->alt_static_active ) {
			return false;
		}

		$found     = $this->planned_total();
		$max_pages = $this->planned_pages();
		$page      = $this->planned_page();

		$query = $this->query_loop_posts(
			array(
				'posts_per_page' => $widget->get_posts_per_page_value(),
				'offset'         => $page ? $page['query_offset'] : false,
			)
		);

		$query->found_posts   = $found;
		$query->max_num_pages = $max_pages;

		return $query;
	}

	/**
	 * Reads the repeater once per render.
	 */
	private function load_alternate_rows() {
		$settings = $this->parent->get_settings_for_display();

		if ( empty( $settings['alternate_templates'] ) || empty( $settings['template_id'] ) ) {
			return;
		}

		$this->alt_enabled = true;

		$static   = array();
		$standard = array();
		foreach ( array_reverse( $settings['alternate_templates'] ) as $row ) {
			if ( empty( $row['repeat_template'] ) ) {
				continue;
			}
			if ( $this->is_static_row( $row ) ) {
				$static[ $row['_id'] ] = $row;
				$this->alt_has_static  = true;
			} else {
				$standard[ $row['_id'] ] = $row;
			}
		}

		$this->alt_rows = $static + $standard;
	}

	/**
	 * Before the skin prints.
	 */
	private function alternate_templates_start() {
		$this->load_alternate_rows();
		if ( ! $this->alt_enabled ) {
			return;
		}
		add_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_alternate_template_class' ) );
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			add_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_alternate_template_editor_class' ) );
		}
	}

	/**
	 * After the skin printed: nothing carries over to the next widget.
	 */
	private function alternate_templates_end() {
		if ( ! $this->alt_enabled ) {
			return;
		}
		$this->alt_index         = 0;
		$this->alt_rows          = array();
		$this->alt_printed       = array();
		$this->alt_enabled       = false;
		$this->alt_has_static    = false;
		$this->alt_static_active = false;
		$this->alt_plan          = array();

		remove_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_alternate_template_class' ) );
		remove_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_alternate_template_editor_class' ) );
	}

	/**
	 * Class that the row's responsive settings (column span) target.
	 *
	 * @param array $attributes Wrapper attributes.
	 * @return array
	 */
	public function add_alternate_template_class( $attributes ) {
		$template = $this->template_for_current_item();
		if ( $this->is_alternate( $template ) ) {
			$attributes['class'] .= ' elementor-repeater-item-' . $template['_id'];
		}
		return $attributes;
	}

	/**
	 * Marks the first item of each alternate template in the editor.
	 *
	 * @param array $attributes Wrapper attributes.
	 * @return array
	 */
	public function add_alternate_template_editor_class( $attributes ) {
		$template = $this->template_for_current_item();
		if ( $this->is_alternate( $template ) && ! in_array( $template['template_id'], $this->alt_printed, true ) ) {
			$attributes['class'] .= ' e-loop-alternate-template';
		}
		return $attributes;
	}

	/**
	 * Prints the current post with its template. A static cell is followed
	 * by the post itself, so no post is skipped.
	 */
	private function render_post_with_alternates() {
		if ( $this->alt_index >= $this->parent->get_posts_per_page_value() ) {
			return;
		}

		$template = $this->template_for_current_item();
		$this->render_post_content( $template['template_id'] );
		if ( ! in_array( $template['template_id'], $this->alt_printed, true ) ) {
			$this->alt_printed[] = $template['template_id'];
		}
		++$this->alt_index;

		if ( $this->is_static_row( $template ) ) {
			$this->render_post_with_alternates();
		}
	}

	/**
	 * Whether rows apply in this render.
	 *
	 * @return bool
	 */
	private function has_alternate_templates() {
		return $this->alt_enabled;
	}

	/**
	 * Works out which positions hold static cells for a post count.
	 *
	 * @param int $posts Number of posts the query finds.
	 */
	private function plan_static_positions( $posts ) {
		$this->alt_plan = array(
			'templates' => array(),
			'pages'     => array(),
		);

		$per_page = $this->parent->get_posts_per_page_value();
		$statics  = 0;

		for ( $index = 0; $index < $posts; $index++ ) {
			$template = $this->template_by_index( $index );

			$this->alt_plan['templates'][ $index ] = $template;

			$page                             = ceil( $index / $per_page ) + 1;
			$this->alt_plan['pages'][ $page ] = array(
				'query_offset' => $index - $statics,
				'start_index'  => $index,
			);

			if ( 'yes' === $template['static_position'] ) {
				++$statics;
				++$posts;
			}
		}

		$this->alt_static_active = 0 < $statics;
	}

	/**
	 * Planned settings of the current page.
	 *
	 * @return array|false
	 */
	private function planned_page() {
		$page = $this->parent->get_current_page();
		return empty( $this->alt_plan['pages'][ $page ] ) ? false : $this->alt_plan['pages'][ $page ];
	}

	/**
	 * Number of cells including static ones.
	 *
	 * @return int
	 */
	private function planned_total() {
		return empty( $this->alt_plan['templates'] ) ? 0 : count( $this->alt_plan['templates'] );
	}

	/**
	 * Number of pages including static cells.
	 *
	 * @return float
	 */
	private function planned_pages() {
		return ceil( $this->planned_total() / $this->parent->get_posts_per_page_value() );
	}

	/**
	 * Template of the item being printed.
	 *
	 * @return array
	 */
	private function template_for_current_item() {
		if ( $this->alt_static_active ) {
			$page  = $this->planned_page();
			$index = ( $page ? $page['start_index'] : 0 ) + $this->alt_index;
			return empty( $this->alt_plan['templates'][ $index ] ) ? $this->default_template() : $this->alt_plan['templates'][ $index ];
		}
		return $this->template_by_index( $this->parent->get_query()->current_post );
	}

	/**
	 * Template for a position (0 based).
	 *
	 * @param int $index Position.
	 * @return array
	 */
	private function template_by_index( $index ) {
		if ( ! $this->alt_enabled ) {
			return $this->default_template();
		}

		foreach ( $this->alt_rows as $row ) {
			$position = $index + 1;
			$match    = ! empty( $row['show_once'] ) && 'yes' === $row['show_once']
				? $row['repeat_template'] === $position
				: 0 === $position % $row['repeat_template'];

			if ( $match ) {
				return array(
					'template_id'        => $row['template_id'],
					'alternate_template' => 'yes',
					'static_position'    => $row['static_position'] ? 'yes' : 'no',
					'_id'                => $row['_id'],
				);
			}
		}

		return $this->default_template();
	}

	/**
	 * The widget's main template.
	 *
	 * @return array
	 */
	private function default_template() {
		return array(
			'template_id'        => $this->parent->get_settings_for_display( 'template_id' ),
			'alternate_template' => 'no',
			'static_position'    => 'no',
			'_id'                => '-',
		);
	}

	/**
	 * Whether a template entry is an alternate one.
	 *
	 * @param array $template Entry.
	 * @return bool
	 */
	private function is_alternate( $template ) {
		return isset( $template['alternate_template'] ) && 'yes' === $template['alternate_template'];
	}

	/**
	 * Whether a row or entry keeps its own cell.
	 *
	 * @param array $row Row or entry.
	 * @return bool
	 */
	private function is_static_row( $row ) {
		return isset( $row['static_position'] ) && 'yes' === $row['static_position'];
	}
}
