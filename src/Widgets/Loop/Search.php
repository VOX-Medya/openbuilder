<?php
/**
 * Search widget with live results.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Icons_Manager;
use Elementor\Utils;
use Elementor\Widget_Base;
use OpenBuilder\Compat\ProHooks;
use OpenBuilder\Widgets\Creative\Controls;
use OpenBuilder\Widgets\Loop\Css\Loop_Dynamic_Css;
use OpenBuilder\Widgets\Site\Query\Query_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A search form. With live results on, matching posts show under the field
 * as loop items while the visitor types. The form submit runs a normal
 * search narrowed by the widget's query settings.
 */
class Search extends Widget_Base {

	/**
	 * Query of the current results.
	 *
	 * @var \WP_Query|null
	 */
	protected $query = null;

	/**
	 * Search term of live results.
	 *
	 * @var string
	 */
	protected $search_term = '';

	/**
	 * Page of live results.
	 *
	 * @var int
	 */
	protected $page_number = 1;

	/**
	 * Device the visitor uses, for the per-device number of items.
	 *
	 * @var string|null
	 */
	private $breakpoint = null;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'search';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Search', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-site-search';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'search', 'form', 'filter', 'results', 'live' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-search' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-loop-search' );
	}

	/**
	 * Sets the term of live results.
	 *
	 * @param string $term Term.
	 */
	public function set_search_term( $term ) {
		$this->search_term = (string) $term;
	}

	/**
	 * Sets the page of live results.
	 *
	 * @param int $page Page.
	 */
	public function set_page_number( $page ) {
		$this->page_number = max( 1, (int) $page );
	}

	/**
	 * Sets the visitor's device.
	 *
	 * @param string|null $breakpoint Device key.
	 */
	public function set_breakpoint( $breakpoint ) {
		$this->breakpoint = empty( $breakpoint ) ? null : sanitize_key( $breakpoint );
	}

	/**
	 * Post types offered as sources: all, the main types and custom ones.
	 *
	 * @return array
	 */
	public static function supported_post_types() {
		$types  = array(
			'any'     => __( 'All', 'openbuilder' ),
			'product' => __( 'Products', 'openbuilder' ),
			'post'    => __( 'Posts', 'openbuilder' ),
			'page'    => __( 'Pages', 'openbuilder' ),
		);
		$custom = get_post_types(
			array(
				'public'   => true,
				'_builtin' => false,
			),
			'objects'
		);
		foreach ( $custom as $name => $object ) {
			if ( in_array( $name, array( 'product', 'related_products', 'elementor_library' ), true ) || empty( $object->label ) ) {
				continue;
			}
			$types[ $name ] = $object->label;
		}
		return $types;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$spec = Spec::load( 'search' );
		foreach ( $spec as $i => $entry ) {
			if ( 'group' === $entry[0] && isset( $entry[2]['name'] ) && 'search_query' === $entry[2]['name'] ) {
				$spec[ $i ][2]['fields_options']['post_type']['options'] = self::supported_post_types();
				$spec[ $i ][2]['fields_options']['exclude']['options']   = array(
					'terms'            => __( 'Term', 'openbuilder' ),
					'authors'          => __( 'Author', 'openbuilder' ),
					'manual_selection' => __( 'Manual Selection', 'openbuilder' ),
				);
			}
		}
		Controls::apply( $this, $spec );
	}

	/**
	 * Name of the query group control.
	 *
	 * @return string
	 */
	public function get_query_name() {
		return $this->get_name();
	}

	/**
	 * Runs the results query.
	 */
	public function query_posts() {
		$this->query = $this->get_query_args();
	}

	/**
	 * Results query.
	 *
	 * @return \WP_Query
	 */
	public function get_query() {
		if ( null === $this->query ) {
			$this->query_posts();
		}
		return $this->query;
	}

	/**
	 * Builds and runs the results query.
	 *
	 * @return \WP_Query
	 */
	public function get_query_args() {
		$args = array(
			'posts_per_page' => $this->items_per_page( $this->get_settings_for_display() ),
			'paged'          => $this->page_number,
		);
		if ( ! empty( $this->search_term ) ) {
			$args['s'] = $this->search_term;
		}
		return Query_Module::query( $this, $this->get_query_name() . '_query', $args );
	}

	/**
	 * Number of results for the visitor's device; smaller devices fall back
	 * to the next larger one that has a value.
	 *
	 * @param array $settings Settings.
	 * @return int
	 */
	private function items_per_page( array $settings ) {
		$key     = 'number_of_items';
		$desktop = isset( $settings[ $key ] ) ? (int) $settings[ $key ] : -1;

		if ( empty( $this->breakpoint ) ) {
			return $desktop;
		}

		$devices = \Elementor\Plugin::$instance->breakpoints->get_active_devices_list(
			array(
				'add_desktop'   => true,
				'desktop_first' => false,
				'reverse'       => false,
			)
		);
		$index   = array_search( $this->breakpoint, $devices, true );
		if ( false === $index ) {
			return $desktop;
		}

		foreach ( array_slice( $devices, $index ) as $device ) {
			$setting = 'desktop' === $device ? $key : $key . '_' . $device;
			if ( isset( $settings[ $setting ] ) && is_numeric( $settings[ $setting ] ) ) {
				return (int) $settings[ $setting ];
			}
		}
		return $desktop;
	}

	/**
	 * Prints the results as loop items.
	 */
	public function render_results() {
		$this->query_posts();
		$query = $this->get_query();

		if ( ! $query->found_posts ) {
			$this->render_nothing_found();
			return;
		}

		while ( $query->have_posts() ) {
			$query->the_post();
			$this->render_item();
		}
		wp_reset_postdata();
	}

	/**
	 * Prints the "nothing found" message.
	 */
	private function render_nothing_found() {
		$settings = $this->get_settings_for_display();
		if ( 'yes' !== $settings['enable_nothing_found_message'] ) {
			return;
		}
		$tag = Utils::validate_html_tag( $settings['nothing_found_message_html_tag'] );
		?>
			<<?php Utils::print_validated_html_tag( $tag ); ?> class="e-search-nothing-found-message">
				<?php echo wp_kses_post( $settings['nothing_found_message_text'] ); ?>
			</<?php Utils::print_validated_html_tag( $tag ); ?>>
		<?php
	}

	/**
	 * Prints the template for the current post.
	 */
	private function render_item() {
		$template_id = $this->get_settings_for_display( 'template_id' );
		$document    = \OpenBuilder\Library\Access::can_render( $template_id ) ? \Elementor\Plugin::$instance->documents->get( $template_id ) : null;
		if ( ! $document ) {
			return;
		}

		$post_id = get_the_ID();
		$plugin  = \Elementor\Plugin::$instance;
		$doc     = $plugin->documents->get_doc_for_frontend( $template_id );
		if ( $doc ) {
			$plugin->documents->switch_to_document( $doc );
			$css = ( new Loop_Dynamic_Css( $post_id, $template_id ) )->get_content();
			if ( ! empty( $css ) ) {
				// The CSS differs per item. The scripts skip styles whose ID is on the page already, so the ID names the item.
				\OpenBuilder\Support\Inline_Style::print_css( 'openbuilder-loop-dynamic-' . $template_id . '-' . $post_id, str_replace( '.elementor-' . $post_id, '.e-loop-item-' . $post_id, $css ) );
				$plugin->documents->restore_document();
			}
		}

		$document->print_content();
	}

	/**
	 * Prints the page links of live results.
	 */
	public function render_pagination() {
		$settings = $this->get_settings_for_display();
		$type     = $settings['pagination_type_options'];
		$this->add_render_attribute( 'nav', array( 'class' => 'elementor-pagination' ) );

		if ( 'none' === $type || 1 >= $this->get_query()->max_num_pages ) {
			return;
		}

		$max   = $this->get_query()->max_num_pages;
		$total = $settings['page_limit_settings'] > $max ? $max : $settings['page_limit_settings'];

		$args = array(
			'type'               => 'array',
			'current'            => $this->page_number,
			'total'              => $total,
			'prev_next'          => 'numbers' !== $type,
			'next_text'          => $settings['pagination_next_label'],
			'prev_text'          => $settings['pagination_prev_label'],
			'show_all'           => 'yes' !== $settings['pagination_shorten_settings'],
			'before_page_number' => '<span class="elementor-screen-only">' . esc_html( Front_Text::get( 'Page' ) ) . '</span>',
		);

		$referer = wp_get_referer();
		$parts   = wp_parse_url( (string) $referer );
		$extra   = array();
		if ( isset( $parts['query'] ) ) {
			wp_parse_str( $parts['query'], $extra );
		}
		$post_id          = url_to_postid( (string) $referer );
		$args['base']     = trailingslashit( get_permalink( $post_id ) ) . '%_%';
		$args['format']   = '?e-search-page=%#%';
		$args['add_args'] = $extra;
		if ( 0 === $post_id ) {
			unset( $args['format'] );
		}

		$links = (array) paginate_links( $args );

		if ( 1 === $this->page_number && 'numbers' !== $type ) {
			array_unshift( $links, '<span class="prev page-numbers inactive">' . wp_kses_post( $settings['pagination_prev_label'] ) . '</span>' );
		}
		if ( $this->page_number === $total && 'numbers' !== $type ) {
			$links[] = '<span class="next page-numbers inactive">' . wp_kses_post( $settings['pagination_next_label'] ) . '</span>';
		}

		echo implode( PHP_EOL, str_replace( '<a ', '<a rel="nofollow" ', $links ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by paginate_links().
	}

	/**
	 * Prints an icon setting.
	 *
	 * @param string $key Setting.
	 */
	private function print_icon( $key ) {
		$icon = $this->get_settings_for_display( $key );
		if ( empty( $icon ) ) {
			$icon = array(
				'library' => '',
				'value'   => '',
			);
		}
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ), 'i' );
	}

	/**
	 * Prints the results box: the results and the loading indicator.
	 *
	 * @param array $settings Settings.
	 */
	private function print_results_box( $settings ) {
		?>
		<output <?php $this->print_render_attribute_string( 'results_wrapper' ); ?>>
			<div class="e-search-results"></div>
			<?php if ( isset( $settings['enable_loader'] ) && 'yes' === $settings['enable_loader'] ) : ?>
			<div class="e-search-loader">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 28">
					<path fill-rule="evenodd" d="M14 .188c.587 0 1.063.475 1.063 1.062V5.5a1.063 1.063 0 0 1-2.126 0V1.25c0-.587.476-1.063 1.063-1.063ZM4.182 4.181a1.063 1.063 0 0 1 1.503 0L8.73 7.228A1.062 1.062 0 1 1 7.228 8.73L4.182 5.685a1.063 1.063 0 0 1 0-1.503Zm19.636 0a1.063 1.063 0 0 1 0 1.503L20.772 8.73a1.062 1.062 0 1 1-1.502-1.502l3.045-3.046a1.063 1.063 0 0 1 1.503 0ZM.188 14c0-.587.475-1.063 1.062-1.063H5.5a1.063 1.063 0 0 1 0 2.126H1.25A1.063 1.063 0 0 1 .187 14Zm21.25 0c0-.587.475-1.063 1.062-1.063h4.25a1.063 1.063 0 0 1 0 2.126H22.5A1.063 1.063 0 0 1 21.437 14ZM8.73 19.27a1.062 1.062 0 0 1 0 1.502l-3.045 3.046a1.063 1.063 0 0 1-1.503-1.503l3.046-3.046a1.063 1.063 0 0 1 1.502 0Zm10.54 0a1.063 1.063 0 0 1 1.502 0l3.046 3.045a1.063 1.063 0 0 1-1.503 1.503l-3.046-3.046a1.063 1.063 0 0 1 0-1.502ZM14 21.438c.587 0 1.063.475 1.063 1.062v4.25a1.063 1.063 0 0 1-2.126 0V22.5c0-.587.476-1.063 1.063-1.063Z"/>
				</svg>
			</div>
			<?php endif; ?>
		</output>
		<?php
	}

	/**
	 * Id of the document that holds this widget.
	 *
	 * @return int
	 */
	private function document_id() {
		$current = \Elementor\Plugin::$instance->documents->get_current();
		return $current ? $current->get_main_id() : get_the_ID();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$id       = $this->get_id();
		$screen   = 'elementor-screen-only';
		$button   = 'key_enter' !== $settings['submit_trigger'];
		$wide     = 'widget_width' === $settings['results_is_dropdown_width'];

		$this->add_render_attribute(
			'search_wrapper',
			array(
				'class' => array( 'e-search', 'hidden' ),
				'role'  => 'search',
			)
		);
		if ( 'previous_next' === $settings['pagination_type_options'] ) {
			$this->add_render_attribute( 'results_wrapper', array( 'class' => 'hide-pagination-numbers' ) );
		}
		$this->add_render_attribute(
			'form',
			array(
				'class'  => 'e-search-form',
				'action' => esc_url( home_url() ),
				'method' => 'get',
			)
		);
		$this->add_render_attribute(
			'label',
			array(
				'class' => 'e-search-label',
				'for'   => "search-$id",
			)
		);
		$this->add_render_attribute( 'label_text', array( 'class' => $screen ) );
		$this->add_render_attribute( 'input_wrapper', array( 'class' => 'e-search-input-wrapper' ) );
		$this->add_render_attribute(
			'input',
			array(
				'id'                => "search-$id",
				'placeholder'       => esc_attr( $settings['search_input_placeholder_text'] ),
				'class'             => 'e-search-input',
				'type'              => 'search',
				'name'              => 's',
				'value'             => '',
				'autocomplete'      => 'yes' !== $settings['autocomplete'] ? 'off' : 'on',
				'role'              => 'combobox',
				'aria-autocomplete' => 'list',
				'aria-expanded'     => 'false',
				'aria-controls'     => "results-$id",
				'aria-haspopup'     => 'listbox',
			)
		);
		$this->add_render_attribute(
			'submit_button',
			array(
				'class' => array(
					'e-search-submit',
					$button ? '' : $screen,
					$settings['submit_hover_animation'] ? 'elementor-animation-' . $settings['submit_hover_animation'] : '',
				),
				'type'  => 'submit',
			)
		);
		if ( empty( $settings['submit_button_text'] ) ) {
			$this->add_render_attribute( 'submit_button', 'aria-label', esc_html( Front_Text::get( 'Search' ) ) );
		}
		$this->add_render_attribute( 'submit_text', array( 'class' => $button ? '' : $screen ) );
		$this->add_render_attribute(
			'results_wrapper',
			array(
				'id'          => "results-$id",
				'class'       => 'e-search-results-container hide-loader',
				'aria-live'   => 'polite',
				'aria-atomic' => 'true',
				'aria-label'  => esc_attr__( 'Results for search', 'openbuilder' ),
				'tabindex'    => '0',
			)
		);
		$this->add_render_attribute(
			'widget_props',
			array(
				'type'  => 'hidden',
				'name'  => 'e_search_props',
				'value' => $id . '-' . $this->document_id(),
			)
		);
		?>
		<search <?php $this->print_render_attribute_string( 'search_wrapper' ); ?>>
			<form <?php $this->print_render_attribute_string( 'form' ); ?>>

				<?php
				/** Fires before the search field while the pro-hooks module is active. */
				ProHooks::fire( 'elementor_pro/search/before_input', $this );
				?>

				<label <?php $this->print_render_attribute_string( 'label' ); ?>>
					<span <?php $this->print_render_attribute_string( 'label_text' ); ?>>
						<?php echo esc_html( Front_Text::get( 'Search' ) ); ?>
					</span>
					<?php $this->print_icon( 'icon_search' ); ?>
				</label>

				<div <?php $this->print_render_attribute_string( 'input_wrapper' ); ?>>
					<input <?php $this->print_render_attribute_string( 'input' ); ?>>
					<?php $this->print_icon( 'icon_clear' ); ?>
					<?php
					if ( ! $wide ) :
						$this->print_results_box( $settings );
					endif;
					?>
				</div>
				<?php
				if ( $wide ) :
					$this->print_results_box( $settings );
				endif;
				?>

				<?php
				/** Fires after the search field while the pro-hooks module is active. */
				ProHooks::fire( 'elementor_pro/search/after_input', $this );
				?>

				<button <?php $this->print_render_attribute_string( 'submit_button' ); ?>>
					<?php $this->print_icon( 'icon_submit' ); ?>

					<?php if ( ! empty( $settings['submit_button_text'] ) ) : ?>
					<span <?php $this->print_render_attribute_string( 'submit_text' ); ?>>
						<?php echo esc_html( $settings['submit_button_text'] ); ?>
					</span>
					<?php endif; ?>
				</button>
				<input <?php $this->print_render_attribute_string( 'widget_props' ); ?>>
			</form>
		</search>
		<?php
	}
}
