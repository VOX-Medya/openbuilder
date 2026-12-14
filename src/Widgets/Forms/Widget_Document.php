<?php
/**
 * Library document holding one global widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Core\Base\Document;
use Elementor\Modules\Library\Documents\Library_Document;
use Elementor\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `_elementor_template_type` = widget. Its single element is the source of
 * every `global` element that points to it.
 */
class Widget_Document extends Library_Document {

	/**
	 * Export group of global widgets (Pro's name); the kit component of the same name carries them.
	 */
	const EXPORT_GROUP = 'global-widget';

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                    = parent::get_properties();
		$properties['admin_tab_group'] = 'library';
		$properties['show_in_library'] = false;
		$properties['is_editable']     = false;
		$properties['show_in_finder']  = false;
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'widget';
	}

	/**
	 * Lets users who can edit this template save it, although the type is not
	 * edited on its own (Pro does the same).
	 *
	 * @return bool
	 */
	public function is_editable_by_current_user() {
		return User::is_current_user_can_edit( $this->get_main_id() );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return esc_html__( 'Global widget', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return esc_html__( 'Global widgets', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function import( array $data ) {
		parent::import( $data );
		if ( ! empty( $data['content'][0]['widgetType'] ) ) {
			$this->update_main_meta( Global_Widgets::WIDGET_TYPE_META_KEY, $data['content'][0]['widgetType'] );
		}
	}

	/**
	 * Global widget templates are always published.
	 *
	 * @param array $data Data.
	 * @return bool
	 */
	public function save( $data ) {
		$data['settings'] = array( 'post_status' => Document::STATUS_PUBLISH );
		return parent::save( $data );
	}
}
