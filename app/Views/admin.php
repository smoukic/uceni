<section class="panel learning-panel">
    <a class="back" href="/rodic">Rodičovská sekce</a>
    <h1>Správa aplikace</h1>
    <h2>Pozvánka pro rodiče</h2>
    <p>Kód slouží k aktivaci rodičovského účtu. Platí 24 hodin a lze ho použít jednou.</p>
    <form method="post" action="/sprava">
        <?php csrf() ?>
        <button class="btn primary" name="action" value="guardian-activation">Vytvořit pozvánku pro rodiče</button>
    </form>
    <?php if ($activation !== null): ?>
        <div class="stack" data-guardian-activation>
            <label for="guardian-activation-code">Aktivační kód</label>
            <input id="guardian-activation-code" value="<?= e($activation) ?>" readonly spellcheck="false">
            <button type="button" data-copy-activation hidden>Zkopírovat kód</button>
            <p role="status" data-copy-status>Kód se zobrazuje jen teď. Předejte ho rodiči pro aktivaci na /rodic.</p>
        </div>
        <script src="/guardian-activation.js" defer></script>
    <?php endif ?>
    <h2>Ročníky hráče</h2>
    <form class="stack" method="get">
        <label>Přezdívka hráče <input name="hledat" value="<?= e($search) ?>" maxlength="20" required></label>
        <button class="btn secondary">Vyhledat</button>
    </form>
    <?php if ($search !== '' && !$learners): ?><p>Řetězci neodpovídá žádný hráč.</p><?php endif ?>
    <?php foreach ($learners as $id => $name): ?>
        <details class="reward-editor"><summary><?= e($name) ?></summary>
            <?php $gradeSetting = $settings[$id]; $learnerId = $id; ?>
            <?php require __DIR__ . '/grade-form.php'; ?>
        </details>
    <?php endforeach ?>
</section>
<section class="panel learning-panel" id="propojeni">
    <h2>Propojení žáků a rodičů</h2>
    <?php if ($students && $guardians): ?>
        <form method="post" action="/sprava" class="stack">
            <?php csrf() ?>
            <label>Žák
                <select name="child_id" required>
                    <option value="">Vyberte žáka</option>
                    <?php foreach ($students as $id => $name): ?><option value="<?= e($id) ?>"><?= e($name) ?></option><?php endforeach ?>
                </select>
            </label>
            <label>Rodič
                <select name="guardian_id" required>
                    <option value="">Vyberte rodiče</option>
                    <?php foreach ($guardians as $entry): ?><option value="<?= e($entry['id']) ?>"><?= e($entry['handle']) ?></option><?php endforeach ?>
                </select>
            </label>
            <button class="btn primary" name="action" value="assign-guardian">Propojit žáka s rodičem</button>
        </form>
    <?php else: ?>
        <p>Pro propojení potřebujete existující žákovský a rodičovský účet.</p>
    <?php endif ?>
    <h3>Všechna propojení</h3>
    <?php if ($links): ?>
        <ul class="history-list">
            <?php foreach ($links as $link): ?>
                <li><span>Žák <strong><?= e($link['child']) ?></strong></span><span>Rodič <strong><?= e($link['guardian']) ?></strong></span></li>
            <?php endforeach ?>
        </ul>
    <?php else: ?>
        <p>Zatím tu nejsou žádná propojení.</p>
    <?php endif ?>
</section>
<section class="panel learning-panel" id="spravci">
    <h2>Správci</h2>
    <?php
    $operators = array_filter($guardians, static fn (array $entry): bool => (bool) $entry['operator']);
    $parents = array_diff_key($guardians, $operators);
    ?>
    <ul class="history-list">
        <?php foreach ($operators as $entry): ?><li><?= e($entry['handle']) ?></li><?php endforeach ?>
    </ul>
    <?php if ($parents): ?>
        <p>Nový správce získá plný přístup do správy aplikace.</p>
        <form method="post" action="/sprava" class="stack">
            <?php csrf() ?>
            <label>Rodičovský účet
                <select name="guardian_handle" required>
                    <option value="">Vyberte rodiče</option>
                    <?php foreach ($parents as $entry): ?><option value="<?= e($entry['handle']) ?>"><?= e($entry['handle']) ?></option><?php endforeach ?>
                </select>
            </label>
            <button class="btn primary" name="action" value="grant-operator">Přidat správce</button>
        </form>
    <?php else: ?>
        <p>Všechny rodičovské účty už mají roli správce.</p>
    <?php endif ?>
</section>
<section class="panel learning-panel">
    <h2>Katalog virtuálních odměn</h2>
    <p>U vlastněných odměn se zachovává typ. Deaktivované odměny lze dál používat, pokud už byly zakoupené.</p>
    <?php $categories = ['avatar' => 'Avatar', 'frame' => 'Rámeček', 'title' => 'Titul', 'theme' => 'Motiv', 'pin' => 'Ozdoba']; ?>
    <?php foreach ($products + ['' => ['avatar', '', '', '', true]] as $id => [$category, $title, $value, $price, $active]): ?>
        <details class="reward-editor"><summary><?= $id ? e($title) . ' · ' . e($price) . ' mincí' . ($active ? '' : ' · skryto') : 'Přidat odměnu' ?></summary>
            <form method="post" class="stack">
                <?php csrf() ?>
                <label>ID <input name="item" value="<?= e($id) ?>" pattern="[a-z0-9\-]{2,40}" required <?= $id ? 'readonly' : '' ?>></label>
                <label>Typ <select name="category"><?php foreach ($categories as $key => $label): ?><option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></label>
                <label>Název <input name="title" value="<?= e($title) ?>" maxlength="80" required></label>
                <label>Hodnota <input name="value" value="<?= e($value) ?>" maxlength="32" required></label>
                <small>Pro avatar a ozdobu použijte emoji, pro titul text. Rámeček má kód mint, gold, rose nebo sky. Motiv má kód forest, night, berry nebo ocean.</small>
                <label>Cena <input name="cost" type="number" min="1" max="100000" value="<?= e($price) ?>" required></label>
                <label class="inline-check"><input name="active" type="checkbox" value="1" <?= $active ? 'checked' : '' ?>> Zobrazit v obchodě</label>
                <button class="btn primary" name="action" value="cosmetic">Uložit odměnu</button>
            </form>
        </details>
    <?php endforeach ?>
</section>
