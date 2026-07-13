<?php
/**
 * Campaigns — the hw_popup_campaign taxonomy and single-term enforcement.
 *
 * A campaign is a term in the non-hierarchical `hw_popup_campaign` taxonomy.
 * Each popup carries exactly one campaign term; that term's term_id is the
 * campaign identifier baked into the localStorage dismissal key
 * (`hw_popup_dismissed_<postID>_<termID>`), so re-pointing a popup to a
 * different term resets dismissals with no dedicated server action. This
 * replaces the retired `_hw_popup_campaign_id` integer counter.
 *
 * "Exactly one" is enforced server-side (the editor UI cannot be trusted — REST,
 * quick-edit, bulk-edit, and imports can all set multiple or zero terms):
 *
 *   - zero terms      -> assign the protected "Default" term;
 *   - two-or-more     -> keep the lowest term_id, drop the rest (deterministic);
 *   - exactly one     -> leave it.
 *
 * get_campaign_term_id() applies the same normalisation on read, so the front
 * end always keys off a single valid term even if stored data is momentarily
 * dirty between a write and its save hook.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

/**
 * Registers the campaign taxonomy and enforces one campaign term per popup.
 */
class Campaign {

	/**
	 * Re-entrancy guard: true while our own wp_set_object_terms() call is in
	 * flight, so the set_object_terms it fires doesn't recurse back into
	 * normalisation.
	 *
	 * @var bool
	 */
	private bool $normalizing = false;

	/**
	 * Register the hw_popup_campaign taxonomy on the popup CPT.
	 *
	 * Non-hierarchical (campaigns are flat), and — like the CPT — never public:
	 * public => false / publicly_queryable => false / rewrite => false so a
	 * campaign never gains a front-end archive URL or sitemap entry. REST-exposed
	 * so the block editor (and our sidebar control) can read and assign terms.
	 *
	 * @return void
	 */
	public function register_taxonomy(): void {
		$labels = array(
			'name'                       => __( 'Campaigns', 'simple-popup-block-editor' ),
			'singular_name'              => __( 'Campaign', 'simple-popup-block-editor' ),
			'menu_name'                  => __( 'Campaigns', 'simple-popup-block-editor' ),
			'all_items'                  => __( 'All Campaigns', 'simple-popup-block-editor' ),
			'edit_item'                  => __( 'Edit Campaign', 'simple-popup-block-editor' ),
			'view_item'                  => __( 'View Campaign', 'simple-popup-block-editor' ),
			'update_item'                => __( 'Update Campaign', 'simple-popup-block-editor' ),
			'add_new_item'               => __( 'Add New Campaign', 'simple-popup-block-editor' ),
			'new_item_name'              => __( 'New Campaign Name', 'simple-popup-block-editor' ),
			'search_items'               => __( 'Search Campaigns', 'simple-popup-block-editor' ),
			'not_found'                  => __( 'No campaigns found', 'simple-popup-block-editor' ),
			'no_terms'                   => __( 'No campaigns', 'simple-popup-block-editor' ),
			'items_list_navigation'      => __( 'Campaigns list navigation', 'simple-popup-block-editor' ),
			'items_list'                 => __( 'Campaigns list', 'simple-popup-block-editor' ),
			'separate_items_with_commas' => __( 'Separate campaigns with commas', 'simple-popup-block-editor' ),
			'add_or_remove_items'        => __( 'Add or remove campaigns', 'simple-popup-block-editor' ),
			'choose_from_most_used'      => __( 'Choose from the most used campaigns', 'simple-popup-block-editor' ),
			'back_to_items'              => __( '&larr; Back to campaigns', 'simple-popup-block-editor' ),
		);

		$args = array(
			'labels'             => $labels,
			'description'        => __( 'Groups popups into campaigns; a popup belongs to exactly one.', 'simple-popup-block-editor' ),
			'public'             => false,
			'publicly_queryable' => false,
			'hierarchical'       => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => false,
			'show_in_rest'       => true,
			'show_tagcloud'      => false,
			'show_admin_column'  => true,
			'rewrite'            => false,
			'query_var'          => false,
		);

		register_taxonomy( TAXONOMY, POST_TYPE, $args );
	}

	/**
	 * Get the default campaign term's id, creating it if it does not yet exist.
	 *
	 * Called on activation (to seed the term) and defensively on read. Registers
	 * the taxonomy first if needed, so it is safe to call during the activation
	 * request, before the plugin's own `init` handler has run.
	 *
	 * @return int Default term id, or 0 if it could not be created.
	 */
	public function ensure_default_term(): int {
		$result = 0;

		if ( ! taxonomy_exists( TAXONOMY ) ) {
			// Activation runs before our `init` hook fires this request — make
			// sure the taxonomy is registered before touching its terms.
			$this->register_taxonomy();
		}

		$term = get_term_by( 'slug', DEF_CAMPAIGN_TERM_SLUG, TAXONOMY );

		if ( $term instanceof \WP_Term ) {
			$result = (int) $term->term_id;
		} else {
			$created = wp_insert_term(
				DEF_CAMPAIGN_TERM_NAME,
				TAXONOMY,
				array( 'slug' => DEF_CAMPAIGN_TERM_SLUG )
			);

			if ( ! is_wp_error( $created ) && isset( $created['term_id'] ) ) {
				$result = (int) $created['term_id'];
			} else {
				// Creation failed (e.g. a race inserted it, or a DB error). Leave
				// $result at 0; callers treat 0 as "no campaign" and cope.
				$result = 0;
			}
		}

		return $result;
	}

	/**
	 * Enforce exactly one campaign term on a popup.
	 *
	 * Zero terms -> assign the default term; two-or-more -> keep the lowest
	 * term_id and drop the rest; exactly one -> leave it. Idempotent, so it is
	 * safe to call from more than one hook.
	 *
	 * @param int $post_id Popup post id.
	 *
	 * @return void
	 */
	public function normalize_terms( int $post_id ): void {
		if ( $this->normalizing ) {
			// Re-entrancy short-circuit: this is the set_object_terms our own
			// wp_set_object_terms() below just fired — nothing more to do.
			return;
		}

		$terms = wp_get_object_terms( $post_id, TAXONOMY, array( 'fields' => 'ids' ) );
		$keep  = 0;

		if ( is_wp_error( $terms ) ) {
			// Couldn't read the terms — leave storage as-is. get_campaign_term_id()
			// still normalises on read, so the front end stays correct.
			$keep = 0;
		} elseif ( empty( $terms ) ) {
			// Zero terms: this popup belongs to the default campaign.
			$keep = $this->ensure_default_term();
		} elseif ( count( $terms ) > 1 ) {
			// Two-or-more: deterministically keep the lowest term_id.
			$terms = array_map( 'intval', $terms );
			sort( $terms );
			$keep = $terms[0];
		} else {
			// Exactly one term already — nothing to change.
			$keep = 0;
		}

		if ( $keep > 0 ) {
			$this->normalizing = true;
			wp_set_object_terms( $post_id, array( $keep ), TAXONOMY, false );
			$this->normalizing = false;
		}
	}

	/**
	 * The single campaign term id for a popup (the source of truth for the key).
	 *
	 * Normalises on read: many terms -> the lowest term_id (matching
	 * normalize_terms); zero terms or a query error -> the default term. Always
	 * returns a positive id when the default term can be resolved.
	 *
	 * @param int $post_id Popup post id.
	 *
	 * @return int Campaign term id (0 only if even the default term is missing).
	 */
	public function get_campaign_term_id( int $post_id ): int {
		$result = 0;
		$terms  = wp_get_object_terms( $post_id, TAXONOMY, array( 'fields' => 'ids' ) );

		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			$terms = array_map( 'intval', $terms );
			sort( $terms );
			$result = $terms[0];
		} else {
			// Zero terms or a read error: fall back to the default campaign term.
			$result = $this->ensure_default_term();
		}

		return $result;
	}

	/**
	 * `save_post_hw_popup` handler: make sure every saved popup ends up with a
	 * campaign term (a brand-new popup nobody assigned lands on Default).
	 *
	 * @param int $post_id Popup post id.
	 *
	 * @return void
	 */
	public function on_save_post( int $post_id ): void {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			// Autosaves and revisions aren't real saves — skip.
			return;
		}

		$this->normalize_terms( $post_id );
	}

	/**
	 * `set_object_terms` handler: trim to a single term whenever a popup's
	 * campaign terms change (REST, quick-edit, bulk-edit, imports).
	 *
	 * @param int    $object_id Object (popup) id.
	 * @param mixed  $terms     Terms passed to wp_set_object_terms (unused).
	 * @param mixed  $tt_ids    Term-taxonomy ids (unused).
	 * @param string $taxonomy  Taxonomy the terms belong to.
	 *
	 * @return void
	 */
	public function on_set_object_terms( int $object_id, $terms, $tt_ids, string $taxonomy ): void {
		if ( TAXONOMY !== $taxonomy ) {
			// A different taxonomy changed — not our concern.
			return;
		}

		$this->normalize_terms( $object_id );
	}
}
