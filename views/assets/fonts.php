<?php
/**
 * Font variation editor.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="ob-font-rows">
<?php foreach ( $rows as $index => $row ) :
	$row = \OpenBuilder\Widgets\Assets\Fonts::clean_row( $row );
	?>
	<fieldset class="ob-font-row">
		<legend><?php esc_html_e( 'Font variation', 'openbuilder' ); ?></legend>
		<label><?php esc_html_e( 'Type', 'openbuilder' ); ?> <select name="font_face[<?php echo esc_attr( $index ); ?>][font_type]">
			<option value=""><?php esc_html_e( 'Static', 'openbuilder' ); ?></option>
			<option value="variable" <?php selected( $row['font_type'], 'variable' ); ?>><?php esc_html_e( 'Variable', 'openbuilder' ); ?></option>
		</select></label>
		<?php foreach ( array(
'font_weight' => array( 'normal', 'bold', '100', '200', '300', '400', '500', '600', '700', '800', '900' ),
'font_style'  => array( 'normal', 'italic', 'oblique' )
) as $key => $values ) : ?>
		<label><?php echo 'font_weight' === $key ? esc_html__( 'Weight', 'openbuilder' ) : esc_html__( 'Style', 'openbuilder' ); ?>
		<select name="font_face[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $key ); ?>]">
		<?php foreach ( $values as $value ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row[ $key ], $value ); ?>><?php echo esc_html( ucfirst( $value ) ); ?></option>
		<?php endforeach; ?>
		</select></label>
		<?php endforeach; ?>
		<?php foreach ( array( 'weight', 'width' ) as $axis ) : ?>
		<p><label><input type="checkbox" name="font_face[<?php echo esc_attr( $index ); ?>][variable_<?php echo esc_attr( $axis ); ?>]" value="yes" <?php checked( $row[ 'variable_' . $axis ], 'yes' ); ?>> <?php echo 'weight' === $axis ? esc_html__( 'Variable weight', 'openbuilder' ) : esc_html__( 'Variable width', 'openbuilder' ); ?></label>
		<?php foreach ( array( 'min', 'max' ) as $end ) : ?>
		<label><?php echo 'min' === $end ? esc_html__( 'Minimum', 'openbuilder' ) : esc_html__( 'Maximum', 'openbuilder' ); ?> <input type="number" min="0" max="1000" name="font_face[<?php echo esc_attr( $index ); ?>][variable_<?php echo esc_attr( $axis . '_' . $end ); ?>]" value="<?php echo esc_attr( $row[ 'variable_' . $axis . '_' . $end ] ); ?>"></label>
		<?php endforeach; ?></p>
		<?php endforeach; ?>
		<?php foreach ( \OpenBuilder\Widgets\Assets\Fonts::formats() as $ext => $mime ) : ?>
		<p class="ob-font-file"><label><?php echo esc_html( strtoupper( $ext ) ); ?>
		<input type="hidden" class="ob-font-id" name="font_face[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $ext ); ?>][id]" value="<?php echo esc_attr( $row[ $ext ]['id'] ); ?>">
		<input type="url" class="ob-font-url regular-text" name="font_face[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $ext ); ?>][url]" value="<?php echo esc_url( $row[ $ext ]['url'] ); ?>"></label>
		<button type="button" class="button ob-select-font" data-ext="<?php echo esc_attr( $ext ); ?>"><?php esc_html_e( 'Select / Upload', 'openbuilder' ); ?></button></p>
		<?php endforeach; ?>
		<button type="button" class="button ob-remove-font"><?php esc_html_e( 'Remove variation', 'openbuilder' ); ?></button>
	</fieldset>
<?php endforeach; ?>
</div>
<button type="button" class="button" id="ob-add-font"><?php esc_html_e( 'Add variation', 'openbuilder' ); ?></button>
