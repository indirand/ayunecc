<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ShippingController extends Controller
{
    /**
     * Base URL dan API Key RajaOngkir V2 dari Komerce.
     * Dokumentasi: https://komerceapi.readme.io/reference/rajaongkir-api
     */
    protected string $baseUrl = 'https://rajaongkir.komerce.id/api/v1';

    protected function headers(): array
    {
        return ['key' => config('services.komerce.key')];
    }

    /**
     * GET /api/shipping/search-destination
     * Cari kecamatan/kota tujuan berdasarkan keyword (untuk autocomplete di frontend).
     * Query param: search (string)
     */
    public function searchDestination(Request $request)
    {
        $request->validate(['search' => 'required|string|min:2']);

        $response = Http::withHeaders($this->headers())
            ->get("{$this->baseUrl}/destination/domestic-destination", [
                'search' => $request->search,
                'limit'  => 10,
                'offset' => 0,
            ]);

        if (!$response->successful()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mencari lokasi tujuan.',
                'raw'     => $response->json(),
            ], $response->status());
        }

        // Teruskan response asli dari API agar frontend bisa melihat struktur field-nya
        $raw = $response->json();

        // Normalisasi: coba berbagai kemungkinan lokasi data di response
        $data = $raw['data'] ?? $raw['rajaongkir']['results'] ?? $raw['results'] ?? [];

        return response()->json([
            'status' => 'success',
            'data'   => $data,
            '_debug' => ['keys_on_first_item' => !empty($data) ? array_keys((array)$data[0]) : []],
        ]);

    }

    /**
     * POST /api/shipping/rates
     * Hitung ongkir berdasarkan subdistrict ID asal & tujuan.
     * Body: destination_subdistrict_id (int), weight (int, gram)
     *
     * origin_subdistrict_id: ID kecamatan toko (Jakarta Pusat - Gambir = 150)
     * Untuk mendapatkan ID yang tepat, cari dulu lewat searchDestination.
     */
    public function getRates(Request $request)
    {
        $request->validate([
            'destination_subdistrict_id' => 'required|integer',
            'weight'                     => 'required|integer|min:1',
        ]);

        // ID kecamatan asal toko (dari .env KOMERCE_ORIGIN_SUBDISTRICT_ID)
        $originId = config('services.komerce.origin_subdistrict_id', 150);

        // PENTING: API Komerce pakai form-urlencoded (bukan JSON),
        // field: origin, destination (bukan *_subdistrict_id), courier (singular)
        $response = Http::withHeaders($this->headers())
            ->asForm()
            ->post("{$this->baseUrl}/calculate/domestic-cost", [
                'origin'      => $originId,
                'destination' => $request->destination_subdistrict_id,
                'weight'      => $request->weight,
                'courier'     => 'jne:sicepat:jnt:anteraja',
            ]);

        $result = $response->json();

        // Response sukses: meta.code == 200 dan data berisi array
        if (!$response->successful() || empty($result['data'])) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['meta']['message'] ?? $result['message'] ?? 'Gagal mengambil data ongkir.',
                'raw'     => $result,
            ], $response->status() ?: 500);
        }

        // Format sesuai tampilan checkout
        // Response keys: name, code, service, description, cost, etd
        $rates = collect($result['data'])
            ->filter(fn($item) => ($item['cost'] ?? 0) > 0) // filter layanan tanpa harga
            ->map(fn($item) => [
                'code'  => $item['code']                                           ?? '-',
                'name'  => ($item['name'] ?? '-') . ' ' . ($item['service'] ?? ''),
                'desc'  => $item['description']                                    ?? '',
                'etd'   => $item['etd']                                            ?? '?',
                'price' => $item['cost']                                           ?? 0,
            ])
            ->values()
            ->toArray();

        return response()->json([
            'status'  => 'success',
            'message' => 'Shipping rates retrieved successfully',
            'data'    => $rates,
        ]);
    }
}