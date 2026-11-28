<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    /**
     * Kirim review dari pembeli untuk sebuah order item
     */
    public function store(Request $request)
    {
        $request->validate([
            'order_id'      => 'required|exists:ayune_orders,id',
            'order_item_id' => 'required|exists:ayune_order_items_,id',
            'rating'        => 'required|integer|min:1|max:5',
            'komentar'      => 'nullable|string|max:500',
        ]);

        $userId = Auth::id();

        // Pastikan order milik pembeli ini dan sudah selesai
        $order = Order::where('id', $request->order_id)
            ->where('buyer_id', $userId)
            ->where('status', 'selesai')
            ->firstOrFail();

        // Pastikan order_item milik order ini
        $item = OrderItem::where('id', $request->order_item_id)
            ->where('order_id', $order->id)
            ->firstOrFail();

        // Cek sudah pernah review item ini belum
        $existing = ProductReview::where('order_item_id', $item->id)
            ->where('buyer_id', $userId)
            ->first();

        if ($existing) {
            return back()->with('error', 'Kamu sudah pernah memberikan ulasan untuk produk ini.');
        }

        // Simpan review
        ProductReview::create([
            'order_id'      => $order->id,
            'order_item_id' => $item->id,
            'product_id'    => $item->product_id,
            'buyer_id'      => $userId,
            'seller_id'     => $item->seller_id,
            'rating'        => $request->rating,
            'komentar'      => $request->komentar,
        ]);

        // Update rating rata-rata di tabel stores
        $this->updateStoreRating($item->seller_id);

        return back()->with('success', 'Ulasan berhasil dikirim! Terima kasih 🌸');
    }

    /**
     * Seller membalas sebuah review
     */
    public function reply(Request $request, ProductReview $review)
    {
        $request->validate([
            'balasan_seller' => 'required|string|max:500',
        ]);

        // Pastikan seller yang balas adalah seller pemilik review ini
        if ($review->seller_id !== Auth::id()) {
            abort(403);
        }

        $review->update([
            'balasan_seller' => $request->balasan_seller,
            'dibalas_at'     => now(),
        ]);

        return back()->with('success', 'Balasan berhasil dikirim!');
    }

    /**
     * Hitung ulang rating rata-rata toko dan simpan ke stores.rating
     */
    private function updateStoreRating(int $sellerId): void
    {
        $avg = ProductReview::where('seller_id', $sellerId)->avg('rating');
        $store = Store::where('user_id', $sellerId)->first();
        if ($store) {
            $store->update(['rating' => round($avg ?? 0, 1)]);
        }
    }
}
