<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Models\Store;
use App\Models\StoreAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SellerRegistrationController extends Controller
{
    // ─── Tampilkan step yang sesuai ──────────────────────────

    public function index()
    {
        $user    = Auth::user();
        $profile = $user->sellerProfile;

        if ($profile && $profile->isAktif()) {
            return redirect()->route('seller.dashboard');
        }

        $step = $profile ? $profile->currentStep() : 1;

        return redirect()->route('seller.register.step', ['step' => $step]);
    }

    // ─── Show step ───────────────────────────────────────────

    public function showStep(int $step)
    {
        $user    = Auth::user();
        $profile = $user->sellerProfile;

        $currentStep = $profile ? $profile->currentStep() : 1;
        if ($step > $currentStep) {
            return redirect()->route('seller.register.step', ['step' => $currentStep]);
        }

        $store = $profile?->store;

        return view("Seller.Register.step{$step}", compact('profile', 'store', 'step'));
    }

    // ─── STEP 1: Simpan verifikasi data diri ─────────────────

    public function saveStep1(Request $request)
    {
        $user    = Auth::user();
        $profile = $user->sellerProfile;

        // Foto KTP wajib hanya kalau belum pernah upload
        $fotoRule = $profile?->foto_ktp ? 'nullable|image|max:5120' : 'required|image|max:5120';

        // Verifikasi wajah wajib kalau belum pernah terverifikasi
        $wajahRule = $profile?->verifikasi_wajah ? 'nullable' : 'required';

        $request->validate([
            'tipe_penjual'     => 'required|in:perorangan,perusahaan',
            'nama_ktp'         => 'required|string|max:100',
            'nik'              => 'required|digits:16',
            'foto_ktp'         => $fotoRule,
            'foto_selfie'      => $wajahRule . '|string',
            'verifikasi_wajah' => $wajahRule,
            'setuju_syarat'    => 'accepted',
        ], [
            'nik.digits'             => 'NIK harus 16 digit.',
            'foto_ktp.required'      => 'Foto KTP wajib diupload.',
            'foto_selfie.required'   => 'Verifikasi wajah wajib dilakukan.',
            'setuju_syarat.accepted' => 'Kamu harus menyetujui syarat & ketentuan.',
        ]);

        // Pakai foto KTP baru kalau ada, kalau tidak pakai foto lama
        $fotoPath = $request->hasFile('foto_ktp')
            ? $request->file('foto_ktp')->store('seller/ktp', 'public')
            : $profile?->foto_ktp;

        // Simpan foto selfie dari base64 kalau ada
        $selfiePath      = $profile?->foto_selfie;
        $sudahVerifikasi = $profile?->verifikasi_wajah ?? false;

        if ($request->filled('foto_selfie') && $request->verifikasi_wajah == '1') {
            $base64  = $request->foto_selfie;
            $base64  = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
            $decoded = base64_decode($base64);

            $filename = 'seller/selfie/' . uniqid() . '.jpg';
            Storage::disk('public')->put($filename, $decoded);

            $selfiePath      = $filename;
            $sudahVerifikasi = true;
        }

        SellerProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'tipe_penjual'      => $request->tipe_penjual,
                'nama_ktp'          => $request->nama_ktp,
                'nik'               => $request->nik,
                'foto_ktp'          => $fotoPath,
                'foto_selfie'       => $selfiePath,
                'verifikasi_wajah'  => $sudahVerifikasi,
                'setuju_syarat'     => true,
                'status_verifikasi' => 'step1_done',
            ]
        );

        return redirect()->route('seller.register.step', ['step' => 2])
            ->with('success', 'Data diri berhasil disimpan!');
    }

    // ─── STEP 2: Simpan informasi toko ───────────────────────

    public function saveStep2(Request $request)
    {
        $user    = Auth::user();
        $profile = $user->sellerProfile;

        // Nama toko unique kecuali kalau nama toko tidak berubah
        $existingStore  = Store::where('user_id', $user->id)->first();
        $uniqueNamaToko = $existingStore && $existingStore->nama_toko === $request->nama_toko
            ? 'required|string|max:30'
            : 'required|string|max:30|unique:stores,nama_toko';

        $request->validate([
            'nama_toko'         => $uniqueNamaToko,
            'nomor_hp'          => 'required|string|max:20',
            'email_toko'        => 'nullable|email|max:100',
            'jasa_pengiriman'   => 'required|array|min:1',
            'jasa_pengiriman.*' => 'string',
            'nama_penerima'     => 'required|string|max:100',
            'no_hp_alamat'      => 'required|string|max:20',
            'alamat_lengkap'    => 'required|string',
            'kecamatan'         => 'required|string|max:100',
            'kota'              => 'required|string|max:100',
            'provinsi'          => 'required|string|max:100',
            'kode_pos'          => 'required|string|max:10',
            'subdistrict_id'    => 'required|integer',
            'latitude'          => 'required|numeric',
            'longitude'         => 'required|numeric',
        ]);

        // Slug: pakai slug lama kalau sudah ada, generate baru kalau belum
        $slug = $existingStore?->slug ?? Store::generateSlug($request->nama_toko);

        $store = Store::updateOrCreate(
            ['user_id' => $user->id],
            [
                'seller_profile_id' => $profile->id,
                'nama_toko'         => $request->nama_toko,
                'slug'              => $slug,
                'nomor_hp'          => $request->nomor_hp,
                'email_toko'        => $request->email_toko,
                'jasa_pengiriman'   => $request->jasa_pengiriman,
            ]
        );

        StoreAddress::updateOrCreate(
            ['store_id' => $store->id, 'is_primary' => true],
            [
                'label'          => 'Alamat Utama',
                'nama_penerima'  => $request->nama_penerima,
                'no_hp'          => $request->no_hp_alamat,
                'alamat_lengkap' => $request->alamat_lengkap,
                'kecamatan'      => $request->kecamatan,
                'kota'           => $request->kota,
                'provinsi'       => $request->provinsi,
                'kode_pos'       => $request->kode_pos,
                'subdistrict_id' => $request->subdistrict_id,
                'latitude'       => $request->latitude,
                'longitude'      => $request->longitude,
            ]
        );

        $profile->update(['status_verifikasi' => 'step2_done']);

        return redirect()->route('seller.register.step', ['step' => 3])
            ->with('success', 'Informasi toko berhasil disimpan!');
    }

    // ─── STEP 3: Upload produk pertama + Selesai onboarding ──

    public function finishOnboarding(Request $request)
    {
        $profile = Auth::user()->sellerProfile;

        // Validasi data produk dari form step 3
        $request->validate([
            'nama_produk'    => 'required|string|max:255',
            'deskripsi'      => 'required|string|max:3000',
            'kategori'       => 'required|string',
            'kondisi'        => 'required|in:Baru,Preloved',
            'persen_sisa'    => 'nullable|integer|min:10|max:100',
            'harga'          => 'required|numeric|min:1000',
            'stok'           => 'required|integer|min:1',
            'berat'          => 'required|integer|min:1',
            'foto_produk'    => 'required|array|min:1|max:9',
            'foto_produk.*'  => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'foto_produk.required' => 'Upload minimal 1 foto produk.',
            'harga.min'            => 'Harga minimal Rp 1.000.',
            'berat.required'       => 'Berat produk wajib diisi.',
        ]);

        // Upload semua foto produk
        $pathFoto = [];
        foreach ($request->file('foto_produk') as $file) {
            $pathFoto[] = $file->store('produk', 'public');
        }

        // Map kategori string ke category_id
        $category = \App\Models\Category::where('nama', $request->kategori)->first();
        $categoryId = $category?->id;

        // Map kondisi: 'Preloved' → 'bekas', 'Baru' → 'baru'
        $kondisi = $request->kondisi === 'Preloved' ? 'bekas' : 'baru';
        $persenSisa = $kondisi === 'baru' ? 100 : ($request->persen_sisa ?? 70);

        // Buat produk
        \App\Models\Product::create([
            'user_id'         => Auth::id(),
            'category_id'     => $categoryId,
            'nama_produk'     => $request->nama_produk,
            'deskripsi'       => $request->deskripsi,
            'kondisi'         => $kondisi,
            'persen_sisa'     => $persenSisa,
            'harga'           => $request->harga,
            'berat_gram'      => $request->berat,
            'stok'            => $request->stok,
            'foto'            => $pathFoto,
            'status'          => \App\Enums\ProductStatus::UnderReview,
        ]);

        // Aktifkan seller profile
        $profile->update([
            'status_verifikasi' => 'aktif',
            'verified_at'       => now(),
        ]);

        return redirect()->route('seller.dashboard')
            ->with('success', 'Selamat! Toko kamu sudah aktif dan produk pertamamu sedang direview 🌸');
    }
    // ─── SKIP STEP 3: Langsung aktifkan toko tanpa produk ────────
    public function skipStep3()
    {
        $profile = Auth::user()->sellerProfile;
        $profile->update([
            'status_verifikasi' => 'aktif',
            'verified_at'       => now(),
        ]);

        return redirect()->route('seller.dashboard')
            ->with('success', 'Toko kamu sudah aktif! Yuk tambah produk kapanpun kamu siap 🌿');
    }
}