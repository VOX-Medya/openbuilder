<?php
/**
 * Base for templates that replace the whole page body (single, archive).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

use Elementor\Controls_Manager;
use Elementor\Core\DocumentTypes\Post;
use Elementor\Modules\PageTemplates\Module as PageTemplatesModule;
use Elementor\TemplateLibrary\Source_Local;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page-like theme template.
 */
abstract class Theme_Page_Document extends Theme_Document {

	const REMOTE_CATEGORY_META_KEY = '_elementor_template_sub_type';

	/**
	 * Constructor.
	 *
	 * @param array $data Document data.
	 */
	public function __construct( array $data = array() ) {
		if ( $data ) {
			add_filter( 'body_class', array( $this, 'filter_body_classes' ) );
		}
		parent::__construct( $data );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_css_wrapper_selector() {
		return 'body.elementor-page-' . $this->get_main_id();
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                              = parent::get_properties();
		$properties['support_wp_page_templates'] = true;
		return $properties;
	}

	/**
	 * Adds `elementor-page-{id}` so the template CSS applies to the page.
	 *
	 * @param string[] $body_classes Classes.
	 * @return string[]
	 */
	public function filter_body_classes( $body_classes ) {
		$is_archive_template = 'archive' === Source_Local::get_template_type( get_the_ID() );
		$add                 = false;

		if ( $this instanceof Archive && ( is_archive() || is_search() || is_home() || $is_archive_template ) ) {
			$add = true;
		} elseif ( $this instanceof Single_Base && ( is_singular() || is_404() ) && ! $is_archive_template ) {
			$add = true;
		}

		if ( $add ) {
			$body_classes[] = 'elementor-page-' . $this->get_main_id();
		}

		return $body_classes;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->start_injection(
			array(
				'of'       => 'post_status',
				'fallback' => array( 'of' => 'post_title' ),
			)
		);

		$this->add_control(
			'page_template',
			array(
				'label'   => __( 'Page Layout', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''                                         => __( 'Default', 'openbuilder' ),
					PageTemplatesModule::TEMPLATE_CANVAS        => __( 'Canvas', 'openbuilder' ),
					PageTemplatesModule::TEMPLATE_HEADER_FOOTER => __( 'Full Width', 'openbuilder' ),
				),
			)
		);

		$this->end_injection();

		Post::register_style_controls( $this );
	}
}
