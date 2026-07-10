<?php
/**
 * Server-side display-condition evaluation for a single popup.
 *
 * A popup shows on a request when BOTH dimensions pass:
 *   show = ( audience matches — WHO ) AND ( include/exclude match — WHERE )
 *
 * WHERE: rules OR within a set; the include set is "Entire site" when empty;
 * the exclude set always wins over the include set.
 *
 * See dev-notes/01-architecture-plan.md §5 for the full model.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

/**
 * Evaluates whether a popup's conditions match the current request.
 */
class Conditions {

	/**
	 * Whether the given popup should show on the current request.
	 *
	 * @param int $post_id Popup post ID.
	 *
	 * @return bool
	 */
	public function popup_matches( int $post_id ): bool {
		$result = false;

		// WHO first: it is the cheapest gate and the most common early-out.
		if ( $this->audience_matches( $post_id ) ) {
			$include = $this->get_rules( $post_id, META_INCLUDE_RULES );
			$exclude = $this->get_rules( $post_id, META_EXCLUDE_RULES );

			$included = empty( $include ) || $this->any_rule_matches( $include );
			$excluded = $this->any_rule_matches( $exclude );

			$result = $included && ! $excluded;
		}

		return $result;
	}

	/**
	 * WHO — evaluate the audience (auth state + optional role restriction).
	 *
	 * @param int $post_id Popup post ID.
	 *
	 * @return bool
	 */
	public function audience_matches( int $post_id ): bool {
		$result   = false;
		$audience = get_post_meta( $post_id, META_AUDIENCE, true );
		$auth     = ( is_array( $audience ) && isset( $audience['auth'] ) ) ? $audience['auth'] : DEF_AUDIENCE_AUTH;
		$roles    = ( is_array( $audience ) && isset( $audience['roles'] ) && is_array( $audience['roles'] ) ) ? $audience['roles'] : array();

		$is_logged_in = is_user_logged_in();

		if ( AUTH_ANY === $auth ) {
			$result = true;
		} elseif ( AUTH_OUT === $auth ) {
			$result = ! $is_logged_in;
		} elseif ( AUTH_IN === $auth ) {
			if ( ! $is_logged_in ) {
				// A logged-out visitor can never match a logged-in-only popup.
				$result = false;
			} elseif ( empty( $roles ) ) {
				// Logged in, no role restriction — any logged-in user matches.
				$result = true;
			} else {
				$result = $this->user_has_any_role( $roles );
			}
		} else {
			// Unknown auth value (sanitizer should prevent this) — fail open to
			// "everyone" rather than silently hiding the popup.
			$result = true;
		}

		return $result;
	}

	/**
	 * Read a rule-set meta value as an array of rules.
	 *
	 * @param int    $post_id  Popup post ID.
	 * @param string $meta_key Rule-set meta key.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_rules( int $post_id, string $meta_key ): array {
		$rules = get_post_meta( $post_id, $meta_key, true );
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Whether any rule in a set matches the current request.
	 *
	 * @param array<int, mixed> $rules Rule set.
	 *
	 * @return bool
	 */
	private function any_rule_matches( array $rules ): bool {
		$result = false;

		foreach ( $rules as $rule ) {
			if ( is_array( $rule ) && $this->rule_matches( $rule ) ) {
				$result = true;
				break;
			}
		}

		return $result;
	}

	/**
	 * Dispatch a single rule to its type-specific evaluator.
	 *
	 * @param array<string, mixed> $rule Rule object.
	 *
	 * @return bool
	 */
	private function rule_matches( array $rule ): bool {
		$result = false;
		$type   = isset( $rule['type'] ) ? $rule['type'] : '';

		if ( RULE_ENTIRE_SITE === $type ) {
			$result = true;
		} elseif ( RULE_FRONT_PAGE === $type ) {
			$result = is_front_page();
		} elseif ( RULE_POST_TYPE === $type ) {
			$result = $this->matches_post_type( $rule );
		} elseif ( RULE_SINGULAR === $type ) {
			$result = $this->matches_singular( $rule );
		} elseif ( RULE_TAXONOMY === $type ) {
			$result = $this->matches_taxonomy( $rule );
		} elseif ( RULE_WOO === $type ) {
			$result = $this->matches_woo( $rule );
		} else {
			// Unknown rule type — never matches (defensive; the sanitizer drops
			// unknown types before they are ever stored).
			$result = false;
		}

		return $result;
	}

	/**
	 * `post_type` rule: the request is a singular of the given post type.
	 *
	 * @param array<string, mixed> $rule Rule object.
	 *
	 * @return bool
	 */
	private function matches_post_type( array $rule ): bool {
		$result    = false;
		$post_type = isset( $rule['post_type'] ) ? $rule['post_type'] : '';

		if ( '' !== $post_type && is_singular( $post_type ) ) {
			$result = true;
		}

		return $result;
	}

	/**
	 * `singular` rule: the queried object's ID is in the rule's ID list.
	 *
	 * @param array<string, mixed> $rule Rule object.
	 *
	 * @return bool
	 */
	private function matches_singular( array $rule ): bool {
		$result = false;
		$ids    = ( isset( $rule['ids'] ) && is_array( $rule['ids'] ) ) ? array_map( 'intval', $rule['ids'] ) : array();

		if ( ! empty( $ids ) && is_singular() && in_array( get_queried_object_id(), $ids, true ) ) {
			$result = true;
		}

		return $result;
	}

	/**
	 * `taxonomy` rule: a singular post carrying a listed term (optionally via
	 * child terms), OR the term-archive page of a listed term.
	 *
	 * @param array<string, mixed> $rule Rule object.
	 *
	 * @return bool
	 */
	private function matches_taxonomy( array $rule ): bool {
		$result           = false;
		$taxonomy         = isset( $rule['taxonomy'] ) ? $rule['taxonomy'] : '';
		$terms            = ( isset( $rule['terms'] ) && is_array( $rule['terms'] ) ) ? array_map( 'intval', $rule['terms'] ) : array();
		$include_children = ! empty( $rule['include_children'] );

		if ( '' === $taxonomy || empty( $terms ) ) {
			// Incomplete rule — never matches.
			$result = false;
		} elseif ( $this->is_term_archive( $taxonomy ) ) {
			// Term-archive page: match if the queried term is (or, with children,
			// descends from) a listed term.
			$result = $this->term_archive_matches( $terms, $taxonomy, $include_children );
		} elseif ( is_singular() ) {
			// Singular page: match if the post carries a listed term.
			$result = $this->singular_has_term( get_queried_object_id(), $taxonomy, $terms, $include_children );
		} else {
			// Neither a matching term archive nor a singular — no match.
			$result = false;
		}

		return $result;
	}

	/**
	 * Whether the request is the archive for the given taxonomy, covering the
	 * built-in category/tag conditionals as well as custom taxonomies.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 *
	 * @return bool
	 */
	private function is_term_archive( string $taxonomy ): bool {
		$result = false;

		if ( 'category' === $taxonomy ) {
			$result = is_category();
		} elseif ( 'post_tag' === $taxonomy ) {
			$result = is_tag();
		} else {
			$result = is_tax( $taxonomy );
		}

		return $result;
	}

	/**
	 * Whether the queried term archive is (or descends from) a listed term.
	 *
	 * @param array<int, int> $terms            Listed term IDs.
	 * @param string          $taxonomy         Taxonomy slug.
	 * @param bool            $include_children Whether descendant terms match.
	 *
	 * @return bool
	 */
	private function term_archive_matches( array $terms, string $taxonomy, bool $include_children ): bool {
		$result  = false;
		$queried = get_queried_object();

		if ( $queried instanceof \WP_Term ) {
			if ( in_array( $queried->term_id, $terms, true ) ) {
				$result = true;
			} elseif ( $include_children ) {
				foreach ( $terms as $ancestor_id ) {
					$children = get_term_children( $ancestor_id, $taxonomy );
					if ( is_array( $children ) && in_array( $queried->term_id, array_map( 'intval', $children ), true ) ) {
						$result = true;
						break;
					}
				}
			}
		}

		return $result;
	}

	/**
	 * Whether a singular post carries one of the listed terms (optionally
	 * expanding to descendant terms).
	 *
	 * @param int             $post_id          Post ID.
	 * @param string          $taxonomy         Taxonomy slug.
	 * @param array<int, int> $terms            Listed term IDs.
	 * @param bool            $include_children Whether descendant terms match.
	 *
	 * @return bool
	 */
	private function singular_has_term( int $post_id, string $taxonomy, array $terms, bool $include_children ): bool {
		$result      = false;
		$check_terms = $terms;

		if ( $include_children ) {
			foreach ( $terms as $term_id ) {
				$children = get_term_children( $term_id, $taxonomy );
				if ( is_array( $children ) ) {
					$check_terms = array_merge( $check_terms, array_map( 'intval', $children ) );
				}
			}
			$check_terms = array_values( array_unique( $check_terms ) );
		}

		if ( has_term( $check_terms, $taxonomy, $post_id ) ) {
			$result = true;
		}

		return $result;
	}

	/**
	 * `woo` rule: a WooCommerce cart/checkout/account page. Guarded so it is
	 * inert (never matches) when WooCommerce is inactive.
	 *
	 * Note: `is_checkout()`/`is_cart()`/`is_account_page()` cover the standard Woo
	 * pages (classic shortcode and the block versions on those pages). If a site
	 * places a Woo block on a custom page, target it with a `singular` (by-ID)
	 * rule instead.
	 *
	 * @param array<string, mixed> $rule Rule object.
	 *
	 * @return bool
	 */
	private function matches_woo( array $rule ): bool {
		$result = false;
		$target = isset( $rule['target'] ) ? $rule['target'] : '';

		if ( ! class_exists( 'WooCommerce' ) ) {
			// WooCommerce inactive — Woo rules are inert.
			$result = false;
		} elseif ( WOO_CART === $target && function_exists( 'is_cart' ) ) {
			$result = is_cart();
		} elseif ( WOO_CHECKOUT === $target && function_exists( 'is_checkout' ) ) {
			$result = is_checkout();
		} elseif ( WOO_ACCOUNT === $target && function_exists( 'is_account_page' ) ) {
			$result = is_account_page();
		} else {
			// Unknown target or the conditional function is unavailable — no match.
			$result = false;
		}

		return $result;
	}

	/**
	 * Whether the current user has any of the given roles.
	 *
	 * @param array<int, string> $roles Role slugs.
	 *
	 * @return bool
	 */
	private function user_has_any_role( array $roles ): bool {
		$result = false;
		$user   = wp_get_current_user();

		if ( $user instanceof \WP_User && ! empty( array_intersect( $roles, (array) $user->roles ) ) ) {
			$result = true;
		}

		return $result;
	}
}
