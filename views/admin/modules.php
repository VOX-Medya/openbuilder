<?php
/**
 * Modules.
 *
 * @package OpenBuilder
 * @var \OpenBuilder\Admin\ViewContext $ob
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<main class="ob-page">
	<div class="ob-page__head">
		<div>
			<h1><?php esc_html_e( 'Modules', 'openbuilder' ); ?></h1>
			<p class="ob-muted"><?php esc_html_e( 'Switch off what you do not use. Content saved with a switched-off module stays in the database and comes back when you switch it on.', 'openbuilder' ); ?></p>
		</div>
	</div>
	<?php if ( 'coexist' === $ob->mode() ) : ?>
		<div class="ob-notice ob-tone--sky"><?php $ob->icon( 'info', '', 18 ); ?><span><?php esc_html_e( 'The premium add-on is active, so these switches take effect once it is switched off.', 'openbuilder' ); ?></span></div>
	<?php endif; ?>
	<?php
	// Modules that have a screen of their own: where "Open" leads.
	$ob_screens = array(
		'theme-builder'    => 'admin.php?page=openbuilder-theme-builder',
		'template-library' => 'edit.php?post_type=elementor_library&tabs_group=library',
		'forms'            => 'admin.php?page=openbuilder-submissions',
		'popups'           => 'edit.php?post_type=elementor_library&tabs_group=popup&elementor_library_type=popup',
		'custom-code'      => 'edit.php?post_type=elementor_snippet',
	);
	?>
	<section class="ob-grid ob-grid--3">
		<?php foreach ( $ob->modules->definitions() as $ob_slug => $ob_module ) : ?>
			<?php
			$ob_planned = 'planned' === $ob_module['status'];
			$ob_on      = $ob->modules->is_active( $ob_slug );
			?>
			<article class="ob-card ob-module<?php echo $ob_planned ? ' is-planned' : ''; ?>">
				<div class="ob-card__head">
					<span class="ob-badge-icon ob-tone--<?php echo esc_attr( $ob_module['tone'] ); ?>"><?php $ob->icon( $ob_module['icon'], '', 20 ); ?></span>
					<h2><?php echo esc_html( $ob_module['title'] ); ?></h2>
					<?php if ( $ob_planned ) : ?>
						<span class="ob-pill ob-pill--lemon"><?php esc_html_e( 'Coming soon', 'openbuilder' ); ?></span>
					<?php else : ?>
						<label class="ob-switch">
							<input type="checkbox" data-module="<?php echo esc_attr( $ob_slug ); ?>" <?php checked( $ob_on ); ?>>
							<span class="ob-switch__track" aria-hidden="true"></span>
							<span class="screen-reader-text"><?php echo esc_html( $ob_module['title'] ); ?></span>
						</label>
					<?php endif; ?>
				</div>
				<p class="ob-muted"><?php echo esc_html( $ob_module['description'] ); ?></p>
				<?php if ( $ob_on && ! $ob_planned && 'coexist' !== $ob->mode() && isset( $ob_screens[ $ob_slug ] ) ) : ?>
					<p class="ob-module__open"><a class="ob-button ob-button--soft" href="<?php echo esc_url( admin_url( $ob_screens[ $ob_slug ] ) ); ?>">
						<?php
						/* translators: %s: module name. */
						echo esc_html( sprintf( __( 'Open %s', 'openbuilder' ), $ob_module['title'] ) );
						?>
					</a></p>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>

		<article class="ob-card ob-module" id="ob-display-conditions">
			<div class="ob-card__head">
				<span class="ob-badge-icon ob-tone--sky"><?php $ob->icon( 'filter', '', 20 ); ?></span>
				<h2><?php esc_html_e( 'Display Conditions', 'openbuilder' ); ?></h2>
				<span class="ob-pill ob-pill--mint"><?php esc_html_e( 'On', 'openbuilder' ); ?></span>
			</div>
			<p class="ob-muted"><?php esc_html_e( 'Show or hide any element by user, date, archive and other rules. Edit conditions from the element Advanced tab in the editor.', 'openbuilder' ); ?></p>
		</article>
	</section>
</main>
