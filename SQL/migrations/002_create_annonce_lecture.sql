-- Permet à chaque compte de suivre la lecture de ses propres annonces.
CREATE TABLE IF NOT EXISTS AnnonceLecture (
    id_annonce   INT UNSIGNED NOT NULL,
    id_utilisateur INT UNSIGNED NOT NULL,
    date_lecture DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_annonce_lecture PRIMARY KEY (id_annonce, id_utilisateur),
    CONSTRAINT fk_annonce_lecture_annonce FOREIGN KEY (id_annonce)
        REFERENCES Annonce (id_annonce) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_annonce_lecture_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES Utilisateur (id_utilisateur) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
