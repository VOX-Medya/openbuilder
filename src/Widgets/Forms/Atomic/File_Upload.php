<?php
/**
 * Atomic file upload.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Number_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\PropDependencies\Manager as Dependency_Manager;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-file-upload`.
 */
class File_Upload extends Field_Element {

	const DEFAULT_MAX_FILE_SIZE_MB = 5;
	const DEFAULT_FILE_TYPES       = 'jpg, png, pdf, zip';

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-file-upload';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return 'input';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'File upload', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-file-upload';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'file', 'upload', 'attachment', 'document' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		$when_multiple = Dependency_Manager::make()
			->where(
				array(
					'operator' => 'eq',
					'path'     => array( 'multiple' ),
					'value'    => true,
					'effect'   => 'hide',
				)
			)
			->get();

		return array_merge(
			array(
				'classes'         => Classes_Prop_Type::make()->default( array() ),
				'attachment-type' => String_Prop_Type::make()->default( 'link' )->enum( array( 'link', 'attach', 'both' ) ),
				'max-file-size'   => Number_Prop_Type::make()->default( self::DEFAULT_MAX_FILE_SIZE_MB )->meta( 'suffix', 'MB' ),
				'file-types'      => String_Prop_Type::make()->default( self::DEFAULT_FILE_TYPES ),
				'multiple'        => Boolean_Prop_Type::make()->default( false ),
				'max-files'       => Number_Prop_Type::make()->default( 1 )->set_dependencies( $when_multiple ),
				'required'        => Boolean_Prop_Type::make()->default( false ),
				'attributes'      => self::attributes_prop(),
				self::CSSID       => self::cssid_prop( 'ID of the file upload field, should be unique and describe the file requested (e.g. resume-file).' ),
			),
			self::webmcp_props()
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		$type_control = class_exists( '\Elementor\Modules\AtomicWidgets\Controls\Types\Attachment_Type_Control' )
			? '\Elementor\Modules\AtomicWidgets\Controls\Types\Attachment_Type_Control'
			: Select_Control::class;

		return array_merge(
			array(
				Section::make()
					->set_label( __( 'Content', 'openbuilder' ) )
					->set_id( 'content' )
					->set_items(
						array(
							$type_control::bind_to( 'attachment-type' )
								->set_label( __( 'Send file', 'openbuilder' ) )
								->set_options(
									array(
										array(
											'label' => __( 'Email with link', 'openbuilder' ),
											'value' => 'link',
										),
										array(
											'label' => __( 'Email with attachment', 'openbuilder' ),
											'value' => 'attach',
										),
										array(
											'label' => __( 'Email with both', 'openbuilder' ),
											'value' => 'both',
										),
									)
								),
							Number_Control::bind_to( 'max-file-size' )->set_label( __( 'Max file size', 'openbuilder' ) )->set_min( 1 ),
							Text_Control::bind_to( 'file-types' )->set_label( __( 'Allowed file types', 'openbuilder' ) )->set_placeholder( 'pdf, docx, jpg' ),
							Switch_Control::bind_to( 'multiple' )->set_label( __( 'Multiple files', 'openbuilder' ) ),
							Number_Control::bind_to( 'max-files' )->set_label( __( 'Max files', 'openbuilder' ) )->set_min( 1 ),
							Switch_Control::bind_to( 'required' )->set_label( __( 'Required', 'openbuilder' ) ),
						)
					),
				$this->settings_section(),
			),
			self::webmcp_controls()
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/file-upload' => self::template( 'file-upload' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			'base' => Style_Definition::make()
				->add_variant(
					Style_Variant::make()->add_props(
						array(
							'border-radius' => self::size( 0 ),
							'height'        => self::size( 36 ),
							'border-color'  => Color_Prop_Type::generate( '#D6D5D5' ),
							'font-size'     => self::size( 12 ),
							'color'         => Color_Prop_Type::generate( '#0c0d0e' ),
						)
					)
				)
				->add_variant( self::focus_variant() ),
		);
	}
}
