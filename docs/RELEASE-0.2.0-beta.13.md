# WP Seed Events 0.2.0-beta.13

## Une carte par événement dans Divi 5

Dans une boucle Divi de type **Événements**, ouvrez **Organisation des événements**
et sélectionnez **Tous**, **Organisés par nous** ou **Nous participons**. Chaque
résultat correspond à une fiche et conserve son lien vers toutes ses séances.
Cette sélection utilise la même collection dans la prévisualisation et sur le site.

Pour afficher les prochains rendez-vous par ordre chronologique, utilisez le tri
par date et choisissez **Aucune priorité** pour les épinglés. Un événement
entièrement passé peut être conservé dans une boucle d’archives et afficher sa
dernière séance. Voir le [contrat Divi](DIVI-EVENT-COLLECTION-CONTRACTS.md).

Les agendas construits avec le module **Collection d’occurrences** continuent
d’afficher une entrée par séance. Les boucles existantes gardent le filtre
**Tous**. La mise à jour ne nécessite aucune migration de données.

## Mise à jour et retour arrière

Sauvegardez les fichiers du plugin, la base et les compositions concernées.
Vérifiez d’abord le ZIP et son SHA-256 dans une copie du site. Après installation,
contrôlez les deux filtres, un événement récurrent, une archive et un agenda
par séance.

Pour revenir en arrière, réinstallez le ZIP beta.12 sauvegardé. Si une composition
a été configurée avec le nouveau filtre, restaurez également sa version sauvegardée
pour retrouver sa sélection d’origine.
