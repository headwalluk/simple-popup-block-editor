<?php
/**
 * Plugin-scope constants.
 *
 * The single registry for every magic string: the CPT slug, meta keys, option
 * keys, enum values, defaults, and asset handles. Nothing elsewhere should
 * hardcode these values.
 *
 * NOTE ON I18N: the text domain is the literal string 'simple-popup-block-editor'.
 * It must be written as a literal in __()/esc_html__() calls (so the i18n
 * tooling can extract strings) — never referenced via a constant.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

// ============================================================================
// Post Type
// ============================================================================

const POST_TYPE = 'hw_popup';

// ============================================================================
// Admin menu
// ============================================================================

const MENU_ICON     = 'dashicons-megaphone';
const MENU_POSITION = 26;

// ============================================================================
// Post Meta keys - prefix with META_ ; values are '_hw_popup_*'
// ============================================================================

const META_ACTIVE        = '_hw_popup_active';
const META_CAMPAIGN_ID   = '_hw_popup_campaign_id';
const META_TRIGGER       = '_hw_popup_trigger';
const META_TRIGGER_VALUE = '_hw_popup_trigger_value';
const META_INCLUDE_RULES = '_hw_popup_include_rules';
const META_EXCLUDE_RULES = '_hw_popup_exclude_rules';
const META_AUDIENCE      = '_hw_popup_audience';
const META_FREQUENCY     = '_hw_popup_frequency';
const META_BACKDROP      = '_hw_popup_backdrop';

// ============================================================================
// WordPress Options - prefix with OPT_ ; values are 'hw_popup_*'
// ============================================================================

const OPT_REMOVE_ALL_DATA = 'hw_popup_remove_all_data';

// ============================================================================
// Trigger types (value of META_TRIGGER)
// ============================================================================

const TRIGGER_DELAY       = 'delay';
const TRIGGER_EXIT_INTENT = 'exit_intent';
const TRIGGER_SCROLL      = 'scroll';

// ============================================================================
// Frequency modes (value of META_FREQUENCY)
// ============================================================================

const FREQ_ONCE_DISMISSED = 'once_dismissed';
const FREQ_EVERY_LOAD     = 'every_load';

// ============================================================================
// Audience auth states (value of META_AUDIENCE['auth'])
// ============================================================================

const AUTH_ANY = 'any';
const AUTH_IN  = 'in';
const AUTH_OUT = 'out';

// ============================================================================
// Condition rule types (value of a rule object's 'type')
// ============================================================================

const RULE_ENTIRE_SITE = 'entire_site';
const RULE_FRONT_PAGE  = 'front_page';
const RULE_POST_TYPE   = 'post_type';
const RULE_SINGULAR    = 'singular';
const RULE_TAXONOMY    = 'taxonomy';
const RULE_WOO         = 'woo';

// WooCommerce targets (value of a RULE_WOO rule's 'target').
const WOO_CART     = 'cart';
const WOO_CHECKOUT = 'checkout';
const WOO_ACCOUNT  = 'account';

// ============================================================================
// Default Values - prefix with DEF_
// ============================================================================

const DEF_CAMPAIGN_ID   = 1;
const DEF_TRIGGER       = TRIGGER_DELAY;
const DEF_TRIGGER_VALUE = 3;            // Seconds for delay; percent for scroll.
const DEF_FREQUENCY     = FREQ_ONCE_DISMISSED;
const DEF_BACKDROP      = true;
const DEF_AUDIENCE_AUTH = AUTH_ANY;

// ============================================================================
// Front-end asset handles & localized config
// ============================================================================

const HANDLE_FRONTEND = 'hw-popup-frontend';   // Shared handle for popup.js + popup.css.
const HANDLE_SIDEBAR  = 'hw-popup-sidebar';    // Compiled editor sidebar panel.

// Name of the JS object localized to the front end (window.hwPopupConfig).
const JS_CONFIG_OBJECT = 'hwPopupConfig';

// ============================================================================
// Client-side dismissal
// ============================================================================

// localStorage key prefix; the front end appends '<postID>_<campaignID>'.
// Kept here for reference — the authoritative use is in assets/popup.js.
const DISMISS_KEY_PREFIX = 'hw_popup_dismissed_';
