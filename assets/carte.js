/* Snudi Carte : nom du département au survol, recherche, liste réduite au département choisi sur la carte.
   Sans JavaScript, la carte et la liste restent utilisables. */
( function () {
	'use strict';

	function sansAccents( texte ) {
		return texte.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /[’']/g, ' ' ).toLowerCase().trim();
	}

	function installe( bloc ) {
		if ( bloc.dataset.pret ) {
			return;
		}
		bloc.dataset.pret = '1';

		var plan = bloc.querySelector( '.snudi-carte__plan' );
		var bulle = bloc.querySelector( '.snudi-carte__bulle' );
		var vises = [];
		var immobile = null; // position de la souris quand la page défile toute seule

		function vise( dep, forme ) {
			vises.forEach( function ( e ) {
				e.classList.remove( 'est-vise' );
			} );
			vises = dep ? Array.prototype.slice.call( bloc.querySelectorAll( '[data-dep="' + dep + '"]' ) ) : [];
			vises.forEach( function ( e ) {
				e.classList.add( 'est-vise' );
			} );
			if ( ! bulle ) {
				return;
			}
			// Depuis la liste : la case agrandie (Paris, petite couronne) si elle existe.
			forme = forme || vises.filter( function ( e ) {
				return e.closest( 'svg' );
			} ).pop();
			if ( ! dep || ! forme ) {
				bulle.hidden = true;
				return;
			}
			var cadre = plan.getBoundingClientRect();
			var r = forme.getBoundingClientRect();
			bulle.textContent = forme.dataset.nom;
			bulle.hidden = false;
			var demi = bulle.offsetWidth / 2;
			var x = r.left + r.width / 2 - cadre.left;
			bulle.style.left = Math.max( demi, Math.min( cadre.width - demi, x ) ) + 'px';
			bulle.style.top = r.top - cadre.top + 'px';
		}

		function suit( evenement ) {
			// La page a défilé sous la souris : le département arrivé dessous n'est pas visé.
			if ( immobile && evenement.clientX === immobile.x && evenement.clientY === immobile.y ) {
				return;
			}
			immobile = null;
			var e = evenement.target.closest ? evenement.target.closest( '[data-dep]' ) : null;
			vise( e && e.dataset.dep, e && e.closest( 'svg' ) ? e : null );
		}

		bloc.addEventListener( 'pointerover', suit );
		bloc.addEventListener( 'pointermove', function ( evenement ) {
			if ( immobile ) {
				suit( evenement );
			}
		} );
		bloc.addEventListener( 'pointerleave', function () {
			vise( null );
		} );
		bloc.addEventListener( 'focusin', suit );
		bloc.addEventListener( 'focusout', function () {
			vise( null );
		} );

		var recherche = bloc.querySelector( '.snudi-carte__recherche' );
		if ( recherche ) {
			var lignes = Array.prototype.slice.call( bloc.querySelectorAll( '.snudi-carte__liste li' ) );
			var aucun = bloc.querySelector( '.snudi-carte__aucun' );
			var champ = recherche.querySelector( 'input' );
			var tous = recherche.querySelector( '.snudi-carte__tous' );
			var filtre = function ( choisi ) {
				var mots = sansAccents( champ.value ).split( /[\s-]+/ ).filter( Boolean );
				var trouves = 0;
				lignes.forEach( function ( li ) {
					var parties = sansAccents( li.dataset.cherche ).split( /[\s-]+/ );
					var ok = mots.every( function ( mot ) {
						return parties.some( function ( p ) {
							return p.indexOf( mot ) === 0;
						} );
					} );
					li.hidden = ! ok;
					trouves += ok ? 1 : 0;
				} );
				aucun.hidden = trouves > 0;
				tous.hidden = ! mots.length;
				bloc.querySelectorAll( '.snudi-carte__dep' ).forEach( function ( e ) {
					e.classList.toggle( 'est-choisi', e.dataset.dep === choisi );
				} );
			};
			recherche.hidden = false;
			champ.addEventListener( 'input', function () {
				filtre();
			} );
			tous.addEventListener( 'click', function () {
				var liste = bloc.querySelector( '.snudi-carte__liste' );
				champ.value = '';
				filtre();
				// Le bouton disparaît : le clavier reprend au début de la liste.
				liste.tabIndex = -1;
				liste.focus( { preventScroll: true } );
			} );

			// Département sans site : la liste se réduit à lui et montre ses coordonnées.
			// Intercepté avant les scripts de défilement des thèmes, qui ne connaissent pas les liens SVG.
			if ( plan ) {
				plan.addEventListener( 'click', function ( evenement ) {
					var a = evenement.target.closest( 'a[href^="#"]' );
					var li = a && document.getElementById( a.getAttribute( 'href' ).slice( 1 ) );
					if ( ! li ) {
						return;
					}
					evenement.preventDefault();
					evenement.stopPropagation();
					champ.value = li.dataset.cherche;
					filtre( a.dataset.dep );
					vise( null );
					immobile = { x: evenement.clientX, y: evenement.clientY };
					li.scrollIntoView( {
						block: 'nearest',
						behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth',
					} );
				}, true );
			}
		}
	}

	function installeTout() {
		document.querySelectorAll( '.snudi-carte' ).forEach( installe );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', installeTout );
	} else {
		installeTout();
	}
} )();
