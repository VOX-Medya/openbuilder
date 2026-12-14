<?php
/**
 * Selection screen of the kit components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

use OpenBuilder\Support\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A table on Elementor > Tools > Website Templates: which components an export and an import include.
 *
 * Elementor's own kit screens (a React app) show the parts that need the premium add-on as locked, so they
 * cannot offer these choices. The table saves them per user through the REST route
 * `openbuilder/v1/kit/components`; the kit processes read them back (see Selection).
 */
final class Admin {

	/**
	 * REST namespace.
	 */
	const REST_NAMESPACE = 'openbuilder/v1';

	/**
	 * REST route.
	 */
	const REST_ROUTE = '/kit/components';

	/**
	 * Whether the hooks are in.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Hooks into WordPress, once.
	 */
	public static function register() {
		if ( self::$registered ) {
			return;
		}
		self::$registered = true;

		add_action( 'elementor/admin/after_create_settings/elementor-tools', array( __CLASS__, 'add_section' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Adds the table to the Website Templates tab, which Elementor's kit module creates.
	 *
	 * @param object $tools Elementor Tools page.
	 */
	public static function add_section( $tools ) {
		if ( ! Registry::available() || ! current_user_can( 'manage_options' ) || ! method_exists( $tools, 'get_tabs' ) || ! method_exists( $tools, 'add_section' ) ) {
			return;
		}
		$tabs = $tools->get_tabs();
		if ( ! isset( $tabs['import-export-kit'] ) ) {
			return;
		}
		$tools->add_section(
			'import-export-kit',
			'openbuilder-kit-components',
			array(
				'label'    => __( 'OpenBuilder: parts a website template carries', 'openbuilder' ),
				'callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Loads the script and the style on the Tools screen.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, 'elementor-tools' ) || ! current_user_can( 'manage_options' ) || ! Registry::available() ) {
			return;
		}

		wp_enqueue_style( 'openbuilder-kit-components', Assets::src( 'assets/css/kit-components.css' ), array(), OPENBUILDER_VERSION );
		wp_enqueue_script( 'openbuilder-kit-components', Assets::src( 'assets/js/admin/kit-components.js' ), array(), OPENBUILDER_VERSION, true );
		wp_localize_script(
			'openbuilder-kit-components',
			'obKitComponents',
			array(
				'url'   => esc_url_raw( rest_url( ltrim( self::REST_NAMESPACE . self::REST_ROUTE, '/' ) ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'dirty'  => __( 'You have unsaved changes.', 'openbuilder' ),
					'saving' => __( 'Saving…', 'openbuilder' ),
					'saved'  => __( 'The selection is saved.', 'openbuilder' ),
					'failed' => __( 'The selection could not be saved.', 'openbuilder' ),
				),
			)
		);
	}

	/**
	 * Registers the REST route.
	 */
	public static function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'rest_get' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'rest_save' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'args'                => array(
						'selection' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * Capability: manage options, as Elementor's own kit routes.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * REST: the components and the current choice.
	 *
	 * @return \WP_REST_Response
	 */
	public static function rest_get() {
		return new \WP_REST_Response( array( 'components' => Selection::describe( get_current_user_id() ) ) );
	}

	/**
	 * REST: saves the choice.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function rest_save( $request ) {
		$selection = $request->get_param( 'selection' );
		Selection::save( get_current_user_id(), is_array( $selection ) ? $selection : array() );
		return new \WP_REST_Response( array( 'components' => Selection::describe( get_current_user_id() ) ) );
	}

	/**
	 * Prints the table.
	 */
	public static function render() {
		$rows = Selection::describe( get_current_user_id() );
		if ( ! $rows ) {
			return;
		}

		$groups = array(
			'templates' => __( 'Templates', 'openbuilder' ),
			'settings'  => __( 'Settings and custom files', 'openbuilder' ),
		);
		?>
		<div id="openbuilder-kit-components" class="openbuilder-kit-components">
			<p class="description" id="openbuilder-kit-components-intro">
				<?php esc_html_e( 'Choose which of these parts go into a website template when you export one, and which are applied when you import one. Elementor’s own screens lock them, so they are chosen here. The choice is yours alone and applies to your next export or import.', 'openbuilder' ); ?>
			</p>
			<table class="widefat striped openbuilder-kit-components__table" aria-describedby="openbuilder-kit-components-intro">
				<caption class="screen-reader-text"><?php esc_html_e( 'Parts of a website template, with a choice for export and for import', 'openbuilder' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Part', 'openbuilder' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Export', 'openbuilder' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Import', 'openbuilder' ); ?></th>
					</tr>
				</thead>
				<?php
				foreach ( $groups as $group => $heading ) {
					$in_group = array_filter(
						$rows,
						static function ( $row ) use ( $group ) {
							return $row['group'] === $group;
						}
					);
					if ( ! $in_group ) {
						continue;
					}
					?>
					<tbody>
						<tr class="openbuilder-kit-components__group">
							<th scope="colgroup" colspan="3"><?php echo esc_html( $heading ); ?></th>
						</tr>
						<?php foreach ( $in_group as $row ) : ?>
							<?php self::render_row( $row ); ?>
						<?php endforeach; ?>
					</tbody>
				<?php } ?>
			</table>
			<p class="openbuilder-kit-components__actions">
				<button type="button" class="button button-secondary" data-ob-kit-save><?php esc_html_e( 'Save selection', 'openbuilder' ); ?></button>
				<span class="openbuilder-kit-components__status" role="status" aria-live="polite" data-ob-kit-status></span>
			</p>
		</div>
		<?php
	}

	/**
	 * Prints one row.
	 *
	 * @param array $row Row of Selection::describe().
	 */
	private static function render_row( array $row ) {
		$name = $row['name'];
		$id   = 'openbuilder-kit-' . $name;
		?>
		<tr>
			<th scope="row">
				<span class="openbuilder-kit-components__label"><?php echo esc_html( $row['label'] ); ?></span>
				<?php if ( '' !== $row['description'] ) : ?>
					<span class="description openbuilder-kit-components__description" id="<?php echo esc_attr( $id ); ?>-desc"><?php echo esc_html( $row['description'] ); ?></span>
				<?php endif; ?>
				<?php if ( $row['explicit_import'] || $row['explicit_export'] ) : ?>
					<span class="description openbuilder-kit-components__warning" id="<?php echo esc_attr( $id ); ?>-warn"><?php esc_html_e( 'Off unless you tick it here. Imported code runs on your site’s pages.', 'openbuilder' ); ?></span>
				<?php endif; ?>
			</th>
			<?php
			foreach ( array(
				Component_Interface::CONTEXT_EXPORT => __( 'Export', 'openbuilder' ),
				Component_Interface::CONTEXT_IMPORT => __( 'Import', 'openbuilder' ),
			) as $context => $verb ) :
				$described = trim( ( '' !== $row['description'] ? $id . '-desc ' : '' ) . ( ( $row['explicit_import'] || $row['explicit_export'] ) ? $id . '-warn' : '' ) );
				?>
				<td>
					<input type="checkbox" id="<?php echo esc_attr( $id . '-' . $context ); ?>" data-ob-kit-component="<?php echo esc_attr( $name ); ?>" data-ob-kit-context="<?php echo esc_attr( $context ); ?>"<?php checked( (bool) $row[ $context ] ); ?><?php echo '' !== $described ? ' aria-describedby="' . esc_attr( $described ) . '"' : ''; ?> />
					<label for="<?php echo esc_attr( $id . '-' . $context ); ?>" class="screen-reader-text">
						<?php
						/* translators: 1: Export or Import, 2: name of the part. */
						echo esc_html( sprintf( __( '%1$s: %2$s', 'openbuilder' ), $verb, $row['label'] ) );
						?>
					</label>
				</td>
			<?php endforeach; ?>
		</tr>
		<?php
	}
}
