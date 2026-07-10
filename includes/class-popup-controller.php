<?php
/**
 * The hw_popup custom post type and its post meta.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

/**
 * Registers the popup CPT, its block-editor post meta, and the admin
 * list-table "Active" column.
 */
class Popup_Controller {

	/**
	 * Admin list-table column id for the active-state badge.
	 *
	 * @var string
	 */
	const COL_ACTIVE = 'hw_popup_active';

	/**
	 * Register the hw_popup post type.
	 *
	 * With public => false the popup has no front-end URL and never renders as a
	 * standalone page; show_ui + show_in_rest let it edit in wp-admin with the
	 * block editor. show_in_menu => true makes it a top-level "Popups" menu.
	 *
	 * @return void
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'                   => __( 'Popups', 'simple-popup-block-editor' ),
			'singular_name'          => __( 'Popup', 'simple-popup-block-editor' ),
			'menu_name'              => __( 'Popups', 'simple-popup-block-editor' ),
			'all_items'              => __( 'All Popups', 'simple-popup-block-editor' ),
			'add_new'                => __( 'Add New', 'simple-popup-block-editor' ),
			'add_new_item'           => __( 'Add New Popup', 'simple-popup-block-editor' ),
			'edit_item'              => __( 'Edit Popup', 'simple-popup-block-editor' ),
			'new_item'               => __( 'New Popup', 'simple-popup-block-editor' ),
			'view_item'              => __( 'View Popup', 'simple-popup-block-editor' ),
			'view_items'             => __( 'View Popups', 'simple-popup-block-editor' ),
			'search_items'           => __( 'Search Popups', 'simple-popup-block-editor' ),
			'not_found'              => __( 'No popups found', 'simple-popup-block-editor' ),
			'not_found_in_trash'     => __( 'No popups found in bin', 'simple-popup-block-editor' ),
			'archives'               => __( 'Popup archives', 'simple-popup-block-editor' ),
			'insert_into_item'       => __( 'Insert into popup', 'simple-popup-block-editor' ),
			'uploaded_to_this_item'  => __( 'Uploaded to this popup', 'simple-popup-block-editor' ),
			'filter_items_list'      => __( 'Filter popups list', 'simple-popup-block-editor' ),
			'items_list_navigation'  => __( 'Popups list navigation', 'simple-popup-block-editor' ),
			'items_list'             => __( 'Popups list', 'simple-popup-block-editor' ),
			'name_admin_bar'         => __( 'Popup', 'simple-popup-block-editor' ),
			'item_published'         => __( 'Popup published', 'simple-popup-block-editor' ),
			'item_updated'           => __( 'Popup updated', 'simple-popup-block-editor' ),
			'item_reverted_to_draft' => __( 'Popup reverted to draft', 'simple-popup-block-editor' ),
		);

		$args = array(
			'label'               => __( 'Popups', 'simple-popup-block-editor' ),
			'labels'              => $labels,
			'description'         => __( 'Campaign popups shown on the front end when conditions are met.', 'simple-popup-block-editor' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'menu_icon'           => MENU_ICON,
			'menu_position'       => MENU_POSITION,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'hierarchical'        => false,
			'delete_with_user'    => false,
			'show_in_graphql'     => false,
			'supports'            => array( 'title', 'editor', 'custom-fields' ),
		);

		register_post_type( POST_TYPE, $args );
	}

	/**
	 * Register the popup's post meta.
	 *
	 * Every field is single, REST-exposed (with a schema for the array/object
	 * fields), server-side sanitised, and gated by an edit_post auth callback.
	 *
	 * @return void
	 */
	public function register_meta(): void {
		foreach ( $this->get_meta_definitions() as $meta_key => $args ) {
			register_post_meta( POST_TYPE, $meta_key, $args );
		}
	}

	/**
	 * Data-driven definitions for every popup meta field.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_meta_definitions(): array {
		$auth = array( $this, 'auth_can_edit' );

		return array(
			META_ACTIVE        => array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => $auth,
			),
			META_CAMPAIGN_ID   => array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => DEF_CAMPAIGN_ID,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $auth,
			),
			META_TRIGGER       => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => DEF_TRIGGER,
				'show_in_rest'      => true,
				'sanitize_callback' => array( $this, 'sanitize_trigger' ),
				'auth_callback'     => $auth,
			),
			META_TRIGGER_VALUE => array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => DEF_TRIGGER_VALUE,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $auth,
			),
			META_INCLUDE_RULES => array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'show_in_rest'      => array( 'schema' => $this->rules_schema() ),
				'sanitize_callback' => array( $this, 'sanitize_rules' ),
				'auth_callback'     => $auth,
			),
			META_EXCLUDE_RULES => array(
				'type'              => 'array',
				'single'            => true,
				'default'           => $this->default_exclude_rules(),
				'show_in_rest'      => array( 'schema' => $this->rules_schema() ),
				'sanitize_callback' => array( $this, 'sanitize_rules' ),
				'auth_callback'     => $auth,
			),
			META_AUDIENCE      => array(
				'type'              => 'object',
				'single'            => true,
				'default'           => array(
					'auth'  => DEF_AUDIENCE_AUTH,
					'roles' => array(),
				),
				'show_in_rest'      => array( 'schema' => $this->audience_schema() ),
				'sanitize_callback' => array( $this, 'sanitize_audience' ),
				'auth_callback'     => $auth,
			),
			META_FREQUENCY     => array(
				'type'              => 'string',
				'single'            => true,
				'default'           => DEF_FREQUENCY,
				'show_in_rest'      => true,
				'sanitize_callback' => array( $this, 'sanitize_frequency' ),
				'auth_callback'     => $auth,
			),
			META_BACKDROP      => array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => DEF_BACKDROP,
				'show_in_rest'      => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => $auth,
			),
		);
	}

	/**
	 * The pre-seeded default Exclude rule set: WooCommerce checkout + cart.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function default_exclude_rules(): array {
		return array(
			array(
				'type'   => RULE_WOO,
				'target' => WOO_CHECKOUT,
			),
			array(
				'type'   => RULE_WOO,
				'target' => WOO_CART,
			),
		);
	}

	/**
	 * REST schema shared by the include/exclude rule-set meta.
	 *
	 * Kept intentionally permissive on input (no additionalProperties gate);
	 * sanitize_rules() is the authoritative server-side shape enforcement.
	 *
	 * @return array<string, mixed>
	 */
	private function rules_schema(): array {
		return array(
			'type'  => 'array',
			'items' => array(
				'type'       => 'object',
				'properties' => array(
					'type'             => array( 'type' => 'string' ),
					'post_type'        => array( 'type' => 'string' ),
					'ids'              => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
					'taxonomy'         => array( 'type' => 'string' ),
					'terms'            => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
					'include_children' => array( 'type' => 'boolean' ),
					'target'           => array( 'type' => 'string' ),
				),
			),
		);
	}

	/**
	 * REST schema for the audience object meta.
	 *
	 * @return array<string, mixed>
	 */
	private function audience_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'auth'  => array(
					'type' => 'string',
					'enum' => array( AUTH_ANY, AUTH_IN, AUTH_OUT ),
				),
				'roles' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
		);
	}

	/**
	 * Auth callback for all popup meta: the current user must be able to edit
	 * the specific post the meta belongs to.
	 *
	 * @param bool   $allowed   Whether the user can act (unused; we decide fresh).
	 * @param string $meta_key  Meta key being checked (unused).
	 * @param int    $object_id Post ID the meta belongs to.
	 *
	 * @return bool
	 */
	public function auth_can_edit( bool $allowed, string $meta_key, int $object_id ): bool {
		return current_user_can( 'edit_post', $object_id );
	}

	/**
	 * Sanitise the trigger value to a known trigger type.
	 *
	 * @param mixed $value Raw value.
	 *
	 * @return string
	 */
	public function sanitize_trigger( $value ): string {
		$allowed = array( TRIGGER_DELAY, TRIGGER_EXIT_INTENT, TRIGGER_SCROLL );
		return in_array( $value, $allowed, true ) ? $value : DEF_TRIGGER;
	}

	/**
	 * Sanitise the frequency value to a known frequency mode.
	 *
	 * @param mixed $value Raw value.
	 *
	 * @return string
	 */
	public function sanitize_frequency( $value ): string {
		$allowed = array( FREQ_ONCE_DISMISSED, FREQ_EVERY_LOAD );
		return in_array( $value, $allowed, true ) ? $value : DEF_FREQUENCY;
	}

	/**
	 * Sanitise a rule set (include or exclude): keep only well-formed rules of a
	 * known type; drop anything else.
	 *
	 * @param mixed $value Raw rules array.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function sanitize_rules( $value ): array {
		$result = array();

		if ( is_array( $value ) ) {
			foreach ( $value as $rule ) {
				$clean = $this->sanitize_rule( $rule );
				if ( ! is_null( $clean ) ) {
					$result[] = $clean;
				}
			}
		}

		return $result;
	}

	/**
	 * Sanitise a single rule. Returns null for anything malformed or unknown so
	 * the caller can drop it.
	 *
	 * @param mixed $rule Raw rule.
	 *
	 * @return array<string, mixed>|null
	 */
	private function sanitize_rule( $rule ): ?array {
		$result = null;

		if ( is_array( $rule ) && isset( $rule['type'] ) ) {
			$type = sanitize_key( $rule['type'] );

			if ( RULE_ENTIRE_SITE === $type || RULE_FRONT_PAGE === $type ) {
				$result = array( 'type' => $type );
			} elseif ( RULE_POST_TYPE === $type ) {
				$post_type = isset( $rule['post_type'] ) ? sanitize_key( $rule['post_type'] ) : '';
				if ( '' !== $post_type ) {
					$result = array(
						'type'      => $type,
						'post_type' => $post_type,
					);
				}
			} elseif ( RULE_SINGULAR === $type ) {
				$ids = $this->sanitize_id_list( $rule['ids'] ?? array() );
				if ( ! empty( $ids ) ) {
					$result = array(
						'type' => $type,
						'ids'  => $ids,
					);

					// Optional: the post type is not used when matching (matching
					// is by ID), but is preserved so the editor picker reopens
					// scoped to the right type.
					$post_type = isset( $rule['post_type'] ) ? sanitize_key( $rule['post_type'] ) : '';
					if ( '' !== $post_type ) {
						$result['post_type'] = $post_type;
					}
				}
			} elseif ( RULE_TAXONOMY === $type ) {
				$taxonomy = isset( $rule['taxonomy'] ) ? sanitize_key( $rule['taxonomy'] ) : '';
				$terms    = $this->sanitize_id_list( $rule['terms'] ?? array() );
				if ( '' !== $taxonomy && ! empty( $terms ) ) {
					$result = array(
						'type'             => $type,
						'taxonomy'         => $taxonomy,
						'terms'            => $terms,
						'include_children' => ! empty( $rule['include_children'] ),
					);
				}
			} elseif ( RULE_WOO === $type ) {
				$target = isset( $rule['target'] ) ? sanitize_key( $rule['target'] ) : '';
				if ( in_array( $target, array( WOO_CART, WOO_CHECKOUT, WOO_ACCOUNT ), true ) ) {
					$result = array(
						'type'   => $type,
						'target' => $target,
					);
				}
			} else {
				// Unknown rule type — reject it (leave $result null).
				$result = null;
			}
		}

		return $result;
	}

	/**
	 * Sanitise the audience object to { auth, roles[] }.
	 *
	 * @param mixed $value Raw audience.
	 *
	 * @return array{auth: string, roles: array<int, string>}
	 */
	public function sanitize_audience( $value ): array {
		$auth  = DEF_AUDIENCE_AUTH;
		$roles = array();

		if ( is_array( $value ) ) {
			if ( isset( $value['auth'] ) && in_array( $value['auth'], array( AUTH_ANY, AUTH_IN, AUTH_OUT ), true ) ) {
				$auth = $value['auth'];
			}

			if ( isset( $value['roles'] ) && is_array( $value['roles'] ) ) {
				foreach ( $value['roles'] as $role ) {
					$roles[] = sanitize_key( $role );
				}
				$roles = array_values( array_unique( $roles ) );
			}
		}

		// Roles only apply to logged-in targeting; drop them otherwise.
		if ( AUTH_IN !== $auth ) {
			$roles = array();
		}

		return array(
			'auth'  => $auth,
			'roles' => $roles,
		);
	}

	/**
	 * Coerce a raw list into a de-duplicated array of positive integer IDs.
	 *
	 * @param mixed $ids Raw list.
	 *
	 * @return array<int, int>
	 */
	private function sanitize_id_list( $ids ): array {
		$result = array();

		if ( is_array( $ids ) ) {
			foreach ( $ids as $id ) {
				$int = absint( $id );
				if ( $int > 0 ) {
					$result[] = $int;
				}
			}
			$result = array_values( array_unique( $result ) );
		}

		return $result;
	}

	/**
	 * Add the "Active" column to the popups list table, just after the title.
	 *
	 * @param array<string, string> $columns Existing columns.
	 *
	 * @return array<string, string>
	 */
	public function add_columns( array $columns ): array {
		$result = array();

		foreach ( $columns as $key => $label ) {
			$result[ $key ] = $label;
			if ( 'title' === $key ) {
				$result[ self::COL_ACTIVE ] = __( 'Active', 'simple-popup-block-editor' );
			}
		}

		return $result;
	}

	/**
	 * Render the "Active" column badge for a popup row.
	 *
	 * @param string $column  Column id being rendered.
	 * @param int    $post_id Popup post ID.
	 *
	 * @return void
	 */
	public function render_column( string $column, int $post_id ): void {
		if ( self::COL_ACTIVE !== $column ) {
			// Short-circuit: any other column is a built-in WordPress column,
			// which WordPress renders itself — nothing for us to do.
			return;
		}

		$is_active = (bool) get_post_meta( $post_id, META_ACTIVE, true );
		$label     = $is_active ? __( 'Active', 'simple-popup-block-editor' ) : __( 'Inactive', 'simple-popup-block-editor' );
		$modifier  = $is_active ? 'active' : 'inactive';

		printf(
			'<span class="hw-popup-badge hw-popup-badge--%1$s">%2$s</span>',
			esc_attr( $modifier ),
			esc_html( $label )
		);
	}

	/**
	 * Enqueue the compiled editor sidebar panel, only on the popup edit screen.
	 *
	 * @return void
	 */
	public function enqueue_editor_assets(): void {
		$screen     = get_current_screen();
		$asset_file = HWP_BUILD_DIR . 'index.asset.php';

		if ( is_null( $screen ) || POST_TYPE !== $screen->post_type ) {
			// Short-circuit: not the popup editor — nothing to enqueue.
			return;
		}

		if ( ! file_exists( $asset_file ) ) {
			// Short-circuit: the sidebar panel has not been built. The plugin still
			// works; only the editor UI is unavailable until `npm run build` runs.
			return;
		}

		$asset = require $asset_file;

		wp_enqueue_script(
			HANDLE_SIDEBAR,
			HWP_BUILD_URL . 'index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( HANDLE_SIDEBAR, 'simple-popup-block-editor' );

		wp_add_inline_script(
			HANDLE_SIDEBAR,
			'window.hwPopupSidebar = ' . wp_json_encode( $this->sidebar_data() ) . ';',
			'before'
		);
	}

	/**
	 * Data localized to the sidebar panel: the site's user roles for the
	 * audience role-restriction control.
	 *
	 * @return array<string, mixed>
	 */
	private function sidebar_data(): array {
		$roles = array();

		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->get_names() as $slug => $label ) {
				$roles[] = array(
					'value' => $slug,
					'label' => translate_user_role( $label ),
				);
			}
		}

		return array(
			'roles' => $roles,
		);
	}
}
