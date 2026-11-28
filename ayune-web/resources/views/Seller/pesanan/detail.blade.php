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
        :root {
            --pk: #639922; --pk2: #4a7a1e; --pk-light: #eaf3de;
            --border: #c5e0a0; --text: #2d5016; --text2: #5a7a40;
            --red: #C62828; --red-bg: #FFEBEE;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
        body { background:linear-gradient(180deg,#e8f5e0 0%,#f5fff5 100%); color:var(--text); min-height:100vh; }
        .wrap { max-width:680px; margin:0 auto; padding:30px 20px 60px; }

        .back-btn {
            display:inline-flex; align-items:center; gap:6px;
            font-size:13px; font-weight:600; color:var(--text2);
            text-decoration:none; margin-bottom:20px; transition:color 0.2s;
        }
        .back-btn:hover { color:var(--pk); }

        .page-title { font-size:22px; font-weight:800; margin-bottom:4px; }
        .page-sub { font-size:13px; color:var(--text2); margin-bottom:24px; }

        /* Cards */
        .card {
            background:white; border:1px solid var(--border); border-radius:16px;
            padding:20px; margin-bottom:14px;
        }
        .card-title {
            font-size:13px; font-weight:700; color:var(--text2);
            text-transform:uppercase; letter-spacing:.5px; margin-bottom:14px;
            display:flex; align-items:center; gap:8px;
        }

        /* Status bar */
        .status-bar {
            display:flex; align-items:center; justify-content:space-between;
        }
        .status-badge {
            display:inline-flex; align-items:center; gap:6px;
            padding:6px 16px; border-radius:50px; font-size:12px; font-weight:700;
        }
        .st-diproses   { background:#eaf3de; color:#639922; }
        .st-dikirim    { background:#e3f2fd; color:#1565C0; }
        .st-selesai    { background:#e8f5e9; color:#2d6a2d; }
        .st-dibatalkan { background:#f5f5f5; color:#9e9e9e; }
        .st-menunggu   { background:#FFF3E0; color:#E65100; }
        .order-id { font-size:14px; font-weight:700; }
        .order-date { font-size:12px; color:var(--text2); margin-top:2px; }

        /* Product items */
        .item-row {
            display:flex; align-items:center; gap:12px;
            padding:10px 0; border-bottom:.5px solid #e8f3de;
        }
        .item-row:last-child { border-bottom:none; }
        .item-thumb {
            width:52px; height:52px; border-radius:10px; background:var(--pk-light);
            display:flex; align-items:center; justify-content:center;
            overflow:hidden; flex-shrink:0;
        }
        .item-thumb img { width:100%; height:100%; object-fit:cover; }
        .item-name { font-size:13px; font-weight:600; }
        .item-qty { font-size:12px; color:var(--text2); margin-top:2px; }
        .item-price { margin-left:auto; font-size:13px; font-weight:700; flex-shrink:0; }

        /* Info rows */
        .info-row { display:flex; gap:12px; margin-bottom:12px; }
        .info-row:last-child { margin-bottom:0; }
        .info-icon { font-size:18px; flex-shrink:0; margin-top:1px; }
        .info-label { font-size:12px; font-weight:700; color:var(--text); margin-bottom:3px; }
        .info-text { font-size:13px; color:var(--text2); line-height:1.6; }

        /* Summary */
        .summary-row { display:flex; justify-content:space-between; font-size:13px; color:var(--text2); margin-bottom:8px; }
        .summary-total {
            display:flex; justify-content:space-between;
            font-size:15px; font-weight:800; color:var(--pk);
            padding-top:12px; border-top:1px solid var(--border); margin-top:4px;
        }

        /* Cancel info card */
        .cancel-card {
            background:var(--red-bg); border:1px solid #ffcdd2; border-radius:16px;
            padding:16px 20px; margin-bottom:14px;
        }
        .cancel-card-title { font-size:13px; font-weight:700; color:var(--red); margin-bottom:8px; }
        .cancel-who { font-size:12px; color:#7a4a4a; margin-bottom:4px; }
        .cancel-reason { font-size:13px; color:var(--red); font-weight:600; }
        .cancel-date { font-size:11px; color:#9a7a6a; margin-top:6px; }

        /* Notes section */
        .notes-section { margin-top:0; }
        .notes-existing {
            background:var(--pk-light); border-radius:10px; padding:12px 16px;
            font-size:13px; color:var(--text); line-height:1.6; margin-bottom:12px;
        }
        .notes-form { display:flex; gap:8px; }
        .notes-input {
            flex:1; padding:10px 14px; border:1.5px solid var(--border); border-radius:10px;
            font-size:13px; font-family:'Poppins',sans-serif; outline:none; resize:none;
            transition:border 0.2s;
        }
        .notes-input:focus { border-color:var(--pk); }

        /* Action buttons */
        .action-bar {
            display:flex; gap:10px; flex-wrap:wrap; margin-top:8px;
        }
        .btn-action {
            flex:1; min-width:140px; padding:13px 20px; border-radius:14px;
            font-size:14px; font-weight:700; cursor:pointer;
            font-family:'Poppins',sans-serif; text-decoration:none;
            display:inline-flex; align-items:center; justify-content:center; gap:8px;
            transition:all 0.2s; border:none;
        }
        .btn-green { background:var(--pk); color:white; }
        .btn-green:hover { background:var(--pk2); }
        .btn-outline {
            background:white; color:var(--pk); border:1.5px solid var(--pk);
        }
        .btn-outline:hover { background:var(--pk-light); }
        .btn-danger { background:var(--red-bg); color:var(--red); border:1px solid #ffcdd2; }
        .btn-danger:hover { background:#ffcdd2; }
        .btn-chat {
            background:white; color:var(--pk); border:1.5px solid var(--pk);
        }
        .btn-chat:hover { background:var(--pk-light); }
        .btn-sm {
            padding:9px 18px; border-radius:10px; font-size:12px;
        }

        /* Flash */
        .flash-msg {
            padding:12px 18px; border-radius:12px; margin-bottom:14px;
            font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px;
            animation:slideDown 0.3s ease;
        }
        @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
        .flash-success { background:#e8f5e9; color:#2e7d32; border:1px solid #a5d6a7; }
        .flash-error { background:#ffebee; color:#c62828; border:1px solid #ffcdd2; }

        /* CANCEL MODAL */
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
        .modal-title { font-size:16px; font-weight:800; margin-bottom:4px; color:var(--text); }
        .modal-sub { font-size:12px; color:var(--text2); margin-bottom:18px; }

        .reason-option {
            display:flex; align-items:center; gap:10px;
            padding:12px 14px; border:1.5px solid var(--border); border-radius:12px;
            margin-bottom:8px; cursor:pointer; transition:all 0.15s;
            font-size:13px; font-weight:500; color:var(--text);
        }
        .reason-option:hover { border-color:var(--pk); background:var(--pk-light); }
        .reason-option.selected { border-color:var(--pk); background:var(--pk-light); }
        .reason-radio {
            width:18px; height:18px; border-radius:50%; border:2px solid var(--border);
            display:flex; align-items:center; justify-content:center; flex-shrink:0;
        }
        .reason-option.selected .reason-radio { border-color:var(--pk); background:var(--pk); }
        .reason-radio-dot { width:7px; height:7px; border-radius:50%; background:white; display:none; }
        .reason-option.selected .reason-radio-dot { display:block; }

        .reason-custom {
            width:100%; padding:10px 14px; border:1.5px solid var(--border); border-radius:10px;
            font-size:13px; font-family:'Poppins',sans-serif; resize:none; outline:none;
            display:none; margin-top:6px;
        }
        .reason-custom:focus { border-color:var(--pk); }
        .reason-custom.show { display:block; }

        .modal-actions { display:flex; gap:10px; margin-top:18px; }
        .btn-modal-cancel {
            flex:1; padding:12px; border:1.5px solid var(--border); border-radius:12px;
            background:white; font-size:13px; font-weight:600; cursor:pointer;
            font-family:'Poppins',sans-serif; color:var(--text2);
        }
        .btn-modal-cancel:hover { border-color:var(--pk); color:var(--pk); }
        .btn-modal-confirm {
            flex:1; padding:12px; border:none; border-radius:12px;
            background:var(--red); font-size:13px; font-weight:700; cursor:pointer;
            font-family:'Poppins',sans-serif; color:white;
        }
        .btn-modal-confirm:hover { background:#b71c1c; }
        .btn-modal-confirm:disabled { background:#ccc; cursor:not-allowed; }
    </style>
</head>
<body>
<div class="wrap">

    <a href="{{ route('seller.pesanan.index') }}" class="back-btn">
        <iconify-icon icon="solar:arrow-left-linear" width="16"></iconify-icon>
        Kembali ke Pesanan
    </a>

    <div class="page-title">Detail Pesanan</div>
    <div class="page-sub">Pesanan #{{ $order->id }} · {{ $order->created_at->format('d M Y, H:i') }}</div>

    {{-- Flash --}}
    <div id="flashContainer"></div>

    {{-- STATUS BAR --}}
    <div class="card">
        <div class="status-bar">
            <div>
                <div class="order-id">Pesanan #{{ $order->id }}</div>
                <div class="order-date">{{ $order->created_at->format('d M Y, H:i') }}</div>
            </div>
            @php
                $stClass = match($order->status) {
                    'diproses' => 'st-diproses',
                    'dikirim'  => 'st-dikirim',
                    'selesai'  => 'st-selesai',
                    'dibatalkan' => 'st-dibatalkan',
                    default    => 'st-menunggu',
                };
                $stLabel = ucfirst(str_replace('_', ' ', $order->status));
            @endphp
            <span class="status-badge {{ $stClass }}">
                @if($order->status === 'diproses')
                    <iconify-icon icon="solar:box-linear" width="14"></iconify-icon>
                @elseif($order->status === 'dikirim')
                    <iconify-icon icon="solar:delivery-linear" width="14"></iconify-icon>
                @elseif($order->status === 'selesai')
                    <iconify-icon icon="solar:check-circle-linear" width="14"></iconify-icon>
                @elseif($order->status === 'dibatalkan')
                    <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                @endif
                {{ $stLabel }}
            </span>
        </div>
    </div>

    {{-- CANCELLATION INFO --}}
    @if($order->status === 'dibatalkan')
        <div class="cancel-card">
            <div class="cancel-card-title">
                <iconify-icon icon="solar:close-circle-bold" width="16" style="vertical-align:middle;"></iconify-icon>
                Pesanan Dibatalkan
            </div>
            <div class="cancel-who">
                Dibatalkan oleh: <strong>{{ $order->cancelled_by === 'buyer' ? 'Pembeli' : 'Penjual (Anda)' }}</strong>
            </div>
            <div class="cancel-reason">Alasan: {{ $order->cancel_reason ?? '-' }}</div>
            @if($order->cancelled_at)
                <div class="cancel-date">{{ $order->cancelled_at->format('d M Y, H:i') }}</div>
            @endif
        </div>
    @endif

    {{-- DETAIL PRODUK --}}
    <div class="card">
        <div class="card-title">
            <iconify-icon icon="solar:box-linear" width="16"></iconify-icon>
            Detail Produk
        </div>
        @foreach($order->orderItems as $item)
            @php $prod = $item->product; @endphp
            <div class="item-row">
                <div class="item-thumb">
                    @if($prod?->foto_utama)
                        @if(str_starts_with($prod->foto_utama, 'http'))
                            <img src="{{ $prod->foto_utama }}" alt="">
                        @else
                            <img src="{{ asset('storage/'.$prod->foto_utama) }}" alt="">
                        @endif
                    @else
                        <iconify-icon icon="solar:box-linear" width="22" style="color:var(--pk);"></iconify-icon>
                    @endif
                </div>
                <div>
                    <div class="item-name">{{ $prod->nama_produk ?? '-' }}</div>
                    <div class="item-qty">x{{ $item->quantity ?? 1 }}</div>
                </div>
                <div class="item-price">Rp {{ number_format($item->harga, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    {{-- INFO PEMBELI --}}
    <div class="card">
        <div class="card-title">
            <iconify-icon icon="solar:user-linear" width="16"></iconify-icon>
            Informasi Pembeli
        </div>
        <div class="info-row">
            <div class="info-icon">👤</div>
            <div>
                <div class="info-label">Nama Pembeli</div>
                <div class="info-text">{{ $order->buyer->name ?? 'Pembeli' }}</div>
            </div>
        </div>
        <div class="info-row">
            <div class="info-icon">📍</div>
            <div>
                <div class="info-label">Alamat Pengiriman</div>
                <div class="info-text">{{ $order->alamat_pengiriman ?? '-' }}</div>
            </div>
        </div>
    </div>

    {{-- RINGKASAN PEMBAYARAN --}}
    @php
        $ongkir = max(0, $order->total_bayar - $order->total_harga + $order->diskon);
    @endphp
    <div class="card">
        <div class="card-title">
            <iconify-icon icon="solar:wallet-linear" width="16"></iconify-icon>
            Ringkasan Pembayaran
        </div>
        <div class="summary-row">
            <span>Subtotal ({{ $order->orderItems->count() }} item)</span>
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
            <span>Total Pembayaran</span>
            <span>Rp {{ number_format($order->total_bayar, 0, ',', '.') }}</span>
        </div>
    </div>

    {{-- CATATAN SELLER --}}
    <div class="card notes-section">
        <div class="card-title">
            <iconify-icon icon="solar:notes-linear" width="16"></iconify-icon>
            Catatan Penjual
        </div>
        @if($order->seller_notes)
            <div class="notes-existing">{{ $order->seller_notes }}</div>
        @else
            <div style="font-size:12px; color:var(--text2); margin-bottom:12px;">Belum ada catatan</div>
        @endif
        <div class="notes-form">
            <textarea class="notes-input" id="notesInput" rows="2" placeholder="Tulis catatan untuk pesanan ini...">{{ $order->seller_notes }}</textarea>
            <button class="btn-action btn-sm btn-green" onclick="saveNotes()" id="btnSaveNotes" style="border:none; min-width:auto;">
                <iconify-icon icon="solar:diskette-linear" width="14"></iconify-icon>
                Simpan
            </button>
        </div>
    </div>

    {{-- ACTION BUTTONS --}}
    <div class="action-bar">
        {{-- Hubungi Pembeli --}}
        @if($order->buyer)
            <a href="{{ route('seller.chat.show', $order->buyer_id) }}" class="btn-action btn-chat">
                <iconify-icon icon="solar:chat-round-dots-linear" width="16"></iconify-icon>
                Hubungi Pembeli
            </a>
        @endif

        {{-- Atur Pengiriman (hanya status diproses) --}}
        @if($order->status === 'diproses')
            <a href="{{ route('seller.pesanan.atur-pengiriman', $order->id) }}" class="btn-action btn-green">
                <iconify-icon icon="solar:delivery-linear" width="16"></iconify-icon>
                Atur Pengiriman
            </a>
            <button class="btn-action btn-danger" onclick="openCancelModal()">
                <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
                Batalkan Pesanan
            </button>
        @endif
    </div>

</div>

{{-- CANCEL MODAL --}}
<div class="modal-overlay" id="cancelModal">
    <div class="modal-box">
        <div class="modal-title">Batalkan Pesanan #{{ $order->id }}</div>
        <div class="modal-sub">Pesanan dari {{ $order->buyer->name ?? 'Pembeli' }} — Pilih alasan pembatalan</div>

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
    const orderId = {{ $order->id }};
    let selectedReason = null;

    // === CANCEL MODAL ===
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
            const res = await fetch(`/jual/pesanan/${orderId}/batalkan`, {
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

    // === SAVE NOTES ===
    async function saveNotes() {
        const notes = document.getElementById('notesInput').value.trim();
        if (!notes) { alert('Catatan tidak boleh kosong'); return; }

        const btn = document.getElementById('btnSaveNotes');
        btn.disabled = true;

        try {
            const res = await fetch(`/jual/pesanan/${orderId}/catatan`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ seller_notes: notes })
            });
            const data = await res.json();
            if (data.success) {
                showFlash('Catatan berhasil disimpan', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showFlash('Gagal menyimpan catatan', 'error');
            }
        } catch (e) {
            showFlash('Terjadi kesalahan', 'error');
        }
        btn.disabled = false;
    }

    function showFlash(msg, type) {
        const el = document.createElement('div');
        el.className = `flash-msg flash-${type}`;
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
