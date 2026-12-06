<?php
declare(strict_types=1);

require __DIR__ . '/../app/Learning/Accounts.php';
require __DIR__ . '/../app/Learning/Curriculum.php';
require __DIR__ . '/../app/Learning/Recovery.php';
require __DIR__ . '/../app/Learning/LearningStore.php';
require __DIR__ . '/../app/Models/Store.php';

function check(bool $valid, string $test): void
{
    if (!$valid) {
        throw new RuntimeException($test);
    }
}

$database = tempnam(sys_get_temp_dir(), 'uceni-');
try {
    $db = new PDO('sqlite:' . $database);
    // Exercise an upgrade with legacy tables before creating the new schema.
    $db->exec("CREATE TABLE players(id INTEGER PRIMARY KEY, handle TEXT, password TEXT, school TEXT, team TEXT);
        CREATE TABLE medals(player INTEGER, level INTEGER, xp INTEGER, PRIMARY KEY(player, level));
        CREATE TABLE word_medals(player INTEGER, level INTEGER, xp INTEGER, PRIMARY KEY(player, level));
        INSERT INTO players VALUES (10, 'legacy', 'hash', 'school', NULL);
        INSERT INTO medals VALUES (10, 0, 100);
        INSERT INTO word_medals VALUES (10, 0, 100);");
    $store = new Store($database);
    $learn = $store->learning;
    check($learn->summary(10)['xp'] === 200 && $learn->summary(10)['balance'] === 20, 'Legacy XP and coins imported once');
    check($store->accounts->grade(10)['ceiling'] === 6, 'Legacy access preserved');
    check($store->accounts->initializeGrade(10, 3) && !$store->accounts->initializeGrade(10, 9), 'One-time learner grade selection');
    check(!$store->accounts->setGrade(10, 4, 3) && $store->accounts->setGrade(10, 3, 5), 'Grade scope and override');
    $learn->visit(10);
    $learn->visit(10);
    check($learn->summary(10)['xp'] === 205, 'Daily visit grants XP once');

    $curriculum = new Curriculum(__DIR__ . '/../app/Content');
    $courses = $items = $recordings = 0;
    foreach ($curriculum->catalog as $subject => $entry) {
        [$first, $last] = $entry['years'] ?? [1, 9];
        check(array_keys($entry['grades']) === range($first, $last), "$subject has all expected grades");
        foreach ($entry['grades'] as $grade => $_) {
            $course = $curriculum->course($subject, (string) $grade);
            $courses++;
            check(count($course['missions']) >= 2, 'Grade course has missions');
            if ($subject === 'cestina') {
                $literature = $course['topics']['literatura'][1] ?? [];
                check(count($literature) >= 2, "Literature has two lessons for grade $grade");
                foreach ($literature as $mission) {
                    check($course['missions'][$mission]['independent'], 'Literature can be started without clearing earlier grammar');
                }
            }
            foreach ($course['items'] as $id => $item) {
                $items++;
                $answer = $item['answer'];
                if ($item['type'] === 'match') {
                    $response = array_values($answer);
                } elseif ($item['type'] === 'order') {
                    $tiles = array_map('strtolower', $item['options']);
                    $response = [];
                    foreach (explode(' ', strtolower(rtrim($answer, '.!?'))) as $word) {
                        $index = array_search($word, $tiles, true);
                        check($index !== false, "$id includes all required tiles");
                        $response[] = (string) $index;
                        unset($tiles[$index]);
                    }
                } else {
                    $response = ((array) $answer)[0];
                }
                check(Curriculum::check($item, $response), "Accepted answer for $subject/$grade/$id");
                check(!Curriculum::check($item, 'not-a-valid-answer'), "Invalid answer for $subject/$grade/$id");
                if (in_array($item['type'], ['listen', 'dictation'], true)) {
                    $recordings++;
                    $file = __DIR__ . '/../public/audio/' . $course['directory'] . "/$id.m4a";
                    check(is_file($file) && filesize($file) > 1024, "Audio exists for $id");
                }
            }
        }
    }
    check(!Curriculum::check(['type' => 'dictation', 'answer' => 'Ema má míč.'], 'ema ma mic'), 'Dictation checks case, marks and punctuation');
    check(Curriculum::check(['type' => 'math', 'answer' => '1/2'], '2/4'), 'Equivalent fractions');
    check(Curriculum::check(['type' => 'math', 'answer' => '0,7'], '0.70'), 'Decimal separator and scale');

    $course = $curriculum->course('anglictina', '6');
    $learn->recordResult(10, $course, 'lesson:be', 100, 'a');
    $learn->recordResult(10, $course, 'lesson:be', 100, 'a');
    $learn->recordResult(10, $course, 'mission:start', 100, 'b');
    $before = $learn->summary(10);
    $reset = $learn->missionResetPreview(10, $course, 'start');
    check(!$learn->resetMission(10, $course, 'start', 'wrong'), 'Invalid quote rejected');
    check($learn->resetMission(10, $course, 'start', $reset['key']), 'Chapter reset');
    check(!$learn->resetMission(10, $course, 'start', $reset['key']), 'Duplicate reset rejected');
    check($learn->summary(10)['xp'] === $before['xp'], 'Chapter reset preserves earned XP');
    $db->exec("INSERT INTO suspended_xp VALUES (10, 'course:anglictina/6:lesson:be')");
    check($learn->summary(10)['xp'] === $before['xp'], 'XP from older resets counts again');
    check($learn->recordResult(10, $course, 'lesson:be', 100, 'c') === 0, 'Repeated lesson earns no XP');
    check($learn->recordResult(10, $course, 'mission:start', 100, 'd') === 0, 'Repeated mission earns no XP');
    check($learn->summary(10)['xp'] === $before['xp'] && $learn->summary(10)['balance'] === $before['balance'], 'Remastery preserves XP and coin balance');
    check(!$learn->resetMission(10, $course, 'start', $reset['key']), 'Old quote cannot restart a remastered chapter');
    check(count($learn->recentAttempts(10)) === 4, 'Attempt history survives reset');
    $revision = $learn->courseRevision(10, $course['id']);
    check($learn->skipMission(10, $course, 'routine') && isset($learn->skippedMissions(10, $course['id'])['routine']), 'Skipped mission is stored');
    check(!isset($learn->results(10, $course['id'])['mission:routine']) && $learn->summary(10)['xp'] === $before['xp'], 'Skip creates no test result or XP');
    check($learn->resetMission(10, $course, 'routine', null) && !$learn->skippedMissions(10, $course['id']), 'Parent reset removes a skip');
    check($learn->recordResult(10, $course, 'mission:routine', 100, 'stale', $revision) === null, 'Stale student session cannot write its result after reset');
    check($learn->resetCzech(10, 0, false, '100') && $store->progress(10) === [], 'Word mission progress resets');
    check($store->challengeXp(10, false) === 100 && $learn->summary(10)['xp'] === $before['xp'], 'Word mission XP stays on the map and in the total');
    $learn->awardCzech(10, 0, 100, false);
    check($learn->summary(10)['xp'] === $before['xp'] && $learn->summary(10)['balance'] === $before['balance'], 'Repeated word mission earns no XP or coins');

    $photoStore = new Store(':memory:');
    $photoPlayer = $photoStore->register('photo-test', 'sample-password', 3);
    $photos = $photoStore->learning;
    check(!$photos->saveProfilePhoto($photoPlayer, 'first-image') && $photos->photoStatus($photoPlayer) === null, 'Insufficient coins leave photo locked');
    $photos->awardCzech($photoPlayer, 0, 1200, false);
    $photoBalance = $photos->summary($photoPlayer)['balance'];
    check(!$photos->buy($photoPlayer, LearningStore::PHOTO_ITEM), 'Photo unlock requires an upload');
    check($photos->saveProfilePhoto($photoPlayer, 'first-image') && $photos->profilePhoto($photoPlayer) === 'first-image', 'First upload stores and unlocks photo');
    check($photos->summary($photoPlayer)['balance'] === $photoBalance - 50, 'Photo costs 50 coins');
    check($photos->deleteProfilePhoto($photoPlayer) && $photos->profilePhoto($photoPlayer) === null, 'Deleting photo clears image');
    check(!isset($photos->equipped($photoPlayer)['avatar']), 'Deleting photo clears its avatar slot');
    check($photos->saveProfilePhoto($photoPlayer, 'new-image') && $photos->equipped($photoPlayer)['avatar'] === LearningStore::PHOTO_ITEM, 'Replacement equips photo even after deletion');
    check($photos->summary($photoPlayer)['balance'] === $photoBalance - 50, 'Replacement is free');

    $visitPlayer = 11;
    $db->exec("INSERT INTO players VALUES (11, 'photo-visit-test', 'test-hash', '', NULL)");
    $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Prague'));
    $event = $db->prepare('INSERT INTO achievement_events (player, source, xp, day) VALUES (?, ?, 5, ?)');
    for ($daysAgo = 2; $daysAgo <= 13; $daysAgo++) {
        $day = $today->modify("-$daysAgo days")->format('Y-m-d');
        $event->execute([$visitPlayer, ($daysAgo === 5 ? 'quiz:' : 'visit:') . $day, $day]);
    }
    check($learn->photoVisitStreak($visitPlayer) === 8 && !$learn->saveProfilePhoto($visitPlayer, 'image'), 'A gap and quiz activity do not count as consecutive visits');
    $day = $today->modify('-5 days')->format('Y-m-d');
    $event->execute([$visitPlayer, 'visit:' . $day, $day]);
    $balance = $learn->summary($visitPlayer)['balance'];
    check($learn->photoVisitStreak($visitPlayer) === 12 && $learn->saveProfilePhoto($visitPlayer, 'image'), 'Historical consecutive visits unlock the photo');
    check($learn->summary($visitPlayer)['balance'] === $balance, 'Visit unlock spends no coins');

    check(Accounts::validPassword('les') && !Accounts::validPassword(''), 'Short nonempty passwords are allowed');
    $activation = $learn->guardianActivation();
    $guardian = $learn->registerGuardian('test-parent', 'test-guardian-password', $activation);
    check($guardian !== null && $learn->registerGuardian('second', 'test-guardian-password', $activation) === null, 'Single-use parent activation');
    check($learn->linkChild(10, $learn->guardianInvite($guardian)), 'Guardian consent links learner');
    check($learn->grantOperator('test-parent') && $learn->operator($guardian), 'Explicit operator promotion');
    check($learn->saveReward($guardian, 10, 0, 'Výlet', 12, true), 'Reward saved');
    $wallet = $learn->summary(10)['balance'];
    check($learn->claim(10, 1, str_repeat('a', 32)), 'Coins reserved');
    check(!$learn->claim(10, 1, str_repeat('b', 32)), 'Pending purchase is deduplicated');
    check(!$learn->changeClaim($guardian + 1, 1, 'rejected'), 'Unauthorized guardian cannot refund');
    check($learn->changeClaim($guardian, 1, 'rejected'), 'Rejection refunds coins');
    check(!$learn->changeClaim($guardian, 1, 'rejected') && !$learn->claim(10, 1, str_repeat('a', 32)), 'Replays cannot duplicate transaction');
    check($learn->summary(10)['balance'] === $wallet, 'Balance reconciles');
    foreach (['parent-two', 'parent-three', 'parent-four'] as $index => $handle) {
        $other = $learn->registerGuardian($handle, 'test-guardian-password', $learn->guardianActivation());
        $code = $learn->guardianInvite($other);
        $allowed = $index < 2;
        check($learn->linkChild(10, $code) === $allowed, 'At most three distinct parents can pair');
        check(isset($learn->children($other)[10]) === $allowed, 'Only paired parents can select the learner');
        check(!$learn->linkChild(10, $code), 'Repeated pairing or fourth parent rejected');
    }
    check($learn->guardianCount(10) === 3, 'Three parent links recorded');
    check(!$learn->addGuardianRewardPreset($guardian + 100, 10, 'Kino'), 'Unlinked parent cannot add a preset');
    check($learn->addGuardianRewardPreset($guardian, 10, 'Kino'), 'Linked parent can add a preset');
    check(!$learn->addGuardianRewardPreset($guardian, 10, 'Kino'), 'Preset is not duplicated');
    check((int) array_column($learn->guardianRewards($guardian, 10), 'cost', 'title')['Kino'] === 200, 'Preset uses configured price');
    check($learn->saveCosmetic('smoke-tile', ['pin', 'Ozdoba', '★', 1, 0]) && !$learn->buy(10, 'smoke-tile'), 'Inactive product unavailable');
    $db->prepare('UPDATE players SET password = ? WHERE id = 10')->execute([password_hash('test-old-password', PASSWORD_DEFAULT)]);
    $outbox = [];
    $recovery = new Recovery($db, new LearningStore($db), static function (string $email, string $purpose, string $token) use (&$outbox): bool {
        $outbox[] = compact('email', 'purpose', 'token');
        return true;
    });
    check($recovery->requestEmail(10, 'learner@example.test', 'test-old-password'), 'Verification issued');
    $recovery->requestReset('legacy', 'learner@example.test', '127.0.0.1');
    check(count($outbox) === 1, 'Unverified address cannot reset password');
    check($recovery->complete('verify', $outbox[0]['token']), 'Verification token consumed');
    $recovery->requestReset('legacy', 'wrong@example.test', '127.0.0.1');
    check(count($outbox) === 1, 'Wrong email cannot reset password');
    $recovery->requestReset('legacy', 'learner@example.test', '127.0.0.1');
    check(count($outbox) === 2, 'Reset message queued for verified address');
    $token = $outbox[1]['token'];
    check($recovery->complete('reset', $token, 'les'), 'Password changed');
    check(!$recovery->complete('reset', $token, 'test-other-password'), 'Reset token is single use');
    check((int) $db->query('SELECT epoch FROM password_epochs WHERE player = 10')->fetchColumn() === 1, 'Sessions revoked');
    check(password_verify('les', $db->query('SELECT password FROM players WHERE id = 10')->fetchColumn()), 'New password persisted');
    check($learn->summary(10)['xp'] === $before['xp'], 'Password reset preserves XP');

    check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'SQLite integrity');
    check($db->query('PRAGMA foreign_key_check')->fetch() === false, 'Foreign keys');

    $old = new PDO('sqlite::memory:');
    $old->exec('PRAGMA foreign_keys = ON; CREATE TABLE players (id INTEGER PRIMARY KEY);');
    $schema = file_get_contents(__DIR__ . '/../app/Learning/schema.sql');
    $old->exec(str_replace('child INTEGER NOT NULL REFERENCES players(id),', 'child INTEGER NOT NULL UNIQUE REFERENCES players(id),', $schema));
    $old->exec("INSERT INTO players VALUES (10);
        INSERT INTO guardians (id, handle, password) VALUES (1, 'old-parent', 'test-hash');
        INSERT INTO guardian_links VALUES (1, 10);
        INSERT INTO guardian_rewards (id, guardian, child, title, cost, active) VALUES (1, 1, 10, 'Test', 1, 1);
        PRAGMA user_version = 4");
    $upgraded = new LearningStore($old);
    check($upgraded->guardianCount(10) === 1 && count($upgraded->guardianRewards(1, 10)) === 1, 'Upgrade preserves existing parent and rewards');
    $other = $upgraded->registerGuardian('new-parent', 'test-guardian-password', $upgraded->guardianActivation());
    check($upgraded->linkChild(10, $upgraded->guardianInvite($other)), 'Upgraded database permits a second parent');
    check((int) $old->query('PRAGMA foreign_keys')->fetchColumn() === 1 && !$old->query('PRAGMA foreign_key_check')->fetch(), 'Upgrade preserves foreign keys');
    $old->exec('DROP TABLE profile_photos; PRAGMA user_version = 5');
    $reopened = new LearningStore($old);
    check($reopened->guardianCount(10) === 2 && $reopened->profilePhoto(10) === null, 'Version 5 upgrade creates photo storage and preserves multiple parents');
    echo "$courses courses, $items questions, $recordings recordings. Account, migration, XP and wallet checks OK.\n";
} finally {
    unlink($database);
}
