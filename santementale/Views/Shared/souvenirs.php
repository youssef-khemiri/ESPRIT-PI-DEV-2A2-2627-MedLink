<?php
/** Musée des souvenirs : rappel à chaque date anniversaire, et un souvenir heureux les mauvais jours. */

const APPLE_BAD_MOODS = ['triste', 'stresse', 'fatigue'];

function apple_memories(): array
{
    $memories = $_SESSION['apple_memories_museum'] ?? [];
    return is_array($memories) ? $memories : [];
}

/** Prochain anniversaire (aujourd'hui compris). Un 29 février est fêté le 28 les années normales. */
function apple_next_anniversary(string $date): ?DateTimeImmutable
{
    $origin = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$origin) {
        return null;
    }
    $today = new DateTimeImmutable('today');
    $year = max((int)$today->format('Y'), (int)$origin->format('Y') + 1);
    for (;; $year++) {
        $month = (int)$origin->format('m');
        $day = (int)$origin->format('d');
        if (!checkdate($month, $day, $year)) {
            $day = 28;
        }
        $next = $today->setDate($year, $month, $day);
        if ($next >= $today) {
            return $next;
        }
    }
}

/** Souvenirs dont c'est l'anniversaire aujourd'hui, avec le nombre d'années écoulées. */
function apple_anniversaries_today(): array
{
    $today = new DateTimeImmutable('today');
    $due = [];
    foreach (apple_memories() as $memory) {
        $next = apple_next_anniversary((string)($memory['date'] ?? ''));
        if ($next && $next == $today) {
            $memory['years'] = (int)$today->format('Y') - (int)substr((string)$memory['date'], 0, 4);
            $due[] = $memory;
        }
    }
    return $due;
}

/** Dernière humeur notée aujourd'hui (calendrier ou avatar), seulement si elle est difficile. */
function apple_bad_mood_today(): ?string
{
    $today = date('Y-m-d');
    $mood = $_SESSION['apple_emotions'][$today] ?? null;
    foreach ($_SESSION['apple_avatar']['history'] ?? [] as $step) {   // le plus récent en premier
        if (str_starts_with((string)($step['date'] ?? ''), $today)) {
            $mood = $step['emotion'] ?? $mood;
            break;
        }
    }
    return in_array($mood, APPLE_BAD_MOODS, true) ? $mood : null;
}

/** Fichier agenda (.ics) qui répète le rappel tous les ans sur le téléphone ou l'ordinateur. */
function apple_reminder_ics(array $memory): ?string
{
    $next = apple_next_anniversary((string)($memory['date'] ?? ''));
    if (!$next) {
        return null;
    }
    $title = addcslashes(preg_replace('/\R/u', ' ', (string)($memory['title'] ?? 'Bon souvenir')), '\\;,');
    $ics = implode("\r\n", [
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//MEDLINK//Musee des souvenirs//FR', 'BEGIN:VEVENT',
        'UID:' . ($memory['id'] ?? uniqid()) . '@medlink', 'DTSTAMP:' . gmdate('Ymd\THis\Z'),
        'DTSTART;VALUE=DATE:' . $next->format('Ymd'), 'RRULE:FREQ=YEARLY',
        'SUMMARY:Bon souvenir : ' . $title,
        'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $title, 'TRIGGER:PT9H', 'END:VALARM',
        'END:VEVENT', 'END:VCALENDAR', '',
    ]);
    return 'data:text/calendar;charset=utf-8,' . rawurlencode($ics);
}

function apple_memory_card(array $memory, string $heading, string $key): void
{
    ?>
    <aside class="memory-recall" data-recall="<?= e($key) ?>" role="status">
      <?php if (!empty($memory['image'])): ?>
        <img src="<?= e($memory['image']) ?>" alt="">
      <?php endif; ?>
      <div>
        <span class="memory-recall-label"><?= e($heading) ?></span>
        <strong><?= e($memory['title'] ?? 'Bon souvenir') ?></strong>
        <?php if (!empty($memory['content'])): ?><p><?= e($memory['content']) ?></p><?php endif; ?>
      </div>
      <button type="button" aria-label="Fermer">×</button>
    </aside>
    <?php
}

/** Affiche les rappels du jour, puis un souvenir heureux si la journée est difficile. */
function apple_memory_recalls(): void
{
    $shown = [];
    foreach (apple_anniversaries_today() as $memory) {
        $years = $memory['years'];
        apple_memory_card($memory, '🔔 Il y a ' . $years . ($years > 1 ? ' ans' : ' an') . ', jour pour jour', 'anniversaire-' . date('Y-m-d') . '-' . $memory['id']);
        $shown[] = $memory['id'];
    }
    if (apple_bad_mood_today() === null) {
        return;
    }
    $others = array_values(array_filter(apple_memories(), static fn(array $m): bool => !in_array($m['id'] ?? '', $shown, true)));
    if ($others) {
        // Le même souvenir toute la journée ; une nouvelle humeur difficile le fait réapparaître.
        $pick = $others[crc32(date('Y-m-d')) % count($others)];
        $latest = (string)($_SESSION['apple_avatar']['history'][0]['date'] ?? '');
        apple_memory_card($pick, '💛 Journée difficile ? Souvenez-vous de ce bon moment', 'humeur-' . date('Y-m-d') . '-' . $latest);
    } elseif (!$shown) {
        echo '<aside class="memory-recall" role="status"><div><span class="memory-recall-label">💛 Journée difficile ?</span>'
            . '<p>Ajoutez un bon souvenir à <a href="index.php?space=front&amp;page=front.journal">votre musée</a> : il vous sera montré les jours comme celui-ci.</p></div></aside>';
    }
}
