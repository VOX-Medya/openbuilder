<?php
/**
 * Menu widget with nested dropdown content (mega menu).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Icons_Manager;
use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;
use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each `menu_items` row is a menu title; rows with dropdown content print
 * their child container under the title.
 */
class Mega_Menu extends Widget_Nested_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'mega-menu';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Menu', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-mega-menu';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder', 'theme-elements' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'Mega Menu', 'Nested Elements' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-mega-menu' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-loop-mega-menu' );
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
	protected function get_default_children_elements() {
		$items = array();
		for ( $i = 1; $i <= 3; $i++ ) {
			$items[] = array(
				'elType'   => 'container',
				'settings' => array(
					/* translators: %d: item number. */
					'_title' => sprintf( __( 'Item #%d', 'openbuilder' ), $i ),
				),
			);
		}
		return $items;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_repeater_title_setting_key() {
		return 'item_title';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_title() {
		/* translators: %d: item number. */
		return __( 'Item #%d', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_placeholder_selector() {
		return '.e-n-menu-heading';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_container_placeholder_selector() {
		return '.e-n-menu-content';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_html_wrapper_class() {
		return 'elementor-widget-n-menu';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_initial_config(): array {
		return array_merge(
			parent::get_initial_config(),
			array(
				'support_improved_repeaters' => true,
				'target_container'           => array( '.e-n-menu-heading' ),
				'node'                       => 'li',
				'is_interlaced'              => true,
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( 'mega-menu' ) );
	}

	/**
	 * Host, path and query of a URL, for comparing links.
	 *
	 * @param string $url URL.
	 * @return array
	 */
	private static function url_parts( $url ) {
		$parts = wp_parse_url( $url );
		return array(
			'host'  => ! empty( $parts['host'] ) ? str_replace( 'www.', '', $parts['host'] ) : '',
			'path'  => ! empty( $parts['path'] ) ? trim( $parts['path'], '/' ) : '',
			'query' => ! empty( $parts['query'] ) ? $parts['query'] : '',
		);
	}

	/**
	 * URL of the viewed page.
	 *
	 * @return string
	 */
	private function current_page_url() {
		if ( ! is_front_page() && is_home() ) {
			return get_post_type_archive_link( 'post' );
		}
		if ( is_front_page() && is_home() ) {
			return home_url();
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
		$permalink = get_the_permalink();
		return empty( $permalink ) ? '' : $permalink;
	}

	/**
	 * `e-anchor` for anchors, `e-current` for a link to the viewed page.
	 *
	 * @param string $url Link URL.
	 * @return string
	 */
	private function current_item_class( $url ) {
		$url = trim( (string) $url );
		if ( false !== strpos( $url, '#' ) ) {
			return 'e-anchor';
		}
		$current = $this->current_page_url();
		if ( '' === $url || empty( $current ) ) {
			return '';
		}
		return self::url_parts( $current ) === self::url_parts( $url ) ? 'e-current' : '';
	}

	/**
	 * Whether an item prints dropdown content.
	 *
	 * @param int   $index    Item index.
	 * @param array $children Child elements.
	 * @param bool  $has      Whether the item has dropdown content on.
	 * @return bool
	 */
	private function item_has_content( $index, $children, $has ) {
		$data     = ! empty( $children[ $index ] ) ? $children[ $index ]->get_data() : array();
		$elements = empty( $data['elements'] ) ? array() : $data['elements'];
		return ! empty( $children[ $index ] ) && ! empty( $elements ) && $has;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$number   = $this->get_widget_number();

		$this->add_render_attribute(
			'e-n-menu',
			array(
				'class'              => 'e-n-menu',
				'data-widget-number' => $number,
			)
		);
		if ( $settings['menu_name'] ) {
			$this->add_render_attribute( 'e-n-menu', 'aria-label', $settings['menu_name'] );
		}

		$titles = '';
		foreach ( $settings['menu_items'] as $index => $item ) {
			$titles .= $this->get_item_html( $index, $item, $settings );
		}

		$this->add_render_attribute(
			'e-n-menu-wrapper',
			array(
				'class'           => 'e-n-menu-wrapper',
				'id'              => 'menubar-' . $number,
				'aria-labelledby' => 'menu-toggle-' . $number,
			)
		);
		?>
		<nav <?php $this->print_render_attribute_string( 'e-n-menu' ); ?>>
			<?php $this->render_toggle( $settings ); ?>
			<div <?php $this->print_render_attribute_string( 'e-n-menu-wrapper' ); ?>>
				<ul class="e-n-menu-heading">
					<?php echo $titles; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts. ?>
				</ul>
			</div>
		</nav>
		<?php
	}

	/**
	 * Prints the toggle button of the dropdown layout.
	 *
	 * @param array $settings Settings.
	 */
	private function render_toggle( $settings ) {
		$number    = $this->get_widget_number();
		$animation = ! empty( $settings['menu_toggle_icon_hover_animation'] ) ? ' elementor-animation-' . $settings['menu_toggle_icon_hover_animation'] : '';

		$this->add_render_attribute(
			'menu-toggle',
			array(
				'class'         => 'e-n-menu-toggle' . $animation,
				'id'            => 'menu-toggle-' . $number,
				'aria-haspopup' => 'true',
				'aria-expanded' => 'false',
				'aria-controls' => 'menubar-' . $number,
				'aria-label'    => Front_Text::get( 'Menu Toggle' ),
			)
		);

		$normal = ! empty( $settings['menu_toggle_icon_normal']['value'] ) ? $settings['menu_toggle_icon_normal'] : array(
			'library' => 'eicons',
			'value'   => 'eicon-menu-bar',
		);
		$active = ! empty( $settings['menu_toggle_icon_active']['value'] ) ? $settings['menu_toggle_icon_active'] : array(
			'library' => 'eicons',
			'value'   => 'eicon-close',
		);
		?>
		<button <?php $this->print_render_attribute_string( 'menu-toggle' ); ?>>
			<span class="e-n-menu-toggle-icon e-open">
				<?php Icons_Manager::render_icon( $normal ); ?>
			</span>
			<span class="e-n-menu-toggle-icon e-close">
				<?php Icons_Manager::render_icon( $active ); ?>
			</span>
		</button>
		<?php
	}

	/**
	 * Markup of one menu item.
	 *
	 * @param int   $index    Item index.
	 * @param array $item     Item settings.
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function get_item_html( $index, $item, $settings ) {
		$number      = $this->get_widget_number();
		$position    = $index + 1;
		$has_content = 'yes' === $settings['menu_items'][ $index ]['item_dropdown_content'];
		$url         = $item['item_link']['url'];

		$classes = array( 'e-n-menu-title' );
		$current = $this->current_item_class( $url );
		if ( ! empty( $current ) ) {
			$classes[] = $current;
		}
		if ( 'click' === $settings['open_on'] && $this->item_has_content( $index, $this->get_children(), 'yes' === $item['item_dropdown_content'] ) ) {
			$classes[] = 'e-click';
		}
		$classes = array_filter( $classes );
		if ( ! empty( $settings['hover_animation'] ) ) {
			$classes[] = 'elementor-animation-' . $settings['hover_animation'];
		}

		$dropdown_classes = array( 'e-n-menu-dropdown-icon' );
		if ( 'yes' === $item['item_dropdown_content'] ) {
			$dropdown_classes[] = 'e-focus';
		}

		$item_id     = empty( $item['element_id'] ) ? 'e-n-menu-title-' . $number . $position : $item['element_id'];
		$dropdown_id = 'e-n-menu-dropdown-icon-' . $number . $position;
		$key         = $this->get_repeater_setting_key( 'item_title', 'menu_items', $position );

		$this->add_render_attribute(
			$key,
			array(
				'id'    => $item_id,
				'class' => $classes,
			)
		);
		$this->add_render_attribute(
			$key . '_link',
			array(
				'id'             => $dropdown_id,
				'class'          => $dropdown_classes,
				'data-tab-index' => $position,
				'aria-haspopup'  => $has_content ? 'true' : 'false',
				'aria-expanded'  => 'false',
				'aria-controls'  => 'e-n-menu-content-' . $number . $position,
			)
		);

		$dropdown_icon        = Icons_Manager::try_get_icon_html( $settings['menu_item_icon'], array( 'aria-hidden' => 'true' ) );
		$dropdown_icon_active = Icons_Manager::try_get_icon_html( $settings['menu_item_icon_active'], array( 'aria-hidden' => 'true' ) );
		$row                  = $settings['menu_items'][ $index ];
		$icon                 = Icons_Manager::try_get_icon_html( $row['item_icon'], array( 'aria-hidden' => 'true' ) );
		$icon_active          = ! empty( $row['item_icon_active']['value'] ) ? Icons_Manager::try_get_icon_html( $item['item_icon_active'], array( 'aria-hidden' => 'true' ) ) : $icon;

		ob_start();
		?>
			<li class="e-n-menu-item">
				<div <?php $this->print_render_attribute_string( $key ); ?>>
					<?php echo $this->title_opening_tag( $item, $url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped attributes. ?>
						<?php if ( $icon ) { ?>
							<span class="e-n-menu-icon">
								<span class="icon-active"><?php echo $icon_active; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup. ?></span>
								<span class="icon-inactive"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup. ?></span>
							</span>
						<?php } ?>
						<span class="e-n-menu-title-text">
							<?php echo wp_kses_post( $item['item_title'] ); ?>
						</span>
					<?php echo ! empty( $url ) ? '</a>' : '</div>'; ?>
					<?php if ( $has_content ) { ?>
						<button <?php $this->print_render_attribute_string( $key . '_link' ); ?> >
							<span class="e-n-menu-dropdown-icon-opened">
								<?php echo $dropdown_icon_active; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup. ?>
								<span class="elementor-screen-only">
								<?php
								/* translators: %s: menu item title. */
								echo wp_kses_post( sprintf( __( 'Close %s', 'openbuilder' ), $item['item_title'] ) );
								?>
								</span>
							</span>
							<span class="e-n-menu-dropdown-icon-closed">
								<?php echo $dropdown_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup. ?>
								<span class="elementor-screen-only"><?php echo wp_kses_post( sprintf( Front_Text::get( 'Open %s' ), $item['item_title'] ) ); ?></span>
							</span>
						</button>
					<?php } ?>
				</div>
				<?php if ( $has_content ) { ?>
					<div class="e-n-menu-content">
						<?php $this->print_child( $index, 'yes' === $item['item_dropdown_content'], 'e-n-menu-dropdown-icon-' . $number . $position ); ?>
					</div>
				<?php } ?>
			</li>
		<?php
		return ob_get_clean();
	}

	/**
	 * Opening tag of an item title: a link when the item has a URL.
	 *
	 * @param array  $item Item settings.
	 * @param string $url  Item URL.
	 * @return string
	 */
	private function title_opening_tag( $item, $url ) {
		$key     = 'e-n-menu-title-container-' . $item['_id'];
		$classes = array( 'e-n-menu-title-container' );
		if ( ! empty( $url ) ) {
			array_push( $classes, 'e-focus', 'e-link' );
		}

		$this->remove_render_attribute( $key );
		$this->add_render_attribute( $key, array( 'class' => $classes ) );
		$this->add_link_attributes( $key, $item['item_link'] );

		if ( $this->current_item_class( $url ) ) {
			$this->add_render_attribute( $key, 'aria-current', 'page' );
		}

		$attributes = $this->get_render_attribute_string( $key );
		return ! empty( $url ) ? '<a ' . $attributes . '>' : '<div ' . $attributes . '>';
	}

	/**
	 * Prints an item's container with the ids that link it to its title.
	 *
	 * @param int    $index       Item index.
	 * @param bool   $has_content Whether the item has dropdown content on.
	 * @param string $labelled_by Id of the element that labels the content.
	 */
	public function print_child( $index, $has_content = false, $labelled_by = '' ) {
		$children = $this->get_children();
		if ( ! $this->item_has_content( $index, $children, $has_content ) ) {
			return;
		}

		$position  = $index + 1;
		$child_ids = array();
		foreach ( $children as $child ) {
			$child_ids[] = $child->get_id();
		}

		$label = function ( $should_render, $container ) use ( $labelled_by, $position, $child_ids ) {
			if ( in_array( $container->get_id(), $child_ids, true ) ) {
				$container->add_render_attribute(
					'_wrapper',
					array(
						'id'              => 'e-n-menu-content-' . $this->get_widget_number() . $position,
						'data-tab-index'  => $position,
						'aria-labelledby' => $labelled_by,
					)
				);
			}
			return $should_render;
		};

		add_filter( 'elementor/frontend/container/should_render', $label, 10, 3 );
		$children[ $index ]->print_element();
		remove_filter( 'elementor/frontend/container/should_render', $label );
	}

	/**
	 * Editor template of one new item.
	 */
	protected function content_template_single_repeater_item() {
		?>
		<#
		var uid = view.getIDInt().toString().substr( 0, 3 ),
			count = view.collection.length + 1,
			item = data,
			hasContent = 'yes' === item.item_dropdown_content,
			classes = [ 'e-n-menu-title' ];
		classes.push( hasContent ? 'e-click' : 'link-only' );
		view.addRenderAttribute( 'menu-item', { 'id': 'e-n-menu-title-' + uid + count, 'class': classes }, null, true );
		#>
		<li class="e-n-menu-item">
			<div {{{ view.getRenderAttributeString( 'menu-item' ) }}}>
				<div class="e-n-menu-title-container"><span class="e-n-menu-title-text">{{{ item.item_title }}}</span></div>
			</div>
			<div class="e-n-menu-content"></div>
		</li>
		<?php
	}

	/**
	 * Editor template.
	 */
	protected function content_template() {
		?>
		<#
		if ( ! settings.menu_items ) {
			return;
		}
		var uid = view.getIDInt().toString().substr( 0, 3 ),
			dropdownIcon = elementor.helpers.renderIcon( view, settings.menu_item_icon, { 'aria-hidden': true }, 'i', 'object' ) || {},
			dropdownIconActive = elementor.helpers.renderIcon( view, settings.menu_item_icon_active, { 'aria-hidden': true }, 'i', 'object' ) || {},
			toggleNormal = settings.menu_toggle_icon_normal && settings.menu_toggle_icon_normal.value ? elementor.helpers.renderIcon( view, settings.menu_toggle_icon_normal, {}, 'i', 'object' ) : null,
			toggleActive = settings.menu_toggle_icon_active && settings.menu_toggle_icon_active.value ? elementor.helpers.renderIcon( view, settings.menu_toggle_icon_active, {}, 'i', 'object' ) : null;

		view.addRenderAttribute( 'e-n-menu', { 'class': 'e-n-menu', 'data-widget-number': uid } );
		if ( settings.menu_name ) {
			view.addRenderAttribute( 'e-n-menu', 'aria-label', settings.menu_name );
		}
		view.addRenderAttribute( 'toggle', {
			'class': [ 'e-n-menu-toggle', 'elementor-clickable', settings.menu_toggle_icon_hover_animation ? 'elementor-animation-' + settings.menu_toggle_icon_hover_animation : '' ],
			'id': 'menu-toggle-' + uid,
			'aria-haspopup': 'true',
			'aria-expanded': 'false',
			'aria-controls': 'menubar-' + uid,
			'aria-label': '<?php echo esc_attr__( 'Menu Toggle', 'openbuilder' ); ?>',
		} );
		#>
		<nav {{{ view.getRenderAttributeString( 'e-n-menu' ) }}}>
			<button {{{ view.getRenderAttributeString( 'toggle' ) }}}>
				<span class="e-n-menu-toggle-icon e-open">
					<# if ( toggleNormal ) { #>{{{ toggleNormal.value }}}<# } else { #><?php Icons_Manager::render_icon( array( 'library' => 'eicons', 'value' => 'eicon-menu-bar' ) ); ?><# } #>
				</span>
				<span class="e-n-menu-toggle-icon e-close">
					<# if ( toggleActive ) { #>{{{ toggleActive.value }}}<# } else { #><?php Icons_Manager::render_icon( array( 'library' => 'eicons', 'value' => 'eicon-close' ) ); ?><# } #>
				</span>
			</button>
			<div class="e-n-menu-wrapper" id="menubar-{{ uid }}" aria-labelledby="menu-toggle-{{ uid }}">
				<ul class="e-n-menu-heading">
				<# _.each( settings.menu_items, function( item, index ) {
					var count = index + 1,
						key = uid + count,
						link = 'string' === typeof item.item_link ? item.item_link : ( item.item_link ? item.item_link.url : '' ),
						hasContent = 'yes' === item.item_dropdown_content,
						icon = elementor.helpers.renderIcon( view, item.item_icon, { 'aria-hidden': true }, 'i', 'object' ) || {},
						iconActive = item.item_icon_active && item.item_icon_active.value ? elementor.helpers.renderIcon( view, item.item_icon_active, { 'aria-hidden': true }, 'i', 'object' ) : icon,
						classes = [ 'e-n-menu-title' ];
					if ( settings.hover_animation ) {
						classes.push( 'elementor-animation-' + settings.hover_animation );
					}
					classes.push( hasContent ? 'e-click' : 'link-only' );
					view.addRenderAttribute( 'item-' + key, { 'id': item.element_id ? item.element_id : 'e-n-menu-title-' + key, 'class': classes } );
					view.addRenderAttribute( 'title-' + key, {
						'class': [ 'e-n-menu-title-text' ],
						'data-binding-type': 'repeater-item',
						'data-binding-repeater-name': 'menu_items',
						'data-binding-setting': [ 'item_title' ],
						'data-binding-index': count,
						'data-binding-dynamic': 'true',
					} );
					view.addRenderAttribute( 'container-' + key, {
						'class': link ? [ 'e-n-menu-title-container', 'e-link', 'e-focus' ] : [ 'e-n-menu-title-container' ],
						'href': elementor.helpers.sanitizeUrl ? elementor.helpers.sanitizeUrl( link ) : link,
					} );
					view.addRenderAttribute( 'dropdown-' + key, {
						'id': 'e-n-menu-dropdown-icon-' + key,
						'class': [ 'e-n-menu-dropdown-icon', 'e-focus' ],
						'data-tab-index': count,
						'aria-haspopup': hasContent ? 'true' : 'false',
						'aria-expanded': 'false',
						'aria-controls': 'e-n-menu-content-' + key,
					} );
				#>
				<li class="e-n-menu-item">
					<div {{{ view.getRenderAttributeString( 'item-' + key ) }}}>
						<# if ( link ) { #><a {{{ view.getRenderAttributeString( 'container-' + key ) }}}><# } else { #><div {{{ view.getRenderAttributeString( 'container-' + key ) }}}><# } #>
						<# if ( icon.value ) { #>
							<span class="e-n-menu-icon">
								<span class="icon-active">{{{ iconActive.value }}}</span>
								<span class="icon-inactive">{{{ icon.value }}}</span>
							</span>
						<# } #>
						<span {{{ view.getRenderAttributeString( 'title-' + key ) }}}>{{{ item.item_title }}}</span>
						<# if ( link ) { #></a><# } else { #></div><# } #>
						<# if ( hasContent ) { #>
						<button {{{ view.getRenderAttributeString( 'dropdown-' + key ) }}}>
							<span class="e-n-menu-dropdown-icon-opened">{{{ dropdownIconActive.value }}}<span class="elementor-screen-only"><?php echo esc_html__( 'Close', 'openbuilder' ); ?> {{{ item.item_title }}}</span></span>
							<span class="e-n-menu-dropdown-icon-closed">{{{ dropdownIcon.value }}}<span class="elementor-screen-only"><?php echo esc_html__( 'Open', 'openbuilder' ); ?> {{{ item.item_title }}}</span></span>
						</button>
						<# } #>
					</div>
					<div class="e-n-menu-content"></div>
				</li>
				<# } ); #>
				</ul>
			</div>
		</nav>
		<?php
	}
}
