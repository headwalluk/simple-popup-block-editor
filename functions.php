<?php
/**
 * Public helper API for third-party code.
 *
 * Functions here are intentionally NON-namespaced and prefixed `hw_popup_` so
 * themes and other plugins can call them without knowing the internal
 * namespace. Keep this surface small and stable — it is a public contract.
 *
 * @package SimplePopupBlockEditor
 */

defined( 'ABSPATH' ) || die();

/**
 * Get the IDs of all published, active popups.
 *
 * @return int[] Popup post IDs, highest ID first.
 */
function hw_popup_get_active_ids(): array {
	return \Headwall_Popup\get_active()->get_active_popup_ids();
}

/**
 * Whether a given popup is live (published and flagged active).
 *
 * @param int $post_id Popup post ID.
 *
 * @return bool
 */
function hw_popup_is_active( int $post_id ): bool {
	return \Headwall_Popup\get_active()->is_active( $post_id );
}
