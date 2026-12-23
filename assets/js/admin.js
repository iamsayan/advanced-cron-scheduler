/**
 * Settings screen: tabs and saving without a page load. Without JavaScript,
 * both tabs are shown below each other and the form is saved by options.php.
 */
( function () {
	'use strict';

	const text = window.acswpAdmin;
	const form = document.getElementById( 'acswp-form' );
	const saveButton = document.getElementById( 'acswp-save' );
	const status = form.querySelector( '.acswp-savebar__status' );
	const tabs = [ ...document.querySelectorAll( '.acswp-tab' ) ];
	const storageKey = 'acswp_active_tab';

	let dirty = false;
	let saving = false;

	/* Tabs. */

	function openTab( name, focus = false ) {
		const tab = tabs.find( ( item ) => item.dataset.tab === name ) || tabs[ 0 ];

		tabs.forEach( ( item ) => {
			const active = item === tab;
			item.setAttribute( 'aria-selected', String( active ) );
			item.tabIndex = active ? 0 : -1;
			document.getElementById( item.getAttribute( 'aria-controls' ) ).hidden = ! active;
		} );

		if ( focus ) {
			tab.focus();
		}
		try {
			window.localStorage.setItem( storageKey, tab.dataset.tab );
		} catch ( e ) {} // Storage can be blocked; the tab still opens.
		window.history.replaceState( null, '', `#${ tab.dataset.tab }` );
	}

	function storedTab() {
		try {
			return window.localStorage.getItem( storageKey );
		} catch ( e ) {
			return null;
		}
	}

	tabs.forEach( ( tab, index ) => {
		tab.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			openTab( tab.dataset.tab );
		} );
		tab.addEventListener( 'keydown', ( event ) => {
			const step = { ArrowRight: 1, ArrowLeft: -1 }[ event.key ];
			if ( step ) {
				event.preventDefault();
				const direction = document.documentElement.dir === 'rtl' ? -step : step;
				openTab( tabs[ ( index + direction + tabs.length ) % tabs.length ].dataset.tab, true );
			}
		} );
	} );
	window.addEventListener( 'hashchange', () => {
		const name = window.location.hash.slice( 1 );
		// Other addresses are not tabs, such as WordPress's "Skip to main content".
		if ( tabs.some( ( tab ) => tab.dataset.tab === name ) ) {
			openTab( name );
		}
	} );

	/* Saving. */

	function setStatus( message, state = '' ) {
		status.textContent = message;
		status.dataset.state = state;
	}

	/**
	 * Show what was really saved: the server replaces values that are not valid.
	 *
	 * @param {string}   html Settings screen after saving.
	 * @param {FormData} sent Submitted values; a field changed since then is left alone.
	 * @return {boolean} Whether a value was replaced.
	 */
	function showSaved( html, sent ) {
		const page = new DOMParser().parseFromString( html, 'text/html' );
		let replaced = false;

		form.querySelectorAll( 'input[type="number"]' ).forEach( ( field ) => {
			const fresh = page.getElementById( field.id );
			if ( fresh && field.value === sent.get( field.name ) && field.value !== fresh.value ) {
				field.value = fresh.value;
				replaced = true;
			}
		} );

		return replaced;
	}

	async function save() {
		if ( saving ) {
			return;
		}
		saving = true;
		dirty = false; // A change made while saving sets it again.
		saveButton.disabled = true;
		setStatus( text.saving );

		try {
			// Not form.action: the form has a field with that name.
			const sent = new FormData( form );
			const response = await fetch( form.getAttribute( 'action' ), { method: 'POST', body: sent, credentials: 'same-origin' } );
			// options.php redirects back with this argument only after it saved.
			if ( ! response.ok || ! new URL( response.url ).searchParams.has( 'settings-updated' ) ) {
				throw new Error( 'Not saved' );
			}
			const replaced = showSaved( await response.text(), sent );
			if ( dirty ) {
				setStatus( text.unsaved, 'unsaved' );
			} else {
				setStatus( replaced ? text.fixed : text.saved, 'saved' );
			}
		} catch ( error ) {
			dirty = true;
			setStatus( text.failed, 'error' );
		}
		saving = false;
		saveButton.disabled = false;
	}

	form.addEventListener( 'input', () => {
		dirty = true;
		if ( ! saving ) {
			setStatus( text.unsaved, 'unsaved' );
		}
	} );
	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		save();
	} );
	window.addEventListener( 'beforeunload', ( event ) => {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = ''; // Older browsers.
		}
	} );

	const isMac = /Mac|iPhone|iPad/.test( window.navigator.platform );
	const hint = form.querySelector( '.acswp-savebar__hint' );
	if ( isMac ) {
		hint.textContent = hint.textContent.replace( 'Ctrl+S', '⌘S' );
	}
	hint.hidden = false;
	document.addEventListener( 'keydown', ( event ) => {
		// Layouts without Latin letters, such as Bangla, give another key, so use
		// the place of the S key there.
		const key = event.key || '';
		const isS = key.toLowerCase() === 's' || ( event.code === 'KeyS' && ! /^[a-z]$/i.test( key ) );
		if ( isS && ( isMac ? event.metaKey : event.ctrlKey ) && ! event.shiftKey && ! event.altKey ) {
			event.preventDefault();
			save();
		}
	} );

	// The donation link follows the amount. Browsers may restore an earlier choice.
	const amount = document.getElementById( 'acswp-coffee-amount' );
	const coffee = document.querySelector( '.acswp-coffee__button' );
	const updateCoffee = () => {
		coffee.href = coffee.dataset.link + amount.value;
	};
	amount.addEventListener( 'change', updateCoffee );
	updateCoffee();

	// The sidebar is sticky. When it is taller than the window, let it scroll
	// until its end is in view, and keep it there.
	const sidebar = document.querySelector( '.acswp-sidebar' );
	const placeSidebar = () => {
		const top = Math.min( 138, window.innerHeight - sidebar.offsetHeight );
		sidebar.style.setProperty( '--acswp-sidebar-top', top + 'px' );
	};
	new ResizeObserver( placeSidebar ).observe( sidebar );
	window.addEventListener( 'resize', placeSidebar );

	openTab( window.location.hash.slice( 1 ) || storedTab() );
} )();
