<?php
// Site family: posts, portfolio and archive posts widgets.
$ids  = get_option( 'ob_site_ids' );
$base = get_option( 'ob_parity_ids' );
$tt   = function ( $term_id ) {
	$term = get_term( $term_id );
	return (string) $term->term_taxonomy_id;
};
$one = function ( $type, $settings = array() ) {
	return array( 'elements' => array( ob_c( array( ob_w( $type, $settings ) ) ) ) );
};
$archive = function ( $elements, $condition, $path ) {
	return array(
		'type'     => 'archive',
		'elements' => $elements,
		'path'     => $path,
		'after'    => function ( $id ) use ( $condition ) {
			$p = explode( '/', $condition );
			\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions( $id, array( array_combine( array_slice( array( 'type', 'name', 'sub_name', 'sub_id' ), 0, count( $p ) ), $p ) ) );
		},
	);
};

$individual  = ob_w( 'posts', array( 'pagination_type' => 'numbers', 'pagination_individual_handle' => 'yes', 'classic_posts_per_page' => 3 ) );
$individual2 = ob_w( 'posts', array( 'pagination_type' => 'prev_next', 'classic_posts_per_page' => 2, 'classic_thumbnail' => 'none' ) );

return array(
	'posts-default'        => $one( 'posts' ),
	'posts-classic'        => $one(
		'posts',
		array(
			'classic_columns'                 => '2',
			'classic_columns_tablet'          => '1',
			'classic_posts_per_page'          => 4,
			'classic_thumbnail'               => 'left',
			'classic_thumbnail_size_size'     => 'thumbnail',
			'classic_item_ratio'              => array( 'unit' => 'px', 'size' => 0.8 ),
			'classic_image_width'             => array( 'unit' => '%', 'size' => 40 ),
			'classic_title_tag'               => 'h2',
			'classic_excerpt_length'          => 5,
			'classic_apply_to_custom_excerpt' => 'yes',
			'classic_meta_data'               => array( 'author', 'date', 'time', 'comments', 'modified' ),
			'classic_meta_separator'          => '|',
			'classic_read_more_text'          => 'Continue',
			'classic_read_more_alignment'     => 'yes',
			'classic_open_new_tab'            => 'yes',
			'classic_alignment'               => 'center',
			'classic_column_gap'              => array( 'unit' => 'px', 'size' => 20 ),
			'classic_row_gap_mobile'          => array( 'unit' => 'px', 'size' => 10 ),
			'classic_box_border_width'        => array( 'unit' => 'px', 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'isLinked' => true ),
			'classic_box_border_radius'       => array( 'unit' => 'px', 'size' => 8 ),
			'classic_box_padding'             => array( 'unit' => 'px', 'top' => '10', 'right' => '10', 'bottom' => '10', 'left' => '10', 'isLinked' => true ),
			'classic_box_bg_color'            => '#fafafa',
			'classic_box_border_color_hover'  => '#333333',
			'classic_box_shadow_box_shadow_type' => 'yes',
			'classic_box_shadow_box_shadow'   => array( 'horizontal' => 0, 'vertical' => 2, 'blur' => 6, 'spread' => 0, 'color' => 'rgba(0,0,0,0.1)' ),
			'classic_img_border_radius'       => array( 'unit' => 'px', 'top' => '4', 'right' => '4', 'bottom' => '4', 'left' => '4', 'isLinked' => true ),
			'classic_image_spacing'           => array( 'unit' => 'px', 'size' => 12 ),
			'classic_thumbnail_filters_css_filter' => 'custom',
			'classic_thumbnail_filters_blur'  => array( 'unit' => 'px', 'size' => 2 ),
			'classic_title_color'             => '#112233',
			'classic_title_typography_typography' => 'custom',
			'classic_title_typography_font_size' => array( 'unit' => 'px', 'size' => 22 ),
			'classic_meta_color'              => '#777777',
			'classic_meta_spacing'            => array( 'unit' => 'px', 'size' => 6 ),
			'classic_excerpt_color'           => '#444444',
			'classic_read_more_color'         => '#ff6600',
			'classic_read_more_spacing'       => array( 'unit' => 'px', 'size' => 8 ),
		)
	),
	'posts-classic-masonry' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'posts', array( 'classic_masonry' => 'yes', 'classic_show_excerpt' => '', 'classic_show_read_more' => '', 'classic_meta_data' => array() ) ),
					ob_w( 'posts', array( 'classic_thumbnail' => 'none', 'classic_show_title' => '', 'classic_posts_per_page' => 2 ) ),
					ob_w( 'posts', array( 'classic_thumbnail' => 'right', 'classic_columns' => '1', 'classic_posts_per_page' => 2, 'classic_meta_data' => array( 'author' ) ) ),
				)
			),
		),
	),
	'posts-cards'          => $one( 'posts', array( '_skin' => 'cards' ) ),
	'posts-cards-options'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'posts',
						array(
							'_skin'                    => 'cards',
							'cards_columns'            => '4',
							'cards_badge_taxonomy'     => 'post_tag',
							'cards_meta_data'          => array( 'author', 'comments' ),
							'cards_read_more_alignment' => 'yes',
							'cards_badge_position'     => 'left',
							'cards_badge_bg_color'     => '#000000',
							'cards_badge_color'        => '#ffffff',
							'cards_badge_radius'       => array( 'unit' => 'px', 'size' => 3 ),
							'cards_badge_size'         => array( 'unit' => 'px', 'size' => 11 ),
							'cards_avatar_size'        => array( 'unit' => 'px', 'size' => 40 ),
							'cards_card_bg_color'      => '#ffffee',
							'cards_card_border_color'  => '#cccccc',
							'cards_card_border_width'  => array( 'unit' => 'px', 'size' => 2 ),
							'cards_card_border_radius' => array( 'unit' => 'px', 'size' => 10 ),
							'cards_card_padding'       => array( 'unit' => 'px', 'size' => 15 ),
							'cards_card_vertical_padding' => array( 'unit' => 'px', 'size' => 5 ),
							'cards_box_shadow_box_shadow_type' => '',
							'cards_hover_effect'       => 'none',
							'cards_meta_border_color'  => '#eeeeee',
							'cards_image_spacing'      => array( 'unit' => 'px', 'size' => 14 ),
							'cards_read_more_spacing'  => array( 'unit' => 'px', 'size' => 9 ),
						)
					),
					ob_w( 'posts', array( '_skin' => 'cards', 'cards_show_badge' => '', 'cards_show_avatar' => '', 'cards_posts_per_page' => 3 ) ),
					ob_w( 'posts', array( '_skin' => 'cards', 'cards_thumbnail' => 'none', 'cards_posts_per_page' => 2 ) ),
				)
			),
		),
	),
	'posts-full-content'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'posts', array( '_skin' => 'full_content', 'full_content_posts_per_page' => 3 ) ),
					ob_w( 'posts', array( '_skin' => 'full_content', 'full_content_posts_per_page' => 2, 'full_content_thumbnail' => 'thumbnail', 'full_content_meta_data' => array( 'author', 'date' ), 'full_content_row_gap' => array( 'unit' => 'px', 'size' => 50 ), 'full_content_image_spacing' => array( 'unit' => 'px', 'size' => 7 ), 'full_content_box_bg_color' => '#f0f0f0' ) ),
				)
			),
		),
	),
	'posts-query-manual'   => $one( 'posts', array( 'posts_post_type' => 'by_id', 'posts_posts_ids' => array( (string) $base['post2'], (string) $ids['posts'][2], (string) $base['page1'] ) ) ),
	'posts-query-terms'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'posts', array( 'posts_include' => array( 'terms' ), 'posts_include_term_ids' => array( $tt( $ids['travel'] ) ), 'posts_orderby' => 'post_title', 'posts_order' => 'asc' ) ),
					ob_w( 'posts', array( 'posts_include' => array( 'authors' ), 'posts_include_authors' => array( (string) $ids['jane'] ), 'posts_exclude' => array( 'terms' ), 'posts_exclude_term_ids' => array( $tt( $base['sub'] ) ) ) ),
					ob_w( 'posts', array( 'posts_exclude' => array( 'manual_selection', 'authors' ), 'posts_exclude_ids' => array( (string) $ids['posts'][5] ), 'posts_exclude_authors' => array( '1' ), 'posts_offset' => 1 ) ),
					ob_w( 'posts', array( 'posts_select_date' => 'exact', 'posts_date_after' => '2026-02-11', 'posts_date_before' => '2026-02-14 23:59', 'posts_orderby' => 'comment_count' ) ),
					ob_w( 'posts', array( 'posts_post_type' => 'page', 'posts_orderby' => 'menu_order', 'posts_order' => 'asc' ) ),
				)
			),
		),
	),
	'posts-query-special'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'posts', array( 'posts_post_type' => 'current_query' ) ),
					ob_w( 'posts', array( 'posts_post_type' => 'related', 'posts_related_fallback' => 'fallback_recent', 'classic_posts_per_page' => 2 ) ),
					ob_w( 'posts', array( 'posts_post_type' => 'related', 'posts_related_fallback' => 'fallback_none' ) ),
					ob_w( 'posts', array( 'posts_avoid_duplicates' => 'yes', 'classic_posts_per_page' => 3 ) ),
					ob_w( 'posts', array( 'posts_include' => array( 'terms' ), 'posts_include_term_ids' => array( '9999' ) ) ),
				)
			),
		),
	),
	'posts-numbers'        => $one( 'posts', array( 'pagination_type' => 'numbers', 'classic_posts_per_page' => 2 ) ),
	'posts-numbers-p2'     => $one( 'posts', array( 'pagination_type' => 'numbers_and_prev_next', 'classic_posts_per_page' => 2, 'pagination_numbers_shorten' => 'yes', 'pagination_prev_label' => 'Back', 'pagination_next_label' => 'More', 'pagination_page_limit' => '4' ) ) + array( 'path' => '/case-posts-numbers-p2/2/' ),
	'posts-prev-next'      => $one( 'posts', array( 'pagination_type' => 'prev_next', 'classic_posts_per_page' => 4, 'pagination_page_limit' => '', 'pagination_align' => 'end', 'pagination_color' => '#123456', 'pagination_hover_color' => '#654321', 'pagination_active_color' => '#ff0000', 'pagination_spacing' => array( 'unit' => 'px', 'size' => 20 ), 'pagination_spacing_top' => array( 'unit' => 'px', 'size' => 30 ) ) ),
	'posts-prev-next-last' => $one( 'posts', array( 'pagination_type' => 'prev_next', 'classic_posts_per_page' => 4 ) ) + array( 'path' => '/case-posts-prev-next-last/3/' ),
	'posts-page-beyond'    => $one( 'posts', array( 'pagination_type' => 'numbers', 'classic_posts_per_page' => 4, 'pagination_page_limit' => '2' ) ) + array( 'path' => '/case-posts-page-beyond/3/' ),
	'posts-load-more'      => $one(
		'posts',
		array(
			'pagination_type'                   => 'load_more_on_click',
			'classic_posts_per_page'            => 3,
			'text'                              => 'Show more posts',
			'selected_icon'                     => array( 'value' => 'fas fa-arrow-down', 'library' => 'fa-solid' ),
			'icon_align'                        => 'row-reverse',
			'button_css_id'                     => 'more-btn',
			'load_more_no_posts_message_switcher' => 'yes',
			'load_more_no_posts_custom_message' => 'That is all',
			'align'                             => 'justify',
			'button_text_color'                 => '#ffffff',
			'background_color'                  => '#0055aa',
			'hover_animation'                   => 'grow',
			'border_radius'                     => array( 'unit' => 'px', 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'isLinked' => true ),
			'load_more_spinner_color'           => '#ff0000',
			'load_more_spacing'                 => array( 'unit' => 'px', 'size' => 25 ),
			'load_more_no_posts_message_align'  => 'center',
		)
	),
	'posts-infinite'       => $one( 'posts', array( 'pagination_type' => 'load_more_infinite_scroll', 'classic_posts_per_page' => 3, 'load_more_spinner' => array( 'value' => 'fas fa-sync', 'library' => 'fa-solid' ) ) ),
	'posts-load-more-none' => $one( 'posts', array( 'pagination_type' => 'load_more_on_click', 'classic_posts_per_page' => 20, 'load_more_spinner' => array( 'value' => '', 'library' => '' ) ) ),
	'posts-individual'     => array( 'elements' => array( ob_c( array( $individual, $individual2 ) ) ) ),
	'posts-individual-p2'  => array(
		'elements' => array( ob_c( array( ob_w( 'posts', array( 'pagination_type' => 'numbers', 'pagination_individual_handle' => 'yes', 'classic_posts_per_page' => 3 ) ), ob_w( 'posts', array( 'pagination_type' => 'numbers', 'classic_posts_per_page' => 2 ) ) ) ) ),
	),
	'portfolio-default'    => $one( 'portfolio' ),
	'portfolio-options'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'portfolio',
						array(
							'columns'             => '4',
							'columns_mobile'      => '2',
							'posts_per_page'      => 8,
							'thumbnail_size_size' => 'large',
							'item_ratio'          => array( 'unit' => 'px', 'size' => 1 ),
							'title_tag'           => 'h4',
							'show_filter_bar'     => 'yes',
							'taxonomy'            => 'category',
							'item_gap'            => array( 'unit' => 'px', 'size' => 5 ),
							'column_gap'          => array( 'unit' => 'px', 'size' => 12 ),
							'row_gap'             => array( 'unit' => 'px', 'size' => 14 ),
							'border_radius'       => array( 'unit' => 'px', 'top' => '6', 'right' => '6', 'bottom' => '6', 'left' => '6', 'isLinked' => true ),
							'color_background'    => 'rgba(0,0,0,0.5)',
							'color_title'         => '#ffffff',
							'typography_title_typography' => 'custom',
							'typography_title_font_size' => array( 'unit' => 'px', 'size' => 18 ),
							'color_filter'        => '#333333',
							'color_filter_active' => '#cc0000',
							'filter_item_spacing' => array( 'unit' => 'px', 'size' => 16 ),
							'filter_spacing'      => array( 'unit' => 'px', 'size' => 20 ),
						)
					),
					ob_w( 'portfolio', array( 'masonry' => 'yes', 'show_title' => '', 'show_filter_bar' => 'yes', 'taxonomy' => 'post_tag', 'posts_post_type' => 'post', 'posts_include' => array( 'authors' ), 'posts_include_authors' => array( (string) $ids['jane'] ) ) ),
					ob_w( 'portfolio', array( 'posts_post_type' => 'by_id', 'posts_posts_ids' => array( (string) $base['post1'], (string) $ids['posts'][0] ), 'show_filter_bar' => 'yes', 'taxonomy' => 'category' ) ),
					ob_w( 'portfolio', array( 'show_filter_bar' => 'yes' ) ),
				)
			),
		),
	),
	'archive-posts-category' => $archive(
		array( ob_c( array( ob_w( 'archive-posts' ) ) ) ),
		'include/archive/category/' . $ids['travel'],
		'/category/travel/'
	),
	'archive-posts-author'   => $archive(
		array(
			ob_c(
				array(
					ob_w( 'archive-posts', array( '_skin' => 'archive_cards', 'archive_cards_columns' => '2', 'pagination_type' => 'prev_next' ) ),
					ob_w( 'archive-posts', array( '_skin' => 'archive_full_content', 'pagination_type' => '' ) ),
				)
			),
		),
		'include/archive/author/' . $ids['jane'],
		'/author/jane/'
	),
	'archive-posts-tag'      => $archive(
		array( ob_c( array( ob_w( 'archive-posts', array( 'archive_classic_meta_data' => array( 'author' ), 'archive_classic_masonry' => 'yes', 'pagination_type' => 'load_more_on_click', 'nothing_found_color' => '#ff0000' ) ) ) ) ),
		'include/archive/post_tag/' . $ids['tag_b'],
		'/tag/weekend/'
	),
	'archive-posts-paged'    => $archive(
		array( ob_c( array( ob_w( 'archive-posts', array( 'pagination_type' => 'numbers_and_prev_next' ) ) ) ) ),
		'include/archive/post_tag/' . $ids['tag_a'],
		'/tag/featured/page/2/'
	),
	'archive-posts-empty'    => $archive(
		array( ob_c( array( ob_w( 'archive-posts', array( 'nothing_found_message' => 'No <b>posts</b> here.' ) ) ) ) ),
		'include/search',
		'/?s=zzzznothing'
	),
	'archive-posts-on-page'  => $one( 'archive-posts' ),
);
