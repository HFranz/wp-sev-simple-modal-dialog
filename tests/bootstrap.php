<?php /** @noinspection PhpUnused */

declare( strict_types=1 );

/*
 * Minimal WordPress stubs for PHPUnit tests without a full WP bootstrap.
 * Only what includes/*-block.php actually calls is provided, following the
 * same approach as sev-simple-hreflang/tests/bootstrap.php.
 */

define( 'ABSPATH', dirname( __DIR__, 3 ) . '/' );
define( 'HOUR_IN_SECONDS', 3600 );

define( 'SEV_SIMPLE_MODAL_DIALOG_VERSION', 'test' );
define( 'SEV_SIMPLE_MODAL_DIALOG_URL', 'https://example.com/wp-content/plugins/sev-simple-modal-dialog/' );
define( 'SEV_SIMPLE_MODAL_DIALOG_PATH', dirname( __DIR__ ) . '/' );

// ---------------------------------------------------------------------------
// Simple action/filter system (same shape the block files expect)
// ---------------------------------------------------------------------------

$GLOBALS['wp_filter'] = array();

function add_action( string $tag, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['wp_filter'][ $tag ][ $priority ][] = $callback;
	return true;
}

function add_filter( string $tag, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	return add_action( $tag, $callback, $priority, $accepted_args );
}

function apply_filters( string $tag, mixed $value, mixed ...$args ) {
	if ( empty( $GLOBALS['wp_filter'][ $tag ] ) ) {
		return $value;
	}
	ksort( $GLOBALS['wp_filter'][ $tag ] );
	foreach ( $GLOBALS['wp_filter'][ $tag ] as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$value = $callback( $value, ...$args );
		}
	}
	return $value;
}

function do_action( string $tag, mixed ...$args ): void {
	if ( empty( $GLOBALS['wp_filter'][ $tag ] ) ) {
		return;
	}
	ksort( $GLOBALS['wp_filter'][ $tag ] );
	foreach ( $GLOBALS['wp_filter'][ $tag ] as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$callback( ...$args );
		}
	}
}

// ---------------------------------------------------------------------------
// WP function stubs
// ---------------------------------------------------------------------------

function wp_register_style( string $handle, string $src, array $deps = array(), $ver = false ): bool {
	Fixtures::$registeredStyles[ $handle ] = $src;
	return true;
}

function wp_register_script( string $handle, string $src, array $deps = array(), $ver = false, bool $in_footer = false ): bool {
	Fixtures::$registeredScripts[ $handle ] = $src;
	return true;
}

function wp_enqueue_style( string $handle ): void {
	Fixtures::$enqueuedStyles[] = $handle;
}

function wp_enqueue_script( string $handle ): void {
	Fixtures::$enqueuedScripts[] = $handle;
}

function register_block_type( string $file_or_folder_or_name, array $args = array() ): object {
	Fixtures::$registeredBlocks[] = $args;
	return (object) $args;
}

function get_transient( string $key ) {
	return Fixtures::$transients[ $key ] ?? false;
}

function set_transient( string $key, mixed $value, int $expiration = 0 ): bool {
	Fixtures::$transients[ $key ] = $value;
	return true;
}

function delete_transient( string $key ): bool {
	unset( Fixtures::$transients[ $key ] );
	return true;
}

function sanitize_html_class( string $class, string $fallback = '' ): string {
	$sanitized = preg_replace( '/[^A-Za-z0-9_-]/', '', $class );
	return '' !== $sanitized ? $sanitized : $fallback;
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo esc_attr( $text );
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html( $text );
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function do_shortcode( string $content ): string {
	return '[shortcode-output]' . $content . '[/shortcode-output]';
}

// ---------------------------------------------------------------------------
// Contact Form 7 test double
// ---------------------------------------------------------------------------

class WPCF7_ContactForm {

	public function __construct( private int $post_id, private string $post_title ) {
	}

	public static function find( array $args = array() ): array {
		return Fixtures::$cf7Forms;
	}

	public function id(): int {
		return $this->post_id;
	}

	public function title(): string {
		return $this->post_title;
	}
}

// ---------------------------------------------------------------------------
// Configurable fixture store, reset before each test
// ---------------------------------------------------------------------------

class Fixtures {
	/** @var array<string, string> wp_register_style() call log, keyed by handle. */
	public static array $registeredStyles = array();
	/** @var array<string, string> wp_register_script() call log, keyed by handle. */
	public static array $registeredScripts = array();
	/** @var string[] wp_enqueue_style() call log. */
	public static array $enqueuedStyles = array();
	/** @var string[] wp_enqueue_script() call log. */
	public static array $enqueuedScripts = array();
	/** @var array<int, array<string, mixed>> register_block_type() call log. */
	public static array $registeredBlocks = array();
	/** @var array<string, mixed> transient store. */
	public static array $transients = array();
	/** @var WPCF7_ContactForm[] WPCF7_ContactForm::find() result. */
	public static array $cf7Forms = array();

	public static function reset(): void {
		self::$registeredStyles = array();
		self::$registeredScripts = array();
		self::$enqueuedStyles = array();
		self::$enqueuedScripts = array();
		self::$registeredBlocks = array();
		self::$transients = array();
		self::$cf7Forms = array();
		$GLOBALS['wp_filter'] = array();
	}
}

// ---------------------------------------------------------------------------
// Load the plugin's includes (registers add_action callbacks; register_*
// callbacks that would normally fire on 'init' are never triggered by these
// tests, which call the plugin's functions directly instead)
// ---------------------------------------------------------------------------

require_once dirname( __DIR__ ) . '/includes/modal-dialog-block/modal-dialog-block.php';
require_once dirname( __DIR__ ) . '/includes/cf7-modal-block/cf7-modal-block.php';
