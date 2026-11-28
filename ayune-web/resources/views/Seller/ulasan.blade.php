<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    <title>Ulasan Produk - AYU-NE Seller</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pk:#639922; --pk2:#4a7a1e; --pk-light:#eaf3de;
            --border:#c5e0a0; --text:#2d5016; --text2:#5a7a40;
            --red:#e07080; --red-light:#FBEAF0;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
        body { background:#f5fff5; color:var(--text); }

        /* ── LAYOUT ── */
        .page-wrap { max-width:800px; margin:0 auto; padding:32px 20px 60px; }

        .page-header { display:flex; align-items:center; gap:16px; margin-bottom:24px; }
        .back-btn {
            display:flex; align-items:center; justify-content:center;
            width:36px; height:36px; border-radius:10px; background:var(--pk-light);
            color:var(--pk); text-decoration:none; font-size:18px; font-weight:700;
            transition:background 0.15s;
        }
        .back-btn:hover { background:var(--border); }
        .page-title { font-size:20px; font-weight:800; color:var(--text); }

        /* ── STATS ROW ── */
        .stats-row { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-bottom:24px; }
        .stat-card {
            background:white; border:1px solid var(--border); border-radius:14px;
            padding:16px 18px; text-align:center;
        }
        .stat-num   { font-size:26px; font-weight:800; color:var(--pk); }
        .stat-label { font-size:11px; color:var(--text2); margin-top:2px; font-weight:500; }
        .stat-card.warn .stat-num  { color:var(--red); }
        .stat-card.warn            { border-color:#f4a0aa; }

        /* ── FILTER TABS ── */
        .tabs { display:flex; gap:0; border-bottom:1px solid var(--border); margin-bottom:20px; }
        .tab {
            padding:9px 0; margin-right:24px; font-size:13px; font-weight:500;
            color:var(--text2); border-bottom:2px solid transparent;
            cursor:pointer; transition:all 0.15s; white-space:nowrap;
        }
        .tab.active { color:var(--pk); font-weight:700; border-bottom-color:var(--pk); }
        .tab:hover:not(.active) { color:var(--pk2); }

        /* ── REVIEW CARD ── */
        .review-card {
            background:white; border:1px solid var(--border); border-radius:16px;
            padding:18px 20px; margin-bottom:12px; transition:box-shadow 0.2s;
        }
        .review-card:hover { box-shadow:0 4px 16px rgba(99,153,34,0.1); }
        .review-card.belum-balas { border-color:#f4a0aa; border-left:4px solid var(--red); }

        .review-top { display:flex; align-items:flex-start; gap:14px; margin-bottom:12px; }
        .review-thumb {
            width:48px; height:48px; border-radius:10px; overflow:hidden;
            background:var(--pk-light); flex-shrink:0;
            display:flex; align-items:center; justify-content:center; font-size:20px;
        }
        .review-thumb img { width:100%; height:100%; object-fit:cover; }

        .review-meta { flex:1; }
        .review-produk { font-size:13px; font-weight:700; color:var(--text); margin-bottom:3px; }
        .review-buyer  { font-size:11px; color:var(--text2); }
        .review-date   { font-size:11px; color:#9ab87a; }

        .stars { color:#F5C842; font-size:16px; letter-spacing:1px; }
        .stars-empty { color:#ddd; }

        .badge-belum {
            display:inline-block; padding:3px 10px; border-radius:20px;
            font-size:10px; font-weight:700; background:var(--red-light); color:var(--red);
        }
        .badge-sudah {
            display:inline-block; padding:3px 10px; border-radius:20px;
            font-size:10px; font-weight:700; background:var(--pk-light); color:var(--pk);
        }

        .review-komentar {
            font-size:13px; color:#555; line-height:1.6;
            background:#f9fdf5; border-radius:10px; padding:10px 14px;
            margin-bottom:12px; border:1px solid var(--border);
        }
        .review-komentar.empty { color:#9ab87a; font-style:italic; }

        /* Balasan yang sudah ada */
        .balasan-box {
            background:var(--pk-light); border-left:3px solid var(--pk);
            border-radius:0 10px 10px 0; padding:10px 14px;
            font-size:12px; color:var(--text); line-height:1.6;
            margin-bottom:12px;
        }
        .balasan-label { font-size:10px; font-weight:700; color:var(--pk); margin-bottom:4px; }

        /* Form balas */
        .form-balas { margin-top:8px; }
        .balas-toggle {
            display:inline-flex; align-items:center; gap:6px;
            padding:8px 18px; border:1.5px solid var(--pk); border-radius:50px;
            background:white; color:var(--pk); font-size:12px; font-weight:700;
            font-family:'Poppins',sans-serif; cursor:pointer; transition:all 0.15s;
        }
        .balas-toggle:hover { background:var(--pk-light); }

        .balas-area { display:none; margin-top:10px; }
        .balas-area.open { display:block; }

        .balas-textarea {
            width:100%; padding:10px 14px;
            border:1.5px solid var(--border); border-radius:10px;
            font-size:13px; font-family:'Poppins',sans-serif;
            resize:none; color:var(--text); outline:none;
            transition:border 0.2s; background:white; margin-bottom:8px;
        }
        .balas-textarea:focus { border-color:var(--pk); }

        .btn-kirim-balas {
            padding:9px 22px; background:var(--pk); color:white;
            border:none; border-radius:50px; font-size:12px; font-weight:700;
            font-family:'Poppins',sans-serif; cursor:pointer; transition:all 0.2s;
        }
        .btn-kirim-balas:hover { background:var(--pk2); }

        .btn-batal-balas {
            padding:9px 16px; background:white; color:var(--text2);
            border:1.5px solid var(--border); border-radius:50px; font-size:12px;
            font-weight:600; font-family:'Poppins',sans-serif; cursor:pointer;
            margin-left:8px; transition:all 0.2s;
        }

        /* Empty state */
        .empty-state {
            text-align:center; padding:60px 20px; color:var(--text2);
        }
        .empty-state .icon { font-size:48px; margin-bottom:12px; }
        .empty-state h3 { font-size:15px; font-weight:700; margin-bottom:6px; }
        .empty-state p  { font-size:13px; }

        /* Flash */
        .flash-ok {
            background:#e8f5e9; border:1px solid #a5d6a7; border-radius:10px;
            padding:12px 16px; margin-bottom:16px; font-size:13px;
            font-weight:600; color:#2e7d32;
        }

        /* Pagination */
        .pagination-wrap { margin-top:20px; display:flex; justify-content:center; }
        .pagination-wrap .pagination { display:flex; gap:6px; list-style:none; }
        .pagination-wrap .page-item .page-link {
            padding:6px 12px; border:1px solid var(--border); border-radius:8px;
            font-size:12px; color:var(--pk); text-decoration:none; transition:all 0.15s;
        }
        .pagination-wrap .page-item.active .page-link { background:var(--pk); color:white; border-color:var(--pk); }
        .pagination-wrap .page-item.disabled .page-link { color:#ccc; pointer-events:none; }
    </style>
</head>
<body>

<div class="page-wrap">

    {{-- Header --}}
    <div class="page-header">
        <a href="{{ route('seller.dashboard') }}" class="back-btn">←</a>
        <div>
            <div class="page-title">Ulasan Produk</div>
            <div style="font-size:12px;color:var(--text2);">Baca dan balas ulasan dari pembeli</div>
        </div>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="flash-ok">✓ {{ session('success') }}</div>
    @endif

    {{-- Stats --}}
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-num">{{ $totalReview }}</div>
            <div class="stat-label">Total Ulasan</div>
        </div>
        <div class="stat-card warn">
            <div class="stat-num">{{ $belumDibalas }}</div>
            <div class="stat-label">Belum Dibalas</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">{{ number_format($ratingRataRata, 1) }} ⭐</div>
            <div class="stat-label">Rating Rata-rata</div>
        </div>
    </div>

    {{-- Filter tabs --}}
    <div class="tabs">
        <div class="tab active" onclick="filterReview('semua', this)">Semua</div>
        <div class="tab" onclick="filterReview('belum', this)">Belum Dibalas</div>
        <div class="tab" onclick="filterReview('sudah', this)">Sudah Dibalas</div>
    </div>

    {{-- Review list --}}
    @if($reviews->isEmpty())
        <div class="empty-state">
            <div class="icon">⭐</div>
            <h3>Belum ada ulasan</h3>
            <p>Ulasan dari pembeli akan muncul di sini setelah pesanan selesai</p>
        </div>
    @else
        @foreach($reviews as $review)
            @php
                $sudahBalas = !is_null($review->balasan_seller);
                $foto = $review->product?->foto_utama;
            @endphp
            <div class="review-card {{ $sudahBalas ? '' : 'belum-balas' }}"
                 data-status="{{ $sudahBalas ? 'sudah' : 'belum' }}">

                {{-- Top: produk + pembeli --}}
                <div class="review-top">
                    <div class="review-thumb">
                        @if($foto && str_starts_with($foto, 'http'))
                            <img src="{{ $foto }}" alt="">
                        @elseif($foto)
                            <img src="{{ asset('storage/'.$foto) }}" alt="">
                        @else
                            🧴
                        @endif
                    </div>
                    <div class="review-meta">
                        <div class="review-produk">{{ $review->product?->nama_produk ?? 'Produk' }}</div>
                        <div class="review-buyer">oleh {{ $review->buyer?->name ?? 'Pembeli' }}</div>
                        <div class="review-date">{{ $review->created_at->format('d M Y, H:i') }}</div>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        <div class="stars">
                            @for($s = 1; $s <= 5; $s++)
                                <span class="{{ $s <= $review->rating ? '' : 'stars-empty' }}">★</span>
                            @endfor
                        </div>
                        <div style="margin-top:4px;">
                            @if($sudahBalas)
                                <span class="badge-sudah">✓ Sudah dibalas</span>
                            @else
                                <span class="badge-belum">! Belum dibalas</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Komentar pembeli --}}
                <div class="review-komentar {{ $review->komentar ? '' : 'empty' }}">
                    {{ $review->komentar ?: 'Tidak ada komentar.' }}
                </div>

                {{-- Balasan seller --}}
                @if($sudahBalas)
                    <div class="balasan-box">
                        <div class="balasan-label">💬 Balasan Kamu · {{ $review->dibalas_at?->format('d M Y') }}</div>
                        {{ $review->balasan_seller }}
                    </div>
                @else
                    {{-- Form balas --}}
                    <div class="form-balas">
                        <button class="balas-toggle" onclick="toggleBalas({{ $review->id }})">
                            <iconify-icon icon="ph:chat-circle-dots-bold" width="14"></iconify-icon>
                            Balas Ulasan
                        </button>
                        <div class="balas-area" id="balas-{{ $review->id }}">
                            <form action="{{ route('review.reply', $review->id) }}" method="POST">
                                @csrf
                                <textarea class="balas-textarea" name="balasan_seller" rows="3"
                                    placeholder="Tulis balasan ke pembeli..."></textarea>
                                <button type="submit" class="btn-kirim-balas">Kirim Balasan</button>
                                <button type="button" class="btn-batal-balas"
                                    onclick="toggleBalas({{ $review->id }})">Batal</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach

        {{-- Pagination --}}
        <div class="pagination-wrap">
            {{ $reviews->links() }}
        </div>
    @endif

</div>

<script>
    function toggleBalas(id) {
        const el = document.getElementById('balas-' + id);
        el.classList.toggle('open');
        if (el.classList.contains('open')) {
            el.querySelector('textarea').focus();
        }
    }

    function filterReview(key, el) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');

        document.querySelectorAll('.review-card').forEach(card => {
            if (key === 'semua' || card.dataset.status === key) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>

</body>
</html>
