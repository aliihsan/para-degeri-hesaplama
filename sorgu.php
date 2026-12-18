<?php
// ─── Girdi doğrulama (index.php ile birebir aynı) ──────────────────────────
$amount        = filter_input(INPUT_GET, 'amount', FILTER_VALIDATE_FLOAT);
$selectedMonth = filter_input(INPUT_GET, 'month',  FILTER_VALIDATE_INT);
$selectedYear  = filter_input(INPUT_GET, 'year',   FILTER_VALIDATE_INT);

$currentYear  = (int) date('Y');
$currentMonth = (int) date('n');

$valid = true;

if ($amount === false || $amount <= 0) $valid = false;
if ($selectedMonth === false || $selectedMonth < 1 || $selectedMonth > 12) $valid = false;
if ($selectedYear === false || $selectedYear < 1950 || $selectedYear > $currentYear) $valid = false;
if ($valid && $selectedYear == $currentYear && $selectedMonth > $currentMonth) $valid = false;

// ─── queries.json'dan hesaplanmış sonucu bul ────────────────────────────────
// evds3.tcmb.gov.tr'ye İSTEK GÖNDERİLMEZ; sadece kayıtlı sonuçlar gösterilir.
$found = null;

if ($valid) {
    $queriesFile = __DIR__ . '/queries.json';
    if (file_exists($queriesFile)) {
        $queries = json_decode(file_get_contents($queriesFile), true) ?? [];
        foreach ($queries as $q) {
            if ((int)($q['year']  ?? 0) !== $selectedYear)  continue;
            if ((int)($q['month'] ?? 0) !== $selectedMonth) continue;
            if (abs(((float)($q['amount'] ?? 0)) - $amount) >= 0.000001) continue;
            // Aynı kombinasyondan varsa en yenisini tut
            if ($found === null || strtotime($q['date'] ?? '') > strtotime($found['date'] ?? '')) {
                $found = $q;
            }
        }
    }
}

$notFound = ($valid && $found === null);

if (!$valid || $notFound) {
    http_response_code(404);
}

// ─── Yardımcılar ────────────────────────────────────────────────────────────
$turkishMonths = [
    1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
    5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
    9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
];

function formatAmount($amount) {
    if ($amount === null || $amount === '' || $amount === false) {
        return '— Veri yok —';
    }
    $amount = (float) $amount;
    $decimals = (fmod($amount, 1.0) === 0.0) ? 0 : 2;
    return number_format($amount, $decimals, ',', '.');
}

function savedValue($query, $key) {
    $v = $query[$key] ?? null;
    return ($v === null || $v === '' || $v === false) ? null : (float)$v;
}

$monthName   = is_int($selectedMonth) ? ($turkishMonths[$selectedMonth] ?? '') : '';
$periodLabel = $monthName . ' ' . $selectedYear;
$amountLabel = formatAmount($amount) . ' TL';

// ─── SEO başlığı ve açıklaması ──────────────────────────────────────────────
$pageTitle       = "$amountLabel $periodLabel döneminde bugün ne kadar eder? | Para Değeri Hesaplama";
$metaDescription = "$periodLabel döneminde " . $amountLabel . " bugün ne kadar eder? USD, enflasyon (TÜFE) ve gram altın bazındaki güncel karşılığını Para Değeri Hesaplama'da görüntüleyin.";

$canonicalUrl = 'https://icandemir.com/para-degeri-hesaplama/sorgu.php?amount=' . $amount . '&month=' . $selectedMonth . '&year=' . $selectedYear;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDescription) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">
    <?php if ($found): ?>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebPage",
      "name": "<?= htmlspecialchars($pageTitle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>",
      "description": "<?= htmlspecialchars($metaDescription, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>",
      "url": "<?= htmlspecialchars($canonicalUrl) ?>",
      "inLanguage": "tr"
    }
    </script>
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --bg: #f1f5f9;
            --surface: #ffffff;
            --text: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --radius: 1rem;
            --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.07), 0 2px 4px -2px rgb(0 0 0 / 0.05);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 860px;
            margin: 3rem auto;
            padding: 0 1.25rem;
            width: 100%;
        }

        .card {
            background: var(--surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 2.5rem;
        }

        h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.25rem;
            text-align: center;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .query-date {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .results {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .result-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 0.75rem;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .result-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
        }

        .result-value {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        .result-value.empty {
            font-size: 1rem;
            color: #9ca3af;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
        }

        .back-link a {
            color: var(--text-muted);
            font-size: 0.8rem;
            text-decoration: none;
        }

        .back-link a:hover { color: var(--primary); }

        footer {
            text-align: center;
            padding: 1.5rem;
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        footer a {
            color: var(--text-muted);
            text-decoration: none;
            margin: 0 0.5rem;
        }

        footer a:hover { color: var(--primary); }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if (!$valid): ?>
                <h1>Sorgu bulunamadı</h1>
                <p class="subtitle">Geçersiz veya eksik sorgu parametreleri.</p>
            <?php elseif ($notFound): ?>
                <h1>Sorgu bulunamadı</h1>
                <p class="subtitle">Bu sorgu daha önce yapılmamış. Ana sayfadan yeni bir sorgu yapabilirsiniz.</p>
            <?php else: ?>
                <h1><?= htmlspecialchars($amountLabel) ?> <?= htmlspecialchars($periodLabel) ?> döneminde bugün ne kadar eder?</h1>
                <p class="subtitle"><?= htmlspecialchars($periodLabel) ?> dönemindeki <?= htmlspecialchars($amountLabel) ?> değerinin USD, enflasyon (TÜFE) ve gram altın bazındaki kayıtlı karşılığı.</p>
                <p class="query-date">🕒 Bu sorgu <?= date('d.m.Y H:i', strtotime($found['date'])) ?> tarihinde hesaplandı.</p>

                <?php
                $cards = [
                    ['key' => 'present_value_usd',   'label' => 'USD Bazında'],
                    ['key' => 'present_value_enf',   'label' => 'Enflasyon Bazında'],
                    ['key' => 'present_value_altin', 'label' => 'Gram Altın Bazında'],
                ];
                ?>
                <div class="results">
                    <?php foreach ($cards as $card): ?>
                        <?php $value = savedValue($found, $card['key']); ?>
                        <div class="result-card">
                            <span class="result-label"><?= $card['label'] ?></span>
                            <?php if ($value !== null): ?>
                                <span class="result-value"><?= number_format(round($value), 0, ',', '.') ?> TL</span>
                            <?php else: ?>
                                <span class="result-value empty">— Veri yok —</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="back-link">
                    <a href="index.php">← Yeni sorgu yap</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <a href="index.php">Para Değeri Hesaplama</a> ·
        <a href="queries.php">Tüm Sorgular</a> ·
        <a href="asgari-ucret.php">Asgari Ücret</a>
        <?php if ($found !== null && savedValue($found, 'present_value_altin') !== null): ?>
            <br>Gram altın verisi: <a href="https://turkishlirarates.com/" rel="noopener" target="_blank">TurkishLiraRates</a> (CC BY 4.0)
        <?php endif; ?>
    </footer>
</body>
</html>