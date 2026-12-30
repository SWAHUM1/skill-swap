<?php
// Shared business logic: matching, access checks, session completion, reputation.

const LEVEL_RANK = ['beginner' => 1, 'intermediate' => 2, 'advanced' => 3];
const DAY_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

function placeholders(array $items): string { return implode(',', array_fill(0, count($items), '?')); }

/** Returns [userId => ['teach' => [skillId => row], 'learn' => [skillId => row]]] (keyed by skill id = no duplicates). */
function skill_sets(PDO $pdo, array $userIds): array {
    if (!$userIds) return [];
    $s = $pdo->prepare('SELECT us.user_id, us.skill_id, us.skill_type, us.proficiency_level, sk.name, sk.category
        FROM user_skills us JOIN skills sk ON sk.id = us.skill_id
        WHERE sk.is_active = 1 AND us.user_id IN (' . placeholders($userIds) . ')');
    $s->execute(array_values($userIds));
    $out = [];
    foreach ($s as $r) $out[(int)$r['user_id']][$r['skill_type']][(int)$r['skill_id']] = $r;
    return $out;
}

function slots_overlap(array $a, array $b): array {
    $days = [];
    foreach ($a as $x) foreach ($b as $y) {
        if ((int)$x['day_of_week'] === (int)$y['day_of_week'] && $x['start_time'] < $y['end_time'] && $y['start_time'] < $x['end_time']) {
            $days[(int)$x['day_of_week']] = DAY_NAMES[(int)$x['day_of_week']];
        }
    }
    ksort($days);
    return array_values($days);
}

/**
 * Explainable match score 0-100. Factors: reciprocity 60, level 15, availability 15, mode 10.
 * Factors with missing data are omitted and the remaining weights are normalised.
 * $f may contain skill_id, category, level (search filters).
 */
function find_matches(PDO $pdo, int $uid, array $f = [], int $limit = 12, int $offset = 0): array {
    $mine = skill_sets($pdo, [$uid])[$uid] ?? [];
    $myTeach = $mine['teach'] ?? [];
    $myLearn = $mine['learn'] ?? [];
    $skillId = (int)($f['skill_id'] ?? 0);
    $cat = trim((string)($f['category'] ?? ''));
    $lvl = in_array($f['level'] ?? '', array_keys(LEVEL_RANK), true) ? $f['level'] : '';
    $filtered = $skillId > 0 || $cat !== '' || $lvl !== '';

    $sql = "SELECT DISTINCT u.id FROM users u
            JOIN user_skills us ON us.user_id = u.id
            JOIN skills sk ON sk.id = us.skill_id AND sk.is_active = 1
            WHERE u.status = 'active' AND u.role = 'student' AND u.id <> ?";
    $p = [$uid];
    if ($filtered) {
        $sql .= " AND us.skill_type = 'teach'";
        if ($skillId > 0) { $sql .= ' AND us.skill_id = ?'; $p[] = $skillId; }
        if ($cat !== '')  { $sql .= ' AND sk.category = ?'; $p[] = $cat; }
        if ($lvl !== '')  { $sql .= ' AND us.proficiency_level = ?'; $p[] = $lvl; }
    } else {
        $parts = [];
        if ($myLearn) { $parts[] = "(us.skill_type = 'teach' AND us.skill_id IN (" . placeholders($myLearn) . '))'; $p = array_merge($p, array_keys($myLearn)); }
        if ($myTeach) { $parts[] = "(us.skill_type = 'learn' AND us.skill_id IN (" . placeholders($myTeach) . '))'; $p = array_merge($p, array_keys($myTeach)); }
        if (!$parts) return ['matches' => [], 'total' => 0, 'has_skills' => false];
        $sql .= ' AND (' . implode(' OR ', $parts) . ')';
    }
    $st = $pdo->prepare($sql);
    $st->execute($p);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) return ['matches' => [], 'total' => 0, 'has_skills' => (bool)($myTeach || $myLearn)];

    $sets = skill_sets($pdo, $ids);

    $st = $pdo->prepare('SELECT u.id, u.name, p.bio, p.college, p.branch, p.learning_level, p.preferred_mode
        FROM users u LEFT JOIN profiles p ON p.user_id = u.id WHERE u.id IN (' . placeholders($ids) . ')');
    $st->execute($ids);
    $profiles = [];
    foreach ($st as $r) $profiles[(int)$r['id']] = $r;

    $allIds = array_merge([$uid], $ids);
    $st = $pdo->prepare('SELECT user_id, day_of_week, start_time, end_time FROM availability_slots WHERE user_id IN (' . placeholders($allIds) . ')');
    $st->execute($allIds);
    $slots = [];
    foreach ($st as $r) $slots[(int)$r['user_id']][] = $r;

    $st = $pdo->prepare('SELECT reviewee_id, AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE reviewee_id IN (' . placeholders($ids) . ') GROUP BY reviewee_id');
    $st->execute($ids);
    $ratings = [];
    foreach ($st as $r) $ratings[(int)$r['reviewee_id']] = $r;

    $st = $pdo->prepare('SELECT learning_level, preferred_mode FROM profiles WHERE user_id = ?');
    $st->execute([$uid]);
    $myProfile = $st->fetch() ?: ['learning_level' => null, 'preferred_mode' => null];

    $wantIds = array_keys($myLearn);
    if ($skillId > 0) $wantIds[] = $skillId;
    $out = [];

    foreach ($ids as $cid) {
        $cTeach = $sets[$cid]['teach'] ?? [];
        $cLearn = $sets[$cid]['learn'] ?? [];
        $aFromB = array_intersect_key($cTeach, array_flip($wantIds));   // I can learn from them
        $bFromA = array_intersect_key($cLearn, $myTeach);                // they can learn from me
        if ($filtered && !$aFromB) {
            foreach ($cTeach as $sid => $r) {
                if (($cat === '' || $r['category'] === $cat) && ($lvl === '' || $r['proficiency_level'] === $lvl) && ($skillId === 0 || $sid === $skillId)) $aFromB[$sid] = $r;
            }
        }
        if (!$aFromB && !$bFromA) continue;

        $reasons = [];
        foreach ($aFromB as $r) $reasons[] = 'They teach ' . $r['name'] . ', which you want to learn.';
        foreach ($bFromA as $r) $reasons[] = 'They want to learn ' . $r['name'] . ', which you teach.';
        $earned = 0; $possible = 0;

        $possible += 60;
        $both = $aFromB && $bFromA;
        $earned += $both ? 60 : 30;

        $myRank = LEVEL_RANK[$myProfile['learning_level'] ?? ''] ?? 0;
        if ($myRank && $aFromB) {
            $best = 0;
            foreach ($aFromB as $r) $best = max($best, LEVEL_RANK[$r['proficiency_level']] ?? 0);
            $possible += 15;
            if ($best >= $myRank) { $earned += 15; $reasons[] = 'Their teaching level fits your learning level.'; }
            elseif ($best === $myRank - 1) $earned += 8;
        }

        if (!empty($slots[$uid]) && !empty($slots[$cid])) {
            $possible += 15;
            $days = slots_overlap($slots[$uid], $slots[$cid]);
            if ($days) { $earned += 15; $reasons[] = 'You are both free on ' . implode(', ', $days) . '.'; }
        }

        $cMode = $profiles[$cid]['preferred_mode'] ?? null;
        $myMode = $myProfile['preferred_mode'] ?? null;
        if ($cMode && $myMode) {
            $possible += 10;
            if ($cMode === $myMode || $cMode === 'both' || $myMode === 'both') { $earned += 10; $reasons[] = 'You share a preferred learning mode.'; }
        }

        $pr = $profiles[$cid] ?? [];
        $out[] = [
            'user_id' => $cid,
            'name' => $pr['name'] ?? 'Member',
            'college' => $pr['college'] ?? '',
            'branch' => $pr['branch'] ?? '',
            'bio' => mb_substr((string)($pr['bio'] ?? ''), 0, 140),
            'teaches' => array_values(array_map(fn($r) => $r['name'], $cTeach)),
            'learns' => array_values(array_map(fn($r) => $r['name'], $cLearn)),
            'score' => (int)round(100 * $earned / $possible),
            'type' => $both ? 'reciprocal' : 'potential',
            'label' => $both ? 'Reciprocal match' : 'Potential learning partner',
            'reasons' => $reasons,
            'avg_rating' => isset($ratings[$cid]) ? round((float)$ratings[$cid]['avg_r'], 1) : null,
            'review_count' => isset($ratings[$cid]) ? (int)$ratings[$cid]['cnt'] : 0,
        ];
    }
    usort($out, fn($a, $b) => [$b['score'], $a['name']] <=> [$a['score'], $b['name']]);
    return ['matches' => array_slice($out, $offset, $limit), 'total' => count($out), 'has_skills' => true];
}

// ---------- access control ----------
/** Returns the room (with participants) if $uid is a participant of an active/completed exchange, else null. */
function room_access(PDO $pdo, int $roomId, int $uid): ?array {
    $s = $pdo->prepare("SELECT lr.*, er.sender_id, er.receiver_id, er.status AS req_status
        FROM learning_rooms lr JOIN exchange_requests er ON er.id = lr.exchange_request_id
        WHERE lr.id = ? AND (er.sender_id = ? OR er.receiver_id = ?) AND er.status IN ('accepted','completed')");
    $s->execute([$roomId, $uid, $uid]);
    return $s->fetch() ?: null;
}
function other_party(array $room, int $uid): int {
    return (int)$room['sender_id'] === $uid ? (int)$room['receiver_id'] : (int)$room['sender_id'];
}
function user_name(PDO $pdo, int $id): string {
    $s = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $s->execute([$id]);
    return (string)($s->fetchColumn() ?: 'Member');
}

// ---------- sessions ----------
/** Completes a session (idempotent): status, one-time teacher credits, review prompts. Call inside a transaction. */
function finalize_session(PDO $pdo, int $sessionId): void {
    $s = $pdo->prepare("SELECT s.*, er.sender_id, er.receiver_id FROM sessions s
        JOIN learning_rooms lr ON lr.id = s.room_id JOIN exchange_requests er ON er.id = lr.exchange_request_id WHERE s.id = ?");
    $s->execute([$sessionId]);
    $row = $s->fetch();
    if (!$row || $row['status'] === 'completed') return;
    $pdo->prepare("UPDATE sessions SET status = 'completed' WHERE id = ?")->execute([$sessionId]);
    // UNIQUE (transaction_type, reference_type, reference_id) + INSERT IGNORE = one award per session
    $pdo->prepare("INSERT IGNORE INTO credit_transactions (user_id, amount, transaction_type, reference_type, reference_id) VALUES (?,?,?,?,?)")
        ->execute([$row['teacher_id'], CREDITS_PER_SESSION, 'session_earned', 'session', $sessionId]);
    foreach ([(int)$row['sender_id'], (int)$row['receiver_id']] as $u) {
        notify($u, 'review', 'Session completed', 'Please review your partner for "' . $row['topic'] . '".', 'sessions.php');
    }
}

function sessions_for_user(PDO $pdo, int $uid, ?int $roomId = null): array {
    $sql = "SELECT s.*, lr.title AS room_title, lr.id AS the_room_id, er.sender_id, er.receiver_id,
        (SELECT sc.completed FROM session_confirmations sc WHERE sc.session_id = s.id AND sc.user_id = ?) AS my_conf,
        (SELECT COUNT(*) FROM session_confirmations sc WHERE sc.session_id = s.id AND sc.completed = 1) AS conf_count,
        (SELECT COUNT(*) FROM reviews r WHERE r.session_id = s.id AND r.reviewer_id = ?) AS reviewed,
        pu.name AS partner_name, pu.id AS partner_id
        FROM sessions s
        JOIN learning_rooms lr ON lr.id = s.room_id
        JOIN exchange_requests er ON er.id = lr.exchange_request_id
        JOIN users pu ON pu.id = IF(er.sender_id = ?, er.receiver_id, er.sender_id)
        WHERE (er.sender_id = ? OR er.receiver_id = ?) AND er.status IN ('accepted','completed')";
    $p = [$uid, $uid, $uid, $uid, $uid];
    if ($roomId) { $sql .= ' AND s.room_id = ?'; $p[] = $roomId; }
    $sql .= ' ORDER BY s.starts_at DESC';
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function reputation(PDO $pdo, int $uid): array {
    $s = $pdo->prepare('SELECT COALESCE(AVG(rating),0) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE reviewee_id = ?');
    $s->execute([$uid]);
    $r = $s->fetch();
    $s = $pdo->prepare("SELECT COUNT(DISTINCT s.id) FROM sessions s JOIN learning_rooms lr ON lr.id = s.room_id
        JOIN exchange_requests er ON er.id = lr.exchange_request_id
        WHERE s.status = 'completed' AND (er.sender_id = ? OR er.receiver_id = ?)");
    $s->execute([$uid, $uid]);
    return ['avg' => round((float)$r['avg_r'], 1), 'reviews' => (int)$r['cnt'], 'sessions' => (int)$s->fetchColumn()];
}
