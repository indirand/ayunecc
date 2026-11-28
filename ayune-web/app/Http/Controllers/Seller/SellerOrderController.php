<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    public function index(): View
    {   
        Order::where('seller_id', Auth::id())
        ->where('status', 'dikirim')
        ->where('updated_at', '<=', now()->subMinute())
        ->update(['status' => 'selesai']);
        
        $query = Order::where('seller_id', Auth::id())
            ->with(['orderItems.product', 'buyer']);

        if (request('status')) {
            $query->where('status', request('status'));
        }

        $pesanan = $query->latest()->paginate(15);

        $jumlahDiproses   = Order::where('seller_id', Auth::id())->where('status', 'diproses')->count();
        $jumlahDikirim    = Order::where('seller_id', Auth::id())->where('status', 'dikirim')->count();
        $jumlahDibatalkan = Order::where('seller_id', Auth::id())->where('status', 'dibatalkan')->count();

        return view('Seller.pesanan.index', compact('pesanan', 'jumlahDiproses', 'jumlahDikirim', 'jumlahDibatalkan'));
    }

    /**
     * Detail pesanan seller
     */
    public function show(int $id): View
    {
        $order = Order::where('seller_id', Auth::id())
            ->with(['orderItems.product', 'buyer'])
            ->findOrFail($id);

        return view('Seller.pesanan.detail', compact('order'));
    }

    public function aturPengiriman(int $id): View
    {
        $order = Order::where('seller_id', Auth::id())
            ->with(['orderItems.product', 'buyer'])
            ->findOrFail($id);

        $nomorResi = 'CM' . strtoupper(substr(md5($order->id . $order->created_at), 0, 10));

        return view('Seller.pesanan.atur-pengiriman', compact('order', 'nomorResi'));
    }

    public function konfirmasiKirim(Request $request, int $id)
    {
        $order = Order::where('seller_id', Auth::id())->findOrFail($id);

        $order->update([
            'status'  => 'dikirim',
            'catatan' => trim($order->catatan . ' | Resi: ' . ($request->nomor_resi ?? '-') . ' | Metode: ' . ($request->metode ?? '-')),
        ]);

        return response()->json(['success' => true]);
    }

    public function selesaikan(int $id)
    {
        $order = Order::where('seller_id', Auth::id())->findOrFail($id);

        if ($order->status === 'dikirim') {
            $order->update(['status' => 'selesai']);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Seller membatalkan pesanan (hanya status diproses)
     */
    public function batalkanPesanan(Request $request, int $id)
    {
        $request->validate([
            'cancel_reason' => 'required|string|max:255',
        ]);

        $order = Order::where('seller_id', Auth::id())->findOrFail($id);

        if (!in_array($order->status, ['diproses', 'menunggu_konfirmasi', 'dibayar'])) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak bisa dibatalkan'], 422);
        }

        // Kembalikan stok produk
        foreach ($order->orderItems as $item) {
            Product::where('id', $item->product_id)
                ->increment('stok', $item->quantity ?? 1);
        }

        $order->update([
            'status'       => 'dibatalkan',
            'cancelled_by' => 'seller',
            'cancel_reason' => $request->cancel_reason,
            'cancelled_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Seller menambahkan catatan pada pesanan
     */
    public function tambahCatatan(Request $request, int $id)
    {
        $request->validate([
            'seller_notes' => 'required|string|max:500',
        ]);

        $order = Order::where('seller_id', Auth::id())->findOrFail($id);

        $order->update([
            'seller_notes' => $request->seller_notes,
        ]);

        return response()->json(['success' => true]);
    }

    public function cetakLabel(int $id)
    {
        $order = Order::where('seller_id', Auth::id())
            ->with(['orderItems.product', 'buyer'])
            ->findOrFail($id);

        $nomorResi = 'CM' . strtoupper(substr(md5($order->id . $order->created_at), 0, 10));

        return view('Seller.pesanan.label-cetak', compact('order', 'nomorResi'));
    }
}