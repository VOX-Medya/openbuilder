<?php
/**
 * Class files sit where the autoloader looks for them, letter case included.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * macOS and Windows find `controls/Foo.php` for the class `Controls\Foo`; Linux servers do not,
 * and the site stops with a fatal error.
 */
class ClassPathCaseTest extends TestCase {

	public function test_class_files_match_their_names_with_letter_case() {
		$src   = dirname( __DIR__, 2 ) . '/src';
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ) );
		$wrong = array();
		$seen  = 0;

		foreach ( $files as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}
			$code = file_get_contents( $file->getPathname() );
			if ( ! preg_match( '/^namespace\s+OpenBuilder(\\\\[\w\\\\]+)?;/m', $code, $namespace ) ) {
				continue;
			}
			if ( ! preg_match( '/^(?:abstract\s+|final\s+)*(?:class|interface|trait)\s+(\w+)/m', $code, $class ) ) {
				continue;
			}
			++$seen;
			$expected = ltrim( str_replace( '\\', '/', ( $namespace[1] ?? '' ) . '\\' . $class[1] ), '/' ) . '.php';
			$actual   = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $src ) ) ), '/' );
			if ( $expected !== $actual ) {
				$wrong[] = $actual . ' (expected ' . $expected . ')';
			}
		}

		$this->assertGreaterThan( 100, $seen );
		$this->assertSame( array(), $wrong );
	}
}
