# WP Seed Events 0.2.0-beta.10

## Nouveautés

| Lot | Ce qui change |
|---|---|
| Documents multiples | Une fiche peut associer plusieurs fichiers, conserver leur ordre et donner à chacun un nom d’affichage. Les points d’entrée Documents déjà présents sur `main` (module Divi, bloc Gutenberg, shortcode et données dynamiques) utilisent la même collection. Le premier PDF reste projeté vers le champ historique. L’affichage du format est facultatif et désactivé par défaut. |
| Disponibilité des médias et visionneuse | Les références locales indisponibles restent en place et sont signalées. La visionneuse de WordPress Core et la restauration du focus, déjà présentes sur `main`, restent prises en charge lorsque les API Core sont disponibles. |
| Conditions Dates et Statut | Les conditions Divi exploitent les dates et le statut canoniques de l’événement courant. Les conditions de collection existantes restent utilisables. |
| Dates dans Divi | Les réglages natifs de disposition permettent de configurer la liste et les éléments de séance. |
| Personnes dans Divi | Les réglages ciblent la liste, chaque personne et les coordonnées. |
| Sous-éléments natifs | Les réglages Documents, Dates et Personnes utilisent les dispositions et espacements enregistrés dans le builder. |

Les coordonnées privées restent soumises aux réglages de visibilité existants. Le shortcode historique `[wp_seed_event_share]`, Rich Content, les dates et URL calendrier composables ainsi que les points d’entrée Gutenberg, Divi et Dynamic Data sont conservés dans cette version. Le partage utilise un seul menu dans les compositions mixtes. Les modèles continuent à choisir quels composants présenter.

## Un changement à vérifier en venant de la beta.9 officielle

La beta.9 officielle pouvait afficher le PDF historique dans `[wp_seed_event_visuals]`, avec `show_document="true"` et par défaut quand l’attribut était absent. Ce paquet reprend la séparation déjà présente sur `main`. Visuels affiche les images. Documents affiche les fichiers. Une composition qui comptait sur le PDF implicite doit ajouter volontairement le composant Documents approprié. Les modèles déjà composés avec Documents gardent ce point d’entrée. [Guide de migration](MIGRATION-beta.9-to-beta.10.md)

## Modes et prérequis

- `theme` est qualifié avec le gabarit natif et avec un véritable corps Theme Builder affecté aux fiches. Pour une nouvelle composition qui dépend des réglages natifs Divi, privilégier le corps Theme Builder.
- `full_model` reste disponible. Les shortcodes classiques restent utilisables et une composition avec Documents explicite restitue les fichiers dans les tests qualifiés. La collecte et l’application des actifs natifs Divi 5 dépendent du cycle de rendu et restent non garanties dans ce mode. Un cache chaud ne suffit pas à valider une composition.
- La recette comparée a porté sur WordPress 7.1.5 et Divi 5.16.0. Vérifier les versions de WordPress, de PHP et de Divi réellement utilisées avant mise à jour. `ZipArchive` est requis pour la validation du paquet par l’updater natif. Vérifier l’index lifecycle, l’accès en écriture de l’upgrader et les formats déjà autorisés par WordPress. Les associations Documents restent publiques selon les règles de stockage en place.

## Mise à jour et retour arrière

Faire la recette sur une copie après sauvegarde du plugin exact, des modèles, des affectations et de la base. Contrôler un PDF ancien, une fiche avec plusieurs fichiers et une fiche sans document, ainsi que les liens, les modules et les aperçus des éditeurs utilisés. Le premier PDF de la collection est projeté vers l’ancien champ. Un ancien runtime peut lire ce PDF avec une composition compatible. Les fichiers supplémentaires restent en base et une modification faite sous l’ancien runtime exige une réconciliation explicite après retour à beta.10. [Guide de migration et rollback](MIGRATION-beta.9-to-beta.10.md)
