<?php
/**
 * Autocomplete select control for posts, terms and authors.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Query;

use Elementor\Control_Select2;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A select2 control whose options are searched over AJAX. It saves the same
 * values as a plain select2 (an id or a list of ids).
 */
class Query_Control extends Control_Select2 {

	const TYPE = 'query';

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return self::TYPE;
	}

	/**
	 * Adds `query`: arguments passed as they are to the lookup.
	 *
	 * @return array
	 */
	protected function get_default_settings() {
		return array_merge( parent::get_default_settings(), array( 'query' => '' ) );
	}
}
