<?php
/**
 * Uninstall handler.
 *
 * Runs only when the user deletes the plugin from wp-admin (never on
 * deactivation). Milestone 8 fills this in: remove the plugin's post meta
 * (_hw_popup_*) and options, and — only if the "remove all data" option is
 * ticked — the hw_popup posts themselves.
 *
 * @package SimplePopupBlockEditor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || die();

// Milestone 8: data teardown goes here.
