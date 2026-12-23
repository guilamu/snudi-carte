/* Bloc « Snudi Carte » : réglages dans l'éditeur, rendu fait par PHP. */
( function ( wp, donnees ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var options = {
		apiVersion: 3,
		title: 'Snudi Carte',
		description: __( 'Carte et liste des sites des SNUDI-FO départementaux, tenues à jour d’après OGAC.', 'snudi-carte' ),
		category: 'widgets',
		keywords: [ 'snudi', 'carte', 'départements' ],
		attributes: {
			vue: { type: 'string', default: 'tout' },
			couleur: { type: 'string', default: '' },
		},
		supports: { html: false },
		edit: function ( props ) {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Affichage', 'snudi-carte' ) },
						el( wp.components.SelectControl, {
							label: __( 'Contenu', 'snudi-carte' ),
							value: props.attributes.vue,
							options: [
								{ label: __( 'Carte et liste', 'snudi-carte' ), value: 'tout' },
								{ label: __( 'Carte seule', 'snudi-carte' ), value: 'carte' },
								{ label: __( 'Liste seule', 'snudi-carte' ), value: 'liste' },
							],
							onChange: function ( vue ) {
								props.setAttributes( { vue: vue } );
							},
						} ),
						el( wp.components.TextControl, {
							label: __( 'Couleur', 'snudi-carte' ),
							help: wp.i18n.sprintf( /* translators: %s: couleur par défaut. */ __( 'Code hexadécimal. Vide : rouge FO, %s', 'snudi-carte' ), donnees.couleur ),
							value: props.attributes.couleur,
							onChange: function ( couleur ) {
								props.setAttributes( { couleur: couleur } );
							},
						} )
					)
				),
				el( wp.components.Disabled, null, el( wp.serverSideRender, { block: 'snudi/carte', attributes: props.attributes } ) )
			);
		},
		save: function () {
			return null;
		},
	};

	if ( donnees.icone ) {
		options.icon = el( 'span', { dangerouslySetInnerHTML: { __html: donnees.icone } } );
	}

	wp.blocks.registerBlockType( 'snudi/carte', options );
} )( window.wp, window.snudiCarteBloc );
