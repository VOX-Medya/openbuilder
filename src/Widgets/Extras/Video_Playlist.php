<?php
/**
 * Video playlist widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A list of YouTube, Vimeo or self hosted videos with a player, optional
 * section headings and two inner tabs of text per video.
 */
class Video_Playlist extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'video-playlist';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Video Playlist', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-video-playlist';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'video', 'playlist', 'youtube', 'vimeo', 'tabs' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function is_dynamic_content(): bool {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! self::optimized_markup();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-video-playlist' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-video-playlist' );
	}

	/**
	 * URL of a video item.
	 *
	 * @param array $item Repeater item.
	 * @return string
	 */
	private static function video_url( array $item ) {
		switch ( $item['type'] ) {
			case 'youtube':
				return $item['youtube_url'] ? $item['youtube_url'] : '';
			case 'vimeo':
				return $item['vimeo_url'] ? $item['vimeo_url'] : '';
			case 'hosted':
				if ( 'yes' === $item['is_external_url'] ) {
					return $item['external_url'] ? $item['external_url']['url'] : '';
				}
				return $item['hosted_url'] ? $item['hosted_url']['url'] : '';
		}
		return '';
	}

	/**
	 * Attributes of a video's panel in the player area.
	 *
	 * @param int    $number Item number, from 1.
	 * @param string $prefix Element ID prefix.
	 * @param array  $item   Repeater item.
	 * @param string $url    Video URL.
	 * @return array
	 */
	private static function panel_attributes( $number, $prefix, array $item, $url ) {
		$attributes = array(
			'id'                  => 'e-tab-content-' . $prefix . $number,
			'class'               => array( 'e-tab-content', 'elementor-clearfix' ),
			'data-tab'            => $number,
			'role'                => 'tabpanel',
			'aria-labelledby'     => 'e-tab-title-' . $prefix . $number,
			'tabindex'            => '0',
			'data-video-url'      => $url,
			'data-video-type'     => $item['type'],
			'data-video-title'    => $item['title'],
			'data-video-duration' => $item['duration'],
		);
		if ( 1 !== $number ) {
			$attributes['hidden'] = 'hidden';
		}
		return $attributes;
	}

	/**
	 * Inner tabs of a video: title, content, setting key, active state.
	 *
	 * @param array $item  Repeater item.
	 * @param int   $index Item index.
	 * @param array $s     Widget settings.
	 * @return array
	 */
	private function inner_tabs( array $item, $index, array $s ) {
		$tabs   = array();
		$active = false;
		foreach ( array( 1, 2 ) as $n ) {
			$content = $item[ 'inner_tab_content_' . $n ];
			$tab     = array(
				'title'   => $s[ 'inner_tab_title_' . $n ],
				'content' => $content,
				'key'     => $this->get_repeater_setting_key( 'inner_tab_content_' . $n, 'tabs', $index ),
				'class'   => '',
				'hidden'  => '',
			);
			if ( $content ) {
				$tab['class']  = $active ? '' : 'e-inner-tab-active';
				$tab['hidden'] = $active ? 'hidden' : '';
				$active        = true;
			}
			$tabs[] = $tab;
		}
		return $tabs;
	}

	/**
	 * Display data of every playlist row.
	 *
	 * @param array $s Widget settings.
	 * @return array
	 */
	private function items( array $s ) {
		$items  = array();
		$prefix = substr( $this->get_id_int(), 0, 3 );

		foreach ( $s['tabs'] as $index => $row ) {
			$number = $index + 1;
			$item   = array(
				'type'         => $row['type'],
				'url'          => '',
				'overlay'      => false,
				'tabs_visible' => $row['inner_tab_is_content_visible'],
				'tabs'         => array(),
			);

			if ( 'section' === $row['type'] ) {
				$item['title'] = $row['title'];
				$item['tag']   = Utils::validate_html_tag( $row['section_html_tag'] );
			} elseif ( in_array( $row['type'], array( 'youtube', 'vimeo', 'hosted' ), true ) ) {
				$item['url']              = self::video_url( $row );
				$item['title']            = $row['title'];
				$item['tag']              = Utils::validate_html_tag( $row['video_html_tag'] );
				$item['duration']         = $s['show_duration'] ? $row['duration'] : '';
				$item['thumbnail']        = $s['show_thumbnail'] ? $row['thumbnail']['url'] : '';
				$item['title_attributes'] = array(
					'id'            => 'e-tab-title-' . $prefix . $number,
					'class'         => array( 'e-tab-title', 'e-tab-desktop-title' ),
					'aria-selected' => 1 === $number ? 'true' : 'false',
					'data-tab'      => $number,
					'role'          => 'tab',
					'tabindex'      => 1 === $number ? '0' : '-1',
					'aria-controls' => 'e-tab-content-' . $prefix . $number,
				);
				if ( ( $row['inner_tab_content_1'] || $row['inner_tab_content_2'] ) && $item['tabs_visible'] ) {
					$item['tabs'] = $this->inner_tabs( $row, $index, $s );
				}
				$item['overlay'] = 0 === $index && 'yes' !== $s['autoplay_on_load'] && $s['show_image_overlay'];
			}

			$item['panel_attributes'] = self::panel_attributes( $number, $prefix, $row, $item['url'] );
			$items[]                  = $item;
		}

		return $items;
	}

	/**
	 * Image shown over the first video before it plays.
	 *
	 * @param array $s Widget settings.
	 * @return string
	 */
	private static function overlay_image( array $s ) {
		$image = $s['image_overlay'];
		if ( empty( $image['url'] ) ) {
			return '';
		}
		$src = Group_Control_Image_Size::get_attachment_image_src( $image['id'], 'image_overlay', $s );
		return $src ? $src : $image['url'];
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s         = $this->get_settings_for_display();
		$items     = $this->items( $s );
		$title_tag = Utils::validate_html_tag( $s['playlist_title_tag'] );
		$overlay   = self::overlay_image( $s );
		$icon_attr = array( 'aria-hidden' => 'true' );
		$count     = 0;
		foreach ( $s['tabs'] as $row ) {
			$count += 'section' === $row['type'] ? 0 : 1;
		}
		?>

		<div class="e-tabs" role="region" aria-labelledby="e-playlist-<?php echo esc_attr( $this->get_id() ); ?>">
			<div class="e-tabs-main-area">
				<div class="e-tabs-wrapper">
					<div class="e-tabs-header">
						<<?php Utils::print_validated_html_tag( $title_tag ); ?> class="e-tabs-title" id="e-playlist-<?php echo esc_attr( $this->get_id() ); ?>"><?php echo $s['playlist_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?></<?php Utils::print_validated_html_tag( $title_tag ); ?>>
						<div class="e-tabs-header-right-side">
							<?php if ( $s['show_video_count'] ) : ?>
								<span class="e-tabs-videos-count"><?php echo esc_html( $count ); ?> <?php echo esc_html( self::text( 'Videos' ) ); ?></span>
							<?php endif; ?>
							<?php
							Icons_Manager::render_icon(
								array(
									'library' => 'eicons',
									'value'   => 'eicon-caret-down',
								),
								array(
									'aria-hidden' => 'true',
									'class'       => array( 'e-tabs-toggle-videos-display-button', 'rotate-down' ),
								)
							);
							?>
						</div>
					</div>
					<div class="e-tabs-items-wrapper">
						<div class="e-tabs-items" role="tablist">
							<?php foreach ( $items as $item ) : ?>
								<?php if ( 'section' === $item['type'] ) : ?>
									<<?php Utils::print_validated_html_tag( $item['tag'] ); ?> class="e-section-title"><?php echo $item['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?></<?php Utils::print_validated_html_tag( $item['tag'] ); ?>>
								<?php elseif ( isset( $item['title_attributes'] ) ) : ?>
									<div <?php Utils::print_html_attributes( $item['title_attributes'] ); ?>>
										<?php if ( $s['show_thumbnail'] ) : ?>
											<div class="e-tab-thumbnail">
												<?php if ( $item['thumbnail'] ) : ?>
													<img src="<?php echo esc_url( $item['thumbnail'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" />
												<?php endif; ?>
												<span class="icon-play"><?php Icons_Manager::render_icon( $s['play_icon'], $icon_attr ); ?></span>
												<span class="icon-watched"><?php Icons_Manager::render_icon( $s['watched_icon'], $icon_attr ); ?></span>
											</div>
										<?php else : ?>
											<span class="icon-play"><?php Icons_Manager::render_icon( $s['play_icon'], $icon_attr ); ?></span>
											<span class="icon-watched"><?php Icons_Manager::render_icon( $s['watched_icon'], $icon_attr ); ?></span>
										<?php endif; ?>
										<<?php Utils::print_validated_html_tag( $item['tag'] ); ?> class="e-tab-title-text">
											<button type="button"><?php echo $item['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?></button>
										</<?php Utils::print_validated_html_tag( $item['tag'] ); ?>>
										<?php if ( $item['duration'] ) : ?>
											<span class="e-tab-duration"><?php echo esc_html( $item['duration'] ); ?></span>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
						<div class="shadow shadow-top" aria-hidden="true"></div>
						<div class="shadow shadow-bottom" aria-hidden="true"></div>
					</div>
				</div>

				<div class="e-tabs-content-wrapper" role="tablist" aria-orientation="vertical">
					<?php foreach ( $items as $item ) : ?>
						<div <?php Utils::print_html_attributes( $item['panel_attributes'] ); ?>>
							<div></div>
							<?php if ( $item['overlay'] ) : ?>
								<div class="elementor-custom-embed-image-overlay elementor-clickable" style="background-image: url('<?php echo esc_url( $overlay ); ?>');">
									<?php if ( ! empty( $s['show_play_icon']['value'] ) ) : ?>
										<div class="elementor-custom-embed-play" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Play Video', 'openbuilder' ); ?>">
											<?php Icons_Manager::render_icon( $s['show_play_icon'], $icon_attr ); ?>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="e-tabs-inner-tabs" >
				<?php foreach ( $items as $item ) : ?>
					<?php if ( $item['tabs_visible'] ) : ?>
						<div <?php Utils::print_html_attributes( $item['panel_attributes'] ); ?>>
							<?php if ( $item['tabs'] ) : ?>
								<div class="e-inner-tabs-wrapper">
									<?php foreach ( $item['tabs'] as $tab ) : ?>
										<?php if ( $tab['content'] ) : ?>
											<div class="e-inner-tab-title <?php echo esc_attr( $tab['class'] ); ?>">
												<a class="e-inner-tab-title-text" tabindex="0"><?php echo $tab['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?></a>
											</div>
										<?php endif; ?>
									<?php endforeach; ?>
								</div>
								<div class="e-inner-tabs-content-wrapper">
									<?php foreach ( $item['tabs'] as $tab ) : ?>
										<?php if ( $tab['content'] ) : ?>
											<div class="e-inner-tab-title e-tab-mobile-title <?php echo esc_attr( $tab['class'] ); ?>">
												<?php echo $tab['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?>
											</div>
											<div <?php echo esc_attr( $tab['hidden'] ); ?> class="e-inner-tab-content <?php echo esc_attr( $tab['class'] ); ?> <?php echo esc_attr( $s['inner_tab_is_content_collapsible'] ); ?>">
												<div class="e-inner-tab-text">
													<?php $this->add_inline_editing_attributes( $tab['key'], 'advanced' ); ?>
													<div <?php $this->print_render_attribute_string( $tab['key'] ); ?>>
														<?php echo $this->parse_text_editor( $tab['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?>
													</div>
												</div>
												<div class="e-inner-tab-buttons">
													<button class="show-button"><?php echo $s['inner_tab_label_show_more']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?></button>
													<button><?php echo $s['inner_tab_label_show_less']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?></button>
												</div>
											</div>
										<?php endif; ?>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
