<?php
/**
 * "Modal Dialog" block: shows arbitrary other blocks (e.g. the CF7 Modal
 * block) in an overlay/modal.
 *
 * @package sevmatic
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the block's assets (registered only, enqueued later when the
 * block is actually rendered).
 */
function sev_simple_modal_dialog_register_assets(): void {

	wp_register_style(
		'sev-simple-modal-dialog',
		SEV_SIMPLE_MODAL_DIALOG_URL . 'includes/modal-dialog-block/modal-dialog.css',
		array(),
		SEV_SIMPLE_MODAL_DIALOG_VERSION
	);

	wp_register_script(
		'sev-simple-modal-dialog',
		SEV_SIMPLE_MODAL_DIALOG_URL . 'includes/modal-dialog-block/modal-dialog.js',
		array(),
		SEV_SIMPLE_MODAL_DIALOG_VERSION,
		true // Load in the footer.
	);

	wp_register_script(
		'sev-simple-modal-dialog-editor-script',
		SEV_SIMPLE_MODAL_DIALOG_URL . 'includes/modal-dialog-block/index.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		SEV_SIMPLE_MODAL_DIALOG_VERSION,
		true
	);
}
add_action( 'init', 'sev_simple_modal_dialog_register_assets' );

/**
 * Registers the block (from block.json). Priority 20, so the assets above
 * are guaranteed to already be registered when block.json refers to the
 * editor script handle "sev-simple-modal-dialog-editor-script".
 */
function sev_simple_modal_dialog_register_block(): void {
	register_block_type(
		__DIR__,
		array(
			'render_callback' => 'sev_simple_modal_dialog_render',
		)
	);
}
add_action( 'init', 'sev_simple_modal_dialog_register_block', 20 );

/**
 * Render callback: outputs the trigger button + modal markup with the
 * rendered InnerBlocks content.
 */
function sev_simple_modal_dialog_render( array $attributes, string $content ): string {

	if ( '' === trim( $content ) ) {
		return '';
	}

	$show_trigger_button = ! isset( $attributes['showTriggerButton'] ) || (bool) $attributes['showTriggerButton'];

	// Determine the ID for the modal element. Prefers the native WP block
	// support "HTML anchor" (the editor sets it themselves under "Advanced"
	// in the sidebar panel) — that's the only way to get an ID that's truly
	// stable across multiple instances. Without an anchor, the value falls
	// back to a local counter that's unique on the actual page but can't be
	// predicted in the isolated editor preview (see the corresponding note
	// in index.js).
	$anchor = isset( $attributes['anchor'] ) ? sanitize_html_class( $attributes['anchor'] ) : '';

	if ( '' !== $anchor ) {
		$modal_id = $anchor;
	} else {
		static $instance = 0;
		++$instance;
		$modal_id = 'modal-dialog-' . $instance;
	}

	wp_enqueue_style( 'sev-simple-modal-dialog' );
	wp_enqueue_script( 'sev-simple-modal-dialog' );

	ob_start();
	?>
	<?php if ( $show_trigger_button ) : ?>
		<button type="button"
				class="modal-dialog-trigger"
				data-modal-target="<?php echo esc_attr( $modal_id ); ?>">
			<?php esc_html_e( 'Open', 'sev-simple-modal-dialog' ); ?>
		</button>
	<?php endif; ?>

	<div id="<?php echo esc_attr( $modal_id ); ?>"
		 class="modal-dialog-overlay"
		 aria-hidden="true">
		<div class="modal-dialog-box" role="dialog" aria-modal="true">
			<button type="button" class="modal-dialog-close" aria-label="<?php esc_attr_e( 'Close', 'sev-simple-modal-dialog' ); ?>">&times;</button>
			<?php echo $content; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
