<?php

declare( strict_types=1 );

use PHPUnit\Framework\TestCase;

final class ModalDialogBlockTest extends TestCase {

	protected function setUp(): void {
		Fixtures::reset();
	}

	public function test_render_returns_empty_string_for_blank_content(): void {
		$this->assertSame( '', sev_simple_modal_dialog_render( array(), '   ' ) );
	}

	public function test_render_outputs_trigger_button_and_inner_content_by_default(): void {
		$output = sev_simple_modal_dialog_render( array(), '<p>Hello</p>' );

		$this->assertStringContainsString( 'class="modal-dialog-trigger"', $output );
		$this->assertStringContainsString( '<p>Hello</p>', $output );
		$this->assertContains( 'sev-simple-modal-dialog', Fixtures::$enqueuedStyles );
		$this->assertContains( 'sev-simple-modal-dialog', Fixtures::$enqueuedScripts );
	}

	public function test_render_omits_trigger_button_when_disabled(): void {
		$output = sev_simple_modal_dialog_render(
			array( 'showTriggerButton' => false ),
			'<p>Hello</p>'
		);

		$this->assertStringNotContainsString( 'modal-dialog-trigger', $output );
	}

	public function test_render_uses_html_anchor_as_modal_id_when_set(): void {
		$output = sev_simple_modal_dialog_render(
			array( 'anchor' => 'my-anchor' ),
			'<p>Hello</p>'
		);

		$this->assertStringContainsString( 'id="my-anchor"', $output );
		$this->assertStringContainsString( 'data-modal-target="my-anchor"', $output );
	}
}
