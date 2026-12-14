<?php
/**
 * Built-in atomic form action types.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\AtomicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\AtomicForm\Actions\Action_Type`.
 */
class Action_Type {
	const EMAIL               = 'email';
	const COLLECT_SUBMISSIONS = 'collect-submissions';
	const WEBHOOK             = 'webhook';
	const REDIRECT            = 'redirect';
	const POPUP               = 'popup';
	const MAILCHIMP           = 'mailchimp';

	/**
	 * All built-in types.
	 *
	 * @return string[]
	 */
	public static function get_all_types(): array {
		return array( self::EMAIL, self::COLLECT_SUBMISSIONS, self::WEBHOOK, self::REDIRECT, self::POPUP, self::MAILCHIMP );
	}

	/**
	 * `email_2` is the second email action: both are `email`.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	public static function normalize_email_actions( string $type ): string {
		return preg_match( '/^' . preg_quote( self::EMAIL, '/' ) . '_\d+$/', $type ) ? self::EMAIL : $type;
	}

	/**
	 * Whether a type is a built-in one.
	 *
	 * @param string $type Type.
	 * @return bool
	 */
	public static function is_valid( string $type ): bool {
		return in_array( self::normalize_email_actions( $type ), self::get_all_types(), true );
	}
}
