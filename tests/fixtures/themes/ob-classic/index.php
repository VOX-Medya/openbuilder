<?php get_header(); ?>
<main class="theme-main">
<?php
if ( have_posts() ) {
	while ( have_posts() ) {
		the_post();
		echo '<article><h2>' . esc_html( get_the_title() ) . '</h2>';
		the_content();
		echo '</article>';
	}
} else {
	echo '<p>Nothing found</p>';
}
?>
</main>
<?php get_footer(); ?>
