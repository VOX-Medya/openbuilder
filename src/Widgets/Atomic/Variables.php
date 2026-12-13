<?php
/**
 * Size variables for atomic styles.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

use Elementor\Modules\AtomicWidgets\PropTypes\Base\Array_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Base\Object_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Union_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor keeps size variables, but without the add-on it neither prints
 * them in the kit's `:root` rule nor resolves them in styles. This restores
 * both, so `var(--name)` keeps working and keeps its value.
 */
class Variables {

	const SIZE_TYPE = 'global-size-variable';

	/**
	 * CSS properties that never take a size variable.
	 */
	const EXCLUDED = array( 'border-width', 'border-radius', 'box-shadow', 'filter', 'backdrop-filter', 'transform', 'transition' );

	/**
	 * Every variable of the active kit, size variables included.
	 *
	 * @var array|null
	 */
	private static $all = null;

	/**
	 * Size entries to print after a given variable id.
	 *
	 * @var array<string, string>
	 */
	private $after = array();

	/**
	 * Whether Elementor's variables module is here.
	 *
	 * @return bool
	 */
	private static function available() {
		return class_exists( '\Elementor\Modules\Variables\Module' )
			&& class_exists( '\Elementor\Modules\Variables\Storage\Variables_Repository' )
			&& class_exists( '\Elementor\Modules\Variables\PropTypes\Size_Variable_Prop_Type' );
	}

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( ! self::available() ) {
			return;
		}

		add_filter( 'elementor/atomic-widgets/styles/schema', array( $this, 'augment_schema' ) );
		add_action( 'elementor/atomic-widgets/styles/transformers/register', array( $this, 'register_transformer' ) );
		add_action( 'elementor/css-file/post/parse', array( $this, 'prepare_kit_css' ), 5 );
		add_action( 'elementor/css-file/post/parse', array( $this, 'add_leading_entries' ), 20 );
		add_filter( 'elementor/variables/css_entry_additional', array( $this, 'append_entries' ), 10, 3 );
	}

	/**
	 * All variables of the active kit, keyed by id.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$all ) {
			self::$all = array();
			$kit       = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
			if ( $kit ) {
				$repository = new \Elementor\Modules\Variables\Storage\Variables_Repository( $kit );
				$data       = $repository->load()->serialize( true );
				self::$all  = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
			}
		}
		return self::$all;
	}

	/**
	 * Lets size props take a size variable, as the editor saved them.
	 *
	 * @param array $schema Style schema.
	 * @return array
	 */
	public function augment_schema( $schema ) {
		foreach ( $schema as $property => $prop_type ) {
			if ( ! in_array( $property, self::EXCLUDED, true ) ) {
				$schema[ $property ] = $this->with_size_variable( $prop_type );
			}
		}
		return $schema;
	}

	/**
	 * Adds the size variable type wherever a size is accepted.
	 *
	 * @param mixed $prop_type Prop type.
	 * @return mixed
	 */
	private function with_size_variable( $prop_type ) {
		if ( $prop_type instanceof Size_Prop_Type ) {
			return Union_Prop_Type::create_from( $prop_type )->add_prop_type( \Elementor\Modules\Variables\PropTypes\Size_Variable_Prop_Type::make() );
		}

		if ( $prop_type instanceof Union_Prop_Type ) {
			foreach ( $prop_type->get_prop_types() as $inner ) {
				$updated = $this->with_size_variable( $inner );
				if ( $updated instanceof Union_Prop_Type ) {
					foreach ( $updated->get_prop_types() as $type ) {
						$prop_type->add_prop_type( $type );
					}
				}
			}
			return $prop_type;
		}

		if ( $prop_type instanceof Object_Prop_Type ) {
			return $prop_type->set_shape( $this->augment_schema( $prop_type->get_shape() ) );
		}

		if ( $prop_type instanceof Array_Prop_Type ) {
			return $prop_type->set_item_type( $this->with_size_variable( $prop_type->get_item_type() ) );
		}

		return $prop_type;
	}

	/**
	 * Resolves size variables in styles.
	 *
	 * @param \Elementor\Modules\AtomicWidgets\PropsResolver\Transformers_Registry $registry Registry.
	 */
	public function register_transformer( $registry ) {
		self::$all = null;
		$registry->register( self::SIZE_TYPE, new Size_Variable_Transformer() );
	}

	/**
	 * `--name:value;` for one variable, or null when it prints nothing.
	 *
	 * @param string $id       Variable id.
	 * @param array  $variable Variable.
	 * @return string|null
	 */
	private function entry( $id, array $variable ) {
		$name  = sanitize_text_field( array_key_exists( 'deleted_at', $variable ) ? $id : ( isset( $variable['label'] ) ? $variable['label'] : '' ) );
		$value = sanitize_text_field( isset( $variable['value'] ) && is_string( $variable['value'] ) ? $variable['value'] : '' );
		if ( empty( $value ) || empty( $name ) ) {
			return null;
		}
		return "--{$name}:{$value};" . apply_filters( 'elementor/variables/css_entry_additional', '', $variable, $id );
	}

	/**
	 * Works out where each size variable goes in the kit's `:root` rule, so the
	 * rule lists every variable in its saved order.
	 *
	 * @param \Elementor\Core\Files\CSS\Post $css CSS file.
	 */
	public function prepare_kit_css( $css ) {
		$this->after   = array();
		$this->leading = '';
		if ( ! \Elementor\Plugin::$instance->kits_manager->is_kit( $css->get_post_id() ) ) {
			return;
		}

		self::$all = null;
		$anchor    = null;
		foreach ( self::all() as $id => $variable ) {
			$is_size = isset( $variable['type'] ) && self::SIZE_TYPE === $variable['type'];
			if ( ! $is_size ) {
				// Elementor prints this one itself; size entries that follow attach to it.
				$value = isset( $variable['value'] ) && is_string( $variable['value'] ) ? sanitize_text_field( $variable['value'] ) : '';
				$label = array_key_exists( 'deleted_at', $variable ) ? $id : ( isset( $variable['label'] ) ? $variable['label'] : '' );
				if ( ! empty( $value ) && ! empty( sanitize_text_field( $label ) ) ) {
					$anchor = (string) $id;
				}
				continue;
			}

			$entry                     = $this->entry( (string) $id, $variable );
			if ( null === $entry ) {
				continue;
			}
			if ( null === $anchor ) {
				$this->leading .= ( '' === $this->leading ? '' : ' ' ) . $entry;
			} else {
				$this->after[ $anchor ] = ( isset( $this->after[ $anchor ] ) ? $this->after[ $anchor ] : '' ) . ' ' . $entry;
			}
		}
	}

	/**
	 * Size entries placed before any other variable get their own rule.
	 *
	 * @param \Elementor\Core\Files\CSS\Post $css CSS file.
	 */
	public function add_leading_entries( $css ) {
		if ( '' !== $this->leading && \Elementor\Plugin::$instance->kits_manager->is_kit( $css->get_post_id() ) ) {
			$css->get_stylesheet()->add_raw_css( ':root { ' . $this->leading . ' }' );
		}
		$this->leading = '';
	}

	/**
	 * Appends the size entries that follow a variable.
	 *
	 * @param string $additional Extra text.
	 * @param array  $variable   Variable.
	 * @param string $id         Variable id.
	 * @return string
	 */
	public function append_entries( $additional, $variable, $id ) {
		if ( isset( $this->after[ $id ] ) ) {
			$extra = $this->after[ $id ];
			unset( $this->after[ $id ] );
			$additional .= $extra;
		}
		return $additional;
	}

	/**
	 * Size entries waiting to be printed before the first other variable.
	 *
	 * @var string
	 */
	private $leading = '';
}
