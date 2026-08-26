<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pdo = db();
$errors = [];

/* Table schemas are created centrally by db() */

function reservation_slots(): array
{
    $slots = [];
    foreach ([[12, 15], [17, 21]] as [$from, $to]) {
        for ($h = $from; $h < $to; $h++) {
            foreach ([0, 30] as $m) {
                $slots[] = sprintf('%02d:%02d', $h, $m);
            }
        }
    }
    return $slots;
}

const RESERVE_OCCASIONS = ['Just dinner', 'Birthday', 'Anniversary', 'Business meal', 'Date night', 'Celebration'];
$reservedSlots = reservation_slots();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
        /* --- guest booking --- */
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $guests = (int) ($_POST['guests'] ?? 2);
    $dateInput = trim((string) ($_POST['date'] ?? ''));
    $timeInput = trim((string) ($_POST['time'] ?? ''));
    $occasionInput = (string) ($_POST['occasion'] ?? '');
    $occasion = in_array($occasionInput, RESERVE_OCCASIONS, true) ? $occasionInput : '';
    $notes = trim((string) ($_POST['notes'] ?? ''));
    $today = new DateTimeImmutable('today');

    $bookingDate = DateTimeImmutable::createFromFormat('Y-m-d', $dateInput);
    if (!$bookingDate instanceof DateTimeImmutable || $bookingDate->format('Y-m-d') !== $dateInput) {
        $errors[] = 'Pick a valid date.';
    } elseif ($bookingDate < $today) {
        $errors[] = 'The date cannot be in the past.';
    } elseif ($bookingDate->format('N') === '1') {
        $errors[] = 'We are closed on Mondays - pick another day.';
    }
    if (!in_array($timeInput, $reservedSlots, true)) {
        $errors[] = 'Choose one of our serving times.';
    }
    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[+0-9][0-9 ()-]{6,19}$/', $phone)) {
        $errors[] = 'Enter a reachable phone number.';
    }
    if ($guests < 1 || $guests > 12) {
        $errors[] = 'Parties are between 1 and 12 guests - call us for larger groups.';
    }
    if (mb_strlen($notes) > 500) {
        $errors[] = 'Notes are limited to 500 characters.';
    }

    if (!$errors) {
        $reservedFor = $dateInput . ' ' . $timeInput;
        $pdo->exec("CREATE TABLE IF NOT EXISTS reservations (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT NOT NULL, guests INTEGER NOT NULL DEFAULT 2, reserved_for TEXT NOT NULL, occasion TEXT NOT NULL DEFAULT '', notes TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'pending', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");

       $pdo->exec("CREATE TABLE IF NOT EXISTS reservations (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT NOT NULL, guests INTEGER NOT NULL DEFAULT 2, reserved_for TEXT NOT NULL, occasion TEXT NOT NULL DEFAULT '', notes TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'pending', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
$stmt = $pdo->prepare('INSERT INTO reservations (name, email, phone, guests, reserved_for, occasion, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$name, $email, $phone, $guests, $reservedFor, $occasion, $notes]);

        $pretty = $bookingDate->format('D j M');
        flash("Table for {$guests} booked on {$pretty} at {$timeInput}. We saved you a seat, {$name}!");
        redirect('reserve.php');
    }

    /* keep submitted values in the form after an error */
    $form = ['name' => $name, 'email' => $email, 'phone' => $phone, 'guests' => $guests,
             'dateInput' => $dateInput, 'timeInput' => $timeInput, 'occasion' => $occasion, 'notes' => $notes];

}

/* --- "Find my booking": anyone can verify their saved reservation --- */
$foundBookings = [];
$lookupDone = false;
$lookupEmail = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'lookup') {
    /* CSRF was already verified above */
    $lookupEmail = strtolower(trim((string) ($_POST['lookup_email'] ?? '')));
    if (filter_var($lookupEmail, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE email = ? ORDER BY reserved_for DESC LIMIT 20');
        $stmt->execute([$lookupEmail]);
        $foundBookings = $stmt->fetchAll();
        $lookupDone = true;
    }
}

$flash = pull_flash();
$today = new DateTimeImmutable('today');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reserve a table | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('style.css')) ?>"><link rel="stylesheet" href="<?= e(asset('features.css')) ?>"><script src="<?= e(asset('mobile-menu.js')) ?>" defer></script>
    <style>
        .hours-list{list-style:none;margin:18px 0 0;padding:0;color:var(--muted);font-size:13px}
        .hours-list li{display:flex;justify-content:space-between;gap:14px;padding:10px 0;border-bottom:1px dashed var(--line)}
        .hours-list li:last-child{border-bottom:0}
        .good-to-know p{color:var(--muted);font-size:13px;line-height:1.65;margin:0 0 12px}
        .status.status-pending{background:#f6ecc9;color:#8a6d1a}
        .status.status-cancelled{background:#f5ddd5;color:#a4442c}
        .reservations-table{margin-top:34px}
        .cta-row{display:flex;gap:14px;flex-wrap:wrap;align-items:center}
        .contact-line{color:var(--muted);font-size:12px;display:block;margin-top:3px}
    </style>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php"><span class="brand-mark">S</span><span>synergy<span class="brand-accent">food</span></span></a>
        <nav><a href="index.php#menu">Menu</a><a href="index.php#story">Our table</a><a href="index.php">&larr; Back home</a><?php if (is_logged_in()): ?><span class="user-greeting">Hi, <?= e(current_user()['name']) ?></span><a href="logout.php">Sign out</a><?php else: ?><a href="login.php">Sign in</a><?php endif; ?></nav>
    </header>
    <main class="admin-main">
        <div class="admin-intro">
            <div>
                <p class="eyebrow">Reserve a table</p>
                <h1>Save your seat.</h1>
            </div>
            <p>Tell us when you're coming and how many chairs to pull out. We'll keep the corner spot warm and the conversation flowing.</p>
        </div>

        <?php if ($flash): ?><div class="notice <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="notice error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

        <div class="admin-layout">
            <section class="form-panel">
                <h2>Book your visit</h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="book">
                    <label>Your name<input name="name" required maxlength="80" value="<?= e($form['name'] ?? current_user()['name'] ?? '') ?>"></label>
                    <label>Email<input type="email" name="email" required autocomplete="email" value="<?= e($form['email'] ?? current_user()['email'] ?? '') ?>"></label>
                    <label>Phone<input name="phone" required placeholder="+234 ..." value="<?= e($form['phone'] ?? '') ?>"></label>
                    <div class="form-row">
                        <label>Guests<select name="guests"><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= (int) ($form['guests'] ?? 2) === $i ? 'selected' : '' ?>><?= $i ?><?= $i === 12 ? '+' : '' ?></option><?php endfor; ?></select></label>
                        <label>Date<input type="date" name="date" required min="<?= $today->format('Y-m-d') ?>" value="<?= e($form['dateInput'] ?? '') ?>"></label>
                    </div>
                    <div class="form-row">
                        <label>Time<select name="time"><?php foreach ($reservedSlots as $slot): ?><option value="<?= e($slot) ?>" <?= ($form['timeInput'] ?? '') === $slot ? 'selected' : '' ?>><?= e($slot) ?></option><?php endforeach; ?></select></label>
                        <label>Occasion<select name="occasion"><?php foreach (RESERVE_OCCASIONS as $opt): ?><option value="<?= e($opt) ?>" <?= ($form['occasion'] ?? '') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option><?php endforeach; ?></select></label>
                    </div>
                    <label>Anything we should know?<textarea name="notes" rows="3" maxlength="500" placeholder="Allergies, high chair, window seat..."><?= e($form['notes'] ?? '') ?></textarea></label>
                    <button class="button" type="submit">Reserve my table <span aria-hidden="true">&rarr;</span></button>
                </form>
            </section>
            <section class="table-panel good-to-know">
                <div class="panel-heading"><h2>Good to know</h2></div>
                <ul class="hours-list">
                    <li><span>Lunch</span><strong>Tue - Sun &middot; 12:00 - 15:00</strong></li>
                    <li><span>Dinner</span><strong>Tue - Sun &middot; 17:00 - 21:00</strong></li>
                    <li><span>Closed</span><strong>Mondays</strong></li>
                    <li><span>Large parties</span><strong>Call for 12+ guests</strong></li>
                </ul>
                <p style="margin-top:22px">Bookings are held for <strong>15 minutes</strong> past your slot - the kitchen keeps plates moving, so ping us if you're running late.</p>
                <p>Walk-ins are always welcome at the counter, but weekends fill fast.</p>
                <div class="cta-row" style="margin-top:18px">
                    <a class="button button-outline button-small" href="index.php#menu">Browse the menu first</a>
                    <a class="text-link" href="index.php">Back home &rarr;</a>
                </div>
            </section>
        </div>

        <section class="table-panel">
            <div class="panel-heading"><h2>Find my booking</h2><span>Saved reservations appear here instantly</span></div>
            <form method="post" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;max-width:520px">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="lookup">
                <label style="flex:1;min-width:220px">Email used for the booking
                    <input type="email" name="lookup_email" required placeholder="you@example.com" value="<?= e($lookupEmail) ?>">
                </label>
                <button class="button button-outline button-small" type="submit">Check my booking</button>
            </form>
            <?php if ($lookupDone && !$foundBookings): ?>
                <p class="empty-state" style="margin-top:18px">No bookings found for <?= e($lookupEmail) ?> yet - try the form above.</p>
            <?php elseif ($foundBookings): ?>
                <div class="table-wrap" style="margin-top:18px">
                    <table>
                        <thead><tr><th>When</th><th>Guests</th><th>Occasion</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($foundBookings as $b):
                                $when = DateTimeImmutable::createFromFormat('Y-m-d H:i', $b['reserved_for']);
                                $statusClass = $b['status'] === 'confirmed' ? 'available' : ($b['status'] === 'cancelled' ? 'hidden status-cancelled' : 'status-pending'); ?>
                                <tr>
                                    <td><strong><?= $when ? e($when->format('D j M, H:i')) : e($b['reserved_for']) ?></strong></td>
                                    <td><?= (int) $b['guests'] ?></td>
                                    <td><?= e($b['occasion'] !== '' ? $b['occasion'] : '-') ?></td>
                                    <td><span class="status <?= $statusClass ?>"><?= ucfirst($b['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <footer style="max-width:1180px;margin:auto;padding:30px;display:flex;justify-content:space-between"><span>&copy; <?= date('Y') ?> Synergy Food</span><span>Made for hungry minds.</span></footer>


</body>
</html>

