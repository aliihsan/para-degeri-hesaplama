<?php
require_once 'Currency.php';

// Currency göreli dosya adı kullanır; json dosyalarının her zaman betiğin
// kendi klasörüne yazılması için çalışma dizini sabitlenir.
chdir(__DIR__);

// altin.json anlık görüntüsü EVDS çekiminden ÖNCE alınır: getData() dosyayı
// tamamen yeniden yazıyor. Arşiv erişilemezse daha önce eklenmiş kuyruk
// ayları bu anlık görüntüden geri yükleniyor.
$oldAltinRaw = @file_get_contents(__DIR__ . '/altin.json');

// USD/TL paritesi
$usd = new Currency('TP.DK.USD.S.YTL', 'TP_DK_USD_S_YTL', 'kurlar.json');
$usd->getData();
echo date('Y-m-d H:i:s') . " - kurlar.json güncellendi\n";

// Enflasyon (TÜFE Genel Endeksi)
$enf = new Currency('TP.TUKFIY2025.GENEL', 'TP_TUKFIY2025_GENEL', 'enflasyon.json');
$enf->getData();
echo date('Y-m-d H:i:s') . " - enflasyon.json güncellendi\n";

// Altın (Gram altın TL)
$altin = new Currency('TP.MK.KUL.YTL', 'TP_MK_KUL_YTL', 'altin.json');
$altin->getData();
echo date('Y-m-d H:i:s') . " - altin.json güncellendi\n";

/**
 * EVDS biçimindeki "2026-5" tarihini sıralanabilir tamsayı ay anahtarına
 * (ör. 202605) çevirir. Geçersiz tarihte 0 döner.
 */
function goldMonthKey(string $date): int
{
    if (!preg_match('/^(\d{4})-(\d{1,2})$/', $date, $m)) {
        return 0;
    }
    return (int) $m[1] * 100 + (int) $m[2];
}

/**
 * turkishlirarates.com arşivinden aylık gram altın fiyatı (TL/gram) CSV'sini
 * indirir. Ay sıralıartsı ['2026-6' => '6277.16000000', ...] biçiminde döner.
 * API erişilemez ya da geçerli satır çözümlenemezse hata fırlatır.
 */
function fetchArchiveGold(): array
{
    $ch = curl_init('https://turkishlirarates.com/data/v1/archive/gold/monthly.csv');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_USERAGENT      => 'para-degeri-hesaplama/1.0',
    ]);
    $csv    = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $errno  = curl_errno($ch);

    if ($errno !== 0) {
        throw new Exception('arşiv CSV cURL hatası: ' . $errno);
    }
    if ($status !== 200 || !is_string($csv) || trim($csv) === '') {
        throw new Exception('arşiv CSV alınamadı: HTTP ' . $status);
    }

    $rows = [];
    foreach (preg_split('/\r\n|\r|\n/', $csv) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        // Veri satırı biçimi: 2026-12,6107.30,... (başlık ve dipnot satırları eşleşmez)
        if (!preg_match('/^(\d{4})-(\d{1,2}),([0-9]+(?:\.[0-9]+)?),/', $line, $m)) {
            continue;
        }
        $year  = (int) $m[1];
        $month = (int) $m[2];
        $value = (float) $m[3];
        if ($month < 1 || $month > 12 || $value <= 0) {
            continue;
        }
        $rows[$year * 100 + $month] = number_format($value, 8, '.', '');
    }

    if ($rows === []) {
        throw new Exception('arşiv CSV: geçerli satır yok');
    }

    // Tamsayı anahtarlarla sayısal sırala, ardından EVDS biçimine çevir
    ksort($rows);
    $result = [];
    foreach ($rows as $key => $value) {
        $result[intdiv($key, 100) . '-' . ($key % 100)] = $value;
    }
    return $result;
}

/**
 * $sourceRows içindeki ayları altin.json'a EKLEME YAPARAK ekler.
 * Mevcut ay asla üzerine yazılmaz; yalnızca son EVDS ayından sonraki aylar
 * ve dosyada henüz olmayan ay kayıtları eklenir. Dosya okunamaz/çözümlenemezse
 * doğrulanamaz bir durum yazmamak için hata fırlatır.
 * Eklenen ay sayısını döner.
 */
function mergeGoldMonths(string $altinFile, array $sourceRows): int
{
    $raw = @file_get_contents($altinFile);
    if ($raw === false || trim($raw) === '') {
        throw new Exception('altin.json okunamadı veya boş');
    }
    $current = json_decode($raw, true);
    if (!is_array($current) || $current === []) {
        throw new Exception('altin.json çözümlenemedi veya boş');
    }

    $maxKey   = 0;
    $existing = [];
    foreach ($current as $row) {
        if (!isset($row['date'])) {
            continue;
        }
        $key = goldMonthKey((string) $row['date']);
        if ($key <= 0) {
            continue;
        }
        $existing[(string) $row['date']] = true;
        if ($key > $maxKey) {
            $maxKey = $key;
        }
    }

    $appended = 0;
    $rows     = $current;
    foreach ($sourceRows as $date => $value) {
        $date = (string) $date;
        $key  = goldMonthKey($date);
        // Yalnızca son EVDS ayından sonraki ve dosyada olmayan aylar
        if ($key <= 0 || $key <= $maxKey || isset($existing[$date])) {
            continue;
        }
        $rows[] = [
            'date'  => $date,
            'value' => is_numeric($value) ? number_format((float) $value, 8, '.', '') : (string) $value,
        ];
        $existing[$date] = true;
        $maxKey          = $key;
        $appended++;
    }

    if ($appended > 0) {
        file_put_contents($altinFile, json_encode($rows), LOCK_EX);
    }
    return $appended;
}

// EVDS TP.MK.KUL.YTL serisi Mayıs 2026'dan beri güncellenmiyor; eksik kalan
// aylar turkishlirarates.com arşivinden ekleniyor. Arşiv erişilemezse
// anlık görüntüden daha önce eklenmiş kuyruk ayları geri yükleniyor.
try {
    $appended = mergeGoldMonths(__DIR__ . '/altin.json', fetchArchiveGold());
    echo date('Y-m-d H:i:s') . " - altin.json: $appended ay arşivden eklendi\n";
} catch (Throwable $e) {
    echo date('Y-m-d H:i:s') . " - arşiv eklemesi yapılamadı: " . $e->getMessage() . "\n";
    try {
        $restored = mergeGoldMonths(__DIR__ . '/altin.json', json_decode((string) $oldAltinRaw, true) ?: []);
        echo date('Y-m-d H:i:s') . " - altin.json: $restored ay kuyruk geri yüklendi\n";
    } catch (Throwable $restoreError) {
        echo date('Y-m-d H:i:s') . " - kuyruk geri yükleme yapılamadı: " . $restoreError->getMessage() . "\n";
    }
}

echo date('Y-m-d') . " finished\n";