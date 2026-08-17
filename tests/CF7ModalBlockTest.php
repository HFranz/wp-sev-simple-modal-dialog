<?php

declare( strict_types=1 );

use PHPUnit\Framework\TestCase;

final class CF7ModalBlockTest extends TestCase {

	protected function setUp(): void {
		Fixtures::reset();
	}

	public function test_extract_form_id_reads_leading_number_from_encoded_value(): void {
		$this->assertSame( '123', sev_simple_modal_dialog_cf7_extract_form_id( '123 – Kontaktformular' ) );
	}

	public function test_extract_form_id_supports_legacy_purely_numeric_value(): void {
		$this->assertSame( '123', sev_simple_modal_dialog_cf7_extract_form_id( '123' ) );
	}

	public function test_extract_form_id_returns_empty_string_for_non_numeric_value(): void {
		$this->assertSame( '', sev_simple_modal_dialog_cf7_extract_form_id( '' ) );
	}

	public function test_get_form_options_lists_and_caches_cf7_forms(): void {
		Fixtures::$cf7Forms = array(
			new WPCF7_ContactForm( 12, 'Contact' ),
		);

		$options = sev_simple_modal_dialog_cf7_get_form_options();

		$this->assertSame( array( '12 – Contact' ), $options );
		$this->assertSame( array( '12 – Contact' ), Fixtures::$transients['sev_simple_modal_dialog_cf7_form_options'] );
	}

	public function test_get_form_options_returns_cached_value_without_requerying(): void {
		Fixtures::$transients['sev_simple_modal_dialog_cf7_form_options'] = array( '99 – Cached form' );
		Fixtures::$cf7Forms                                                = array( new WPCF7_ContactForm( 12, 'Contact' ) );

		$this->assertSame( array( '99 – Cached form' ), sev_simple_modal_dialog_cf7_get_form_options() );
	}

	public function test_normalize_form_id_substitutes_current_enum_entry_for_legacy_numeric_id(): void {
		Fixtures::$cf7Forms = array(
			new WPCF7_ContactForm( 12, 'Renamed title' ),
		);

		$parsed_block = sev_simple_modal_dialog_cf7_normalize_form_id(
			array(
				'blockName' => 'sev-simple-modal-dialog/cf7-modal',
				'attrs'     => array( 'formId' => '12' ),
			)
		);

		$this->assertSame( '12 – Renamed title', $parsed_block['attrs']['formId'] );
	}

	public function test_normalize_form_id_ignores_other_blocks(): void {
		$parsed_block = array(
			'blockName' => 'core/paragraph',
			'attrs'     => array( 'formId' => '12' ),
		);

		$this->assertSame( $parsed_block, sev_simple_modal_dialog_cf7_normalize_form_id( $parsed_block ) );
	}

	public function test_render_shows_hint_when_no_form_selected(): void {
		Fixtures::$cf7Forms = array( new WPCF7_ContactForm( 12, 'Contact' ) );

		$output = sev_simple_modal_dialog_cf7_render( array() );

		$this->assertStringContainsString( 'Please select a CF7 form', $output );
	}

	public function test_render_outputs_trigger_button_and_shortcode_by_default(): void {
		Fixtures::$cf7Forms = array( new WPCF7_ContactForm( 12, 'Contact' ) );

		$output = sev_simple_modal_dialog_cf7_render(
			array(
				'formId'     => '12 – Contact',
				'buttonText' => 'Say hi',
			)
		);

		$this->assertStringContainsString( 'class="cf7-modal-trigger"', $output );
		$this->assertStringContainsString( 'Say hi', $output );
		$this->assertStringContainsString( '[contact-form-7 id="12"]', $output );
		$this->assertContains( 'sev-simple-modal-dialog-cf7-modal', Fixtures::$enqueuedStyles );
		$this->assertContains( 'sev-simple-modal-dialog-cf7-modal', Fixtures::$enqueuedScripts );
	}

	public function test_render_omits_trigger_button_when_disabled(): void {
		Fixtures::$cf7Forms = array( new WPCF7_ContactForm( 12, 'Contact' ) );

		$output = sev_simple_modal_dialog_cf7_render(
			array(
				'formId'            => '12 – Contact',
				'showTriggerButton' => false,
				'anchor'            => 'contact-anchor',
			)
		);

		$this->assertStringNotContainsString( 'cf7-modal-trigger', $output );
		$this->assertStringContainsString( 'id="contact-anchor"', $output );
	}
}
