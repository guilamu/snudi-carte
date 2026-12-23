<?php
/**
 * Lecture de la liste des syndicats auprès d'OGAC et copie locale.
 *
 * Le site interroge OGAC de serveur à serveur, deux fois par jour. La dernière liste reçue est
 * gardée : si OGAC ne répond pas, la carte continue de s'afficher.
 */

defined( 'ABSPATH' ) || exit;

final class Snudi_Carte_Donnees {

	const TACHE   = 'snudi_carte_actualiser';
	const DONNEES = 'snudi_carte_donnees'; // Liste reçue, coordonnées nationales, date de réception.
	const ACCES   = 'snudi_carte_acces';   // Clé du site, dernière erreur.
	const DEFI    = 'snudi_carte_defi';    // Défi en attente, pendant une demande de clé.

	/**
	 * Numéros de téléphone : OGAC les envoie, mais ils ne sont ni gardés ni affichés.
	 * Passer à true pour les réactiver ; ils reviennent à la mise à jour suivante de la liste.
	 */
	const TELEPHONES = false;

	/**
	 * Domaines perdus par un syndicat et repris par d'autres : jamais affichés, même si OGAC les
	 * envoie encore. snudifo38.com : site de paris, constaté le 23/12/2026.
	 */
	const DOMAINES_ECARTES = array( 'snudifo38.com' );

	public static function demarre() {
		add_action( 'plugins_loaded', array( __CLASS__, 'repond_verification' ), 1 );
		add_action( self::TACHE, array( __CLASS__, 'actualise' ) );
		// À chaque chargement : l'activation sur un réseau de sites ne passe que par le site principal.
		add_action( 'init', array( __CLASS__, 'planifie' ) );
		add_action( 'admin_init', array( __CLASS__, 'recontrole' ) );
	}

	public static function planifie() {
		if ( ! wp_next_scheduled( self::TACHE ) ) {
			wp_schedule_event( time(), 'twicedaily', self::TACHE );
		}
	}

	public static function deplanifie() {
		wp_clear_scheduled_hook( self::TACHE );
	}

	/** Domaine du site, sans www. */
	public static function domaine() {
		return self::domaine_de( home_url() );
	}

	public static function domaine_de( $url ) {
		$hote = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return preg_replace( '~^www\.~', '', $hote );
	}

	/**
	 * OGAC rappelle le site avant de lui donner sa clé : réponse à ce rappel.
	 *
	 * Ne répond que si le site vient lui-même de faire une demande.
	 */
	public static function repond_verification() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- appel d'OGAC, vérifié par le défi.
		$hasard = isset( $_GET['snudi_carte_verif'] ) ? wp_unslash( $_GET['snudi_carte_verif'] ) : '';
		if ( ! is_string( $hasard ) || ! preg_match( '~^[a-f0-9]{32}$~', $hasard ) ) {
			return;
		}
		$defi = get_transient( self::DEFI );
		if ( ! $defi ) {
			return;
		}
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo hash_hmac( 'sha256', $hasard, $defi ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hexadécimal.
		exit;
	}

	/**
	 * Dernière liste reçue : 'syndicats' (tableau), 'national' (coordonnées du SNUDI-FO national)
	 * et 'recu' (horodatage, 0 si aucune).
	 */
	public static function lis() {
		$d    = get_option( self::DONNEES );
		$vide = array(
			'syndicats' => array(),
			'national'  => array(
				'nom'  => 'SNUDI-FO national',
				'site' => 'https://fo-snudi.fr/',
			),
			'recu'      => 0,
		);
		if ( ! is_array( $d ) || empty( $d['syndicats'] ) ) {
			return $vide;
		}
		$d['national'] = array_merge( $vide['national'], array_filter( isset( $d['national'] ) ? $d['national'] : array() ) );
		return $d;
	}

	/** Clé et dernière erreur : 'domaine', 'cle', 'manuelle', 'erreur'. */
	public static function acces() {
		return wp_parse_args(
			get_option( self::ACCES, array() ),
			array(
				'domaine'  => '',
				'cle'      => '',
				'manuelle' => false,
				'erreur'   => '',
			)
		);
	}

	private static function garde_acces( $modifs ) {
		update_option( self::ACCES, array_merge( self::acces(), $modifs ), false );
	}

	/** Enregistre une clé donnée à la main (chaîne vide : retour à la demande automatique). */
	public static function pose_cle( $cle ) {
		self::garde_acces(
			array(
				'domaine'  => self::domaine(),
				'cle'      => $cle,
				'manuelle' => '' !== $cle,
			)
		);
	}

	/**
	 * Va chercher la liste.
	 *
	 * @return true|WP_Error
	 */
	public static function actualise() {
		$recu = self::telecharge();
		if ( is_wp_error( $recu ) ) {
			self::garde_acces( array( 'erreur' => $recu->get_error_message() ) );
			return $recu;
		}

		self::garde_liste( $recu, time() );
		self::garde_acces( array( 'erreur' => '' ) );
		return true;
	}

	private static function garde_liste( $liste, $recu ) {
		$avant = self::lis();
		update_option(
			self::DONNEES,
			array(
				'syndicats' => $liste['syndicats'],
				'national'  => $liste['national'],
				'recu'      => $recu,
				'version'   => SNUDI_CARTE_VERSION,
			),
			false
		);
		$apres = self::lis();
		if ( $avant['syndicats'] !== $apres['syndicats'] || $avant['national'] !== $apres['national'] ) {
			self::vide_cache_pages();
		}
	}

	/**
	 * Extension mise à jour : la liste enregistrée par l'ancienne version repasse par les contrôles
	 * de la nouvelle, sans attendre la prochaine lecture d'OGAC.
	 */
	public static function recontrole() {
		$d = get_option( self::DONNEES );
		if ( ! is_array( $d ) || empty( $d['syndicats'] ) || ( isset( $d['version'] ) && SNUDI_CARTE_VERSION === $d['version'] ) ) {
			return;
		}
		self::garde_liste(
			array(
				'syndicats' => self::nettoie( $d['syndicats'] ),
				'national'  => self::nettoie_fiche( isset( $d['national'] ) ? $d['national'] : null ),
			),
			isset( $d['recu'] ) ? (int) $d['recu'] : 0
		);
	}

	/** @return array|WP_Error 'syndicats' et 'national'. */
	private static function telecharge() {
		$acces = self::acces();
		$cle   = $acces['cle'];

		// Site copié ou changé de domaine : l'ancienne clé ne vaut plus rien.
		if ( '' === $cle || self::domaine() !== $acces['domaine'] ) {
			$cle = self::demande_cle();
			if ( is_wp_error( $cle ) ) {
				return $cle;
			}
		}

		$reponse = self::demande_liste( $cle );

		// Secret changé côté OGAC : une nouvelle demande, une seule.
		if ( is_wp_error( $reponse ) && 'cle' === $reponse->get_error_code() && ! self::acces()['manuelle'] ) {
			$cle = self::demande_cle();
			if ( is_wp_error( $cle ) ) {
				return $cle;
			}
			$reponse = self::demande_liste( $cle );
		}
		if ( is_wp_error( $reponse ) ) {
			return $reponse;
		}

		$liste = self::nettoie( isset( $reponse['syndicats'] ) ? $reponse['syndicats'] : null );
		if ( ! $liste ) {
			return new WP_Error( 'vide', __( 'OGAC a envoyé une liste vide : la liste précédente est gardée.', 'snudi-carte' ) );
		}
		return array(
			'syndicats' => $liste,
			'national'  => self::nettoie_fiche( isset( $reponse['national'] ) ? $reponse['national'] : null ),
		);
	}

	private static function demande_liste( $cle ) {
		return self::lis_reponse(
			wp_remote_get(
				add_query_arg( 'site', rawurlencode( self::domaine() ), SNUDI_CARTE_API . '/syndicats' ),
				array(
					'timeout' => 15,
					'headers' => array(
						'Accept'      => 'application/json',
						'X-Snudi-Cle' => $cle,
					),
				)
			)
		);
	}

	/** @return string|WP_Error Clé du site. */
	private static function demande_cle() {
		$defi = bin2hex( random_bytes( 16 ) );
		set_transient( self::DEFI, $defi, 2 * MINUTE_IN_SECONDS );

		$reponse = self::lis_reponse(
			wp_remote_post(
				SNUDI_CARTE_API . '/cle',
				array(
					'timeout' => 30, // OGAC rappelle le site pendant cette demande.
					'headers' => array( 'Accept' => 'application/json' ),
					'body'    => array(
						'site' => home_url( '/' ),
						'defi' => $defi,
					),
				)
			)
		);

		delete_transient( self::DEFI );

		if ( is_wp_error( $reponse ) ) {
			return $reponse;
		}
		if ( empty( $reponse['cle'] ) || ! is_string( $reponse['cle'] ) ) {
			return new WP_Error( 'reponse', __( 'Réponse d’OGAC incomprise.', 'snudi-carte' ) );
		}

		$cle = sanitize_text_field( $reponse['cle'] );
		self::garde_acces(
			array(
				'domaine'  => self::domaine(),
				'cle'      => $cle,
				'manuelle' => false,
			)
		);
		return $cle;
	}

	/** @return array|WP_Error */
	private static function lis_reponse( $reponse ) {
		if ( is_wp_error( $reponse ) ) {
			return new WP_Error( 'reseau', sprintf( /* translators: %s: erreur réseau. */ __( 'OGAC injoignable : %s', 'snudi-carte' ), $reponse->get_error_message() ) );
		}
		$code = wp_remote_retrieve_response_code( $reponse );
		$json = json_decode( wp_remote_retrieve_body( $reponse ), true );
		if ( 200 === $code && is_array( $json ) ) {
			return $json;
		}
		$message = is_array( $json ) && isset( $json['message'] ) && is_string( $json['message'] )
			? sanitize_text_field( $json['message'] )
			: __( 'réponse inattendue', 'snudi-carte' );
		$erreur  = is_array( $json ) && isset( $json['erreur'] ) && is_string( $json['erreur'] ) ? $json['erreur'] : 'reponse';
		return new WP_Error( $erreur, sprintf( /* translators: 1: code HTTP, 2: message d'OGAC. */ __( 'OGAC (%1$d) : %2$s', 'snudi-carte' ), $code, $message ) );
	}

	private static function nettoie( $brut ) {
		$liste = array();
		foreach ( is_array( $brut ) ? $brut : array() as $s ) {
			$code = is_array( $s ) && isset( $s['departement'] ) && is_scalar( $s['departement'] ) ? (string) $s['departement'] : '';
			if ( preg_match( '~^(?:\d{2,3}|2A|2B)$~', $code ) ) {
				$fiche = self::nettoie_fiche( $s );
				// Nom saisi librement dans OGAC (parfois celui d'une personne) : jamais gardé, voir l'affichage.
				unset( $fiche['nom'] );
				$liste[] = array( 'departement' => $code ) + $fiche;
			}
		}
		return $liste;
	}

	/** Ne garde que ce qui est attendu, dans la forme attendue. */
	private static function nettoie_fiche( $s ) {
		$s      = array_map( 'strval', array_filter( is_array( $s ) ? $s : array(), 'is_scalar' ) );
		$propre = array();
		$champs = array( 'departement_nom', 'nom', 'adresse' );
		if ( self::TELEPHONES ) {
			array_push( $champs, 'tel', 'mobile' );
		}
		if ( isset( $s['adresse'] ) ) {
			// Adresse saisie sur plusieurs lignes ; code postal seul, sans rue ni ville : inutile.
			$s['adresse'] = preg_replace( '~[\s,]*[\r\n][\s,]*~', ', ', trim( $s['adresse'] ) );
			if ( preg_match( '~^[\d\s]*$~', $s['adresse'] ) ) {
				unset( $s['adresse'] );
			}
		}
		foreach ( $champs as $champ ) {
			if ( ! empty( $s[ $champ ] ) ) {
				$propre[ $champ ] = sanitize_text_field( $s[ $champ ] );
			}
		}
		if ( ! empty( $s['mail'] ) && is_email( $s['mail'] ) ) {
			$propre['mail'] = sanitize_email( $s['mail'] );
		}
		$propre['site'] = empty( $s['site'] ) ? '' : esc_url_raw( $s['site'], array( 'http', 'https' ) );
		// Domaine écarté, ou adresse mail saisie à la place du site (« https://nom@domaine.fr »).
		if ( in_array( self::domaine_de( $propre['site'] ), self::DOMAINES_ECARTES, true ) || wp_parse_url( $propre['site'], PHP_URL_USER ) ) {
			$propre['site'] = '';
		}
		return $propre;
	}

	/** La liste a changé : les pages qui l'affichent sont à refaire dans les caches. */
	private static function vide_cache_pages() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND ( post_content LIKE %s OR post_content LIKE %s ) LIMIT 50",
				'%' . $wpdb->esc_like( '[snudi_carte' ) . '%',
				'%' . $wpdb->esc_like( 'wp:snudi/carte' ) . '%'
			)
		);
		foreach ( $ids as $id ) {
			$id = (int) $id;
			clean_post_cache( $id ); // Suivi par WP Super Cache et WP Rocket.
			do_action( 'litespeed_purge_post', $id );
			do_action( 'wpfc_clear_post_cache_by_id', false, $id ); // WP Fastest Cache.
			do_action( 'cache_enabler_clear_page_cache_by_post', $id );
			if ( function_exists( 'w3tc_flush_post' ) ) {
				w3tc_flush_post( $id );
			}
		}
	}
}
