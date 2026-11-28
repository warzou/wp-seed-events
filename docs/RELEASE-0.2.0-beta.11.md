# WP Seed Events 0.2.0-beta.11

Cette préversion corrige l’agrandissement des affiches dans les compositions où le thème charge le bloc Image de WordPress à la demande. Elle reprend les fonctionnalités de beta.10.

- La visionneuse Core fonctionne dans un corps Theme Builder Divi 5, y compris si la fiche événement a un contenu éditorial vide.
- Les affiches s’agrandissent individuellement. Le dialogue est fourni par WordPress, se ferme avec Échap et rend le focus à la commande utilisée.
- Lorsque la commande native ne peut pas être générée, un lien clavier mène à chaque fichier original. Un lien reste disponible lorsque JavaScript est désactivé.

## Portée du mode `full_model`

Les tests de la visionneuse couvrent aussi `full_model`. La collecte et l’application des styles natifs Divi 5 dans ce mode restent soumises à la limitation documentée pour beta.10. Le corps Theme Builder reste la voie qualifiée pour les nouvelles compositions qui dépendent de ces styles. [Contexte beta.10](RELEASE-0.2.0-beta.10.md)

## Mise à jour et retour arrière

Depuis beta.10, le remplacement du plugin ne requiert aucune migration de données ni de composition. Sauvegarder le paquet installé, les affectations et la base. Vérifier le SHA-256 du ZIP, puis installer via l’upgrader WordPress. Garder le mode de rendu actif pendant la mise à jour. Invalider, si nécessaire, les seules fiches événementielles servies en cache et leurs ressources générées. Vérifier une fiche avec du contenu de blocs, une fiche sans contenu et chaque affiche agrandie au clavier.

En cas de régression, réinstaller le ZIP exact de la version sauvegardée et contrôler les fiches après invalidation ciblée. Depuis beta.9, appliquer aussi la procédure de séparation Visuels/Documents. [Migration beta.9 vers beta.10](MIGRATION-beta.9-to-beta.10.md)

Environnement principal de qualification, WordPress 7.1.5, Divi 5.16.0 et PHP 8.4.26. Les tests sur appareil physique et sur cache HTML ou CDN de production relèvent de chaque site.
