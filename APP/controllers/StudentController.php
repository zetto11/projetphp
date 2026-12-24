<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Student;
use App\Models\User;
use App\Models\Announcement;
use PDOException;

final class StudentController extends Controller
{
    private const NAV = [
        'overview' => 'Tableau de bord',
        'profile' => 'Mon profil',
        'modules' => 'Mes modules',
        'grades' => 'Mes notes',
        'announcements' => 'Annonces'
    ];

    public function index(): void
    {
        $this->requireRole('ETUDIANT');

        $model = new Student();
        $userModel = new User();
        $announcementModel = new Announcement();

        $userId = (int) $_SESSION['user_id'];

        $profile = $model->profile($userId);
        $studentName = trim(
    ($profile['prenom'] ?? '') . ' ' .
    ($profile['nom'] ?? '')
);

        $page = $_GET['page'] ?? 'overview';

        if (!isset(self::NAV[$page])) {
            $page = 'overview';
        }

        $message = '';
        $error = '';

        // Changement du mot de passe
        if (
            $_SERVER['REQUEST_METHOD'] === 'POST'
            && $page === 'profile'
            && isset($_POST['change_password'])
        ) {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (
                $currentPassword === ''
                || $newPassword === ''
                || $confirmPassword === ''
            ) {
                $error = 'Veuillez remplir tous les champs.';
            } elseif (strlen($newPassword) < 8) {
                $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Les nouveaux mots de passe ne correspondent pas.';
            } elseif ($currentPassword === $newPassword) {
                $error = 'Le nouveau mot de passe doit être différent de l’ancien.';
            } else {
                $result = $userModel->changePassword(
                    $userId,
                    $currentPassword,
                    $newPassword
                );

                if ($result === 'success') {
                    $message = 'Votre mot de passe a été modifié avec succès.';
                } elseif ($result === 'invalid_current') {
                    $error = 'Votre mot de passe actuel est incorrect.';
                } elseif ($result === 'not_found') {
                    $error = 'Utilisateur introuvable.';
                } else {
                    $error = 'Erreur lors du changement de mot de passe.';
                }
            }
        }

        $records = [];
        $columns = [];
        $level = null;

        if (
            $profile
            && in_array($page, ['modules', 'evaluations', 'grades'], true)
        ) {
            $studentId = (int) $profile['id_etudiant'];

            $records = $model->academicRows(
                $studentId,
                $page
            );

            $columns = array_keys($records[0] ?? []);

            // Récupération indépendante du niveau de formation
            if ($page === 'grades') {
                $level = $model->formationLevel($studentId);
            }
        }

        $dashboardData = $profile && $page === 'overview'
            ? $model->dashboard((int) $profile['id_etudiant'])
            : [
                'kpis' => [],
                'charts' => [],
                'upcomingEvaluations' => [],
                'recentGrades' => []
            ];

        $announcements = [];

        if ($page === 'announcements') {
            try {
                $announcements = $announcementModel->forRecipient('ETUDIANT');
            } catch (PDOException $exception) {
                $error = 'La table Annonce n’est pas installée. Demandez à l’administrateur d’exécuter la migration SQL.';
            }
        }

        $this->render('student/page', [
            'page' => $page,
            'title' => self::NAV[$page],
            'nav' => self::NAV,
            'roleLabel' => 'Étudiant',
            'roleTitle' => 'Espace étudiant',
            'userName' => $studentName,
            'profile' => $profile,
            'dashboardData' => $dashboardData,
            'records' => $records,
            'columns' => $columns,
            'level' => $level,
            'message' => $message,
            'error' => $error,
            'announcements' => $announcements
        ], ['role' => 'ETUDIANT']);
    }
}
