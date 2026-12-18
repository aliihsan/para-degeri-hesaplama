<?php
$queriesFile = 'queries.json';
$queries = [];

if (file_exists($queriesFile)) {
    $queries = json_decode(file_get_contents($queriesFile), true) ?? [];
}

usort($queries, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

$turkishMonths = [
    1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
    5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
    9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
];

function getPeriodLabel($query, $months) {
    if (isset($query['month'], $query['year'])) {
        return ($months[(int)$query['month']] ?? $query['month']) . ' ' . $query['year'];
    }
    return $query['year'] . ' yılı';
}

function fmtTL($val) {
    if ($val === null) return '<span style="color:#9ca3af">—</span>';
    return number_format(round($val), 0, ',', '.') . ' TL';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Para Değeri Hesaplama Sorguları</title>
    <style>
        :root { --primary: #2563eb; --bg: #f1f5f9; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg); color: #1f2937;
            margin: 0; padding: 40px 20px; min-height: 100vh;
        }
        .container {
            max-width: 860px; margin: 0 auto; background: #fff;
            padding: 2rem; border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / .1), 0 2px 4px -2px rgb(0 0 0 / .1);
        }
        h1 { color: var(--primary); text-align: center; margin-bottom: 2rem; font-size: 1.875rem; font-weight: 700; }
        .query-list { list-style: none; padding: 0; margin: 0; }
        .query-item { padding: 1.25rem 1rem; border-bottom: 1px solid #e5e7eb; transition: background .2s; }
        .query-item:hover { background: #f9fafb; }
        .query-item:last-child { border-bottom: none; }
        .query-date { color: #6b7280; font-size: .8rem; margin-bottom: .4rem; }
        .query-header { font-size: 1rem; font-weight: 600; margin-bottom: .6rem; }
        .query-results { display: flex; gap: .75rem; flex-wrap: wrap; }
        .qr-badge {
            font-size: .85rem; padding: .3rem .75rem; border-radius: 999px;
            font-weight: 600; white-space: nowrap;
        }
        .qr-badge.usd   { background: #eff6ff; color: #2563eb; }
        .qr-badge.enf   { background: #fff7ed; color: #c2410c; }
        .qr-badge.altin { background: #fffbeb; color: #b45309; }
        .query-links { margin-top: .5rem; display: flex; gap: 1rem; flex-wrap: wrap; }
        .query-link { font-size: .8rem; color: var(--primary); text-decoration: none; }
        .query-link:hover { text-decoration: underline; }
        .back-link { display: inline-block; margin-top: 2rem; color: var(--primary); text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
        .page-links { display: flex; justify-content: space-between; align-items: center; margin-top: 2rem; }
        .page-links .back-link { margin-top: 0; }
        @media (max-width: 600px) { .container { padding: 1.25rem; } }
    </style>
</head>
<body>
<div class="container">
    <h1>Para Değeri Hesaplama Sorguları</h1>

    <?php if (empty($queries)): ?>
        <p style="text-align: center; color: #6b7280;">Henüz hiç sorgu yapılmamış.</p>
    <?php else: ?>
        <ul class="query-list">
            <?php foreach ($queries as $query): ?>
                <li class="query-item">
                    <div class="query-date"><?= date('d.m.Y H:i', strtotime($query['date'])) ?></div>
                    <div class="query-header">
                        <?= htmlspecialchars(getPeriodLabel($query, $turkishMonths)) ?> —
                        <strong><?= number_format(round($query['amount']), 0, ',', '.') ?> TL</strong>
                        &rsaquo; bugünkü değeri:
                    </div>
                    <div class="query-results">
                        <span class="qr-badge usd">💵 <?= fmtTL($query['present_value_usd'] ?? $query['present_value'] ?? null) ?></span>
                        <span class="qr-badge enf">📈 <?= fmtTL($query['present_value_enf'] ?? null) ?></span>
                        <span class="qr-badge altin">🪙 <?= fmtTL($query['present_value_altin'] ?? null) ?></span>
                    </div>
                    <?php
                    $monthParam = isset($query['month']) ? '&month=' . $query['month'] : '';
                    ?>
                    <div class="query-links">
                        <a class="query-link"
                           href="index.php?amount=<?= $query['amount'] ?>&year=<?= $query['year'] ?><?= $monthParam ?>">
                            ↺ Tekrar sorgula
                        </a>
                        <a class="query-link"
                           href="sorgu.php?amount=<?= $query['amount'] ?>&year=<?= $query['year'] ?><?= $monthParam ?>">
                            🔗 Sonuç sayfasını görüntüle
                        </a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="page-links">
        <a href="asgari-ucret.php" class="back-link">Asgari Ücretler →</a>
        <a href="index.php" class="back-link">← Ana Sayfaya Dön</a>
    </div>
</div>
</body>
</html>