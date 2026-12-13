<?php
/**
 * Admin screens for custom code snippets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu entry, list columns and meta boxes with the code editor, the conditions,
 * location, priority and options. Saves the same meta keys the front end reads.
 */
class Custom_Code_Admin {

	const NONCE = 'openbuilder_custom_code';

	/**
	 * Hooks into the admin.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 51 );
		add_action( 'add_meta_boxes_' . Custom_Code::CPT, array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . Custom_Code::CPT, array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_' . Custom_Code::CPT . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . Custom_Code::CPT . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );

		// Elementor's sidebar: our snippet list instead of the free plugin's upgrade page.
		add_action( 'elementor/editor-one/menu/register', array( $this, 'register_editor_one_menu' ), 20 );
		add_action( 'admin_init', array( $this, 'redirect_upgrade_page' ) );
	}

	/**
	 * Adds "Code" to Elementor's sidebar and hides the free plugin's upgrade item.
	 *
	 * @param object $menu Elementor's menu data provider.
	 */
	public function register_editor_one_menu( $menu ) {
		if ( ! class_exists( Custom_Code_Menu_Item::class ) || ! is_object( $menu ) || ! method_exists( $menu, 'register_menu' ) ) {
			return;
		}
		$menu->register_menu( new Custom_Code_Menu_Item() );
		$menu->register_menu( new Custom_Code_Menu_Item( Custom_Code_Menu_Item::PROMOTION_SLUG ) );
	}

	/**
	 * Sends the old upgrade page address (bookmarks, Finder) to the snippet list.
	 */
	public function redirect_upgrade_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'elementor_custom_code' !== $page || ! current_user_can( Custom_Code::CAPABILITY ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . Custom_Code::CPT ) );
		exit;
	}

	/**
	 * Adds "Custom Code" under the Elementor menu, or Tools when it is missing.
	 */
	public function add_menu() {
		add_submenu_page(
			'openbuilder',
			esc_html__( 'Custom Code', 'openbuilder' ),
			esc_html__( 'Custom Code', 'openbuilder' ),
			Custom_Code::CAPABILITY,
			'edit.php?post_type=' . Custom_Code::CPT
		);
	}

	/**
	 * Registers the meta boxes.
	 */
	public function add_meta_boxes() {
		remove_meta_box( 'authordiv', Custom_Code::CPT, 'normal' );
		add_meta_box( 'openbuilder-custom-code', esc_html__( 'Code', 'openbuilder' ), array( $this, 'render_code_box' ), Custom_Code::CPT, 'normal', 'high' );
		add_meta_box( 'openbuilder-custom-code-conditions', esc_html__( 'Conditions', 'openbuilder' ), array( $this, 'render_conditions_box' ), Custom_Code::CPT, 'normal', 'high' );
		add_meta_box( 'openbuilder-custom-code-settings', esc_html__( 'Where it runs', 'openbuilder' ), array( $this, 'render_settings_box' ), Custom_Code::CPT, 'side' );
	}

	/**
	 * Code editor on the snippet screen.
	 *
	 * @param string $hook Admin page.
	 */
	public function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || Custom_Code::CPT !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$settings = wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
		if ( false !== $settings ) {
			wp_add_inline_script( 'code-editor', sprintf( 'jQuery( function () { wp.codeEditor.initialize( "openbuilder-custom-code-field", %s ); } );', wp_json_encode( $settings ) ) );
		}
	}

	/**
	 * Code field.
	 *
	 * @param \WP_Post $post Snippet.
	 */
	public function render_code_box( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		?>
		<p class="description"><?php esc_html_e( 'HTML, scripts, styles or meta tags. The code is printed exactly as written.', 'openbuilder' ); ?></p>
		<textarea id="openbuilder-custom-code-field" name="openbuilder_code" rows="16" class="widefat code"><?php echo esc_textarea( (string) get_post_meta( $post->ID, '_elementor_code', true ) ); ?></textarea>
		<?php
	}

	/**
	 * Pages the snippet runs on: the same rule picker as on the Theme Builder screen. Without its script
	 * (or with the Theme Builder module off) the rules are typed as text, one per line.
	 *
	 * @param \WP_Post $post Snippet.
	 */
	public function render_conditions_box( $post ) {
		$conditions = (array) get_post_meta( $post->ID, '_elementor_conditions', true );
		?>
		<div class="ob-rules-field" data-ob-rules-field="openbuilder-code-conditions" hidden>
			<p class="description"><?php esc_html_e( 'Choose the pages this code runs on. With no condition it runs on every page.', 'openbuilder' ); ?></p>
			<ol class="ob-rules" data-rules></ol>
			<p><button type="button" class="ob-button ob-button--ghost" data-add-rule><?php esc_html_e( 'Add a condition', 'openbuilder' ); ?></button></p>
		</div>
		<div data-ob-rules-fallback>
			<label class="screen-reader-text" for="openbuilder-code-conditions"><?php esc_html_e( 'Conditions', 'openbuilder' ); ?></label>
			<textarea id="openbuilder-code-conditions" name="openbuilder_conditions" rows="4" class="widefat code" placeholder="include/general"><?php echo esc_textarea( implode( "\n", array_filter( $conditions, 'is_string' ) ) ); ?></textarea>
			<span class="description"><?php esc_html_e( 'One rule per line, for example include/general, include/singular/page/12 or exclude/archive. Empty: every page.', 'openbuilder' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Location, priority and options.
	 *
	 * @param \WP_Post $post Snippet.
	 */
	public function render_settings_box( $post ) {
		$location = get_post_meta( $post->ID, '_elementor_location', true );
		$priority = (int) get_post_meta( $post->ID, '_elementor_priority', true );
		$options  = (array) get_post_meta( $post->ID, '_elementor_extra_options', true );
		?>
		<p>
			<label for="openbuilder-code-location"><strong><?php esc_html_e( 'Location', 'openbuilder' ); ?></strong></label><br>
			<select id="openbuilder-code-location" name="openbuilder_location" class="widefat">
				<?php foreach ( Custom_Code::locations() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $location ? $location : Custom_Code::LOCATION_HEAD, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="openbuilder-code-priority"><strong><?php esc_html_e( 'Priority', 'openbuilder' ); ?></strong></label><br>
			<select id="openbuilder-code-priority" name="openbuilder_priority">
				<?php for ( $i = 1; $i <= 10; $i++ ) : ?>
					<option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( $priority ? $priority : 1, $i ); ?>><?php echo esc_html( (string) $i ); ?></option>
				<?php endfor; ?>
			</select>
			<span class="description"><?php esc_html_e( '1 prints first.', 'openbuilder' ); ?></span>
		</p>
		<p>
			<label><input type="checkbox" name="openbuilder_ensure_jquery" value="1" <?php checked( in_array( 'ensure_jquery', $options, true ) ); ?>> <?php esc_html_e( 'Load jQuery before this code', 'openbuilder' ); ?></label>
		</p>
		<?php
	}

	/**
	 * Saves the snippet fields.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE . '_nonce' ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ! current_user_can( Custom_Code::CAPABILITY ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$location = isset( $_POST['openbuilder_location'] ) ? sanitize_text_field( wp_unslash( $_POST['openbuilder_location'] ) ) : '';
		if ( ! isset( Custom_Code::locations()[ $location ] ) ) {
			$location = Custom_Code::LOCATION_HEAD;
		}
		update_post_meta( $post_id, '_elementor_location', $location );

		$priority = isset( $_POST['openbuilder_priority'] ) ? absint( $_POST['openbuilder_priority'] ) : 1;
		update_post_meta( $post_id, '_elementor_priority', (string) min( 10, max( 1, $priority ) ) );

		if ( isset( $_POST['openbuilder_code'] ) ) {
			$code = wp_unslash( $_POST['openbuilder_code'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below for users without unfiltered_html.
			update_post_meta( $post_id, '_elementor_code', wp_slash( Custom_Code::sanitize_code( $code ) ) );
		}

		update_post_meta( $post_id, '_elementor_extra_options', empty( $_POST['openbuilder_ensure_jquery'] ) ? array() : array( 'ensure_jquery' ) );
		update_post_meta( $post_id, '_elementor_template_type', Custom_Code::DOCUMENT_TYPE );

		$lines      = isset( $_POST['openbuilder_conditions'] ) ? explode( "\n", sanitize_textarea_field( wp_unslash( $_POST['openbuilder_conditions'] ) ) ) : array();
		$conditions = array();
		foreach ( $lines as $line ) {
			$line = trim( $line, " \t\r/" );
			if ( preg_match( '#^(include|exclude)/[a-z0-9_\-]+(/[a-z0-9_\-]+(/\d+)?)?$#', $line ) ) {
				$conditions[] = $line;
			}
		}

		if ( $conditions ) {
			update_post_meta( $post_id, '_elementor_conditions', $conditions );
		} else {
			delete_post_meta( $post_id, '_elementor_conditions' );
		}

		$compat = \OpenBuilder\Plugin::instance()->compat();
		if ( $compat && $compat->has_theme_builder() ) {
			\OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
		}
	}

	/**
	 * List columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$new      = array(
			'ob_location' => esc_html__( 'Location', 'openbuilder' ),
			'ob_priority' => esc_html__( 'Priority', 'openbuilder' ),
			'ob_rules'    => esc_html__( 'Conditions', 'openbuilder' ),
		);
		$position = array_search( 'author', array_keys( $columns ), true );
		$position = false === $position ? count( $columns ) : $position + 1;
		return array_merge( array_slice( $columns, 0, $position ), $new, array_slice( $columns, $position ) );
	}

	/**
	 * List column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public function column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'ob_location':
				$locations = Custom_Code::locations();
				$location  = get_post_meta( $post_id, '_elementor_location', true );
				echo esc_html( isset( $locations[ $location ] ) ? $locations[ $location ] : $location );
				break;
			case 'ob_priority':
				echo esc_html( (string) get_post_meta( $post_id, '_elementor_priority', true ) );
				break;
			case 'ob_rules':
				$conditions = (array) get_post_meta( $post_id, '_elementor_conditions', true );
				$conditions = array_filter( $conditions, 'is_string' );
				$conditions = array_filter( $conditions, 'strlen' );
				if ( ! $conditions ) {
					// A snippet without conditions runs on every page (see Custom_Code::print_location()).
					echo '<ul class="ob-chips ob-chips--cell"><li class="ob-chip ob-chip--include">' . esc_html__( 'Entire Site', 'openbuilder' ) . '</li></ul>';
					break;
				}
				echo '<ul class="ob-chips ob-chips--cell">';
				foreach ( \OpenBuilder\Admin\ViewContext::chips_from_strings( $conditions ) as $chip ) {
					$label = 'exclude' === $chip['type'] ? sprintf( /* translators: %s: condition label, such as "Page: Sample". */ __( 'Exclude: %s', 'openbuilder' ), $chip['label'] ) : $chip['label'];
					echo '<li class="ob-chip ob-chip--' . esc_attr( $chip['type'] ) . '">' . esc_html( $label ) . '</li>';
				}
				echo '</ul>';
				break;
		}
	}
}
