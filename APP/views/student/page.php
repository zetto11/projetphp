
<?php

$e = static fn($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$records = $records ?? [];
$columns = $columns ?? [];
$announcements = $announcements ?? [];
$tableClass = $tableClass ?? '';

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

            setTimeout(() => message.remove(), 500);
        }, 3000);
    });
});
</script>

<?php if (empty($profile)): ?>

    <?php
    $emptyTitle = 'Profil académique introuvable';
    $emptyMessage = 'Aucun profil étudiant associé à ce compte.';
    require dirname(__DIR__) . '/shared/empty-state.php';
    ?>

<?php elseif ($page === 'overview'): ?>

    <!-- ACCUEIL ÉTUDIANT -->

    <section class="student-welcome">
        <div class="welcome">

            <div class="welcome-content">

                <span class="eyebrow">VOTRE ESPACE</span>

                <h2>
                    Bonjour, <?= $e($profile['prenom']) ?> !
                </h2>

                <p>
                    Bienvenue sur votre espace étudiant CampusFlow.
                    Retrouvez facilement vos modules, vos notes
                    et toutes les informations concernant
                    votre parcours universitaire.
                </p>

            </div>

            <div class="welcome-icon">✦</div>

        </div>
    </section>

    <?php
    $studentKpis = $dashboardData['kpis'] ?? [];
    $studentCharts = $dashboardData['charts'] ?? [];
    $upcomingEvaluations = $dashboardData['upcomingEvaluations'] ?? [];
    $recentGrades = $dashboardData['recentGrades'] ?? [];
    ?>

    <section class="student-kpi-grid" aria-label="Vos indicateurs académiques">
        <?php foreach ([
            ['Modules suivis', $studentKpis['modules'] ?? 0, '▤', ''],
            ['Évaluations à venir', $studentKpis['upcoming'] ?? 0, '◷', 'amber'],
            ['Notes validées', $studentKpis['grades'] ?? 0, '✓', 'green'],
            ['Moyenne générale', $studentKpis['average'] ?? null, '◉', 'purple'],
        ] as [$label, $value, $icon, $tone]): ?>
            <article class="student-kpi-card">
                <span class="student-kpi-icon <?= $e($tone) ?>" aria-hidden="true"><?= $e($icon) ?></span>
                <div>
                    <span><?= $e($label) ?></span>
                    <strong><?= $value === null ? '—' : $e($label === 'Moyenne générale' ? number_format((float) $value, 2, ',', ' ') : number_format((int) $value, 0, ',', ' ')) ?><?= $label === 'Moyenne générale' && $value !== null ? '<small class="student-kpi-unit"> / 20</small>' : '' ?></strong>
                    <small><?= $label === 'Moyenne générale' ? 'Calculée depuis vos notes validées' : 'Données de votre dossier pédagogique' ?></small>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="dashboard-charts student-charts" aria-label="Graphiques de votre activité académique">
        <?php
        $chartTitle = 'Moyenne par module';
        $chartSubtitle = 'Notes ramenées sur 20';
        $chartType = 'bar';
        $chartItems = $studentCharts['averageByModule'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';

        $chartTitle = 'Résultats par évaluation';
        $chartSubtitle = 'Vos notes validées sur 20';
        $chartType = 'line';
        $chartItems = $studentCharts['gradesByEvaluation'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';

        $chartTitle = 'Évaluations par type';
        $chartSubtitle = 'Répartition de vos évaluations';
        $chartType = 'donut';
        $chartItems = $studentCharts['evaluationsByType'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';

        $chartTitle = 'Évaluations à venir';
        $chartSubtitle = 'Évaluations sans note, par mois';
        $chartType = 'bar';
        $chartItems = $studentCharts['upcomingByMonth'] ?? [];
        require dirname(__DIR__) . '/shared/bar-chart.php';
        ?>
    </section>

    <section class="student-dashboard-lists" aria-label="Votre activité récente">
        <article class="student-dashboard-panel">
            <header><div><span class="eyebrow">AGENDA</span><h2>Prochaines évaluations</h2></div><a href="index.php?route=student&amp;page=evaluations">Voir les évaluations</a></header>
            <?php if (empty($upcomingEvaluations)): ?>
                <p class="student-empty-note">Aucune évaluation à venir n’est enregistrée.</p>
            <?php else: ?>
                <ul class="student-agenda-list">
                    <?php foreach ($upcomingEvaluations as $evaluation): $date = !empty($evaluation['date_evaluation']) ? strtotime($evaluation['date_evaluation']) : false; ?>
                        <li>
                            <time datetime="<?= $e($evaluation['date_evaluation'] ?? '') ?>"><strong><?= $date ? date('d', $date) : '—' ?></strong><span><?= $date ? $e(strtoupper(date('M', $date))) : 'DATE' ?></span></time>
                            <div><strong><?= $e($evaluation['nom_module'] ?? '') ?></strong><span><?= $e($evaluation['libelle'] ?? '') ?></span></div>
                            <span class="student-type-pill"><?= $e($evaluation['type_evaluation'] ?? '') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="student-dashboard-panel">
            <header><div><span class="eyebrow">RÉSULTATS</span><h2>Notes récentes</h2></div><a href="index.php?route=student&amp;page=grades">Voir toutes les notes</a></header>
            <?php if (empty($recentGrades)): ?>
                <p class="student-empty-note">Aucune note validée n’est enregistrée.</p>
            <?php else: ?>
                <ul class="student-recent-grade-list">
                    <?php foreach ($recentGrades as $grade): ?>
                        <li><div><strong><?= $e($grade['nom_module'] ?? $grade['code_module'] ?? '') ?></strong><span><?= $e($grade['evaluation'] ?? '') ?> · <?= !empty($grade['date_saisie']) ? $e(date('d/m/Y', strtotime($grade['date_saisie']))) : '' ?></span></div><b><?= $e(number_format((float) ($grade['resultat_sur_20'] ?? 0), 2, ',', ' ')) ?><small> / 20</small></b></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </section>
<?php elseif ($page === 'modules'): ?>

    <!-- MES MODULES -->

    <section class="student-modules">

        <div class="student-modules-heading">

            <div>
                <h2>Mes modules</h2>
                <p>Découvrez les modules de votre formation.</p>
            </div>

            <span class="student-module-count">
                <?= count($records) ?> modules
            </span>

        </div>

        <div class="student-module-grid">

            <?php if (!empty($records)): ?>

                <?php foreach ($records as $module): ?>

                    <article class="student-module-card">

                        <div class="student-module-top">

                            <div class="student-module-icon">
                                ▤
                            </div>

                            <span class="student-semester">
                                <?= $e($module['semestre'] ?? '') ?>
                            </span>

                        </div>

                        <div class="student-module-body">

                            <h3>
                                <?= $e($module['nom_module'] ?? '') ?>
                            </h3>

                            <div class="student-module-teacher">

                                <span class="teacher-icon">♙</span>

                                <div>
                                    <small>Enseignant</small>

                                    <p>
                                        <?= $e(
                                            !empty($module['enseignant'])
                                                ? $module['enseignant']
                                                : 'Non affecté'
                                        ) ?>
                                    </p>
                                </div>

                            </div>

                        </div>

                        <div class="student-module-footer">
                            <span>CampusFlow</span>
                            <span class="module-arrow">→</span>
                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-inline">
                    Aucun module disponible pour le moment.
                </div>

            <?php endif; ?>

        </div>

    </section>

<?php elseif ($page === 'profile'): ?>

    <!-- MON PROFIL -->

    <div class="profile-card">

        <section class="profile-section">

            <h3>Informations personnelles</h3>

            <div class="profile-field">
                <label>CNE</label>
                <p><?= $e($profile['CNE']) ?></p>
            </div>

            <div class="profile-field">
                <label>Nom</label>
                <p><?= $e($profile['nom']) ?></p>
            </div>

            <div class="profile-field">
                <label>Prénom</label>
                <p><?= $e($profile['prenom']) ?></p>
            </div>

            <div class="profile-field">
                <label>Date de naissance</label>
                <p><?= $e($profile['date_naissance']) ?></p>
            </div>

        </section>

        <section class="profile-section">

            <h3>Mes coordonnées</h3>

            <div class="profile-field">
                <label>Téléphone</label>
                <p>
                    <?= $e($profile['telephone'] ?: 'Non renseigné') ?>
                </p>
            </div>

            <div class="profile-field">
                <label>Adresse</label>
                <p>
                    <?= $e($profile['adresse'] ?: 'Non renseignée') ?>
                </p>
            </div>

        </section>

        <section class="profile-section">

            <h3>Sécurité</h3>

            <form
                method="POST"
                action="index.php?route=student&page=profile"
                id="password-form"
            >

                <input
                    type="hidden"
                    name="change_password"
                    value="1"
                >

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





<?php elseif ($page === 'grades'): ?>

    <!-- MES NOTES -->

    <?php
    $semesterGroups = [
        '1ère année DEUG' => [1, 2],
        '2ème année DEUG' => [3, 4],
        'Licence' => [5, 6],
        '1ère année Master' => [7, 8],
        '2ème année Master' => [9, 10],
    ];

    $level = trim($level ?? '');
    $allowedSemesters = $semesterGroups[$level] ?? [];

    $semesters = [];

    foreach ($allowedSemesters as $number) {
        $semesters[$number] = [];
    }

    foreach ($records as $record) {
        $number = (int) ($record['numero_semestre'] ?? 0);

        if (isset($semesters[$number])) {
            $semesters[$number][] = $record;
        }
    }
    ?>

    <section class="student-page-heading">
        <span class="dashboard-eyebrow">RÉSULTATS ACADÉMIQUES</span>
        <h2>Mes notes</h2>
        <p>Consultez vos notes finales par module et par semestre.</p>
    </section>

    <?php if (empty($allowedSemesters)): ?>

        <div class="empty-inline">
            Niveau de formation non reconnu. Vérifiez votre formation.
        </div>

    <?php else: ?>

        <?php foreach ($semesters as $number => $modules): ?>

            <section class="student-grades-semester">

                <h3>Semestre <?= $number ?></h3>

                <div class="table-container student-grades-table-wrap">
    <table class="student-academic-table student-grades-table">
        <colgroup>
            <col class="grade-module-column">
            <col class="grade-note-column">
            <col class="grade-result-column">
        </colgroup>

                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>Note finale</th>
                                <th>Résultat</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($modules)): ?>

                                <?php foreach ($modules as $module): ?>

                                    <?php
                                    $grade = $module['valeur'] ?? null;

                                    if ($grade === null) {
                                        $result = '—';
                                        $resultClass = '';
                                    } elseif ((float) $grade >= 10) {
                                        $result = 'V';
                                        $resultClass = 'grade-valid';
                                    } elseif ((float) $grade >= 5) {
                                        $result = 'RATT';
                                        $resultClass = 'grade-retake';
                                    } else {
                                        $result = 'NV';
                                        $resultClass = 'grade-failed';
                                    }
                                    ?>

                                    <tr>
                                        <td>
                                            <strong>
                                                <?= $e($module['nom_module']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?php if ($grade !== null): ?>
                                                <strong>
                                                    <?= $e(number_format(
                                                        (float) $grade,
                                                        2,
                                                        ',',
                                                        ' '
                                                    )) ?>/20
                                                </strong>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <strong class="<?= $e($resultClass) ?>">
                                                <?= $e($result) ?>
                                            </strong>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="3">
                                        Aucun module disponible pour ce semestre.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>
                    </table>
                </div>

            </section>

        <?php endforeach; ?>

    <?php endif; ?>


<?php elseif ($page === 'announcements'): ?>

    <!-- ANNONCES -->

    <section class="student-page-heading">

        <span class="dashboard-eyebrow">
            VIE DE L’ÉTABLISSEMENT
        </span>

        <h2>Annonces</h2>

        <p>
            Messages publiés par l’administration pour les étudiants
            et l’ensemble de la communauté pédagogique.
        </p>

    </section>

    <section class="student-announcements">

        <div class="student-table-summary">

            <span>
                <?= count($announcements) ?> annonce(s)
            </span>

            <span>
                Destinées aux étudiants ou à tous
            </span>

        </div>

        <?php require dirname(__DIR__) . '/shared/announcement-feed.php'; ?>

    </section>

<?php else: ?>

    <!-- AUTRES PAGES -->

    <?php if (!empty($records)): ?>

        <?php require dirname(__DIR__) . '/shared/table.php'; ?>

    <?php else: ?>

        <div class="empty-inline">
            Aucune donnée à afficher pour le moment.
        </div>

    <?php endif; ?>

<?php endif; ?>

