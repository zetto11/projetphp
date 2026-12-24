-- Ajoute le stockage des annonces sans modifier les tables académiques existantes.
CREATE TABLE IF NOT EXISTS Annonce (
    id_annonce       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre            VARCHAR(150) NOT NULL,
    contenu          TEXT NOT NULL,
    destinataires    ENUM('ETUDIANT', 'ENSEIGNANT', 'TOUS') NOT NULL,
    date_publication DATETIME NULL DEFAULT NULL,
    date_expiration  DATE NULL,
    statut           ENUM('BROUILLON', 'PUBLIEE') NOT NULL DEFAULT 'PUBLIEE',
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT pk_annonce PRIMARY KEY (id_annonce),
    INDEX ix_annonce_cible_statut (destinataires, statut),
    INDEX ix_annonce_publication (date_publication)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
