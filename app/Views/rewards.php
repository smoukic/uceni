<?php $categories = ['avatar' => 'Avatar', 'frame' => 'Rámeček', 'title' => 'Titul', 'theme' => 'Motiv', 'pin' => 'Ozdoba profilu']; ?>
<section class="panel learning-panel">
    <h1>Odměny</h1>
    <p>Za zvládnuté učivo získáváš XP i mince. Mince můžeš utratit, XP ti zůstávají.</p>
    <?php require __DIR__ . '/learning-stats.php'; ?>
</section>

<section class="panel learning-panel narrow">
    <h2>Vlastní profilová fotka</h2>
    <?php if ($photoStatus === null): ?>
        <p>Odemkni vlastní fotku za <strong><?= LearningStore::PHOTO_COST ?> mincí</strong> nebo zdarma po <strong><?= LearningStore::PHOTO_VISIT_DAYS ?> dnech návštěv v řadě</strong>. Další výměny jsou zdarma.</p>
        <?php if ($photoVisitStreak >= LearningStore::PHOTO_VISIT_DAYS): ?>
            <p>Máš splněnou sérii návštěv. První fotku můžeš uložit zdarma.</p>
        <?php else: ?>
            <p>Nejdelší série návštěv: <?= e($photoVisitStreak) ?> z <?= LearningStore::PHOTO_VISIT_DAYS ?> dnů. Při placeném odemčení se mince odečtou až po uložení fotky.</p>
        <?php endif ?>
    <?php else: ?>
        <p>Vlastní fotku máš odemčenou. Můžeš ji kdykoli zdarma změnit.</p>
    <?php endif ?>
    <p>Fotku uvidíš jen ve svém přihlášeném profilu.</p>
    <?php if (!empty($photoStatus['uploaded'])): ?>
        <span class="profile-avatar"><img src="/profil/fotka" alt="Tvoje profilová fotka"></span>
        <form method="post" class="learning-actions">
            <?php csrf() ?><input type="hidden" name="item" value="<?= LearningStore::PHOTO_ITEM ?>">
            <?php if (($equipped['avatar'] ?? null) !== LearningStore::PHOTO_ITEM): ?>
                <button class="btn secondary" name="action" value="equip">Použít fotku</button>
            <?php endif ?>
            <button class="btn secondary" name="action" value="delete-photo">Odstranit fotku</button>
        </form>
    <?php endif ?>
    <?php if ($photoStatus !== null || $photoVisitStreak >= LearningStore::PHOTO_VISIT_DAYS || $summary['balance'] >= LearningStore::PHOTO_COST): ?>
        <form method="post" enctype="multipart/form-data" class="stack" id="profile-photo-form">
            <?php csrf() ?><input type="hidden" name="action" value="photo">
            <label>Vybrat fotku <input type="file" name="photo" accept="image/*" required></label>
            <p role="status" id="profile-photo-status"></p>
            <button class="btn primary"><?= $photoStatus === null ? 'Odemknout a uložit fotku' : 'Uložit fotku' ?></button>
        </form>
        <script src="/profile-photo.js" defer></script>
    <?php else: ?>
        <p>Na odemčení ti chybí <?= e(LearningStore::PHOTO_COST - $summary['balance']) ?> mincí.</p>
    <?php endif ?>
</section>

<section class="panel learning-panel">
    <h2>Obchod</h2>
    <ul class="reward-grid">
        <?php foreach ($cosmetics as $id => [$category, $title, $value, $cost, $available]): ?>
            <?php $purchased = in_array($id, $owned, true); $active = ($equipped[$category] ?? null) === $id; ?>
            <?php $portrait = $category === 'avatar' && str_starts_with($value, 'portrait-'); ?>
            <?php if (!$purchased && !$available) { continue; } ?>
            <li>
                <span class="reward-preview <?= $portrait ? e($value) : ($category === 'frame' ? e('frame-' . $value) : ($category === 'theme' ? e('swatch-' . $value) : '')) ?>" aria-hidden="true"><?= $portrait ? '' : (in_array($category, ['avatar', 'pin'], true) ? e($value) : '✦') ?></span>
                <small><?= $portrait ? 'Exkluzivní portrét' : e($categories[$category]) ?></small>
                <h3><?= e($title) ?></h3>
                <p><?= $active ? 'Používáš' : ($purchased ? 'Zakoupeno' : e($cost) . ' mincí') ?></p>
                <form method="post">
                    <?php csrf() ?><input type="hidden" name="item" value="<?= e($id) ?>">
                    <button class="btn <?= $purchased ? 'secondary' : 'primary' ?>" name="action" value="<?= $active ? 'remove' : ($purchased ? 'equip' : 'buy') ?>" <?= !$purchased && $summary['balance'] < $cost ? 'disabled' : '' ?>><?= $active ? 'Přestat používat' : ($purchased ? 'Použít' : 'Koupit') ?></button>
                </form>
            </li>
        <?php endforeach ?>
    </ul>
</section>
<section class="panel learning-panel">
    <h2>Propojení rodiče</h2>
    <p>Propojené účty <?= e($guardianCount) ?> z <?= LearningStore::MAX_GUARDIANS ?>.</p>
    <?php if ($guardianCount < LearningStore::MAX_GUARDIANS): ?>
        <p>Zadej kód od rodiče. Po propojení uvidí tvůj pokrok.</p>
        <form class="stack" method="post">
            <?php csrf() ?><label>Kód <input name="code" required maxlength="24" autocomplete="off"></label>
            <button class="btn secondary" name="action" value="link">Propojit účty</button>
        </form>
    <?php endif ?>
    <h2>Odměny od rodičů</h2>
    <?php if (!$rewards): ?>
        <p>Zatím tu nejsou žádné odměny od rodičů.</p>
    <?php else: ?>
        <ul class="reward-grid">
            <?php foreach ($rewards as $reward): ?>
                <li><h3><?= e($reward['title']) ?></h3><p><?= e($reward['cost']) ?> mincí</p>
                    <form method="post">
                        <?php csrf() ?><input type="hidden" name="item" value="<?= e($reward['id']) ?>">
                        <input type="hidden" name="request" value="<?= bin2hex(random_bytes(16)) ?>">
                        <button class="btn primary" name="action" value="claim" <?= $reward['open'] || $summary['balance'] < $reward['cost'] ? 'disabled' : '' ?>><?= $reward['open'] ? 'Žádost probíhá' : 'Požádat o odměnu' ?></button>
                    </form>
                </li>
            <?php endforeach ?>
        </ul>
        <p class="muted">Při žádosti mince rezervujeme. Pokud rodič žádost zamítne, vrátí se ti.</p>
    <?php endif ?>
</section>

<section class="panel learning-panel">
    <h2>Historie odměn a mincí</h2>
    <?php require __DIR__ . '/reward-history.php'; ?>
</section>
