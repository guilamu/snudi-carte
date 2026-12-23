<?php
/**
 * Affichage : code court [snudi_carte] et bloc « Snudi Carte ».
 *
 *   [snudi_carte]                    carte et liste
 *   [snudi_carte vue="carte"]        carte seule
 *   [snudi_carte vue="liste"]        liste seule
 *   [snudi_carte couleur="#a30d1d"]  autre couleur pour les départements
 */

defined( 'ABSPATH' ) || exit;

final class Snudi_Carte_Affichage {

	const COULEUR = '#ce000c';

	public static function demarre() {
		add_shortcode( 'snudi_carte', array( __CLASS__, 'code_court' ) );
		add_action( 'init', array( __CLASS__, 'declare_bloc' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'style_en_tete' ) );
	}

	public static function declare_bloc() {
		$base = plugins_url( 'assets/', SNUDI_CARTE_FICHIER );
		wp_register_style( 'snudi-carte', $base . 'carte.css', array(), SNUDI_CARTE_VERSION );
		wp_register_script( 'snudi-carte', $base . 'carte.js', array(), SNUDI_CARTE_VERSION, true );
		wp_register_script(
			'snudi-carte-bloc',
			$base . 'bloc.js',
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
			SNUDI_CARTE_VERSION,
			true
		);
		wp_set_script_translations( 'snudi-carte-bloc', 'snudi-carte', SNUDI_CARTE_DOSSIER . 'languages' );
		wp_localize_script(
			'snudi-carte-bloc',
			'snudiCarteBloc',
			array(
				'icone'   => function_exists( 'wp_get_icon' ) ? wp_get_icon( 'core/map-marker', array( 'size' => 24 ) ) : '',
				'couleur' => self::COULEUR,
			)
		);
		register_block_type(
			'snudi/carte',
			array(
				'api_version'     => 3,
				'editor_script'   => 'snudi-carte-bloc',
				'editor_style'    => 'snudi-carte',
				'render_callback' => array( __CLASS__, 'code_court' ),
				'attributes'      => array(
					'vue'     => array(
						'type'    => 'string',
						'default' => 'tout',
					),
					'couleur' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/** Charge le style dès l'en-tête quand la page contient la carte : elle s'affiche d'un coup. */
	public static function style_en_tete() {
		$page = is_singular() ? get_post() : null;
		if ( $page && ( has_shortcode( $page->post_content, 'snudi_carte' ) || has_block( 'snudi/carte', $page ) ) ) {
			wp_enqueue_style( 'snudi-carte' );
		}
	}

	/** Rendu commun au code court et au bloc. */
	public static function code_court( $attributs ) {
		$a = shortcode_atts(
			array(
				'vue'     => 'tout',
				'couleur' => '',
			),
			(array) $attributs,
			'snudi_carte'
		);

		$donnees = Snudi_Carte_Donnees::lis();
		if ( ! $donnees['syndicats'] ) {
			return current_user_can( 'manage_options' )
				? sprintf(
					'<p>%s <a href="%s">%s</a></p>',
					esc_html__( 'La carte des SNUDI-FO n’a pas encore reçu ses données (message visible des administrateurs seulement).', 'snudi-carte' ),
					esc_url( admin_url( 'options-general.php?page=snudi-carte' ) ),
					esc_html__( 'Voir les réglages', 'snudi-carte' )
				)
				: '';
		}

		wp_enqueue_style( 'snudi-carte' );
		wp_enqueue_script( 'snudi-carte' );

		$fond  = require SNUDI_CARTE_DOSSIER . 'data/carte.php';
		$deps  = self::par_departement( $donnees, $fond['noms'] );
		$vue   = in_array( $a['vue'], array( 'carte', 'liste' ), true ) ? $a['vue'] : 'tout';
		$style = sanitize_hex_color( $a['couleur'] );
		$ancre = 'carte' === $vue ? '' : wp_unique_id( 'snudi-carte-' ) . '-';

		return sprintf(
			'<div class="snudi-carte"%s>%s%s%s</div>',
			$style ? ' style="--snudi-carte-couleur:' . esc_attr( $style ) . '"' : '',
			'liste' === $vue ? '' : self::carte( $deps, $fond, $ancre ),
			self::lien_national( $donnees['national'] ),
			'carte' === $vue ? '' : self::liste( $deps, $ancre )
		);
	}

	/** Sous la carte, ou au-dessus de la liste seule. Rien sur le site national lui-même. */
	private static function lien_national( $n ) {
		if ( Snudi_Carte_Donnees::domaine_de( $n['site'] ) === Snudi_Carte_Donnees::domaine() ) {
			return '';
		}
		return sprintf(
			'<p class="snudi-carte__national"><a href="%s" target="_blank" rel="noopener">%s</a></p>',
			esc_url( $n['site'] ),
			/* translators: %s: nom du syndicat national. */
			esc_html( sprintf( __( 'Site du %s', 'snudi-carte' ), $n['nom'] ) )
		);
	}

	/**
	 * Un élément par département, dans l'ordre des numéros.
	 *
	 * Un département sans site ni moyen de contact reçoit la fiche du SNUDI-FO national.
	 *
	 * @return array code => nom, site (premier site connu), ici, syndicats, contact (fiche à joindre
	 *               quand il n'y a pas de site), national (cette fiche est celle du national)
	 */
	private static function par_departement( $donnees, $noms ) {
		$ici  = Snudi_Carte_Donnees::domaine();
		$deps = array();
		foreach ( $noms as $code => $nom ) {
			$deps[ $code ] = array(
				'nom'       => $nom,
				'site'      => '',
				'ici'       => false,
				'syndicats' => array(),
			);
		}
		foreach ( $donnees['syndicats'] as $s ) {
			$code = $s['departement'];
			// Département absent de la carte (nouveau code…) : il figure au moins dans la liste.
			if ( ! isset( $deps[ $code ] ) ) {
				$deps[ $code ] = array(
					'nom'       => isset( $s['departement_nom'] ) ? $s['departement_nom'] : $code,
					'site'      => '',
					'ici'       => false,
					'syndicats' => array(),
				);
			}
			$deps[ $code ]['syndicats'][] = $s;
			$est_ici = $s['site'] && Snudi_Carte_Donnees::domaine_de( $s['site'] ) === $ici;
			if ( $est_ici || ( $s['site'] && ! $deps[ $code ]['site'] ) ) {
				$deps[ $code ]['site'] = $s['site'];
			}
			if ( $est_ici ) {
				$deps[ $code ]['ici'] = true;
			}
		}
		foreach ( $deps as $code => $d ) {
			$joignables                = array_filter( $d['syndicats'], array( __CLASS__, 'joignable' ) );
			$deps[ $code ]['national'] = ! $d['site'] && ! $joignables;
			$deps[ $code ]['contact']  = $joignables ? reset( $joignables ) : $donnees['national'];
		}
		return $deps;
	}

	private static function joignable( $s ) {
		return ! empty( $s['mail'] ) || ! empty( $s['tel'] ) || ! empty( $s['mobile'] );
	}

	/* ---------- Carte ---------- */

	/** $ancre : début des ancres de la liste, vide si la carte est seule. */
	private static function carte( $deps, $fond, $ancre ) {
		$l = (int) $fond['largeur'];
		$h = (int) $fond['hauteur'];

		$svg = '';
		foreach ( $fond['traces'] as $code => $trace ) {
			$svg .= self::departement_svg(
				(string) $code,
				$deps[ $code ],
				'<path d="' . esc_attr( $trace ) . '"/>',
				isset( $fond['encart'][ $code ] ) ? null : $fond['centres'][ $code ],
				$ancre
			);
		}

		// Paris et petite couronne, agrandis.
		foreach ( $fond['encart'] as $code => $e ) {
			$svg .= self::departement_svg( (string) $code, $deps[ $code ], '<path d="' . esc_attr( $e[0] ) . '"/>', array( $e[1], $e[2] ), $ancre, true );
		}

		// Outre-mer : cases numérotées, sur une ligne en bas à gauche, à l'écart de la métropole.
		$cx = 0;
		$cy = $h - 62;
		foreach ( array( '971', '972', '973', '974', '976' ) as $code ) {
			$svg .= self::departement_svg(
				$code,
				$deps[ $code ],
				sprintf( '<rect x="%d" y="%d" width="70" height="62" rx="4"/>', $cx, $cy ),
				array( $cx + 35, $cy + 31 ),
				$ancre,
				true
			);
			$cx += 78;
		}

		// La liste donne déjà tous les liens : la carte ne les répète pas pour les lecteurs d'écran.
		$acces = $ancre ? 'aria-hidden="true"' : 'role="group" aria-label="' . esc_attr__( 'Carte des SNUDI-FO par département', 'snudi-carte' ) . '"';

		$ici  = (bool) array_filter( wp_list_pluck( $deps, 'ici' ) );
		$sans = false;
		foreach ( $deps as $d ) {
			$sans = $sans || ! $d['site'];
		}

		return sprintf(
			'<div class="snudi-carte__plan"><svg viewBox="-2 -2 %d %d" fill="#d9d9d6" stroke="#fff" %s focusable="false">%s</svg><div class="snudi-carte__bulle" hidden></div></div>',
			$l + 4,
			$h + 4,
			$acces,
			$svg
		) . '<ul class="snudi-carte__legende">'
			. '<li><i class="snudi-carte__pastille"></i>' . esc_html__( 'Site du syndicat départemental', 'snudi-carte' ) . '</li>'
			. ( $ici ? '<li><i class="snudi-carte__pastille snudi-carte__pastille--ici"></i>' . esc_html__( 'Ce site', 'snudi-carte' ) . '</li>' : '' )
			. ( $sans ? '<li><i class="snudi-carte__pastille snudi-carte__pastille--sans"></i>' . ( $ancre ? esc_html__( 'Sans site : contact dans la liste', 'snudi-carte' ) : esc_html__( 'Sans site : lien vers un contact', 'snudi-carte' ) ) . '</li>' : '' )
			. '</ul>';
	}

	private static function departement_svg( $code, $dep, $forme, $centre, $ancre, $agrandi = false ) {
		$classes = 'snudi-carte__dep'
			. ( $dep['site'] ? '' : ' snudi-carte__dep--sans' )
			. ( $dep['ici'] ? ' snudi-carte__dep--ici' : '' )
			. ( $agrandi ? ' snudi-carte__dep--agrandi' : '' );
		$libelle = 'Snudi FO ' . $dep['nom'] . ' (' . $code . ')';

		if ( $centre ) {
			$forme .= sprintf( '<text x="%d" y="%d">%s</text>', $centre[0], $centre[1], esc_html( $code ) );
		}

		$href   = $dep['site'];
		$dehors = ! $dep['ici'];

		if ( ! $href ) {
			$c        = $dep['contact'];
			$mail     = isset( $c['mail'] ) ? $c['mail'] : '';
			$tel      = ! empty( $c['tel'] ) ? $c['tel'] : ( isset( $c['mobile'] ) ? $c['mobile'] : '' );
			$libelle .= ' : ' . ( $dep['national'] ? $c['nom'] . ( $tel ? ', ' . self::telephone( $tel ) : '' ) : ( $mail ? antispambot( $mail ) : self::telephone( $tel ) ) );

			// Vers la ligne de la liste ; à défaut, directement vers le contact.
			$dehors = ! $ancre && $dep['national'];
			if ( $ancre ) {
				$href = '#' . $ancre . $code;
			} elseif ( $dep['national'] ) {
				$href = $c['site'];
			} else {
				$href = $mail ? 'mailto:' . antispambot( $mail ) : 'tel:' . preg_replace( '~[^0-9+]~', '', $tel );
			}
		}

		return sprintf(
			'<a class="%s" data-dep="%s" data-nom="%s" href="%s"%s %s>%s</a>',
			esc_attr( $classes ),
			esc_attr( $code ),
			esc_attr( $libelle ),
			esc_url( $href ),
			$dehors ? ' target="_blank" rel="noopener"' : '',
			$ancre ? 'tabindex="-1"' : 'aria-label="' . esc_attr( $libelle ) . '"',
			$forme
		);
	}

	/* ---------- Liste ---------- */

	private static function liste( $deps, $ancre ) {
		$lignes = '';
		foreach ( $deps as $code => $d ) {
			$details = '';
			foreach ( $d['syndicats'] as $s ) {
				// Deuxième syndicat d'un département, avec un autre site : lien à part.
				$autre    = $s['site'] && $s['site'] !== $d['site'];
				$details .= self::coordonnees( $s, $autre ? Snudi_Carte_Donnees::domaine_de( $s['site'] ) : '' );
			}
			if ( $d['national'] ) {
				$details .= self::coordonnees( $d['contact'], $d['contact']['nom'] );
			}

			$nom = '<span class="snudi-carte__num">' . esc_html( $code ) . '</span> <span class="snudi-carte__nom">' . esc_html( 'Snudi FO ' . $d['nom'] ) . '</span>';
			if ( $d['ici'] ) {
				$nom = '<a href="' . esc_url( $d['site'] ) . '" aria-current="true">' . $nom . '</a> <span class="snudi-carte__ici">' . esc_html__( '(ce site)', 'snudi-carte' ) . '</span>';
			} elseif ( $d['site'] ) {
				$nom = '<a href="' . esc_url( $d['site'] ) . '" target="_blank" rel="noopener">' . $nom . '</a>';
			}
			$lignes .= sprintf(
				'<li id="%s" data-dep="%s" data-cherche="%s">%s%s</li>',
				esc_attr( $ancre . $code ),
				esc_attr( $code ),
				esc_attr( strtolower( remove_accents( $code . ' ' . $d['nom'] ) ) ),
				$nom,
				$details
			);
		}

		return '<div class="snudi-carte__recherche" hidden><label>' . esc_html__( 'Département, nom ou numéro', 'snudi-carte' ) . ' <input type="search" autocomplete="off"></label></div>'
			. '<ul class="snudi-carte__liste">' . $lignes . '</ul>'
			. '<p class="snudi-carte__aucun" role="status" hidden>' . esc_html__( 'Aucun département ne correspond.', 'snudi-carte' ) . '</p>';
	}

	/** Coordonnées d'un syndicat. $lien : texte d'un lien vers son site, en première ligne. */
	private static function coordonnees( $s, $lien ) {
		$lignes = $lien ? array( '<a href="' . esc_url( $s['site'] ) . '" target="_blank" rel="noopener">' . esc_html( $lien ) . '</a>' ) : array();
		foreach ( array( 'adresse', 'tel', 'mobile', 'mail' ) as $champ ) {
			if ( empty( $s[ $champ ] ) ) {
				continue;
			}
			if ( 'mail' === $champ ) {
				$lignes[] = '<a href="' . esc_url( 'mailto:' . antispambot( $s['mail'] ) ) . '">' . antispambot( $s['mail'] ) . '</a>';
			} elseif ( 'adresse' === $champ ) {
				$lignes[] = esc_html( $s['adresse'] );
			} else {
				$lignes[] = '<a href="tel:' . esc_attr( preg_replace( '~[^0-9+]~', '', $s[ $champ ] ) ) . '">' . esc_html( self::telephone( $s[ $champ ] ) ) . '</a>';
			}
		}
		return $lignes ? '<span class="snudi-carte__contact">' . implode( '<br>', array_unique( $lignes ) ) . '</span>' : '';
	}

	/** « 0123456789 » ou « 01.23.45.67.89 » : 01 23 45 67 89. Le reste est laissé tel quel. */
	private static function telephone( $numero ) {
		$chiffres = preg_replace( '~[\s.\-]~', '', $numero );
		return preg_match( '~^0\d{9}$~', $chiffres ) ? implode( ' ', str_split( $chiffres, 2 ) ) : $numero;
	}
}
