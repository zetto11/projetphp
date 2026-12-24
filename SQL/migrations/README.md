# Migration des annonces

Le schéma SQL versionné du projet contient les tables académiques, mais ne crée pas encore l’entité `Annonce` décrite dans le modèle conceptuel. La table `Notification` n’est pas présente dans ce schéma non plus; elle n’est ni supprimée ni modifiée par cette migration.

Pour activer les annonces et leur statut de lecture dans une base déjà importée, sélectionnez `gestion_pedagogique` dans phpMyAdmin, ouvrez l’onglet **SQL**, puis exécutez les scripts dans l’ordre : `001_create_annonce.sql`, puis `002_create_annonce_lecture.sql`.

`destinataires` accepte `ETUDIANT`, `ENSEIGNANT` ou `TOUS`. Les annonces avec le statut `BROUILLON` ne sont visibles que par l’administrateur. Les annonces publiées peuvent avoir une date d’expiration facultative. `AnnonceLecture` ne conserve que la date de lecture par compte pour activer le compteur et le filtre « non lues » dans l’espace enseignant.
