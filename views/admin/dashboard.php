<?php
/**
 * Dashboard.
 *
 * @package OpenBuilder
 * @var \OpenBuilder\Admin\ViewContext $ob
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_mode      = $ob->mode_info();
$ob_report    = \OpenBuilder\Migration\Scanner::last_report();
$ob_templates = $ob->theme_builder_active() ? $ob->templates_by_type() : array();
$ob_count     = 0;
foreach ( $ob_templates as $ob_group ) {
	$ob_count += count( $ob_group );
}
$ob_definitions = $ob->modules->definitions();
$ob_active      = 0;
foreach ( array_keys( $ob_definitions ) as $ob_slug ) {
	$ob_active += $ob->modules->is_active( $ob_slug ) ? 1 : 0;
}
$ob_features = $ob->feature_cards();
?>
<main class="ob-page">
	<?php \OpenBuilder\Admin\Support_Card::render(); ?>

	<section class="ob-hero ob-tone--<?php echo esc_attr( $ob_mode['tone'] ); ?>">
		<div class="ob-hero__icon"><?php $ob->icon( $ob_mode['icon'], '', 28 ); ?></div>
		<div class="ob-hero__body">
			<p class="ob-eyebrow"><?php esc_html_e( 'Status', 'openbuilder' ); ?></p>
			<h2 class="ob-hero__title"><?php echo esc_html( $ob_mode['label'] ); ?></h2>
			<p class="ob-hero__text"><?php echo esc_html( $ob_mode['text'] ); ?></p>
		</div>
	</section>

	<section class="ob-stats">
		<div class="ob-stat ob-tone--lavender">
			<?php $ob->icon( 'theme-builder', 'ob-stat__icon', 22 ); ?>
			<span class="ob-stat__value"><?php echo esc_html( number_format_i18n( $ob_count ) ); ?></span>
			<span class="ob-stat__label"><?php esc_html_e( 'Theme templates', 'openbuilder' ); ?></span>
		</div>
		<div class="ob-stat ob-tone--mint">
			<?php $ob->icon( 'shield', 'ob-stat__icon', 22 ); ?>
			<span class="ob-stat__value"><?php echo $ob_report ? esc_html( (int) $ob_report['health'] . '%' ) : '&ndash;'; ?></span>
			<span class="ob-stat__label"><?php esc_html_e( 'Widgets covered', 'openbuilder' ); ?></span>
			<?php if ( ! $ob_report && current_user_can( 'manage_options' ) ) : ?>
				<a class="ob-stat__link" href="<?php echo esc_url( $ob->url( 'openbuilder-migration' ) ); ?>"><?php esc_html_e( 'Run the first scan', 'openbuilder' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="ob-stat ob-tone--sky">
			<?php $ob->icon( 'modules', 'ob-stat__icon', 22 ); ?>
			<span class="ob-stat__value"><?php echo esc_html( $ob_active . ' / ' . count( $ob_definitions ) ); ?></span>
			<span class="ob-stat__label"><?php esc_html_e( 'Modules on', 'openbuilder' ); ?></span>
		</div>
	</section>

	<section class="ob-page__head">
		<div>
			<h2><?php esc_html_e( 'Features', 'openbuilder' ); ?></h2>
			<p class="ob-muted"><?php esc_html_e( 'Everything OpenBuilder gives you for free. Open a feature or check whether its module is on.', 'openbuilder' ); ?></p>
		</div>
	</section>

	<section class="ob-grid ob-grid--3">
		<?php foreach ( $ob_features as $ob_feature ) : ?>
			<article class="ob-card ob-feature-card<?php echo ! empty( $ob_feature['planned'] ) ? ' is-planned' : ''; ?>">
				<div class="ob-card__head">
					<span class="ob-badge-icon ob-tone--<?php echo esc_attr( $ob_feature['tone'] ); ?>"><?php $ob->icon( $ob_feature['icon'], '', 20 ); ?></span>
					<h2><?php echo esc_html( $ob_feature['title'] ); ?></h2>
					<?php if ( ! empty( $ob_feature['planned'] ) ) : ?>
						<span class="ob-pill ob-pill--lemon"><?php esc_html_e( 'Coming soon', 'openbuilder' ); ?></span>
					<?php elseif ( ! empty( $ob_feature['download'] ) ) : ?>
						<span class="ob-pill ob-pill--muted"><?php esc_html_e( 'Not installed', 'openbuilder' ); ?></span>
					<?php elseif ( ! empty( $ob_feature['active'] ) ) : ?>
						<span class="ob-pill ob-pill--mint"><?php esc_html_e( 'On', 'openbuilder' ); ?></span>
					<?php else : ?>
						<span class="ob-pill ob-pill--muted"><?php esc_html_e( 'Off', 'openbuilder' ); ?></span>
					<?php endif; ?>
				</div>
				<p class="ob-muted"><?php echo esc_html( $ob_feature['description'] ); ?></p>
				<?php if ( ! empty( $ob_feature['download'] ) ) : ?>
					<p class="ob-module__open">
						<a class="ob-button ob-button--soft" href="<?php echo esc_url( $ob_feature['download'] ); ?>" target="_blank" rel="noopener noreferrer"><?php $ob->icon( 'download', '', 16 ); ?><?php esc_html_e( 'Download', 'openbuilder' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'openbuilder' ); ?></span></a>
					</p>
				<?php elseif ( ! empty( $ob_feature['url'] ) && empty( $ob_feature['planned'] ) ) : ?>
					<p class="ob-module__open">
						<a class="ob-button ob-button--soft" href="<?php echo esc_url( $ob_feature['url'] ); ?>"><?php esc_html_e( 'Open', 'openbuilder' ); ?></a>
					</p>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</section>
</main>
