<?php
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
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.auto-message').forEach(message => {
        setTimeout(() => {
            message.style.transition = 'opacity 0.5s ease';
            message.style.opacity = '0';

            setTimeout(() => {
                message.remove();
            }, 500);
        }, 3000);
    });
});
</script>


<?php if (!$profile): ?>

    <?php
    $emptyTitle = 'Profil académique introuvable';
    $emptyMessage = 'Le compte connecté n’a pas encore de profil associé dans la table Enseignant.';
    require dirname(__DIR__) . '/shared/empty-state.php';
    ?>


<?php elseif ($page === 'overview'): ?>
    <?php
    $kpiCards = [
        ['Mes modules', $stats['modules'] ?? 0, '▤', 'Modules distincts qui me sont attribués'],
        ['Étudiants concernés', $stats['students'] ?? 0, '♙', 'Étudiants inscrits'],
        ['Notes saisies', $stats['grades'] ?? 0, '✓', 'Notes finales enregistrées'],
        ['Notes restantes', $stats['missing'] ?? 0, '…', 'Étudiants sans note finale'],
        [
            'Moyenne générale / 20',
            ($stats['average'] ?? null) === null
                ? '—'
                : number_format($stats['average'], 2, ',', ' '),
            '◉',
            'Moyenne pondérée par les coefficients des modules'
        ],
    ];
    ?>
    <section class="dashboard-welcome professor-welcome">
        <div><span class="dashboard-eyebrow">SUIVI PÉDAGOGIQUE</span>
            <h2>Bonjour, <?= $e($profile['prenom']) ?></h2>
            <p>Une vue actualisée de vos enseignements, étudiants et notes.</p>
        </div><a class="dashboard-primary-button" href="index.php?route=professor&amp;page=modules">Consulter mes modules</a>
    </section>

    <section class="dashboard-kpi-grid professor-kpi-grid" aria-label="Mes indicateurs">
        <?php foreach ($kpiCards as [$label, $value, $icon, $hint]): ?>
            <article class="dashboard-kpi-card"><span class="dashboard-kpi-icon" aria-hidden="true"><?= $e($icon) ?></span><span class="dashboard-kpi-label"><?= $e($label) ?></span><strong><?= $e($value) ?></strong><small><?= $e($hint) ?></small></article>
        <?php endforeach; ?>
    </section>

    <section class="dashboard-charts professor-charts" aria-label="Statistiques de mes enseignements">
        <?php
        $chartTitle = 'Étudiants par module'; $chartSubtitle = 'Étudiants inscrits distincts'; $chartType = 'bar'; $chartItems = $charts['studentsByModule'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Distribution des notes'; $chartSubtitle = 'Notes finales sur 20'; $chartType = 'bar'; $chartItems = $charts['gradeDistribution'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Moyenne par module'; $chartSubtitle = 'Moyenne finale pondérée par coefficient'; $chartType = 'bar'; $chartItems = $charts['averageByModule'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        $chartTitle = 'Saisie des notes'; $chartSubtitle = 'Notes enregistrées et emplacements restants'; $chartType = 'donut'; $chartItems = $charts['gradeProgress'];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        ?>
    </section>

    <section class="professor-activities">
        <header><div><h2>Activités récentes</h2><p>Dernières notes finales enregistrées.</p></div></header>
        <?php if (empty($activities)): ?><p class="empty-inline">Aucune activité datée pour vos enseignements.</p><?php else: ?>
            <ul><?php foreach ($activities as $activity): ?><li><span class="activity-mark" aria-hidden="true">✓</span><div><strong><?= $e($activity['type']) ?> · <?= $e($activity['code_module']) ?></strong><span><?= $e($activity['detail']) ?><?= !empty($activity['description']) ? ' — ' . $e($activity['description']) : '' ?></span></div><time><?= $e(date('d/m/Y', strtotime($activity['date_activite']))) ?></time></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </section>


<?php elseif ($page === 'profile'): ?>

    <div class="profile-card">

        <!-- Informations personnelles : lecture seule -->
        <section class="profile-section">

            <h3>Informations personnelles</h3>

            <div class="profile-field">
                <label>Nom</label>
                <p><?= $e($profile['nom'] ?? '') ?></p>
            </div>

            <div class="profile-field">
                <label>Prénom</label>
                <p><?= $e($profile['prenom'] ?? '') ?></p>
            </div>

            <div class="profile-field">
                <label>Matricule</label>
                <p><?= $e($profile['matricule'] ?? '') ?></p>
            </div>

            <div class="profile-field">
                <label>Téléphone</label>
                <p><?= $e($profile['telephone'] ?: 'Non renseigné') ?></p>
            </div>

            <div class="profile-field">
                <label>Spécialité</label>
                <p><?= $e($profile['specialite'] ?: 'Non renseignée') ?></p>
            </div>

        </section>


        <!-- Changement de mot de passe -->
        <section class="profile-section">

            <h3>Sécurité</h3>

            <form
                method="POST"
                action="index.php?route=professor&page=profile"
                id="password-form"
            >

                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="change_password" value="1">

                <div class="profile-field">
                    <label for="current_password">
                        Mot de passe actuel
                    </label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="profile-field">
                    <label for="new_password">
                        Nouveau mot de passe
                    </label>

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="profile-field">
                    <label for="confirm_password">
                        Confirmer le nouveau mot de passe
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit">
                    Changer le mot de passe
                </button>

            </form>

        </section>

    </div>


<?php elseif ($page === 'notifications'): ?>
    <?php $notificationCount = count($announcements); ?>
    <section class="notifications-heading">
        <div><span class="dashboard-eyebrow">COMMUNICATION</span><h2>Notifications</h2><p>Annonces envoyées par l’administration · <?= (int) $announcementUnreadCount ?> non lue(s)</p></div>
        <form method="GET" action="index.php"><input type="hidden" name="route" value="professor"><input type="hidden" name="page" value="notifications">
            <label for="notification-filter">Afficher</label><select id="notification-filter" name="filter" onchange="this.form.submit()"><option value="all" <?= $announcementFilter === 'all' ? 'selected' : '' ?>>Toutes les annonces</option><option value="unread" <?= $announcementFilter === 'unread' ? 'selected' : '' ?>>Non lues uniquement</option></select><noscript><button type="submit">Filtrer</button></noscript>
        </form>
    </section>
    <?php if (!$announcements): ?><p class="announcement-empty"><?= $announcementFilter === 'unread' ? 'Vous avez lu toutes les annonces qui vous sont destinées.' : 'Aucune annonce publiée ne vous est destinée pour le moment.' ?></p><?php else: ?>
        <div class="announcement-feed professor-notification-feed">
            <?php foreach ($announcements as $announcement): ?>
                <article class="announcement-feed-card<?= empty($announcement['est_lue']) ? ' is-unread' : ' is-read' ?>">
                    <div class="announcement-feed-meta"><span><?= empty($announcement['est_lue']) ? '<span class="notification-new">Nouvelle</span>' : 'Lue' ?></span><span><?= $e($announcement['destinataires'] === 'TOUS' ? 'Enseignants et étudiants' : 'Enseignants') ?></span>
                        <?php if (!empty($announcement['date_publication'])): ?><time datetime="<?= $e($announcement['date_publication']) ?>"><?= $e(date('d/m/Y à H:i', strtotime($announcement['date_publication']))) ?></time><?php endif; ?>
                    </div>
                    <h2><?= $e($announcement['titre']) ?></h2><p><?= nl2br($e($announcement['contenu'])) ?></p>
                    <?php if (empty($announcement['est_lue'])): ?><form method="POST" action="index.php?route=professor&amp;page=notifications"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="id_annonce" value="<?= (int) $announcement['id_annonce'] ?>"><input type="hidden" name="filter" value="<?= $e($announcementFilter) ?>"><button type="submit" name="mark_announcement_read" value="1">Marquer comme lue</button></form><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>


<?php else: ?>

    <?php if ($page === 'grades'): ?>

    <section class="professor-page-heading">
        <div>
            <span class="dashboard-eyebrow">SUIVI DES RÉSULTATS</span>
            <h2>Notes finales</h2>
            <p>Saisissez une note finale sur 20 pour chaque étudiant.</p>
        </div>
    </section>

    <form class="professor-filter-bar" method="GET" action="index.php">
        <input type="hidden" name="route" value="professor">
        <input type="hidden" name="page" value="grades">

        <label for="grade-teaching">
            Module
            <select id="grade-teaching" name="id_enseignement">
                <option value="0">Choisir un module</option>

                <?php foreach ($assignedModules as $teaching): ?>
                    <option
                        value="<?= (int) $teaching['id_enseignement'] ?>"
                        <?= (int) $selectedTeachingId === (int) $teaching['id_enseignement'] ? 'selected' : '' ?>
                    >
                        <?= $e($teaching['code_module'] . ' · ' . $teaching['nom_module'] . ' · ' . $teaching['annee'] . ' · ' . $teaching['semestre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label for="grade-search">
            Rechercher un étudiant
            <input
                id="grade-search"
                type="search"
                name="q"
                value="<?= $e($gradeSearch) ?>"
                placeholder="Nom, prénom ou CNE"
            >
        </label>

        <button class="dashboard-primary-button" type="submit">
            Afficher
        </button>
    </form>

    <?php if ((int) $selectedTeachingId > 0): ?>

        <form
            class="grade-form professor-grade-form"
            method="POST"
            action="index.php?route=professor&amp;page=grades"
        >
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id_enseignement" value="<?= (int) $selectedTeachingId ?>">

            <div class="grade-form-heading">
                <div>
                    <h3>Saisie des notes finales</h3>
                    <p>Barème : 20 points. Les notes existantes seront mises à jour.</p>
                </div>
            </div>

            <?php if (!empty($records)): ?>

                <div class="professor-grade-table-wrapper">
                    <table class="professor-data-table">
                        <thead>
                            <tr>
                                <th>CNE</th>
                                <th>Étudiant</th>
                                <th>Note finale / 20</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($records as $student): ?>
                                <tr>
                                    <td><?= $e($student['CNE']) ?></td>
                                    <td><?= $e($student['etudiant']) ?></td>
                                    <td>
                                        <input
                                            type="number"
                                            name="grades[<?= (int) $student['id_inscription'] ?>]"
                                            min="0"
                                            max="20"
                                            step="0.01"
                                            value="<?= ($student['valeur'] ?? null) === null ? '' : $e($student['valeur']) ?>"
                                            placeholder="Saisir la note"
                                        >
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <button type="submit" name="save_grades" value="1">
                    Enregistrer toutes les notes
                </button>

            <?php else: ?>

                <p class="empty-inline">
                    Aucun étudiant trouvé pour cet enseignement.
                </p>

            <?php endif; ?>
        </form>

    <?php else: ?>

        <p class="empty-inline">
            Sélectionnez un module pour afficher les étudiants et saisir leurs notes.
        </p>

    <?php endif; ?>

    <?php endif; ?>

    <?php if ($page === 'modules'): ?>
        <section class="professor-page-heading"><div><span class="dashboard-eyebrow">MES ENSEIGNEMENTS</span><h2>Mes modules</h2><p>Modules attribués à votre compte, avec leur année, semestre et coefficient.</p></div></section>
        <?php if (!$records): ?><p class="empty-inline">Aucun module ne vous a été attribué pour le moment.</p><?php else: ?>
            <div class="professor-module-grid">
                <?php foreach ($records as $module): ?><article class="professor-module-card">
                    <header class="professor-module-card-head"><span class="professor-module-icon" aria-hidden="true">▤</span><span class="module-code"><?= $e($module['code_module']) ?></span><span class="status-pill"><?= $e($module['statut']) ?></span></header>
                    <div class="professor-module-card-body"><p class="professor-module-track"><?= $e($module['nom_filiere']) ?></p><h3><?= $e($module['nom_module']) ?></h3><p class="professor-module-period"><?= $e($module['annee']) ?> <span>·</span> <?= $e($module['semestre']) ?></p></div>
                    <footer class="professor-module-card-footer"><span>Coefficient <strong><?= $e($module['coefficient_module']) ?></strong></span><button type="button" data-open-modal="module-students-<?= (int) $module['id_enseignement'] ?>">Voir les étudiants <span aria-hidden="true">→</span></button></footer>
                </article><?php endforeach; ?>
            </div>
            <?php foreach ($records as $module): $moduleId = (int) $module['id_enseignement']; $moduleRoster = $moduleStudents[$moduleId] ?? []; ?>
                <dialog class="admin-modal professor-students-modal" id="module-students-<?= $moduleId ?>" aria-labelledby="module-students-title-<?= $moduleId ?>">
                    <div class="admin-modal-header"><div><span class="dashboard-eyebrow"><?= $e($module['code_module']) ?> · <?= $e($module['nom_filiere']) ?></span><h2 id="module-students-title-<?= $moduleId ?>">Étudiants du module</h2><p><?= $e($module['nom_module']) ?> · <?= $e($module['annee']) ?> · <?= $e($module['semestre']) ?> · <?= count($moduleRoster) ?> étudiant(s)</p></div><button class="admin-modal-close" type="button" data-close-module-modal aria-label="Fermer">×</button></div>
                    <?php if (!$moduleRoster): ?><p class="module-students-empty">Aucun étudiant inscrit et validé pour cet enseignement.</p><?php else: ?>
                        <div class="module-students-list"><div class="module-students-row module-students-labels"><span>Étudiant</span><span>CNE</span><span>Adresse e-mail</span></div><?php foreach ($moduleRoster as $student): ?><div class="module-students-row"><strong><?= $e($student['prenom'] . ' ' . $student['nom']) ?></strong><span><?= $e($student['CNE']) ?></span><a href="mailto:<?= $e($student['email']) ?>"><?= $e($student['email']) ?></a></div><?php endforeach; ?></div>
                    <?php endif; ?>
                </dialog>
            <?php endforeach; ?>
            <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-open-modal]').forEach(button => button.addEventListener('click', () => document.getElementById(button.dataset.openModal)?.showModal()));
                document.querySelectorAll('[data-close-module-modal]').forEach(button => button.addEventListener('click', () => button.closest('dialog')?.close()));
                document.querySelectorAll('.professor-students-modal').forEach(modal => modal.addEventListener('click', event => { if (event.target === modal) modal.close(); }));
            });
            </script>
        <?php endif; ?>
   <?php else: ?>

    <?php if ($page !== 'grades'): ?>

        <section class="professor-page-heading">
            <div>
                <span class="dashboard-eyebrow">MES DONNÉES PÉDAGOGIQUES</span>
                <h2><?= $e($title) ?></h2>
            </div>
        </section>

        <?php if ($page === 'students'): ?>
            <form class="professor-filter-bar" method="GET" action="index.php">
                <input type="hidden" name="route" value="professor">
                <input type="hidden" name="page" value="students">

                <label>
                    Enseignement
                    <select name="id_enseignement">
                        <option value="0">Tous mes enseignements</option>

                        <?php foreach ($assignedModules as $teaching): ?>
                            <option
                                value="<?= (int) $teaching['id_enseignement'] ?>"
                                <?= $studentTeaching === (int) $teaching['id_enseignement'] ? 'selected' : '' ?>
                            >
                                <?= $e($teaching['code_module'] . ' · ' . $teaching['nom_filiere'] . ' · ' . $teaching['annee'] . ' · ' . $teaching['semestre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    Rechercher
                    <input
                        type="search"
                        name="q"
                        value="<?= $e($studentSearch) ?>"
                        placeholder="Nom, prénom ou CNE"
                    >
                </label>

                <button class="dashboard-primary-button" type="submit">
                    Rechercher
                </button>
            </form>
        <?php endif; ?>

        <?php if ($page === 'evaluations'): ?>
            <p class="page-helper">
                Les évaluations sont en lecture seule dans les droits actuels de l’application.
            </p>
        <?php endif; ?>

        <?php
        $tableClass = 'professor-data-table professor-table-' . $page;
        require dirname(__DIR__) . '/shared/table.php';
        ?>

    <?php endif; ?>

<?php endif; ?>
<?php endif; ?>