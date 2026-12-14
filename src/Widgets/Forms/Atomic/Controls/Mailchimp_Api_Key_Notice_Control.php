<?php
/**
 * Notice that asks for a Mailchimp API key.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic\Controls;

use Elementor\Modules\AtomicWidgets\Controls\Types\Notice_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `mailchimp-api-key-notice` control: the notice shows only while no key is available.
 */
class Mailchimp_Api_Key_Notice_Control extends Notice_Control {

	const CONTROL_TYPE = 'mailchimp-api-key-notice';

	/**
	 * Whether a site-wide key is saved when the panel opens.
	 *
	 * @var bool
	 */
	private $has_global_api_key = false;

	/**
	 * {@inheritdoc}
	 */
	public function get_type(): string {
		return self::CONTROL_TYPE;
	}

	/**
	 * Sets whether a site-wide key exists.
	 *
	 * @param bool $has_global_api_key Whether it does.
	 * @return $this
	 */
	public function set_has_global_api_key( bool $has_global_api_key ): self {
		$this->has_global_api_key = $has_global_api_key;
		return $this;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_props(): array {
		return array_merge( parent::get_props(), array( 'hasGlobalApiKey' => $this->has_global_api_key ) );
	}
}
