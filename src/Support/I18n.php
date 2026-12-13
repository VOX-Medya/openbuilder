<?php
/**
 * Translations: the plugin's own files, the files of its scripts, and a fallback to Elementor's words.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads translations and fills gaps.
 *
 * OpenBuilder shares many labels with Elementor ("Typography", "Text Color", ...). Where OpenBuilder has
 * no translation of its own for the current language, the same English text is looked up in Elementor's
 * language pack, so a site in any of Elementor's languages is mostly translated from day one.
 */
class I18n {

	const DOMAIN = 'openbuilder';

	/**
	 * Text domains to borrow from, in order. A domain is used only when it has translations loaded or loadable.
	 */
	const FALLBACK_DOMAINS = array( 'elementor-pro', 'elementor' );

	/**
	 * Private text domain that holds the site's own Elementor Pro language file while Pro is not active.
	 */
	const PACK_DOMAIN = 'openbuilder-pro-pack';

	/**
	 * Locale the cached state below belongs to (null: nothing checked yet).
	 *
	 * @var string|null
	 */
	private static $locale = null;

	/**
	 * Whether the site's Elementor Pro language file is loaded for $locale.
	 *
	 * @var bool
	 */
	private static $pack = false;

	/**
	 * Hooks everything.
	 */
	public static function register() {
		add_filter( 'gettext_' . self::DOMAIN, array( __CLASS__, 'fallback' ), 10, 2 );
		add_filter( 'gettext_with_context_' . self::DOMAIN, array( __CLASS__, 'fallback_with_context' ), 10, 3 );
		add_filter( 'ngettext_' . self::DOMAIN, array( __CLASS__, 'plural' ), 10, 4 );
		add_filter( 'ngettext_with_context_' . self::DOMAIN, array( __CLASS__, 'plural_with_context' ), 10, 5 );
		// A language switch (WPML, Polylang, switch_to_locale) forgets the checks. A locale changed only through
		// the pre_determine_locale / determine_locale / locale filters fires no action; that is caught by the
		// locale comparison in sync().
		add_action( 'change_locale', array( __CLASS__, 'reset' ) );

		foreach ( array( 'admin_enqueue_scripts', 'wp_enqueue_scripts', 'elementor/editor/after_enqueue_scripts', 'elementor/preview/enqueue_scripts' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'script_translations' ), 999 );
		}
	}

	/**
	 * Forgets the language checks after the language was switched.
	 */
	public static function reset() {
		self::$locale = null;
	}

	/**
	 * Brings the cached state in line with the locale in effect right now.
	 *
	 * The call to determine_locale() is cheap and answers for every way a locale can change, so it runs on each
	 * lookup; only the pack load and the file checks are kept per locale.
	 *
	 * @return string Current locale.
	 */
	private static function sync() {
		$locale = determine_locale();
		if ( $locale !== self::$locale ) {
			self::prepare( $locale );
		}
		return $locale;
	}

	/**
	 * Works out what a locale needs: nothing (English), or the site's Pro language file.
	 *
	 * The file goes through load_textdomain(), so the translation_file_format, load_textdomain_mofile and
	 * load_translation_file filters apply. That function makes the locale it loads WordPress's active locale for
	 * every text domain; the previous active locale is put back right after.
	 *
	 * @param string $locale Locale.
	 */
	private static function prepare( $locale ) {
		self::$locale = $locale;
		self::$pack   = false;
		unload_textdomain( self::PACK_DOMAIN );

		// Elementor Pro itself is active: its own domain is borrowed from below, and the file belongs to it.
		if ( 'en_US' === $locale || defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}

		/**
		 * Filters the folder that holds the site's Elementor Pro language files (elementor-pro-<locale>.mo or .l10n.php).
		 *
		 * @param string $dir    Folder, without a trailing slash.
		 * @param string $locale Locale, for example de_DE.
		 */
		$dir        = (string) apply_filters( 'openbuilder/i18n/pack_directory', WP_LANG_DIR . '/plugins', $locale );
		$controller = \WP_Translation_Controller::get_instance();
		$previous   = $controller->get_locale();

		self::$pack = load_textdomain( self::PACK_DOMAIN, $dir . '/elementor-pro-' . $locale . '.mo', $locale ) && is_textdomain_loaded( self::PACK_DOMAIN );

		if ( $controller->get_locale() !== $previous ) {
			$controller->set_locale( $previous );
		}
	}

	/**
	 * Text domains to borrow from. Resolved on every call so a filter added or removed later in the request counts.
	 *
	 * @return string[]
	 */
	private static function domains() {
		/**
		 * Filters the text domains OpenBuilder borrows missing translations from. Return an empty array to switch
		 * this off, including the use of the site's own Elementor Pro language file. That file stands in for the
		 * 'elementor-pro' domain while Elementor Pro is not active, and it is used only while that domain is listed.
		 *
		 * @param string[] $domains Text domains, first match wins.
		 */
		return (array) apply_filters( 'openbuilder/i18n/fallback_domains', self::FALLBACK_DOMAINS );
	}

	/**
	 * The private pack's translation of a text for the locale in effect, or null when the pack has none.
	 *
	 * The controller is asked for that locale explicitly, so the answer never comes from another language's
	 * catalog, whatever WordPress's active locale is.
	 *
	 * @param string      $text    Original text.
	 * @param string|null $context Context, or null.
	 * @param string      $locale  Locale in effect.
	 * @return string|null
	 */
	private static function pack_text( $text, $context, $locale ) {
		$found = \WP_Translation_Controller::get_instance()->translate( $text, null === $context ? '' : $context, self::PACK_DOMAIN, $locale );
		return false === $found || $found === $text ? null : $found;
	}

	/**
	 * Whether a domain from the list is one OpenBuilder should translate from.
	 *
	 * @param string $domain Text domain.
	 * @return bool
	 */
	private static function usable_domain( $domain ) {
		if ( self::DOMAIN === $domain ) {
			return false;
		}
		// With the site's own pack loaded it answers for the 'elementor-pro' domain (deterministic precedence), so
		// the public domain is not asked. Without a pack, a public 'elementor-pro' domain that something else
		// loaded (a translation plugin, a custom folder) fills the missing translations.
		return 'elementor-pro' !== $domain || defined( 'ELEMENTOR_PRO_VERSION' ) || ! self::$pack;
	}

	/**
	 * Translates a text with the pack first, then OpenBuilder's own result, then the borrowed domains.
	 *
	 * @param string      $translation Translated text (equals $text when there is no translation).
	 * @param string      $text        Original text.
	 * @param string|null $context     Context, or null.
	 * @return string
	 */
	private static function resolve( $translation, $text, $context ) {
		$locale = self::sync();
		if ( '' === $text || 'en_US' === $locale ) {
			return $translation;
		}

		$domains = self::domains();
		if ( self::$pack && in_array( 'elementor-pro', $domains, true ) ) {
			$packed = self::pack_text( $text, $context, $locale );
			if ( null !== $packed ) {
				return $packed;
			}
		}

		if ( $translation !== $text ) {
			return $translation;
		}

		foreach ( $domains as $domain ) {
			if ( ! self::usable_domain( $domain ) ) {
				continue;
			}
			$borrowed = null === $context ? translate( $text, $domain ) : translate_with_gettext_context( $text, $context, $domain ); // phpcs:ignore WordPress.WP.I18n -- the text is an OpenBuilder string that Elementor (Pro) also has.
			if ( $borrowed !== $text ) {
				return $borrowed;
			}
		}

		return $translation;
	}

	/**
	 * The private pack's plural form, when the pack has the message; WordPress's result otherwise.
	 *
	 * @param string      $translation Result of WordPress.
	 * @param string      $single      Singular text.
	 * @param string      $plural      Plural text.
	 * @param int         $number      Count.
	 * @param string|null $context     Context, or null.
	 * @return string
	 */
	private static function resolve_plural( $translation, $single, $plural, $number, $context ) {
		$locale = self::sync();
		if ( ! self::$pack || 'en_US' === $locale || ! in_array( 'elementor-pro', self::domains(), true ) ) {
			return $translation;
		}
		$found = \WP_Translation_Controller::get_instance()->translate_plural( array( $single, $plural ), (int) $number, null === $context ? '' : $context, self::PACK_DOMAIN, $locale );
		return false === $found ? $translation : $found;
	}

	/**
	 * Plural filter (ngettext).
	 *
	 * @param string $translation Result of WordPress.
	 * @param string $single      Singular text.
	 * @param string $plural      Plural text.
	 * @param int    $number      Count.
	 * @return string
	 */
	public static function plural( $translation, $single, $plural, $number ) {
		return self::resolve_plural( $translation, $single, $plural, $number, null );
	}

	/**
	 * Plural filter with a context (ngettext_with_context).
	 *
	 * @param string $translation Result of WordPress.
	 * @param string $single      Singular text.
	 * @param string $plural      Plural text.
	 * @param int    $number      Count.
	 * @param string $context     Context.
	 * @return string
	 */
	public static function plural_with_context( $translation, $single, $plural, $number, $context ) {
		return self::resolve_plural( $translation, $single, $plural, $number, $context );
	}

	/**
	 * Uses Elementor's translation of the same text when OpenBuilder has none.
	 *
	 * With the site's own Elementor Pro language file around (Pro removed, file kept), its words win over
	 * OpenBuilder's for the same English text, so migrated sites keep the wording visitors saw.
	 *
	 * @param string $translation Translated text (equals $text when there is no translation).
	 * @param string $text        Original text.
	 * @return string
	 */
	public static function fallback( $translation, $text ) {
		return self::resolve( $translation, $text, null );
	}

	/**
	 * Same as fallback(), for strings with a context.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @param string $context     Context.
	 * @return string
	 */
	public static function fallback_with_context( $translation, $text, $context ) {
		return self::resolve( $translation, $text, $context );
	}

	/**
	 * Text for saved pages that already show in the site language: Elementor Pro's words first (the site's
	 * pack, or the public domain while Pro is active or something loaded it), then OpenBuilder's own. Follows
	 * the openbuilder/i18n/fallback_domains opt-out.
	 *
	 * @param string $text English text.
	 * @return string
	 */
	public static function front_text( $text ) {
		$locale = self::sync();
		if ( '' === $text || 'en_US' === $locale ) {
			return $text;
		}
		if ( in_array( 'elementor-pro', self::domains(), true ) ) {
			if ( self::$pack ) {
				$pro = self::pack_text( $text, null, $locale );
			} elseif ( self::usable_domain( 'elementor-pro' ) ) {
				$pro = translate( $text, 'elementor-pro' ); // phpcs:ignore WordPress.WP.I18n -- the text is an OpenBuilder string that Elementor Pro also has.
				$pro = $pro === $text ? null : $pro;
			} else {
				$pro = null;
			}
			if ( null !== $pro ) {
				return $pro;
			}
		}
		return translate( $text, self::DOMAIN ); // phpcs:ignore WordPress.WP.I18n
	}

	/**
	 * Points every OpenBuilder script that uses wp.i18n to the plugin's own language files.
	 */
	public static function script_translations() {
		$scripts = wp_scripts();
		foreach ( $scripts->registered as $handle => $script ) {
			if ( ! is_string( $script->src ) || 0 !== strpos( $script->src, OPENBUILDER_URL ) || ! in_array( 'wp-i18n', (array) $script->deps, true ) ) {
				continue;
			}
			if ( empty( $script->translations_path ) ) {
				wp_set_script_translations( $handle, self::DOMAIN, OPENBUILDER_PATH . 'languages' );
			}
		}
	}

	/**
	 * Languages shipped with the plugin, read from the files in /languages.
	 *
	 * @return string[] Locale codes, for example tr_TR.
	 */
	public static function bundled_locales() {
		$locales = array();
		foreach ( (array) glob( OPENBUILDER_PATH . 'languages/' . self::DOMAIN . '-*.mo' ) as $file ) {
			$locales[] = substr( basename( $file, '.mo' ), strlen( self::DOMAIN ) + 1 );
		}
		sort( $locales );
		return $locales;
	}
}
