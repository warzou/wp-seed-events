# Documents multiples et sous-éléments natifs Divi — candidate non publiée

## Source de vérité et compatibilité

`_wp_seed_event_documents` est une liste ordonnée de lignes `{id, display_name}`. Les identifiants sont dédupliqués en conservant la première occurrence. Une liste vide enregistrée est intentionnelle. En l’absence de cette métadonnée, le PDF historique `_wp_seed_event_flyer_pdf_id` et son nom éditorial restent utilisés sans écriture en lecture.

`wp_seed_events_get_event_documents($id)` fournit les objets canoniques. Event Data expose `event_documents`; l’alias singulier `event_document` représente le premier document. `flyer_pdf_id` reste le premier PDF, jamais un document Word ou texte. L’URL dynamique d’un document local absent est vide; sa référence est conservée.

`wp_seed_events_migrate_event_documents($id)` effectue une copie explicite, idempotente et vérifiée de l’ancien champ pour un seul événement. Aucune migration globale n’est exécutée à l’activation. Cette primitive reste interne. Son éventuel appelant administratif doit vérifier la capacité et le nonce. Si l’écriture canonique échoue, le code laisse le PDF historique intact. Lors d’un changement volontaire de la collection dans l’administration, la projection PDF historique est synchronisée avec le premier PDF, ou supprimée si la nouvelle collection n’en contient plus. Le retrait ne supprime aucun fichier de la médiathèque.

Les types de documents sont l’intersection d’une liste de formats documentaires usuels avec les types déjà autorisés par WordPress. Aucun filtre upload_mimes n’est ajouté. L’association signifie intention de publication; aucun contrôle d’accès documentaire supplémentaire n’est créé.

## Administration et rendu

Dans les médias de l’événement : Ajouter des documents ouvre la médiathèque WordPress en sélection multiple; Monter, Descendre et Retirer agissent individuellement; le nom d’affichage est facultatif. La collection est validée avant toute écriture, avec nonce, capacité edit_post, garde autosave et révision.

Le module existant `wp-seed-events/event-document` est conservé et affiche tous les documents sans modifier le modèle quand la collection évolue. Son intitulé devient Documents. Le shortcode `[wp_seed_event_document]`, le champ dynamique `event_documents` (HTML) et le bloc Gutenberg passent par le même rendu. `event_documents_count` compte les références canoniques, y compris les éléments indisponibles signalés.

`[wp_seed_event_document id="123" show_format="on"]` permet d’afficher le format. Le nouveau contrôle Divi Afficher le format est désactivé par défaut pour préserver les rendus existants. Les libellés déjà personnalisés contenant PDF ne sont pas réécrits automatiquement : les remplacer manuellement par un libellé générique avant d’associer d’autres formats.

Le paramètre historique show_document du shortcode Visuels est maintenu comme paramètre obsolète sans effet : Visuels affiche uniquement les images et Document affiche les fichiers. Cette séparation évite tout double rendu implicite et préserve le contrat existant. Utiliser les deux composants quand les deux types de médias sont souhaités.

## Médias indisponibles

Les fichiers locaux sont vérifiés par le système de fichiers, sans appel HTTP. Les stockages distants/offload et les wrappers sont laissés au fournisseur de médias. Les images locales absentes sont remplacées par un message accessible, sans image cassée ni bouton d’agrandissement vide. Un échec de chargement côté navigateur est également traité sans nouvelle tentative. Aucune référence n’est supprimée. Les images disponibles utilisent WordPress Core pour l’agrandissement; sur un ancien WordPress, le lien original et le repli Divi existant restent disponibles. L’aperçu REST du Visual Builder conserve son pont Divi natif existant, car le HTML inséré après chargement ne transporte pas l’état interactif de Core du frontend.

## Dates et conditions

`wp_seed_events_public_event_select_occurrences($event, $options)` est le sélecteur partagé entre le rendu Dates et la condition Divi `wpSeedEventsCurrentEventHasDates`. Il consomme les dates et indicateurs canoniques, sans calcul métier temporel dans Divi. Les choix sont all_upcoming, all_past, all, next, first et last. next conserve son exclusion des séances annulées et inactives.

Appliquer la condition à un Groupe pour masquer aussi son titre, son fond et ses espacements. Le contexte doit être un événement courant valide. Les paramètres invalides et un contexte étranger sont refusés, même avec l’inversion. La condition historique Has Results reste une condition de collection globale avec ses comparaisons de cardinalité; elle ne change pas. La condition de statut V2 qualifiée est conservée séparément.

## Réglages graphiques Divi

Dates : Liste des séances / Disposition expose Grid ou Flex, colonnes, gaps et alignements natifs. Configurer par exemple 3/2/1 colonnes via les breakpoints Divi. Disposition est non responsive dans Divi 5.16.0, mais les nombres de colonnes et espacements le sont. Séance expose dimensions, espacements, fond et bordure. Aucune valeur de présentation nouvelle n’est imposée par défaut.

Personnes : la liste et chaque personne disposent de panneaux natifs; une cible distincte Liste des coordonnées évite d’appliquer les paddings à chaque lien. Les contrôles de typographie et de couleurs des liens existants restent utilisés. Les contrôles de puces/retrait historiques de Liste restent disponibles. Les coordonnées et rôles restent des listes structurelles sans puces par défaut.

Les sous-éléments demandent explicitement à Divi d’émettre display (`styleProps.layout.render.display`). Leur état initial réel est déclaré avec defaultPrintedStyleAttr (block pour une liste ou un conteneur, list-item pour une occurrence/personne); le moteur Divi suppose sinon flex et peut supprimer à tort une déclaration display:flex. Le petit fichier fonctionnel `native-sub-layout.css` consomme seulement les variables de gap générées par Divi; il ne choisit aucun nombre de colonnes, largeur, couleur ou breakpoint. Les espacements et dimensions natifs sont prioritaires afin que les listes du thème ne neutralisent pas un réglage explicite. Aucun CSS spécifique à un site ni JavaScript graphique nouveau n’est nécessaire.

## Limites et migration

Le défaut historique de chargement des styles natifs dans full_model reste ouvert. La qualification repose sur un véritable corps Theme Builder. Aucun résultat présenté ici ne constitue une correction de full_model.

Avant une intégration dans une release : sauvegarder fichiers, base, champs médias et modèles Divi; qualifier la base source complète, dont les évolutions préexistantes non publiées; vérifier le schéma de projection correspondant; tester les anciens et nouveaux événements. Les données nouvelles restent dans la métadonnée structurée si le code est retiré, mais une ancienne version ne sait afficher qu’un PDF : conserver la sauvegarde des collections complètes. Une édition réalisée avec l’ancien runtime modifie uniquement sa projection singulière. Après réinstallation du nouveau runtime, la collection présente en base prime toujours. Sauvegarder les deux états et réconcilier explicitement une modification faite sous l’ancienne version.

Rollback : restaurer les seuls fichiers de cette candidate depuis leur état exact avant chantier, après vérification des empreintes et absence de travail concurrent; restaurer les métadonnées médias et modèles ciblés si des modifications éditoriales ont été effectuées; ne jamais effacer les pièces jointes ou remplacer toute une base par celle de la recette.
