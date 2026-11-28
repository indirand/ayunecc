<?php
/**
 * Script standalone untuk generate indonesian_locations.json
 * Jalankan: php database/data/generate_locations.php
 * 
 * Mengambil data dari API emsifa wilayah Indonesia
 */

$BASE = 'https://www.emsifa.com/api-wilayah-indonesia/api/';

function fetchJson(string $url): ?array {
    $ctx = stream_context_create(['http' => ['timeout' => 15]]);
    $res = @file_get_contents($url, false, $ctx);
    return $res ? json_decode($res, true) : null;
}

function titleCase(string $str): string {
    $str = preg_replace('/^(KAB\.\s*|KOTA\s*|KEC\.\s*|KABUPATEN\s*)/i', '', trim($str));
    return mb_convert_case(mb_strtolower($str), MB_CASE_TITLE, 'UTF-8');
}

$provinceCoords = [
    'Aceh' => [4.6951, 96.7494],
    'Sumatera Utara' => [2.1154, 99.5451],
    'Sumatera Barat' => [-0.7399, 100.8000],
    'Riau' => [0.2933, 101.7068],
    'Jambi' => [-1.6101, 103.6131],
    'Sumatera Selatan' => [-3.3194, 103.9144],
    'Bengkulu' => [-3.7928, 102.2608],
    'Lampung' => [-4.5585, 105.4068],
    'Kepulauan Bangka Belitung' => [-2.7410, 106.4406],
    'Kepulauan Riau' => [3.9457, 108.1429],
    'Dki Jakarta' => [-6.2088, 106.8456],
    'Jawa Barat' => [-7.0909, 107.6689],
    'Jawa Tengah' => [-7.1509, 110.1403],
    'Di Yogyakarta' => [-7.8756, 110.4262],
    'Jawa Timur' => [-7.5360, 112.2384],
    'Banten' => [-6.4058, 106.0640],
    'Bali' => [-8.4095, 115.1889],
    'Nusa Tenggara Barat' => [-8.6529, 117.3616],
    'Nusa Tenggara Timur' => [-8.6574, 121.0794],
    'Kalimantan Barat' => [-0.2787, 111.4753],
    'Kalimantan Tengah' => [-1.6814, 113.3824],
    'Kalimantan Selatan' => [-3.0926, 115.2838],
    'Kalimantan Timur' => [0.5387, 116.4194],
    'Kalimantan Utara' => [3.0731, 116.0413],
    'Sulawesi Utara' => [0.6246, 123.9750],
    'Sulawesi Tengah' => [-1.4300, 121.4456],
    'Sulawesi Selatan' => [-3.6687, 119.9740],
    'Sulawesi Tenggara' => [-4.1449, 122.1746],
    'Gorontalo' => [0.5435, 123.0568],
    'Sulawesi Barat' => [-2.8441, 119.2320],
    'Maluku' => [-3.2385, 130.1453],
    'Maluku Utara' => [1.5709, 127.8088],
    'Papua Barat' => [-1.3361, 133.1747],
    'Papua' => [-4.2699, 138.0804],
    'Papua Selatan' => [-6.5000, 140.0000],
    'Papua Tengah' => [-4.0000, 136.0000],
    'Papua Pegunungan' => [-4.5000, 139.0000],
    'Papua Barat Daya' => [-1.5000, 132.0000],
];

function getProvinceCenter(string $prov, array $map): array {
    foreach ($map as $key => $coords) {
        if (stripos($prov, $key) !== false || stripos($key, $prov) !== false) {
            return $coords;
        }
    }
    return [-6.2088, 106.8456];
}

echo "Mengambil data provinsi...\n";
$provinces = fetchJson($BASE . 'provinces.json');
if (!$provinces) { echo "GAGAL mengambil provinsi!\n"; exit(1); }
echo count($provinces) . " provinsi ditemukan.\n";

$locations = [];
$id = 1;

foreach ($provinces as $prov) {
    $provId   = $prov['id'];
    $provName = titleCase($prov['name']);
    echo "  → {$provName}\n";

    $cities = fetchJson($BASE . "regencies/{$provId}.json");
    if (!$cities) continue;

    foreach ($cities as $city) {
        $cityId   = $city['id'];
        $cityName = titleCase($city['name']);

        $districts = fetchJson($BASE . "districts/{$cityId}.json");
        if (!$districts) continue;

        foreach ($districts as $dist) {
            $distName = titleCase($dist['name']);
            [$lat, $lng] = getProvinceCenter($provName, $GLOBALS['provinceCoords']);

            $locations[] = [
                'id'               => $id++,
                'subdistrict_name' => $distName,
                'district_name'    => $distName,
                'city_name'        => $cityName,
                'province_name'    => $provName,
                'latitude'         => $lat,
                'longitude'        => $lng,
            ];
        }
        usleep(50000);
    }
}

echo count($locations) . " entri siap disimpan...\n";

$dir = __DIR__;
$path = $dir . '/indonesian_locations.json';
file_put_contents($path, json_encode($locations, JSON_UNESCAPED_UNICODE));
echo "✓ Tersimpan di: {$path}\n";

// Also copy to storage/app if running from project root
$storagePath = dirname(__DIR__, 2) . '/storage/app/indonesian_locations.json';
$storageDir = dirname($storagePath);
if (is_dir($storageDir)) {
    file_put_contents($storagePath, json_encode($locations, JSON_UNESCAPED_UNICODE));
    echo "✓ Juga tersimpan di: {$storagePath}\n";
}
