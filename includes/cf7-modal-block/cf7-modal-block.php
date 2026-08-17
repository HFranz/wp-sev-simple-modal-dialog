<?php
/**
 * "CF7 Modal" block: shows a Contact Form 7 form in an overlay/modal,
 * triggered by a button.
 *
 * @package sevmatic
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the block's assets (registered only, enqueued later when the
 * block is actually rendered).
 */
function sev_simple_modal_dialog_cf7_register_assets(): void {

	wp_register_style(
		'sev-simple-modal-dialog-cf7-modal',
		SEV_SIMPLE_MODAL_DIALOG_URL . 'includes/cf7-modal-block/cf7-modal.css',
		array(),
		SEV_SIMPLE_MODAL_DIALOG_VERSION
	);

	wp_register_script(
		'sev-simple-modal-dialog-cf7-modal',
		SEV_SIMPLE_MODAL_DIALOG_URL . 'includes/cf7-modal-block/cf7-modal.js',
		array(), // No jQuery/CF7 script dependency needed.
		SEV_SIMPLE_MODAL_DIALOG_VERSION,
		true // Load in the footer.
	);
}
add_action( 'init', 'sev_simple_modal_dialog_cf7_register_assets' );

/**
 * Returns all existing CF7 forms as an "enum"-compatible list of values.
 * Since PHP-only blocks currently only support plain values for "enum" (no
 * separate labels), title + ID are encoded in one string: "123 – Contact
 * form". The render callback extracts the ID again from that string.
 *
 * The result is cached in a transient: register_block_type() calls this
 * function on every "init" — without caching that would mean an extra DB
 * query on every single frontend request, even though CF7 forms rarely
 * change.
 */
function sev_simple_modal_dialog_cf7_get_form_options(): array {

	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return array();
	}

	$cached = get_transient( 'sev_simple_modal_dialog_cf7_form_options' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$options = array();

	$forms = WPCF7_ContactForm::find(
		array(
			'post_status' => 'publish',
			'orderby'     => 'title',
			'order'       => 'ASC',
		)
	);

	foreach ( $forms as $form ) {
		$options[] = $form->id() . ' – ' . $form->title();
	}

	set_transient( 'sev_simple_modal_dialog_cf7_form_options', $options, HOUR_IN_SECONDS );

	return $options;
}

/**
 * Invalidates the form list cache whenever a CF7 form changes (title
 * change, new form, delete/trash).
 */
function sev_simple_modal_dialog_cf7_flush_form_options_cache(): void {
	delete_transient( 'sev_simple_modal_dialog_cf7_form_options' );
}
add_action( 'save_post_wpcf7_contact_form', 'sev_simple_modal_dialog_cf7_flush_form_options_cache' );
add_action( 'trashed_post', 'sev_simple_modal_dialog_cf7_flush_form_options_cache' );
add_action( 'deleted_post', 'sev_simple_modal_dialog_cf7_flush_form_options_cache' );

/**
 * Extracts the numeric form ID from the dropdown value ("123 – Contact
 * form" -> "123"). Also works for old, purely numeric legacy values ("123").
 */
function sev_simple_modal_dialog_cf7_extract_form_id( string $value ): string {
	if ( preg_match( '/^(\d+)/', trim( $value ), $matches ) ) {
		return $matches[1];
	}
	return '';
}

/**
 * Normalizes the stored "formId" value BEFORE WordPress validates it
 * against the "enum" list (WP_Block_Type::prepare_attributes_for_render()
 * otherwise silently replaces a non-exact-matching value with the default —
 * i.e. the modal would show a completely different form, without any error
 * message).
 *
 * This covers two cases:
 * - Old blocks with a purely numeric formId (before the "ID – title"
 *   encoding was introduced).
 * - Blocks whose referenced CF7 form has since been renamed, so the stored
 *   "ID – old title" string no longer matches the current enum entry.
 * In both cases, the current enum entry for the same ID is substituted, so
 * validation accepts it and the correct form is still rendered.
 */
function sev_simple_modal_dialog_cf7_normalize_form_id( $parsed_block ) {

	if ( ! isset( $parsed_block['blockName'] ) || 'sev-simple-modal-dialog/cf7-modal' !== $parsed_block['blockName']
			|| empty( $parsed_block['attrs']['formId'] ) ) {
		return $parsed_block;
	}

	$form_id = sev_simple_modal_dialog_cf7_extract_form_id( (string) $parsed_block['attrs']['formId'] );

	if ( '' === $form_id ) {
		return $parsed_block;
	}

	foreach ( sev_simple_modal_dialog_cf7_get_form_options() as $option ) {
		if ( sev_simple_modal_dialog_cf7_extract_form_id( $option ) === $form_id ) {
			$parsed_block['attrs']['formId'] = $option;
			break;
		}
	}

	return $parsed_block;
}
add_filter( 'render_block_data', 'sev_simple_modal_dialog_cf7_normalize_form_id' );

/**
 * Registers the PHP-only block.
 *
 * Priority 20, so CF7 (which also registers its post type on "init") is
 * guaranteed to have loaded already and the forms can be queried.
 *
 * Only registered when Contact Form 7 is active — without CF7 the block
 * makes no sense and shouldn't even show up in the editor.
 */
function sev_simple_modal_dialog_cf7_register_block(): void {

	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return;
	}

	$form_options = sev_simple_modal_dialog_cf7_get_form_options();

	register_block_type(
		'sev-simple-modal-dialog/cf7-modal',
		array(
			'title'       => __( 'CF7 Modal', 'sev-simple-modal-dialog' ),
			'description' => __( 'Shows a Contact Form 7 form in an overlay/modal, triggered by a button.', 'sev-simple-modal-dialog' ),
			'category'    => 'widgets',
			'icon'        => 'feedback',
			'attributes'  => array(
				'formId'            => array(
					'label'   => __( 'Select form', 'sev-simple-modal-dialog' ),
					'type'    => 'string',
					'enum'    => $form_options,
					'default' => isset( $form_options[0] ) ? $form_options[0] : '',
				),
				'buttonText'        => array(
					'label'   => __( 'Button text', 'sev-simple-modal-dialog' ),
					'type'    => 'string',
					'default' => __( 'Contact', 'sev-simple-modal-dialog' ),
				),
				'showTriggerButton' => array(
					'label'   => __( 'Show default button', 'sev-simple-modal-dialog' ),
					'type'    => 'boolean',
					'default' => true,
				),
				'title'             => array(
					'label'   => __( 'Modal title (optional)', 'sev-simple-modal-dialog' ),
					'type'    => 'string',
					'default' => '',
				),
			),
			'render_callback' => 'sev_simple_modal_dialog_cf7_render',
			'supports'        => array(
				'autoRegister' => true,
				'anchor'       => true,
			),
		)
	);
}
add_action( 'init', 'sev_simple_modal_dialog_cf7_register_block', 20 );

/**
 * Render callback: outputs the trigger button + modal markup.
 */
function sev_simple_modal_dialog_cf7_render( array $attributes ): string {

	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return '';
	}

	$raw_form_value      = isset( $attributes['formId'] ) ? $attributes['formId'] : '';
	$form_id             = sev_simple_modal_dialog_cf7_extract_form_id( $raw_form_value );
	$button_text         = isset( $attributes['buttonText'] ) && '' !== $attributes['buttonText']
			? $attributes['buttonText']
			: __( 'Contact', 'sev-simple-modal-dialog' );
	$title               = isset( $attributes['title'] ) ? $attributes['title'] : '';
	$show_trigger_button = ! isset( $attributes['showTriggerButton'] ) || (bool) $attributes['showTriggerButton'];

	if ( '' === $form_id ) {
		return '<p><em>' . esc_html__( 'Please select a CF7 form in the block.', 'sev-simple-modal-dialog' ) . '</em></p>';
	}

	// Determine the ID for the modal element. Prefers the native WP block
	// support "HTML anchor" (the editor sets it themselves under "Advanced"
	// in the sidebar panel) — that's the only way to get a truly stable ID:
	// the editor renders the live preview of every block ISOLATED via the
	// block-renderer REST endpoint (see
	// WP_REST_Block_Renderer_Controller::get_item()), i.e. a request-local
	// counter would see exactly one block on every block preview and would
	// show "cf7-modal-1" for EVERY block. The counter below still produces
	// correct, unique IDs on the actual page (a single render pass runs over
	// all blocks there) — only the isolated editor preview can't predict it
	// correctly.
	$anchor = isset( $attributes['anchor'] ) ? sanitize_html_class( $attributes['anchor'] ) : '';

	if ( '' !== $anchor ) {
		$modal_id = $anchor;
	} else {
		static $instance = 0;
		++$instance;
		$modal_id = 'cf7-modal-' . $instance;
	}

	wp_enqueue_style( 'sev-simple-modal-dialog-cf7-modal' );
	wp_enqueue_script( 'sev-simple-modal-dialog-cf7-modal' );

	ob_start();
	?>
	<?php if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) : ?>
		<?php
		// Only output in the block editor preview (called via the
		// block-renderer REST endpoint). Inline styles because cf7-modal.css
		// isn't loaded in the editor iframe.
		?>
		<?php if ( ! $show_trigger_button && '' === $anchor ) : ?>
			<p style="margin:0 0 .5em;padding:.4em .6em;background:#fcf0f1;border:1px dashed #d63638;font-size:12px;color:#8a2424;">
				<?php esc_html_e( 'Warning: the default button is hidden AND no HTML anchor is set — this modal currently can\'t be opened from anywhere! Under "Advanced" → "HTML anchor", set an ID (e.g. "contact") and use it as the link target ("#contact") in your own button/link.', 'sev-simple-modal-dialog' ); ?>
			</p>
		<?php elseif ( '' !== $anchor ) : ?>
			<p style="margin:0 0 .5em;padding:.4em .6em;background:#f0f6fc;border:1px dashed #8c8f94;font-size:12px;color:#1d2327;">
				<?php
				printf(
					/* translators: %s: modal element ID, e.g. contact */
					esc_html__( 'Modal link for your own buttons: #%s (enter this as the link target on any button/link)', 'sev-simple-modal-dialog' ),
					esc_html( $modal_id )
				);
				?>
			</p>
		<?php else : ?>
			<p style="margin:0 0 .5em;padding:.4em .6em;background:#f0f6fc;border:1px dashed #8c8f94;font-size:12px;color:#1d2327;">
				<?php
				printf(
					/* translators: %s: currently computed but unreliable modal element ID */
					esc_html__( 'No HTML anchor set — the ID shown here (#%s) is only valid if this is the only CF7 Modal block on the page. For a reliable link with multiple blocks: right sidebar → "Advanced" → set "HTML anchor" (e.g. "contact") and use #contact instead.', 'sev-simple-modal-dialog' ),
					esc_html( $modal_id )
				);
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( $show_trigger_button ) : ?>
		<button type="button"
				class="cf7-modal-trigger"
				data-modal-target="<?php echo esc_attr( $modal_id ); ?>">
			<?php echo esc_html( $button_text ); ?>
		</button>
	<?php endif; ?>

	<div id="<?php echo esc_attr( $modal_id ); ?>"
		 class="cf7-modal-overlay"
		 aria-hidden="true">
		<div class="cf7-modal-box" role="dialog" aria-modal="true">
			<button type="button" class="cf7-modal-close" aria-label="<?php esc_attr_e( 'Close', 'sev-simple-modal-dialog' ); ?>">&times;</button>
			<?php if ( ! empty( $title ) ) : ?>
				<h2 class="cf7-modal-title"><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>
			<?php echo do_shortcode( '[contact-form-7 id="' . esc_attr( $form_id ) . '"]' ); ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
