-- Jeu de demonstration coherent pour les comptes admin.demo, encadrant.demo et etudiant.demo.
-- Requeter l'application avec les relations deja presentes dans le schema.
USE gestion_pedagogique;
START TRANSACTION;

-- Inscrire l'etudiant demo en Science de donnees pour 2026-2027.
INSERT INTO Inscription (id_etudiant, id_filiere, id_annee, date_inscription, statut, observation)
SELECT e.id_etudiant, f.id_filiere, a.id_annee, '2026-09-15', 'VALIDEE', 'Inscription de demonstration'
FROM Etudiant e
JOIN Utilisateur u ON u.id_utilisateur = e.id_utilisateur
JOIN Filiere f ON f.code_filiere = 'FSAS-SD'
JOIN Annee_univ a ON a.libelle = '2026-2027'
WHERE u.email = 'etudiant.demo@campus.test'
  AND NOT EXISTS (
      SELECT 1 FROM Inscription i
      WHERE i.id_etudiant = e.id_etudiant AND i.id_annee = a.id_annee
  );

-- Affecter 8 modules des semestres 5 et 6 a l'encadrant de demonstration.
INSERT INTO Enseignement (id_module, id_enseignant, id_filiere, id_annee, id_semestre, volume_horaire, coefficient_module, statut)
SELECT m.id_module, ens.id_enseignant, f.id_filiere, a.id_annee, s.id_semestre,
       x.volume_horaire, x.coefficient_module, 'EN_COURS'
FROM (
    SELECT 'DS-RO' AS code_module, 5 AS semestre, 42 AS volume_horaire, 2.00 AS coefficient_module
    UNION ALL SELECT 'DS-IA', 5, 42, 2.00
    UNION ALL SELECT 'DS-JAVA', 5, 42, 2.00
    UNION ALL SELECT 'DS-BIG', 5, 42, 3.00
    UNION ALL SELECT 'DS-JAVA2', 6, 42, 2.00
    UNION ALL SELECT 'DS-ML', 6, 42, 3.00
    UNION ALL SELECT 'DS-DM', 6, 42, 3.00
    UNION ALL SELECT 'DS-PRO', 6, 24, 2.00
) x
JOIN Module m ON m.code_module = x.code_module
JOIN Enseignant ens ON 1 = 1
JOIN Utilisateur u ON u.id_utilisateur = ens.id_utilisateur AND u.email = 'encadrant.demo@campus.test'
JOIN Filiere f ON f.code_filiere = 'FSAS-SD'
JOIN Annee_univ a ON a.libelle = '2026-2027'
JOIN Semestre s ON s.numero_semestre = x.semestre
WHERE NOT EXISTS (
    SELECT 1 FROM Enseignement existing
    WHERE existing.id_module = m.id_module
      AND existing.id_enseignant = ens.id_enseignant
      AND existing.id_filiere = f.id_filiere
      AND existing.id_annee = a.id_annee
      AND existing.id_semestre = s.id_semestre
);

-- Deux evaluations par module; l'examen de DS-PRO reste a venir et sans note.
INSERT INTO Evaluation (id_enseignement, libelle, type_evaluation, date_evaluation, coefficient, note_max)
SELECT en.id_enseignement, x.libelle, x.type_evaluation, x.date_evaluation, x.coefficient, 20.00
FROM Enseignement en
JOIN Module m ON m.id_module = en.id_module
JOIN (
    SELECT 'DS-RO' AS code_module, 'Controle continu - demo' AS libelle, 'CONTROLE_CONTINU' AS type_evaluation, '2026-11-20' AS date_evaluation, 1.00 AS coefficient
    UNION ALL SELECT 'DS-RO', 'Examen - demo', 'EXAMEN', '2026-12-15', 2.00
    UNION ALL SELECT 'DS-IA', 'Controle continu - demo', 'CONTROLE_CONTINU', '2026-11-20', 1.00
    UNION ALL SELECT 'DS-IA', 'Examen - demo', 'EXAMEN', '2026-12-15', 2.00
    UNION ALL SELECT 'DS-JAVA', 'Controle continu - demo', 'CONTROLE_CONTINU', '2026-11-20', 1.00
    UNION ALL SELECT 'DS-JAVA', 'Examen - demo', 'EXAMEN', '2026-12-15', 2.00
    UNION ALL SELECT 'DS-BIG', 'Controle continu - demo', 'CONTROLE_CONTINU', '2026-11-20', 1.00
    UNION ALL SELECT 'DS-BIG', 'Examen - demo', 'EXAMEN', '2026-12-15', 2.00
    UNION ALL SELECT 'DS-JAVA2', 'Controle continu - demo', 'CONTROLE_CONTINU', '2026-11-20', 1.00
    UNION ALL SELECT 'DS-JAVA2', 'Examen - demo', 'EXAMEN', '2026-12-15', 2.00
    UNION ALL SELECT 'DS-ML', 'Controle continu - demo', 'CONTROLE_CONTINU', '2026-11-20', 1.00
    UNION ALL SELECT 'DS-ML', 'Examen - demo', 'EXAMEN', '2026-12-15', 2.00
    UNION ALL SELECT 'DS-DM', 'Controle continu - demo', 'CONTROLE_CONTINU', '2026-11-20', 1.00
    UNION ALL SELECT 'DS-DM', 'Examen - demo', 'EXAMEN', '2026-12-15', 2.00
    UNION ALL SELECT 'DS-PRO', 'Controle continu - demo', 'CONTROLE_CONTINU', '2026-11-20', 1.00
    UNION ALL SELECT 'DS-PRO', 'Examen - demo', 'EXAMEN', '2027-01-15', 2.00
) x ON x.code_module = m.code_module
WHERE en.id_filiere = (SELECT id_filiere FROM Filiere WHERE code_filiere = 'FSAS-SD')
  AND en.id_annee = (SELECT id_annee FROM Annee_univ WHERE libelle = '2026-2027')
  AND EXISTS (
      SELECT 1 FROM Enseignant ens JOIN Utilisateur u ON u.id_utilisateur = ens.id_utilisateur
      WHERE ens.id_enseignant = en.id_enseignant AND u.email = 'encadrant.demo@campus.test'
  )
  AND NOT EXISTS (
      SELECT 1 FROM Evaluation old
      WHERE old.id_enseignement = en.id_enseignement AND old.libelle = x.libelle
  );

-- Notes de demonstration validees; laisser l'examen futur sans note.
INSERT INTO Note (id_evaluation, id_inscription, valeur, date_saisie, observation, statut_validation)
SELECT ev.id_evaluation, i.id_inscription,
       CASE
         WHEN m.code_module = 'DS-RO' AND ev.type_evaluation = 'CONTROLE_CONTINU' THEN 14.00
         WHEN m.code_module = 'DS-RO' THEN 16.00
         WHEN m.code_module = 'DS-IA' AND ev.type_evaluation = 'CONTROLE_CONTINU' THEN 15.00
         WHEN m.code_module = 'DS-IA' THEN 14.00
         WHEN m.code_module = 'DS-JAVA' AND ev.type_evaluation = 'CONTROLE_CONTINU' THEN 13.00
         WHEN m.code_module = 'DS-JAVA' THEN 16.00
         WHEN m.code_module = 'DS-BIG' AND ev.type_evaluation = 'CONTROLE_CONTINU' THEN 12.00
         WHEN m.code_module = 'DS-BIG' THEN 15.00
         WHEN m.code_module = 'DS-JAVA2' AND ev.type_evaluation = 'CONTROLE_CONTINU' THEN 17.00
         WHEN m.code_module = 'DS-JAVA2' THEN 18.00
         WHEN m.code_module = 'DS-ML' AND ev.type_evaluation = 'CONTROLE_CONTINU' THEN 13.00
         WHEN m.code_module = 'DS-ML' THEN 17.00
         WHEN m.code_module = 'DS-DM' AND ev.type_evaluation = 'CONTROLE_CONTINU' THEN 16.00
         WHEN m.code_module = 'DS-DM' THEN 16.00
         WHEN m.code_module = 'DS-PRO' THEN 15.00
       END,
       '2026-12-20 12:00:00', 'Note de demonstration', 'VALIDEE'
FROM Evaluation ev
JOIN Enseignement en ON en.id_enseignement = ev.id_enseignement
JOIN Module m ON m.id_module = en.id_module
JOIN Inscription i ON i.id_filiere = en.id_filiere AND i.id_annee = en.id_annee
JOIN Etudiant e ON e.id_etudiant = i.id_etudiant
JOIN Utilisateur u ON u.id_utilisateur = e.id_utilisateur AND u.email = 'etudiant.demo@campus.test'
WHERE en.id_filiere = (SELECT id_filiere FROM Filiere WHERE code_filiere = 'FSAS-SD')
  AND en.id_annee = (SELECT id_annee FROM Annee_univ WHERE libelle = '2026-2027')
  AND i.statut = 'VALIDEE'
  AND NOT (m.code_module = 'DS-PRO' AND ev.type_evaluation = 'EXAMEN')
  AND NOT EXISTS (
      SELECT 1 FROM Note old
      WHERE old.id_evaluation = ev.id_evaluation AND old.id_inscription = i.id_inscription
  );

COMMIT;
