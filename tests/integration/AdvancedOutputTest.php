<?php
/**
 * Shared output tests. Also runnable with --no-configuration, without WordPress.
 *
 * @package OpenBuilder
 */

use OpenBuilder\DynamicTags\Advanced_Output;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/src/DynamicTags/Advanced_Output.php';

/** Minimal parent to verify rendering and the unused-settings delegation. */
class AdvancedOutputParent {
	public $settings = array();
	public $raw = '';
	public $renders = 0;

	public function get_settings() {
		return $this->settings;
	}

	public function get_content( array $options = array() ) {
		return 'parent:' . ( $options['sentinel'] ?? '' );
	}

	public function render() {
		++$this->renders;
		echo $this->raw;
	}
}

/** Fixture uses the same trait as production tags. */
class AdvancedOutputFixture extends AdvancedOutputParent {
	use Advanced_Output;
}

/** Pure transformations and output pipeline regressions. */
class AdvancedOutputTest extends TestCase {

	/** @dataProvider transform_cases */
	public function test_transform( $raw, $settings, $expected ) {
		$this->assertSame( $expected, AdvancedOutputFixture::transform_output( $raw, $settings ) );
	}

	public static function transform_cases() {
		return array(
			'unused HTML' => array( '<b>Été &amp; 0</b>\n', array(), '<b>Été &amp; 0</b>\n' ),
			'zero unchanged' => array( '0', array(), '0' ),
			'strip' => array( '<b>Été</b>', array( 'ob_strip_html' => 'yes' ), 'Été' ),
			'upper' => array( 'été κόσμος', array( 'ob_case' => 'upper' ), 'ÉTÉ ΚΌΣΜΟΣ' ),
			'lower' => array( 'ÉTÉ', array( 'ob_case' => 'lower' ), 'été' ),
			'title' => array( 'été à PARIS', array( 'ob_case' => 'title' ), 'Été À Paris' ),
			'sentence' => array( '«ÉTÉ À PARIS. ÇA VA! OUI?', array( 'ob_case' => 'sentence' ), '«Été à paris. Ça va! Oui?' ),
			'literal replace' => array( 'a.*a.*', array( 'ob_find' => '.*', 'ob_replace' => '$1' ), 'a$1a$1' ),
			'delete' => array( 'été', array( 'ob_find' => 'é', 'ob_replace' => '' ), 't' ),
			'empty find' => array( 'abc', array( 'ob_find' => '', 'ob_replace' => 'x' ), 'abc' ),
			'characters' => array( '<strong>é雪🙂ab</strong>', array( 'ob_truncate' => 3 ), 'é雪🙂…' ),
			'words' => array( '<b>é雪</b>  trois\nfour', array( 'ob_truncate' => 1, 'ob_truncate_unit' => 'words', 'ob_truncate_more' => '!' ), 'é雪!' ),
			'no suffix when short' => array( '<b>été</b>', array( 'ob_truncate' => 3 ), 'été' ),
			'disabled truncate' => array( '<b>été</b>', array( 'ob_truncate' => 0 ), '<b>été</b>' ),
			'empty suffix' => array( 'é雪🙂', array( 'ob_truncate' => 2, 'ob_truncate_more' => '' ), 'é雪' ),
			'number' => array( '12345.678', array( 'ob_number_decimals' => 2 ), '12,345.68' ),
			'zero decimals' => array( '1234.6', array( 'ob_number_decimals' => 0 ), '1,235' ),
			'zero number' => array( '0', array( 'ob_number_decimals' => 2 ), '0.00' ),
			'separators' => array( '-12345.678', array( 'ob_number_decimals' => 2, 'ob_number_thousands' => ' ', 'ob_number_point' => ',' ), '-12 345,68' ),
			'empty separators' => array( '1234.5', array( 'ob_number_decimals' => 1, 'ob_number_thousands' => '', 'ob_number_point' => '' ), '12345' ),
			'number disabled' => array( '1234.50', array( 'ob_number_decimals' => '' ), '1234.50' ),
			'not numeric' => array( '12 cats', array( 'ob_number_decimals' => 2 ), '12 cats' ),
			'order' => array( '<b>ÉTÉ PARIS</b>', array( 'ob_strip_html' => 'yes', 'ob_case' => 'lower', 'ob_find' => 'paris', 'ob_replace' => 'ici', 'ob_truncate' => 5 ), 'été i…' ),
		);
	}

	public function test_date_formatter_is_injected_and_invalid_dates_stay_unchanged() {
		$calls = 0;
		$formatter = function ( $format, $timestamp ) use ( &$calls ) {
			++$calls;
			$this->assertSame( 'Y/m/d', $format );
			$this->assertSame( 1709164800, $timestamp );
			return 'localized date';
		};
		$settings = array( 'ob_date_format' => 'Y/m/d' );
		$this->assertSame( 'localized date', AdvancedOutputFixture::transform_output( '2024-02-29T00:00:00+00:00', $settings, $formatter ) );
		$this->assertSame( 'invalid', AdvancedOutputFixture::transform_output( 'invalid', $settings, $formatter ) );
		$this->assertSame( 1, $calls );
	}

	public function test_relative_dates_use_an_explicit_base() {
		$formatter = function ( $format, $timestamp ) {
			return gmdate( $format, $timestamp );
		};
		$this->assertSame( '2024-03-01', AdvancedOutputFixture::transform_output( '+1 day', array( 'ob_date_format' => 'Y-m-d' ), $formatter, 1709164800 ) );
	}

	public function test_zero_text_fallback_remains_a_string() {
		$tag = new AdvancedOutputFixture();
		$tag->settings = array( 'ob_strip_html' => 'yes', 'fallback' => '0' );
		$this->assertSame( '0', $tag->get_content() );
	}

	public function test_defaults_delegate_options_to_elementor() {
		$tag = new AdvancedOutputFixture();
		$tag->settings = array( 'ob_case' => 'none', 'ob_truncate' => '', 'ob_number_decimals' => '', 'ob_truncate_more' => '…' );
		$this->assertSame( 'parent:options', $tag->get_content( array( 'sentinel' => 'options' ) ) );
		$this->assertSame( 0, $tag->renders );
	}

	public function test_wrappers_follow_transforms_and_render_runs_once() {
		$tag = new AdvancedOutputFixture();
		$tag->raw = '<b>été</b>';
		$tag->settings = array( 'ob_strip_html' => 'yes', 'ob_case' => 'upper', 'before' => '<i>', 'after' => '</i>', 'fallback' => 'fallback' );
		$this->assertSame( '<i>ÉTÉ</i>', $tag->get_content() );
		$this->assertSame( 1, $tag->renders );
	}

	public function test_empty_hide_skips_text_fallback_but_keeps_zero() {
		$tag = new AdvancedOutputFixture();
		$tag->settings = array( 'ob_empty_hide' => 'yes', 'fallback' => 'fallback', 'before' => '[', 'after' => ']' );
		$this->assertSame( '', $tag->get_content() );
		$tag->raw = '0';
		$this->assertSame( '[0]', $tag->get_content() );
	}

	public function test_render_override_is_respected() {
		$tag = new class() extends AdvancedOutputFixture {
			public function render() {
				echo 'été';
			}
		};
		$tag->settings = array( 'ob_case' => 'upper' );
		$this->assertSame( 'ÉTÉ', $tag->get_content() );
	}

	public function test_throwing_render_restores_output_buffer() {
		$tag = new class() extends AdvancedOutputFixture {
			public function render() {
				echo 'partial';
				throw new RuntimeException( 'render failed' );
			}
		};
		$tag->settings = array( 'ob_strip_html' => 'yes' );
		$level = ob_get_level();
		try {
			$tag->get_content();
			$this->fail( 'The render exception must propagate.' );
		} catch ( RuntimeException $exception ) {
			$this->assertSame( 'render failed', $exception->getMessage() );
		}
		$this->assertSame( $level, ob_get_level() );
	}

	public function test_transformed_empty_uses_unwrapped_fallback() {
		$tag = new AdvancedOutputFixture();
		$tag->raw = '<b></b>';
		$tag->settings = array( 'ob_strip_html' => 'yes', 'fallback' => 'fallback', 'before' => '[', 'after' => ']' );
		$this->assertSame( 'fallback', $tag->get_content() );
		$tag->settings['ob_empty_hide'] = 'yes';
		$this->assertSame( '', $tag->get_content() );
	}
}
