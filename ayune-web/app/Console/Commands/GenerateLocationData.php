<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class GenerateLocationData extends Command
{
    protected $signature   = 'location:generate';
    protected $description = 'Generate indonesian_locations.json dari API emsifa wilayah Indonesia';

    private const BASE = 'https://www.emsifa.com/api-wilayah-indonesia/api/';

    public function handle(): int
    {
        // ── 1. Provinsi ───────────────────────────────────────────────────────────
        $this->info('Mengambil data provinsi...');
        $provinces = $this->fetchJson('provinces.json');
        if (!$provinces) { $this->error('Gagal mengambil provinsi.'); return 1; }
        $this->line('  ' . count($provinces) . ' provinsi.');

        // ── 2. Proses per provinsi ────────────────────────────────────────────────
        $locations = [];
        $id = 1;

        foreach ($provinces as $prov) {
            $provId   = $prov['id'];
            $provName = $this->titleCase($prov['name']);

            $this->line("  → {$provName}");

            // Kabupaten/Kota
            $cities = $this->fetchJson("regencies/{$provId}.json");
            if (!$cities) continue;

            foreach ($cities as $city) {
                $cityId   = $city['id'];
                $cityName = $this->titleCase($city['name']);

                // Kecamatan
                $districts = $this->fetchJson("districts/{$cityId}.json");
                if (!$districts) continue;

                foreach ($districts as $dist) {
                    $distName = $this->titleCase($dist['name']);

                    // Koordinat perkiraan tengah kota/provinsi (tidak tersedia di API emsifa)
                    // Kita pakai koordinat rata-rata dari mapping provinsi
                    [$lat, $lng] = $this->getProvinceCenter($provName);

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
                usleep(50000); // 50ms delay agar tidak rate-limit
            }
        }

        $this->info(count($locations) . ' entri siap disimpan...');

        // Simpan ke storage/app (runtime)
        $storagePath = storage_path('app/indonesian_locations.json');
        file_put_contents($storagePath, json_encode($locations, JSON_UNESCAPED_UNICODE));
        $this->info("✓ Tersimpan di: {$storagePath}");

        // Simpan juga ke database/data (agar ter-commit ke Git sebagai fallback)
        $fallbackDir = database_path('data');
        if (!is_dir($fallbackDir)) {
            mkdir($fallbackDir, 0755, true);
        }
        $fallbackPath = $fallbackDir . '/indonesian_locations.json';
        file_put_contents($fallbackPath, json_encode($locations, JSON_UNESCAPED_UNICODE));
        $this->info("✓ Fallback tersimpan di: {$fallbackPath}");

        return 0;
    }

    private function fetchJson(string $endpoint): ?array
    {
        try {
            $res = Http::timeout(15)->get(self::BASE . $endpoint);
            return $res->ok() ? $res->json() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function titleCase(string $str): string
    {
        $str = preg_replace('/^(KAB\.\s*|KOTA\s*|KEC\.\s*|KABUPATEN\s*)/i', '', trim($str));
        return mb_convert_case(mb_strtolower($str), MB_CASE_TITLE, 'UTF-8');
    }

    /** Koordinat tengah per provinsi (BPS approximate) */
    private function getProvinceCenter(string $prov): array
    {
        $map = [
            'Aceh'                   => [4.6951,  96.7494],
            'Sumatera Utara'         => [2.1154,  99.5451],
            'Sumatera Barat'         => [-0.7399, 100.8000],
            'Riau'                   => [0.2933,  101.7068],
            'Jambi'                  => [-1.6101, 103.6131],
            'Sumatera Selatan'       => [-3.3194, 103.9144],
            'Bengkulu'               => [-3.7928, 102.2608],
            'Lampung'                => [-4.5585, 105.4068],
            'Kepulauan Bangka Belitung' => [-2.7410, 106.4406],
            'Kepulauan Riau'         => [3.9457,  108.1429],
            'Dki Jakarta'            => [-6.2088, 106.8456],
            'Jawa Barat'             => [-7.0909, 107.6689],
            'Jawa Tengah'            => [-7.1509, 110.1403],
            'Di Yogyakarta'          => [-7.8756, 110.4262],
            'Jawa Timur'             => [-7.5360, 112.2384],
            'Banten'                 => [-6.4058, 106.0640],
            'Bali'                   => [-8.4095, 115.1889],
            'Nusa Tenggara Barat'    => [-8.6529, 117.3616],
            'Nusa Tenggara Timur'    => [-8.6574, 121.0794],
            'Kalimantan Barat'       => [-0.2787, 111.4753],
            'Kalimantan Tengah'      => [-1.6814, 113.3824],
            'Kalimantan Selatan'     => [-3.0926, 115.2838],
            'Kalimantan Timur'       => [0.5387,  116.4194],
            'Kalimantan Utara'       => [3.0731,  116.0413],
            'Sulawesi Utara'         => [0.6246,  123.9750],
            'Sulawesi Tengah'        => [-1.4300, 121.4456],
            'Sulawesi Selatan'       => [-3.6687, 119.9740],
            'Sulawesi Tenggara'      => [-4.1449, 122.1746],
            'Gorontalo'              => [0.5435,  123.0568],
            'Sulawesi Barat'         => [-2.8441, 119.2320],
            'Maluku'                 => [-3.2385, 130.1453],
            'Maluku Utara'           => [1.5709,  127.8088],
            'Papua Barat'            => [-1.3361, 133.1747],
            'Papua'                  => [-4.2699, 138.0804],
            'Papua Selatan'          => [-6.5000, 140.0000],
            'Papua Tengah'           => [-4.0000, 136.0000],
            'Papua Pegunungan'       => [-4.5000, 139.0000],
        ];

        // Cari yang paling cocok
        foreach ($map as $key => $coords) {
            if (stripos($prov, str_replace(['Di ', 'Dki '], ['Di ', 'DKI '], $key)) !== false ||
                stripos($key, $prov) !== false) {
                return $coords;
            }
        }
        return [-6.2088, 106.8456]; // fallback Jakarta
    }
}
