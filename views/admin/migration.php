<?php
/**
 * Migration report.
 *
 * @package OpenBuilder
 * @var \OpenBuilder\Admin\ViewContext $ob
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_report = \OpenBuilder\Migration\Scanner::last_report();
?>
<main class="ob-page">
	<div class="ob-page__head">
		<div>
			<h1><?php esc_html_e( 'Migration check', 'openbuilder' ); ?></h1>
			<p class="ob-muted"><?php esc_html_e( 'Scans your pages and templates for premium widgets and features, and shows which ones OpenBuilder already renders. Nothing is changed.', 'openbuilder' ); ?></p>
		</div>
		<button type="button" class="ob-button ob-button--primary" data-run-scan><?php $ob->icon( 'refresh', '', 16 ); ?><?php echo $ob_report ? esc_html__( 'Scan again', 'openbuilder' ) : esc_html__( 'Scan my site', 'openbuilder' ); ?></button>
	</div>

	<?php if ( ! $ob_report ) : ?>
		<section class="ob-empty ob-tone--mint">
			<?php $ob->icon( 'search', 'ob-empty__icon', 40 ); ?>
			<h2><?php esc_html_e( 'No scan yet', 'openbuilder' ); ?></h2>
			<p><?php esc_html_e( 'A scan reads your saved pages only. It usually takes a few seconds.', 'openbuilder' ); ?></p>
		</section>
	<?php else : ?>
		<?php
		$ob_tone = $ob_report['health'] >= 90 ? 'mint' : ( $ob_report['health'] >= 60 ? 'lemon' : 'rose' );
		?>
		<section class="ob-grid ob-grid--3">
			<div class="ob-stat ob-tone--<?php echo esc_attr( $ob_tone ); ?>">
				<?php $ob->icon( 'shield', 'ob-stat__icon', 22 ); ?>
				<span class="ob-stat__value"><?php echo esc_html( (int) $ob_report['health'] . '%' ); ?></span>
				<span class="ob-stat__label"><?php esc_html_e( 'Premium widgets OpenBuilder renders', 'openbuilder' ); ?></span>
			</div>
			<div class="ob-stat ob-tone--lavender">
				<?php $ob->icon( 'single', 'ob-stat__icon', 22 ); ?>
				<span class="ob-stat__value"><?php echo esc_html( number_format_i18n( $ob_report['posts_scanned'] ) ); ?></span>
				<span class="ob-stat__label"><?php esc_html_e( 'Pages and templates scanned', 'openbuilder' ); ?></span>
			</div>
			<div class="ob-stat ob-tone--sky">
				<?php $ob->icon( 'clock', 'ob-stat__icon', 22 ); ?>
				<span class="ob-stat__value ob-stat__value--small"><?php echo esc_html( human_time_diff( $ob_report['generated'] ) ); ?></span>
				<span class="ob-stat__label"><?php esc_html_e( 'Since the last scan', 'openbuilder' ); ?></span>
			</div>
		</section>

		<section class="ob-card">
			<div class="ob-card__head">
				<span class="ob-badge-icon ob-tone--peach"><?php $ob->icon( 'widget', '', 20 ); ?></span>
				<h2><?php esc_html_e( 'Premium widgets on this site', 'openbuilder' ); ?></h2>
			</div>
			<?php if ( empty( $ob_report['widgets'] ) ) : ?>
				<p class="ob-muted"><?php esc_html_e( 'No premium widgets found.', 'openbuilder' ); ?></p>
			<?php else : ?>
				<table class="ob-table">
					<thead><tr><th><?php esc_html_e( 'Widget', 'openbuilder' ); ?></th><th><?php esc_html_e( 'Used', 'openbuilder' ); ?></th><th><?php esc_html_e( 'Pages', 'openbuilder' ); ?></th><th><?php esc_html_e( 'Status', 'openbuilder' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $ob_report['widgets'] as $ob_name => $ob_widget ) : ?>
							<tr>
								<td><code><?php echo esc_html( $ob_name ); ?></code></td>
								<td><?php echo esc_html( number_format_i18n( $ob_widget['count'] ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( $ob_widget['posts'] ) ); ?></td>
								<td>
									<?php if ( $ob_widget['supported'] ) : ?>
										<span class="ob-chip ob-chip--include"><?php $ob->icon( 'check', '', 14 ); ?><?php esc_html_e( 'Rendered', 'openbuilder' ); ?></span>
									<?php else : ?>
										<span class="ob-chip ob-chip--pending"><?php $ob->icon( 'clock', '', 14 ); ?><?php echo esc_html( $ob_widget['wave'] ? sprintf( /* translators: %d: release wave. */ __( 'Planned, wave %d', 'openbuilder' ), $ob_widget['wave'] ) : __( 'Not planned yet', 'openbuilder' ) ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>

		<?php if ( ! empty( $ob_report['features'] ) ) : ?>
			<section class="ob-card">
				<div class="ob-card__head">
					<span class="ob-badge-icon ob-tone--sky"><?php $ob->icon( 'brush', '', 20 ); ?></span>
					<h2><?php esc_html_e( 'Premium features in use', 'openbuilder' ); ?></h2>
				</div>
				<ul class="ob-feature-list">
					<?php foreach ( $ob_report['features'] as $ob_key => $ob_feature ) : ?>
						<li><code><?php echo esc_html( $ob_key ); ?></code><span><?php echo esc_html( sprintf( /* translators: 1: uses, 2: pages. */ _n( '%1$s use on %2$s page', '%1$s uses on %2$s pages', (int) $ob_feature['count'], 'openbuilder' ), number_format_i18n( $ob_feature['count'] ), number_format_i18n( $ob_feature['posts'] ) ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</main>
