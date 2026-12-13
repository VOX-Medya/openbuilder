<?php
/**
 * Loop widget empty states for the editor preview.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$loop_titles = array(
	'loop-grid'     => __( 'Loop Grid starts with a template.', 'openbuilder' ),
	'loop-carousel' => __( 'Loop Carousel starts with a template.', 'openbuilder' ),
);

foreach ( $loop_titles as $loop_widget => $loop_title ) :
	?>
	<script type="text/template" id="tmpl-ob-<?php echo esc_attr( $loop_widget ); ?>-cta">
		<div class="ob-loop-cta">
			<div class="ob-loop-cta__content">
				<img src="<?php echo esc_url( ELEMENTOR_ASSETS_URL . 'images/information.svg' ); ?>" alt="" width="64" height="64" />
				<h3><?php echo esc_html( $loop_title ); ?></h3>
				<p><?php echo esc_html__( 'Either choose an existing template or create a new one and use it as the main item for your loop.', 'openbuilder' ); ?></p>
				<button type="button" class="elementor-button ob-loop-cta__create"><?php echo esc_html__( 'Create a template', 'openbuilder' ); ?></button>
			</div>
			<div class="ob-loop-cta__placeholder" aria-hidden="true"></div>
			<div class="ob-loop-cta__placeholder" aria-hidden="true"></div>
		</div>
	</script>
	<?php
endforeach;
