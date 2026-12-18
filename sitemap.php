<?php
// ─── Sitemap üretici: sorgu.php sayfaları + statik sayfalar ───────────────
$baseUrl = 'https://icandemir.com/para-degeri-hesaplama';

$urls = [
    ['loc' => $baseUrl . '/',            'lastmod' => date('Y-m-d'), 'priority' => '1.0'],
    ['loc' => $baseUrl . '/asgari-ucret.php', 'lastmod' => date('Y-m-d'), 'priority' => '0.8'],
];

// queries.json'daki benzersiz sorgular (amount|year|month)
$queriesFile = __DIR__ . '/queries.json';
if (is_readable($queriesFile)) {
    $queries = json_decode(file_get_contents($queriesFile), true) ?: [];
    $seen = [];
    foreach ($queries as $q) {
        if (!isset($q['amount'], $q['year'], $q['month'])) continue;
        $amount = (float) $q['amount'];
        $year   = (int) $q['year'];
        $month  = (int) $q['month'];
        if ($amount <= 0 || $month < 1 || $month > 12 || $year < 1950) continue;
        $key = $amount . '|' . $year . '|' . $month;
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $urls[] = [
            'loc' => $baseUrl . '/sorgu.php?amount=' . rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.')
                   . '&month=' . $month . '&year=' . $year,
            'lastmod' => isset($q['date']) ? date('Y-m-d', strtotime($q['date'])) : date('Y-m-d'),
            'priority' => '0.7',
        ];
    }
}

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($u['loc']) . '</loc>' . "\n";
    echo '    <lastmod>' . $u['lastmod'] . '</lastmod>' . "\n";
    echo '    <priority>' . $u['priority'] . '</priority>' . "\n";
    echo "  </url>\n";
}
echo '</urlset>' . "\n";