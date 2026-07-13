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
// Taxonomy
//
// Campaigns are modelled as a non-hierarchical taxonomy on the popup CPT. Each
// popup carries exactly one campaign term (server-enforced); that term's
// term_id is the campaign identifier baked into the localStorage dismissal key,
// so re-pointing a popup to a different term resets dismissals with no dedicated
// server action. Replaces the retired `_hw_popup_campaign_id` counter.
// ============================================================================

const TAXONOMY = 'hw_popup_campaign';

// ============================================================================
// Admin menu
// ============================================================================

const MENU_ICON     = 'dashicons-megaphone';
const MENU_POSITION = 26;

// ============================================================================
// Post Meta keys - prefix with META_ ; values are '_hw_popup_*'
// ============================================================================

const META_ACTIVE = '_hw_popup_active';
// DEPRECATED (13 July 2026): the campaign counter is superseded by the
// hw_popup_campaign taxonomy. Kept only so uninstall.php can clean up meta left
// on pre-refactor posts; nothing in the running plugin reads it.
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

// DEPRECATED (13 July 2026): default for the retired campaign counter. See
// META_CAMPAIGN_ID.
const DEF_CAMPAIGN_ID = 1;

// The default campaign term. Created on activation and used as the fallback for
// any popup linked to zero campaign terms; protected from the single-term trim.
const DEF_CAMPAIGN_TERM_SLUG = 'default';
const DEF_CAMPAIGN_TERM_NAME = 'Default';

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

// localStorage key prefix; the front end appends '<postID>_<campaignTermID>'.
// The final segment is the popup's campaign term_id (Campaign::get_campaign_term_id()),
// still an integer. Kept here for reference — the authoritative use is in assets/popup.js.
const DISMISS_KEY_PREFIX = 'hw_popup_dismissed_';
