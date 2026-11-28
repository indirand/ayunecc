<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    <title>Chat dengan {{ $seller->sellerProfile?->store?->nama_toko ?? $seller->name }} - AYU-NE</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pk: #D4537E; --pk2: #b8436a; --pk-light: #FBEAF0;
            --border: #F4C0D1; --text: #3b1a1a; --text2: #9E7178;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
        body { background:#fff8fa; color:var(--text); display:flex; flex-direction:column; height:100vh; }

        /* ── HEADER ── */
        .chat-header {
            display:flex; align-items:center; gap:14px;
            padding:14px 20px; border-bottom:1px solid var(--border);
            background:white; flex-shrink:0;
            box-shadow: 0 2px 8px rgba(212,83,126,0.07);
        }
        .back-btn {
            font-size:18px; color:var(--text); text-decoration:none;
            font-weight:600; display:flex; align-items:center; justify-content:center;
            width:34px; height:34px; border-radius:10px; transition:background 0.15s;
        }
        .back-btn:hover { background:var(--pk-light); }

        .seller-avatar {
            width:44px; height:44px; border-radius:50%;
            background:linear-gradient(135deg, #FBEAF0, #f4a0aa);
            display:flex; align-items:center; justify-content:center;
            font-size:16px; font-weight:700; color:var(--pk); flex-shrink:0;
            border:2px solid var(--border);
        }
        .seller-name { font-size:15px; font-weight:700; color:var(--text); }
        .online-lbl  { font-size:11px; color:#4CAF7D; font-weight:500; display:flex; align-items:center; gap:5px; }
        .online-dot  { width:7px; height:7px; border-radius:50%; background:#4CAF7D; }
        .header-right { margin-left:auto; }

        /* ── PRODUCT CONTEXT ── */
        .product-context {
            display:flex; align-items:center; gap:14px;
            padding:10px 20px; border-bottom:1px solid var(--border);
            background:#fdf8fa; flex-shrink:0; overflow-x:auto;
        }
        .ctx-item {
            display:flex; align-items:center; gap:10px;
            background:white; border:1px solid var(--border); border-radius:12px;
            padding:8px 14px; flex-shrink:0; min-width:200px;
        }
        .ctx-thumb {
            width:36px; height:36px; border-radius:8px; overflow:hidden;
            background:var(--pk-light); display:flex; align-items:center; justify-content:center;
            font-size:16px; flex-shrink:0;
        }
        .ctx-thumb img { width:100%; height:100%; object-fit:cover; }
        .ctx-label { font-size:10px; color:var(--text2); margin-bottom:2px; }
        .ctx-name  { font-size:12px; font-weight:600; color:var(--text); }
        .ctx-price { font-size:11px; font-weight:700; color:var(--pk); }

        /* ── CHAT BODY ── */
        .chat-body {
            flex:1; overflow-y:auto; padding:20px;
            display:flex; flex-direction:column; gap:14px;
        }
        .date-divider {
            text-align:center; font-size:10px; color:var(--text2);
            background:#f9eff3; padding:4px 14px; border-radius:10px;
            align-self:center; font-weight:500;
        }

        /* Bubble kiri = seller */
        .bubble-left { align-self:flex-start; max-width:68%; }
        .bubble-left .bubble {
            background:white; border:1px solid var(--border);
            border-radius:0 16px 16px 16px; padding:10px 14px;
            font-size:13px; line-height:1.55; color:var(--text);
        }
        .bubble-left .time { font-size:10px; color:var(--text2); margin-top:3px; padding-left:4px; }

        /* Bubble kanan = pembeli (kita) */
        .bubble-right { align-self:flex-end; max-width:68%; }
        .bubble-right .bubble {
            background:var(--pk); color:white;
            border-radius:16px 0 16px 16px; padding:10px 14px;
            font-size:13px; line-height:1.55;
        }
        .bubble-right .time { font-size:10px; color:var(--text2); margin-top:3px; text-align:right; padding-right:4px; }

        /* ── CHAT INPUT ── */
        .chat-footer {
            display:flex; align-items:center; gap:10px;
            padding:12px 20px; border-top:1px solid var(--border);
            background:white; flex-shrink:0;
        }
        .chat-input {
            flex:1; padding:11px 18px;
            border:1.5px solid var(--border); border-radius:25px;
            font-size:13px; color:var(--text); outline:none;
            font-family:'Poppins',sans-serif; transition:border 0.2s;
            background:var(--pk-light);
        }
        .chat-input::placeholder { color:var(--text2); }
        .chat-input:focus { border-color:var(--pk); background:white; }
        .btn-send {
            width:42px; height:42px; border-radius:50%;
            background:var(--pk); border:none; cursor:pointer;
            display:flex; align-items:center; justify-content:center;
            flex-shrink:0; transition:all 0.2s; color:white;
            box-shadow: 0 4px 12px rgba(212,83,126,0.35);
        }
        .btn-send:hover { background:var(--pk2); transform:scale(1.05); }

        /* ── EMPTY STATE ── */
        .empty-chat {
            flex:1; display:flex; flex-direction:column; align-items:center;
            justify-content:center; gap:10px; color:var(--text2); padding:40px;
        }
        .empty-chat .icon { font-size:48px; opacity:0.6; }
        .empty-chat p { font-size:14px; font-weight:500; text-align:center; }
        .empty-chat small { font-size:12px; opacity:0.7; text-align:center; }
    </style>
</head>
<body>

    @php
        $storeName = $seller->sellerProfile?->store?->nama_toko ?? $seller->name;
        $initial   = strtoupper(substr($storeName, 0, 2));
        $myId      = auth()->id();
    @endphp

    {{-- HEADER --}}
    <div class="chat-header">
        <a href="{{ url()->previous() }}" class="back-btn">
            <iconify-icon icon="ph:arrow-left-bold" width="20"></iconify-icon>
        </a>
        <div class="seller-avatar">{{ $initial }}</div>
        <div>
            <div class="seller-name">{{ $storeName }}</div>
            <div class="online-lbl"><div class="online-dot"></div> Aktif</div>
        </div>
    </div>

    {{-- PRODUCT CONTEXT: tampilkan produk yang diklik dari halaman detail --}}
    @if(isset($product) && $product)
    <div class="product-context">
        <div class="ctx-item">
            <div class="ctx-thumb">
                @if($product->foto_utama)
                    <img src="{{ asset('storage/' . $product->foto_utama) }}" alt="">
                @else
                    🧴
                @endif
            </div>
            <div>
                <div class="ctx-label">Produk yang ditanyakan</div>
                <div class="ctx-name">{{ Str::limit($product->nama_produk, 28) }}</div>
                <div class="ctx-price">Rp {{ number_format($product->harga, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @endif

    {{-- CHAT BODY --}}
    <div class="chat-body" id="chatBody">
        @if($messages->isEmpty())
            <div class="empty-chat">
                <div class="icon">💬</div>
                <p>Belum ada pesan</p>
                <small>Mulai chat dengan penjual sekarang!</small>
            </div>
        @else
            <div class="date-divider">Riwayat Chat</div>
            @foreach($messages as $msg)
                @if($msg->sender_id === $myId)
                    {{-- Pesan saya (kanan) --}}
                    <div class="bubble-right">
                        <div class="bubble">{{ $msg->pesan }}</div>
                        <div class="time">{{ $msg->created_at->format('H:i') }}</div>
                    </div>
                @else
                    {{-- Pesan seller (kiri) --}}
                    <div class="bubble-left">
                        <div class="bubble">{{ $msg->pesan }}</div>
                        <div class="time">{{ $msg->created_at->format('H:i') }}</div>
                    </div>
                @endif
            @endforeach
        @endif
    </div>

    {{-- CHAT INPUT --}}
    <div class="chat-footer">
        <input type="text" class="chat-input" id="chatInput"
            placeholder="Ketik pesan ke penjual..."
            onkeydown="if(event.key==='Enter') kirimPesan()">
        <button class="btn-send" onclick="kirimPesan()">
            <iconify-icon icon="solar:plain-bold" width="18"></iconify-icon>
        </button>
    </div>

    <script>
        const sellerId   = {{ $seller->id }};
        const csrfToken  = document.querySelector('meta[name="csrf-token"]').content;
        const sendUrl    = '{{ route("chat.send") }}';
        const productId  = {{ isset($product) ? $product->id : 'null' }};

        async function kirimPesan() {
            const input = document.getElementById('chatInput');
            const pesan = input.value.trim();
            if (!pesan) return;

            const chatBody = document.getElementById('chatBody');

            // Hapus empty state jika ada
            const emptyEl = chatBody.querySelector('.empty-chat');
            if (emptyEl) emptyEl.remove();

            // Tampilkan bubble kanan (saya) langsung
            const now = new Date();
            const time = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
            const bubble = document.createElement('div');
            bubble.className = 'bubble-right';
            bubble.innerHTML = `<div class="bubble">${escapeHtml(pesan)}</div><div class="time">${time}</div>`;
            chatBody.appendChild(bubble);
            chatBody.scrollTop = chatBody.scrollHeight;
            input.value = '';

            // Kirim ke server
            try {
                await fetch(sendUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        receiver_id: sellerId,
                        pesan: pesan,
                        product_id: productId,
                    }),
                });
            } catch (e) {
                console.warn('Gagal kirim pesan:', e);
            }
        }

        function escapeHtml(text) {
            const d = document.createElement('div');
            d.appendChild(document.createTextNode(text));
            return d.innerHTML;
        }

        // Scroll ke bawah saat load
        window.addEventListener('load', () => {
            const cb = document.getElementById('chatBody');
            cb.scrollTop = cb.scrollHeight;
        });
    </script>

</body>
</html>
