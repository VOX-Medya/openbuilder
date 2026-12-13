<?php
// Creates parity fixtures. Run with the premium add-on active so it writes the data.
use Elementor\Plugin;

require_once __DIR__ . '/helpers.php';

// Kit (normally made on activation).
if ( ! Plugin::$instance->kits_manager->get_active_id() || ! get_post( Plugin::$instance->kits_manager->get_active_id() ) ) {
	\Elementor\Core\Kits\Manager::create_default_kit();
}

// Content.
update_option( 'blogname', 'Parity Site' );
update_option( 'blogdescription', 'Testing that nothing changes' );
$cat  = wp_insert_term( 'News', 'category', array( 'description' => 'All the news.' ) );
$cat  = is_wp_error( $cat ) ? get_term_by( 'slug', 'news', 'category' )->term_id : $cat['term_id'];
$sub  = wp_insert_term( 'Local', 'category', array( 'parent' => $cat ) );
$sub  = is_wp_error( $sub ) ? get_term_by( 'slug', 'local', 'category' )->term_id : $sub['term_id'];

// Image.
$upload = wp_upload_dir();
$img    = imagecreatetruecolor( 600, 400 );
imagefill( $img, 0, 0, imagecolorallocate( $img, 200, 190, 240 ) );
$file = $upload['path'] . '/parity.png';
imagepng( $img, $file );
$att = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Parity image', 'post_status' => 'inherit' ), $file );
require_once ABSPATH . 'wp-admin/includes/image.php';
wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $file ) );
set_theme_mod( 'custom_logo', $att );

$post1 = wp_insert_post( array( 'post_title' => 'First story', 'post_content' => '<p>Body of the first story.</p>', 'post_excerpt' => 'Short summary one.', 'post_status' => 'publish', 'post_category' => array( $cat ), 'post_date' => '2026-03-01 10:00:00' ) );
set_post_thumbnail( $post1, $att );
$post2 = wp_insert_post( array( 'post_title' => 'Second story', 'post_content' => '<p>Body of the second story, which is a little longer than the first so the excerpt has to trim it down to size for the widget.</p>', 'post_status' => 'publish', 'post_category' => array( $sub ), 'post_date' => '2026-03-02 11:30:00' ) );
$page1 = wp_insert_post( array( 'post_title' => 'About us', 'post_content' => '<p>About page body.</p>', 'post_status' => 'publish', 'post_type' => 'page' ) );
$page2 = wp_insert_post( array( 'post_title' => 'Contact', 'post_content' => '<p>Contact page body.</p>', 'post_status' => 'publish', 'post_type' => 'page', 'post_parent' => $page1 ) );

// A builder page using theme widgets and tags directly.
$built = Plugin::$instance->documents->create( 'wp-page', array( 'post_title' => 'Built page', 'post_status' => 'publish', 'post_type' => 'page' ) );
$built->save( array( 'elements' => json_decode( wp_json_encode( array(
	ob_c( array(
		ob_w( 'theme-page-title', array( 'align' => 'center' ) ),
		ob_w( 'heading', array( 'title' => 'x', '__dynamic__' => array( 'title' => ob_tag( 'site-tagline' ) ) ) ),
		ob_w( 'heading', array( 'title' => 'x', 'header_size' => 'h3', '__dynamic__' => array( 'title' => ob_tag( 'post-id', array( 'before' => 'ID: ' ) ) ) ) ),
		ob_w( 'button', array( 'text' => 'Home', '__dynamic__' => array( 'link' => ob_tag( 'site-url' ) ) ) ),
		ob_w( 'image', array( '__dynamic__' => array( 'image' => ob_tag( 'site-logo' ) ) ) ),
	) ),
) ), true ) ) );

// Templates.
$ids = array();
$ids['header'] = ob_doc( 'header', 'Main header', array(
	ob_c( array(
		ob_w( 'theme-site-logo', array( 'width' => array( 'unit' => 'px', 'size' => 120 ) ) ),
		ob_w( 'theme-site-title', array( 'title_color' => '#4b3f8f' ) ),
		ob_w( 'heading', array( 'title' => 'x', 'header_size' => 'h6', '__dynamic__' => array( 'title' => ob_tag( 'page-title', array( 'include_context' => 'yes' ) ) ) ) ),
	), array( 'flex_direction' => 'row', 'background_background' => 'classic', 'background_color' => '#E6E0FA' ) ),
), array( 'include/general' ) );
$ids['header-page'] = ob_doc( 'header', 'Contact header', array(
	ob_c( array( ob_w( 'heading', array( 'title' => 'Special contact header' ) ) ) ),
), array( 'include/singular/page/' . $page2 ) );
$ids['footer'] = ob_doc( 'footer', 'Main footer', array(
	ob_c( array(
		ob_w( 'heading', array( 'title' => 'x', 'header_size' => 'p', '__dynamic__' => array( 'title' => ob_tag( 'site-title', array( 'before' => '© ' ) ) ) ) ),
		ob_w( 'text-editor', array( 'editor' => 'x', '__dynamic__' => array( 'editor' => ob_tag( 'site-tagline' ) ) ) ),
	) ),
), array( 'include/general', 'exclude/singular/not_found404' ) );
$ids['single-post'] = ob_doc( 'single-post', 'Post layout', array(
	ob_c( array(
		ob_w( 'theme-post-title', array( 'header_size' => 'h1' ) ),
		ob_w( 'heading', array( 'title' => 'x', 'header_size' => 'h5', '__dynamic__' => array( 'title' => ob_tag( 'post-date', array( 'format' => 'custom', 'custom_format' => 'Y-m-d' ) ) ) ) ),
		ob_w( 'heading', array( 'title' => 'x', 'header_size' => 'h5', '__dynamic__' => array( 'title' => ob_tag( 'author-name' ), 'link' => ob_tag( 'author-url' ) ) ) ),
		ob_w( 'theme-post-featured-image', array( 'image_size' => 'medium' ) ),
		ob_w( 'theme-post-excerpt', array( 'align' => 'left' ) ),
		ob_w( 'theme-post-content', array( 'align' => 'left' ) ),
		ob_w( 'heading', array( 'title' => 'x', '__dynamic__' => array( 'title' => ob_tag( 'post-time' ) ) ) ),
		ob_w( 'button', array( 'text' => 'Permalink', '__dynamic__' => array( 'link' => ob_tag( 'post-url' ) ) ) ),
		ob_w( 'image', array( '__dynamic__' => array( 'image' => ob_tag( 'post-featured-image' ) ) ) ),
	) ),
), array( 'include/singular/post' ) );
$ids['single-special'] = ob_doc( 'single-post', 'Second story layout', array(
	ob_c( array( ob_w( 'theme-post-title' ), ob_w( 'theme-post-excerpt', array( 'excerpt_length' => 5 ) ) ) ),
), array( 'include/singular/post/' . $post2 ) );
$ids['single-page'] = ob_doc( 'single-page', 'Page layout', array(
	ob_c( array( ob_w( 'theme-page-title' ), ob_w( 'theme-post-content' ) ) ),
), array( 'include/singular/page', 'exclude/singular/page/' . $built->get_main_id() ) );
$ids['archive'] = ob_doc( 'archive', 'Archive layout', array(
	ob_c( array(
		ob_w( 'theme-archive-title' ),
		ob_w( 'text-editor', array( 'editor' => 'x', '__dynamic__' => array( 'editor' => ob_tag( 'archive-description' ) ) ) ),
		ob_w( 'button', array( 'text' => 'Archive', '__dynamic__' => array( 'link' => ob_tag( 'archive-url' ) ) ) ),
	) ),
), array( 'include/archive' ) );
$ids['archive-sub'] = ob_doc( 'archive', 'Local archive', array(
	ob_c( array( ob_w( 'theme-archive-title', array( 'title_color' => '#1f6f50' ) ) ) ),
), array( 'include/archive/category/' . $sub ) );
$ids['search'] = ob_doc( 'search-results', 'Search layout', array(
	ob_c( array( ob_w( 'theme-archive-title' ), ob_w( 'heading', array( 'title' => 'x', '__dynamic__' => array( 'title' => ob_tag( 'archive-title', array( 'include_context' => 'yes' ) ) ) ) ) ) ),
), array( 'include/archive/search' ) );
$ids['404'] = ob_doc( 'error-404', 'Not found layout', array(
	ob_c( array( ob_w( 'heading', array( 'title' => 'Page not found here' ) ) ) ),
), array( 'include/singular/not_found404' ) );

update_option( 'ob_parity_ids', compact( 'cat', 'sub', 'post1', 'post2', 'page1', 'page2', 'att' ) + array( 'built' => $built->get_main_id(), 'templates' => $ids ) );
print_r( get_option( 'elementor_pro_theme_builder_conditions' ) );
echo "OK\n";
