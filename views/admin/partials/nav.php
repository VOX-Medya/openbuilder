<?php
/**
 * Left vertical navigation (Elementor-style admin shell).
 *
 * @package OpenBuilder
 * @var \OpenBuilder\Admin\ViewContext $ob
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<aside class="ob-sidenav" aria-label="<?php esc_attr_e( 'OpenBuilder', 'openbuilder' ); ?>">
	<div class="ob-sidenav__brand">
		<span class="ob-sidenav__mark"><?php $ob->icon( 'logo', '', 22 ); ?></span>
		<span class="ob-sidenav__name"><?php esc_html_e( 'OpenBuilder', 'openbuilder' ); ?></span>
	</div>
	<nav class="ob-sidenav__nav">
		<?php foreach ( $ob->nav_items() as $ob_item ) : ?>
			<?php
			$ob_active = $ob->is_nav_active( $ob_item );
			$ob_icon   = isset( $ob_item['icon'] ) ? $ob_item['icon'] : 'dashicons-admin-generic';
			?>
			<a
				class="ob-sidenav__item<?php echo $ob_active ? ' is-active' : ''; ?>"
				data-ob-nav-id="<?php echo esc_attr( $ob_item['id'] ); ?>"
				href="<?php echo esc_url( $ob_item['url'] ); ?>"
				<?php echo $ob_active ? ' aria-current="page"' : ''; ?>
			>
				<span class="ob-sidenav__icon dashicons <?php echo esc_attr( $ob_icon ); ?>" aria-hidden="true"></span>
				<span class="ob-sidenav__label"><?php echo esc_html( $ob_item['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
</aside>
