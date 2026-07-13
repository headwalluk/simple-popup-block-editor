<?php
/**
 * Plugin Name:       Simple Popup Block Editor
 * Plugin URI:        https://headwall-hosting.com/
 * Description:       Campaign popups authored in the block editor, with server-side display conditions and campaign-scoped, cache-safe dismissal. Lean and leak-free — zero outbound HTTP, no admin notices, no telemetry.
 * Version:           0.3.1
 * Requires at least: 6.0
 * Requires PHP:      8.3
 * Author:            Headwall Hosting / Paul Faulkner
 * Author URI:        https://headwall-hosting.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-popup-block-editor
 * Domain Path:       /languages
 *
 * @package SimplePopupBlockEditor
 */

defined( 'ABSPATH' ) || die();

const HWP_NAME    = 'simple-popup-block-editor';
const HWP_VERSION = '0.3.1';

define( 'HWP_FILE', __FILE__ );
define( 'HWP_BASENAME', plugin_basename( __FILE__ ) );
define( 'HWP_DIR', plugin_dir_path( __FILE__ ) );
define( 'HWP_URL', plugin_dir_url( __FILE__ ) );
define( 'HWP_INCLUDES_DIR', trailingslashit( HWP_DIR . 'includes' ) );
define( 'HWP_ASSETS_URL', trailingslashit( HWP_URL . 'assets' ) );
define( 'HWP_BUILD_DIR', trailingslashit( HWP_DIR . 'build' ) );
define( 'HWP_BUILD_URL', trailingslashit( HWP_URL . 'build' ) );

// Load constants and helper functions.
require_once HWP_DIR . 'constants.php';
require_once HWP_DIR . 'functions-private.php';
require_once HWP_DIR . 'functions.php';

// Load plugin classes.
require_once HWP_INCLUDES_DIR . 'class-popup-controller.php';
require_once HWP_INCLUDES_DIR . 'class-campaign.php';
require_once HWP_INCLUDES_DIR . 'class-conditions.php';
require_once HWP_INCLUDES_DIR . 'class-active.php';
require_once HWP_INCLUDES_DIR . 'class-frontend.php';
require_once HWP_INCLUDES_DIR . 'class-plugin.php';

/**
 * Runs on plugin activation.
 *
 * Deliberately minimal: the CPT is not public and registers no rewrite rules,
 * so there is nothing to flush. Data setup (default options) is added in the
 * milestone that introduces it.
 *
 * @return void
 */
function hwp_activate() {
	// Seed the default campaign term so every popup has a term to fall back to.
	// ensure_default_term() registers the taxonomy defensively, since this runs
	// before the plugin's own `init` handler fires this request.
	Headwall_Popup\get_campaign()->ensure_default_term();

	// Milestone 8: seed the "remove all data on uninstall" option default, if wanted.
}
register_activation_hook( __FILE__, 'hwp_activate' );

/**
 * Runs on plugin deactivation.
 *
 * Deactivation leaves all data in place (popups, meta, options). Data removal
 * is the job of uninstall.php, and only when the client opts in.
 *
 * @return void
 */
function hwp_deactivate() {
	// Nothing to tear down: no cron, no transients, no scheduled hooks in v1.
}
register_deactivation_hook( __FILE__, 'hwp_deactivate' );

/**
 * Launch the plugin core.
 *
 * @return void
 */
function hwp_plugin_run() {
	global $hwp_plugin;

	$hwp_plugin = new Headwall_Popup\Plugin();
	$hwp_plugin->run();
}
hwp_plugin_run();
