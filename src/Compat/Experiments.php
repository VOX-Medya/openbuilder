<?php
/**
 * Experiment names of the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Themes and add-ons ask Elementor whether "mega-menu" and similar experiments are on before they
 * use the matching feature. OpenBuilder always provides these features, so the names are registered
 * as fixed, active and hidden.
 */
class Experiments {

	const NAMES = array( 'mega-menu', 'e_pro_collection_loop', 'theme_builder_v2', 'e_pro_atomic_form' );

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/experiments/default-features-registered', array( $this, 'add' ) );
	}

	/**
	 * Registers the names that nothing else has registered.
	 *
	 * @param \Elementor\Core\Experiments\Manager $manager Experiments manager.
	 */
	public function add( $manager ) {
		if ( ! is_object( $manager ) || ! method_exists( $manager, 'add_feature' ) ) {
			return;
		}

		foreach ( self::NAMES as $name ) {
			if ( $manager->get_features( $name ) ) {
				continue;
			}
			$manager->add_feature(
				array(
					'name'           => $name,
					'title'          => $name,
					'hidden'         => true,
					'mutable'        => false,
					'default'        => \Elementor\Core\Experiments\Manager::STATE_ACTIVE,
					'release_status' => \Elementor\Core\Experiments\Manager::RELEASE_STATUS_STABLE,
				)
			);
		}
	}
}
