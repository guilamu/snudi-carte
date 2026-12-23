# Snudi Carte

[![Latest Release](https://img.shields.io/github/v/release/guilamu/snudi-carte?color=blue)](https://github.com/guilamu/snudi-carte/releases) [![License: AGPL-3.0](https://img.shields.io/badge/license-AGPL--3.0-green.svg)](LICENSE) [![WordPress: 5.8+](https://img.shields.io/badge/WordPress-5.8%2B-blue.svg)](https://wordpress.org) [![PHP: 7.4+](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://php.net)

Carte, sites et coordonnées des SNUDI-FO départementaux, toujours à jour grâce aux fiches des syndicats dans OGAC.

![Carte des SNUDI-FO](https://github.com/guilamu/snudi-carte/blob/main/screenshot.jpg)

## Afficher la carte des départements

- Cliquer sur un département pour ouvrir le site de son syndicat ou, s'il n'en a pas, afficher ses coordonnées
- Lire Paris et la petite couronne dans un encart agrandi, l'outre-mer dans des cases numérotées
- Présenter tous les départements de la même façon, avec ou sans site ; seul celui qu'on survole prend la couleur
- Afficher la carte et la liste, la carte seule ou la liste seule, avec le bloc **Snudi Carte** ou le code court `[snudi_carte]`

## Trouver un syndicat

- Chercher un département par son nom ou son numéro, avec ou sans accents
- Revenir à la liste entière d'un clic sur **Tous les départements**
- Repérer dans la liste le syndicat du site, reconnu tout seul et marqué « (ce site) »
- Lire l'adresse postale et l'adresse mail de chaque syndicat
- Donner les coordonnées du SNUDI-FO national pour les départements sans coordonnées
- Ouvrir le site du SNUDI-FO national par un lien placé sous la carte

## Rester à jour sans rien faire

- Lire la liste dans OGAC deux fois par jour, de serveur à serveur
- Garder la dernière liste reçue : la carte reste affichée si OGAC ne répond pas
- Voir la date de la dernière liste et lancer une mise à jour dans **Réglages → Snudi Carte**

## Fonctionnalités clés

- **Multilingue :** Fonctionne avec du contenu dans n'importe quelle langue
- **Prêt pour la traduction :** Toutes les chaînes sont internationalisées ; textes d'origine en français
- **Sécurisé :** Clé propre à chaque site, donnée par OGAC après vérification du domaine ; données reçues filtrées et échappées ; réglages réservés aux administrateurs
- **Mises à jour GitHub :** Mises à jour automatiques depuis les releases GitHub
- **Respectueux des données :** Rien sur les adhérents ni les contacts d'OGAC ; pour les visiteurs, aucun appel à un service extérieur, aucun cookie
- **Accessible :** Liste lisible par les lecteurs d'écran, navigation au clavier, affichage adapté aux téléphones

## Prérequis

- Site d'un SNUDI-FO dont le nom de domaine contient « snudi »
- WordPress 5.8 ou supérieur
- PHP 7.4 ou supérieur

## Installation

1. Téléchargez `snudi-carte.zip` depuis [GitHub Releases](https://github.com/guilamu/snudi-carte/releases)
2. Dans WordPress, ouvrez **Extensions → Ajouter**, puis téléversez l'archive
3. Activez **Snudi Carte** dans le menu **Extensions**
4. Vérifiez dans **Réglages → Snudi Carte** que la liste est bien reçue
5. Ajoutez le bloc **Snudi Carte** ou le code court `[snudi_carte]` dans une page

## FAQ

### Comment afficher seulement la carte, ou seulement la liste ?

Avec l'option `vue` du code court, ou le réglage **Contenu** du bloc :

```
[snudi_carte vue="carte"]
[snudi_carte vue="liste"]
```

### Peut-on changer la couleur ?

Oui, celle du département survolé, des numéros et des liens. La couleur par défaut est le rouge FO, `#ce000c`. Pour en choisir une autre :

```
[snudi_carte couleur="#1f4e79"]
```

### Quelles informations sont affichées ?

Celles de la fiche du syndicat départemental dans OGAC : adresse postale, adresse mail et site. Les numéros de téléphone ne sont ni gardés ni affichés. Aucune information sur les adhérents ni sur les contacts.

### Un site ou une coordonnée n'est plus à jour. Que faire ?

La correction se fait dans OGAC, menu **Syndicats**, fiche du département (champ « Website » pour le site). Tous les sites la reçoivent dans les douze heures, ou tout de suite avec **Réglages → Snudi Carte → Mettre à jour maintenant**.

### La page de réglages indique « Dernière mise à jour en échec ». Pourquoi ?

La raison est écrite à la suite. Le cas le plus courant est un pare-feu qui empêche OGAC de vérifier le site : le support OGAC peut alors fournir une clé à coller dans **Réglages → Snudi Carte → Clé manuelle**.

### L'extension fonctionne-t-elle sur un site dont le domaine ne contient pas « snudi » ?

Non, sauf autorisation donnée côté OGAC. Le lien vers ce site figure quand même sur la carte des autres.

## Structure du projet

```
.
├── snudi-carte.php                       # Fichier principal du plugin
├── uninstall.php                         # Nettoyage lors de la désinstallation
├── README.md
├── assets
│   ├── bloc.js                           # Bloc de l'éditeur
│   ├── carte.css                         # Styles de la carte et de la liste
│   └── carte.js                          # Survol, recherche, choix sur la carte
├── data
│   └── carte.php                         # Tracés des départements
├── includes
│   ├── class-github-updater.php          # Mises à jour depuis GitHub
│   ├── class-snudi-carte-affichage.php   # Bloc, code court, carte et liste
│   ├── class-snudi-carte-donnees.php     # Lecture de la liste dans OGAC, copie locale
│   ├── class-snudi-carte-reglages.php    # Page de réglages
│   └── Parsedown.php                     # Lecture du README pour la fenêtre de détails
└── languages
    └── snudi-carte.pot                   # Modèle de traduction
```

## Changelog

### 1.0.4 - 2026-12-23
- **Amélioré :** Tous les départements de la même couleur claire, avec ou sans site ; rouge au survol
- **Amélioré :** Clic sur un département sans site : la liste n'affiche plus que lui, avec ses coordonnées
- **Nouveau :** Bouton « Tous les départements » pour revenir à la liste entière

### 1.0.3 - 2026-12-23
- **Amélioré :** Paris et petite couronne sans cadre, outre-mer à l'écart de la métropole
- **Amélioré :** Liste déjà enregistrée contrôlée dès la mise à jour de l'extension

### 1.0.2 - 2026-12-23
- **Amélioré :** Syndicat toujours nommé « Snudi FO » suivi du département, une seule fois par entrée
- **Corrigé :** Adresse mail saisie à la place du site dans OGAC, qui donnait un mauvais lien
- **Sécurité :** Domaines abandonnés par un syndicat et repris par d'autres jamais affichés

### 1.0.1 - 2026-12-23
- **Nouveau :** Lien vers le site du SNUDI-FO national, sous la carte ou au-dessus de la liste
- **Amélioré :** Adresses saisies sur plusieurs lignes dans OGAC, code postal seul masqué

### 1.0.0 - 2026-12-23
- Version initiale
- **Nouveau :** Carte et liste des SNUDI-FO départementaux, par bloc ou code court
- **Nouveau :** Liste lue dans OGAC deux fois par jour, avec une clé propre à chaque site
- **Nouveau :** Coordonnées du SNUDI-FO national pour les départements sans coordonnées

## Sécurité

Si vous découvrez une faille de sécurité dans ce plugin, signalez-la de façon responsable par les [avis de sécurité GitHub](https://github.com/guilamu/snudi-carte/security/advisories/new). N'ouvrez pas d'issue publique pour un problème de sécurité.

## Contribuer

Les contributions sont les bienvenues ! N'hésitez pas à ouvrir une issue ou une pull request sur [GitHub](https://github.com/guilamu/snudi-carte).

Pour les traductions, le plugin utilise l'internationalisation de WordPress : partez du modèle `languages/snudi-carte.pot` et générez les fichiers `.mo` avec les commandes `wp i18n` de WP-CLI.

## Licence

Ce projet est sous licence GNU Affero General Public License v3.0 (AGPL-3.0) — voir le fichier [LICENSE](LICENSE) pour plus de détails.

---

Made with love for the WordPress community
