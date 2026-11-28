# Mise à jour de WP Seed Events beta.9 vers beta.10

Vérifier le SHA-256 du paquet officiel, puis effectuer la recette sur une copie isolée avant toute intervention sur un site.

## 1. Identifier la version réellement installée

Plusieurs runtimes portent l’en-tête `0.2.0-beta.9`. Relever le paquet ou le commit réellement installé et son empreinte. Le ZIP beta.9 officiel pouvait rendre le PDF depuis Visuels même si `show_document` était omis. Une variante déployée depuis `main` peut déjà séparer les deux composants. Consigner aussi les versions de WordPress, PHP et Divi, le mode Events, le modèle choisi et les affectations Theme Builder.

Sauvegarder le dossier exact du plugin, la base, la page modèle et ses métadonnées Divi, les affectations Theme Builder ainsi que les trois clés documentaires des événements contrôlés. Conserver les pièces jointes et une preuve de leur accessibilité. L’updater natif exige `ZipArchive`, le ZIP runtime seul à racine `wp-seed-events/` et son fichier `.sha256` de la release officielle. [Contrat de l’updater](GITHUB-UPDATES.md)

## 2. Repérer les compositions qui utilisaient le PDF implicite

1. Inventorier les modèles configurés, y compris les pages brouillon utilisées comme modèle, les corps Theme Builder, les layouts réutilisables et les contenus des fiches. Rechercher `[wp_seed_event_visuals`, y compris dans les modules Code ou Texte Divi, puis relever `show_document="true"`, ses formes équivalentes et les appels sans attribut.
2. Distinguer ces occurrences de `show_document="false"` ou `off`. Relever les composants Documents déjà présents et les liens dynamiques vers `event_document_url` ou `event_document_filename`.
3. Sur l’ancien runtime de la copie, choisir une fiche publique qui a un PDF valide. Relever le lien et sa destination. Un lien `wp-seed-event-visuals__document-link` établit que Visuels produisait le PDF. Un simple attribut conservé dans le modèle ne prouve pas qu’un fichier était affiché. Conserver la preuve avant changement.

## 3. Donner au PDF un emplacement explicite

| Composition éditée | Point d’entrée |
|---|---|
| `theme` avec un vrai corps Theme Builder | Ajouter ou configurer le module natif WP Seed Events **Documents** dans le corps affecté aux événements. |
| Gutenberg | Insérer le bloc WP Seed Events **Document** dans le contexte de la fiche ou de la boucle d’événements. |
| `full_model` ou zone de shortcodes | Placer `[wp_seed_event_document]` là où le lien doit apparaître. Pour un contenu hors du contexte d’une fiche, utiliser par exemple `[wp_seed_event_document id="123"]` avec l’ID de l’événement attendu. |
| Composition avec données dynamiques | Utiliser `event_documents` pour le rendu de la liste ou `event_documents_count` pour un compteur. Si une ancienne condition s’appuie sur le seul PDF, contrôler séparément une fiche avec un TXT seul. |

Conserver Visuels en place pour les images. Si la composition rend déjà les bons fichiers via Documents ou un lien dynamique, éviter de créer une seconde sortie. Comparer les liens obtenus par fiche et par destination, surtout si des sections différentes s’affichent selon le statut de l’événement. Aucun modèle n’est modifié automatiquement.

## 4. Vérifier la migration des données et le rendu

- Une ancienne fiche sans clé `_wp_seed_event_documents` expose son PDF depuis `_wp_seed_event_flyer_pdf_id` et son nom éditorial. Aucune écriture n’est nécessaire pour afficher ce PDF par Documents.
- Pour gérer une collection, ouvrir le panneau Médias et enregistrer délibérément les documents via l’éditeur. Vérifier ordre, noms, absence de doublons et, si activé, affichage du format. Une collection enregistrée vide reste vide même en présence d’un ancien PDF. Un fichier non PDF autorisé ne devient jamais la projection PDF.
- La primitive interne de migration unitaire copie les références anciennes, conserve les métadonnées historiques et laisse une collection existante intacte au second appel. Elle n’est ni une commande d’upgrade ni une action en masse. L’association d’un document ne crée pas de contrôle d’accès au fichier.
- Contrôler un PDF historique, une collection PDF et TXT, une collection vide et un contenu sans PDF. Dans le frontend, ouvrir physiquement le bon fichier et vérifier l’absence de lien en double. Dans les éditeurs utilisés, vérifier l’aperçu, la sauvegarde et la relecture. Faire la recette à froid, après rechargement, puis à chaud.
- En `full_model`, les shortcodes classiques et Documents explicite restent utilisables. La collecte des actifs natifs Divi 5 reste non garantie. Pour de nouveaux réglages natifs, un véritable corps Theme Builder en `theme` est le choix qualifié. Le changement d’affectation est volontaire et se teste séparément de la mise à jour du plugin.

## 5. Retour arrière ciblé

1. Suspendre les éditions sur les fiches et vérifier l’absence de sauvegardes concurrentes. Archiver l’état après migration, y compris l’ordre et le nom des fichiers, avant de revenir au plugin antérieur.
2. Restaurer le dossier exact du plugin précédent, la composition compatible et les affectations ou options initiales. Contrôler l’index lifecycle attendu par ce runtime et régénérer les seules ressources Divi concernées. Un emplacement qui utilise le nouveau module Documents doit retrouver une composition reconnue par la version ancienne.
3. Pour revenir exactement à l’état documentaire initial, restaurer `_wp_seed_event_documents`, `_wp_seed_event_flyer_pdf_id` et `_wp_seed_event_document_display_name` avec présence, absence et valeurs d’origine. Une collection vide n’équivaut pas à une clé absente. Conserver les pièces jointes et leurs fichiers.
4. Sans cette restauration ciblée, beta.9 peut lire le premier PDF projeté. Une édition sous beta.9 peut changer cette projection sans toucher à la collection. Au retour sur beta.10 la collection présente reprend la priorité. Comparer les deux états et réconcilier les modifications éditoriales avant une nouvelle sauvegarde. Contrôler les mêmes fiches après retour arrière.
