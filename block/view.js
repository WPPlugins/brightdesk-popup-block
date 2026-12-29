// Popup block on the published page. Uses the browser's own <dialog>: it traps focus, closes on Escape
// and sits above the page. This file adds: open from the button or a #link, one dialog at a time,
// close on a click outside, stop video and audio on close, give focus back, keep the page from scrolling.
( function () {
	const dialogs = Array.from( document.querySelectorAll( 'dialog.bdpb__dialog' ) );
	if ( ! dialogs.length ) {
		return;
	}
	// Two popups with one link name: the first keeps it, later ones get -2, -3 and so on. This happens here and not in PHP,
	// because WordPress may render a page's blocks more than once (excerpts, SEO plugins) before the visitor sees it.
	// Names written by the author are reserved first, so a repeated 'offer' can never take over a popup that is really called 'offer-2'.
	const written = new Set( dialogs.map( ( dialog ) => dialog.id ) );
	const names = new Set();
	dialogs.forEach( ( dialog ) => {
		const base = dialog.id;
		for ( let n = 2; names.has( dialog.id ) || ( dialog.id !== base && written.has( dialog.id ) ); n++ ) {
			dialog.id = base + '-' + n;
		}
		names.add( dialog.id );
		const button = dialog.parentElement.querySelector( '.bdpb__open' );
		if ( button ) {
			button.setAttribute( 'aria-controls', dialog.id );
		}
	} );
	let current = null;
	const openers = new Map();

	function open( dialog, from ) {
		if ( dialog.open ) {
			return;
		}
		if ( current && current !== dialog ) {
			current.close();
		}
		openers.set( dialog, from || document.activeElement );
		current = dialog;
		dialog.showModal();
		// Start at the top of the dialog (screen readers read it from its name); Tab moves to the first control.
		dialog.focus();
		document.documentElement.classList.add( 'bdpb-lock' );
	}

	function stopMedia( dialog ) {
		dialog.querySelectorAll( 'video, audio' ).forEach( ( media ) => media.pause() );
		dialog.querySelectorAll( 'iframe' ).forEach( ( frame ) => {
			const src = frame.getAttribute( 'src' );
			if ( src ) {
				frame.setAttribute( 'src', src );
			}
		} );
	}

	dialogs.forEach( ( dialog ) => {
		const button = dialog.parentElement.querySelector( '.bdpb__open' );
		if ( button ) {
			button.addEventListener( 'click', () => open( dialog, button ) );
		}
		const isInside = ( event ) => {
			const box = dialog.getBoundingClientRect();
			return event.clientX >= box.left && event.clientX <= box.right && event.clientY >= box.top && event.clientY <= box.bottom;
		};
		// Only a press that starts outside closes: selecting text and letting go past the edge does not.
		let pressedOutside = true;
		dialog.addEventListener( 'pointerdown', ( event ) => {
			pressedOutside = event.target === dialog && ! isInside( event );
		} );
		dialog.addEventListener( 'click', ( event ) => {
			if ( event.target === dialog && pressedOutside && ! isInside( event ) ) {
				dialog.close();
			}
		} );
		dialog.addEventListener( 'close', () => {
			stopMedia( dialog );
			if ( current === dialog ) {
				current = null;
				document.documentElement.classList.remove( 'bdpb-lock' );
			}
			if ( window.location.hash === '#' + dialog.id ) {
				window.history.replaceState( null, '', window.location.pathname + window.location.search );
			}
			const opener = openers.get( dialog );
			openers.delete( dialog );
			if ( ! current && opener && document.contains( opener ) && typeof opener.focus === 'function' ) {
				opener.focus();
			}
		} );
	} );

	function byHash( hash ) {
		if ( ! hash || hash.length < 2 ) {
			return null;
		}
		let name = hash.slice( 1 );
		try {
			name = decodeURIComponent( name );
		} catch ( e ) {
			// A stray % in the address: use it as written.
		}
		const found = document.getElementById( name );
		return found && found.classList.contains( 'bdpb__dialog' ) ? found : null;
	}

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest ? event.target.closest( 'a[href*="#"]' ) : null;
		if ( ! link || link.host !== window.location.host || link.pathname !== window.location.pathname ) {
			return;
		}
		const dialog = byHash( link.hash );
		if ( dialog ) {
			event.preventDefault();
			open( dialog, link );
		}
	} );

	window.addEventListener( 'hashchange', () => {
		const dialog = byHash( window.location.hash );
		if ( dialog ) {
			open( dialog, null );
		}
	} );

	const start = byHash( window.location.hash );
	if ( start ) {
		open( start, null );
	}
} )();
