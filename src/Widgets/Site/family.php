<?php
/**
 * Site widgets: menu, post listings and theme elements.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'widgets' => array(
		'nav-menu'        => \OpenBuilder\Widgets\Site\Nav_Menu::class,
		'posts'           => \OpenBuilder\Widgets\Site\Posts\Posts::class,
		'portfolio'       => \OpenBuilder\Widgets\Site\Posts\Portfolio::class,
		'archive-posts'   => \OpenBuilder\Widgets\Site\Posts\Archive_Posts::class,
		'post-info'       => \OpenBuilder\Widgets\Site\Post_Info::class,
		'search-form'     => \OpenBuilder\Widgets\Site\Search_Form::class,
		'author-box'      => \OpenBuilder\Widgets\Site\Author_Box::class,
		'post-navigation' => \OpenBuilder\Widgets\Site\Post_Navigation::class,
		'post-comments'   => \OpenBuilder\Widgets\Site\Post_Comments::class,
		'sitemap'         => \OpenBuilder\Widgets\Site\Sitemap::class,
		// The breadcrumbs widget is registered by Breadcrumbs_Integration (boot),
		// only while Yoast SEO is active.
	),
	'styles'  => array(
		'widget-nav-menu'        => array(
			'file'       => 'widget-nav-menu.min.css',
			'responsive' => true,
			'deps'       => array( 'elementor-frontend' ),
		),
		'widget-posts'           => array(
			'file' => 'widget-posts.min.css',
			'deps' => array( 'elementor-frontend' ),
		),
		'widget-author-box'      => array(
			'file' => 'widget-author-box.min.css',
			'deps' => array( 'elementor-frontend' ),
		),
		'widget-breadcrumbs'     => array(
			'file' => 'widget-breadcrumbs.min.css',
			'deps' => array( 'elementor-frontend' ),
		),
		'widget-post-info'       => array(
			'file' => 'widget-post-info.min.css',
			'deps' => array( 'elementor-frontend' ),
		),
		'widget-post-navigation' => array(
			'file' => 'widget-post-navigation.min.css',
			'deps' => array( 'elementor-frontend' ),
		),
		'widget-search-form'     => array(
			'file' => 'widget-search-form.min.css',
			'deps' => array( 'elementor-frontend' ),
		),
		'widget-sitemap'         => array(
			'file' => 'widget-sitemap.min.css',
			'deps' => array( 'elementor-frontend' ),
		),
	),
	'scripts' => array(
		'smartmenus'          => array(
			'file'    => 'lib/smartmenus/jquery.smartmenus.min.js',
			'deps'    => array( 'jquery' ),
			'version' => '1.2.1',
		),
		'ob-site-nav-menu'    => array(
			'file' => 'js/frontend/site-nav-menu.js',
			'deps' => array( 'openbuilder-frontend', 'smartmenus' ),
		),
		'ob-site-posts'       => array(
			'file' => 'js/frontend/site-posts.js',
			'deps' => array( 'openbuilder-frontend', 'imagesloaded' ),
		),
		'ob-site-search-form' => array(
			'file' => 'js/frontend/site-search-form.js',
			'deps' => array( 'openbuilder-frontend' ),
		),
	),
	'boot'    => array(
		\OpenBuilder\Widgets\Site\Query\Query_Module::class,
		\OpenBuilder\Widgets\Site\Posts\Posts_Pagination::class,
		\OpenBuilder\Widgets\Site\Breadcrumbs_Integration::class,
	),
);
