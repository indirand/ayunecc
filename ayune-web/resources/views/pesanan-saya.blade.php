<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pesanan Saya - AYU-NE</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #fff; color: #3b1a1a; }

        /* CONTENT */
        .content { padding: 36px 40px; }

        h1 { font-size: 22px; font-weight: 800; color: #3b1a1a; margin-bottom: 24px; }

        /* STATUS TABS */
        .status-tabs {
            display: flex; gap: 0;
            border-bottom: 1px solid #f5e0e0;
            margin-bottom: 28px;
        }

        .status-tab {
            font-size: 14px; font-weight: 500; color: #9a6a6a;
            padding: 10px 0; margin-right: 28px; cursor: pointer;
            border-bottom: 2px solid transparent; transition: all 0.2s;
            white-space: nowrap;
        }
        .status-tab.active { color: #e07080; font-weight: 700; border-bottom: 2px solid #e07080; }
        .status-tab:hover:not(.active) { color: #7a4a4a; }

        /* ORDER CARD */
        .order-card {
            display: flex; align-items: flex-start; gap: 20px;
            padding: 24px; border: 1px solid #f5e0e0; border-radius: 16px;
            margin-bottom: 14px; transition: box-shadow 0.2s;
        }
        .order-card:hover { box-shadow: 0 4px 16px rgba(224,112,128,0.08); }

        .order-thumb {
            width: 80px; height: 80px; border-radius: 12px;
            background: #fdf0f2; display: flex; align-items: center;
            justify-content: center; font-size: 10px; color: #c4a0a0;
            text-align: center; flex-shrink: 0; line-height: 1.4;
        }

        .order-info { flex: 1; }
        .order-name { font-size: 15px; font-weight: 700; color: #3b1a1a; margin-bottom: 4px; }
        .order-date { font-size: 12px; color: #b4a0a0; margin-bottom: 10px; }
        .order-price { font-size: 16px; font-weight: 800; color: #3b1a1a; margin-bottom: 14px; }

        .order-actions { display: flex; gap: 10px; flex-wrap: wrap; }

        .btn-lacak {
            padding: 9px 20px; border: 1.5px solid #f0d5d5;
            border-radius: 50px; background: white; font-size: 13px;
            font-weight: 600; color: #3b1a1a; cursor: pointer;
            font-family: 'Poppins', sans-serif; transition: all 0.2s;
            text-decoration: none;
        }
        .btn-lacak:hover { background: #fce4ec; border-color: #f4a0aa; }

        .btn-detail {
            padding: 9px 20px; background: #f4a0aa; color: white;
            border: none; border-radius: 50px; font-size: 13px;
            font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;
            transition: background 0.2s; text-decoration: none;
        }
        .btn-detail:hover { background: #e8858f; }

        .btn-batalkan {
            padding: 9px 20px; background: white; color: #c62828;
            border: 1.5px solid #ffcdd2; border-radius: 50px; font-size: 13px;
            font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;
            transition: all 0.2s;
        }
        .btn-batalkan:hover { background: #ffebee; border-color: #ef9a9a; }

        .order-status { flex-shrink: 0; }

        .status-badge {
            padding: 5px 14px; border-radius: 50px;
            font-size: 12px; font-weight: 600;
        }
        .status-dikirim { background: #e3f2fd; color: #1976d2; }
        .status-diproses { background: #fff3e0; color: #f57c00; }
        .status-selesai { background: #e8f5e9; color: #388e3c; }
        .status-dibayar { background: #fce4ec; color: #e07080; }
        .status-batal { background: #f5f5f5; color: #9e9e9e; }
        .btn-ulasan {
            padding: 9px 20px; background: linear-gradient(135deg, #f4a0aa, #e07080);
            color: white; border: none; border-radius: 50px; font-size: 13px;
            font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;
            transition: all 0.2s; text-decoration: none;
        }
        .btn-ulasan:hover { opacity: 0.88; transform: translateY(-1px); }
        .sudah-review { font-size:12px; color:#388e3c; font-weight:600; display:flex; align-items:center; gap:4px; }

        /* Cancel info */
        .cancel-info-buyer {
            font-size: 11px; color: #9e9e9e; margin-top: 8px;
            padding: 8px 12px; background: #f5f5f5; border-radius: 8px;
        }
        .cancel-info-buyer strong { color: #7a6a6a; }

        /* MODAL */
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

        /* Flash */
        .flash-msg {
            padding:12px 18px; border-radius:12px; margin-bottom:14px;
            font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px;
            animation:slideDown 0.3s ease;
        }
        @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
        .flash-success { background:#e8f5e9; color:#2e7d32; border:1px solid #a5d6a7; }
        .flash-error { background:#ffebee; color:#c62828; border:1px solid #ffcdd2; }
    </style>
</head>
<body>

@include('layouts.navigation')

<div class="content">
    <h1>Pesanan Saya</h1>

    {{-- Flash --}}
    <div id="flashContainer"></div>

    <!-- STATUS TABS -->
    <div class="status-tabs">
        <div class="status-tab active" onclick="switchStatus('semua', this)">Semua</div>
        <div class="status-tab" onclick="switchStatus('belum', this)">Belum Dibayar</div>
        <div class="status-tab" onclick="switchStatus('diproses', this)">Sedang Diproses</div>
        <div class="status-tab" onclick="switchStatus('dikirim', this)">Dikirim</div>
        <div class="status-tab" onclick="switchStatus('selesai', this)">Selesai</div>
        <div class="status-tab" onclick="switchStatus('dibatalkan', this)">Dibatalkan</div>
    </div>

    <!-- SEMUA -->
    <div id="tSemua">

        @forelse($orders as $order)
            @php
                // Ambil produk pertama dari order items
                $firstItem = $order->orderItems->first();
                $product = $firstItem?->product;
                $productName = $product->nama_produk ?? ($order->catatan ?? 'Pesanan #' . $order->id);
                $productFoto = $product ? $product->foto_utama : null;

                // Map status ke class CSS
                $statusMap = [
                    'menunggu_pembayaran' => ['label' => 'Belum Dibayar', 'class' => 'status-dibayar', 'filter' => 'belum'],
                    'dibayar' => ['label' => 'Dibayar', 'class' => 'status-dibayar', 'filter' => 'belum'],
                    'diproses' => ['label' => 'Diproses', 'class' => 'status-diproses', 'filter' => 'diproses'],
                    'dikirim' => ['label' => 'Dikirim', 'class' => 'status-dikirim', 'filter' => 'dikirim'],
                    'selesai' => ['label' => 'Selesai', 'class' => 'status-selesai', 'filter' => 'selesai'],
                    'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'status-batal', 'filter' => 'dibatalkan'],
                ];
                $statusInfo = $statusMap[$order->status] ?? ['label' => $order->status, 'class' => 'status-diproses', 'filter' => 'diproses'];
                $itemCount = $order->orderItems->count();

                // Can buyer cancel?
                $canCancel = in_array($order->status, ['menunggu_pembayaran', 'dibayar', 'menunggu_konfirmasi', 'diproses']);
            @endphp

            <div class="order-card" data-status="{{ $statusInfo['filter'] }}">
                {{-- Thumbnail produk --}}
                <div class="order-thumb">
                    @if($productFoto && str_starts_with($productFoto, 'http'))
                        <img src="{{ $productFoto }}" style="width:80px;height:80px;object-fit:cover;border-radius:12px;">
                    @elseif($productFoto)
                        <img src="{{ asset('storage/' . $productFoto) }}" style="width:80px;height:80px;object-fit:cover;border-radius:12px;">
                    @else
                        <span style="font-size:10px;color:#c4a0a0;">No Photo</span>
                    @endif
                </div>
                <div class="order-info">
                    <div class="order-name">
                        {{ $productName }}
                        @if($itemCount > 1)
                            <span style="font-size:12px;color:#9a6a6a;font-weight:400;"> +{{ $itemCount - 1 }} produk lainnya</span>
                        @endif
                    </div>
                    <div class="order-date">{{ $order->created_at->format('d M Y') }}</div>
                    <div class="order-price">Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</div>
                    <div class="order-actions">
                        @if($order->status === 'selesai')
                            @php
                                $firstItemId = $order->orderItems->first()?->id;
                                $sudahReview = $firstItemId && isset($reviewedItems[$firstItemId]);
                            @endphp
                            @if($sudahReview)
                                <span class="sudah-review">✓ Sudah diulas</span>
                            @else
                                <a href="{{ route('detail-pesanan', $order->id) }}#review"
                                   class="btn-ulasan" style="text-decoration:none;">⭐ Beri Ulasan</a>
                            @endif
                        @else
                            @if($order->status !== 'dibatalkan')
                                <a href="{{ route('lacak-pesanan', $order->id) }}" class="btn-lacak">Lacak Pesanan</a>
                            @endif
                        @endif
                        <a href="{{ route('detail-pesanan', $order->id) }}" class="btn-detail">Lihat Detail</a>

                        {{-- TOMBOL BATALKAN --}}
                        @if($canCancel)
                            <button class="btn-batalkan" onclick="openCancelModal({{ $order->id }}, '{{ addslashes($productName) }}')">
                                Batalkan Pesanan
                            </button>
                        @endif
                    </div>

                    {{-- Info pembatalan --}}
                    @if($order->status === 'dibatalkan')
                        <div class="cancel-info-buyer">
                            Dibatalkan oleh <strong>{{ $order->cancelled_by === 'buyer' ? 'Anda' : 'Penjual' }}</strong>
                            @if($order->cancel_reason)
                                · {{ $order->cancel_reason }}
                            @endif
                        </div>
                    @endif
                </div>
                <div class="order-status">
                    <span class="status-badge {{ $statusInfo['class'] }}">{{ $statusInfo['label'] }}</span>
                </div>
            </div>
        @empty
            <div style="text-align:center; padding:60px 0; color:#9a6a6a;">
                <div style="font-size:40px; margin-bottom:12px;">🛒</div>
                <div style="font-size:15px; font-weight:600;">Belum ada pesanan</div>
                <div style="font-size:12px; margin-top:4px; color:#b4a0a0;">Yuk mulai belanja di Ayu Belanja!</div>
            </div>
        @endforelse

    </div>
</div>

{{-- MODAL BATALKAN PESANAN --}}
<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <div class="modal-title">Batalkan Pesanan</div>
        <div class="modal-sub" id="cancelModalSub">Pilih alasan pembatalan pesanan</div>

        <input type="hidden" id="cancelOrderId">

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
    const statusMap = {
        semua: null,
        belum: 'belum',
        diproses: 'diproses',
        dikirim: 'dikirim',
        selesai: 'selesai',
        dibatalkan: 'dibatalkan'
    };

    function switchStatus(key, el) {
        document.querySelectorAll('.status-tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');

        const cards = document.querySelectorAll('.order-card');
        cards.forEach(card => {
            if (!statusMap[key] || card.dataset.status === statusMap[key]) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // === CANCEL MODAL ===
    let selectedReason = null;
    let cancelOrderId = null;

    function openCancelModal(orderId, productName) {
        cancelOrderId = orderId;
        document.getElementById('cancelOrderId').value = orderId;
        document.getElementById('cancelModalSub').textContent = `${productName} — Pilih alasan pembatalan`;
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
            const res = await fetch(`/pesanan/${cancelOrderId}/batalkan`, {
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
        el.className = `flash-msg flash-${type}`;
        el.innerHTML = (type === 'success' ? '✓ ' : '⚠ ') + msg;
        document.getElementById('flashContainer').appendChild(el);
        setTimeout(() => el.remove(), 4000);
    }

    document.getElementById('cancelModal').addEventListener('click', function(e) {
        if (e.target === this) closeCancelModal();
    });
</script>

</body>
</html>