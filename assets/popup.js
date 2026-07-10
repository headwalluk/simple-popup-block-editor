/**
 * Simple Popup Block Editor — front-end behaviour.
 *
 * Vanilla JS, no dependencies. Reads window.hwPopupConfig, checks the
 * localStorage dismissal, wires the chosen trigger, and handles open/close with
 * a focus trap. Loaded only on pages where a popup will show.
 */
( function () {
	'use strict';

	var cfg = window.hwPopupConfig;
	if ( ! cfg || ! cfg.postId ) {
		return;
	}

	var root = document.getElementById( 'hw-popup-' + cfg.postId );
	if ( ! root ) {
		return;
	}

	var dialog = root.querySelector( '.hw-popup-dialog' );
	var closeBtn = root.querySelector( '.hw-popup-close' );
	var backdrop = root.querySelector( '.hw-popup-backdrop' );

	var storageKey = cfg.dismissKeyPrefix + cfg.postId + '_' + cfg.campaignId;
	var lastFocused = null;
	var shown = false;

	// --- localStorage (guarded: private mode / disabled degrades to showing) ---
	var hasStorage = ( function () {
		try {
			var k = '__hwp_test__';
			window.localStorage.setItem( k, '1' );
			window.localStorage.removeItem( k );
			return true;
		} catch ( e ) {
			// Unavailable — the popup still works, dismissal just won't persist.
			return false;
		}
	} )();

	function isDismissed() {
		if ( cfg.frequency !== 'once_dismissed' ) {
			// 'every_load' never suppresses (previews/testing).
			return false;
		}
		if ( ! hasStorage ) {
			// Can't read a dismissal — show the popup.
			return false;
		}
		return window.localStorage.getItem( storageKey ) === '1';
	}

	function setDismissed() {
		if ( cfg.frequency === 'once_dismissed' && hasStorage ) {
			try {
				window.localStorage.setItem( storageKey, '1' );
			} catch ( e ) {
				// Ignore write failures — worst case the popup shows again.
			}
		}
	}

	// --- focus trap ---
	function focusable() {
		return dialog.querySelectorAll(
			'a[href], button:not([disabled]), textarea, input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
		);
	}

	function onKeydown( e ) {
		if ( e.key === 'Escape' ) {
			close();
			return;
		}
		if ( e.key !== 'Tab' ) {
			return;
		}
		var items = focusable();
		if ( ! items.length ) {
			e.preventDefault();
			dialog.focus();
			return;
		}
		var first = items[ 0 ];
		var last = items[ items.length - 1 ];
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	}

	// --- open / close ---
	function open() {
		if ( shown ) {
			return;
		}
		shown = true;
		lastFocused = document.activeElement;
		root.hidden = false;
		// Force reflow so the CSS open transition (if any) runs.
		void root.offsetWidth;
		root.classList.add( 'is-open' );
		document.addEventListener( 'keydown', onKeydown );
		( closeBtn || dialog ).focus();
	}

	function close() {
		if ( ! shown ) {
			return;
		}
		shown = false;
		root.classList.remove( 'is-open' );
		root.hidden = true;
		document.removeEventListener( 'keydown', onKeydown );
		setDismissed();
		if ( lastFocused && typeof lastFocused.focus === 'function' ) {
			lastFocused.focus();
		}
	}

	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', close );
	}
	if ( backdrop && cfg.backdrop ) {
		backdrop.addEventListener( 'click', close );
	}

	// --- triggers ---
	function armDelay() {
		var seconds = cfg.triggerValue > 0 ? cfg.triggerValue : 0;
		window.setTimeout( open, seconds * 1000 );
	}

	function armScroll() {
		var target = cfg.triggerValue > 0 ? cfg.triggerValue : 0;
		function onScroll() {
			var doc = document.documentElement;
			var scrolled = window.scrollY || doc.scrollTop || 0;
			var height = ( doc.scrollHeight - doc.clientHeight ) || 1;
			if ( ( scrolled / height ) * 100 >= target ) {
				window.removeEventListener( 'scroll', onScroll );
				open();
			}
		}
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		onScroll();
	}

	function armExitIntent() {
		var isTouch = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
		if ( isTouch ) {
			// Touch device: no reliable "leaving" signal, so do nothing.
			return;
		}
		function onMouseOut( e ) {
			if ( e.clientY <= 0 ) {
				document.removeEventListener( 'mouseout', onMouseOut );
				open();
			}
		}
		document.addEventListener( 'mouseout', onMouseOut );
	}

	function arm() {
		if ( isDismissed() ) {
			// Already dismissed for this campaign — never show.
			return;
		}
		switch ( cfg.trigger ) {
			case 'exit_intent':
				armExitIntent();
				break;
			case 'scroll':
				armScroll();
				break;
			case 'delay':
			default:
				armDelay();
				break;
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', arm );
	} else {
		arm();
	}
} )();
