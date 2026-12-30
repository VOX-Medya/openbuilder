<?php
/**
 * Behaviour the WordPress.org review asked for: clean input, protected uploads, no side effects on render.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Support\Inline_Style;
use OpenBuilder\Widgets\Forms\Form_Record;
use OpenBuilder\Widgets\Forms\Upload_Storage;
use OpenBuilder\Widgets\Loop\Taxonomy\Loop_Filter;
use OpenBuilder\Widgets\Woo\Mini_Cart;
use PHPUnit\Framework\TestCase;

/**
 * One group of tests per finding.
 */
class DirectoryReviewTest extends TestCase {

	/**
	 * Files and folders to delete.
	 *
	 * @var string[]
	 */
	private $files = array();

	/**
	 * Request parameters before the test.
	 *
	 * @var array
	 */
	private $get = array();

	protected function setUp(): void {
		$this->get = $_GET;
	}

	protected function tearDown(): void {
		$_GET = $this->get;
		array_map( 'wp_delete_file', $this->files );
		remove_all_filters( 'openbuilder/forms/upload_path' );
		remove_all_filters( 'openbuilder/forms/upload_url' );
	}

	/**
	 * A widget with settings.
	 *
	 * @param string $type     Widget name.
	 * @param array  $settings Settings.
	 * @return \Elementor\Widget_Base
	 */
	private function widget( $type, array $settings = array() ) {
		return \Elementor\Plugin::$instance->elements_manager->create_element_instance(
			array(
				'id'         => 'abc1234',
				'elType'     => 'widget',
				'widgetType' => $type,
				'settings'   => $settings,
				'elements'   => array(),
			)
		);
	}

	private function render( $widget ) {
		$method = new ReflectionMethod( $widget, 'render' );
		$method->setAccessible( true );
		ob_start();
		$method->invoke( $widget );
		return ob_get_clean();
	}

	public function test_form_values_are_clean_everywhere_on_the_record() {
		$fields = array();
		foreach ( array( 'name' => 'text', 'note' => 'textarea', 'link' => 'url', 'from' => 'hidden', 'pick' => 'checkbox' ) as $id => $type ) {
			$fields[] = array(
				'custom_id'   => $id,
				'field_type'  => $type,
				'field_label' => $id,
			);
		}
		$record = new Form_Record(
			wp_slash(
				array(
					'name'  => "O'Neil <script>alert(1)</script>",
					'note'  => "one\ntwo <b>three</b>",
					'link'  => 'https://example.test/a%20b?x=1',
					'from'  => 'https://example.test/?q=a%2Bb',
					'pick'  => array( 'A <i>b</i>', "C'd" ),
					'extra' => '<img src=x onerror=alert(1)>left',
				)
			),
			array(
				'widgetType' => 'form',
				'settings'   => array( 'form_fields' => $fields ),
			)
		);
		$clean  = $record->get( 'fields' );
		$this->assertSame( "O'Neil", $clean['name']['raw_value'] );
		$this->assertSame( "one\ntwo three", $clean['note']['raw_value'] );
		$this->assertSame( 'https://example.test/a%20b?x=1', $clean['link']['raw_value'], 'An address keeps its encoding.' );
		$this->assertSame( 'https://example.test/?q=a%2Bb', $clean['from']['raw_value'], 'Also in a hidden field.' );
		$this->assertSame( 'https://example.test/?q=a%2Bb', $clean['from']['value'] );
		$this->assertSame( array( 'A b', "C'd" ), $clean['pick']['raw_value'], 'A list stays a list.' );
		$this->assertSame( "A b, C'd", $clean['pick']['value'] );
		$sent = $record->get( 'sent_data' );
		$this->assertSame( "O'Neil", $sent['name'] );
		$this->assertSame( 'left', $sent['extra'] );
	}

	public function test_the_credit_line_is_not_sent_by_default() {
		$action = new \OpenBuilder\Widgets\Forms\Actions\Email();
		$method = new ReflectionMethod( $action, 'default_metadata' );
		$method->setAccessible( true );
		$this->assertNotContains( 'credit', $method->invoke( $action ) );
	}

	/**
	 * Stores a temporary file the way the form handlers do.
	 *
	 * @param string $name  Visitor's file name.
	 * @param string $label Readable part.
	 * @return array
	 */
	private function store( $name, $label = '' ) {
		$tmp = tempnam( get_temp_dir(), 'obreview' );
		file_put_contents( $tmp, 'content of ' . $name );
		$stored = Upload_Storage::store(
			array(
				'name'     => $name,
				'type'     => 'text/plain',
				'tmp_name' => $tmp,
				'error'    => UPLOAD_ERR_OK,
				'size'     => filesize( $tmp ),
			),
			array(
				'action'    => 'obreview',
				'test_form' => false,
			),
			$label
		);
		if ( isset( $stored['path'] ) ) {
			$this->files[] = $stored['path'];
		}
		return $stored;
	}

	public function test_uploads_get_unguessable_names_in_a_denied_folder() {
		$one = $this->store( 'cv.txt' );
		$two = $this->store( 'cv.txt' );
		$this->assertArrayNotHasKey( 'error', $one );
		$this->assertMatchesRegularExpression( '/^[a-f0-9]{32}\.txt$/', basename( $one['path'] ) );
		$this->assertNotSame( $one['path'], $two['path'] );
		$this->assertStringContainsString( 'denied', file_get_contents( dirname( $one['path'] ) . '/.htaccess' ) );
		$this->assertFileExists( dirname( $one['path'] ) . '/index.php' );

		$uploads = wp_upload_dir();
		$this->assertStringStartsNotWith( $uploads['baseurl'], $one['url'], 'The link does not point into the folder.' );
		$this->assertStringEndsWith( basename( $one['path'] ), $one['url'] );
	}

	public function test_a_readable_name_part_cannot_carry_an_extension_or_a_path() {
		$stored = $this->store( 'x.txt', '../Öz geçmiş.php' );
		$this->assertMatchesRegularExpression( '/^[a-f0-9]{32}-Oz-gecmis-php\.txt$/', basename( $stored['path'] ) );
		$this->assertSame( $stored['path'], Upload_Storage::locate( basename( $stored['path'] ) ) );
	}

	public function test_the_readable_part_survives_the_cleaning_of_the_download_address() {
		$name = basename( $this->store( 'x.txt', 'CV - final__v2 -- (1)' )['path'] );
		$this->assertSame( $name, sanitize_file_name( $name ) );
	}

	public function test_the_atomic_form_reaches_the_storage() {
		$method = new ReflectionMethod( \OpenBuilder\Widgets\Forms\Atomic\Submit_Handler::class, 'store_file' );
		$method->setAccessible( true );
		$handler = ( new ReflectionClass( \OpenBuilder\Widgets\Forms\Atomic\Submit_Handler::class ) )->newInstanceWithoutConstructor();
		$stored  = $method->invoke(
			$handler,
			array(
				'name'     => 'cv.txt',
				'type'     => 'text/plain',
				'tmp_name' => __FILE__,
				'error'    => UPLOAD_ERR_OK,
				'size'     => 10,
			)
		);
		$this->assertArrayHasKey( 'error', $stored, 'A file that was not uploaded is refused by WordPress, not by a missing class.' );
	}

	public function test_what_a_visitor_types_cannot_pull_in_other_fields() {
		$record = new Form_Record(
			array(
				'name' => '[all-fields]',
				'pin'  => 'SECRET',
			),
			array(
				'widgetType' => 'form',
				'settings'   => array(
					'form_fields' => array(
						array(
							'custom_id'   => 'name',
							'field_type'  => 'text',
							'field_label' => 'Name',
						),
						array(
							'custom_id'   => 'pin',
							'field_type'  => 'text',
							'field_label' => 'Pin',
						),
					),
				),
			)
		);
		$action = new \OpenBuilder\Widgets\Forms\Actions\Email();
		$method = new ReflectionMethod( $action, 'content' );
		$method->setAccessible( true );
		$this->assertSame( 'Hello [all-fields]', $method->invoke( $action, 'Hello [field id="name"]', $record, '<br>' ) );
		$this->assertStringContainsString( 'SECRET', $method->invoke( $action, '[all-fields]', $record, '<br>' ) );
	}

	public function test_only_our_own_file_names_can_be_downloaded() {
		$stored = $this->store( 'a.txt' );
		$name   = basename( $stored['path'] );
		$this->assertSame( $stored['path'], Upload_Storage::locate( $name ) );
		foreach ( array( '', 'index.php', '.htaccess', '../' . $name, '../../../../wp-config.php', $name . "\n", str_repeat( 'a', 32 ) . '.txt', array( $name ) ) as $bad ) {
			$this->assertSame( '', Upload_Storage::locate( $bad ) );
		}
	}

	public function test_a_site_can_still_choose_the_folder_and_the_address() {
		$dir = trailingslashit( get_temp_dir() ) . 'obreview-' . wp_generate_password( 8, false );
		add_filter(
			'openbuilder/forms/upload_path',
			static function () use ( $dir ) {
				return $dir . '/';
			}
		);
		add_filter(
			'openbuilder/forms/upload_url',
			static function ( $url, $name ) {
				return 'https://files.example.test/' . $name;
			},
			10,
			2
		);
		$stored        = $this->store( 'a.txt' );
		$this->files[] = $dir . '/index.php';
		$this->files[] = $dir . '/.htaccess';
		$this->assertSame( $dir, dirname( $stored['path'] ) );
		$this->assertSame( 'https://files.example.test/' . basename( $stored['path'] ), $stored['url'] );
		$this->assertStringNotContainsString( 'denied', file_get_contents( $dir . '/.htaccess' ), 'A folder served on purpose stays reachable.' );
	}

	/**
	 * Filters read from request parameters.
	 *
	 * @param array $get Parameters, decoded as PHP does.
	 * @return array
	 */
	private function filters( array $get ) {
		$_GET   = wp_slash( $get );
		$filter = new Loop_Filter();
		$method = new ReflectionMethod( $filter, 'read_params' );
		$method->setAccessible( true );
		$method->invoke( $filter, Loop_Filter::url_params() );
		return $filter->get_query_string_filters();
	}

	public function test_filter_terms_are_split_before_they_are_cleaned() {
		$all = $this->filters( array( 'e-filter-abc1234-category' => 'one two' ) );
		$this->assertSame( array( 'terms' => array( 'one', 'two' ), 'logicalJoin' => 'AND' ), $all['abc1234']['taxonomy']['category'] );

		$any = $this->filters( array( 'e-filter-abc1234-category' => 'one~two' ) );
		$this->assertSame( array( 'terms' => array( 'one', 'two' ), 'logicalJoin' => 'OR' ), $any['abc1234']['taxonomy']['category'] );

		$amp = $this->filters( array( 'amp;e-filter-abc1234-category' => 'one' ) );
		$this->assertSame( array( 'one' ), $amp['abc1234']['taxonomy']['category']['terms'] );
	}

	public function test_filter_terms_keep_other_scripts_and_drop_markup() {
		$hebrew = $this->filters( array( 'e-filter-abc1234-category' => 'אבג' ) );
		$this->assertSame( array( 'אבג' ), $hebrew['abc1234']['taxonomy']['category']['terms'] );

		$markup = $this->filters( array( 'e-filter-abc1234-category' => '<script>x</script>news"' ) );
		$this->assertSame( array( 'news' ), $markup['abc1234']['taxonomy']['category']['terms'] );
	}

	public function test_page_links_carry_the_filter_encoded() {
		$method = new ReflectionMethod( \OpenBuilder\Widgets\Site\Posts\Posts_Base::class, 'current_params' );
		$method->setAccessible( true );
		$_GET = wp_slash(
			array(
				'e-filter-abc1234-category' => 'one two',
				'e-filter-abc1234-tag'      => 'אב',
				'other'                     => 'x',
			)
		);
		$link = $method->invoke( null, 'e-filter' );
		$this->assertSame( '&e-filter-abc1234-category=one%20two&e-filter-abc1234-tag=%D7%90%D7%91', $link );
		parse_str( $link, $back );
		$this->assertSame( 'one two', $back['e-filter-abc1234-category'] );
	}

	public function test_inline_css_goes_through_the_style_api() {
		ob_start();
		Inline_Style::print_css( 'openbuilder-review-test', '.a{color:red}' );
		Inline_Style::print_css( 'openbuilder-review-empty', ' ' );
		$html = ob_get_clean();
		ob_start();
		Inline_Style::print_css( 'openbuilder-review-test', '.a{color:blue}' );
		$again = ob_get_clean();
		$this->assertStringContainsString( '.a{color:blue}', $again, 'The same handle can be printed again.' );
		$this->assertStringNotContainsString( 'red', $again );
		$this->assertSame( 1, substr_count( $html, '<style' ) );
		$this->assertStringContainsString( 'openbuilder-review-test-inline-css', $html );
		$this->assertStringContainsString( '.a{color:red}', $html );
	}

	public function test_the_plugin_prints_no_script_or_style_tags_of_its_own() {
		$found = array();
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( OPENBUILDER_PATH . 'src', FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}
			foreach ( token_get_all( file_get_contents( $file->getPathname() ) ) as $token ) {
				if ( is_array( $token ) && ! in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) && preg_match( '/<(style|link rel|script(?! type="text\/template"))\b/', $token[1] ) ) {
					$found[] = $file->getFilename() . ':' . $token[2] . ' ' . trim( $token[1] );
				}
			}
		}
		$this->assertSame( array(), $found );
	}

	public function test_widget_text_is_filtered() {
		$bad  = 'Hi <strong class="x y">you</strong><script>bad()</script>';
		$html = $this->render(
			$this->widget(
				'animated-headline',
				array(
					'headline_style' => 'rotate',
					'rotating_text'  => $bad,
				)
			)
		);
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( 'Hi&nbsp;<strong class="x y">you</strong>', $html );
	}

	public function test_form_defaults_and_choice_labels_cannot_break_out() {
		$html = $this->render(
			$this->widget(
				'form',
				array(
					'form_fields' => array(
						array(
							'_id'         => 'aaa1111',
							'custom_id'   => 'note',
							'field_type'  => 'textarea',
							'field_value' => 'x</textarea><script>bad()</script>',
						),
						array(
							'_id'           => 'aaa2222',
							'custom_id'     => 'pick',
							'field_type'    => 'radio',
							'field_options' => 'I <a href="/x">agree</a><script>bad()</script>|yes',
						),
					),
				)
			)
		);
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( 'x&lt;/textarea&gt;', $html );
		$this->assertStringContainsString( 'I <a href="/x">agree</a>', $html );
	}

	private function need_store() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active.' );
		}
		if ( ! WC()->cart ) {
			wc_load_cart();
		}
	}

	public function test_the_add_to_cart_button_leaves_esc_html_alone() {
		$this->need_store();
		$product = new WC_Product_Simple();
		$product->set_name( 'Review product' );
		$product->set_regular_price( '5' );
		$product->save();
		$escaped = null;
		$probe   = static function () use ( &$escaped ) {
			$escaped = esc_html( '<b>x</b>' );
		};
		add_action( 'woocommerce_before_add_to_cart_button', $probe );
		$html = $this->render(
			$this->widget(
				'wc-add-to-cart',
				array(
					'product_id'    => $product->get_id(),
					'show_quantity' => 'yes',
					'text'          => 'Buy <em>now</em>',
				)
			)
		);
		remove_action( 'woocommerce_before_add_to_cart_button', $probe );
		$product->delete( true );

		$this->assertSame( '&lt;b&gt;x&lt;/b&gt;', $escaped, 'Other code on the page still gets escaped text.' );
		$this->assertStringContainsString( 'Buy <em>now</em>', $html );
		$this->assertStringContainsString( 'elementor-button-text', $html );
		$this->assertStringNotContainsString( 'obtext', $html, 'No placeholder is left.' );
	}

	public function test_the_menu_cart_changes_no_option_and_fills_only_itself() {
		$this->need_store();
		$before = get_option( Mini_Cart::OPTION, null );
		delete_option( Mini_Cart::OPTION );
		$this->render( $this->widget( 'woocommerce-menu-cart' ) );
		$this->assertNull( get_option( Mini_Cart::OPTION, null ), 'Showing a page writes no option.' );

		$key       = '.elementor-menu-cart__main div.widget_shopping_cart_content';
		$fragments = ( new Mini_Cart() )->count_fragments( array( 'div.widget_shopping_cart_content' => 'store' ) );
		$this->assertSame( 'store', $fragments['div.widget_shopping_cart_content'] );
		$this->assertStringContainsString( 'woocommerce-mini-cart__empty-message', $fragments[ $key ] );

		update_option( Mini_Cart::OPTION, 'no' );
		$this->assertArrayNotHasKey( $key, ( new Mini_Cart() )->count_fragments( array() ) );

		null === $before ? delete_option( Mini_Cart::OPTION ) : update_option( Mini_Cart::OPTION, $before );
	}
}
