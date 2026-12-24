
    <?php
    $studentFormData = $studentFormData ?? [];
    $teacherFormData = $teacherFormData ?? [];
    $e = static fn($value) => htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
    ?>

    <?php if (!empty($message)): ?>
        <div class="alert-success auto-message">
            <?= $e($message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert-error auto-message">
            <?= $e($error) ?>
        </div>
    <?php endif; ?>

    <script>
    document.querySelectorAll('.auto-message').forEach(message => {
        setTimeout(() => {
            message.style.opacity = '0';

            setTimeout(() => {
                message.remove();
            }, 400);
        }, 3000);
    });
    </script>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-open-modal]').forEach(button => {
            button.addEventListener('click', () => {
                const modal = document.getElementById(button.dataset.openModal);
                if (modal && !modal.open) modal.showModal();
            });
        });
        document.querySelectorAll('.admin-modal [data-close-modal]').forEach(button => {
            button.addEventListener('click', () => button.closest('dialog')?.close());
        });
        document.querySelectorAll('.admin-modal[data-open-on-load="true"]').forEach(modal => modal.showModal());
        document.querySelectorAll('.admin-modal').forEach(modal => {
            modal.addEventListener('click', event => {
                if (event.target === modal) modal.close();
            });
        });
    });
    </script>


    <?php if ($page === 'edit_student' && $editStudent): ?>

        <form method="POST" action="index.php?route=admin&page=edit_student&id=<?= (int) $_GET['id'] ?>">

            <label>CNE</label>
            <input type="text" name="CNE" value="<?= $e($editStudent['CNE']) ?>" required>

            <label>Nom</label>
            <input type="text" name="nom" value="<?= $e($editStudent['nom']) ?>" required>

            <label>Prénom</label>
            <input type="text" name="prenom" value="<?= $e($editStudent['prenom']) ?>" required>

            <label>Date de naissance</label>
            <input type="date" name="date_naissance" value="<?= $e($editStudent['date_naissance'] ?? '') ?>">

            <label>Téléphone</label>
            <input type="tel" name="telephone" value="<?= $e($editStudent['telephone'] ?? '') ?>">

            <label>Adresse</label>
            <textarea name="adresse"><?= $e($editStudent['adresse'] ?? '') ?></textarea>

            <button type="submit">Enregistrer les modifications</button>
        </form>


    <?php elseif ($page === 'edit_teacher' && $editTeacher): ?>

        <form method="POST" action="index.php?route=admin&page=edit_teacher&id=<?= (int) $_GET['id'] ?>">

            <label>Matricule</label>
            <input type="text" name="matricule" value="<?= $e($editTeacher['matricule']) ?>" required>

            <label>Nom</label>
            <input type="text" name="nom" value="<?= $e($editTeacher['nom']) ?>" required>

            <label>Prénom</label>
            <input type="text" name="prenom" value="<?= $e($editTeacher['prenom']) ?>" required>

            <label>Téléphone</label>
            <input type="tel" name="telephone" value="<?= $e($editTeacher['telephone'] ?? '') ?>">

            <label>Spécialité</label>
            <input type="text" name="specialite" value="<?= $e($editTeacher['specialite'] ?? '') ?>">

            <button type="submit">Enregistrer les modifications</button>
        </form>


    

<?php elseif ($page === 'profile'): ?>

    <?php if ($profile): ?>

        <section class="profile-card">

            <section class="profile-section">
                <h3>Informations du compte</h3>

                <div class="profile-field">
                    <label>ID</label>
                    <p><?= $e($profile['id_utilisateur'] ?? '—') ?></p>
                </div>

                <div class="profile-field">
                    <label>Nom d’utilisateur</label>
                    <p><?= $e($profile['nom_utilisateur'] ?? '—') ?></p>
                </div>

                <div class="profile-field">
                    <label>Email</label>
                    <p><?= $e($profile['email'] ?? '—') ?></p>
                </div>
            </section>

            <section class="profile-section">
                <h3>Sécurité</h3>

                <form method="POST"
                      action="index.php?route=admin&page=profile">

                    <input type="hidden"
                           name="change_password"
                           value="1">

                    <div class="profile-field">
                        <label for="current_password">Mot de passe actuel</label>
                        <input type="password"
                               id="current_password"
                               name="current_password"
                               autocomplete="current-password"
                               required>
                    </div>

                    <div class="profile-field">
                        <label for="new_password">Nouveau mot de passe</label>
                        <input type="password"
                               id="new_password"
                               name="new_password"
                               minlength="8"
                               autocomplete="new-password"
                               required>
                    </div>

                    <div class="profile-field">
                        <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                        <input type="password"
                               id="confirm_password"
                               name="confirm_password"
                               minlength="8"
                               autocomplete="new-password"
                               required>
                    </div>

                    <button type="submit">Changer le mot de passe</button>
                </form>
            </section>

        </section>

    <?php else: ?>

        <p>Profil administrateur introuvable.</p>

    <?php endif; ?>




    <?php elseif ($page === 'overview'): ?>
        <section class="dashboard-welcome">
            <div><span class="dashboard-eyebrow">SYNTHÈSE ACADÉMIQUE</span>
                <h2>Bonjour, <?= $e($userName) ?></h2>
                <p>Les indicateurs et graphiques sont calculés à partir des données enregistrées.</p>
            </div><span class="dashboard-welcome-mark" aria-hidden="true">✦</span>
        </section>

        <section class="dashboard-kpi-grid" aria-label="Indicateurs principaux">
            <?php foreach ($stats as $stat): ?>
                <article class="dashboard-kpi-card">
                    <span class="dashboard-kpi-icon" aria-hidden="true"><?= $e($stat['icon']) ?></span>
                    <span class="dashboard-kpi-label"><?= $e($stat['label']) ?></span>
                    <strong><?= $stat['value'] === null ? '—' : $e(is_float($stat['value']) ? number_format($stat['value'], 2, ',', ' ') : number_format((int) $stat['value'], 0, ',', ' ')) ?></strong>
                    <?php if ($stat['label'] === 'Moyenne générale / 20'): ?><small>Notes validées, normalisées sur 20</small><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>

        
<section class="dashboard-charts admin-dashboard-charts" aria-label="Statistiques académiques">
    <?php
    $chartTitle = 'Étudiants par filière';
    $chartSubtitle = 'Inscriptions validées · étudiants distincts';
    $chartType = 'bar';
    $chartItems = $charts['studentsByFiliere'] ?? [];
    require dirname(__DIR__) . '/shared/bar-chart.php';

    $chartTitle = 'Inscriptions par année universitaire';
    $chartSubtitle = 'Toutes les inscriptions enregistrées';
    $chartType = 'line';
    $chartItems = $charts['registrationsByYear'] ?? [];
    require dirname(__DIR__) . '/shared/bar-chart.php';

    $chartTitle = 'Distribution des notes';
    $chartSubtitle = 'Notes validées normalisées sur 20';
    $chartType = 'bar';
    $chartItems = $charts['gradeDistribution'] ?? [];
    require dirname(__DIR__) . '/shared/bar-chart.php';

    $chartTitle = 'Moyenne par module';
    $chartSubtitle = 'Moyenne pondérée, ramenée sur 20';
    $chartType = 'bar';
    $chartItems = $charts['averageByModule'] ?? [];
    require dirname(__DIR__) . '/shared/bar-chart.php';

    $chartTitle = 'Évaluations par type';
    $chartSubtitle = 'Répartition des évaluations enregistrées';
    $chartType = 'donut';
    $chartItems = $charts['evaluationsByType'] ?? [];
    require dirname(__DIR__) . '/shared/bar-chart.php';

    $chartTitle = 'Notes par statut';
    $chartSubtitle = 'Notes validées et brouillons';
    $chartType = 'donut';
    $chartItems = $charts['gradesByStatus'] ?? [];
    require dirname(__DIR__) . '/shared/bar-chart.php';
    ?>
</section>


    <?php elseif ($page === 'announcements'): ?>
        <?php $announcementEdit = $announcementEdit ?? null; ?>
        <?php $announcementValues = array_merge($announcementEdit ?? [], $announcementFormData ?? []); ?>
        <section class="announcement-admin-intro">
            <div><span class="dashboard-eyebrow">COMMUNICATION</span><h2>Annonces</h2>
                <p>Les annonces publiées ne sont visibles que par les rôles sélectionnés.</p></div>
            <?php if ($announcementEdit): ?><a class="dashboard-primary-button" href="index.php?route=admin&amp;page=announcements">＋ Envoyer une annonce</a><?php else: ?><button type="button" class="dashboard-primary-button" data-open-modal="announcement-modal">＋ Envoyer une annonce</button><?php endif; ?>
        </section>
        <dialog class="admin-modal" id="announcement-modal" data-open-on-load="<?= $announcementEdit || !empty($error) ? 'true' : 'false' ?>" aria-labelledby="announcement-modal-title">
            <div class="admin-modal-header"><div><span class="dashboard-eyebrow">COMMUNICATION</span><h2 id="announcement-modal-title"><?= $announcementEdit ? 'Modifier l’annonce' : 'Nouvelle annonce' ?></h2><p>Rédigez votre message et choisissez ses destinataires.</p></div><button class="admin-modal-close" type="button" data-close-modal aria-label="Fermer">×</button></div>
            <form class="announcement-form" method="POST" action="index.php?route=admin&amp;page=announcements<?= $announcementEdit ? '&amp;edit=' . (int) $announcementEdit['id_annonce'] : '' ?>">
                <input type="hidden" name="csrf_token" value="<?= $e($announcementCsrfToken) ?>">
                <?php if ($announcementEdit): ?><input type="hidden" name="id_annonce" value="<?= (int) $announcementEdit['id_annonce'] ?>"><input type="hidden" name="update_announcement" value="1"><?php else: ?><input type="hidden" name="create_announcement" value="1"><?php endif; ?>
                <label for="announcement-title">Titre</label>
                <input id="announcement-title" name="titre" type="text" maxlength="150" required value="<?= $e($announcementValues['titre'] ?? '') ?>">
                <label for="announcement-content">Contenu</label>
                <textarea id="announcement-content" name="contenu" rows="5" required><?= $e($announcementValues['contenu'] ?? '') ?></textarea>
                <div class="announcement-form-row">
                    <div><label for="announcement-recipients">Destinataires</label>
                        <select id="announcement-recipients" name="destinataires" required>
                            <?php foreach (['ETUDIANT'=>'Étudiants uniquement','ENSEIGNANT'=>'Enseignants uniquement','TOUS'=>'Étudiants et enseignants'] as $value=>$label): ?>
                                <option value="<?= $e($value) ?>" <?= ($announcementValues['destinataires'] ?? 'TOUS') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div><label for="announcement-expiration">Date d’expiration <span>(facultative)</span></label>
                        <input id="announcement-expiration" name="date_expiration" type="date" value="<?= $e($announcementValues['date_expiration'] ?? '') ?>">
                    </div>
                    <div><label for="announcement-status">Statut</label>
                        <select id="announcement-status" name="statut"><option value="PUBLIEE" <?= ($announcementValues['statut'] ?? 'PUBLIEE') === 'PUBLIEE' ? 'selected' : '' ?>>Publiée</option><option value="BROUILLON" <?= ($announcementValues['statut'] ?? '') === 'BROUILLON' ? 'selected' : '' ?>>Brouillon</option></select>
                    </div>
                </div>
                <div class="announcement-form-actions"><button type="submit" class="dashboard-primary-button"><?= $announcementEdit ? 'Enregistrer les modifications' : 'Publier l’annonce' ?></button><?php if ($announcementEdit): ?><a class="admin-modal-cancel" href="index.php?route=admin&amp;page=announcements">Annuler</a><?php else: ?><button type="button" class="admin-modal-cancel" data-close-modal>Annuler</button><?php endif; ?></div>
            </form>
        </dialog>

        <section class="announcement-list-section">
            <div class="announcement-list-heading"><div><h2>Annonces existantes</h2><p><?= count($announcements) ?> résultat(s)</p></div>
                <form class="announcement-filters" method="GET" action="index.php"><input type="hidden" name="route" value="admin"><input type="hidden" name="page" value="announcements">
                    <input type="search" name="q" placeholder="Rechercher une annonce" value="<?= $e($announcementSearch) ?>" aria-label="Rechercher une annonce">
                    <select name="recipient" aria-label="Filtrer par destinataire"><option value="">Tous les destinataires</option><?php foreach (['ETUDIANT'=>'Étudiants','ENSEIGNANT'=>'Enseignants','TOUS'=>'Tous'] as $value=>$label): ?><option value="<?= $e($value) ?>" <?= $announcementRecipient === $value ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select>
                    <button type="submit">Filtrer</button>
                </form>
            </div>
            <?php if (!$announcements): ?><p class="announcement-empty">Aucune annonce ne correspond à cette recherche.</p><?php else: ?>
                <div class="announcement-admin-list">
                    <?php foreach ($announcements as $announcement): ?>
                        <article class="announcement-admin-card">
                            <div class="announcement-admin-card-main"><div class="announcement-card-meta"><span class="announcement-audience"><?= $e($announcement['destinataires'] === 'ETUDIANT' ? 'Étudiants' : ($announcement['destinataires'] === 'ENSEIGNANT' ? 'Enseignants' : 'Étudiants + enseignants')) ?></span><span class="announcement-status <?= $announcement['statut'] === 'PUBLIEE' ? 'is-published' : 'is-draft' ?>"><?= $e($announcement['statut'] === 'PUBLIEE' ? 'Publiée' : 'Brouillon') ?></span></div>
                                <h3><?= $e($announcement['titre']) ?></h3><p><?= nl2br($e($announcement['contenu'])) ?></p>
                                <small><?= $announcement['date_publication'] ? 'Publication : ' . $e(date('d/m/Y à H:i', strtotime($announcement['date_publication']))) : 'Pas encore publiée' ?><?= $announcement['date_expiration'] ? ' · Expire le ' . $e(date('d/m/Y', strtotime($announcement['date_expiration']))) : '' ?></small>
                            </div><div class="announcement-actions"><a href="index.php?route=admin&amp;page=announcements&amp;edit=<?= (int) $announcement['id_annonce'] ?>">Modifier</a><form method="POST" action="index.php?route=admin&amp;page=announcements" onsubmit="return confirm('Supprimer cette annonce ?');"><input type="hidden" name="csrf_token" value="<?= $e($announcementCsrfToken) ?>"><input type="hidden" name="id_annonce" value="<?= (int) $announcement['id_annonce'] ?>"><button type="submit" name="delete_announcement" value="1">Supprimer</button></form></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>


    <?php elseif ($page === 'students'): ?>

        <div class="admin-page-toolbar"><div><span class="dashboard-eyebrow">GESTION ACADÉMIQUE</span><p>Comptes et dossiers étudiants</p></div><button type="button" class="dashboard-primary-button" data-open-modal="student-modal">＋ Ajouter un étudiant</button></div>
        <dialog class="admin-modal admin-record-modal" id="student-modal" data-open-on-load="<?= !empty($error) ? 'true' : 'false' ?>" aria-labelledby="student-modal-title">
            <div class="admin-modal-header"><div><span class="dashboard-eyebrow">NOUVEAU DOSSIER</span><h2 id="student-modal-title">Ajouter un étudiant</h2><p>Créez son compte et renseignez ses informations académiques.</p></div><button class="admin-modal-close" type="button" data-close-modal aria-label="Fermer">×</button></div>
            <form action="index.php?route=admin&page=students" method="POST">
                <input type="hidden" name="create_student" value="1">

                <h3>Informations du compte</h3>

                <label for="nom_utilisateur">Nom d'utilisateur</label>
                <input type="text" id="nom_utilisateur" name="nom_utilisateur" required value="<?= $e($studentFormData['nom_utilisateur'] ?? '') ?>">

                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required value="<?= $e($studentFormData['email'] ?? '') ?>">

                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>

                <h3>Informations de l'étudiant</h3>

                <label for="CNE">CNE</label>
                <input type="text" id="CNE" name="CNE" required value="<?= $e($studentFormData['CNE'] ?? '') ?>">

                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" required value="<?= $e($studentFormData['nom'] ?? '') ?>">

                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" required value="<?= $e($studentFormData['prenom'] ?? '') ?>">

                <label for="date_naissance">Date de naissance</label>
                <input type="date" id="date_naissance" name="date_naissance" value="<?= $e($studentFormData['date_naissance'] ?? '') ?>">

                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" value="<?= $e($studentFormData['telephone'] ?? '') ?>">

                <label for="adresse">Adresse</label>
                <textarea id="adresse" name="adresse"><?= $e($studentFormData['adresse'] ?? '') ?></textarea>

                <div class="announcement-form-actions"><button type="submit" class="dashboard-primary-button">Ajouter l’étudiant</button><button type="button" class="admin-modal-cancel" data-close-modal>Annuler</button></div>
            </form>
        </dialog>

        <?php if (empty($records)): ?>

            <p>Aucun étudiant disponible.</p>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <th><?= $e($column) ?></th>
                        <?php endforeach; ?>

                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <td><?= $e($record[$column] ?? '') ?></td>
                            <?php endforeach; ?>

                            <td>
                                <a href="index.php?route=admin&page=edit_student&id=<?= (int) $record['id_etudiant'] ?>">
                                    Modifier
                                </a>

                                <form method="POST"
                                    action="index.php?route=admin&page=delete_student"
                                    onsubmit="return confirm('Voulez-vous vraiment supprimer cet étudiant ?');">

                                    <input type="hidden" name="id" value="<?= (int) $record['id_etudiant'] ?>">

                                    <button type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>


    <?php elseif ($page === 'teachers'): ?>

        <div class="admin-page-toolbar"><div><span class="dashboard-eyebrow">GESTION ACADÉMIQUE</span><p>Comptes et dossiers enseignants</p></div><button type="button" class="dashboard-primary-button" data-open-modal="teacher-modal">＋ Ajouter un enseignant</button></div>
        <dialog class="admin-modal admin-record-modal" id="teacher-modal" data-open-on-load="<?= !empty($error) ? 'true' : 'false' ?>" aria-labelledby="teacher-modal-title">
            <div class="admin-modal-header"><div><span class="dashboard-eyebrow">NOUVEAU DOSSIER</span><h2 id="teacher-modal-title">Ajouter un enseignant</h2><p>Créez son compte puis complétez ses informations professionnelles.</p></div><button class="admin-modal-close" type="button" data-close-modal aria-label="Fermer">×</button></div>
            <form method="POST" action="index.php?route=admin&page=teachers">
                <input type="hidden" name="create_teacher" value="1">

                <h3>Informations du compte</h3>

                <label>Nom d'utilisateur</label>
                <input type="text" name="nom_utilisateur" required value="<?= $e($teacherFormData['nom_utilisateur'] ?? '') ?>">

                <label>Email</label>
                <input type="email" name="email" required value="<?= $e($teacherFormData['email'] ?? '') ?>">

                <label>Mot de passe</label>
                <input type="password" name="password" required>

                <h3>Informations de l'enseignant</h3>

                <label>Matricule</label>
                <input type="text" name="matricule" required value="<?= $e($teacherFormData['matricule'] ?? '') ?>">

                <label>Nom</label>
                <input type="text" name="nom" required value="<?= $e($teacherFormData['nom'] ?? '') ?>">

                <label>Prénom</label>
                <input type="text" name="prenom" required value="<?= $e($teacherFormData['prenom'] ?? '') ?>">

                <label>Téléphone</label>
                <input type="tel" name="telephone" value="<?= $e($teacherFormData['telephone'] ?? '') ?>">

                <label>Spécialité</label>
                <input type="text" name="specialite" value="<?= $e($teacherFormData['specialite'] ?? '') ?>">

                <div class="announcement-form-actions"><button type="submit" class="dashboard-primary-button">Ajouter l’enseignant</button><button type="button" class="admin-modal-cancel" data-close-modal>Annuler</button></div>
            </form>
        </dialog>

        <?php if (empty($records)): ?>

            <p>Aucun enseignant disponible.</p>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <th><?= $e($column) ?></th>
                        <?php endforeach; ?>

                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <td><?= $e($record[$column] ?? '') ?></td>
                            <?php endforeach; ?>

                            <td>
                                <a href="index.php?route=admin&page=edit_teacher&id=<?= (int) $record['id_enseignant'] ?>">
                                    Modifier
                                </a>

                                <form method="POST"
                                    action="index.php?route=admin&page=delete_teacher"
                                    onsubmit="return confirm('Voulez-vous vraiment supprimer cet enseignant ?');">

                                    <input type="hidden" name="id" value="<?= (int) $record['id_enseignant'] ?>">

                                    <button type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>


    <?php else: ?>

    
<?php
$academicPages = [
    'departments' => [
        'button' => 'Ajouter un département',
        'title' => 'Ajouter un département',
        'field' => 'create_department',
        'submit' => 'Ajouter le département',
    ],
    'formations' => [
        'button' => 'Ajouter une formation',
        'title' => 'Ajouter une formation',
        'field' => 'create_formation',
        'submit' => 'Ajouter la formation',
    ],
    'filieres' => [
        'button' => 'Ajouter une filière',
        'title' => 'Ajouter une filière',
        'field' => 'create_filiere',
        'submit' => 'Ajouter la filière',
    ],
    'modules' => [
        'button' => 'Ajouter un module',
        'title' => 'Ajouter un module',
        'field' => 'create_module',
        'submit' => 'Ajouter le module',
    ],
];
?>

<?php if (isset($academicPages[$page])): ?>

    <?php $academicForm = $academicPages[$page]; ?>

    <div class="admin-page-toolbar">
        <div>
            <span class="dashboard-eyebrow">GESTION ACADÉMIQUE</span>
            <p><?= $e($title) ?></p>
        </div>

        <button type="button"
                class="dashboard-primary-button"
                data-open-modal="academic-modal">
            ＋ <?= $e($academicForm['button']) ?>
        </button>
    </div>

    <dialog class="admin-modal admin-record-modal"
            id="academic-modal"
            data-open-on-load="<?= !empty($error) ? 'true' : 'false' ?>"
            aria-labelledby="academic-modal-title">

        <div class="admin-modal-header">
            <div>
                <span class="dashboard-eyebrow">NOUVEAU DOSSIER</span>
                <h2 id="academic-modal-title">
                    <?= $e($academicForm['title']) ?>
                </h2>
                <p>Renseignez les informations demandées.</p>
            </div>

            <button class="admin-modal-close"
                    type="button"
                    data-close-modal
                    aria-label="Fermer">×</button>
        </div>

        <form method="POST"
              action="index.php?route=admin&page=<?= $e($page) ?>">

            <input type="hidden"
                   name="<?= $e($academicForm['field']) ?>"
                   value="1">

            <?php if ($page === 'departments'): ?>

                <label for="code-dept">Code département</label>
                <input type="text" id="code-dept"
                       name="code_dept" maxlength="20" required>

                <label for="nom-dept">Nom du département</label>
                <input type="text" id="nom-dept"
                       name="nom_dept" maxlength="100" required>

            <?php elseif ($page === 'formations'): ?>

                <label for="id-departement">Département</label>
                <select id="id-departement"
                        name="id_departement" required>
                    <option value="">Choisir un département</option>
                    <?php foreach ($departmentOptions as $department): ?>
                        <option value="<?= (int) $department['id_departement'] ?>">
                            <?= $e($department['nom_dept']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="code-formation">Code formation</label>
                <input type="text" id="code-formation"
                       name="code_formation" maxlength="20" required>

                <label for="nom-formation">Nom de la formation</label>
                <input type="text" id="nom-formation"
                       name="nom_formation" maxlength="150" required>

                <label for="niveau-formation">Niveau</label>
                <input type="text" id="niveau-formation"
                       name="niveau" maxlength="50" required>

            <?php elseif ($page === 'filieres'): ?>

                <label for="id-formation">Formation</label>
                <select id="id-formation"
                        name="id_formation" required>
                    <option value="">Choisir une formation</option>
                    <?php foreach ($formationOptions as $formation): ?>
                        <option value="<?= (int) $formation['id_formation'] ?>">
                            <?= $e($formation['nom_formation']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="code-filiere">Code filière</label>
                <input type="text" id="code-filiere"
                       name="code_filiere" maxlength="20" required>

                <label for="nom-filiere">Nom de la filière</label>
                <input type="text" id="nom-filiere"
                       name="nom_filiere" maxlength="150" required>

            <?php elseif ($page === 'modules'): ?>

                <label for="code-module">Code module</label>
                <input type="text" id="code-module"
                       name="code_module" maxlength="20" required>

                <label for="nom-module">Nom du module</label>
                <input type="text" id="nom-module"
                       name="nom_module" maxlength="150" required>

            <?php endif; ?>

            <label for="academic-description">Description</label>
            <textarea id="academic-description"
                      name="description"
                      rows="4"></textarea>

            <div class="announcement-form-actions">
                <button type="submit"
                        class="dashboard-primary-button">
                    <?= $e($academicForm['submit']) ?>
                </button>

                <button type="button"
                        class="admin-modal-cancel"
                        data-close-modal>
                    Annuler
                </button>
            </div>

        </form>
    </dialog>

<?php endif; ?>



        <?php if (empty($records)): ?>

            <p>Aucune donnée disponible.</p>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <th><?= $e($column) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <td><?= $e($record[$column] ?? '') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    <?php endif; ?>
