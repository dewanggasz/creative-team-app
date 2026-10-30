<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Annual Report Presentation</title>
    <style>
        /* =========================================================
           0. DESIGN TOKEN (acuan warna, ganti di sini kalau mau rebrand)
           ---------------------------------------------------------
           Ink     #0f1110  -> kotak gelap utama, teks
           Mint    #5fef93  -> aksen utama (angka, pill, bar)
           Forest  #1b4d2e  -> kotak hijau tua
           Fog     #ededed  -> kotak abu terang
           Paper   #ffffff  -> latar halaman
           Mute    #6b706c  -> teks sekunder
           (DomPDF tidak mendukung CSS variable, jadi hex ditulis langsung)
           ========================================================= */

        /* =========================================================
           1. SETUP KERTAS & TIPOGRAFI
           ========================================================= */
        @page {
            margin: 44px 56px;
            size: A4 landscape;
        }

        body {
            font-family: 'Helvetica', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #0f1110;
        }

        /* Pembatas Halaman */
        .slide { page-break-after: always; width: 100%; }
        .slide-fluid { width: 100%; } 

        /* Judul besar sengaja memakai weight normal + letter-spacing rapat */
        h1, h2, h3, p { margin: 0; padding: 0; font-weight: normal; }

        .t-display { font-size: 44px; line-height: 1.05; letter-spacing: -2px; font-weight: normal; }
        .t-title   { font-size: 30px; line-height: 1.08; letter-spacing: -1.2px; font-weight: normal; }
        .t-card    { font-size: 19px; line-height: 1.2; letter-spacing: -0.6px; font-weight: normal; }
        .t-num-xl  { font-size: 54px; line-height: 1; letter-spacing: -3px; font-weight: normal; }
        .t-num-lg  { font-size: 46px; line-height: 1; letter-spacing: -2.5px; font-weight: normal; }
        .t-body    { font-size: 11px; line-height: 1.5; color: #6b706c; }
        .t-cap     { font-size: 10px; line-height: 1.4; color: #8a8f8b; }

        /* =========================================================
           2. PILL, NAV & KOTAK (TILE)
           ========================================================= */
        .pill { display: inline-block; padding: 5px 13px; border-radius: 20px; font-size: 10px; font-weight: bold; line-height: 1.2; }
        .pill-ink  { background: #0f1110; color: #ffffff; }
        .pill-mint { background: #5fef93; color: #0f1110; }
        .pill-fog  { background: #ededed; color: #3d413e; }

        table.topbar { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .brand { display: inline-block; padding: 5px 0; font-size: 13px; line-height: 12px; font-weight: bold; letter-spacing: -0.3px; color: #0f1110; }
        .nav-item { display: inline-block; padding: 5px 13px; border-radius: 18px; font-size: 10px; color: #6b706c; }
        .nav-active { background: #5fef93; color: #0f1110; font-weight: bold; }

        /* Kotak */
        .tile { border-radius: 28px; padding: 28px 30px; }
        .tile-ink    { background-color: #0f1110; color: #ffffff; }
        .tile-mint   { background-color: #5fef93; color: #0f1110; }
        .tile-forest { background-color: #1b4d2e; color: #ffffff; }
        .tile-fog    { background-color: #ededed; color: #0f1110; }

        .tile-ink .t-body, .tile-forest .t-body { color: #a4aaa5; }
        .tile-ink .t-cap,  .tile-forest .t-cap  { color: #8e958f; }
        .tile-mint .t-body { color: #135c32; }
        .tile-mint .t-cap  { color: #135c32; }

        .capsule { border-radius: 40px; }
        .capsule-1 { background-color: #f3f3f1; }
        .capsule-2 { background-color: #cfd3cf; }
        .capsule-3 { background-color: #7d837e; }
        .badge-circle { width: 58px; height: 58px; margin: 0 auto; border-radius: 29px; background-color: #5fef93; }

        /* =========================================================
           3. SISTEM GRID TABEL (SUPER PRESISI UNTUK DOMPDF)
           ========================================================= */
        table.layout-grid { width: 100%; border-collapse: collapse; border-spacing: 0; }
        table.layout-grid > tbody > tr > td { vertical-align: top; }

        /* =========================================================
           4. TABEL DATA (ANTI TERPOTONG DI TENGAH BARIS)
           ========================================================= */
        table.data-table { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 6px; page-break-inside: auto; }
        table.data-table thead { display: table-header-group; }
        table.data-table tr { page-break-inside: avoid; page-break-after: auto; }

        table.data-table th { color: #7b807c; font-size: 10px; font-weight: bold; border-bottom: 1px solid #cfd2cf; padding: 10px 6px; text-align: left; }
        table.data-table td { padding: 11px 6px; font-size: 12px; border-bottom: 1px solid #dcdedc; color: #0f1110; }
        table.data-table th.text-center, table.data-table td.text-center { text-align: center; }
        table.data-table th.text-right,  table.data-table td.text-right  { text-align: right; }

        table.table-ink th { background-color: #0f1110; color: #d3d7d3; border-bottom: none; padding: 13px 8px; }
        table.table-ink th.th-first { border-radius: 14px 0 0 14px; padding-left: 20px; }
        table.table-ink th.th-last  { border-radius: 0 14px 14px 0; padding-right: 20px; }
        table.table-ink td { padding: 13px 8px; border-bottom: 1px solid #e6e8e6; }
        table.table-ink td.td-first { padding-left: 20px; }
        table.table-ink td.td-last  { padding-right: 20px; }
        table.table-ink td.td-title { font-weight: bold; }

        .rank { width: 26px; height: 12px; padding: 7px 0; line-height: 12px; border-radius: 13px; background: #ffffff; color: #0f1110; font-size: 10px; font-weight: bold; text-align: center; }
        .rank-1 { background: #5fef93; }

        .coin-up   { color: #177a45; font-weight: bold; }
        .coin-down { color: #d23b3b; font-weight: bold; }

        .status-badge { display: inline-block; padding: 5px 14px; border-radius: 14px; font-size: 9px; font-weight: bold; }
        .bg-green  { background-color: #5fef93; color: #0f1110; }                          
        .bg-blue   { background-color: #1b4d2e; color: #ffffff; }                          
        .bg-orange { background-color: #ffffff; color: #0f1110; border: 1px solid #0f1110; } 
        .bg-gray   { background-color: #ededed; color: #5c615d; }                          

        /* CLASS KHUSUS PEMUTUS HALAMAN DOMPDF */
        .page-break { page-break-after: always; display: block; width: 100%; }

        /* =========================================================
           5. BAR CHART (CSS ONLY)
           ========================================================= */
        table.chart-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.chart-table td { padding: 9px 0; vertical-align: middle; border: none; }
        .chart-label { font-size: 11px; color: #6b706c; }
        .tile-ink .chart-label, .tile-forest .chart-label { color: #b4bab5; }
        .chart-bar-bg { width: 100%; background: #ffffff; border-radius: 12px; height: 12px; }
        .tile-ink .chart-bar-bg    { background: #272c29; }
        .tile-forest .chart-bar-bg { background: #2f6a46; }
        .chart-bar-fill { height: 12px; border-radius: 12px; background: #1b4d2e; }
        .chart-bar-fill.neon { background: #5fef93; }
        .chart-value { font-size: 12px; font-weight: bold; text-align: right; color: #0f1110; }
        .tile-ink .chart-value, .tile-forest .chart-value { color: #ffffff; }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        /* List style untuk Insight AI */
        ul.ai-list { padding-left: 15px; margin-top: 5px; margin-bottom: 5px; }
        ul.ai-list li { margin-bottom: 6px; }
    </style>
</head>
<body>
    @php
        // PELAMPUNG PENYELAMAT MASSAL (Mencegah semua jenis Undefined Variable Error)
        $stats = $stats ?? ['digital' => ['total'=>0,'completed'=>0], 'email' => ['total'=>0,'completed'=>0,'sent'=>0], 'internal' => ['total'=>0,'completed'=>0]];
        $topPlayers = $topPlayers ?? collect();
        $finalPlatformER = $finalPlatformER ?? [];
        $tasksList = $tasksList ?? collect();
        $maxCoin = $maxCoin ?? 1; // Mencegah error pembagian dengan nol
        $periodLabel = $periodLabel ?? 'Periode Berjalan';
    @endphp

    <!-- =========================================================
         SLIDE 1: OVERVIEW KAMPANYE
         ========================================================= -->
    <div class="slide">
        <!-- TOP BAR -->
        <table class="topbar">
            <tr>
                <td width="30%" valign="middle"><span class="brand">@CreativeNPS</span></td>
                <td width="40%" valign="middle" align="center">
                    <span class="nav-item nav-active">Overview</span>
                    <span class="nav-item">Analytics</span>
                    <span class="nav-item">Detail</span>
                </td>
                <td width="30%" valign="middle" align="right">
                    <span class="pill pill-fog">Annual report</span>
                    <span class="pill pill-ink">{{ \Carbon\Carbon::now()->format('Y') }}</span>
                </td>
            </tr>
        </table>

        <!-- HERO -->
        <div class="tile tile-ink" style="padding: 32px 36px;">
            <table class="layout-grid">
                <tr>
                    <td width="57%" valign="top">
                        <div class="pill pill-mint">Presentation {{ \Carbon\Carbon::now()->format('Y') }}</div>
                        <h1 class="t-display" style="margin-top: 20px; color: #ffffff;">Performance Report<br>Presentation</h1>
                        <p class="t-body" style="margin-top: 12px; width: 78%;">Laporan eksekutif performa tim kreatif dan analitik data kampanye digital.</p>

                        <table class="layout-grid" style="margin-top: 40px;">
                            <tr>
                                <td width="45%">
                                    <div class="t-num-xl" style="height: 54px; color: #5fef93;">{{ $stats['digital']['total'] + $stats['email']['total'] + $stats['internal']['total'] }}</div>
                                    <p class="t-cap" style="margin-top: 8px;">Total misi terdaftar</p>
                                </td>
                                <td width="55%">
                                    <div style="height: 36px; padding-top: 18px; font-size: 26px; letter-spacing: -1px; color: #ffffff;">{{ $periodLabel ?? 'Periode Berjalan' }}</div>
                                    <p class="t-cap" style="margin-top: 8px;">Periode laporan</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="43%" valign="top">
                        <table class="layout-grid">
                            <tr>
                                <td width="30%" style="padding-top: 72px;">
                                    <div class="capsule capsule-1" style="height: 210px;"></div>
                                </td>
                                <td width="5%"></td>
                                <td width="30%">
                                    <div class="capsule capsule-2" style="padding-top: 208px; height: 74px;">
                                        <div class="badge-circle"></div>
                                    </div>
                                </td>
                                <td width="5%"></td>
                                <td width="30%" style="padding-top: 44px;">
                                    <div class="capsule capsule-3" style="height: 238px;"></div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <div style="height: 20px;"></div>

        <table class="layout-grid">
            <tr>
                <td width="30%" valign="top">
                    <div class="tile tile-mint" style="height: 136px;">
                        <div class="pill pill-ink">Sosmed &amp; Web</div>
                        <div class="t-num-lg" style="margin-top: 12px;">{{ $stats['digital']['completed'] }}</div>
                        <p class="t-body" style="margin-top: 4px;">Misi selesai</p>
                        <p class="t-cap" style="margin-top: 10px; border-top: 1px solid #2f9f5b; padding-top: 8px;">Dari total {{ $stats['digital']['total'] }} misi</p>
                    </div>
                </td>
                <td width="2%"></td>
                <td width="30%" valign="top">
                    <div class="tile tile-forest" style="height: 136px;">
                        <div class="pill pill-mint">Email Mrkt.</div>
                        <div class="t-num-lg" style="margin-top: 12px; color: #ffffff;">{{ $stats['email']['completed'] }}</div>
                        <p class="t-body" style="margin-top: 4px;">Kampanye sukses</p>
                        <p class="t-body" style="margin-top: 10px; border-top: 1px solid #2f6a46; padding-top: 8px; color: #5fef93;">Terkirim: <b>{{ number_format($stats['email']['sent']) }}</b></p>
                    </div>
                </td>
                <td width="2%"></td>
                <td width="36%" valign="top">
                    <div class="tile tile-fog" style="height: 136px;">
                        <table class="layout-grid">
                            <tr>
                                <td width="42%" valign="top">
                                    <div class="pill pill-ink">Internal Design</div>
                                    <div class="t-num-lg" style="margin-top: 12px;">{{ $stats['internal']['completed'] }}</div>
                                    <p class="t-body" style="margin-top: 4px;">Request selesai</p>
                                </td>
                                <td width="58%" valign="top" style="padding-left: 18px;">
                                    <p class="t-body" style="margin-bottom: 12px; color: #3d413e;">"Berhasil memproses total <b>{{ $stats['internal']['total'] }} antrean visual</b> pada periode ini untuk seluruh kebutuhan divisi lain."</p>
                                    <div class="pill pill-mint">Performa tinggi</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- =========================================================
         SLIDE 2: DATA & GRAFIK (ANALYTICS)
         ========================================================= -->
    <div class="slide">
        <!-- TOP BAR -->
        <table class="topbar">
            <tr>
                <td width="30%" valign="middle"><span class="brand">@CreativeNPS</span></td>
                <td width="40%" valign="middle" align="center">
                    <span class="nav-item">Overview</span>
                    <span class="nav-item nav-active">Analytics</span>
                    <span class="nav-item">Detail</span>
                </td>
                <td width="30%" valign="middle" align="right">
                    <span class="pill pill-fog">Report analytics</span>
                    <span class="pill pill-ink">{{ \Carbon\Carbon::now()->format('Y') }}</span>
                </td>
            </tr>
        </table>

        <table class="layout-grid">
            <tr>
                <td width="46%" valign="top">
                    <div class="tile tile-fog" style="height: 474px;">
                        <div class="pill pill-ink">Leaderboard</div>
                        <h2 class="t-title" style="margin-top: 16px; margin-bottom: 10px;">Top Achievers</h2>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th width="12%">No</th>
                                    <th width="48%">Nama karyawan</th>
                                    <th width="15%" class="text-center">Tugas</th>
                                    <th width="25%" class="text-right">Kas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topPlayers->take(7) as $index => $player)
                                    <tr>
                                        <td><div class="rank {{ $index === 0 ? 'rank-1' : '' }}">0{{ $index + 1 }}</div></td>
                                        <td style="font-size: 13px;">{{ $player->name }}</td>
                                        <td class="text-center">{{ $player->completed_tasks }}</td>
                                        <td class="text-right">
                                            <span class="{{ $player->period_coins >= 0 ? 'coin-up' : 'coin-down' }}">
                                                {{ $player->period_coins > 0 ? '+' : '' }}{{ $player->period_coins }} C
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center t-body" style="padding: 20px;">Belum ada aktivitas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </td>
                <td width="3%"></td>
                <td width="51%" valign="top">
                    <div class="tile tile-ink" style="height: 200px; margin-bottom: 18px;">
                        <h3 class="t-card">Distribusi Pendapatan</h3>
                        <p class="t-cap" style="margin-top: 4px;">Total koin per karyawan (top 4)</p>
                        <table class="chart-table">
                            @forelse($topPlayers->take(4) as $player)
                                @php
                                    $percentage = $maxCoin > 0 ? abs(($player->period_coins / $maxCoin) * 100) : 0;
                                    $safePercentage = min(100, $percentage);
                                @endphp
                                <tr>
                                    <td width="30%" class="chart-label">{{ substr($player->name, 0, 10) }}</td>
                                    <td width="55%">
                                        <div class="chart-bar-bg"><div class="chart-bar-fill neon" style="width: {{ $safePercentage }}%;"></div></div>
                                    </td>
                                    <td width="15%" class="chart-value">{{ $player->period_coins }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="t-body">Tidak ada data koin.</td></tr>
                            @endforelse
                        </table>
                    </div>
                    <div class="tile tile-forest" style="height: 200px;">
                        <h3 class="t-card">Kualitas Konten Publik</h3>
                        <p class="t-cap" style="margin-top: 4px;">Rata-rata engagement rate (%)</p>
                        <table class="chart-table">
                            @forelse(array_slice($finalPlatformER, 0, 4) as $plat => $er)
                                @php $safeER = min(100, $er); @endphp
                                <tr>
                                    <td width="30%" class="chart-label">{{ $plat }}</td>
                                    <td width="55%">
                                        <div class="chart-bar-bg"><div class="chart-bar-fill neon" style="width: {{ $safeER }}%;"></div></div>
                                    </td>
                                    <td width="15%" class="chart-value">{{ $er }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="t-body">Tidak ada metrik platform.</td></tr>
                            @endforelse
                        </table>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- =========================================================
         SLIDE 3: RINCIAN TUGAS DINAMIS (ANTI-PECAH)
         ========================================================= -->
    <div class="slide-fluid">
        <!-- TOP BAR -->
        <table class="topbar">
            <tr>
                <td width="30%" valign="middle"><span class="brand">@CreativeNPS</span></td>
                <td width="40%" valign="middle" align="center">
                    <span class="nav-item">Overview</span>
                    <span class="nav-item">Analytics</span>
                    <span class="nav-item nav-active">Detail</span>
                </td>
                <td width="30%" valign="middle" align="right">
                    <span class="pill pill-fog">Detail tugas</span>
                    <span class="pill pill-ink">{{ \Carbon\Carbon::now()->format('Y') }}</span>
                </td>
            </tr>
        </table>

        <h2 class="t-title" style="margin-top: 6px;">Daftar Eksekusi Misi</h2>
        <p class="t-body" style="margin-top: 6px; margin-bottom: 14px;">Rincian seluruh tugas dan kampanye berdasarkan periode laporan.</p>

        <table class="data-table table-ink">
            <thead>
                <tr>
                    <th width="45%" class="th-first">Nama kampanye / misi</th>
                    <th width="20%">Platform</th>
                    <th width="20%">Deadline</th>
                    <th width="15%" class="text-center th-last">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasksList as $t)
                    @php
                        $plats = is_array($t->platform) ? $t->platform : (json_decode($t->platform, true) ?? []);
                        $mainPlatform = count($plats) > 0 ? $plats[0] : '-';
                        $statusClass = 'bg-gray';
                        if($t->status === 'Completed') $statusClass = 'bg-green';
                        elseif($t->status === 'Submitted') $statusClass = 'bg-blue';
                        elseif($t->status === 'In Progress') $statusClass = 'bg-orange';
                    @endphp
                    <tr>
                        <td class="td-first td-title">{{ $t->title }}</td>
                        <td>{{ $mainPlatform }}</td>
                        <td>{{ \Carbon\Carbon::parse($t->due_date)->format('d M Y') }}</td>
                        <td class="text-center td-last">
                            <span class="status-badge {{ $statusClass }}">{{ $t->status }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center t-body" style="padding: 40px;">Tidak ada data misi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- =========================================================
         SLIDE 4: STRATEGIC INSIGHTS (AI) 
         ========================================================= -->
    @if(!empty($aiIssue) || !empty($aiSolution))
    
    <!-- PEMUTUS KERTAS MEMAKSA HALAMAN BARU -->
    <div class="page-break"></div>

    <div class="slide">
        
        <!-- TOP BAR -->
        <table class="topbar">
            <tr>
                <td width="30%" valign="middle"><span class="brand">@CreativeNPS</span></td>
                <td width="40%" valign="middle" align="center">
                    <span class="nav-item">Overview</span>
                    <span class="nav-item">Analytics</span>
                    <span class="nav-item nav-active">Insights</span>
                </td>
                <td width="30%" valign="middle" align="right">
                    <span class="pill pill-fog">Strategic insights</span>
                    <span class="pill pill-ink">{{ \Carbon\Carbon::now()->format('Y') }}</span>
                </td>
            </tr>
        </table>

        <!-- Judul Halaman -->
        <div style="margin-bottom: 24px;">
            <div class="pill pill-mint">Konsultan AI Executive</div>
            <h2 class="t-display" style="margin-top: 16px; margin-bottom: 8px;">Strategic Insights &amp;<br>Future Recommendations</h2>
            <p class="t-body" style="width: 70%;">Hasil analisis komprehensif terkait performa tim dan kampanye pada periode <b>{{ $periodLabel ?? 'Periode Berjalan' }}</b>.</p>
        </div>

        <table class="layout-grid">
            <tr>
                <!-- KOTAK ISSUE (Gelap) -->
                <td width="48%" valign="top">
                    <div class="tile tile-ink" style="height: 420px; border-radius: 20px;">
                        <div class="pill pill-fog" style="background: #272c29; color: #a4aaa5;">01 / Issues & Challenges</div>
                        <h3 class="t-card" style="margin-top: 16px; margin-bottom: 16px; color: #ffffff;">Identifikasi Masalah &amp;<br>Tantangan Operasional</h3>
                        
                        <div class="t-body" style="color: #d3d7d3; font-size: 11px; line-height: 1.6; text-align: left; padding-right: 10px;">
                            {!! nl2br(e($aiIssue)) !!}
                        </div>
                    </div>
                </td>
                
                <td width="4%"></td>

                <!-- KOTAK SOLUTION (Hijau Tua) -->
                <td width="48%" valign="top">
                    <div class="tile tile-forest" style="height: 420px; border-radius: 20px;">
                        <div class="pill pill-mint">02 / Strategic Solutions</div>
                        <h3 class="t-card" style="margin-top: 16px; margin-bottom: 16px; color: #ffffff;">Rekomendasi Taktis &amp;<br>Strategi Resolusi</h3>
                        
                        <div class="t-body" style="color: #e6f6ec; font-size: 11px; line-height: 1.6; text-align: left; padding-right: 10px;">
                            {!! nl2br(e($aiSolution)) !!}
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
    @endif

    <!-- =========================================================
         SLIDE 5: THANK YOU / CLOSING
         ========================================================= -->
    
    <!-- PEMUTUS KERTAS MEMAKSA HALAMAN BARU -->
    <div class="page-break"></div>

    <div class="slide">
        <!-- Mengganti Absolute Positioning dengan Padding atas agar dibaca oleh DomPDF -->
        <div style="text-align: center; padding-top: 150px;">
            <div class="pill pill-ink" style="margin-bottom: 16px;">End of Report</div>
            <h1 class="t-display" style="font-size: 64px; color: #0f1110; margin-bottom: 24px;">Thank You.</h1>
            <p class="t-body" style="font-size: 14px;">Laporan ini di-generate secara otomatis oleh AI & Sistem <b>Creative HQ</b>.<br>Dicetak pada: {{ \Carbon\Carbon::now()->format('d F Y, H:i') }}</p>
            
            <div style="margin-top: 60px;">
                <div class="badge-circle" style="background-color: #0f1110; width: 40px; height: 40px; border-radius: 20px; display: inline-block;"></div>
                <div style="margin-top: 12px; font-weight: bold; font-size: 14px;">@CreativeNPS</div>
            </div>
        </div>
    </div>

</body>
</html>