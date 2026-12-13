<?php
/**
 * Theme Builder overview.
 *
 * @package OpenBuilder
 * @var \OpenBuilder\Admin\ViewContext $ob
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $ob->theme_builder_active() ) :
	$ob_mode = $ob->mode_info();
	?>
	<main class="ob-page">
		<section class="ob-empty ob-tone--<?php echo esc_attr( $ob_mode['tone'] ); ?>">
			<?php $ob->icon( $ob_mode['icon'], 'ob-empty__icon', 40 ); ?>
			<h1><?php esc_html_e( 'The Theme Builder is resting', 'openbuilder' ); ?></h1>
			<p><?php echo esc_html( $ob_mode['text'] ); ?></p>
		</section>
	</main>
	<?php
	return;
endif;

$ob_groups = $ob->templates_by_type();
$ob_tabs   = $ob->template_tabs();
?>
<main class="ob-page">
	<div class="ob-page__head">
		<div>
			<h1><?php esc_html_e( 'Theme Builder', 'openbuilder' ); ?></h1>
			<p class="ob-muted"><?php esc_html_e( 'Every part of your site in one place. Pick a template to edit it, or choose where it shows.', 'openbuilder' ); ?></p>
		</div>
	</div>

	<?php
	// Types shown on the page; generic types only show when used.
	$ob_visible = array();
	$ob_total   = 0;
	foreach ( $ob_tabs as $ob_type => $ob_tab ) {
		$ob_count = isset( $ob_groups[ $ob_type ] ) ? count( $ob_groups[ $ob_type ] ) : 0;
		if ( 0 === $ob_count && in_array( $ob_type, array( 'single', 'section' ), true ) ) {
			continue;
		}
		$ob_visible[ $ob_type ] = $ob_count;
		$ob_total              += $ob_count;
	}
	?>
	<nav class="ob-tb-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Template types', 'openbuilder' ); ?>" data-tb-tabs>
		<a class="ob-tb-tabs__tab is-active" role="tab" aria-selected="true" href="#all" data-tb-filter="all"><?php esc_html_e( 'All', 'openbuilder' ); ?> <span class="ob-count"><?php echo esc_html( number_format_i18n( $ob_total ) ); ?></span></a>
		<?php foreach ( $ob_visible as $ob_type => $ob_count ) : ?>
			<a class="ob-tb-tabs__tab" role="tab" aria-selected="false" href="#<?php echo esc_attr( $ob_type ); ?>" data-tb-filter="<?php echo esc_attr( $ob_type ); ?>"><?php echo esc_html( $ob_tabs[ $ob_type ][0] ); ?> <span class="ob-count"><?php echo esc_html( number_format_i18n( $ob_count ) ); ?></span></a>
		<?php endforeach; ?>
	</nav>

	<div class="ob-tb">
		<?php foreach ( $ob_visible as $ob_type => $ob_count ) : ?>
			<?php
			$ob_tab   = $ob_tabs[ $ob_type ];
			$ob_items = isset( $ob_groups[ $ob_type ] ) ? $ob_groups[ $ob_type ] : array();
			?>
			<section class="ob-tb__group" id="ob-type-<?php echo esc_attr( $ob_type ); ?>" data-tb-type="<?php echo esc_attr( $ob_type ); ?>">
				<div class="ob-tb__group-head">
					<span class="ob-badge-icon ob-tone--<?php echo esc_attr( $ob_tab[2] ); ?>"><?php $ob->icon( $ob_tab[1], '', 20 ); ?></span>
					<h2><?php echo esc_html( $ob_tab[0] ); ?></h2>
					<span class="ob-count"><?php echo esc_html( number_format_i18n( count( $ob_items ) ) ); ?></span>
					<a class="ob-button ob-button--ghost" href="<?php echo esc_url( $ob->create_url( $ob_type ) ); ?>"><?php $ob->icon( 'add', '', 16 ); ?><?php esc_html_e( 'Add new', 'openbuilder' ); ?></a>
				</div>

				<?php if ( empty( $ob_items ) ) : ?>
					<p class="ob-tb__none"><?php esc_html_e( 'Nothing here yet.', 'openbuilder' ); ?></p>
				<?php else : ?>
					<ul class="ob-tb__list">
						<?php foreach ( $ob_items as $ob_post ) : ?>
							<?php $ob_chips = $ob->condition_chips( $ob_post->ID ); ?>
							<li class="ob-template" data-template-id="<?php echo esc_attr( $ob_post->ID ); ?>">
								<div class="ob-template__main">
									<div class="ob-template__title">
										<strong><?php echo esc_html( get_the_title( $ob_post ) ? get_the_title( $ob_post ) : __( '(no title)', 'openbuilder' ) ); ?></strong>
										<?php if ( 'publish' !== $ob_post->post_status ) : ?>
											<span class="ob-pill ob-pill--lemon"><?php echo esc_html( get_post_status_object( $ob_post->post_status )->label ); ?></span>
										<?php endif; ?>
									</div>
									<ul class="ob-chips" data-chips>
										<?php if ( empty( $ob_chips ) ) : ?>
											<li class="ob-chip ob-chip--none"><?php esc_html_e( 'Not shown anywhere yet', 'openbuilder' ); ?></li>
										<?php endif; ?>
										<?php foreach ( $ob_chips as $ob_chip ) : ?>
											<li class="ob-chip ob-chip--<?php echo esc_attr( $ob_chip['type'] ); ?>">
												<?php $ob->icon( $ob_chip['type'], '', 14 ); ?>
												<span><?php echo esc_html( $ob_chip['label'] ); ?></span>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
								<div class="ob-template__actions">
									<?php if ( 'section' !== $ob_type ) : ?>
										<button type="button" class="ob-button ob-button--soft" data-edit-conditions="<?php echo esc_attr( $ob_post->ID ); ?>" data-title="<?php echo esc_attr( get_the_title( $ob_post ) ); ?>"><?php $ob->icon( 'filter', '', 16 ); ?><?php esc_html_e( 'Conditions', 'openbuilder' ); ?></button>
									<?php endif; ?>
									<a class="ob-button ob-button--primary" href="<?php echo esc_url( $ob->edit_url( $ob_post->ID ) ); ?>"><?php $ob->icon( 'edit', '', 16 ); ?><?php esc_html_e( 'Edit', 'openbuilder' ); ?></a>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>

	<dialog class="ob-dialog" id="ob-conditions-dialog" aria-labelledby="ob-conditions-title">
		<form method="dialog" class="ob-dialog__inner">
			<header class="ob-dialog__head">
				<span class="ob-badge-icon ob-tone--lavender"><?php $ob->icon( 'filter', '', 20 ); ?></span>
				<div>
					<h2 id="ob-conditions-title"><?php esc_html_e( 'Where should this template show?', 'openbuilder' ); ?></h2>
					<p class="ob-muted" data-dialog-subtitle></p>
				</div>
				<button type="submit" value="cancel" class="ob-icon-button" aria-label="<?php esc_attr_e( 'Close', 'openbuilder' ); ?>"><?php $ob->icon( 'close', '', 20 ); ?></button>
			</header>
			<div class="ob-dialog__body">
				<ol class="ob-rules" data-rules></ol>
				<button type="button" class="ob-button ob-button--ghost" data-add-rule><?php $ob->icon( 'add', '', 16 ); ?><?php esc_html_e( 'Add a condition', 'openbuilder' ); ?></button>
				<div class="ob-notice ob-tone--peach" data-conflicts hidden></div>
			</div>
			<footer class="ob-dialog__foot">
				<button type="submit" value="cancel" class="ob-button ob-button--ghost"><?php esc_html_e( 'Cancel', 'openbuilder' ); ?></button>
				<button type="button" class="ob-button ob-button--primary" data-save-rules><?php $ob->icon( 'check', '', 16 ); ?><?php esc_html_e( 'Save', 'openbuilder' ); ?></button>
			</footer>
		</form>
	</dialog>
</main>
