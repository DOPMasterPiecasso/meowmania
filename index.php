<?php
$config = include 'config.php';

// Include database config
require_once 'assets/config/db.php';

// Function untuk load like count dari database
function getLikeCountForCaption($conn, $caption) {
    // Check if database is available
    if (!DB_AVAILABLE || !$conn) {
        return 0;
    }
    
    try {
        $stmt = $conn->prepare("SELECT l.jumlah_like FROM likes l 
                              JOIN meme m ON l.meme_id = m.id 
                              WHERE m.nama_meme = ?");
        
        if (!$stmt) {
            error_log('Prepare failed: ' . $conn->error);
            return 0;
        }
        
        $stmt->bind_param("s", $caption);
        $stmt->execute();
        $result = $stmt->get_result();
        $likes = $result->fetch_assoc();
        $stmt->close();
        
        return $likes ? intval($likes['jumlah_like']) : 0;
    } catch (Exception $e) {
        error_log('Error loading like count: ' . $e->getMessage());
        return 0;
    }
}

// Cached working URLs as fallback
$cachedUrls = [
    'https://images.unsplash.com/photo-1574158622682-e40e69881006?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1519052537078-e6302a4968d4?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1487180144351-b8472da7d491?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1513245543132-31f0213cf53d?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1526336024174-c27dd8f75f67?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1573865526014-f3550beaae6e?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1514888286974-6c03bf1a9b0b?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1518199881557-38a53253a21a?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1604368814838-8daa2fb7a3c0?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1566208537779-db9ac7e9f03b?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1599483874670-7ff45ef96eaa?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1604687556226-f3c9b62cf55b?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1608635775456-e5b5f6e5f4d5?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1534361317981-a9c1564a4a53?w=500&h=500&fit=crop',
    'https://images.unsplash.com/photo-1522022783477-aac9e8bc4e67?w=500&h=500&fit=crop',
];

// Default: start with cached URLs
$memes = [];
foreach ($cachedUrls as $index => $url) {
    $memes[] = [
        'id' => $index + 1,
        'url' => $url,
        'likes' => 0
    ];
}

// Try to fetch fresh cats from API
try {
    $apiKey = 'live_vqXr6BimsjUIk4DRwqifcs571pT3qVn1dU1AiJUXZ8UtU1G1TdWvB86ZnXeglW9d';
    $apiUrl = 'https://api.thecatapi.com/v1/images/search?limit=15&mime_types=jpg,png&api_key=' . urlencode($apiKey);
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 8,
            'method' => 'GET',
            'header' => "Content-Type: application/json\r\n"
        ]
    ]);
    
    $apiResponse = @file_get_contents($apiUrl, false, $context);
    
    if ($apiResponse && !empty($apiResponse)) {
        $cats = @json_decode($apiResponse, true);
        if (is_array($cats) && count($cats) > 0) {
            $apiMemes = [];
            foreach ($cats as $index => $cat) {
                if (isset($cat['url']) && !empty($cat['url'])) {
                    $apiMemes[] = [
                        'id' => $index + 1,
                        'url' => $cat['url'],
                        'likes' => 0
                    ];
                }
            }
            
            // Only use API memes if we got a good response
            if (count($apiMemes) > 5) {
                $memes = array_slice($apiMemes, 0, 15);
            }
        }
    }
} catch (Exception $e) {
    // Silently fail - keep using cached URLs
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1">
    <title><?= htmlspecialchars($config['site_name']) ?></title>
    
    <!-- Meta Tags untuk Sharing -->
    <meta name="description" content="<?= htmlspecialchars($config['tagline']) ?>">
    <meta name="keywords" content="meme kucing, cat memes, generator meme, viral, share">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($config['site_name']) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($config['tagline']) ?>">
    <meta property="og:url" content="<?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] ?>">
    <meta property="og:image" content="<?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] ?>/favicon.png">
    <meta property="og:image:alt" content="Meow Mania - Meme Generator Kucing">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($config['site_name']) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($config['tagline']) ?>">
    <meta name="twitter:image" content="<?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] ?>/favicon.png">
    
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <!-- assets/js/script.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</head>
<body class="">
    <!-- Background Cat Icons -->
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden opacity-[0.07]">
        <?php for($i = 0; $i < 15; $i++): 
            $width = rand(30, 90);
            $height = rand(30, 90);
            $top = rand(0, 100);
            $left = rand(0, 100);
            $rotate = rand(0, 360);
        ?>
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cat absolute text-foreground" style="width: <?= $width ?>px; height: <?= $height ?>px; top: <?= $top ?>%; left: <?= $left ?>%; transform: rotate(<?= $rotate ?>deg);">
            <path d="M12 5c.67 0 1.35.09 2 .26 1.78-2 5.03-2.84 6.42-2.26 1.4.58-.42 7-.42 7 .57 1.07 1 2.24 1 3.44C21 17.9 16.97 21 12 21s-9-3-9-7.56c0-1.25.5-2.4 1-3.44 0 0-1.89-6.42-.5-7 1.39-.58 4.72.23 6.5 2.23A9.04 9.04 0 0 1 12 5Z"></path>
            <path d="M8 14v.5"></path>
            <path d="M16 14v.5"></path>
            <path d="M11.25 16.25h1.5L12 17l-.75-.75Z"></path>
        </svg>
        <?php endfor; ?>
    </div>

    <!-- Navigation -->
    <nav class="relative z-10 w-full p-4 md:p-6 flex justify-between items-center max-w-7xl mx-auto">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-white rounded-full border-4 border-foreground flex items-center justify-center comic-shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cat w-7 h-7 text-foreground">
                    <path d="M12 5c.67 0 1.35.09 2 .26 1.78-2 5.03-2.84 6.42-2.26 1.4.58-.42 7-.42 7 .57 1.07 1 2.24 1 3.44C21 17.9 16.97 21 12 21s-9-3-9-7.56c0-1.25.5-2.4 1-3.44 0 0-1.89-6.42-.5-7 1.39-.58 4.72.23 6.5 2.23A9.04 9.04 0 0 1 12 5Z"></path>
                    <path d="M8 14v.5"></path>
                    <path d="M16 14v.5"></path>
                    <path d="M11.25 16.25h1.5L12 17l-.75-.75Z"></path>
                </svg>
            </div>
            <span class="font-display font-black text-2xl md:text-3xl tracking-widest uppercase text-foreground drop-shadow-md">Meow Mania</span>
        </div>
        <button class="items-center justify-center rounded-full font-display font-bold transition-all border-4 border-foreground active:shadow-none disabled:opacity-50 disabled:pointer-events-none bg-white text-foreground comic-shadow hover:comic-shadow-hover px-6 py-3 text-lg hidden sm:flex" onclick="window.open('https://saweria.co/dopagency','_blank')">
            Support Us 
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-coffee ml-2 w-5 h-5">
                <path d="M10 2v2"></path>
                <path d="M14 2v2"></path>
                <path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"></path>
                <path d="M6 2v2"></path>
            </svg>
        </button>
    </nav>

    <!-- Main Content -->
    <main class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Hero Section -->
        <section class="py-12 md:py-24 flex flex-col lg:flex-row items-center gap-12 lg:gap-20">
            <div class="flex-1 text-center lg:text-left space-y-8">
                <h1 class="text-6xl md:text-8xl lg:text-8xl font-display font-black uppercase leading-[1] text-white drop-shadow-[5px_5px_0px_#1e1e1e]" style="-webkit-text-stroke: 3px rgb(30, 30, 30);">
                    MEOW-MEOW MANIA!
                </h1>
                <div class="bg-card p-6 md:p-8 rounded-3xl border-4 border-foreground comic-shadow-sm inline-block">
                    <p class="text-xl md:text-2xl font-bold text-foreground leading-relaxed">
                        <?= htmlspecialchars($config['tagline']) ?>
                    </p>
                </div>
                <div class="pt-4">
                    <button class="inline-flex items-center justify-center rounded-full font-display font-bold transition-all border-4 border-foreground active:shadow-none disabled:opacity-50 disabled:pointer-events-none bg-foreground text-background comic-shadow hover:comic-shadow-hover text-xl px-10 py-5" onclick="document.getElementById('gallery')?.scrollIntoView({behavior:'smooth'})">
                        Lihat Koleksi Sekarang 
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-down ml-3 w-6 h-6">
                            <path d="M12 5v14"></path>
                            <path d="m19 12-7 7-7-7"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="flex-1 relative w-full max-w-lg lg:max-w-none">
                <div class="relative z-10">
                    <img src="/assets/images/logo.png" alt="Meme Kucing Hero" class="w-full rounded-3xl border-8 border-foreground comic-shadow bg-white object-cover transform rotate-2">
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="py-20">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php foreach($config['features'] as $feature): ?>
                <div class="bg-card border-4 border-foreground rounded-3xl p-8 comic-shadow flex flex-col items-center text-center space-y-4">
                    <div class="w-20 h-20 bg-secondary rounded-full border-4 border-foreground flex items-center justify-center comic-shadow-sm">
                        <?php if($feature['icon'] === 'sparkles'): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles w-10 h-10 text-foreground">
                            <path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"></path>
                            <path d="M20 3v4"></path>
                            <path d="M22 5h-4"></path>
                            <path d="M4 17v2"></path>
                            <path d="M5 18H3"></path>
                        </svg>
                        <?php elseif($feature['icon'] === 'smile'): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-smile w-10 h-10 text-foreground">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                            <line x1="9" x2="9.01" y1="9" y2="9"></line>
                            <line x1="15" x2="15.01" y1="9" y2="9"></line>
                        </svg>
                        <?php else: ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cloud-download w-10 h-10 text-foreground">
                            <path d="M12 13v8l-4-4"></path>
                            <path d="m12 21 4-4"></path>
                            <path d="M4.393 15.269A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.436 8.284"></path>
                        </svg>
                        <?php endif; ?>
                    </div>
                    <h3 class="text-2xl font-display font-black uppercase tracking-wide"><?= htmlspecialchars($feature['title']) ?></h3>
                    <p class="font-body font-bold text-muted-foreground text-lg"><?= htmlspecialchars($feature['desc']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Steps Section -->
        <section class="py-16">
            <div class="bg-foreground text-background rounded-3xl border-4 border-foreground p-10 md:p-16 comic-shadow flex flex-col items-center">
                <h2 class="text-4xl md:text-5xl font-display font-black uppercase mb-12 text-center text-white">Cara Nikmati</h2>
                <div class="flex flex-col md:flex-row justify-center items-center gap-12 w-full">
                    <?php foreach($config['steps'] as $index => $step): ?>
                    <div class="flex flex-col items-center text-center space-y-4 max-w-xs">
                        <div class="w-16 h-16 bg-white border-4 border-foreground rounded-full comic-shadow flex items-center justify-center">
                            <span class="font-display font-black text-3xl"><?= $step['num'] ?></span>
                        </div>
                        <p class="font-display font-bold text-xl"><?= htmlspecialchars($step['text']) ?></p>
                    </div>
                    <?php if($index < count($config['steps']) - 1): ?>
                    <div class="hidden md:block w-16 h-2 bg-white rounded-full opacity-20"></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Gallery Section -->
        <section id="gallery" class="py-24">
            <div class="text-center mb-16">
                <h2 class="text-6xl md:text-7xl font-display font-black uppercase text-white drop-shadow-[4px_4px_0px_#1e1e1e]" style="-webkit-text-stroke: 2px rgb(30, 30, 30);">Koleksi Meme</h2>
                <p class="text-2xl font-bold mt-6 bg-white/70 backdrop-blur inline-block px-8 py-3 rounded-full border-4 border-foreground comic-shadow-sm">Pilih meme yang mewakili perasaanmu hari ini! 🐾</p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 md:gap-10">
                <?php foreach($memes as $meme): 
                    $caption = $config['meme_captions'][array_rand($config['meme_captions'])];
                    $likeCount = getLikeCountForCaption($conn, $caption);
                ?>
                
                <div class="bg-card rounded-3xl border-4 border-foreground comic-shadow overflow-hidden flex flex-col" data-caption="<?= htmlspecialchars($caption) ?>">
                    <div class="relative w-full aspect-square bg-gray-200 flex flex-col items-center justify-center overflow-hidden group">
                        <!-- Loading placeholder -->
                        <div class="absolute inset-0 bg-gradient-to-br from-gray-300 to-gray-400 animate-pulse"></div>
                        
                        <!-- Loading spinner -->
                        <div class="loading-spinner">
                            <div class="meow-mania-loading">
                                Meow Mania
                                <span class="loading-dots">
                                    <span class="loading-dot"></span>
                                    <span class="loading-dot"></span>
                                    <span class="loading-dot"></span>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Image -->
                        <img src="<?= htmlspecialchars($meme['url']) ?>" alt="Kucing Lucu - <?= htmlspecialchars($caption) ?>" loading="lazy" class="w-full h-full object-cover absolute inset-0 group-hover:scale-105 transition-transform duration-300" onerror="this.style.display='none'">
                        
               
                        <!-- Caption overlay -->
                        <div class="absolute inset-x-0 bottom-[10%] px-4 flex justify-center text-center z-10">
                            <h3 class="text-3xl sm:text-4xl font-display font-black text-white uppercase tracking-wider leading-[1.1] transform -rotate-2" style="-webkit-text-stroke: 2px black; text-shadow: rgb(0, 0, 0) 3px 3px 0px, rgb(0, 0, 0) -1px -1px 0px, rgb(0, 0, 0) 1px -1px 0px, rgb(0, 0, 0) -1px 1px 0px;">
                                <?= htmlspecialchars($caption) ?>
                            </h3>
                        </div>
                    </div>
                    <div class="p-4 sm:p-5 flex items-center justify-between bg-white border-t-4 border-foreground z-10">
                        <div class="flex gap-3 items-center">
                            <button class="like-btn p-3 rounded-full bg-pink-100 text-pink-600 border-4 border-foreground hover:bg-pink-200 transition-colors comic-shadow-sm active:translate-y-1 active:translate-x-1 active:shadow-none disabled:opacity-50" aria-label="Suka meme ini" data-caption="<?= htmlspecialchars($caption) ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-heart w-6 h-6">
                                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                                </svg>
                            </button>
                            <span class="font-display font-black text-2xl text-foreground like-count"><?= $likeCount ?></span>
                        </div>
                        <div class="flex gap-3">
                            <button class="share-btn p-3 rounded-full bg-orange-100 text-orange-600 border-4 border-foreground hover:bg-orange-200 transition-colors comic-shadow-sm active:translate-y-1 active:translate-x-1 active:shadow-none" aria-label="Share ke teman" onclick="shareToFriend(event)">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-share-2 w-6 h-6">
                                    <circle cx="18" cy="5" r="3"></circle>
                                    <circle cx="6" cy="12" r="3"></circle>
                                    <circle cx="18" cy="19" r="3"></circle>
                                    <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                                    <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                                </svg>
                            </button>
                            <button class="refresh-btn p-3 rounded-full bg-blue-100 text-blue-600 border-4 border-foreground hover:bg-blue-200 transition-colors comic-shadow-sm active:translate-y-1 active:translate-x-1 active:shadow-none" aria-label="Generate gambar baru" onclick="refreshCardImage(this)">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-refresh-cw w-6 h-6">
                                    <path d="M23 4v6h-6"></path>
                                    <path d="M1 20v-6h6"></path>
                                    <path d="M3.51 9a9 9 0 0 1 14.85-3.36M20.49 15a9 9 0 0 1-14.85 3.36"></path>
                                </svg>
                            </button>
                            <a href="javascript:void(0)" class="download-btn p-3 rounded-full bg-green-100 text-green-600 border-4 border-foreground hover:bg-green-200 transition-colors comic-shadow-sm active:translate-y-1 active:translate-x-1 active:shadow-none cursor-pointer" aria-label="Download meme dengan text" onclick="downloadMemeAuto(event)">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-download w-6 h-6">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" x2="12" y1="15" y2="3"></line>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Donate Section -->
        <section class="py-24 bg-card border-4 border-foreground rounded-3xl comic-shadow mb-24 px-6 md:px-16 text-center relative overflow-hidden">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-heart absolute -top-10 -left-10 w-48 h-48 text-pink-200 fill-pink-200 opacity-40 transform -rotate-12">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
            </svg>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-coffee absolute -bottom-10 -right-10 w-48 h-48 text-secondary fill-secondary opacity-40 transform rotate-12">
                <path d="M10 2v2"></path>
                <path d="M14 2v2"></path>
                <path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"></path>
                <path d="M6 2v2"></path>
            </svg>
            <div class="relative z-10 max-w-3xl mx-auto space-y-8">
                <h2 class="text-5xl md:text-6xl font-display font-black uppercase">Dukung Kami</h2>
                <p class="text-xl md:text-2xl font-bold text-muted-foreground leading-relaxed">Website ini 100% gratis berkat donasi pecinta kucing seperti Anda! Kirim kopi virtual atau dukungan kecil biar meme baru terus mengalir.</p>
                <div class="pt-6">
                    <button class="inline-flex items-center justify-center rounded-full font-display font-bold transition-all border-4 border-foreground active:shadow-none disabled:opacity-50 disabled:pointer-events-none bg-secondary text-foreground comic-shadow hover:comic-shadow-hover text-xl px-10 py-5" onclick="window.open('https://saweria.co/dopagency')">
                        Kirim Donasi via Saweria <br class="sm:hidden"> (Rp 10rb aja 🐱)
                    </button>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="py-20 border-t-8 border-foreground text-center space-y-10 bg-card relative z-10 px-4">
        <h2 class="text-4xl md:text-5xl font-display font-black uppercase">Siap banjir tawa setiap hari?</h2>
        <div class="flex flex-col sm:flex-row justify-center items-center gap-6">
            <button class="inline-flex items-center justify-center rounded-full font-display font-bold transition-all border-4 border-foreground active:shadow-none disabled:opacity-50 disabled:pointer-events-none bg-foreground text-background comic-shadow hover:comic-shadow-hover px-8 py-4 text-xl" onclick="document.getElementById('gallery')?.scrollIntoView({behavior:'smooth'})">
                Lihat Meme Terbaru
            </button>
            <!-- <button class="inline-flex items-center justify-center rounded-full font-display font-bold transition-all border-4 border-foreground active:shadow-none disabled:opacity-50 disabled:pointer-events-none bg-white text-foreground comic-shadow hover:comic-shadow-hover px-8 py-4 text-xl"  aria-label="Share ke teman" onclick="shareToFriend(event)">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-share2 mr-2">
                    <circle cx="18" cy="5" r="3"></circle>
                    <circle cx="6" cy="12" r="3"></circle>
                    <circle cx="18" cy="19" r="3"></circle>
                    <line x1="8.59" x2="15.42" y1="13.51" y2="17.49"></line>
                    <line x1="15.41" x2="8.59" y1="6.51" y2="10.49"></line>
                </svg>
                Share ke Teman
            </button> -->
            
            <button class="inline-flex items-center justify-center rounded-full font-display font-bold transition-all border-4 border-foreground active:shadow-none disabled:opacity-50 disabled:pointer-events-none bg-secondary text-foreground comic-shadow hover:comic-shadow-hover px-8 py-4 text-xl" onclick="window.open('https://saweria.co/dopagency','_blank')">
                Kirim Donasi
            </button>
        </div>
        <div class="pt-16 pb-8">
            <p class="font-bold text-muted-foreground text-lg">© 2026 Meow-Meow Mania Made by Dopagency.my.id. Dibangun dengan cinta dan banyak bulu kucing.</p>
        </div>
    </footer>

    <!-- Floating Donation Button -->
    <div class="donation-button" title="Dukung kami dengan donasi">
        <a href="https://saweria.co/dopagency" target="_blank" rel="noopener noreferrer">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cat">
                <path d="M12 5c.67 0 1.35.09 2 .26 1.78-2 5.03-2.84 6.42-2.26 1.4.58-.42 7-.42 7 .57 1.07 1 2.24 1 3.44C21 17.9 16.97 21 12 21s-9-3-9-7.56c0-1.25.5-2.4 1-3.44 0 0-1.89-6.42-.5-7 1.39-.58 4.72.23 6.5 2.23A9.04 9.04 0 0 1 12 5Z"></path>
                <path d="M8 14v.5"></path>
                <path d="M16 14v.5"></path>
                <path d="M11.25 16.25h1.5L12 17l-.75-.75Z"></path>
            </svg>
        </a>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>