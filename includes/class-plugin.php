<?php
/**
 * Plugin core.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

/**
 * The plugin's core functionality and hook orchestrator.
 *
 * House rule: (almost) every add_action()/add_filter() in the plugin is
 * registered here, in run() / init() / admin_init(). Component classes expose
 * the handler methods; this class owns the wiring. Components are lazily
 * instantiated behind get_*() accessors and reached from functions-private.php.
 */
class Plugin {

	/**
	 * Set up the plugin's handlers. Runs during plugin load, before WP's `init`.
	 *
	 * @return void
	 */
	public function run(): void {
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
	}

	/**
	 * WP `init` action handler.
	 *
	 * @return void
	 */
	public function init(): void {
		$this->load_textdomain();

		$controller = $this->get_popup_controller();
		$controller->register_post_type();
		$controller->register_meta();

		$campaign = $this->get_campaign();
		$campaign->register_taxonomy();
		// Enforce one campaign term per popup: on save (default when none) and on
		// any term change (trim to a single term).
		add_action( 'save_post_' . POST_TYPE, array( $campaign, 'on_save_post' ) );
		add_action( 'set_object_terms', array( $campaign, 'on_set_object_terms' ), 10, 4 );

		$frontend = $this->get_frontend();
		add_action( 'wp_enqueue_scripts', array( $frontend, 'maybe_enqueue' ) );
		add_action( 'wp_footer', array( $frontend, 'render' ) );
	}

	/**
	 * WP `admin_init` action handler.
	 *
	 * @return void
	 */
	public function admin_init(): void {
		$controller = $this->get_popup_controller();

		add_filter( 'manage_' . POST_TYPE . '_posts_columns', array( $controller, 'add_columns' ) );
		add_action( 'manage_' . POST_TYPE . '_posts_custom_column', array( $controller, 'render_column' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( $controller, 'enqueue_editor_assets' ) );
	}

	/**
	 * WP `admin_menu` action handler.
	 *
	 * @return void
	 */
	public function admin_menu(): void {
		// Milestone 2: the CPT registers its own top-level "Popups" menu
		// (show_in_menu = true), so there is nothing to add here yet.
	}

	/**
	 * Load the plugin text domain for translations.
	 *
	 * Called from init() (not run()) — WP requires text-domain loading no earlier
	 * than the `init` action.
	 *
	 * @return void
	 */
	private function load_textdomain(): void {
		load_plugin_textdomain( 'simple-popup-block-editor', false, dirname( HWP_BASENAME ) . '/languages' );
	}

	// ========================================================================
	// Lazy component accessors
	//
	// Each is a nullable private property plus a get_*() that instantiates the
	// component on first use; functions-private.php exposes matching plugin-scope
	// helpers that forward here. See dev-notes/01-architecture-plan.md.
	// ========================================================================

	/**
	 * Popup post-type + meta controller.
	 *
	 * @var Popup_Controller|null
	 */
	private ?Popup_Controller $popup_controller = null;

	/**
	 * Get the popup post-type + meta controller.
	 *
	 * @return Popup_Controller
	 */
	public function get_popup_controller(): Popup_Controller {
		if ( is_null( $this->popup_controller ) ) {
			$this->popup_controller = new Popup_Controller();
		}

		return $this->popup_controller;
	}

	/**
	 * Campaign taxonomy + single-term enforcement.
	 *
	 * @var Campaign|null
	 */
	private ?Campaign $campaign = null;

	/**
	 * Get the campaign taxonomy component.
	 *
	 * @return Campaign
	 */
	public function get_campaign(): Campaign {
		if ( is_null( $this->campaign ) ) {
			$this->campaign = new Campaign();
		}

		return $this->campaign;
	}

	/**
	 * Display-condition evaluator.
	 *
	 * @var Conditions|null
	 */
	private ?Conditions $conditions = null;

	/**
	 * Get the display-condition evaluator.
	 *
	 * @return Conditions
	 */
	public function get_conditions(): Conditions {
		if ( is_null( $this->conditions ) ) {
			$this->conditions = new Conditions();
		}

		return $this->conditions;
	}

	/**
	 * Active-popup state + selection.
	 *
	 * @var Active|null
	 */
	private ?Active $active = null;

	/**
	 * Get the active-popup state + selection component.
	 *
	 * @return Active
	 */
	public function get_active(): Active {
		if ( is_null( $this->active ) ) {
			$this->active = new Active();
		}

		return $this->active;
	}

	/**
	 * Front-end enqueue + render component.
	 *
	 * @var Frontend|null
	 */
	private ?Frontend $frontend = null;

	/**
	 * Get the front-end enqueue + render component.
	 *
	 * @return Frontend
	 */
	public function get_frontend(): Frontend {
		if ( is_null( $this->frontend ) ) {
			$this->frontend = new Frontend();
		}

		return $this->frontend;
	}
}
