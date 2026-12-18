<?php
// Net aylık asgari ücretler (yeni TL), 2005–2026 — kaynak: ÇSGB resmî verileri.
// Yılı içinde zam yapılan dönemler "1. yarı" / "2. yarı" olarak ayrı gösterilir.
$wages = [
    ['year' => 2005, 'period' => 'Tüm yıl', 'net' => 350.15],
    ['year' => 2006, 'period' => 'Tüm yıl', 'net' => 380.46],
    ['year' => 2007, 'period' => '1. yarı', 'net' => 403.03],
    ['year' => 2007, 'period' => '2. yarı', 'net' => 419.15],
    ['year' => 2008, 'period' => '1. yarı', 'net' => 481.55],
    ['year' => 2008, 'period' => '2. yarı', 'net' => 503.26],
    ['year' => 2009, 'period' => '1. yarı', 'net' => 527.13],
    ['year' => 2009, 'period' => '2. yarı', 'net' => 546.48],
    ['year' => 2010, 'period' => '1. yarı', 'net' => 576.57],
    ['year' => 2010, 'period' => '2. yarı', 'net' => 599.12],
    ['year' => 2011, 'period' => '1. yarı', 'net' => 629.96],
    ['year' => 2011, 'period' => '2. yarı', 'net' => 658.95],
    ['year' => 2012, 'period' => '1. yarı', 'net' => 701.13],
    ['year' => 2012, 'period' => '2. yarı', 'net' => 739.79],
    ['year' => 2013, 'period' => '1. yarı', 'net' => 773.01],
    ['year' => 2013, 'period' => '2. yarı', 'net' => 804.69],
    ['year' => 2014, 'period' => '1. yarı', 'net' => 846.00],
    ['year' => 2014, 'period' => '2. yarı', 'net' => 891.00],
    ['year' => 2015, 'period' => '1. yarı', 'net' => 949.07],
    ['year' => 2015, 'period' => '2. yarı', 'net' => 1000.54],
    ['year' => 2016, 'period' => 'Tüm yıl', 'net' => 1300.99],
    ['year' => 2017, 'period' => 'Tüm yıl', 'net' => 1404.00],
    ['year' => 2018, 'period' => 'Tüm yıl', 'net' => 1603.00],
    ['year' => 2019, 'period' => 'Tüm yıl', 'net' => 2020.90],
    ['year' => 2020, 'period' => 'Tüm yıl', 'net' => 2324.70],
    ['year' => 2021, 'period' => 'Tüm yıl', 'net' => 2825.90],
    ['year' => 2022, 'period' => '1. yarı', 'net' => 4253.40],
    ['year' => 2022, 'period' => '2. yarı', 'net' => 5500.35],
    ['year' => 2023, 'period' => '1. yarı', 'net' => 8506.80],
    ['year' => 2023, 'period' => '2. yarı', 'net' => 11402.32],
    ['year' => 2024, 'period' => 'Tüm yıl', 'net' => 17002.10],
    ['year' => 2025, 'period' => 'Tüm yıl', 'net' => 22104.67],
    ['year' => 2026, 'period' => 'Tüm yıl', 'net' => 28075.50],
];

$yearCounts = array_count_values(array_column($wages, 'year'));
$seenYears  = [];

function fmtTL($val) {
    return number_format($val, 2, ',', '.') . ' TL';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asgari Ücretler (2005–2026) — Para Değeri Hesaplama</title>
    <style>
        :root { --primary: #2563eb; --bg: #f1f5f9; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg); color: #1f2937;
            margin: 0; padding: 40px 20px; min-height: 100vh;
        }
        .container {
            max-width: 640px; margin: 0 auto; background: #fff;
            padding: 2rem; border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / .1), 0 2px 4px -2px rgb(0 0 0 / .1);
        }
        h1 { color: var(--primary); text-align: center; margin-bottom: .5rem; font-size: 1.875rem; font-weight: 700; }
        .subtitle { text-align: center; color: #6b7280; font-size: .9rem; margin-bottom: 2rem; }
        table { width: 100%; border-collapse: collapse; }
        th {
            text-align: left; padding: .6rem .75rem; font-size: .75rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: .05em; color: #6b7280;
            border-bottom: 2px solid #e5e7eb;
        }
        th.num, td.num { text-align: right; }
        td { padding: .6rem .75rem; border-bottom: 1px solid #e5e7eb; }
        tbody tr:last-child td { border-bottom: none; }
        td.year { font-weight: 600; vertical-align: top; }
        td.num { font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .source { margin-top: 1.5rem; font-size: .8rem; color: #9ca3af; text-align: center; }
        .back-link { display: inline-block; margin-top: 2rem; color: var(--primary); text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
        @media (max-width: 600px) { .container { padding: 1.25rem; } }
    </style>
</head>
<body>
<div class="container">
    <h1>Asgari Ücretler (2005–2026)</h1>
    <p class="subtitle">Net aylık asgari ücretler — yeni TL</p>

    <table>
        <thead>
            <tr>
                <th>Yıl</th>
                <th>Dönem</th>
                <th class="num">Net Aylık</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($wages as $w): ?>
                <tr>
                    <?php if (!isset($seenYears[$w['year']])): ?>
                        <td class="year"<?= $yearCounts[$w['year']] > 1 ? ' rowspan="' . $yearCounts[$w['year']] . '"' : '' ?>><?= $w['year'] ?></td>
                        <?php $seenYears[$w['year']] = true; ?>
                    <?php endif; ?>
                    <td><?= $w['period'] ?></td>
                    <td class="num"><?= fmtTL($w['net']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p class="source">Kaynak: ÇSGB resmî verileri (net aylık asgari ücret).</p>

    <a href="index.php" class="back-link">← Ana Sayfaya Dön</a>
</div>
</body>
</html>