<?php
/* Reels Saver – single file (page + secure API proxy). Upload as index.php */
const API_BASE = 'https://ig-api.ytmp3world.online';
const API_KEY  = 'sk_live_80e8633c7f42dd1a9e3d3a3bcf796c98';

$action = $_GET['action'] ?? '';

/* ---------- 1) Extract: returns items with key-free links ---------- */
if ($action === 'extract') {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $url = trim($_GET['url'] ?? '');
  if (!preg_match('~^https?://(www\.)?instagram\.com/(reel|reels|p|tv)/~i', $url)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid Instagram link']);
    exit;
  }

  $ch = curl_init(API_BASE . '/api/extract?url=' . urlencode($url) . '&api_key=' . API_KEY);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 40]);
  $raw  = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $data = $raw ? json_decode($raw, true) : null;
  if (!$data) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'API unreachable']);
    exit;
  }
  if (empty($data['ok']) || empty($data['items'])) {
    http_response_code($code >= 400 ? $code : 404);
    echo json_encode(['ok' => false, 'error' => $data['error'] ?? $data['message'] ?? 'Reel not found']);
    exit;
  }

  $wrap = function ($u) {
    if (!$u) return null;
    $p = parse_url($u);
    if (empty($p['path'])) return null;
    parse_str($p['query'] ?? '', $q);
    unset($q['api_key']);
    return '?action=dl&p=' . rawurlencode($p['path'] . '?' . http_build_query($q));
  };

  $items = [];
  foreach ($data['items'] as $it) {
    $items[] = [
      'type'         => $it['type'] ?? 'video',
      'thumb'        => $it['thumb'] ?? '',
      'download_url' => $wrap($it['download_url'] ?? ''),
      'audio_url'    => $wrap($it['audio_url'] ?? ''),
    ];
  }
  echo json_encode(['ok' => true, 'items' => $items, 'meta' => ['code' => $data['meta']['code'] ?? '']], JSON_UNESCAPED_SLASHES);
  exit;
}

/* ---------- 2) Download: streams file, adds the key server-side ---------- */
if ($action === 'dl') {
  $p = $_GET['p'] ?? '';
  if (!preg_match('~^/download(-audio)?\?~', $p)) {
    http_response_code(400);
    exit('Bad request');
  }
  @set_time_limit(0);
  while (ob_get_level()) ob_end_clean();

  $ch = curl_init(API_BASE . $p . '&api_key=' . API_KEY);
  curl_setopt_array($ch, [
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 0,
    CURLOPT_HEADERFUNCTION => function ($c, $line) {
      if (preg_match('/^HTTP\/\S+\s+(\d+)/', $line, $m)) http_response_code((int)$m[1]);
      elseif (preg_match('/^(content-type|content-length|content-disposition):/i', $line)) header(trim($line));
      return strlen($line);
    },
    CURLOPT_WRITEFUNCTION  => function ($c, $chunk) { echo $chunk; flush(); return strlen($chunk); },
  ]);
  curl_exec($ch);
  curl_close($ch);
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
<title>Reels Saver – Home</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
<style>
*{box-sizing:border-box;margin:0;padding:0;user-select:none;-webkit-tap-highlight-color:transparent}
:root{--bg:#fff;--surface:#f7f5f0;--surface-alt:#f4f5f7;--card-border:#f1f5f9;--text-primary:#1e293b;--text-secondary:#64748b;--text-muted:#94a3b8;--howto-bg-1:#fdf4ff;--howto-bg-2:#fce7f3;--howto-border:#f9d8e9;--step-bg:rgba(255,255,255,.7);--thumb-bg-1:#fbe9f2;--thumb-bg-2:#f5d0e6;--ad-bg:#fafafa;--ad-border:#e5e7eb;--preview-bg:#fff;--preview-border:#e9edf4;--bottom-nav-bg:#fff;--home-bar:#0f172a}
body.dark{--bg:#0f172a;--surface:#1e293b;--surface-alt:#1e293b;--card-border:#334155;--text-primary:#f8fafc;--text-secondary:#cbd5e1;--text-muted:#94a3b8;--howto-bg-1:#1e1b2e;--howto-bg-2:#2a1f3d;--howto-border:#4a2c5e;--step-bg:rgba(255,255,255,.08);--thumb-bg-1:#3b1c2d;--thumb-bg-2:#4a1f38;--ad-bg:#1a2234;--ad-border:#334155;--preview-bg:#1e293b;--preview-border:#334155;--bottom-nav-bg:#0f172a;--home-bar:#f8fafc}
body{min-height:100vh;background:var(--bg);font-family:'Nunito',sans-serif;display:flex;justify-content:center;color:var(--text-primary);transition:background .25s,color .25s}
.app-shell{width:100%;max-width:390px;min-height:100vh;background:var(--bg);display:flex;flex-direction:column;padding:18px 18px 0;position:relative;overflow:hidden}
.mi{font-family:'Material Symbols Outlined';font-weight:normal;font-style:normal;font-size:20px;line-height:1;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;direction:ltr;-webkit-font-smoothing:antialiased;font-variation-settings:'FILL' 0,'wght' 500,'GRAD' 0,'opsz' 24}
.mi.fill{font-variation-settings:'FILL' 1,'wght' 600,'GRAD' 0,'opsz' 24}
.dl-svg{width:22px;height:22px;flex-shrink:0;display:inline-block}.dl-svg.sm{width:18px;height:18px}.dl-svg.lg{width:34px;height:34px}
.top-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.app-brand{display:flex;align-items:center;gap:9px;cursor:pointer}
.brand-text .hi{font-size:11px;font-weight:700;color:var(--text-muted);line-height:1.1}
.brand-text .name{font-size:16px;font-weight:900;line-height:1.2}
.top-actions{display:flex;align-items:center;gap:8px}
.icon-circle-btn{width:36px;height:36px;border-radius:50%;background:var(--surface-alt);border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:transform .12s,background .25s}
.icon-circle-btn .mi{font-size:20px;color:var(--text-secondary)}.icon-circle-btn:active{transform:scale(.92)}
.search-download-row{display:flex;align-items:center;gap:8px;margin-bottom:10px}
.search-box{flex:1;display:flex;align-items:center;gap:6px;background:var(--surface-alt);border-radius:999px;padding:9px 14px;border:1.5px solid transparent;transition:border .15s,background .25s}
.search-box:focus-within{border-color:#19a7ff;background:var(--bg)}
.search-icon{flex-shrink:0;color:var(--text-muted);font-size:18px}
.search-box input{flex:1;border:none;background:transparent;outline:none;font-family:inherit;font-size:13px;font-weight:700;color:var(--text-primary);min-width:0;user-select:text}
.search-box input::placeholder{color:var(--text-muted);font-weight:700;font-size:12.5px}
.download-btn{display:flex;align-items:center;gap:5px;background:linear-gradient(135deg,#1aa7ff,#0d8ee0);color:#fff;border:none;border-radius:999px;padding:9px 14px;font-family:inherit;font-size:12.5px;font-weight:900;cursor:pointer;box-shadow:0 4px 12px rgba(13,142,224,.28);transition:transform .12s;white-space:nowrap;flex-shrink:0}
.download-btn:active{transform:scale(.95)}.download-btn .mi{font-size:18px;color:#fff}
.download-btn.loading{opacity:.6;pointer-events:none}
.preview-card{display:none;background:var(--preview-bg);border:1.5px solid var(--preview-border);border-radius:22px;padding:14px;margin-bottom:16px;box-shadow:0 8px 24px rgba(0,0,0,.04);animation:previewIn .25s ease}
.preview-card.show{display:block}
@keyframes previewIn{0%{opacity:0;transform:translateY(-8px)}100%{opacity:1;transform:translateY(0)}}
.preview-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.preview-head-left{display:flex;align-items:center;gap:6px;font-size:12.5px;font-weight:900}
.preview-head-left .mi{font-size:18px;color:#d62976}
.preview-close{width:28px;height:28px;border-radius:50%;background:var(--surface-alt);border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-secondary)}
.preview-close .mi{font-size:16px}
.preview-thumb{width:100%;aspect-ratio:16/10;border-radius:16px;background:linear-gradient(145deg,var(--thumb-bg-1),var(--thumb-bg-2));display:flex;align-items:center;justify-content:center;position:relative;margin-bottom:10px;overflow:hidden}
.preview-thumb>.mi{font-size:48px;color:#d62976;opacity:.9}
.preview-thumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.preview-play-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center}
.preview-play-btn{width:46px;height:46px;border-radius:50%;background:rgba(15,23,42,.55);display:flex;align-items:center;justify-content:center}
.preview-play-btn .mi{font-size:26px;color:#fff}
.preview-duration{position:absolute;bottom:8px;right:8px;background:rgba(15,23,42,.75);color:#fff;font-size:10px;font-weight:800;padding:3px 7px;border-radius:7px}
.preview-title{font-size:14px;font-weight:900;line-height:1.2;margin-bottom:4px}
.preview-meta{display:flex;align-items:center;gap:6px;font-size:11px;font-weight:700;color:var(--text-muted);margin-bottom:10px}
.preview-meta .mi{font-size:13px}
.preview-quality-row{display:flex;gap:6px;margin-bottom:12px}
.q-chip{flex:1;text-align:center;background:var(--surface-alt);border:1.5px solid transparent;border-radius:12px;padding:7px 4px;font-family:inherit;font-size:11px;font-weight:800;color:var(--text-secondary);cursor:pointer;transition:all .15s}
.q-chip.active{background:#eef8ff;border-color:#19a7ff;color:#19a7ff}
body.dark .q-chip.active{background:#172b3e;color:#7cc4ff}
.q-chip:active{transform:scale(.96)}
.preview-download-btn{width:100%;display:flex;align-items:center;justify-content:center;gap:6px;background:linear-gradient(135deg,#d62976,#962fbf);color:#fff;border:none;border-radius:16px;padding:13px 16px;font-family:inherit;font-size:14px;font-weight:900;cursor:pointer;box-shadow:0 8px 18px rgba(214,41,118,.28);transition:transform .12s}
.preview-download-btn:active{transform:scale(.97)}.preview-download-btn .mi{font-size:20px;color:#fff}
.ad-banner-card{background:var(--ad-bg);border:1.5px dashed var(--ad-border);border-radius:16px;padding:10px 12px;margin-bottom:16px;display:flex;align-items:center;gap:10px;cursor:pointer;transition:transform .15s}
.ad-banner-card:active{transform:scale(.99)}
.ad-thumb{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#4285f4,#34a853);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ad-thumb .mi{font-size:24px;color:#fff}
.ad-content{flex:1;min-width:0}
.ad-top-line{display:flex;align-items:center;gap:6px;margin-bottom:2px}
.ad-label{font-size:9px;font-weight:900;letter-spacing:.4px;text-transform:uppercase;background:#fbbc04;color:#202124;padding:1px 6px;border-radius:4px}
.ad-sponsor{font-size:9.5px;font-weight:700;color:var(--text-muted)}
.ad-title{font-size:13px;font-weight:900;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-sub{font-size:11px;font-weight:700;color:var(--text-secondary);margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ad-cta-btn{background:#1a73e8;color:#fff;border:none;border-radius:999px;padding:7px 13px;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;white-space:nowrap;flex-shrink:0}
.section-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.section-head h3{font-size:15px;font-weight:900}
.see-all{display:flex;align-items:center;gap:2px;font-size:12px;font-weight:800;color:#19a7ff;cursor:pointer}
.see-all .mi{font-size:15px;color:#19a7ff}
.how-to-card{background:linear-gradient(135deg,var(--howto-bg-1),var(--howto-bg-2));border-radius:20px;padding:14px 14px 12px;margin-bottom:16px;border:1.5px solid var(--howto-border)}
.how-to-header{display:flex;align-items:center;gap:8px;margin-bottom:10px}
.ht-icon{width:32px;height:32px;border-radius:10px;background:var(--bg);display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.04)}
.ht-title{font-size:14px;font-weight:900}
.ht-title small{display:block;font-size:10.5px;font-weight:700;color:var(--text-muted);margin-top:1px}
.how-to-steps{display:flex;flex-direction:column;gap:7px}
.ht-step{display:flex;align-items:center;gap:9px;background:var(--step-bg);border-radius:12px;padding:7px 10px}
.ht-step-num{width:22px;height:22px;border-radius:50%;background:#d62976;color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;flex-shrink:0}
.ht-step-text{font-size:12px;font-weight:800;line-height:1.25}
.ht-step-text span{font-weight:600;color:var(--text-secondary);font-size:11px}
.page{display:none;flex-direction:column;flex:1;overflow-y:auto;scrollbar-width:none}
.page::-webkit-scrollbar{display:none}.page.active{display:flex}
.downloads-page-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
.downloads-page-head h2{font-size:20px;font-weight:900}
.downloads-count{background:#eef8ff;color:#19a7ff;padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:900}
body.dark .downloads-count{background:#172b3e;color:#7cc4ff}
.media-types-row{display:grid;grid-template-columns:repeat(5,1fr);gap:6px;margin-bottom:14px}
.media-pill{background:var(--surface);border-radius:14px;padding:8px 2px 7px;text-align:center;cursor:pointer;border:1.5px solid transparent;transition:all .15s;display:flex;flex-direction:column;align-items:center;gap:3px}
.media-pill:active{transform:scale(.94)}
.media-pill.active{background:#eef8ff;border-color:#19a7ff}
body.dark .media-pill.active{background:#172b3e}
.mp-icon{font-size:20px}
.media-pill:nth-child(1) .mp-icon{color:#1aa7ff}.media-pill:nth-child(2) .mp-icon{color:#d62976}.media-pill:nth-child(3) .mp-icon{color:#962fbf}.media-pill:nth-child(4) .mp-icon{color:#f59e0b}.media-pill:nth-child(5) .mp-icon{color:#16a34a}
.mp-label{font-size:9px;font-weight:800;color:var(--text-secondary);white-space:nowrap}
.media-pill.active .mp-label{color:#19a7ff}
.downloaded-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:11px;margin-bottom:14px}
.dl-reel-card{border-radius:20px;overflow:hidden;background:var(--surface);cursor:pointer;transition:transform .15s;position:relative;display:flex;flex-direction:column}
.dl-reel-card:active{transform:scale(.97)}
.dl-reel-thumb{width:100%;aspect-ratio:16/10;background:linear-gradient(145deg,var(--thumb-bg-1),var(--thumb-bg-2));display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
.dl-reel-thumb>.mi{font-size:34px;color:#d62976;opacity:.85}
.dl-reel-thumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.dl-reel-duration{position:absolute;bottom:6px;right:6px;background:rgba(15,23,42,.75);color:#fff;font-size:9.5px;font-weight:800;padding:2px 6px;border-radius:6px;display:flex;align-items:center;gap:2px}
.dl-reel-duration .mi{font-size:11px;color:#fff;opacity:1}
.dl-reel-saved-badge{position:absolute;top:6px;left:6px;z-index:1;background:rgba(255,255,255,.9);border-radius:999px;padding:3px 7px;display:flex;align-items:center;gap:2px;font-size:9px;font-weight:900;color:#16a34a}
.dl-reel-saved-badge .mi{font-size:12px;color:#16a34a;opacity:1}
body.dark .dl-reel-saved-badge{background:rgba(30,41,59,.9);color:#4ade80}
body.dark .dl-reel-saved-badge .mi{color:#4ade80}
.dl-reel-body{padding:10px 11px 11px}
.dl-reel-title{font-size:13px;font-weight:900;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.dl-reel-meta{display:flex;align-items:center;gap:5px;margin-top:4px;font-size:10.5px;font-weight:700;color:var(--text-muted)}
.dl-reel-meta .mi{font-size:13px;color:var(--text-muted)}
.dot{width:3px;height:3px;background:var(--text-muted);border-radius:50%}
.bottom-nav{margin-top:auto;display:flex;align-items:center;justify-content:space-around;padding:9px 6px 6px;background:var(--bottom-nav-bg);border-top:1.5px solid var(--card-border);position:sticky;bottom:0}
.nav-item{display:flex;flex-direction:column;align-items:center;gap:2px;font-size:10px;font-weight:800;color:var(--text-muted);cursor:pointer;padding:4px 12px;border-radius:12px;transition:all .15s;border:none;background:transparent;font-family:inherit}
.nav-item .mi{font-size:21px;color:inherit}
.nav-item.active{color:#19a7ff;background:#eef8ff}
body.dark .nav-item.active{background:#172b3e}
.nav-item.active .mi{color:#19a7ff;font-variation-settings:'FILL' 1,'wght' 600,'GRAD' 0,'opsz' 24}
.home-bar{width:112px;height:4px;background:var(--home-bar);border-radius:4px;margin:6px auto 8px;flex-shrink:0;opacity:.9}
.toast{position:fixed;bottom:68px;left:50%;transform:translateX(-50%) translateY(16px);background:#1e293b;color:#fff;padding:9px 20px;border-radius:999px;font-size:13px;font-weight:800;opacity:0;pointer-events:none;transition:all .22s;z-index:99;white-space:nowrap;display:flex;align-items:center;gap:6px;box-shadow:0 6px 18px rgba(0,0,0,.2)}
body.dark .toast{background:#f8fafc;color:#0f172a}
.toast .mi{font-size:17px}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.placeholder-page{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;padding:40px 0;color:var(--text-muted);text-align:center}
.placeholder-page .mi{font-size:52px;opacity:.4}
.placeholder-page h4{font-size:16px;font-weight:900;color:var(--text-primary)}
.placeholder-page p{font-size:12.5px;font-weight:700;max-width:220px}
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute">
  <defs>
    <linearGradient id="dlGrad" x1="0%" y1="100%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#ff7a00"/><stop offset="50%" stop-color="#ff0844"/><stop offset="100%" stop-color="#e100ff"/>
    </linearGradient>
    <symbol id="reels-dl-icon" viewBox="0 0 24 24">
      <rect x="2.5" y="2.5" width="19" height="19" rx="5.5" fill="none" stroke="url(#dlGrad)" stroke-width="2.2"/>
      <path d="M12 7.2V15M12 15L8.5 11.6M12 15L15.5 11.6" fill="none" stroke="url(#dlGrad)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M8 17.2H16" fill="none" stroke="url(#dlGrad)" stroke-width="2.4" stroke-linecap="round"/>
    </symbol>
  </defs>
</svg>

<div class="app-shell">

  <div class="top-bar">
    <div class="app-brand" id="appBrandBtn">
      <svg class="dl-svg lg"><use href="#reels-dl-icon"></use></svg>
      <div class="brand-text">
        <div class="hi">Good morning!</div>
        <div class="name">Reels Saver</div>
      </div>
    </div>
    <div class="top-actions">
      <button class="icon-circle-btn" id="themeBtn" aria-label="Toggle theme"><span class="mi" id="themeIcon">light_mode</span></button>
      <button class="icon-circle-btn" id="shareBtn" aria-label="Share"><span class="mi">share</span></button>
    </div>
  </div>

  <!-- HOME -->
  <div class="page active" id="page-home">

    <div class="search-download-row">
      <div class="search-box">
        <span class="mi search-icon">search</span>
        <input type="text" id="searchInput" placeholder="Paste Reel link or search..." />
      </div>
      <button class="download-btn" id="downloadBtn"><span class="mi">download</span><span>Download</span></button>
    </div>

    <div class="preview-card" id="previewCard">
      <div class="preview-head">
        <div class="preview-head-left"><span class="mi fill">visibility</span> Preview</div>
        <button class="preview-close" id="previewCloseBtn" aria-label="Close preview"><span class="mi">close</span></button>
      </div>

      <div class="preview-thumb">
        <span class="mi fill">movie</span>
        <img id="previewImg" referrerpolicy="no-referrer" alt="" style="display:none">
        <div class="preview-play-overlay"><div class="preview-play-btn"><span class="mi fill">play_arrow</span></div></div>
        <span class="preview-duration" id="previewType">VIDEO</span>
      </div>

      <div class="preview-title" id="previewTitle">Instagram Reel</div>
      <div class="preview-meta"><span class="mi">tag</span> <span id="previewCode"></span></div>

      <div class="preview-quality-row">
        <button class="q-chip active" data-quality="video">Video MP4</button>
        <button class="q-chip" data-quality="audio">Audio MP3</button>
      </div>

      <button class="preview-download-btn" id="previewDownloadBtn"><span class="mi">download</span> Download Now</button>
    </div>

    <div class="ad-banner-card" id="adBanner">
      <div class="ad-thumb"><span class="mi fill">rocket_launch</span></div>
      <div class="ad-content">
        <div class="ad-top-line"><span class="ad-label">Ad</span><span class="ad-sponsor">Google AdMob</span></div>
        <div class="ad-title">Boost your reels reach</div>
        <div class="ad-sub">Promote videos &amp; grow followers fast</div>
      </div>
      <button class="ad-cta-btn" id="adCtaBtn">Install</button>
    </div>

    <div class="how-to-card" id="howToCard">
      <div class="how-to-header">
        <div class="ht-icon"><svg class="dl-svg sm"><use href="#reels-dl-icon"></use></svg></div>
        <div class="ht-title">How to Download<small>Instagram Reel – 3 easy steps</small></div>
      </div>
      <div class="how-to-steps">
        <div class="ht-step"><div class="ht-step-num">1</div><div class="ht-step-text">Copy link <span>from Instagram</span></div></div>
        <div class="ht-step"><div class="ht-step-num">2</div><div class="ht-step-text">Paste in search bar <span>above</span></div></div>
        <div class="ht-step"><div class="ht-step-num">3</div><div class="ht-step-text">Tap Download <span>&amp; save to phone</span></div></div>
      </div>
    </div>

    <div class="section-head">
      <h3>Quick Tips</h3>
      <span class="see-all" id="tipsBtn">More <span class="mi">arrow_forward</span></span>
    </div>

    <div class="how-to-card" style="background:linear-gradient(135deg,#eef8ff,#e0f2fe);border-color:#dbeafe">
      <div class="how-to-header" style="margin-bottom:6px">
        <div class="ht-icon" style="background:#fff"><span class="mi fill" style="font-size:18px;color:#19a7ff">lightbulb</span></div>
        <div class="ht-title" style="color:#1e293b">Pro tip<small>All downloads are saved in the Downloads tab</small></div>
      </div>
    </div>
  </div>

  <!-- DOWNLOADS -->
  <div class="page" id="page-downloads">
    <div class="downloads-page-head">
      <h2>Downloads</h2>
      <span class="downloads-count" id="downloadsCount">0 items</span>
    </div>

    <div class="media-types-row" id="mediaTypesRow">
      <div class="media-pill active" data-type="all"><span class="mi fill mp-icon">videocam</span><span class="mp-label">All</span></div>
      <div class="media-pill" data-type="reels"><span class="mi fill mp-icon">movie</span><span class="mp-label">Reels</span></div>
      <div class="media-pill" data-type="igtv"><span class="mi fill mp-icon">tv</span><span class="mp-label">IGTV</span></div>
      <div class="media-pill" data-type="carousel"><span class="mi fill mp-icon">collections</span><span class="mp-label">Carousel</span></div>
      <div class="media-pill" data-type="audio"><span class="mi fill mp-icon">audiotrack</span><span class="mp-label">Audio</span></div>
    </div>

    <div class="downloaded-grid" id="downloadedGrid"></div>
  </div>

  <!-- ABCD -->
  <div class="page" id="page-alphabet">
    <div class="placeholder-page"><span class="mi">abc</span><h4>ABCD</h4><p>Learn alphabet section coming soon.</p></div>
  </div>

  <!-- PETS -->
  <div class="page" id="page-profile">
    <div class="placeholder-page"><span class="mi">pets</span><h4>Pets</h4><p>Your animal pets section coming soon.</p></div>
  </div>

  <div class="bottom-nav">
    <button class="nav-item active" data-tab="home"><span class="mi">home</span><span>Home</span></button>
    <button class="nav-item" data-tab="downloads"><span class="mi">download</span><span>Downloads</span></button>
    <button class="nav-item" data-tab="alphabet"><span class="mi">abc</span><span>ABCD</span></button>
    <button class="nav-item" data-tab="profile"><span class="mi">pets</span><span>Pets</span></button>
  </div>
  <div class="home-bar"></div>
</div>

<div class="toast" id="toast"></div>

<script>
/* ============ HELPERS ============ */
const $ = id => document.getElementById(id);
const toast = $('toast');
let toastTimer;
function showToast(msg, icon) {
  toast.innerHTML = (icon ? `<span class="mi">${icon}</span>` : '') + msg;
  toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('show'), 1800);
}

/* ============ THEME / SHARE / BRAND ============ */
$('themeBtn').addEventListener('click', () => {
  document.body.classList.toggle('dark');
  const d = document.body.classList.contains('dark');
  $('themeIcon').textContent = d ? 'dark_mode' : 'light_mode';
  showToast(d ? 'Dark mode on' : 'Light mode on', d ? 'dark_mode' : 'light_mode');
});
$('shareBtn').addEventListener('click', async () => {
  if (navigator.share) {
    try { await navigator.share({ title: 'Reels Saver', url: location.href }); } catch (e) {}
  } else showToast('Share Reels Saver with friends!', 'share');
});
$('appBrandBtn').addEventListener('click', () => showToast('Reels Saver – your reel downloader!', 'download'));

/* ============ FETCH + PREVIEW ============ */
const searchInput = $('searchInput');
const downloadBtn = $('downloadBtn');
const previewCard = $('previewCard');
const previewImg = $('previewImg');
let currentItems = [];
let currentCode = '';

downloadBtn.addEventListener('click', async () => {
  const link = searchInput.value.trim();
  if (!link) { showToast('Please paste a link first', 'link'); searchInput.focus(); return; }
  if (!/instagram\.com\/(reel|reels|p|tv)\//i.test(link)) { showToast('Invalid Instagram link', 'error'); return; }

  downloadBtn.classList.add('loading');
  showToast('Fetching reel...', 'hourglass_top');

  try {
    const res = await fetch(`?action=extract&url=${encodeURIComponent(link)}`);
    const data = await res.json();
    if (!data.ok || !data.items || !data.items.length) throw new Error(data.error || data.message || 'Not found');

    currentItems = data.items;
    currentCode = (data.meta && data.meta.code) || '';
    const first = currentItems[0];

    if (first.thumb) { previewImg.src = first.thumb; previewImg.style.display = 'block'; }
    else previewImg.style.display = 'none';

    $('previewTitle').textContent = currentItems.length > 1
      ? `Carousel (${currentItems.length} items)`
      : 'Instagram ' + (first.type === 'image' ? 'Photo' : 'Reel');
    $('previewCode').textContent = currentCode;
    $('previewType').textContent = (first.type || 'video').toUpperCase();

    previewCard.classList.add('show');
    showToast('Preview ready', 'visibility');
    setTimeout(() => previewCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 100);
  } catch (err) {
    showToast(err.message || 'Could not fetch this reel', 'error');
  } finally {
    downloadBtn.classList.remove('loading');
  }
});

$('previewCloseBtn').addEventListener('click', () => previewCard.classList.remove('show'));

document.querySelectorAll('.q-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    document.querySelectorAll('.q-chip').forEach(c => c.classList.remove('active'));
    chip.classList.add('active');
  });
});

function triggerDownload(url) {
  const a = document.createElement('a');
  a.href = url;
  a.download = '';
  document.body.appendChild(a);
  a.click();
  a.remove();
}

$('previewDownloadBtn').addEventListener('click', () => {
  if (!currentItems.length) return;
  const mode = document.querySelector('.q-chip.active').dataset.quality;
  const urls = currentItems.map(it => mode === 'audio' ? it.audio_url : it.download_url).filter(Boolean);
  if (!urls.length) { showToast('Not available', 'error'); return; }

  showToast('Downloading...', 'download');
  urls.forEach((u, i) => setTimeout(() => triggerDownload(u), i * 700));

  addDownloadedCard({
    title: $('previewTitle').textContent,
    thumb: currentItems[0].thumb,
    type: mode === 'audio' ? 'audio' : (currentItems.length > 1 ? 'carousel' : 'reels'),
    label: mode === 'audio' ? 'MP3' : 'MP4'
  });
  setTimeout(() => { showToast('Saved to Downloads!', 'check_circle'); previewCard.classList.remove('show'); }, 900);
});

/* ============ ADS / TIPS ============ */
$('adBanner').addEventListener('click', () => showToast('Ad clicked – opening store...', 'open_in_new'));
$('adCtaBtn').addEventListener('click', e => { e.stopPropagation(); showToast('Ad clicked – opening store...', 'open_in_new'); });
$('howToCard').addEventListener('click', () => showToast('Copy a link, paste above & tap Download!', 'download_for_offline'));
$('tipsBtn').addEventListener('click', () => showToast('All downloads appear in the Downloads tab', 'lightbulb'));

/* ============ PAGE SWITCHING ============ */
const pages = { home: $('page-home'), downloads: $('page-downloads'), alphabet: $('page-alphabet'), profile: $('page-profile') };
const tabLabels = { home: ['You are on Home', 'home'], downloads: ['All your downloads', 'download'], alphabet: ['Learn ABCD', 'abc'], profile: ['My Pets', 'pets'] };
document.querySelectorAll('.nav-item').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.nav-item').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const tab = btn.dataset.tab;
    Object.values(pages).forEach(p => p.classList.remove('active'));
    pages[tab].classList.add('active');
    showToast(tabLabels[tab][0], tabLabels[tab][1]);
  });
});

/* ============ DOWNLOADS LIST (saved in localStorage) ============ */
const grid = $('downloadedGrid');
const downloadsCount = $('downloadsCount');
let activeFilter = 'all';
let history = [];
try { history = JSON.parse(localStorage.getItem('rs_downloads') || '[]'); } catch (e) {}

function esc(s) { return String(s || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

function renderDownloads() {
  const list = history.filter(h => activeFilter === 'all' || h.type === activeFilter);
  downloadsCount.textContent = `${list.length} item${list.length === 1 ? '' : 's'}`;
  if (!list.length) {
    grid.innerHTML = '<div class="placeholder-page" style="grid-column:1/-1"><span class="mi">download</span><h4>No downloads yet</h4><p>Paste a reel link on Home to save your first one.</p></div>';
    return;
  }
  grid.innerHTML = list.map(h => `
    <div class="dl-reel-card" data-title="${esc(h.title)}">
      <div class="dl-reel-thumb">
        <span class="dl-reel-saved-badge"><span class="mi fill">check_circle</span> Saved</span>
        <span class="mi fill">movie</span>
        ${h.thumb ? `<img src="${esc(h.thumb)}" referrerpolicy="no-referrer" alt="" onerror="this.remove()">` : ''}
      </div>
      <div class="dl-reel-body">
        <div class="dl-reel-title">${esc(h.title)}</div>
        <div class="dl-reel-meta"><span class="mi">hd</span> ${esc(h.label)}<span class="dot"></span><span>${esc(h.when)}</span></div>
      </div>
    </div>`).join('');
}

function addDownloadedCard(item) {
  item.when = new Date().toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
  history.unshift(item);
  history = history.slice(0, 30);
  // Instagram thumb links expire, so only the list is stored, not the image bytes
  try { localStorage.setItem('rs_downloads', JSON.stringify(history)); } catch (e) {}
  renderDownloads();
}

document.querySelectorAll('.media-pill').forEach(pill => {
  pill.addEventListener('click', () => {
    document.querySelectorAll('.media-pill').forEach(p => p.classList.remove('active'));
    pill.classList.add('active');
    activeFilter = pill.dataset.type;
    renderDownloads();
  });
});

grid.addEventListener('click', e => {
  const card = e.target.closest('.dl-reel-card');
  if (card) showToast(`Saved: ${card.dataset.title}`, 'check_circle');
});

renderDownloads();
</script>
</body>
</html>
