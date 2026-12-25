# Gestio Pédagogique — Laravel

Cette version remplace le contrôleur frontal PHP personnalisé par Laravel et conserve la base MySQL déjà utilisée (`gestion_pedagogique`). Les noms, clés et relations académiques restent ceux des scripts SQL du projet. Aucune migration Laravel ne recrée les tables académiques.

## Prérequis

- PHP 8.3 ou plus récent avec `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml` et `ctype`.
- Composer 2.
- MySQL/MariaDB démarré depuis XAMPP et la base `gestion_pedagogique` importée.

## Démarrage local

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan serve
```

Ouvrir `http://127.0.0.1:8000`. Vérifier dans `.env` `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD`. Les valeurs par défaut ciblent MySQL XAMPP en local (`gestion_pedagogique`, utilisateur `root`, mot de passe vide). Ne pas lancer `php artisan migrate` sur la base académique existante.

Pour utiliser Apache de XAMPP, le DocumentRoot doit viser le dossier `public/` de ce projet. Ne pas exposer le répertoire racine Laravel comme DocumentRoot.

## Rôles et pages

- `ADMIN` : tableau de bord, listes académiques, ajout d’étudiants et enseignants, diffusion et gestion des annonces.
- `ENSEIGNANT` : modules et étudiants affectés, évaluations, saisie et modification des notes, annonces destinées aux enseignants.
- `ETUDIANT` : profil, modules, évaluations, notes et annonces destinées aux étudiants.

Les routes vérifient le rôle côté serveur. Les notes saisies sont limitées aux évaluations et inscriptions relevant des enseignements du compte connecté.

## Schéma existant

Les modèles se connectent aux tables `utilisateur`, `etudiant`, `enseignant`, `module`, `enseignement`, `inscription`, `evaluation`, `note` et aux tables de structure académique. Les annonces utilisent la table `annonce` décrite dans `SQL/migrations/001_create_annonce.sql` de la version précédente. Si elle n’existe pas encore dans votre base, exécuter ce script une seule fois dans phpMyAdmin; ce script n’altère pas les tables académiques.

## Configuration de sécurité

Ne pas versionner `.env`. Remplacer les comptes de démonstration par des mots de passe personnels; les mots de passe sont vérifiés avec le hash stocké dans `utilisateur.mot_de_passe_hash`.
