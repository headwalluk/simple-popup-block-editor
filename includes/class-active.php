<?php
/**
 * Active-popup state and per-request selection.
 *
 * Multiple popups may be active at once (each carries its own conditions). Per
 * request, at most one renders: the eligible active popup with the highest
 * post ID (see resolve_for_request()).
 *
 * Active state is the per-post `_hw_popup_active` meta, written by the editor
 * sidebar via REST — there is no separate server-side activate action, and no
 * single-active enforcement.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

/**
 * Queries active popups and resolves which one shows on the current request.
 */
class Active {

	/**
	 * IDs of published, active popups, ordered so the winner of a request is the
	 * first match (highest post ID first).
	 *
	 * @return array<int, int>
	 */
	public function get_active_popup_ids(): array {
		$ids = get_posts(
			array(
				'post_type'        => POST_TYPE,
				'post_status'      => 'publish',
				// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- The active-popup set is tiny (0–2 rows); this is the accepted design (dev-notes/01-architecture-plan.md §5).
				'meta_key'         => META_ACTIVE,
				'meta_value'       => '1',
				// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'           => 'ids',
				'posts_per_page'   => -1,
				'no_found_rows'    => true,
				// Highest post ID first, so resolve_for_request() can take the
				// first condition match as the winner. A future _hw_popup_priority
				// override would sort by that meta first, then ID.
				'orderby'          => 'ID',
				'order'            => 'DESC',
				'suppress_filters' => false,
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * Whether a specific popup is live (published and flagged active).
	 *
	 * @param int $post_id Popup post ID.
	 *
	 * @return bool
	 */
	public function is_active( int $post_id ): bool {
		$result = false;

		if ( 'publish' === get_post_status( $post_id ) && (bool) get_post_meta( $post_id, META_ACTIVE, true ) ) {
			$result = true;
		}

		return $result;
	}

	/**
	 * Resolve the popup that should show on the current request.
	 *
	 * Takes the active popups (highest ID first), keeps those whose conditions
	 * match this request, and returns the first — i.e. the highest-ID eligible
	 * popup. Returns 0 when nothing is eligible.
	 *
	 * @return int Winning popup post ID, or 0.
	 */
	public function resolve_for_request(): int {
		$result     = 0;
		$conditions = get_conditions();

		foreach ( $this->get_active_popup_ids() as $post_id ) {
			if ( $conditions->popup_matches( $post_id ) ) {
				// IDs arrive highest-first, so the first match is the winner.
				$result = $post_id;
				break;
			}
		}

		return $result;
	}
}
