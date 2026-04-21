<?php
require_once 'Currency.php';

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

echo date('Y-m-d') . " finished\n";