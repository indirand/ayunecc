<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    <title>Detail Pesanan #{{ $order->id }} - AYU-NE</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #f9f5f5; color: #3b1a1a; }

        .content { max-width: 620px; margin: 0 auto; padding: 32px 20px 60px; }

        .page-header { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
        .back-btn { font-size: 20px; color: #3b1a1a; text-decoration: none; font-weight: 600; }
        .page-title { font-size: 20px; font-weight: 800; color: #3b1a1a; }

        .card { background: white; border-radius: 16px; padding: 20px; margin-bottom: 14px; border: 1px solid #f5e0e0; }
        .card-title { font-size: 14px; font-weight: 700; color: #3b1a1a; margin-bottom: 14px; }

        .produk-item {
            display: flex; align-items: flex-start; gap: 14px;
            padding-bottom: 14px; margin-bottom: 14px; border-bottom: 1px solid #f9f0f2;
        }
        .produk-item:last-child { border-bottom: none; padding-bottom: 0; margin-bottom: 0; }

        .produk-thumb {
            width: 56px; height: 56px; border-radius: 10px;
            background: #fdf0f2; flex-shrink: 0; overflow: hidden;
        }
        .produk-thumb img { width: 100%; height: 100%; object-fit: cover; }

        .produk-name { font-size: 14px; font-weight: 600; color: #3b1a1a; margin-bottom: 3px; }
        .produk-qty  { font-size: 12px; color: #9a6a6a; margin-bottom: 3px; }
        .produk-price { font-size: 14px; font-weight: 800; color: #3b1a1a; }

        .info-row { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 6px; }
        .info-icon  { font-size: 16px; flex-shrink: 0; margin-top: 1px; }
        .info-label { font-size: 14px; font-weight: 700; color: #3b1a1a; margin-bottom: 4px; }
        .info-text  { font-size: 13px; color: #7a4a4a; line-height: 1.6; }
        .info-green { font-size: 13px; font-weight: 600; }

        .summary-row { display: flex; justify-content: space-between; font-size: 13px; color: #7a4a4a; margin-bottom: 10px; }
        .summary-total {
            display: flex; justify-content: space-between;
            font-size: 15px; font-weight: 800; color: #3b1a1a;
            padding-top: 12px; border-top: 1px solid #f5e0e0; margin-top: 4px;
        }

        .status-badge {
            display: inline-block; padding: 5px 14px; border-radius: 50px;
            font-size: 12px; font-weight: 600;
        }
        .status-menunggu_pembayaran { background: #fce4ec; color: #e07080; }
        .status-dibayar    { background: #fce4ec; color: #e07080; }
        .status-diproses   { background: #fff3e0; color: #f57c00; }
        .status-dikirim    { background: #e3f2fd; color: #1976d2; }
        .status-selesai    { background: #e8f5e9; color: #388e3c; }
        .status-dibatalkan { background: #f5f5f5; color: #9e9e9e; }

        /* Cancel info & button */
        .cancel-card {
            background: #ffebee; border: 1px solid #ffcdd2; border-radius: 16px;
            padding: 16px 20px; margin-bottom: 14px;
        }
        .cancel-card-title { font-size: 14px; font-weight: 700; color: #c62828; margin-bottom: 8px; }
        .cancel-who { font-size: 12px; color: #7a4a4a; margin-bottom: 4px; }
        .cancel-reason { font-size: 13px; color: #c62828; font-weight: 600; }
        .cancel-date { font-size: 11px; color: #9a7a6a; margin-top: 6px; }

        .btn-batalkan-detail {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 10px 22px; background: white; color: #c62828;
            border: 1.5px solid #ffcdd2; border-radius: 50px; font-size: 13px;
            font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;
            transition: all 0.2s; margin-top: 14px;
        }
        .btn-batalkan-detail:hover { background: #ffebee; border-color: #ef9a9a; }

        /* Modal */
        .modal-overlay {
            display:none; position:fixed; top:0; left:0; width:100%; height:100%;
            background:rgba(0,0,0,0.45); z-index:1000; backdrop-filter:blur(3px);
            justify-content:center; align-items:center;
        }
        .modal-overlay.show { display:flex; }
        .modal-box {
            background:white; border-radius:20px; padding:28px 24px;
            max-width:440px; width:90%; box-shadow:0 20px 60px rgba(0,0,0,0.2);
            animation:modalIn 0.25s ease;
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.92) translateY(12px); }
            to { opacity:1; transform:scale(1) translateY(0); }
        }
        .modal-title { font-size:16px; font-weight:800; margin-bottom:4px; color:#3b1a1a; }
        .modal-sub { font-size:12px; color:#9a6a6a; margin-bottom:18px; }
        .reason-option {
            display:flex; align-items:center; gap:10px;
            padding:12px 14px; border:1.5px solid #f5e0e0; border-radius:12px;
            margin-bottom:8px; cursor:pointer; transition:all 0.15s;
            font-size:13px; font-weight:500; color:#3b1a1a;
        }
        .reason-option:hover { border-color:#e07080; background:#fdf0f2; }
        .reason-option.selected { border-color:#e07080; background:#fdf0f2; }
        .reason-radio {
            width:18px; height:18px; border-radius:50%; border:2px solid #f0d5d5;
            display:flex; align-items:center; justify-content:center; flex-shrink:0;
        }
        .reason-option.selected .reason-radio { border-color:#e07080; background:#e07080; }
        .reason-radio-dot { width:7px; height:7px; border-radius:50%; background:white; display:none; }
        .reason-option.selected .reason-radio-dot { display:block; }
        .reason-custom {
            width:100%; padding:10px 14px; border:1.5px solid #f5e0e0; border-radius:10px;
            font-size:13px; font-family:'Poppins',sans-serif; resize:none; outline:none;
            display:none; margin-top:6px;
        }
        .reason-custom:focus { border-color:#e07080; }
        .reason-custom.show { display:block; }
        .modal-actions { display:flex; gap:10px; margin-top:18px; }
        .btn-modal-cancel {
            flex:1; padding:12px; border:1.5px solid #f5e0e0; border-radius:12px;
            background:white; font-size:13px; font-weight:600; cursor:pointer;
            font-family:'Poppins',sans-serif; color:#9a6a6a;
        }
        .btn-modal-cancel:hover { border-color:#e07080; color:#e07080; }
        .btn-modal-confirm {
            flex:1; padding:12px; border:none; border-radius:12px;
            background:#c62828; font-size:13px; font-weight:700; cursor:pointer;
            font-family:'Poppins',sans-serif; color:white;
        }
        .btn-modal-confirm:hover { background:#b71c1c; }
        .btn-modal-confirm:disabled { background:#ccc; cursor:not-allowed; }

        /* Flash ajax */
        .flash-ajax {
            padding:12px 18px; border-radius:12px; margin-bottom:14px;
            font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px;
            animation:slideDown 0.3s ease;
        }
        @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
        .flash-ajax.success { background:#e8f5e9; color:#2e7d32; border:1px solid #a5d6a7; }
        .flash-ajax.error { background:#ffebee; color:#c62828; border:1px solid #ffcdd2; }

        /* ── REVIEW SECTION ── */
        .review-section {
            background: white; border-radius: 16px; padding: 20px;
            margin-bottom: 14px; border: 2px solid #f4a0aa;
        }
        .review-section-title {
            font-size: 15px; font-weight: 700; color: #3b1a1a;
            margin-bottom: 16px; display: flex; align-items: center; gap: 8px;
        }
        .review-item {
            border: 1px solid #f5e0e0; border-radius: 12px;
            padding: 16px; margin-bottom: 12px; background: #fdf8fa;
        }
        .review-item:last-child { margin-bottom: 0; }
        .review-product-name {
            font-size: 13px; font-weight: 600; color: #3b1a1a; margin-bottom: 12px;
        }

        /* Bintang interaktif */
        .star-input { display: flex; gap: 6px; margin-bottom: 12px; }
        .star-input input[type="radio"] { display: none; }
        .star-input label {
            font-size: 28px; cursor: pointer; color: #e0e0e0;
            transition: color 0.15s, transform 0.1s;
        }
        .star-input label:hover,
        .star-input label:hover ~ label,
        .star-input input:checked ~ label { color: #e0e0e0; }
        .star-input input:checked + label,
        .star-input label:hover { color: #F5C842 !important; transform: scale(1.15); }

        /* Agar hover maju ke kanan juga kuning */
        .star-row { display: flex; flex-direction: row-reverse; gap: 4px; }
        .star-row input[type="radio"] { display: none; }
        .star-row label { font-size: 30px; cursor: pointer; color: #ddd; transition: color 0.1s; }
        .star-row label:hover,
        .star-row label:hover ~ label,
        .star-row input:checked ~ label { color: #F5C842; }

        .review-textarea {
            width: 100%; padding: 10px 14px;
            border: 1.5px solid #f5e0e0; border-radius: 10px;
            font-size: 13px; font-family: 'Poppins', sans-serif;
            resize: none; color: #3b1a1a; outline: none;
            transition: border 0.2s; background: white;
        }
        .review-textarea:focus { border-color: #f4a0aa; }

        .btn-review-submit {
            margin-top: 12px; padding: 10px 24px;
            background: linear-gradient(135deg, #f4a0aa, #e07080);
            color: white; border: none; border-radius: 50px;
            font-size: 13px; font-weight: 700;
            font-family: 'Poppins', sans-serif; cursor: pointer;
            transition: all 0.2s; box-shadow: 0 4px 12px rgba(224,112,128,0.3);
        }
        .btn-review-submit:hover { opacity: 0.88; transform: translateY(-1px); }

        /* Review yang sudah dikirim */
        .review-done {
            background: #f0f9f1; border: 1px solid #c8e6c9;
            border-radius: 12px; padding: 14px; margin-bottom: 12px;
        }
        .review-done-header { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
        .review-done-stars  { color: #F5C842; font-size: 16px; }
        .review-done-nama   { font-size: 12px; color: #388e3c; font-weight: 600; }
        .review-done-text   { font-size: 13px; color: #555; line-height: 1.6; }
        .review-balasan {
            margin-top: 10px; padding: 10px 14px;
            background: #FBEAF0; border-radius: 8px; border-left: 3px solid #e07080;
        }
        .review-balasan-label { font-size: 11px; color: #e07080; font-weight: 700; margin-bottom: 4px; }
        .review-balasan-text  { font-size: 12px; color: #5D393B; }

        /* Flash message */
        .flash-success {
            background: #e8f5e9; border: 1px solid #a5d6a7; border-radius: 10px;
            padding: 12px 16px; margin-bottom: 16px; font-size: 13px;
            font-weight: 600; color: #2e7d32; display: flex; align-items: center; gap: 8px;
        }
        .flash-error {
            background: #fce4ec; border: 1px solid #f4a0aa; border-radius: 10px;
            padding: 12px 16px; margin-bottom: 16px; font-size: 13px;
            font-weight: 600; color: #c62828; display: flex; align-items: center; gap: 8px;
        }
    </style>
</head>
<body>

@include('layouts.navigation')

@php
    $statusLabels = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'dibayar'    => 'Dibayar',
        'diproses'   => 'Sedang Diproses',
        'dikirim'    => 'Dikirim',
        'selesai'    => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
    $statusLabel = $statusLabels[$order->status] ?? $order->status;
    $ongkir = max(0, $order->total_bayar - $order->total_harga + $order->diskon);
@endphp

<div class="content">
    <div class="page-header">
        <a href="{{ route('pesanan-saya') }}" class="back-btn">←</a>
        <div class="page-title">Detail Pesanan</div>
    </div>

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="flash-success">✓ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="flash-error">⚠ {{ session('error') }}</div>
    @endif

    {{-- STATUS --}}
    <div class="card" style="display:flex; align-items:center; justify-content:space-between;">
        <div>
            <div style="font-size:12px; color:#9a6a6a; margin-bottom:4px;">Pesanan #{{ $order->id }}</div>
            <div style="font-size:12px; color:#9a6a6a;">{{ $order->created_at->format('d M Y, H:i') }}</div>
        </div>
        <span class="status-badge status-{{ $order->status }}">{{ $statusLabel }}</span>
    </div>

    {{-- Flash ajax --}}
    <div id="flashContainer"></div>

    {{-- CANCELLATION INFO --}}
    @if($order->status === 'dibatalkan')
        <div class="cancel-card">
            <div class="cancel-card-title">Pesanan Dibatalkan</div>
            <div class="cancel-who">
                Dibatalkan oleh: <strong>{{ $order->cancelled_by === 'buyer' ? 'Anda' : 'Penjual' }}</strong>
            </div>
            <div class="cancel-reason">Alasan: {{ $order->cancel_reason ?? '-' }}</div>
            @if($order->cancelled_at)
                <div class="cancel-date">{{ $order->cancelled_at->format('d M Y, H:i') }}</div>
            @endif
        </div>
    @endif

    {{-- PRODUK --}}
    <div class="card">
        <div class="card-title">Produk</div>

        @if($order->orderItems->count())
            @foreach($order->orderItems as $item)
                <div class="produk-item">
                    <div class="produk-thumb">
                        @php $thumb = $item->product?->foto_utama ?? null; @endphp
                        @if($thumb && str_starts_with($thumb, 'http'))
                            <img src="{{ $thumb }}">
                        @elseif($thumb)
                            <img src="{{ asset('storage/' . $thumb) }}">
                        @else
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:9px;color:#c4a0a0;">No Photo</div>
                        @endif
                    </div>
                    <div style="flex:1;">
                        <div class="produk-name">{{ $item->product?->nama_produk ?? 'Produk' }}</div>
                        <div class="produk-qty">Qty: 1</div>
                        <div class="produk-price">Rp {{ number_format($item->harga, 0, ',', '.') }}</div>
                    </div>
                </div>
            @endforeach
        @else
            <div class="produk-item">
                <div class="produk-thumb">
                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:9px;color:#c4a0a0;">-</div>
                </div>
                <div>
                    <div class="produk-name">{{ $order->catatan ?? 'Pesanan #' . $order->id }}</div>
                    <div class="produk-price">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</div>
                </div>
            </div>
        @endif
    </div>

    {{-- ALAMAT --}}
    <div class="card">
        <div class="info-row">
            <div class="info-icon">📍</div>
            <div>
                <div class="info-label">Alamat Pengiriman</div>
                <div class="info-text">{{ $order->alamat_pengiriman ?? '-' }}</div>
            </div>
        </div>
    </div>

    {{-- PEMBAYARAN --}}
    <div class="card">
        <div class="info-row">
            <div class="info-icon">🏦</div>
            <div>
                <div class="info-label">Pembayaran</div>
                <div class="info-text">{{ $order->metode_pengiriman ?? 'Midtrans' }}</div>
                <div class="info-green" style="color:{{ $order->status === 'menunggu_pembayaran' ? '#e07080' : '#2ecc71' }};">
                    Status: {{ $statusLabel }}
                </div>
            </div>
        </div>
    </div>

    {{-- RINGKASAN --}}
    <div class="card">
        <div class="card-title">Ringkasan Pembayaran</div>
        <div class="summary-row">
            <span>Subtotal</span>
            <span>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</span>
        </div>
        @if($order->diskon > 0)
        <div class="summary-row">
            <span>Diskon</span>
            <span style="color:#2ecc71;">- Rp {{ number_format($order->diskon, 0, ',', '.') }}</span>
        </div>
        @endif
        @if($ongkir > 0)
        <div class="summary-row">
            <span>Ongkir</span>
            <span>Rp {{ number_format($ongkir, 0, ',', '.') }}</span>
        </div>
        @endif
        <div class="summary-total">
            <span>Total</span>
            <span>Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</span>
        </div>
    </div>

    {{-- ── SECTION ULASAN (hanya kalau pesanan selesai) ── --}}
    @if($order->status === 'selesai' && $order->orderItems->count())
        <div class="review-section" id="review">
            <div class="review-section-title">
                ⭐ Ulasan Produk
            </div>

            @foreach($order->orderItems as $item)
                @php
                    $existingReview = $reviews[$item->id] ?? null;
                    $prodNama = $item->product?->nama_produk ?? 'Produk';
                @endphp

                @if($existingReview)
                    {{-- Ulasan sudah dikirim —tampilkan hasilnya --}}
                    <div class="review-done">
                        <div class="review-done-header">
                            <span class="review-done-stars">
                                @for($s = 1; $s <= 5; $s++)
                                    {{ $s <= $existingReview->rating ? '★' : '☆' }}
                                @endfor
                            </span>
                            <span class="review-done-nama">✓ Ulasan terkirim · {{ $prodNama }}</span>
                        </div>
                        @if($existingReview->komentar)
                            <div class="review-done-text">{{ $existingReview->komentar }}</div>
                        @endif
                        @if($existingReview->balasan_seller)
                            <div class="review-balasan">
                                <div class="review-balasan-label">💬 Balasan Penjual</div>
                                <div class="review-balasan-text">{{ $existingReview->balasan_seller }}</div>
                            </div>
                        @else
                            <div style="font-size:11px;color:#9a6a6a;margin-top:8px;">
                                Menunggu balasan penjual...
                            </div>
                        @endif
                    </div>
                @else
                    {{-- Form kirim ulasan --}}
                    <div class="review-item">
                        <div class="review-product-name">{{ $prodNama }}</div>
                        <form action="{{ route('review.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="order_id"      value="{{ $order->id }}">
                            <input type="hidden" name="order_item_id" value="{{ $item->id }}">

                            {{-- Bintang rating --}}
                            <div style="margin-bottom:10px;">
                                <div style="font-size:12px;color:#9a6a6a;margin-bottom:6px;font-weight:600;">Rating</div>
                                <div class="star-row" id="stars-{{ $item->id }}">
                                    @for($s = 5; $s >= 1; $s--)
                                        <input type="radio" name="rating" id="star{{ $s }}-{{ $item->id }}" value="{{ $s }}" required>
                                        <label for="star{{ $s }}-{{ $item->id }}" title="{{ $s }} bintang">★</label>
                                    @endfor
                                </div>
                            </div>

                            {{-- Komentar --}}
                            <div style="margin-bottom:4px;">
                                <div style="font-size:12px;color:#9a6a6a;margin-bottom:6px;font-weight:600;">Komentar (opsional)</div>
                                <textarea class="review-textarea" name="komentar" rows="3"
                                    placeholder="Ceritakan pengalamanmu dengan produk ini..."></textarea>
                            </div>

                            <button type="submit" class="btn-review-submit">
                                Kirim Ulasan ✨
                            </button>
                        </form>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    {{-- CANCEL BUTTON (only if cancellable) --}}
    @php
        $canCancel = in_array($order->status, ['menunggu_pembayaran', 'dibayar', 'menunggu_konfirmasi', 'diproses']);
    @endphp
    @if($canCancel)
        <button class="btn-batalkan-detail" onclick="openCancelModal()">
            <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
            Batalkan Pesanan
        </button>
    @endif

</div>

{{-- CANCEL MODAL --}}
<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <div class="modal-title">Batalkan Pesanan #{{ $order->id }}</div>
        <div class="modal-sub">Pilih alasan pembatalan pesanan</div>

        <div class="reason-option" onclick="selectReason(this, 'Ingin mengubah pesanan')">
            <div class="reason-radio"><div class="reason-radio-dot"></div></div>
            <span>🔄 Ingin mengubah pesanan</span>
        </div>
        <div class="reason-option" onclick="selectReason(this, 'Menemukan harga lebih murah')">
            <div class="reason-radio"><div class="reason-radio-dot"></div></div>
            <span>💰 Menemukan harga lebih murah</span>
        </div>
        <div class="reason-option" onclick="selectReason(this, 'Tidak membutuhkan lagi')">
            <div class="reason-radio"><div class="reason-radio-dot"></div></div>
            <span>🚫 Tidak membutuhkan lagi</span>
        </div>
        <div class="reason-option" onclick="selectReason(this, 'Salah pilih produk / alamat')">
            <div class="reason-radio"><div class="reason-radio-dot"></div></div>
            <span>📍 Salah pilih produk / alamat</span>
        </div>
        <div class="reason-option" onclick="selectReason(this, '__custom__')">
            <div class="reason-radio"><div class="reason-radio-dot"></div></div>
            <span>✏️ Lainnya</span>
        </div>
        <textarea class="reason-custom" id="customReason" rows="2" placeholder="Tulis alasan pembatalan..."></textarea>

        <div class="modal-actions">
            <button class="btn-modal-cancel" onclick="closeCancelModal()">Kembali</button>
            <button class="btn-modal-confirm" id="btnConfirmCancel" disabled onclick="confirmCancel()">
                Batalkan Pesanan
            </button>
        </div>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const orderId = {{ $order->id }};
    let selectedReason = null;

    function openCancelModal() {
        document.getElementById('cancelModal').classList.add('show');
        document.querySelectorAll('.reason-option').forEach(el => el.classList.remove('selected'));
        document.getElementById('customReason').classList.remove('show');
        document.getElementById('customReason').value = '';
        document.getElementById('btnConfirmCancel').disabled = true;
        selectedReason = null;
    }

    function closeCancelModal() {
        document.getElementById('cancelModal').classList.remove('show');
    }

    function selectReason(el, reason) {
        document.querySelectorAll('.reason-option').forEach(o => o.classList.remove('selected'));
        el.classList.add('selected');
        const customField = document.getElementById('customReason');
        if (reason === '__custom__') {
            customField.classList.add('show');
            customField.focus();
            selectedReason = null;
        } else {
            customField.classList.remove('show');
            selectedReason = reason;
        }
        document.getElementById('btnConfirmCancel').disabled = false;
    }

    async function confirmCancel() {
        const reason = selectedReason || document.getElementById('customReason').value.trim();
        if (!reason) { alert('Silakan isi alasan pembatalan'); return; }

        const btn = document.getElementById('btnConfirmCancel');
        btn.disabled = true;
        btn.textContent = 'Memproses...';

        try {
            const res = await fetch(`/pesanan/${orderId}/batalkan`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ cancel_reason: reason })
            });
            const data = await res.json();
            if (data.success) {
                closeCancelModal();
                showFlash('Pesanan berhasil dibatalkan', 'success');
                setTimeout(() => location.reload(), 1200);
            } else {
                showFlash(data.message || 'Gagal membatalkan pesanan', 'error');
                btn.disabled = false;
                btn.textContent = 'Batalkan Pesanan';
            }
        } catch (e) {
            showFlash('Terjadi kesalahan, coba lagi', 'error');
            btn.disabled = false;
            btn.textContent = 'Batalkan Pesanan';
        }
    }

    function showFlash(msg, type) {
        const el = document.createElement('div');
        el.className = `flash-ajax ${type}`;
        el.innerHTML = (type === 'success' ? '✓ ' : '⚠ ') + msg;
        document.getElementById('flashContainer').appendChild(el);
        setTimeout(() => el.remove(), 4000);
    }

    document.getElementById('cancelModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeCancelModal();
    });
</script>

</body>
</html>