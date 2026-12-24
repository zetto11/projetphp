<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AdminDashboard;
use App\Models\AdminAccount;
use App\Models\Announcement;
use PDOException;

final class AdminController extends Controller
{
    private const NAV = [
        'overview'       => 'Tableau de bord',
        'teachers'       => 'Enseignants',
        'students'       => 'Étudiants',
        'departments'    => 'Départements',
        'formations'     => 'Formations',
        'filieres'       => 'Filières',
        'modules'        => 'Modules',
        'registrations'  => 'Inscriptions',
        'announcements'  => 'Annonces'
    ];

    public function index(): void
    {
        $this->requireRole('ADMIN');

        $page = $_GET['page'] ?? 'overview';

        $allowedPages = [
            'edit_student',
            'delete_student',
            'edit_teacher',
            'delete_teacher',
            'profile'
    ];

        if (
            !isset(self::NAV[$page])
            && !in_array($page, $allowedPages, true)
        ) {
            $page = 'overview';
        }

        $message = $_SESSION['flash_message'] ?? '';
        unset($_SESSION['flash_message']);
        $error = '';
        $studentFormData = [];
        $teacherFormData = [];
        $announcementFormData = [];

        $editStudent = null;
        $editTeacher = null;

        $account = new AdminAccount();
        // Changement du mot de passe administrateur
if (
    $page === 'profile' &&
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['change_password'])
) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (
        $currentPassword === '' ||
        $newPassword === '' ||
        $confirmPassword === ''
    ) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Les deux nouveaux mots de passe ne correspondent pas.';
    } else {
        $result = $account->changeAdminPassword(
            (int) $_SESSION['user_id'],
            $currentPassword,
            $newPassword
        );

        if ($result === 'success') {
            $_SESSION['flash_message'] = 'Mot de passe modifié avec succès.';

            header('Location: index.php?route=admin&page=profile');
            exit;
        } elseif ($result === 'invalid_current') {
            $error = 'Le mot de passe actuel est incorrect.';
        } else {
            $error = 'Une erreur est survenue lors du changement de mot de passe.';
        }
    }
}
        $announcementModel = new Announcement();
        $announcementCsrfToken = $_SESSION['announcement_csrf'] ??= bin2hex(random_bytes(32));

        if ($page === 'announcements' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                if (!isset($_POST['csrf_token']) || !hash_equals($announcementCsrfToken, $_POST['csrf_token'])) {
                    throw new \RuntimeException('Session expirée. Rechargez la page avant de réessayer.');
                }
                if (isset($_POST['delete_announcement'])) {
                    $deleteId = (int) ($_POST['id_annonce'] ?? 0);
                    if ($deleteId < 1 || !$announcementModel->find($deleteId)) {
                        throw new \RuntimeException('Annonce introuvable.');
                    }
                    $announcementModel->delete($deleteId);
                    $_SESSION['flash_message'] = 'Annonce supprimée.';
                    header('Location: index.php?route=admin&page=announcements');
                    exit;
                }

                $titleInput = trim($_POST['titre'] ?? '');
                $contentInput = trim($_POST['contenu'] ?? '');
                $recipient = $_POST['destinataires'] ?? '';
                $status = $_POST['statut'] ?? 'PUBLIEE';
                $expiration = trim($_POST['date_expiration'] ?? '');

                if ($titleInput === '' || mb_strlen($titleInput) > 150 || $contentInput === '') {
                    throw new \RuntimeException('Le titre (150 caractères maximum) et le contenu sont obligatoires.');
                }
                if (!$announcementModel->validRecipient($recipient)) {
                    throw new \RuntimeException('Choisissez des destinataires valides.');
                }
                if (!in_array($status, ['BROUILLON', 'PUBLIEE'], true)) {
                    throw new \RuntimeException('Choisissez un statut valide.');
                }
                if ($expiration !== '') {
                    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $expiration);
                    if (!$date || $date->format('Y-m-d') !== $expiration) {
                        throw new \RuntimeException('La date d’expiration est invalide.');
                    }
                }
                $announcementData = [
                    'titre' => $titleInput,
                    'contenu' => $contentInput,
                    'destinataires' => $recipient,
                    'date_expiration' => $expiration,
                    'statut' => $status,
                ];

                if (isset($_POST['update_announcement'])) {
                    $updateId = (int) ($_POST['id_annonce'] ?? 0);
                    if ($updateId < 1 || !$announcementModel->find($updateId)) {
                        throw new \RuntimeException('Annonce introuvable.');
                    }
                    $announcementModel->update($updateId, $announcementData);
                    $_SESSION['flash_message'] = 'Annonce modifiée.';
                } else {
                    $announcementModel->create($announcementData);
                    $_SESSION['flash_message'] = $status === 'PUBLIEE' ? 'Annonce publiée.' : 'Brouillon enregistré.';
                }
                header('Location: index.php?route=admin&page=announcements');
                exit;
            } catch (PDOException $exception) {
                $announcementFormData = array_intersect_key($_POST, array_flip(['titre', 'contenu', 'destinataires', 'date_expiration', 'statut']));
                $error = str_contains($exception->getMessage(), 'Annonce') || str_contains($exception->getMessage(), 'annonce')
                    ? 'La table Annonce n’est pas installée. Exécutez SQL/migrations/001_create_annonce.sql dans phpMyAdmin.'
                    : 'Erreur lors de l’enregistrement de l’annonce.';
            } catch (\Throwable $exception) {
                $announcementFormData = array_intersect_key($_POST, array_flip(['titre', 'contenu', 'destinataires', 'date_expiration', 'statut']));
                $error = $exception->getMessage();
            }
        }

        // Ajouter un étudiant
        if (
    ($page === 'add_student' && $_SERVER['REQUEST_METHOD'] === 'POST') ||
    ($page === 'students' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_student']))
) {
            try {
                $account->createStudent($_POST);
                $message = 'Étudiant ajouté avec succès.';

            } catch (PDOException $e) {
                $studentFormData = array_intersect_key($_POST, array_flip(['nom_utilisateur', 'email', 'CNE', 'nom', 'prenom', 'date_naissance', 'telephone', 'adresse']));
                $error = $e->getCode() === '23000'
                    ? 'Cet email, nom d’utilisateur ou CNE existe déjà.'
                    : 'Erreur lors de l’ajout de l’étudiant.';

            } catch (\Throwable $e) {
                $studentFormData = array_intersect_key($_POST, array_flip(['nom_utilisateur', 'email', 'CNE', 'nom', 'prenom', 'date_naissance', 'telephone', 'adresse']));
                $error = 'Erreur lors de l’ajout de l’étudiant.';
            }
        }

        // Ajouter un enseignant depuis la page Enseignants
if (
    $page === 'teachers' &&
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['create_teacher'])
) {
    try {
        $account->createTeacher($_POST);
        $message = 'Enseignant ajouté avec succès.';

    } catch (PDOException $e) {
        $teacherFormData = array_intersect_key($_POST, array_flip(['nom_utilisateur', 'email', 'matricule', 'nom', 'prenom', 'telephone', 'specialite']));
        $error = $e->getCode() === '23000'
            ? 'Cet email, nom d’utilisateur ou matricule existe déjà.'
            : 'Erreur lors de l’ajout de l’enseignant.';

    } catch (\Throwable $e) {
        $teacherFormData = array_intersect_key($_POST, array_flip(['nom_utilisateur', 'email', 'matricule', 'nom', 'prenom', 'telephone', 'specialite']));
        $error = 'Erreur lors de l’ajout de l’enseignant.';
    }
}

        // Modifier un étudiant
        if ($page === 'edit_student') {
            $studentId = (int) ($_GET['id'] ?? 0);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    $account->updateStudent($studentId, $_POST);
                    $message = 'Étudiant modifié avec succès.';

                } catch (PDOException $e) {
                    $error = $e->getCode() === '23000'
                        ? 'Ce CNE existe déjà.'
                        : 'Erreur lors de la modification.';

                } catch (\Throwable $e) {
                    $error = 'Erreur lors de la modification.';
                }
            }

            $editStudent = $account->findStudent($studentId);

            if (!$editStudent) {
                $error = 'Étudiant introuvable.';
                $page = 'students';
            }
        }

        // Supprimer un étudiant
        if ($page === 'delete_student') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    $account->deleteStudent((int) ($_POST['id'] ?? 0));
                    $message = 'Étudiant supprimé avec succès.';

                } catch (\RuntimeException $e) {
                    $error = $e->getMessage();

                } catch (\Throwable $e) {
                    $error = 'Erreur lors de la suppression de l’étudiant.';
                }
            }

            $page = 'students';
        }

        // Modifier un enseignant
        if ($page === 'edit_teacher') {
            $teacherId = (int) ($_GET['id'] ?? 0);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    $account->updateTeacher($teacherId, $_POST);
                    $message = 'Enseignant modifié avec succès.';

                } catch (PDOException $e) {
                    $error = $e->getCode() === '23000'
                        ? 'Ce matricule existe déjà.'
                        : 'Erreur lors de la modification.';

                } catch (\Throwable $e) {
                    $error = 'Erreur lors de la modification.';
                }
            }

            $editTeacher = $account->findTeacher($teacherId);

            if (!$editTeacher) {
                $error = 'Enseignant introuvable.';
                $page = 'teachers';
            }
        }

        // Supprimer un enseignant
        if ($page === 'delete_teacher') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    $account->deleteTeacher((int) ($_POST['id'] ?? 0));
                    $message = 'Enseignant supprimé avec succès.';

                } catch (\RuntimeException $e) {
                    $error = $e->getMessage();

                } catch (\Throwable $e) {
                    $error = 'Erreur lors de la suppression de l’enseignant.';
                }
            }

            $page = 'teachers';
        }
        // Ajouter un élément académique
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $academicActions = [
        'departments' => [
            'field' => 'create_department',
            'method' => 'createDepartment',
            'success' => 'Département ajouté avec succès.'
        ],
        'formations' => [
            'field' => 'create_formation',
            'method' => 'createFormation',
            'success' => 'Formation ajoutée avec succès.'
        ],
        'filieres' => [
            'field' => 'create_filiere',
            'method' => 'createFiliere',
            'success' => 'Filière ajoutée avec succès.'
        ],
        'modules' => [
            'field' => 'create_module',
            'method' => 'createModule',
            'success' => 'Module ajouté avec succès.'
        ],
    ];

    if (isset($academicActions[$page])) {

        $action = $academicActions[$page];

        if (isset($_POST[$action['field']])) {

            try {
                $academicModel = new AdminDashboard();

                $academicModel->{$action['method']}($_POST);

                $_SESSION['flash_message'] = $action['success'];

                header('Location: index.php?route=admin&page=' . $page);
                exit;

            } catch (PDOException $e) {

                $error = $e->getCode() === '23000'
                    ? 'Ce code existe déjà ou une relation sélectionnée est invalide.'
                    : 'Erreur lors de l’ajout.';

            } catch (\Throwable $e) {

                $error = $e->getMessage();
            }
        }
    }
}
        $model = new AdminDashboard();
        // Options des formulaires académiques
$departmentOptions = $page === 'formations'
    ? $model->departmentOptions()
    : [];

$formationOptions = $page === 'filieres'
    ? $model->formationOptions()
    : [];
        // Ajouter un département
if (
    $page === 'departments' &&
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['create_department'])
) {
    try {
        $model = new AdminDashboard();
        $model->createDepartment($_POST);

        $_SESSION['flash_message'] = 'Département ajouté avec succès.';

        header('Location: index.php?route=admin&page=departments');
        exit;

    } catch (PDOException $e) {
        $error = $e->getCode() === '23000'
            ? 'Ce code département existe déjà.'
            : 'Erreur lors de l’ajout du département.';

    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }
}
        $adminProfile = $account->findAdminProfile(
    (int) $_SESSION['user_id']
);

$userName = trim(
    ($adminProfile['prenom'] ?? '') . ' ' .
    ($adminProfile['nom'] ?? '')
);
        $title = match ($page) {
            'edit_student' => 'Modifier un étudiant',
            'edit_teacher' => 'Modifier un enseignant',
            default => self::NAV[$page] ?? 'Administration'
        };

        $overview = $page === 'overview' ? $model->overview() : ['kpis' => [], 'charts' => []];
        $data = [
            'page'        => $page,
            'title'       => $title,
            'nav'         => self::NAV,
            'roleLabel'   => 'Administrateur',
            'roleTitle'   => 'Espace administration',
            'userName' => $userName,
            'stats'       => $overview['kpis'],
            'charts'      => $overview['charts'],
            'records'     => [],
            'columns'     => [],
            'message'     => $message,
            'error'       => $error,
            'profile'     => $adminProfile,
            'editStudent' => $editStudent,
            'editTeacher' => $editTeacher,
            'studentFormData' => $studentFormData,
            'teacherFormData' => $teacherFormData,
            'announcementFormData' => $announcementFormData,
            'departmentOptions' => $departmentOptions,
            'formationOptions' => $formationOptions,
        ];  

        if ($page === 'announcements') {
            $search = trim($_GET['q'] ?? '');
            $recipientFilter = $_GET['recipient'] ?? '';
            try {
                $data['announcements'] = $announcementModel->all($search, $recipientFilter);
            } catch (PDOException $exception) {
                $data['announcements'] = [];
                $data['error'] = 'La table Annonce n’est pas installée. Exécutez SQL/migrations/001_create_annonce.sql dans phpMyAdmin.';
            }
            $editId = (int) ($_GET['edit'] ?? 0);
            try {
                $data['announcementEdit'] = $editId > 0 ? $announcementModel->find($editId) : null;
            } catch (PDOException $exception) {
                $data['announcementEdit'] = null;
            }
            $data['announcementSearch'] = $search;
            $data['announcementRecipient'] = $recipientFilter;
            $data['announcementCsrfToken'] = $announcementCsrfToken;
            if ($editId > 0 && !$data['announcementEdit']) {
                $data['error'] = 'Annonce introuvable.';
            }
        }

        if (
            $page !== 'overview'
            && !in_array($page, [
                'announcements',
                'edit_student',
                'edit_teacher'
            ], true)
        ) {
            $table = $model->page($page);

            if ($table) {
                $data = array_merge($data, $table);
            }
        }

        $this->render('admin/page', $data, ['role' => 'ADMIN']);
    }
}
