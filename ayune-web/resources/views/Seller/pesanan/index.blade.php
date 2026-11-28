<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    <title>Pesanan Masuk - AYU-NE</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pk: #639922; --pk2: #4a7a1e; --pk-light: #eaf3de;
            --border: #c5e0a0; --text: #2d5016; --text2: #5a7a40;
            --grn: #4CAF7D; --grn-bg: #EAF3DE;
            --org: #E65100; --org-bg: #FFF3E0;
            --blu: #1565C0; --blu-bg: #E3F2FD;
            --red: #C62828; --red-bg: #FFEBEE;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
        body { background:linear-gradient(180deg,#e8f5e0 0%,#f5fff5 50%,#e8f5e0 100%); color:var(--text); }
        .seller-page { max-width:1100px; margin:0 auto; padding:30px 40px 60px; }
        .page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; }
        .page-title { font-size:24px; font-weight:800; }
        .page-title span { color:var(--pk); }
        .breadcrumb { font-size:12px; color:var(--text2); margin-bottom:4px; }
        .breadcrumb a { color:var(--pk); text-decoration:none; }
        .btn-back {
            display:inline-flex; align-items:center; gap:6px;
            padding:9px 18px; border:1.5px solid var(--border);
            border-radius:10px; font-size:13px; font-weight:600;
            color:var(--text2); background:white; text-decoration:none; transition:all 0.2s;
        }
        .btn-back:hover { border-color:var(--pk); color:var(--pk); }

        /* FILTER TABS */
        .filter-tabs {
            display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;
        }
        .filter-tab {
            padding:8px 18px; border-radius:20px; font-size:12px; font-weight:600;
            text-decoration:none; border:1.5px solid var(--border);
            color:var(--text2); background:white; transition:all 0.2s;
            display:inline-flex; align-items:center; gap:6px;
        }
        .filter-tab:hover { border-color:var(--pk); color:var(--pk); }
        .filter-tab.active { background:var(--pk); color:white; border-color:var(--pk); }
        .filter-tab .count {
            background:rgba(255,255,255,0.25); padding:1px 7px;
            border-radius:10px; font-size:10px; font-weight:700;
        }
        .filter-tab.active .count { background:rgba(255,255,255,0.3); }
        .filter-tab:not(.active) .count { background:var(--pk-light); color:var(--pk); }

        /* ORDER LIST */
        .order-list-card {
            background:white; border:1px solid var(--border); border-radius:16px;
            box-shadow:0 2px 12px rgba(99,153,34,0.06); overflow:hidden;
        }
        .order-list-header {
            padding:18px 22px; border-bottom:1px solid var(--border);
            display:flex; justify-content:space-between; align-items:center;
        }
        .order-list-title { font-size:15px; font-weight:700; }

        .order-row {
            display:flex; align-items:center; gap:14px;
            padding:14px 22px; border-bottom:0.5px solid #e8f3de; transition:background 0.15s;
            cursor:pointer; text-decoration:none; color:inherit;
        }
        .order-row:last-child { border-bottom:none; }
        .order-row:hover { background:#f9fdf5; }
        .buyer-av {
            width:38px; height:38px; border-radius:10px;
            background:linear-gradient(135deg,#eaf3de,#c5e0a0);
            display:flex; align-items:center; justify-content:center;
            font-size:12px; font-weight:700; color:var(--pk); flex-shrink:0;
        }
        .order-main { flex:1; min-width:0; }
        .order-buyer { font-size:13px; font-weight:600; }
        .order-produk { font-size:11px; color:var(--text2); margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .order-tanggal { font-size:10px; color:#9ab87a; margin-top:2px; }
        .order-meta { display:flex; flex-direction:column; align-items:flex-end; gap:4px; flex-shrink:0; }
        .order-total { font-size:13px; font-weight:700; white-space:nowrap; }
        .order-items-count { font-size:10px; color:var(--text2); }
        .status-pill { display:inline-block; font-size:10px; font-weight:700; padding:3px 10px; border-radius:10px; white-space:nowrap; }
        .st-tunggu  { background:var(--org-bg); color:var(--org); }
        .st-proses  { background:#eaf3de; color:#639922; }
        .st-kirim   { background:var(--blu-bg); color:var(--blu); }
        .st-selesai { background:var(--grn-bg); color:#2d6a2d; }
        .st-batal   { background:#F3F1EE; color:#7a6a5f; }

        /* ACTION BUTTONS */
        .order-actions { display:flex; gap:6px; margin-top:6px; flex-wrap:wrap; }
        .btn-action {
            font-size:11px; font-weight:700; padding:4px 12px; border-radius:8px;
            text-decoration:none; display:inline-flex; align-items:center; gap:4px;
            border:none; cursor:pointer; font-family:'Poppins',sans-serif;
            transition:all 0.2s;
        }
        .btn-action-primary { background:var(--pk); color:white; }
        .btn-action-primary:hover { background:var(--pk2); }
        .btn-action-danger { background:var(--red-bg); color:var(--red); border:1px solid #ffcdd2; }
        .btn-action-danger:hover { background:#ffcdd2; }

        /* Cancel reason chip */
        .cancel-info { margin-top:4px; font-size:10px; color:#9a7a6a; }
        .cancel-who { font-weight:700; }

        .empty-state { text-align:center; padding:60px 20px; }
        .empty-text { font-size:15px; font-weight:700; margin-bottom:6px; margin-top:12px; }
        .empty-sub { font-size:13px; color:var(--text2); }
        .pagination-wrap { display:flex; justify-content:center; margin-top:24px; }

        /* MODAL OVERLAY */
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
        .modal-title { font-size:16px; font-weight:800; margin-bottom:4px; color:#2d5016; }
        .modal-sub { font-size:12px; color:var(--text2); margin-bottom:18px; }

        .reason-option {
            display:flex; align-items:center; gap:10px;
            padding:12px 14px; border:1.5px solid var(--border); border-radius:12px;
            margin-bottom:8px; cursor:pointer; transition:all 0.15s;
            font-size:13px; font-weight:500; color:var(--text);
        }
        .reason-option:hover { border-color:var(--pk); background:var(--pk-light); }
        .reason-option.selected { border-color:var(--pk); background:var(--pk-light); }
        .reason-option input[type="radio"] { display:none; }
        .reason-radio {
            width:18px; height:18px; border-radius:50%; border:2px solid var(--border);
            display:flex; align-items:center; justify-content:center; flex-shrink:0;
            transition:all 0.15s;
        }
        .reason-option.selected .reason-radio { border-color:var(--pk); background:var(--pk); }
        .reason-radio-dot { width:7px; height:7px; border-radius:50%; background:white; display:none; }
        .reason-option.selected .reason-radio-dot { display:block; }

        .reason-custom {
            width:100%; padding:10px 14px; border:1.5px solid var(--border); border-radius:10px;
            font-size:13px; font-family:'Poppins',sans-serif; resize:none; outline:none;
            transition:border 0.2s; display:none; margin-top:6px;
        }
        .reason-custom:focus { border-color:var(--pk); }
        .reason-custom.show { display:block; }

        .modal-actions { display:flex; gap:10px; margin-top:18px; }
        .btn-modal-cancel {
            flex:1; padding:12px; border:1.5px solid var(--border); border-radius:12px;
            background:white; font-size:13px; font-weight:600; cursor:pointer;
            font-family:'Poppins',sans-serif; color:var(--text2); transition:all 0.2s;
        }
        .btn-modal-cancel:hover { border-color:var(--pk); color:var(--pk); }
        .btn-modal-confirm {
            flex:1; padding:12px; border:none; border-radius:12px;
            background:var(--red); font-size:13px; font-weight:700; cursor:pointer;
            font-family:'Poppins',sans-serif; color:white; transition:all 0.2s;
        }
        .btn-modal-confirm:hover { background:#b71c1c; }
        .btn-modal-confirm:disabled { background:#ccc; cursor:not-allowed; }

        /* Flash */
        .flash-msg {
            padding:12px 18px; border-radius:12px; margin-bottom:18px;
            font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px;
            animation:slideDown 0.3s ease;
        }
        @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
        .flash-success { background:#e8f5e9; color:#2e7d32; border:1px solid #a5d6a7; }
        .flash-error { background:#ffebee; color:#c62828; border:1px solid #ffcdd2; }
    </style>
</head>
<body>
    <div class="seller-page">
        <div class="page-header">
            <div>
                <div class="breadcrumb">
                    <a href="{{ route('profil') }}">Profil</a> /
                    <a href="{{ route('seller.dashboard') }}">Dashboard</a> /
                    Pesanan Masuk
                </div>
                <div class="page-title">Pesanan <span>Masuk</span></div>
            </div>
            <a href="{{ route('seller.dashboard') }}" class="btn-back">
                <iconify-icon icon="solar:arrow-left-linear" width="15"></iconify-icon>
                Kembali
            </a>
        </div>

        {{-- Flash messages --}}
        <div id="flashContainer"></div>

        {{-- FILTER TABS --}}
        @php $currentFilter = request('status', ''); @endphp
        <div class="filter-tabs">
            <a href="{{ route('seller.pesanan.index') }}"
               class="filter-tab {{ $currentFilter === '' ? 'active' : '' }}">
                Semua <span class="count">{{ $jumlahDiproses + $jumlahDikirim }}</span>
            </a>
            <a href="{{ route('seller.pesanan.index', ['status' => 'diproses']) }}"
            class="filter-tab {{ $currentFilter === 'diproses' ? 'active' : '' }}">
                <iconify-icon icon="solar:box-linear" width="13"></iconify-icon>
                Perlu Dikirim <span class="count">{{ $jumlahDiproses }}</span>
            </a>
            <a href="{{ route('seller.pesanan.index', ['status' => 'dikirim']) }}"
            class="filter-tab {{ $currentFilter === 'dikirim' ? 'active' : '' }}">
                <iconify-icon icon="solar:delivery-linear" width="13"></iconify-icon>
                Sedang Dikirim <span class="count">{{ $jumlahDikirim }}</span>
            </a>
            <a href="{{ route('seller.pesanan.index', ['status' => 'selesai']) }}"
            class="filter-tab {{ $currentFilter === 'selesai' ? 'active' : '' }}">
                <iconify-icon icon="solar:check-circle-linear" width="13"></iconify-icon>
                Selesai
            </a>
            <a href="{{ route('seller.pesanan.index', ['status' => 'dibatalkan']) }}"
            class="filter-tab {{ $currentFilter === 'dibatalkan' ? 'active' : '' }}">
                <iconify-icon icon="solar:close-circle-linear" width="13"></iconify-icon>
                Dibatalkan <span class="count">{{ $jumlahDibatalkan }}</span>
            </a>
        </div>

        {{-- ORDER LIST --}}
        <div class="order-list-card">
            <div class="order-list-header">
                <div class="order-list-title">
                    @if($currentFilter === 'diproses') Pesanan Perlu Dikirim
                    @elseif($currentFilter === 'dikirim') Pesanan Sedang Dikirim
                    @elseif($currentFilter === 'selesai') Pesanan Selesai
                    @elseif($currentFilter === 'dibatalkan') Pesanan Dibatalkan
                    @else Semua Pesanan
                    @endif
                </div>
                <span style="font-size:12px; color:var(--text2);">{{ $pesanan->total() }} pesanan</span>
            </div>

            @if($pesanan->isEmpty())
                <div class="empty-state">
                    <iconify-icon icon="lsicon:order-filled" width="50" style="color:var(--pk); display:center; margin:0 auto;"></iconify-icon>
                    <div class="empty-text">
                        @if($currentFilter) Tidak ada pesanan dengan status ini
                        @else Belum ada pesanan masuk
                        @endif
                    </div>
                    <div class="empty-sub">Pesanan dari pembeli akan muncul di sini</div>
                </div>
            @else
                @foreach($pesanan as $order)
                    @php
                        $firstItem = $order->orderItems->first();
                        $product   = $firstItem?->product;
                        $buyerName = $order->buyer->name ?? 'Pembeli';
                        $initials  = strtoupper(substr($buyerName, 0, 2));
                        $itemCount = $order->orderItems->count();
                        $sc = match($order->status) {
                            'menunggu_konfirmasi' => 'st-tunggu',
                            'diproses'            => 'st-proses',
                            'dikirim'             => 'st-kirim',
                            'selesai'             => 'st-selesai',
                            default               => 'st-batal',
                        };
                        $sl = ucfirst(str_replace('_', ' ', $order->status));
                    @endphp
                    <a href="{{ route('seller.pesanan.detail', $order->id) }}" class="order-row">
                        <div class="buyer-av">{{ $initials }}</div>
                        <div class="order-main">
                            <div class="order-buyer">{{ $buyerName }}</div>
                            <div class="order-produk">
                                {{ $product->nama_produk ?? '-' }}
                                @if($itemCount > 1)
                                    <span style="color:var(--pk); font-weight:600;">+{{ $itemCount - 1 }} lainnya</span>
                                @endif
                            </div>
                            <div class="order-tanggal">{{ $order->created_at->format('d M Y, H:i') }}</div>
                        </div>
                        <div class="order-meta">
                            <div class="order-total">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</div>
                            <span class="status-pill {{ $sc }}">{{ $sl }}</span>
                            <div class="order-items-count">{{ $itemCount }} item</div>

                            {{-- ACTION BUTTONS --}}
                            @if($order->status === 'diproses')
                                <div class="order-actions" onclick="event.preventDefault(); event.stopPropagation();">
                                    <a href="{{ route('seller.pesanan.atur-pengiriman', $order->id) }}"
                                       class="btn-action btn-action-primary" onclick="event.stopPropagation();">
                                        <iconify-icon icon="solar:delivery-linear" width="12"></iconify-icon>
                                        Atur Pengiriman
                                    </a>
                                    <button class="btn-action btn-action-danger" onclick="event.preventDefault(); event.stopPropagation(); openCancelModal({{ $order->id }}, '{{ addslashes($buyerName) }}')">
                                        <iconify-icon icon="solar:close-circle-linear" width="12"></iconify-icon>
                                        Batalkan
                                    </button>
                                </div>
                            @endif

                            {{-- Cancelled info --}}
                            @if($order->status === 'dibatalkan')
                                <div class="cancel-info">
                                    <span class="cancel-who">
                                        {{ $order->cancelled_by === 'buyer' ? '👤 Pembeli' : '🏪 Penjual' }}
                                    </span>
                                    · {{ $order->cancel_reason ?? '-' }}
                                </div>
                            @endif
                        </div>{{-- end order-meta --}}
                    </a>{{-- end order-row --}}
                    @endforeach
            @endif
        </div>

        <div class="pagination-wrap">
            {{ $pesanan->appends(request()->query())->links() }}
        </div>
    </div>

    {{-- MODAL BATALKAN PESANAN --}}
    <div class="modal-overlay" id="cancelModal">
        <div class="modal-box">
            <div class="modal-title">Batalkan Pesanan</div>
            <div class="modal-sub" id="cancelModalSub">Pilih alasan pembatalan pesanan</div>

            <input type="hidden" id="cancelOrderId">

            <div class="reason-option" onclick="selectReason(this, 'Stok habis')">
                <div class="reason-radio"><div class="reason-radio-dot"></div></div>
                <span>📦 Stok habis</span>
            </div>
            <div class="reason-option" onclick="selectReason(this, 'Toko sedang tutup / libur')">
                <div class="reason-radio"><div class="reason-radio-dot"></div></div>
                <span>🏪 Toko sedang tutup / libur</span>
            </div>
            <div class="reason-option" onclick="selectReason(this, 'Harga produk berubah')">
                <div class="reason-radio"><div class="reason-radio-dot"></div></div>
                <span>💰 Harga produk berubah</span>
            </div>
            <div class="reason-option" onclick="selectReason(this, 'Alamat pengiriman tidak terjangkau')">
                <div class="reason-radio"><div class="reason-radio-dot"></div></div>
                <span>📍 Alamat pengiriman tidak terjangkau</span>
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
    let selectedReason = null;
    let cancelOrderId = null;

    function openCancelModal(orderId, buyerName) {
        cancelOrderId = orderId;
        document.getElementById('cancelOrderId').value = orderId;
        document.getElementById('cancelModalSub').textContent = `Pesanan dari ${buyerName} — Pilih alasan pembatalan`;
        document.getElementById('cancelModal').classList.add('show');
        // Reset selections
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
            selectedReason = null; // will be read from textarea
        } else {
            customField.classList.remove('show');
            selectedReason = reason;
        }
        document.getElementById('btnConfirmCancel').disabled = false;
    }

    async function confirmCancel() {
        const reason = selectedReason || document.getElementById('customReason').value.trim();
        if (!reason) {
            alert('Silakan isi alasan pembatalan');
            return;
        }

        const btn = document.getElementById('btnConfirmCancel');
        btn.disabled = true;
        btn.textContent = 'Memproses...';

        try {
            const res = await fetch(`/jual/pesanan/${cancelOrderId}/batalkan`, {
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

    // Close modal on overlay click
    document.getElementById('cancelModal').addEventListener('click', function(e) {
        if (e.target === this) closeCancelModal();
    });
</script>
</body>
</html>
