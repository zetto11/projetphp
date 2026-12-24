<?php $e = static fn($value) => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8'); ?>
<?php if (empty($announcements)): ?>
    <div class="announcement-empty">Aucune annonce publiée ne vous est destinée pour le moment.</div>
<?php else: ?>
    <div class="announcement-feed">
        <?php foreach ($announcements as $announcement): ?>
            <article class="announcement-feed-card">
                <div class="announcement-feed-meta">
                    <span><?= $e($announcement['destinataires'] === 'TOUS' ? 'Étudiants et enseignants' : ($announcement['destinataires'] === 'ETUDIANT' ? 'Étudiants' : 'Enseignants')) ?></span>
                    <?php if (!empty($announcement['date_publication'])): ?><time datetime="<?= $e($announcement['date_publication']) ?>"><?= $e(date('d/m/Y à H:i', strtotime($announcement['date_publication']))) ?></time><?php endif; ?>
                </div>
                <h2><?= $e($announcement['titre']) ?></h2>
                <p><?= nl2br($e($announcement['contenu'])) ?></p>
                <?php if (!empty($announcement['date_expiration'])): ?><small class="announcement-expiry">Expire le <?= $e(date('d/m/Y', strtotime($announcement['date_expiration']))) ?></small><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
