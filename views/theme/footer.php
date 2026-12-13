<?php
/**
 * Page footer printed when a footer template replaces the theme footer.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

\OpenBuilder\ThemeBuilder\Module::instance()->get_locations_manager()->do_location( 'footer' );
?>

<?php wp_footer(); ?>

</body>
</html>
