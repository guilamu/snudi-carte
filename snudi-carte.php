<?php
/**
 * Plugin Name: Snudi Carte
 * Plugin URI: https://github.com/guilamu/snudi-carte
 * Description: Carte et liste des sites des SNUDI-FO départementaux, toujours à jour grâce aux fiches des syndicats dans OGAC. Bloc « Snudi Carte » ou code court [snudi_carte].
 * Version: 1.0.3
 * Author: Guilamu
 * Author URI: https://github.com/guilamu
 * Text Domain: snudi-carte
 * Domain Path: /languages
 * Update URI: https://github.com/guilamu/snudi-carte/
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: AGPL-3.0
 * License URI: https://www.gnu.org/licenses/agpl-3.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'SNUDI_CARTE_VERSION', '1.0.3' );
define( 'SNUDI_CARTE_FICHIER', __FILE__ );
define( 'SNUDI_CARTE_BASENAME', plugin_basename( __FILE__ ) );
define( 'SNUDI_CARTE_DOSSIER', plugin_dir_path( __FILE__ ) );

// Adresse de l'API ; à définir dans wp-config.php seulement pour des essais.
if ( ! defined( 'SNUDI_CARTE_API' ) ) {
	define( 'SNUDI_CARTE_API', 'https://snudi.fr/index.php/api' );
}

require_once SNUDI_CARTE_DOSSIER . 'includes/class-github-updater.php';
require_once SNUDI_CARTE_DOSSIER . 'includes/class-snudi-carte-donnees.php';
require_once SNUDI_CARTE_DOSSIER . 'includes/class-snudi-carte-affichage.php';

Snudi_Carte_Donnees::demarre();
Snudi_Carte_Affichage::demarre();

if ( is_admin() ) {
	require_once SNUDI_CARTE_DOSSIER . 'includes/class-snudi-carte-reglages.php';
	Snudi_Carte_Reglages::demarre();
}

register_activation_hook( __FILE__, array( 'Snudi_Carte_Donnees', 'planifie' ) );
register_deactivation_hook( __FILE__, array( 'Snudi_Carte_Donnees', 'deplanifie' ) );

/**
 * Traductions livrées avec l'extension, s'il y en a : les textes d'origine sont en français.
 *
 * Chemin complet, pour qu'un fichier périmé de wp-content/languages/plugins ne passe pas devant.
 */
function snudi_carte_charge_traductions() {
	$fichier = SNUDI_CARTE_DOSSIER . 'languages/snudi-carte-' . determine_locale() . '.mo';
	if ( file_exists( $fichier ) ) {
		unload_textdomain( 'snudi-carte' );
		load_textdomain( 'snudi-carte', $fichier );
	}
}
add_action( 'init', 'snudi_carte_charge_traductions', 1, 0 );

/** Déclaration auprès de Guilamu Bug Reporter. */
function snudi_carte_declare_bug_reporter() {
	if ( class_exists( 'Guilamu_Bug_Reporter' ) ) {
		Guilamu_Bug_Reporter::register(
			array(
				'slug'        => 'snudi-carte',
				'name'        => 'Snudi Carte',
				'version'     => SNUDI_CARTE_VERSION,
				'github_repo' => 'guilamu/snudi-carte',
			)
		);
	}
}
add_action( 'plugins_loaded', 'snudi_carte_declare_bug_reporter', 20 );

/** Liens « Afficher les détails » et « Signaler un bug » dans la liste des extensions. */
function snudi_carte_liens_extension( $liens, $fichier ) {
	if ( SNUDI_CARTE_BASENAME !== $fichier ) {
		return $liens;
	}

	// WordPress ajoute lui-même ce lien dès qu'il a interrogé GitHub.
	if ( ! preg_grep( '~open-plugin-details-modal~', $liens ) ) {
		$liens[] = sprintf(
			'<a href="%s" class="thickbox open-plugin-details-modal" aria-label="%s" data-title="%s">%s</a>',
			esc_url(
				self_admin_url(
					'plugin-install.php?tab=plugin-information&plugin=snudi-carte'
					. '&TB_iframe=true&width=772&height=926'
				)
			),
			esc_attr__( 'Plus d’informations sur Snudi Carte', 'snudi-carte' ),
			'Snudi Carte',
			esc_html__( 'Afficher les détails', 'snudi-carte' )
		);
	}

	if ( class_exists( 'Guilamu_Bug_Reporter' ) ) {
		$liens[] = sprintf(
			'<a href="#" class="guilamu-bug-report-btn" data-plugin-slug="snudi-carte" data-plugin-name="Snudi Carte">%s</a>',
			esc_html__( '🐛 Signaler un bug', 'snudi-carte' )
		);
	} else {
		$liens[] = '<a href="https://github.com/guilamu/guilamu-bug-reporter/releases" target="_blank" rel="noopener">'
			. esc_html__( '🐛 Signaler un bug (installer Bug Reporter)', 'snudi-carte' )
			. '</a>';
	}

	return $liens;
}
add_filter( 'plugin_row_meta', 'snudi_carte_liens_extension', 10, 2 );
