# Madly Factory

Site de location de photobooth en bois, fait main dans le Jura, pour le Doubs et la Haute-Saône. WordPress et Elementor, avec un thème enfant et une extension écrits pour le projet.

## Contenu du dépôt

- `wp-content/themes/madly-theme/` : thème enfant de Hello Elementor (charte, mise en page, en-tête, pied de page)
- `wp-content/plugins/madly-contenu/` : formules, options, questions, zones et demandes de devis, modifiables depuis l'administration, et leurs codes courts
- `wp-content/mu-plugins/madly-socle.php` : sécurité, performances et réglages de référencement
- `config/` : règles Apache à reprendre sur l'hébergement
- `scripts/` : installation locale, synchronisation, contrôle du référencement, aperçu statique
- `tests/` : tests PHP sans dépendance

WordPress, les extensions tierces (Elementor, Two Factor, The SEO Framework), les médias et le fichier `.env` ne sont pas dans le dépôt.

## Installation locale

Prérequis : Windows, XAMPP (PHP 8.2 ou plus) avec Apache et MySQL démarrés.

```powershell
.\scripts\installer-local.ps1
```

Le script installe WordPress dans `C:\xampp\htdocs\madly-factory`, les extensions nécessaires, puis écrit les identifiants de test dans `.env`.

Après une modification du thème ou de l'extension :

```powershell
.\scripts\synchroniser.ps1
```

Contenu de départ (formules, options, questions, coordonnées), avec WP-CLI :

```powershell
wp eval-file scripts/donnees-exemple.php
```

L'accueil se construit avec `scripts\creer-accueil.ps1`, qui importe d'abord les photos dans la médiathèque. Elles ne sont pas dans le dépôt : le script les lit dans un dossier `maquettes\photos` placé à côté du projet, ou dans le dossier donné en paramètre.

## Tests et contrôles

```powershell
php tests/format.php
php scripts/controle-seo.php http://localhost/madly-factory/
```

Le contrôle de référencement se relance sur le site en ligne en lui donnant son adresse.

## Aperçu statique

Le dossier `docs/` contient une copie figée de l'accueil, sans PHP, publiée avec GitHub Pages à l'adresse https://flaviencantinotti.github.io/madlyfactory/ pour la relecture. Elle est marquée « ne pas indexer » et le formulaire de devis n'y envoie rien.

Pour la régénérer après une modification, avec le site local démarré :

```powershell
php scripts/exporter-apercu.php docs http://localhost/madly-factory https://flaviencantinotti.github.io/madlyfactory
```

## Mise en ligne

- Dans `wp-config.php`, laisser `WP_ENVIRONMENT_TYPE` à `production`. La valeur `staging` autorise l'affichage du site dans un cadre et ne doit servir que pour une préproduction.
- Décocher « Demander aux moteurs de recherche de ne pas indexer ce site » dans Réglages, Lecture.
- Activer HTTPS, configurer l'envoi des e-mails, puis reprendre les règles de `config/`.
- Remplacer les photos d'illustration par celles de la borne et renseigner les coordonnées dans « Mes informations ».

## Crédits

- Polices Cormorant Garamond et Jost, licence SIL Open Font License, hébergées dans le thème.
- Contours des départements : IGN, Admin Express, Licence Ouverte.
