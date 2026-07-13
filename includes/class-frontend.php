<?php
/**
 * Front-end enqueue and rendering.
 *
 * On wp_enqueue_scripts: bail on non-page requests, resolve the popup that wins
 * this request, and only if one wins enqueue the small JS/CSS and localize its
 * config. On wp_footer: print the hidden popup markup. Pages where no popup
 * shows get a zero footprint — nothing enqueued, nothing printed.
 *
 * @package SimplePopupBlockEditor
 */

namespace Headwall_Popup;

defined( 'ABSPATH' ) || die();

/**
 * Enqueues assets and prints the popup markup for the winning popup, if any.
 */
class Frontend {

	/**
	 * The popup resolved for this request (0 = none). Set in maybe_enqueue(),
	 * consumed in render().
	 *
	 * @var int
	 */
	private int $resolved_id = 0;

	/**
	 * On wp_enqueue_scripts: resolve the popup and, if one wins, enqueue the
	 * front-end assets and localize its config.
	 *
	 * @return void
	 */
	public function maybe_enqueue(): void {
		if ( $this->should_skip_request() ) {
			// Not a normal front-end page view — nothing to do.
			return;
		}

		$post_id = get_active()->resolve_for_request();

		if ( 0 === $post_id ) {
			// No active popup is eligible here — enqueue and print nothing.
			return;
		}

		$this->resolved_id = $post_id;

		wp_enqueue_style( HANDLE_FRONTEND, HWP_ASSETS_URL . 'popup.css', array(), HWP_VERSION );
		wp_enqueue_script( HANDLE_FRONTEND, HWP_ASSETS_URL . 'popup.js', array(), HWP_VERSION, true );
		wp_add_inline_script(
			HANDLE_FRONTEND,
			'window.' . JS_CONFIG_OBJECT . ' = ' . wp_json_encode( $this->build_config( $post_id ) ) . ';',
			'before'
		);
	}

	/**
	 * On wp_footer: print the hidden popup markup for the resolved popup.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( 0 === $this->resolved_id ) {
			// maybe_enqueue() found nothing to show — print nothing.
			return;
		}

		$post = get_post( $this->resolved_id );

		if ( is_null( $post ) ) {
			// Defensive: the resolved popup vanished mid-request.
			return;
		}

		$title_id = 'hw-popup-title-' . $this->resolved_id;

		$html = sprintf(
			'<div class="hw-popup-overlay" id="hw-popup-%1$d" data-hw-popup-id="%1$d" hidden>'
			. '<div class="hw-popup-backdrop" data-hw-popup-backdrop></div>'
			. '<div class="hw-popup-dialog" role="dialog" aria-modal="true" aria-labelledby="%2$s" tabindex="-1">'
			. '<button type="button" class="hw-popup-close" aria-label="%3$s">&times;</button>'
			. '<h2 class="hw-popup-title screen-reader-text" id="%2$s">%4$s</h2>'
			. '<div class="hw-popup-content">%5$s</div>'
			. '</div></div>',
			(int) $this->resolved_id,
			esc_attr( $title_id ),
			esc_attr__( 'Close', 'simple-popup-block-editor' ),
			esc_html( get_the_title( $post ) ),
			$this->render_body( $post )
		);

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The body is post content rendered through the the_content pipeline (same as a normal post); all surrounding dynamic values are escaped with esc_* above.
		echo $html;
	}

	/**
	 * Whether to skip this request entirely (before any condition work).
	 *
	 * @return bool
	 */
	private function should_skip_request(): bool {
		$result = false;

		if ( is_admin() ) {
			// Never in wp-admin.
			$result = true;
		} elseif ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			// REST and cron requests are not page views.
			$result = true;
		} elseif ( is_feed() || is_robots() || is_trackback() ) {
			// Feeds, robots.txt, and trackbacks are not page views.
			$result = true;
		} elseif ( function_exists( 'is_favicon' ) && is_favicon() ) {
			// Favicon request (WP 5.4+).
			$result = true;
		} else {
			// A normal front-end page request — proceed.
			$result = false;
		}

		return $result;
	}

	/**
	 * Build the config object localized to the front end. All values are cast to
	 * their JS-friendly types.
	 *
	 * @param int $post_id Winning popup ID.
	 *
	 * @return array<string, mixed>
	 */
	private function build_config( int $post_id ): array {
		$trigger   = (string) get_post_meta( $post_id, META_TRIGGER, true );
		$frequency = (string) get_post_meta( $post_id, META_FREQUENCY, true );

		return array(
			'postId'           => (int) $post_id,
			// The campaign identifier is the popup's single campaign term_id
			// (get_campaign_term_id() normalises on read). Still an integer, so
			// popup.js and the dismissal key format are unchanged.
			'campaignId'       => (int) get_campaign()->get_campaign_term_id( $post_id ),
			'trigger'          => '' !== $trigger ? $trigger : DEF_TRIGGER,
			'triggerValue'     => (int) get_post_meta( $post_id, META_TRIGGER_VALUE, true ),
			'frequency'        => '' !== $frequency ? $frequency : DEF_FREQUENCY,
			'backdrop'         => (bool) get_post_meta( $post_id, META_BACKDROP, true ),
			'dismissKeyPrefix' => DISMISS_KEY_PREFIX,
		);
	}

	/**
	 * Render the popup body through the normal content pipeline so blocks,
	 * shortcodes, and embeds resolve exactly as they would in a post.
	 *
	 * @param \WP_Post $post Popup post.
	 *
	 * @return string
	 */
	private function render_body( \WP_Post $post ): string {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Deliberately running WordPress core's `the_content` filter so blocks, shortcodes, and embeds resolve exactly as in a post.
		$content = apply_filters( 'the_content', $post->post_content );
		return str_replace( ']]>', ']]&gt;', $content );
	}
}
