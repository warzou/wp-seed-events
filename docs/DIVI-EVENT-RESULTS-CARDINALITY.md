# Cardinalite des collections dans les conditions Divi

La condition publique Divi `wpSeedEventsHasResults` evalue une collection WP Seed Events avec le meme pipeline canonique que les boucles publiques.

## Attributs

- `resultCountOperator` accepte `equals`, `at_least` ou `greater_than`.
- `resultCount` est un entier superieur ou egal a zero.

Lorsque ces attributs sont absents, la condition conserve son comportement historique : elle est vraie a partir d'un resultat (`at_least`, `1`). Les conditions deja enregistrees ne necessitent donc aucune migration.

## Exemples

- Etat vide : `resultCountOperator = equals`, `resultCount = 0`.
- Un seul resultat : `resultCountOperator = equals`, `resultCount = 1`.
- Plusieurs resultats : `resultCountOperator = at_least`, `resultCount = 2`.

Le contrat est identique dans le rendu serveur et le Visual Builder. Le plugin limite la requete au nombre minimal de resultats necessaire pour decider la comparaison.

## Integration Stages

La page Stages du DEV consomme ce contrat sans JavaScript ni logique de comptage locale :

- zero stage a venir affiche l'etat vide editorial ;
- un stage a venir affiche `Prochain stage` ;
- deux stages ou plus affichent `Prochains stages`.

Le type d'evenement et l'identite des contenus restent des donnees de configuration Divi, pas des constantes du contrat public.

## Configurer une section selon les résultats de sa collection

Dans les paramètres de la section, de la ligne, du groupe ou du module, ouvrir **Avancé → Conditions** et ajouter **WP Seed Events — Événements disponibles**.

1. Reprendre le statut temporel, les types, l’épinglage et le **Mode d’organisation** de la collection. Les choix d’organisation sont **Tous**, **Organisé par nous** (`organized`) et **Nous participons** (`participating`).
2. Régler **Nombre de résultats** sur **Au moins** `1`. Appliquer cette condition au conteneur qui porte le titre, le fond et les espacements à masquer.
3. Enregistrer et vérifier le rendu public avec et sans événement correspondant.

Le choix **À venir ou passés** couvre deux boucles dont seuls les statuts **À venir** et **Passés** diffèrent. **Tous** conserve son sens historique et inclut aussi les événements sans date. Pour une boucle unique, choisir son statut exact. Chaque requête porte sur les événements parents. Les occurrences multiples et un résultat présent dans les deux sélections ne multiplient pas le nombre de parents.

La condition ne lit pas les réglages de la boucle enfant. Elle reproduit les filtres WP Seed Events décrits ci-dessus. L’ordre, la priorité des épinglés, le nombre maximal de cartes et le comportement de la boucle vide restent configurés dans la boucle. Les contraintes natives additionnelles de Divi qui changent la sélection, par exemple une recherche, une sélection manuelle d’articles ou un décalage, ne sont pas couvertes par cette condition.

Les conditions déjà enregistrées sans mode d’organisation continuent à inclure les deux modes.
