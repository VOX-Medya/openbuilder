<?php
get_header();
$ob_location = is_singular() ? 'single' : 'archive';
if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( $ob_location ) ) {
	echo '<main class="theme-main">';
	while ( have_posts() ) {
		the_post();
		echo '<article><h2>' . esc_html( get_the_title() ) . '</h2>';
		the_content();
		echo '</article>';
	}
	echo '</main>';
}
get_footer();
