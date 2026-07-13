<?php
/**
 * Plugin-scope helper functions (namespaced).
 *
 * These are internal helpers for the plugin's own code. The public,
 * third-party-facing API lives (non-namespaced) in functions.php.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

/**
 * Get a handle to the core plugin object.
 *
 * @return Plugin
 */
function get_plugin(): Plugin {
	global $hwp_plugin;
	return $hwp_plugin;
}

/**
 * Get the popup post-type + meta controller.
 *
 * @return Popup_Controller
 */
function get_popup_controller(): Popup_Controller {
	return get_plugin()->get_popup_controller();
}

/**
 * Get the campaign taxonomy component.
 *
 * @return Campaign
 */
function get_campaign(): Campaign {
	return get_plugin()->get_campaign();
}

/**
 * Get the display-condition evaluator.
 *
 * @return Conditions
 */
function get_conditions(): Conditions {
	return get_plugin()->get_conditions();
}

/**
 * Get the active-popup state + selection component.
 *
 * @return Active
 */
function get_active(): Active {
	return get_plugin()->get_active();
}

/**
 * Get the front-end enqueue + render component.
 *
 * @return Frontend
 */
function get_frontend(): Frontend {
	return get_plugin()->get_frontend();
}
