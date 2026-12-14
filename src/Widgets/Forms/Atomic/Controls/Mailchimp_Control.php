<?php
/**
 * Mailchimp audience, groups and field mapping controls of the atomic form.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic\Controls;

use Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One class for the three Mailchimp controls; the control type follows the prop it is bound to
 * (the same names and types as Elementor Pro's `Mailchimp_Control`).
 */
class Mailchimp_Control extends Atomic_Control_Base {

	const AUDIENCE   = 'mailchimp-audience';
	const GROUPS     = 'mailchimp-groups';
	const FIELDS_MAP = 'mailchimp-fields-map';

	/**
	 * Control type by bound prop.
	 *
	 * @var array<string,string>
	 */
	const CONTROL_TYPES = array(
		self::AUDIENCE   => 'mailchimp-audience',
		self::GROUPS     => 'mailchimp-groups',
		self::FIELDS_MAP => 'mailchimp-fields-map',
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_type(): string {
		$bind = $this->get_bind();
		return isset( self::CONTROL_TYPES[ $bind ] ) ? self::CONTROL_TYPES[ $bind ] : self::CONTROL_TYPES[ self::AUDIENCE ];
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_props(): array {
		return array();
	}
}
