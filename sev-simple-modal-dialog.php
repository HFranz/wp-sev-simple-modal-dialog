<?php
/**
 * Plugin Name:       SEV Simple Modal Dialog
 * Description:       Adds two blocks that show content in a modal/overlay: a generic "Modal Dialog" block for any inner blocks, and a "CF7 Modal" block for showing a Contact Form 7 form.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            sevmatic
 * Author URI:        https://sevmatic.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sev-simple-modal-dialog
 * Domain Path:       /languages
 *
 * @package sevmatic
 */

defined( 'ABSPATH' ) || exit;

define( 'SEV_SIMPLE_MODAL_DIALOG_VERSION', '1.0.0' );
define( 'SEV_SIMPLE_MODAL_DIALOG_FILE', __FILE__ );
define( 'SEV_SIMPLE_MODAL_DIALOG_URL', plugin_dir_url( __FILE__ ) );
define( 'SEV_SIMPLE_MODAL_DIALOG_PATH', plugin_dir_path( __FILE__ ) );

require_once SEV_SIMPLE_MODAL_DIALOG_PATH . 'includes/modal-dialog-block/modal-dialog-block.php';
require_once SEV_SIMPLE_MODAL_DIALOG_PATH . 'includes/cf7-modal-block/cf7-modal-block.php';
