<?php

namespace App\Models;

use App\Core\Model;
use RuntimeException;
use Throwable;

final class Grade extends Model
{
    public function saveForProfessor(
        int $professorId,
        int $teachingId,
        int $registrationId,
        float $value,
        string $observation = ''
    ): void {
        if (!is_finite($value) || $value < 0 || $value > 20) {
            throw new RuntimeException(
                'La note doit être comprise entre 0 et 20.'
            );
        }

        $check = $this->db->prepare(
            "SELECT en.id_enseignement
             FROM Enseignement en
             JOIN Inscription i
               ON i.id_filiere = en.id_filiere
              AND i.id_annee = en.id_annee
             WHERE en.id_enseignement = ?
               AND en.id_enseignant = ?
               AND i.id_inscription = ?
               AND i.statut = 'VALIDEE'
             LIMIT 1"
        );

        $check->execute([
            $teachingId,
            $professorId,
            $registrationId
        ]);

        if (!$check->fetchColumn()) {
            throw new RuntimeException(
                "Cet étudiant ou cet enseignement ne correspond pas à vos cours."
            );
        }

        $query = $this->db->prepare(
            "SELECT id_note
             FROM Note
             WHERE id_enseignement = ?
               AND id_inscription = ?
             LIMIT 1"
        );

        $query->execute([
            $teachingId,
            $registrationId
        ]);

        $noteId = $query->fetchColumn();

        if ($noteId) {
            $save = $this->db->prepare(
                "UPDATE Note
                 SET valeur = ?,
                     observation = ?,
                     statut_validation = 'VALIDEE',
                     date_saisie = NOW()
                 WHERE id_note = ?"
            );

            $save->execute([
                $value,
                $observation !== '' ? $observation : null,
                $noteId
            ]);

            return;
        }

        $save = $this->db->prepare(
            "INSERT INTO Note (
                id_enseignement,
                id_inscription,
                valeur,
                observation,
                statut_validation
            )
            VALUES (?, ?, ?, ?, 'VALIDEE')"
        );

        $save->execute([
            $teachingId,
            $registrationId,
            $value,
            $observation !== '' ? $observation : null
        ]);
    }

    public function saveMultipleForProfessor(
        int $professorId,
        int $teachingId,
        array $grades
    ): int {
        $this->db->beginTransaction();

        try {
            $count = 0;

            foreach ($grades as $registrationId => $value) {
                if ($value === '' || $value === null) {
                    continue;
                }

                if (!is_numeric($value)) {
                    throw new RuntimeException(
                        'Une note saisie est invalide.'
                    );
                }

                $this->saveForProfessor(
                    $professorId,
                    $teachingId,
                    (int) $registrationId,
                    (float) $value
                );

                $count++;
            }

            $this->db->commit();

            return $count;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
