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
		<section class="ob-empty">
			<?php $ob->icon( $ob_mode['icon'], 'ob-empty__icon', 40 ); ?>
			<h2><?php esc_html_e( 'The Theme Builder is resting', 'openbuilder' ); ?></h2>
			<p><?php echo esc_html( $ob_mode['text'] ); ?></p>
		</section>
	</main>
	<?php
	return;
endif;

$ob_groups  = $ob->templates_by_type();
$ob_tabs    = $ob->template_tabs();
$ob_choices = $ob->new_template_choices();
$ob_trashed = $ob->trashed_templates();
$ob_notice  = $ob->trash_notice();
$ob_langs   = $ob->languages();
$ob_lang    = $ob->current_language();
?>
<main class="ob-page">
	<?php if ( $ob_notice ) : ?>
		<div class="ob-notice ob-tone--mint ob-tb-notice" role="status">
			<?php $ob->icon( 'check', '', 18 ); ?>
			<span><?php echo esc_html( $ob_notice['text'] ); ?></span>
			<?php if ( $ob_notice['undo'] ) : ?>
				<a class="ob-tb-notice__undo" href="<?php echo esc_url( $ob_notice['undo'] ); ?>"><?php esc_html_e( 'Undo', 'openbuilder' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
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
		<a class="ob-tb-tabs__tab is-active" role="tab" aria-selected="true" href="#all" data-tb-filter="all"><?php $ob->icon( 'theme-builder', 'ob-tb-tabs__icon', 16 ); ?><?php esc_html_e( 'All', 'openbuilder' ); ?> <span class="ob-count"><?php echo esc_html( number_format_i18n( $ob_total ) ); ?></span></a>
		<?php foreach ( $ob_visible as $ob_type => $ob_count ) : ?>
			<a class="ob-tb-tabs__tab" role="tab" aria-selected="false" href="#<?php echo esc_attr( $ob_type ); ?>" data-tb-filter="<?php echo esc_attr( $ob_type ); ?>"><?php $ob->icon( $ob_tabs[ $ob_type ][1], 'ob-tb-tabs__icon', 16 ); ?><?php echo esc_html( $ob_tabs[ $ob_type ][0] ); ?> <span class="ob-count"><?php echo esc_html( number_format_i18n( $ob_count ) ); ?></span></a>
		<?php endforeach; ?>
		<?php if ( $ob_trashed ) : ?>
			<a class="ob-tb-tabs__tab ob-tb-tabs__tab--trash" role="tab" aria-selected="false" href="#trash" data-tb-filter="trash"><?php $ob->icon( 'trash', 'ob-tb-tabs__icon', 16 ); ?><?php esc_html_e( 'Trash', 'openbuilder' ); ?> <span class="ob-count"><?php echo esc_html( number_format_i18n( count( $ob_trashed ) ) ); ?></span></a>
		<?php endif; ?>
	</nav>

	<?php if ( $ob_langs ) : ?>
		<?php $ob_lang_counts = $ob->language_counts(); ?>
		<nav class="ob-tb-langs" aria-label="<?php esc_attr_e( 'Template languages', 'openbuilder' ); ?>">
			<?php $ob->icon( 'globe', 'ob-tb-langs__icon', 16 ); ?>
			<a class="ob-tb-langs__item<?php echo 'all' === $ob_lang ? ' is-active' : ''; ?>" href="<?php echo esc_url( $ob->language_url( 'all' ) ); ?>" data-ob-lang<?php echo 'all' === $ob_lang ? ' aria-current="true"' : ''; ?>><?php esc_html_e( 'All languages', 'openbuilder' ); ?> <span class="ob-count"><?php echo esc_html( number_format_i18n( $ob_lang_counts['all'] ) ); ?></span></a>
			<?php foreach ( $ob_langs as $ob_code => $ob_language ) : ?>
				<a class="ob-tb-langs__item<?php echo $ob_code === $ob_lang ? ' is-active' : ''; ?>" href="<?php echo esc_url( $ob->language_url( $ob_code ) ); ?>" title="<?php echo esc_attr( $ob_language['name'] ); ?>" data-ob-lang<?php echo $ob_code === $ob_lang ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $ob_language['label'] ); ?> <span class="ob-count"><?php echo esc_html( number_format_i18n( $ob_lang_counts[ $ob_code ] ) ); ?></span></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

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
					<a class="ob-button ob-button--ghost" href="<?php echo esc_url( $ob->create_url( $ob_type ) ); ?>" data-ob-new-template="<?php echo esc_attr( $ob_type ); ?>"><?php esc_html_e( 'Add new', 'openbuilder' ); ?></a>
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
										<?php
										$ob_own = $ob_langs ? $ob->post_language( $ob_post->ID ) : '';
										if ( isset( $ob_langs[ $ob_own ] ) ) :
											?>
											<span class="ob-lang ob-lang--own" title="<?php echo esc_attr( $ob_langs[ $ob_own ]['name'] ); ?>">
												<?php if ( $ob_langs[ $ob_own ]['flag'] ) : ?>
													<img class="ob-lang__flag" src="<?php echo esc_url( $ob_langs[ $ob_own ]['flag'] ); ?>" alt="" width="16" height="12">
												<?php endif; ?>
												<?php echo esc_html( $ob_langs[ $ob_own ]['label'] ); ?>
											</span>
											<?php
											$ob_translations = $ob->translations( $ob_post->ID );
											?>
											<span class="ob-lang-others">
												<?php
												foreach ( $ob_langs as $ob_code => $ob_language ) :
													if ( $ob_code === $ob_own ) {
														continue;
													}
													?>
													<?php
													$ob_flag = $ob_language['flag'] ? '<img class="ob-lang__flag" src="' . esc_url( $ob_language['flag'] ) . '" alt="" width="16" height="12">' : '';
													if ( isset( $ob_translations[ $ob_code ] ) ) :
														$ob_tr_label = sprintf( /* translators: %s: language name */ __( '%s version exists', 'openbuilder' ), $ob_language['name'] );
														?>
														<?php if ( current_user_can( 'edit_post', $ob_translations[ $ob_code ] ) ) : ?>
															<a class="ob-lang ob-lang--has" href="<?php echo esc_url( $ob->edit_url( $ob_translations[ $ob_code ] ) ); ?>" title="<?php echo esc_attr( $ob_tr_label . ' · ' . sprintf( /* translators: %s: language name */ __( 'Edit the %s version', 'openbuilder' ), $ob_language['name'] ) ); ?>"><?php echo $ob_flag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_url() above. ?><?php echo esc_html( $ob_language['label'] ); ?><?php $ob->icon( 'edit', 'ob-lang__state', 12 ); ?><span class="screen-reader-text"><?php echo esc_html( $ob_tr_label ); ?></span></a>
														<?php else : ?>
															<span class="ob-lang ob-lang--has" title="<?php echo esc_attr( $ob_tr_label ); ?>"><?php echo $ob_flag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_url() above. ?><?php echo esc_html( $ob_language['label'] ); ?><?php $ob->icon( 'edit', 'ob-lang__state', 12 ); ?><span class="screen-reader-text"><?php echo esc_html( $ob_tr_label ); ?></span></span>
														<?php endif; ?>
													<?php else : ?>
														<?php $ob_tr_label = sprintf( /* translators: %s: language name */ __( 'No %s version yet', 'openbuilder' ), $ob_language['name'] ); ?>
														<?php if ( \OpenBuilder\Admin\Template_Translation::can( $ob_post->ID ) ) : ?>
															<a class="ob-lang ob-lang--missing" href="<?php echo esc_url( \OpenBuilder\Admin\Template_Translation::url( $ob_post->ID, $ob_code ) ); ?>" title="<?php echo esc_attr( $ob_tr_label . ' · ' . sprintf( /* translators: %s: language name */ __( 'Create the %s version', 'openbuilder' ), $ob_language['name'] ) ); ?>"><?php echo $ob_flag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_url() above. ?><?php echo esc_html( $ob_language['label'] ); ?><?php $ob->icon( 'add', 'ob-lang__state', 12 ); ?><span class="screen-reader-text"><?php echo esc_html( $ob_tr_label ); ?></span></a>
														<?php else : ?>
															<span class="ob-lang ob-lang--missing" title="<?php echo esc_attr( $ob_tr_label ); ?>"><?php echo $ob_flag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_url() above. ?><?php echo esc_html( $ob_language['label'] ); ?><span class="screen-reader-text"><?php echo esc_html( $ob_tr_label ); ?></span></span>
														<?php endif; ?>
													<?php endif; ?>
												<?php endforeach; ?>
											</span>
										<?php endif; ?>
									</div>
									<ul class="ob-chips" data-chips>
										<?php if ( empty( $ob_chips ) ) : ?>
											<li class="ob-chip ob-chip--hidden"><?php $ob->icon( 'hidden', '', 14 ); ?><span><?php esc_html_e( 'Not shown anywhere yet', 'openbuilder' ); ?></span></li>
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
									<?php if ( ! in_array( $ob_type, array( 'section', 'loop-item' ), true ) ) : ?>
										<button type="button" class="ob-button ob-button--soft" data-edit-conditions="<?php echo esc_attr( $ob_post->ID ); ?>" data-title="<?php echo esc_attr( get_the_title( $ob_post ) ); ?>"><?php $ob->icon( 'filter', '', 16 ); ?><?php esc_html_e( 'Conditions', 'openbuilder' ); ?></button>
									<?php endif; ?>
									<a class="ob-button ob-button--primary" href="<?php echo esc_url( $ob->edit_url( $ob_post->ID ) ); ?>"><?php $ob->icon( 'edit', '', 16 ); ?><?php esc_html_e( 'Edit', 'openbuilder' ); ?></a>
									<?php $ob_trash_url = $ob->trash_url( $ob_post->ID ); ?>
									<?php if ( $ob_trash_url ) : ?>
										<a class="ob-icon-button ob-icon-button--danger ob-template__trash" href="<?php echo esc_url( $ob_trash_url ); ?>" data-ob-trash aria-label="<?php echo esc_attr( sprintf( /* translators: %s: template title */ __( 'Move "%s" to the trash', 'openbuilder' ), get_the_title( $ob_post ) ) ); ?>" title="<?php esc_attr_e( 'Move to trash', 'openbuilder' ); ?>"><?php $ob->icon( 'trash', '', 18 ); ?></a>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>

		<?php if ( $ob_trashed ) : ?>
			<section class="ob-tb__group ob-tb__group--trash" id="ob-type-trash" data-tb-type="trash" hidden>
				<div class="ob-tb__group-head">
					<span class="ob-badge-icon ob-tone--rose"><?php $ob->icon( 'trash', '', 20 ); ?></span>
					<h2><?php esc_html_e( 'Trash', 'openbuilder' ); ?></h2>
					<span class="ob-count"><?php echo esc_html( number_format_i18n( count( $ob_trashed ) ) ); ?></span>
				</div>
				<p class="ob-tb__hint"><?php esc_html_e( 'Templates in the trash are not shown on the site. Restore one to use it again, or delete it permanently.', 'openbuilder' ); ?></p>
				<ul class="ob-tb__list">
					<?php foreach ( $ob_trashed as $ob_post ) : ?>
						<?php
						$ob_type  = get_post_meta( $ob_post->ID, '_elementor_template_type', true );
						$ob_title = get_the_title( $ob_post ) ? get_the_title( $ob_post ) : __( '(no title)', 'openbuilder' );
						?>
						<li class="ob-template" data-template-id="<?php echo esc_attr( $ob_post->ID ); ?>">
							<div class="ob-template__main">
								<div class="ob-template__title"><strong><?php echo esc_html( $ob_title ); ?></strong></div>
								<ul class="ob-chips">
									<li class="ob-chip ob-chip--type"><?php echo esc_html( isset( $ob_tabs[ $ob_type ] ) ? $ob_tabs[ $ob_type ][0] : $ob_type ); ?></li>
								</ul>
							</div>
							<div class="ob-template__actions">
								<a class="ob-button ob-button--soft" href="<?php echo esc_url( $ob->restore_url( $ob_post->ID ) ); ?>"><?php $ob->icon( 'restore', '', 16 ); ?><?php esc_html_e( 'Restore', 'openbuilder' ); ?></a>
								<a class="ob-button ob-button--danger" href="<?php echo esc_url( $ob->delete_url( $ob_post->ID ) ); ?>" data-ob-confirm="<?php echo esc_attr( sprintf( /* translators: %s: template title */ __( 'Delete "%s" permanently? This cannot be undone.', 'openbuilder' ), $ob_title ) ); ?>"><?php $ob->icon( 'trash', '', 16 ); ?><?php esc_html_e( 'Delete permanently', 'openbuilder' ); ?></a>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>

	<?php if ( $ob_choices ) : ?>
	<dialog class="ob-dialog ob-dialog--wide ob-nt" id="ob-new-template" aria-labelledby="ob-nt-title">
		<form method="dialog" class="ob-dialog__inner">
			<header class="ob-dialog__head">
				<span class="ob-badge-icon ob-tone--lavender"><?php $ob->icon( 'add', '', 20 ); ?></span>
				<div>
					<p class="ob-nt__step" data-nt-steplabel data-step1="<?php esc_attr_e( 'Step 1 of 2', 'openbuilder' ); ?>" data-step2="<?php esc_attr_e( 'Step 2 of 2', 'openbuilder' ); ?>"><?php esc_html_e( 'Step 1 of 2', 'openbuilder' ); ?></p>
					<h2 id="ob-nt-title" data-nt-title data-step1="<?php esc_attr_e( 'What do you want to create?', 'openbuilder' ); ?>" data-step2="<?php esc_attr_e( 'Name your template', 'openbuilder' ); ?>"><?php esc_html_e( 'What do you want to create?', 'openbuilder' ); ?></h2>
				</div>
				<button type="submit" value="cancel" class="ob-icon-button" aria-label="<?php esc_attr_e( 'Close', 'openbuilder' ); ?>"><?php $ob->icon( 'close', '', 20 ); ?></button>
			</header>
			<div class="ob-dialog__body">
				<div class="ob-nt__types" data-nt-step="type">
					<?php foreach ( $ob_choices as $ob_choice_group ) : ?>
						<section class="ob-nt__group">
							<h3 class="ob-nt__group-title"><?php echo esc_html( $ob_choice_group['label'] ); ?></h3>
							<div class="ob-nt__grid">
								<?php foreach ( $ob_choice_group['items'] as $ob_choice ) : ?>
									<button type="button" class="ob-nt__type" data-nt-type="<?php echo esc_attr( $ob_choice['type'] ); ?>" data-url="<?php echo esc_url( $ob_choice['url'] ); ?>" data-label="<?php echo esc_attr( $ob_choice['title'] ); ?>">
										<span class="ob-badge-icon ob-tone--<?php echo esc_attr( $ob_choice['tone'] ); ?>"><?php $ob->icon( $ob_choice['icon'], '', 20 ); ?></span>
										<span class="ob-nt__type-text">
											<strong><?php echo esc_html( $ob_choice['title'] ); ?></strong>
											<?php if ( $ob_choice['description'] ) : ?>
												<span><?php echo esc_html( $ob_choice['description'] ); ?></span>
											<?php endif; ?>
										</span>
									</button>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
				<div class="ob-nt__name" data-nt-step="name" hidden>
					<div class="ob-nt__chosen" data-nt-chosen></div>
					<label class="ob-nt__label" for="ob-nt-name"><?php esc_html_e( 'Template name', 'openbuilder' ); ?></label>
					<input type="text" class="ob-nt__input" id="ob-nt-name" data-nt-name autocomplete="off" maxlength="200">
					<p class="ob-muted ob-nt__help"><?php esc_html_e( 'Leave it empty and Elementor names it for you. You can rename it at any time.', 'openbuilder' ); ?></p>
				</div>
			</div>
			<footer class="ob-dialog__foot">
				<button type="button" class="ob-button ob-button--ghost ob-nt__back" data-nt-back hidden><?php esc_html_e( 'Back', 'openbuilder' ); ?></button>
				<button type="submit" value="cancel" class="ob-button ob-button--ghost"><?php esc_html_e( 'Cancel', 'openbuilder' ); ?></button>
				<button type="button" class="ob-button ob-button--primary" data-nt-create hidden><?php $ob->icon( 'arrow-right', '', 16 ); ?><?php esc_html_e( 'Create template', 'openbuilder' ); ?></button>
			</footer>
		</form>
	</dialog>
	<?php endif; ?>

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
				<button type="button" class="ob-button ob-button--ghost" data-add-rule><?php esc_html_e( 'Add a condition', 'openbuilder' ); ?></button>
				<div class="ob-notice ob-tone--peach" data-conflicts hidden></div>
			</div>
			<footer class="ob-dialog__foot">
				<button type="submit" value="cancel" class="ob-button ob-button--ghost"><?php esc_html_e( 'Cancel', 'openbuilder' ); ?></button>
				<button type="button" class="ob-button ob-button--primary" data-save-rules><?php $ob->icon( 'check', '', 16 ); ?><?php esc_html_e( 'Save', 'openbuilder' ); ?></button>
			</footer>
		</form>
	</dialog>
</main>
