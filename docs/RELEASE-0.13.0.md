# WP Seed Events 0.13.0

Version finale issue du code officiel 0.2.0-beta.13. Le passage à 0.13.0 conserve le schéma 6 et les données existantes.

- Les collections par événement parent conservent une carte par événement.
- Les collections par séance conservent toutes les occurrences.
- Les filtres Toutes, Organisées et Participations ainsi que les modules Divi 5 restent disponibles.
- L’agenda, les fiches publiques et leurs métadonnées conservent le comportement de la beta.13.

## Installation et mise à jour

1. Vérifier WordPress 7.0 ou ultérieur et PHP 8.4 ou ultérieur.
2. Pour une mise à jour depuis la beta.13, confirmer que l’index utilise le schéma 6. Sauvegarder les données, les compositions utilisées et le dossier actif de l’extension.
3. Vérifier le SHA-256 du ZIP au moyen de l’empreinte officielle.
4. Dans Extensions, téléverser le ZIP depuis Ajouter une extension et confirmer le remplacement. Vérifier la version active, l’index, une collection, l’agenda et une fiche publique.

Cette release porte le fichier de contrôle wp-seed-events-0.13.0-manual.sha256. Les clients existants ne la proposent donc pas comme mise à jour WordPress. L’installation se fait volontairement par téléversement.

## Retour arrière

Réinstaller le ZIP exact de la beta.13 sauvegardée. Confirmer l’activation, le schéma 6 et l’intégrité des événements, des occurrences et des compositions. Préserver toute modification concurrente et restaurer uniquement les données dont l’altération est constatée.
