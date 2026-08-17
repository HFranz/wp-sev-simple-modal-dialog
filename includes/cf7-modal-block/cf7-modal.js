( function () {
	'use strict';

	function isFocusable( el ) {
		if ( ! el || el.disabled ) {
			return false;
		}
		if ( el.offsetParent === null ) {
			return false;
		}
		return window.getComputedStyle( el ).visibility !== 'hidden';
	}

	// Scrollposition beim Sperren merken, damit sie beim Entsperren wieder
	// hergestellt werden kann (siehe lockBackgroundScroll()).
	var lockedScrollY = 0;

	// Robuster Hintergrund-Scroll-Lock: reines "overflow: hidden" auf
	// body/html reicht auf iOS Safari NICHT aus – dort lässt sich der
	// Hintergrund trotzdem per Touch (Rubber-Band-Scrolling) bewegen.
	// Stattdessen wird der body zusätzlich per "position: fixed" fixiert
	// und die Scrollposition über "top" kompensiert (Standard-Pattern für
	// zuverlässige Scroll-Locks).
	function lockBackgroundScroll() {
		if ( document.documentElement.classList.contains( 'cf7-modal-lock' ) ) {
			return;
		}
		lockedScrollY = window.scrollY || window.pageYOffset || 0;
		document.documentElement.classList.add( 'cf7-modal-lock' );
		document.body.classList.add( 'cf7-modal-lock' );
		document.body.style.top = ( -lockedScrollY ) + 'px';
	}

	function unlockBackgroundScroll() {
		if ( ! document.documentElement.classList.contains( 'cf7-modal-lock' ) ) {
			return;
		}
		document.documentElement.classList.remove( 'cf7-modal-lock' );
		document.body.classList.remove( 'cf7-modal-lock' );
		document.body.style.top = '';

		// "instant" erzwingen: Themes mit global gesetztem
		// "scroll-behavior: smooth" (z. B. per html { scroll-behavior: smooth })
		// würden den Rücksprung sonst sichtbar animieren, statt die
		// Scrollposition unmerklich wiederherzustellen.
		window.scrollTo( { top: lockedScrollY, left: 0, behavior: 'instant' } );
	}

	// iOS/WebKit (auch Firefox für iOS, das WebKit nutzen muss) verschiebt
	// beim Fokussieren eines Eingabefelds den sichtbaren Bereich (Tastatur +
	// native Zubehörleiste mit Domain/Feld-Navigation), OHNE "position: fixed"-
	// Elemente zuverlässig an den neuen sichtbaren Bereich (visualViewport)
	// anzupassen – die orientieren sich weiterhin am größeren Layout-Viewport.
	// Dadurch wird ein Streifen der echten Seite hinter dem Overlay sichtbar.
	// Fix: das Overlay per visualViewport-Events aktiv auf die tatsächlich
	// sichtbare Fläche ausrichten (progressive enhancement – ohne die API
	// bleibt schlicht "inset: 0" aus dem CSS wirksam).
	function syncOverlaysToVisualViewport() {
		if ( ! window.visualViewport ) {
			return;
		}
		var vv = window.visualViewport;

		// Das Overlay ist "position: absolute" relativ zum body, der während
		// des Locks selbst "position: fixed; top: -lockedScrollY" hat (siehe
		// lockBackgroundScroll()). Der Bildschirm-Nullpunkt liegt also aus
		// Sicht des Overlays bei "lockedScrollY", nicht bei 0 – das muss beim
		// Errechnen von "top" mit eingerechnet werden, sonst wäre das Overlay
		// um lockedScrollY Pixel nach oben verschoben.
		var topOffset = lockedScrollY + vv.offsetTop;

		document.querySelectorAll( '.cf7-modal-overlay.is-open' ).forEach( function ( overlay ) {
			overlay.style.top = topOffset + 'px';
			overlay.style.left = vv.offsetLeft + 'px';
			overlay.style.width = vv.width + 'px';
			overlay.style.height = vv.height + 'px';
		} );
	}

	if ( window.visualViewport ) {
		window.visualViewport.addEventListener( 'resize', syncOverlaysToVisualViewport );
		window.visualViewport.addEventListener( 'scroll', syncOverlaysToVisualViewport );
	}

	// Safari (iOS) feuert die visualViewport-Events beim Fokussieren eines
	// Feldes offenbar später/anders getaktet als Firefox – ein einzelner
	// Sync direkt beim Fokus-Event kommt teils noch vor Abschluss der
	// Tastatur-Einblendanimation. Deshalb zusätzlich mehrfach nachjustieren,
	// solange die Animation/Zubehörleiste sich noch aufbaut.
	document.addEventListener( 'focusin', function ( e ) {
		if ( ! e.target.closest( '.cf7-modal-overlay' ) ) {
			return;
		}
		syncOverlaysToVisualViewport();
		[ 50, 150, 300, 500 ].forEach( function ( delay ) {
			setTimeout( syncOverlaysToVisualViewport, delay );
		} );
	} );

	function openModal( modal ) {
		modal.classList.add( 'is-open' );
		modal.setAttribute( 'aria-hidden', 'false' );
		lockBackgroundScroll();
		syncOverlaysToVisualViewport();

		// Hinweis: CF7 initialisiert sein Formular bereits automatisch beim
		// Seitenladen (DOMContentLoaded) – unabhängig davon, ob es gerade
		// per CSS versteckt ist. Ein zusätzlicher manueller wpcf7.init()-Aufruf
		// beim Öffnen ist NICHT nötig und führt nur zu einem zweiten,
		// doppelten Submit-Handler (=> doppelte Validierungsmeldungen).
		// Daher hier bewusst kein erneutes Init.

		// Fokus auf das erste tatsächlich sichtbare/fokussierbare Eingabefeld
		// setzen. Fällt darauf zurück auf den Schließen-Button, falls kein
		// passendes Feld gefunden wird (z. B. bei einem leeren Formular oder
		// wenn nur versteckte Honeypot-/Conditional-Felder vorhanden sind).
		var candidates = modal.querySelectorAll(
			'input:not([type="hidden"]):not([type="submit"]), textarea, select'
		);
		var firstField = null;
		for ( var i = 0; i < candidates.length; i++ ) {
			if ( isFocusable( candidates[ i ] ) ) {
				firstField = candidates[ i ];
				break;
			}
		}

		if ( firstField ) {
			firstField.focus();
		} else {
			var closeBtn = modal.querySelector( '.cf7-modal-close' );
			if ( closeBtn ) {
				closeBtn.focus();
			}
		}
	}

	function closeModal( modal ) {
		modal.classList.remove( 'is-open' );
		modal.setAttribute( 'aria-hidden', 'true' );

		// Von syncOverlaysToVisualViewport() gesetzte Inline-Styles wieder
		// entfernen, damit beim nächsten Öffnen wieder das normale CSS
		// ("inset: 0") greift, falls sich der Viewport inzwischen geändert hat.
		modal.style.top = '';
		modal.style.left = '';
		modal.style.width = '';
		modal.style.height = '';

		if ( modal.cf7ModalAutoCloseTimer ) {
			clearTimeout( modal.cf7ModalAutoCloseTimer );
			modal.cf7ModalAutoCloseTimer = null;
		}

		// Erst entsperren, wenn kein anderes Modal mehr offen ist.
		if ( ! document.querySelector( '.cf7-modal-overlay.is-open' ) ) {
			unlockBackgroundScroll();
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {

		// Modals als direkte Kinder von <body> rendern (statt an ihrer
		// ursprünglichen Position im Content-Fluss). So entkommt das Overlay
		// zuverlässig Theme-Layout-Beschränkungen (z. B. max-width auf
		// .is-layout-constrained-Wrappern), ohne CSS-!important-Kämpfe.
		document.querySelectorAll( '.cf7-modal-overlay' ).forEach( function ( modal ) {
			if ( modal.parentElement !== document.body ) {
				document.body.appendChild( modal );
			}

			// Schließen-Button
			var closeBtn = modal.querySelector( '.cf7-modal-close' );
			if ( closeBtn ) {
				closeBtn.addEventListener( 'click', function () {
					closeModal( modal );
				} );
			}

			// Klick auf den Hintergrund schließt das Modal
			modal.addEventListener( 'click', function ( e ) {
				if ( e.target === modal ) {
					closeModal( modal );
				}
			} );
		} );

		// Alle Auslöser in einem einzigen delegierten Listener behandeln:
		// - der vom Block selbst erzeugte Button (.cf7-modal-trigger)
		// - beliebige andere Links, z. B. normale WP-Buttons: einfach im
		//   Link-Feld "#<id>" eintragen, wobei <id> entweder die
		//   auto-generierte Nummer (cf7-modal-1) oder ein selbst gesetzter
		//   HTML-Anker (z. B. "form-1") sein kann – kein Code nötig.
		// Delegiert auf "document", damit auch dynamisch nachgeladene Trigger
		// (AJAX, Query-Loop-Pagination, Sidebars, Templates o. Ä.) automatisch
		// funktionieren.
		//
		// Wichtig: KEIN fester Präfix wie "#cf7-modal-" im Selektor, da
		// Redakteure über den HTML-Anker-Support jede beliebige ID vergeben
		// können. Stattdessen wird jeder same-page-Link ("#...") akzeptiert
		// und erst anhand des Ziel-Elements (.cf7-modal-overlay) geprüft, ob
		// er wirklich ein Modal referenziert – normale Anker-Links auf der
		// Seite bleiben dadurch unangetastet.
		document.addEventListener( 'click', function ( e ) {
			var targetId = null;

			var trigger = e.target.closest( '.cf7-modal-trigger' );
			if ( trigger ) {
				targetId = trigger.getAttribute( 'data-modal-target' );
			} else {
				var link = e.target.closest( 'a[href^="#"]' );
				if ( link ) {
					var candidateId = link.getAttribute( 'href' ).slice( 1 );
					var candidateModal = document.getElementById( candidateId );
					if ( candidateModal && candidateModal.classList.contains( 'cf7-modal-overlay' ) ) {
						targetId = candidateId;
					}
				}
			}

			if ( ! targetId ) {
				return;
			}

			var modal = document.getElementById( targetId );
			if ( modal ) {
				e.preventDefault();
				openModal( modal );
			}
		} );

		// Hash beim Seitenaufruf prüfen und ggf. Modal direkt öffnen
		// (z. B. page.html#form-1 → öffnet das Modal mit id="form-1")
		if ( window.location.hash ) {
			var hashId = window.location.hash.slice( 1 );
			var hashModal = document.getElementById( hashId );
			if ( hashModal && hashModal.classList.contains( 'cf7-modal-overlay' ) ) {
				openModal( hashModal );
			}
		}

		// ESC schließt das jeweils offene Modal
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				var openModalEl = document.querySelector( '.cf7-modal-overlay.is-open' );
				if ( openModalEl ) {
					closeModal( openModalEl );
				}
			}
		} );

		// Nach erfolgreichem Absenden das Modal automatisch schließen
		document.addEventListener( 'wpcf7mailsent', function ( event ) {
			var modal = event.target.closest( '.cf7-modal-overlay' );
			if ( modal ) {
				modal.cf7ModalAutoCloseTimer = setTimeout( function () {
					closeModal( modal );
				}, 1500 );
			}
		}, false );

	} );

} )();
