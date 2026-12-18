<?php
require_once 'Currency.php';

$resultMessage   = '';
$results         = []; // ['usd' => val, 'enf' => val, 'altin' => val]
$amount          = '';
$selectedMonth   = '';
$selectedYear    = '';

$turkishMonths = [
    1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
    5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
    9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
];

if (isset($_GET['amount'], $_GET['month'], $_GET['year'])) {
    $amount        = filter_input(INPUT_GET, 'amount', FILTER_VALIDATE_FLOAT);
    $selectedMonth = filter_input(INPUT_GET, 'month',  FILTER_VALIDATE_INT);
    $selectedYear  = filter_input(INPUT_GET, 'year',   FILTER_VALIDATE_INT);

    $currentYear  = (int) date('Y');
    $currentMonth = (int) date('n');

    $validMonth = ($selectedMonth >= 1 && $selectedMonth <= 12);
    $validYear  = ($selectedYear >= 1950 && $selectedYear <= $currentYear);
    if ($validYear && $selectedYear == $currentYear && $selectedMonth > $currentMonth) {
        $validMonth = false;
    }

    if ($amount !== false && $amount > 0 && $validMonth && $validYear) {
        $targetPeriod = $selectedYear . '-' . $selectedMonth;
        $monthName    = $turkishMonths[$selectedMonth];
        $errors       = [];

        // ── 1. USD/TL ──────────────────────────────────────────────────
        try {
            $usdSeries  = new Currency('TP.DK.USD.S.YTL', 'TP_DK_USD_S_YTL', 'kurlar.json');
            $pastUsd    = $usdSeries->getValueForPeriod($targetPeriod);
            $latestUsd  = $usdSeries->getLatestValue();

            if ($pastUsd === null) {
                throw new Exception("$monthName $selectedYear için USD/TL verisi bulunamadı.");
            }
            if (!$latestUsd) {
                throw new Exception("Güncel USD/TL verisi alınamadı.");
            }

            $results['usd'] = ($amount / $pastUsd) * (float) $latestUsd['value'];
            $results['usd_period'] = $latestUsd['date'];
        } catch (Exception $e) {
            $errors['usd'] = $e->getMessage();
        }

        // ── 2. Enflasyon (TÜFE) ────────────────────────────────────────
        try {
            $enfSeries  = new Currency('TP.TUKFIY2025.GENEL', 'TP_TUKFIY2025_GENEL', 'enflasyon.json');
            $pastEnf    = $enfSeries->getValueForPeriod($targetPeriod);
            $latestEnf  = $enfSeries->getLatestValue();

            if ($pastEnf === null) {
                throw new Exception("$monthName $selectedYear için enflasyon verisi bulunamadı. (Seri 2005'ten itibaren mevcut)");
            }
            if (!$latestEnf) {
                throw new Exception("Güncel enflasyon verisi alınamadı.");
            }

            $results['enf'] = $amount * ((float) $latestEnf['value'] / $pastEnf);
            $results['enf_period'] = $latestEnf['date'];
        } catch (Exception $e) {
            $errors['enf'] = $e->getMessage();
        }

        // ── 3. Altın ───────────────────────────────────────────────────
        try {
            $altinSeries  = new Currency('TP.MK.KUL.YTL', 'TP_MK_KUL_YTL', 'altin.json');
            $pastAltin    = $altinSeries->getValueForPeriod($targetPeriod);
            $latestAltin  = $altinSeries->getLatestValue();

            if ($pastAltin === null) {
                throw new Exception("$monthName $selectedYear için altın verisi bulunamadı.");
            }
            if (!$latestAltin) {
                throw new Exception("Güncel altın verisi alınamadı.");
            }

            $results['altin'] = ($amount / $pastAltin) * (float) $latestAltin['value'];
            $results['altin_period'] = $latestAltin['date'];
        } catch (Exception $e) {
            $errors['altin'] = $e->getMessage();
        }

        // Sorguyu kaydet (en az bir sonuç varsa)
        if (!empty($results)) {
            $queryData = [
                'month'              => $selectedMonth,
                'year'               => $selectedYear,
                'amount'             => $amount,
                'present_value'      => $results['usd'] ?? null,   // geriye dönük uyumluluk
                'present_value_usd'  => $results['usd']   ?? null,
                'present_value_enf'  => $results['enf']   ?? null,
                'present_value_altin'=> $results['altin'] ?? null,
                'date'               => date('Y-m-d H:i:s'),
            ];

            $queriesFile = 'queries.json';
            $queries = [];
            if (file_exists($queriesFile)) {
                $queries = json_decode(file_get_contents($queriesFile), true) ?? [];
            }
            $queries[] = $queryData;
            if (count($queries) > 1000) {
                $queries = array_slice($queries, -1000);
            }
            file_put_contents($queriesFile, json_encode($queries, JSON_PRETTY_PRINT));
        }

    } else {
        $resultMessage = "Lütfen geçerli bir miktar, ay ve yıl giriniz.";
    }
}

// Çıktı dönemini okunabilir yap: "2026-3" → "Mart 2026"
function formatPeriod($periodStr, $months) {
    if (!$periodStr) return '';
    [$y, $m] = explode('-', $periodStr);
    return ($months[(int)$m] ?? $m) . ' ' . $y;
}

$startYear    = 1950;
$currentYear  = (int) date('Y');
$currentMonth = (int) date('n');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Geçmiş Para Değeri Hesaplama</title>
    <style>
        :root {
            --primary:   #2563eb;
            --usd-color: #2563eb;
            --enf-color: #c2410c;
            --altin-color: #b45309;
            --success-bg: #f0fdf4;
            --success-border: #bbf7d0;
            --success-text: #16a34a;
            --error-bg: #fef2f2;
            --error-border: #fecaca;
            --error-text: #dc2626;
            --bg: #f1f5f9;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: #1f2937;
            margin: 0;
            padding: 40px 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }
        .container {
            background: #fff;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / .1), 0 2px 4px -2px rgb(0 0 0 / .1);
            max-width: 48rem;
            width: 100%;
        }
        h1 { color: var(--primary); text-align: center; margin-bottom: 2rem; font-size: 1.875rem; font-weight: 700; }
        h1 a { color: inherit; text-decoration: none; }
        form { display: flex; flex-direction: column; gap: 1.5rem; }
        label { font-weight: 500; color: #4b5563; display: block; margin-bottom: .5rem; }
        input[type="number"], select {
            width: 100%; padding: .75rem; border: 1px solid #d1d5db;
            border-radius: .5rem; font-size: 1rem; transition: all .2s;
            background: #fff; box-sizing: border-box; -moz-appearance: textfield;
        }
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .form-group { width: 100%; box-sizing: border-box; }
        .form-row { display: flex; gap: 1rem; }
        .form-row .form-group { flex: 1; }
        input[type="number"]:focus, select:focus {
            outline: none; border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37,99,235,.1);
        }
        input[type="submit"] {
            background: var(--primary); color: #fff; border: none;
            padding: .875rem 1.5rem; border-radius: .5rem; font-size: 1rem;
            font-weight: 600; cursor: pointer; transition: all .2s; width: 100%;
        }
        input[type="submit"]:hover { background: #1d4ed8; transform: translateY(-1px); }
        input[type="submit"]:active { transform: translateY(0); }

        /* Sonuç kartları */
        .results-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 2rem;
        }
        .result-card {
            border-radius: .75rem;
            padding: 1.25rem;
            text-align: center;
            border: 1px solid;
        }
        .result-card.success {
            background: var(--success-bg);
            border-color: var(--success-border);
        }
        .result-card.error {
            background: var(--error-bg);
            border-color: var(--error-border);
            color: var(--error-text);
            font-size: .9rem;
        }
        .card-label {
            font-size: .8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: .5rem;
        }
        .card-label.usd   { color: var(--usd-color); }
        .card-label.enf   { color: var(--enf-color); }
        .card-label.altin { color: var(--altin-color); }
        .card-value {
            font-size: 1.6rem;
            font-weight: 700;
            margin: .4rem 0;
            display: block;
        }
        .card-value.usd   { color: var(--usd-color); }
        .card-value.enf   { color: var(--enf-color); }
        .card-value.altin { color: var(--altin-color); }
        .card-meta {
            font-size: .75rem;
            color: #6b7280;
            margin-top: .25rem;
        }
        .form-error {
            margin-top: 1.5rem; padding: 1rem; border-radius: .75rem;
            background: var(--error-bg); border: 1px solid var(--error-border);
            color: var(--error-text); text-align: center;
        }
        .queries-link {
            display: block; text-align: center; margin-top: 2rem; padding: 1rem;
            color: var(--primary); text-decoration: none; font-weight: 500;
            border-top: 1px solid #e5e7eb;
        }
        .queries-link:hover { text-decoration: underline; }
        @media (max-width: 640px) {
            .container { padding: 1.5rem; }
            .results-grid { grid-template-columns: 1fr; }
            .form-row { flex-direction: column; gap: 1.5rem; }
            .card-value { font-size: 1.4rem; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1><a href=".">Para Değeri Hesaplama</a></h1>
    <form method="GET" action="">
        <div class="form-group">
            <label for="amount">Para Miktarı (TL):</label>
            <input type="number" id="amount" name="amount" step="0.01" required
                   value="<?= htmlspecialchars((string)$amount) ?>">
        </div>
        <div>
            <label>Tarih Seçin (Ay / Yıl):</label>
            <div class="form-row">
                <div class="form-group">
                    <select id="month" name="month" required>
                        <option value="" disabled selected>-- Ay --</option>
                        <?php foreach ($turkishMonths as $num => $name):
                            $sel = ($num == $selectedMonth) ? 'selected' : ''; ?>
                            <option value="<?= $num ?>" <?= $sel ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <select id="year" name="year" required>
                        <option value="" disabled selected>-- Yıl --</option>
                        <?php for ($i = $currentYear; $i >= $startYear; $i--):
                            $sel = ($i == $selectedYear) ? 'selected' : ''; ?>
                            <option value="<?= $i ?>" <?= $sel ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>
        <div>
            <input type="submit" value="Hesapla">
        </div>
    </form>

    <?php if ($resultMessage): ?>
        <div class="form-error"><?= htmlspecialchars($resultMessage) ?></div>
    <?php endif; ?>

    <?php if (!empty($results) || !empty($errors)): ?>
        <div class="results-grid">

            <!-- USD Kartı -->
            <?php if (isset($results['usd'])): ?>
                <div class="result-card success">
                    <div class="card-label usd">💵 Dolar Bazlı</div>
                    <span class="card-value usd"><?= number_format(round($results['usd']), 0, ',', '.') ?> TL</span>
                    <div class="card-meta">
                        <?= htmlspecialchars($turkishMonths[$selectedMonth] . ' ' . $selectedYear) ?> →
                        <?= htmlspecialchars(formatPeriod($results['usd_period'] ?? '', $turkishMonths)) ?>
                    </div>
                </div>
            <?php elseif (isset($errors['usd'])): ?>
                <div class="result-card error">
                    <div class="card-label usd">💵 Dolar Bazlı</div>
                    <?= htmlspecialchars($errors['usd']) ?>
                </div>
            <?php endif; ?>

            <!-- Enflasyon Kartı -->
            <?php if (isset($results['enf'])): ?>
                <div class="result-card success">
                    <div class="card-label enf">📈 Enflasyon Bazlı</div>
                    <span class="card-value enf"><?= number_format(round($results['enf']), 0, ',', '.') ?> TL</span>
                    <div class="card-meta">
                        <?= htmlspecialchars($turkishMonths[$selectedMonth] . ' ' . $selectedYear) ?> →
                        <?= htmlspecialchars(formatPeriod($results['enf_period'] ?? '', $turkishMonths)) ?>
                    </div>
                </div>
            <?php elseif (isset($errors['enf'])): ?>
                <div class="result-card error">
                    <div class="card-label enf">📈 Enflasyon Bazlı</div>
                    <?= htmlspecialchars($errors['enf']) ?>
                </div>
            <?php endif; ?>

            <!-- Altın Kartı -->
            <?php if (isset($results['altin'])): ?>
                <div class="result-card success">
                    <div class="card-label altin">🟡 Altın Bazlı</div>
                    <span class="card-value altin"><?= number_format(round($results['altin']), 0, ',', '.') ?> TL</span>
                    <div class="card-meta">
                        <?= htmlspecialchars($turkishMonths[$selectedMonth] . ' ' . $selectedYear) ?> →
                        <?= htmlspecialchars(formatPeriod($results['altin_period'] ?? '', $turkishMonths)) ?>
                    </div>
                </div>
            <?php elseif (isset($errors['altin'])): ?>
                <div class="result-card error">
                    <div class="card-label altin">🟡 Altın Bazlı</div>
                    <?= htmlspecialchars($errors['altin']) ?>
                </div>
            <?php endif; ?>

        </div>
    <?php endif; ?>

    <a href="queries.php" class="queries-link">Tüm Sorguları Görüntüle</a>
</div>

</body>
</html>
