# WP Seed Events 0.2.0-beta.12

## Simple participation

Dans le panneau **Organisation de l’événement**, la case **Simple participation** est décochée par défaut. Cochez-la lorsque l’événement est organisé par un tiers et que votre structure y participe. La case décochée correspond à `organized`, y compris pour les événements historiques sans métadonnée. La case cochée enregistre `participating` sur l’événement parent. Les occurrences héritent de ce mode. L’installation ne réécrit pas les anciens événements.

## Filtres disponibles

Les collections acceptent `all` (« Tous »), `organized` (« Organisé par nous ») et `participating` (« Nous participons »). Les collections déjà configurées gardent le défaut `all`. Les contrôles sont disponibles dans le Query Loop et le bloc Collection d’occurrences Gutenberg, ainsi que dans le module **Collection d’occurrences** de Divi 5. Le Loop Builder Divi générique garde ses critères existants. La donnée est disponible dans les API publiques de lecture. Les fiches n’affichent aucun nouveau libellé et les balises SEO et Schema.org restent sous la responsabilité de la composition ou du fournisseur existant.

## Mise à jour et retour arrière

Sauvegarder le plugin exact, la base et les compositions. Vérifier le SHA-256 de l’archive officielle. Tester d’abord sur une copie de l’installation. `ZipArchive` est requis pour l’updater GitHub. La recette de référence utilise WordPress 7.1.5, Divi 5.16.0 et PHP 8.4.23.

Après la mise à jour, vérifier qu’un événement historique est décoché, puis enregistrer et recharger une participation. Contrôler les trois filtres, les occurrences, le calendrier et une fiche publique.

En cas de régression, réinstaller le ZIP exact sauvegardé et vérifier l’éditeur et le rendu public. La beta.11 conserve la méta de participation mais revient à sa sélection historique. Si une composition a reçu un nouveau filtre, conserver sa configuration pour la réactiver au besoin. Depuis une beta.9 officielle, contrôler aussi la séparation Visuels/Documents selon le guide de migration.
