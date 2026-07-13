/**
 * JS mirrors of the plugin's PHP constants.
 *
 * Keep these values in sync with constants.php by hand — they are the shared
 * contract between the editor sidebar and the server-side meta.
 */

export const POST_TYPE = 'hw_popup';

// Campaign taxonomy (a popup belongs to exactly one campaign term). The REST
// base defaults to the taxonomy name, so it doubles as the post attribute key
// carrying the assigned term ids. Supersedes the retired _hw_popup_campaign_id.
export const TAXONOMY = 'hw_popup_campaign';

export const META = {
	ACTIVE: '_hw_popup_active',
	TRIGGER: '_hw_popup_trigger',
	TRIGGER_VALUE: '_hw_popup_trigger_value',
	INCLUDE_RULES: '_hw_popup_include_rules',
	EXCLUDE_RULES: '_hw_popup_exclude_rules',
	AUDIENCE: '_hw_popup_audience',
	FREQUENCY: '_hw_popup_frequency',
	BACKDROP: '_hw_popup_backdrop',
};

export const TRIGGER = {
	DELAY: 'delay',
	EXIT_INTENT: 'exit_intent',
	SCROLL: 'scroll',
};

export const FREQ = {
	ONCE_DISMISSED: 'once_dismissed',
	EVERY_LOAD: 'every_load',
};

export const AUTH = {
	ANY: 'any',
	IN: 'in',
	OUT: 'out',
};

export const RULE = {
	ENTIRE_SITE: 'entire_site',
	FRONT_PAGE: 'front_page',
	POST_TYPE: 'post_type',
	SINGULAR: 'singular',
	TAXONOMY: 'taxonomy',
	WOO: 'woo',
};

export const WOO = {
	CART: 'cart',
	CHECKOUT: 'checkout',
	ACCOUNT: 'account',
};
