<?php

namespace App\Models;

use App\Core\Model;

final class Announcement extends Model
{
    private const RECIPIENTS = ['ETUDIANT', 'ENSEIGNANT', 'TOUS'];
    private const STATUSES = ['BROUILLON', 'PUBLIEE'];

    public function all(string $search = '', string $recipient = ''): array
    {
        $sql = 'SELECT id_annonce, titre, contenu, destinataires,
                       date_publication, date_expiration, statut
                FROM Annonce';
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(titre LIKE ? OR contenu LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if (in_array($recipient, self::RECIPIENTS, true)) {
            $conditions[] = 'destinataires = ?';
            $params[] = $recipient;
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY COALESCE(date_publication, date_modification) DESC, id_annonce DESC';
        return $this->rows($sql, $params);
    }

    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT id_annonce, titre, contenu, destinataires,
                    date_publication, date_expiration, statut
             FROM Annonce WHERE id_annonce = ?',
            [$id]
        );
    }

    public function create(array $data): void
    {
        $status = $this->validStatus($data['statut'] ?? 'PUBLIEE');
        $this->db->prepare(
            'INSERT INTO Annonce
                (titre, contenu, destinataires, date_publication,
                 date_expiration, statut)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $data['titre'], $data['contenu'], $data['destinataires'],
            $status === 'PUBLIEE' ? date('Y-m-d H:i:s') : null,
            $data['date_expiration'] ?: null, $status,
        ]);
    }

    public function update(int $id, array $data): void
    {
        $status = $this->validStatus($data['statut'] ?? 'PUBLIEE');
        $this->db->prepare(
            'UPDATE Annonce
             SET titre = ?, contenu = ?, destinataires = ?,
                 date_publication = CASE
                     WHEN ? = "PUBLIEE" THEN COALESCE(date_publication, CURRENT_TIMESTAMP)
                     ELSE date_publication
                 END,
                 date_expiration = ?, statut = ?
             WHERE id_annonce = ?'
        )->execute([
            $data['titre'], $data['contenu'], $data['destinataires'], $status,
            $data['date_expiration'] ?: null, $status, $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM Annonce WHERE id_annonce = ?')->execute([$id]);
    }

    public function forRecipient(string $role, ?int $userId = null, bool $unreadOnly = false): array
    {
        if (!in_array($role, ['ETUDIANT', 'ENSEIGNANT'], true)) {
            return [];
        }
        $readJoin = $userId !== null
            ? ' LEFT JOIN AnnonceLecture lecture
                    ON lecture.id_annonce = a.id_annonce AND lecture.id_utilisateur = ?'
            : '';
        $readState = $userId !== null
            ? ', CASE WHEN lecture.id_annonce IS NULL THEN 0 ELSE 1 END AS est_lue'
            : '';
        $readFilter = $unreadOnly && $userId !== null ? ' AND lecture.id_annonce IS NULL' : '';
        $params = $userId !== null ? [$userId, $role] : [$role];
        return $this->rows(
            'SELECT a.id_annonce, a.titre, a.contenu, a.destinataires,
                    a.date_publication, a.date_expiration' . $readState . '
             FROM Annonce a' . $readJoin . '
             WHERE a.statut = "PUBLIEE"
               AND a.destinataires IN (?, "TOUS")
               AND (a.date_expiration IS NULL OR a.date_expiration >= CURRENT_DATE())' . $readFilter . '
             ORDER BY a.date_publication DESC, a.id_annonce DESC',
            $params
        );
    }

    public function unreadCount(string $role, int $userId): int
    {
        if (!in_array($role, ['ETUDIANT', 'ENSEIGNANT'], true)) {
            return 0;
        }
        return (int) $this->scalar(
            'SELECT COUNT(*)
             FROM Annonce a
             LEFT JOIN AnnonceLecture lecture
                ON lecture.id_annonce = a.id_annonce AND lecture.id_utilisateur = ?
             WHERE a.statut = "PUBLIEE"
               AND a.destinataires IN (?, "TOUS")
               AND (a.date_expiration IS NULL OR a.date_expiration >= CURRENT_DATE())
               AND lecture.id_annonce IS NULL',
            [$userId, $role]
        );
    }

    public function markRead(int $announcementId, string $role, int $userId): bool
    {
        if (!in_array($role, ['ETUDIANT', 'ENSEIGNANT'], true)) {
            return false;
        }
        $query = $this->db->prepare(
            'INSERT INTO AnnonceLecture (id_annonce, id_utilisateur, date_lecture)
             SELECT a.id_annonce, ?, CURRENT_TIMESTAMP
             FROM Annonce a
             WHERE a.id_annonce = ? AND a.statut = "PUBLIEE"
               AND a.destinataires IN (?, "TOUS")
               AND (a.date_expiration IS NULL OR a.date_expiration >= CURRENT_DATE())
             ON DUPLICATE KEY UPDATE date_lecture = CURRENT_TIMESTAMP'
        );
        $query->execute([$userId, $announcementId, $role]);
        return $query->rowCount() > 0;
    }

    public function validRecipient(string $recipient): bool
    {
        return in_array($recipient, self::RECIPIENTS, true);
    }

    public function validStatus(string $status): string
    {
        return in_array($status, self::STATUSES, true) ? $status : 'PUBLIEE';
    }

    private function scalar(string $sql, array $params): mixed
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchColumn();
    }
}
