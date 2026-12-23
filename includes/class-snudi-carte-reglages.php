<?php
/**
 * Réglages › Snudi Carte : état de la liaison avec OGAC, mise à jour immédiate, clé manuelle.
 */

defined( 'ABSPATH' ) || exit;

final class Snudi_Carte_Reglages {

	const PAGE = 'snudi-carte';

	public static function demarre() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_snudi_carte', array( __CLASS__, 'traite' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SNUDI_CARTE_FICHIER ), array( __CLASS__, 'lien' ) );
	}

	public static function adresse() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( 'Snudi Carte', 'Snudi Carte', 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function lien( $liens ) {
		array_unshift( $liens, '<a href="' . esc_url( self::adresse() ) . '">' . esc_html__( 'Réglages', 'snudi-carte' ) . '</a>' );
		return $liens;
	}

	/** Boutons de la page. */
	public static function traite() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'snudi-carte' ), 403 );
		}
		check_admin_referer( 'snudi_carte' );

		if ( isset( $_POST['cle'] ) ) {
			$cle = strtolower( trim( sanitize_text_field( wp_unslash( $_POST['cle'] ) ) ) );
			if ( '' !== $cle && ! preg_match( '~^[a-f0-9]{64}$~', $cle ) ) {
				self::retour( 'cle' );
			}
			Snudi_Carte_Donnees::pose_cle( $cle );
		}

		// La tâche planifiée a pu être perdue (site migré, extension copiée à la main).
		Snudi_Carte_Donnees::planifie();
		self::retour( is_wp_error( Snudi_Carte_Donnees::actualise() ) ? 'echec' : 'ok' );
	}

	private static function retour( $resultat ) {
		wp_safe_redirect( add_query_arg( 'resultat', $resultat, self::adresse() ) );
		exit;
	}

	private static function date( $horodatage ) {
		return wp_date( __( 'j F Y à H \h i', 'snudi-carte' ), $horodatage );
	}

	public static function page() {
		$donnees = Snudi_Carte_Donnees::lis();
		$acces   = Snudi_Carte_Donnees::acces();
		$avec    = count( array_unique( wp_list_pluck( wp_list_filter( $donnees['syndicats'], array( 'site' => '' ), 'NOT' ), 'departement' ) ) );
		$prochain = wp_next_scheduled( Snudi_Carte_Donnees::TACHE );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$resultat = isset( $_GET['resultat'] ) ? sanitize_key( $_GET['resultat'] ) : '';
		?>
		<div class="wrap">
			<h1>Snudi Carte</h1>

			<?php if ( 'ok' === $resultat ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Liste mise à jour.', 'snudi-carte' ); ?></p></div>
			<?php elseif ( 'cle' === $resultat ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'Clé mal formée : elle compte 64 caractères, chiffres et lettres de a à f.', 'snudi-carte' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $acces['erreur'] ) : ?>
				<div class="notice notice-error"><p>
					<?php esc_html_e( 'Dernière mise à jour en échec.', 'snudi-carte' ); ?>
					<?php echo esc_html( $acces['erreur'] ); ?>
					<?php echo $donnees['recu'] ? esc_html__( 'La liste précédente reste affichée.', 'snudi-carte' ) : ''; ?>
				</p></div>
			<?php endif; ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Liste reçue d’OGAC', 'snudi-carte' ); ?></th>
					<td><?php echo $donnees['recu'] ? esc_html( self::date( $donnees['recu'] ) ) : esc_html__( 'Pas encore reçue', 'snudi-carte' ); ?></td>
				</tr>
				<?php if ( $donnees['recu'] ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Départements avec un site', 'snudi-carte' ); ?></th>
					<td><?php echo (int) $avec; ?></td>
				</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Prochaine mise à jour', 'snudi-carte' ); ?></th>
					<td><?php echo $prochain ? esc_html( self::date( max( $prochain, time() ) ) ) : esc_html__( 'Non planifiée : utiliser le bouton ci-dessous', 'snudi-carte' ); ?></td>
				</tr>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="snudi_carte">
				<?php wp_nonce_field( 'snudi_carte' ); ?>
				<?php submit_button( __( 'Mettre à jour maintenant', 'snudi-carte' ), 'primary', 'submit', false ); ?>
			</form>

			<h2><?php esc_html_e( 'Afficher la carte', 'snudi-carte' ); ?></h2>
			<p><?php esc_html_e( 'Bloc « Snudi Carte » dans l’éditeur, ou un de ces codes courts dans n’importe quelle page :', 'snudi-carte' ); ?></p>
			<table class="widefat striped" style="max-width:44em">
				<tbody>
					<tr><td><code>[snudi_carte]</code></td><td><?php esc_html_e( 'Carte et liste', 'snudi-carte' ); ?></td></tr>
					<tr><td><code>[snudi_carte vue="carte"]</code></td><td><?php esc_html_e( 'Carte seule', 'snudi-carte' ); ?></td></tr>
					<tr><td><code>[snudi_carte vue="liste"]</code></td><td><?php esc_html_e( 'Liste seule', 'snudi-carte' ); ?></td></tr>
					<tr><td><code>[snudi_carte couleur="#1f4e79"]</code></td><td><?php esc_html_e( 'Autre couleur que le rouge FO', 'snudi-carte' ); ?></td></tr>
				</tbody>
			</table>
			<p><?php esc_html_e( 'Un site manque ou a changé d’adresse ? La correction se fait dans OGAC, menu Syndicats, champ « Website » de la fiche du département.', 'snudi-carte' ); ?></p>

			<h2><?php esc_html_e( 'Clé manuelle', 'snudi-carte' ); ?></h2>
			<p><?php
				printf(
					/* translators: %s: domaine du site. */
					esc_html__( 'À remplir seulement si OGAC n’arrive pas à joindre ce site. La clé est fournie par le support OGAC et ne vaut que pour %s.', 'snudi-carte' ),
					'<strong>' . esc_html( Snudi_Carte_Donnees::domaine() ) . '</strong>'
				);
			?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="snudi_carte">
				<?php wp_nonce_field( 'snudi_carte' ); ?>
				<label for="snudi-carte-cle" class="screen-reader-text"><?php esc_html_e( 'Clé', 'snudi-carte' ); ?></label>
				<input type="text" id="snudi-carte-cle" name="cle" class="regular-text code" autocomplete="off" placeholder="<?php echo $acces['manuelle'] ? esc_attr__( 'Clé manuelle en place', 'snudi-carte' ) : ''; ?>">
				<?php submit_button( __( 'Enregistrer la clé', 'snudi-carte' ), 'secondary', 'submit', false ); ?>
				<?php if ( $acces['manuelle'] ) : ?>
					<p class="description"><?php esc_html_e( 'Enregistrer un champ vide pour revenir à la clé automatique.', 'snudi-carte' ); ?></p>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}
}
