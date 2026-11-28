<?php 

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Order;
use App\Models\RecyclingSubmission;
use App\Enums\ProductStatus;

class DashboardController extends Controller
{
    //index buat nampilin doang bkn masuk smpe detail gt
    public function index(){ 
        $user = auth()->user();
        //cek login ambil data user yg lg login ini

        // Auto-aktifkan produk under_review yang sudah lewat 30 detik
        Product::where('status', ProductStatus::UnderReview)
            ->where('updated_at', '<=', now()->subSeconds(30))
            ->update(['status' => ProductStatus::Aktif]);

        $totalProdukDijual = Product::where('user_id', $user->id)
            ->count();
        //buka tabel ayune produk cari yg sesuai id, itung jumlah data produk yg diajual
        
        $totalProdukTerjual = Product::where('user_id', $user->id)
            ->where('status','terjual')
            ->count();
        //sama aja bedanya ini di filter lagi produk yg udh terjual / kebeli sm org di kolom status
        
        $totalProdukDibeli = Order::where('buyer_id', $user->id)->count();
        
        $totalDaurUlang = RecyclingSubmission::where('user_id', $user->id)
            ->where('status','confirmed')
            ->count();

        $coin = \App\Models\Coin::firstOrCreate(
            ['user_id' => $user->id],
            ['saldo' => 0]
        );
        $saldoKoin = $coin->saldo;

        $riwayatDaurUlang = RecyclingSubmission::where('user_id', $user->id)
            ->latest() //urutkan yg terbaru
            ->take(3) //ambil 3 ajh
            ->get(); //ambil smua baris yg cocok sesuai idnya
        
        // Produk terbaru dari SEMUA seller (untuk ditampilkan di beranda)
        $produkTerbaru = Product::where('status', 'aktif')
            ->where('stok', '>', 0)
            ->with(['category', 'user'])
            ->latest()
            ->take(10)
            ->get();
        
        return view('dashboard', compact(
            'user',
            'totalProdukDijual',
            'totalProdukTerjual',
            'totalProdukDibeli',
            'totalDaurUlang',
            'saldoKoin',
            'riwayatDaurUlang',
            'produkTerbaru'
        ));

    }
}
