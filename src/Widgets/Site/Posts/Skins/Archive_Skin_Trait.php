<?php
/**
 * Archive variant of a listing skin.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the main query, prints a message when it is empty and reuses the CSS
 * classes of the matching posts skin.
 */
trait Archive_Skin_Trait {

	/**
	 * Posts per page comes from the reading settings.
	 */
	protected function register_post_count_control() {}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$this->parent->query_posts();
		$query = $this->parent->get_query();

		if ( $query->found_posts ) {
			parent::render();
			return;
		}

		$this->render_loop_header();

		/**
		 * Filters whether the "nothing found" message is escaped while the pro-hooks module is active.
		 *
		 * @param bool $escape Whether to escape.
		 */
		$escape  = \OpenBuilder\Compat\ProHooks::filter( 'elementor_pro/theme_builder/archive/escape_nothing_found_message', true );
		$message = $this->parent->get_settings_for_display( 'nothing_found_message' );
		?>
			<div class="elementor-posts-nothing-found">
				<?php echo $escape ? esc_html( $message ) : $message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Unescaped only when a filter asks for it. ?>
			</div>
		<?php
		$this->render_loop_footer();
	}
}
