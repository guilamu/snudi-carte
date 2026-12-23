<?php
/** Suppression de l'extension : retire la copie locale de la liste et la clé du site. */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

function snudi_carte_nettoie_site() {
	delete_option( 'snudi_carte_donnees' );
	delete_option( 'snudi_carte_acces' );
	delete_transient( 'snudi_carte_defi' );
	delete_transient( 'snudi_carte_github_release' );
	delete_transient( 'snudi_carte_github_releases' );
	wp_clear_scheduled_hook( 'snudi_carte_actualiser' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $snudi_carte_site ) {
		switch_to_blog( $snudi_carte_site );
		snudi_carte_nettoie_site();
		restore_current_blog();
	}
} else {
	snudi_carte_nettoie_site();
}
