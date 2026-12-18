<?php

class Currency
{
    private $url;
    private $headers;
    private $response;
    private $fileName;
    private $fieldName;
    private $startDate;
    private $endDate;

    /**
     * @param string $seriesCode  EVDS seri kodu (nokta ile, örn. "TP.DK.USD.S.YTL")
     * @param string $fieldName   API yanıtındaki alan adı (alt çizgi ile, örn. "TP_DK_USD_S_YTL")
     * @param string $fileName    Verinin kaydedileceği JSON dosyası
     */
    public function __construct(
        string $seriesCode = 'TP.DK.USD.S.YTL',
        string $fieldName  = 'TP_DK_USD_S_YTL',
        string $fileName   = 'kurlar.json'
    ) {
        $this->startDate = '02-01-1950';
        $this->endDate   = date('d-m-Y');
        $this->fieldName = $fieldName;
        $this->fileName  = $fileName;

        // EVDS API URL'si - frequency=5 → aylık ortalama
        $this->url = "https://evds3.tcmb.gov.tr/igmevdsms-dis/series={$seriesCode}&startDate={$this->startDate}&endDate={$this->endDate}&type=json&frequency=5&aggregation_types=avg";

        $this->headers = [
            'key: r5a4N6NLHT'
        ];
    }

    public function fetchData()
    {
        $ch = curl_init($this->url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        $this->response = curl_exec($ch);

        if (curl_errno($ch)) {
            throw new Exception('cURL Hatası: ' . curl_error($ch));
        }

        // PHP 8.0+ cURL tutamaçları referans kalmadığında otomatik serbest bırakılır;
        // curl_close() çağrısı gerekmez.
    }

    public function parseData()
    {
        $decoded = json_decode($this->response, true);

        if (empty($decoded['items'])) {
            throw new Exception("API yanıtı boş veya hatalı: " . $this->url);
        }

        $fileContent = [];
        foreach ($decoded['items'] as $item) {
            if (empty($item[$this->fieldName])) continue; // null/boş değerleri atla
            $fileContent[] = [
                'date'  => $item['Tarih'],
                'value' => $item[$this->fieldName]
            ];
        }
        return $fileContent;
    }

    public function saveToJson()
    {
        $jsonFile = fopen($this->fileName, 'w');
        if ($jsonFile === false) {
            throw new Exception("Dosya açılamadı: " . $this->fileName);
        }

        $jsonData = json_encode($this->parseData());
        if ($jsonData === false) {
            throw new Exception("JSON verisi oluşturulamadı: " . json_last_error_msg());
        }

        $writeResult = fwrite($jsonFile, $jsonData);
        if ($writeResult === false) {
            throw new Exception("JSON verisi yazılamadı: " . $this->fileName);
        }

        fclose($jsonFile);
    }

    public function getData()
    {
        $this->fetchData();
        $this->saveToJson();
    }

    public function readData()
    {
        if (!file_exists($this->fileName) || filesize($this->fileName) === 0) {
            return [];
        }
        $jsonFile = fopen($this->fileName, 'r');
        $data = fread($jsonFile, filesize($this->fileName));
        fclose($jsonFile);
        return json_decode($data, true) ?? [];
    }

    /**
     * Belirli bir dönem (YYYY-M) için değeri döndürür.
     */
    public function getValueForPeriod(string $period): ?float
    {
        $data = $this->readData();
        foreach ($data as $item) {
            if ($item['date'] === $period && !empty($item['value'])) {
                return (float) $item['value'];
            }
        }
        return null;
    }

    /**
     * En son mevcut değeri döndürür.
     */
    public function getLatestValue(): ?array
    {
        $data = $this->readData();
        foreach (array_reverse($data) as $item) {
            if (!empty($item['value'])) {
                return $item;
            }
        }
        return null;
    }
}