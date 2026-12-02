<?php
require_once __DIR__ . '/includes/config.php';

$pdo = getDBConnection();
if ($pdo) {
    ensureCoreTables($pdo);
}

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$event = null;

$kojoFallbackEvent = [
    'id' => 0,
    'title' => "Kojoauto Show '26",
    'slug' => 'kojoauto-show-26',
    'event_type' => 'upcoming',
    'badge_text' => 'Tickets Live',
    'event_date_text' => '5th Dec 2026 • 3PM - 2:30AM',
    'event_date' => '2026-12-05',
    'description' => "Krosskhana Motorsport presents Kojoauto Show '26 & Grand Finale Rave powered by Krosskhana x Afrocamp at 1209 Shehu Yar'Adua Way, Mabushi, Abuja. Pre-Ticket Sale ₦10,000. Rave starts by 9PM.",
    'image_url' => 'assets/images/events/kojoauto-show-26.jpg',
    'gradient_theme' => 'from-red-600 to-black',
    'button_text' => 'Get Tickets on Tix.africa',
    'button_link' => 'https://tix.africa/discover/kojoautoshows'
];

if ($pdo) {
    try {
        if (!empty($slug)) {
            $stmt = $pdo->prepare("SELECT * FROM events WHERE slug = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$slug]);
            $event = $stmt->fetch();
        }

        if (!$event && $id > 0) {
            $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$id]);
            $event = $stmt->fetch();
        }

        // Fallback if not found or no params: get the first upcoming or latest event
        if (!$event && (empty($slug) || stripos($slug, 'kojo') === false)) {
            $stmt = $pdo->query("SELECT * FROM events WHERE is_active = 1 ORDER BY event_type ASC, sort_order ASC, id DESC LIMIT 1");
            $event = $stmt ? $stmt->fetch() : null;
        }
    } catch (Throwable $e) {
        error_log('event.php DB error: ' . $e->getMessage());
    }
}

if (!$event && (empty($slug) || stripos($slug, 'kojo') !== false || !$pdo)) {
    $event = $kojoFallbackEvent;
}

if (!$event) {
    header("Location: index.php#events");
    exit;
}

// Prepare display values
$isKojoEvent = (
    stripos($event['title'] ?? '', 'kojo') !== false ||
    stripos($event['slug'] ?? '', 'kojo') !== false ||
    stripos($event['title'] ?? '', 'grand finale') !== false ||
    stripos($event['description'] ?? '', 'kojo') !== false ||
    stripos($event['description'] ?? '', 'rave') !== false ||
    ($event['event_date'] ?? '') === '2026-12-05' ||
    (stripos($event['event_date_text'] ?? '', 'dec') !== false && stripos($event['event_date_text'] ?? '', '2026') !== false)
);
$title = htmlspecialchars($event['title']);
$description = htmlspecialchars($event['description']);
$eventType = $event['event_type'];
$isUpcoming = ($eventType === 'upcoming');
$badgeText = htmlspecialchars($event['badge_text'] ?: ($isUpcoming ? 'Upcoming Event' : 'Past Event'));
$dateText = htmlspecialchars($event['event_date_text'] ?: 'Date TBA');
$imageUrl = !empty($event['image_url']) ? $event['image_url'] : ($isKojoEvent ? 'assets/images/events/kojoauto-show-26.jpg' : 'pictures/1.png');
$buttonLink = trim($event['button_link'] ?? '');
$pointsToParticipate = (
    $buttonLink === '' ||
    stripos($buttonLink, '#participate') !== false ||
    $buttonLink === 'index.php' ||
    $buttonLink === '/'
);
if ($pointsToParticipate && ($isKojoEvent || $isUpcoming)) {
    $buttonLink = 'https://tix.africa/discover/kojoautoshows';
}
$buttonText = htmlspecialchars($event['button_text'] ?: ($isUpcoming ? 'Get Tickets Now' : 'View Highlights'));
$isExternalLink = !empty($buttonLink) && (strpos($buttonLink, 'http://') === 0 || strpos($buttonLink, 'https://') === 0);
$gradient = !empty($event['gradient_theme']) ? $event['gradient_theme'] : 'from-white to-gray-300';
$eventDate = trim((string)($event['event_date'] ?? ''));
if ($isKojoEvent && (empty($eventDate) || $eventDate === '2026-12-05')) {
    $eventDate = '2026-12-05T15:00:00+01:00';
}
$venueText = $isKojoEvent ? "1209 Shehu Yar'Adua Way, Mabushi, Abuja" : 'Abuja, Nigeria';

// Build canonical URL for OpenGraph
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$currentUrl = $protocol . ($_SERVER['HTTP_HOST'] ?? 'krosskhana.org') . ($_SERVER['REQUEST_URI'] ?? '/event.php');
$absoluteImageUrl = (strpos($imageUrl, 'http') === 0) ? $imageUrl : (rtrim(SITE_URL, '/') . '/' . ltrim($imageUrl, '/'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> - Krosskhana Motorsports</title>
    <meta name="description" content="<?php echo substr($description, 0, 160); ?>">

    <!-- OpenGraph / Social Sharing -->
    <meta property="og:type" content="article">
    <meta property="og:title" content="<?php echo $title; ?> - Krosskhana">
    <meta property="og:description" content="<?php echo substr($description, 0, 200); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($absoluteImageUrl); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($currentUrl); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo $title; ?>">
    <meta name="twitter:description" content="<?php echo substr($description, 0, 200); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($absoluteImageUrl); ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/logos/Krosskhana-05.png">
    <link rel="shortcut icon" type="image/png" href="assets/logos/Krosskhana-05.png">
    <link rel="apple-touch-icon" href="assets/logos/Krosskhana-05.png">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        @font-face {
            font-family: 'Orbitron';
            src: url('assets/fonts/Orbitron-VariableFont_wght.ttf') format('truetype');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }
    </style>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        poppins: ['Poppins', 'sans-serif'],
                        orbitron: ['Orbitron', 'monospace'],
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-black text-white font-poppins min-h-screen flex flex-col selection:bg-white selection:text-black">
    <!-- Ambient Background Lighting -->
    <div class="fixed inset-0 pointer-events-none z-0">
        <div class="absolute -top-40 left-1/4 w-96 h-96 bg-white/5 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 -right-40 w-96 h-96 bg-gray-500/5 rounded-full blur-3xl"></div>
    </div>

    <!-- Navigation -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-black/80 backdrop-blur-xl border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="index.php" class="flex items-center space-x-3 group">
                <img src="assets/logos/Krosskhana-05.png" alt="Krosskhana Logo" class="h-10 w-auto group-hover:scale-105 transition-transform duration-300">
                <span class="font-orbitron font-bold tracking-wider text-sm hidden sm:inline-block">KROSSKHANA</span>
            </a>

            <div class="flex items-center space-x-3">
                <a href="index.php#events" class="px-4 py-2 text-xs sm:text-sm font-semibold text-gray-300 hover:text-white rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i>
                    <span>All Events</span>
                </a>
                <?php if ($isUpcoming && !empty($buttonLink)): ?>
                    <a href="<?php echo htmlspecialchars($buttonLink); ?>" <?php echo $isExternalLink ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> class="px-5 py-2 text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-red-600 to-red-700 rounded-lg hover:from-red-500 hover:to-red-600 transition-all shadow-lg flex items-center gap-1.5">
                        <i class="fas fa-ticket-alt"></i>
                        <span>Get Tickets</span>
                    </a>
                <?php else: ?>
                    <a href="index.php#participate" class="px-5 py-2 text-xs sm:text-sm font-bold text-black bg-gradient-to-r from-white to-gray-300 rounded-lg hover:from-gray-100 hover:to-gray-400 transition-all shadow-lg hover:shadow-white/20">
                        Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="relative z-10 flex-1 pt-20">
        <!-- Hero Section with Poster Backdrop -->
        <?php $heroBgUrl = $isKojoEvent ? 'assets/images/events/kojoauto-car-runway-rave.jpg' : $imageUrl; ?>
        <section class="relative min-h-[60vh] flex items-center overflow-hidden border-b border-white/10">
            <!-- Background Image -->
            <div class="absolute inset-0 z-0">
                <img src="<?php echo htmlspecialchars($heroBgUrl); ?>" alt="<?php echo $title; ?>" class="w-full h-full object-cover object-center filter brightness-[0.35] contrast-125 blur-[2px] transform scale-105">
                <div class="absolute inset-0 bg-gradient-to-t from-black via-black/75 to-black/40"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-black/95 via-black/60 to-black/80"></div>
            </div>

            <!-- Hero Details -->
            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 w-full">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                    <div class="lg:col-span-8">
                        <!-- Status & Date Badges -->
                        <div class="flex flex-wrap items-center gap-3 mb-4">
                            <span class="px-3.5 py-1 rounded-full text-xs font-bold tracking-wider uppercase <?php echo $isUpcoming ? 'bg-red-600 text-white' : 'bg-white/20 text-white backdrop-blur-md border border-white/20'; ?>">
                                <?php echo $badgeText; ?>
                            </span>
                            <span class="px-3.5 py-1 rounded-full text-xs font-semibold bg-white/10 backdrop-blur-md text-gray-200 border border-white/10 flex items-center gap-1.5">
                                <i class="fas fa-calendar-alt text-xs"></i>
                                <?php echo $dateText; ?>
                            </span>
                            <span class="px-3.5 py-1 rounded-full text-xs font-semibold bg-white/10 backdrop-blur-md text-gray-200 border border-white/10 flex items-center gap-1.5">
                                <i class="fas fa-map-marker-alt text-xs"></i>
                                <?php echo htmlspecialchars($venueText); ?>
                            </span>
                        </div>

                        <!-- Main Title -->
                        <h1 class="text-4xl sm:text-6xl font-black tracking-tight text-white mb-6 drop-shadow-lg leading-tight font-orbitron">
                            <?php echo $title; ?>
                        </h1>

                        <!-- Lead Description -->
                        <p class="text-lg sm:text-xl text-gray-300 leading-relaxed drop-shadow mb-8 font-light max-w-2xl">
                            <?php echo $description; ?>
                        </p>

                        <!-- CTAs -->
                        <div class="flex flex-wrap items-center gap-4">
                            <?php if (!empty($buttonLink)): ?>
                                <a href="<?php echo htmlspecialchars($buttonLink); ?>" <?php echo $isExternalLink ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> class="px-8 py-3.5 <?php echo $isUpcoming ? 'bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white shadow-[0_10px_30px_rgba(220,38,38,0.35)]' : 'bg-gradient-to-r from-white to-gray-300 text-black hover:shadow-white/20'; ?> font-bold text-sm sm:text-base rounded-xl shadow-xl transform hover:-translate-y-0.5 transition-all inline-flex items-center gap-2">
                                    <?php if ($isUpcoming): ?><i class="fas fa-ticket-alt"></i><?php endif; ?>
                                    <span><?php echo $buttonText; ?></span>
                                    <?php if ($isExternalLink): ?><i class="fas fa-external-link-alt text-xs opacity-80"></i><?php endif; ?>
                                </a>
                            <?php else: ?>
                                <a href="index.php#participate" class="px-8 py-3.5 bg-gradient-to-r from-white to-gray-300 text-black font-bold text-sm sm:text-base rounded-xl shadow-xl hover:shadow-white/20 transform hover:-translate-y-0.5 transition-all">
                                    <?php echo $isUpcoming ? 'Secure Participation' : 'Register for Next Edition'; ?>
                                </a>
                            <?php endif; ?>

                            <a href="#event-mailing-list" class="px-6 py-3.5 bg-white/10 backdrop-blur-md text-white hover:bg-white/20 border border-white/20 font-semibold text-sm sm:text-base rounded-xl transition-all inline-flex items-center gap-2">
                                <i class="fas fa-envelope text-xs"></i>
                                <span>Join Mailing List</span>
                            </a>

                            <a href="corporate-partnership.php" class="px-6 py-3.5 bg-white/5 backdrop-blur-md text-gray-200 hover:bg-white/15 border border-white/15 font-semibold text-sm sm:text-base rounded-xl transition-all">
                                Partner with Event
                            </a>

                            <button onclick="shareEvent()" class="w-12 h-12 rounded-xl bg-white/10 backdrop-blur-md hover:bg-white/20 border border-white/20 text-white flex items-center justify-center transition-colors" title="Share Event">
                                <i class="fas fa-share-alt"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Featured Framed Poster (Desktop) -->
                    <div class="hidden lg:block lg:col-span-4">
                        <button type="button" onclick="openPhotoLightbox('<?php echo htmlspecialchars($heroBgUrl); ?>', '<?php echo addslashes($title); ?>', 'Click outside or press Esc to close')" class="group relative block w-full max-w-[300px] ml-auto rounded-2xl overflow-hidden border border-white/20 shadow-[0_25px_60px_rgba(0,0,0,0.8)] bg-black hover:border-red-500/60 transition-all duration-300">
                            <div class="aspect-[3/4] w-full overflow-hidden">
                                <img src="<?php echo htmlspecialchars($heroBgUrl); ?>" alt="<?php echo $title; ?> Poster" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            </div>
                            <div class="absolute top-3 right-3 w-8 h-8 rounded-full bg-black/70 text-white flex items-center justify-center border border-white/20 opacity-80 group-hover:opacity-100 transition-opacity">
                                <i class="fas fa-expand text-xs"></i>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Countdown Bar (If upcoming date is set) -->
        <?php if ($isUpcoming && !empty($eventDate)): ?>
        <section class="bg-gradient-to-r from-gray-900 via-gray-950 to-gray-900 border-b border-white/10 py-6 px-4">
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white border border-white/20">
                        <i class="fas fa-clock text-lg"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm uppercase tracking-wider text-white">Event Countdown</h4>
                        <p class="text-xs text-gray-400">Time remaining until lights out</p>
                    </div>
                </div>

                <div id="countdown-timer" data-target="<?php echo htmlspecialchars($eventDate); ?>" class="flex items-center gap-4 text-center">
                    <div class="bg-black/60 border border-white/10 px-4 py-2 rounded-xl min-w-[70px]">
                        <span id="cd-days" class="text-2xl font-black text-white font-orbitron">00</span>
                        <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">Days</p>
                    </div>
                    <span class="text-gray-600 font-bold">:</span>
                    <div class="bg-black/60 border border-white/10 px-4 py-2 rounded-xl min-w-[70px]">
                        <span id="cd-hours" class="text-2xl font-black text-white font-orbitron">00</span>
                        <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">Hours</p>
                    </div>
                    <span class="text-gray-600 font-bold">:</span>
                    <div class="bg-black/60 border border-white/10 px-4 py-2 rounded-xl min-w-[70px]">
                        <span id="cd-minutes" class="text-2xl font-black text-white font-orbitron">00</span>
                        <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">Mins</p>
                    </div>
                    <span class="text-gray-600 font-bold">:</span>
                    <div class="bg-black/60 border border-white/10 px-4 py-2 rounded-xl min-w-[70px]">
                        <span id="cd-seconds" class="text-2xl font-black text-white font-orbitron">00</span>
                        <p class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">Secs</p>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Event Explanatory Body -->
        <section class="py-16 sm:py-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
                <!-- Main Narrative -->
                <div class="lg:col-span-2 space-y-12">
                    <!-- About Experience -->
                    <div>
                        <div class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 text-gray-300 border border-white/10 mb-3">
                            The Experience
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-black text-white mb-6 font-orbitron">
                            Pure Adrenaline Meets Automotive Culture
                        </h2>
                        <div class="prose prose-invert max-w-none text-gray-300 space-y-4 leading-relaxed">
                            <p>
                                Krosskhana represents Nigeria's premier sanctioned automotive spectacle, merging precision motorsport performance, avant-garde design, and high-energy urban entertainment.
                            </p>
                            <p>
                                Whether you're competing on the autocross circuit, pushing lateral limits in the drift arena, or joining our exclusive VIP paddock, every element is engineered for maximum immersion, safety, and sensory thrill.
                            </p>
                        </div>
                    </div>

                    <!-- Event Highlights Grid -->
                    <div>
                        <h3 class="text-xl font-bold text-white mb-6 font-orbitron flex items-center gap-2">
                            <i class="fas fa-bolt text-gray-400"></i> Event Attractions & Highlights
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-5 bg-white/5 backdrop-blur-md rounded-2xl border border-white/10 hover:border-white/30 transition-all">
                                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white mb-4">
                                    <i class="fas fa-tachometer-alt"></i>
                                </div>
                                <h4 class="font-bold text-white text-base mb-1">Autocross & Drift Battle</h4>
                                <p class="text-xs text-gray-400 leading-relaxed">Precision time attacks and tandem smoke battles with top-tier national competitors.</p>
                            </div>

                            <div class="p-5 bg-white/5 backdrop-blur-md rounded-2xl border border-white/10 hover:border-white/30 transition-all">
                                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white mb-4">
                                    <i class="fas fa-crown"></i>
                                </div>
                                <h4 class="font-bold text-white text-base mb-1">VIP Paddock & Pit Lane</h4>
                                <p class="text-xs text-gray-400 leading-relaxed">Exclusive access to build teams, drivers, trackside hospitality, and celebrity guests.</p>
                            </div>

                            <div class="p-5 bg-white/5 backdrop-blur-md rounded-2xl border border-white/10 hover:border-white/30 transition-all">
                                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white mb-4">
                                    <i class="fas fa-car-side"></i>
                                </div>
                                <h4 class="font-bold text-white text-base mb-1">Supercar & Tuner Showcase</h4>
                                <p class="text-xs text-gray-400 leading-relaxed">Curated exhibition of high-performance imports, rare exotics, and bespoke custom engineering.</p>
                            </div>

                            <div class="p-5 bg-white/5 backdrop-blur-md rounded-2xl border border-white/10 hover:border-white/30 transition-all">
                                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white mb-4">
                                    <i class="fas fa-music"></i>
                                </div>
                                <h4 class="font-bold text-white text-base mb-1">Lifestyle & Sound Stage</h4>
                                <p class="text-xs text-gray-400 leading-relaxed">Live DJ sets, streetwear activations, culinary experiences, and brand pop-ups.</p>
                            </div>
                        </div>
                    </div>

                    <!-- High-Res Gallery Preview -->
                    <div>
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-xl font-bold text-white font-orbitron flex items-center gap-2">
                                <i class="fas fa-images text-gray-400"></i> Event Flyers &amp; Schedule
                            </h3>
                            <span class="text-xs text-gray-400">Click any flyer to expand</span>
                        </div>
                        <?php if ($isKojoEvent): 
                            $galleryFlyers = [
                                [
                                    'src' => 'assets/images/events/kojoauto-car-runway-rave.jpg',
                                    'title' => 'Grand Finale Car Runway Rave',
                                    'subtitle' => 'Official Showcase Poster • 3PM – 2:30AM'
                                ],
                                [
                                    'src' => 'assets/images/events/kojoauto-schedule.jpg',
                                    'title' => 'Sat 5 Dec · Full Event Schedule',
                                    'subtitle' => 'Afternoon, Evening & 9PM Rave Lineup'
                                ],
                                [
                                    'src' => 'assets/images/events/kojoauto-show-26.jpg',
                                    'title' => 'Official Pre-Ticket Flyer (₦10K)',
                                    'subtitle' => 'Scan QR or click Get Tickets'
                                ]
                            ];
                        ?>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <?php foreach ($galleryFlyers as $gf): ?>
                            <div onclick="openPhotoLightbox('<?php echo htmlspecialchars($gf['src']); ?>', '<?php echo htmlspecialchars(addslashes($gf['title'])); ?>', '<?php echo htmlspecialchars(addslashes($gf['subtitle'])); ?>')" class="group cursor-pointer rounded-2xl overflow-hidden border border-white/15 hover:border-red-500/60 bg-white/5 shadow-xl transition-all duration-300 flex flex-col">
                                <div class="relative aspect-[3/4] w-full overflow-hidden bg-black">
                                    <img src="<?php echo htmlspecialchars($gf['src']); ?>" alt="<?php echo htmlspecialchars($gf['title']); ?>" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                                    <div class="absolute top-3 right-3 w-8 h-8 rounded-full bg-black/70 backdrop-blur-md text-white flex items-center justify-center border border-white/20 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <i class="fas fa-expand text-xs"></i>
                                    </div>
                                </div>
                                <div class="p-3.5 border-t border-white/10">
                                    <h4 class="text-xs sm:text-sm font-bold text-white truncate"><?php echo htmlspecialchars($gf['title']); ?></h4>
                                    <p class="text-[11px] text-gray-400 mt-0.5 truncate"><?php echo htmlspecialchars($gf['subtitle']); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div onclick="openPhotoLightbox('<?php echo htmlspecialchars($imageUrl); ?>', '<?php echo addslashes($title); ?>', 'Official Event Poster')" class="group cursor-pointer relative rounded-2xl overflow-hidden border border-white/20 shadow-2xl bg-black">
                            <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo $title; ?>" class="w-full h-80 sm:h-96 object-cover object-center group-hover:scale-105 transition-transform duration-700">
                            <div class="p-4 border-t border-white/10 bg-white/5 flex items-center justify-between">
                                <div>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Official Event Poster</span>
                                    <h4 class="text-sm font-bold text-white"><?php echo $title; ?></h4>
                                </div>
                                <span class="text-xs text-gray-300 flex items-center gap-1.5"><i class="fas fa-expand"></i> Expand</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sidebar Dossier -->
                <div class="space-y-6">
                    <!-- Event Specs Card -->
                    <div class="bg-white/5 backdrop-blur-xl rounded-2xl p-6 border border-white/10 space-y-6">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-400 font-orbitron">Event Details</h3>

                        <div class="space-y-4 text-sm">
                            <div class="flex items-center justify-between pb-3 border-b border-white/10">
                                <span class="text-gray-400">Category</span>
                                <span class="font-semibold text-white capitalize"><?php echo $eventType; ?> Event</span>
                            </div>
                            <div class="flex items-center justify-between pb-3 border-b border-white/10 gap-4">
                                <span class="text-gray-400 shrink-0">Date</span>
                                <span class="font-semibold text-white text-right"><?php echo $dateText; ?></span>
                            </div>
                            <div class="flex items-center justify-between pb-3 border-b border-white/10 gap-4">
                                <span class="text-gray-400 shrink-0">Venue</span>
                                <span class="font-semibold text-white text-right"><?php echo htmlspecialchars($venueText); ?></span>
                            </div>
                            <?php if ($isKojoEvent): ?>
                            <div class="flex items-center justify-between pb-3 border-b border-white/10">
                                <span class="text-gray-400">Pre-Ticket Sale</span>
                                <span class="font-bold text-red-400">&#8358;10,000</span>
                            </div>
                            <div class="flex items-center justify-between pb-3 border-b border-white/10">
                                <span class="text-gray-400">Reservations</span>
                                <a href="tel:08108639948" class="font-semibold text-white hover:text-red-400 transition-colors">08108639948</a>
                            </div>
                            <?php else: ?>
                            <div class="flex items-center justify-between pb-3 border-b border-white/10">
                                <span class="text-gray-400">Scrutineering</span>
                                <span class="font-semibold text-emerald-400">FIA & ASN Standards</span>
                            </div>
                            <?php endif; ?>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-400">Spectator Capacity</span>
                                <span class="font-semibold text-white">2,500+ Guests</span>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-white/10 space-y-3">
                            <?php if (!empty($buttonLink)): ?>
                                <a href="<?php echo htmlspecialchars($buttonLink); ?>" <?php echo $isExternalLink ? 'target="_blank" rel="noopener noreferrer"' : ''; ?> class="w-full text-center py-3.5 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white font-bold rounded-xl shadow-[0_8px_25px_rgba(220,38,38,0.35)] transition-all text-sm flex items-center justify-center gap-2">
                                    <i class="fas fa-ticket-alt"></i>
                                    <span><?php echo $buttonText; ?></span>
                                </a>
                            <?php endif; ?>
                            <a href="racer-registration.php" class="w-full text-center block py-3.5 bg-gradient-to-r from-white to-gray-300 text-black font-bold rounded-xl shadow-lg hover:shadow-white/20 transition-all text-sm">
                                Register as Racer
                            </a>
                            <a href="corporate-partnership.php" class="w-full text-center block py-3 bg-white/10 hover:bg-white/20 text-white font-semibold rounded-xl border border-white/20 transition-all text-sm">
                                Corporate Inquiries
                            </a>
                        </div>
                    </div>

                    <!-- Mailing List Harvest Form -->
                    <div id="event-mailing-list" class="bg-gradient-to-br from-white/10 via-white/5 to-black rounded-2xl p-6 border border-red-500/30 shadow-[0_15px_40px_rgba(220,38,38,0.12)]">
                        <div class="flex items-center space-x-3 mb-2 text-white">
                            <div class="w-9 h-9 rounded-xl bg-red-600/20 text-red-400 flex items-center justify-center border border-red-500/30 shrink-0">
                                <i class="fas fa-envelope-open-text text-sm"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-sm font-orbitron uppercase tracking-wider">Join Our Mailing List</h4>
                                <p class="text-[11px] text-gray-400">VIP updates, DJ lineups &amp; event drops</p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-300 leading-relaxed mb-4">
                            Sign up to receive exclusive updates, early-bird ticket alerts, and race-day schedules directly from Krosskhana.
                        </p>
                        <form id="event-newsletter-form" class="space-y-3">
                            <input type="hidden" name="source_tag" value="<?php echo $title; ?>" />
                            <div>
                                <input type="text" name="name" placeholder="Your Full Name" required class="w-full px-4 py-2.5 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors" />
                            </div>
                            <div>
                                <input type="email" name="email" placeholder="Your Email Address" required class="w-full px-4 py-2.5 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors" />
                            </div>
                            <button type="submit" class="w-full py-3 bg-gradient-to-r from-white to-gray-300 hover:from-gray-100 hover:to-gray-400 text-black font-bold rounded-xl text-sm transition-all shadow-lg flex items-center justify-center gap-2">
                                <i class="fas fa-paper-plane text-xs"></i>
                                <span>Subscribe to Mailing List</span>
                            </button>
                        </form>
                        <div id="event-newsletter-message" class="mt-3 text-xs hidden"></div>
                    </div>

                    <!-- Safety Guarantee -->
                    <div class="bg-white/5 backdrop-blur-xl rounded-2xl p-6 border border-white/10">
                        <div class="flex items-center space-x-3 mb-3 text-white">
                            <i class="fas fa-shield-alt text-2xl text-gray-300"></i>
                            <h4 class="font-bold text-sm font-orbitron uppercase tracking-wider">Safety & Regulation</h4>
                        </div>
                        <p class="text-xs text-gray-400 leading-relaxed">
                            Safety is the cornerstone of Krosskhana. Track barriers, certified marshals, medical staff, and driver scrutineering comply with international motorsport safety guidelines.
                        </p>
                    </div>

                    <!-- Share Widget -->
                    <div class="bg-white/5 backdrop-blur-xl rounded-2xl p-6 border border-white/10 text-center">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Share with Drivers & Friends</h4>
                        <div class="flex justify-center gap-3">
                            <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($title . ' at Krosskhana: ' . $currentUrl); ?>" target="_blank" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($currentUrl); ?>" target="_blank" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://api.whatsapp.com/send?text=<?php echo urlencode($title . ' - Check this out: ' . $currentUrl); ?>" target="_blank" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <button onclick="copyCurrentLink()" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors" title="Copy Link">
                                <i class="fas fa-link"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-black border-t border-white/10 py-12 relative z-10">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <img src="assets/logos/Krosskhana-05.png" alt="Krosskhana" class="h-12 w-auto mx-auto mb-4">
            <p class="text-gray-400 text-sm mb-4">Where automotive culture meets artistic expression. Experience the revolution.</p>
            <div class="flex justify-center space-x-6 text-sm text-gray-400">
                <a href="index.php" class="hover:text-white transition-colors">Home</a>
                <a href="index.php#events" class="hover:text-white transition-colors">Events</a>
                <a href="index.php#participate" class="hover:text-white transition-colors">Participate</a>
                <a href="corporate-partnership.php" class="hover:text-white transition-colors">Corporate</a>
                <a href="contact.php" class="hover:text-white transition-colors">Contact</a>
            </div>
            <p class="text-gray-600 text-xs mt-8">© <?php echo date('Y'); ?> Krosskhana Motorsports. All rights reserved.</p>
        </div>
    </footer>

    <!-- Copy Link Notification Toast -->
    <div id="copy-toast" class="fixed bottom-6 right-6 z-50 bg-white text-black px-4 py-2.5 rounded-xl shadow-2xl font-semibold text-xs transition-opacity duration-300 opacity-0 pointer-events-none">
        <i class="fas fa-check-circle mr-1 text-green-600"></i> Event link copied to clipboard!
    </div>

    <script>
    function copyCurrentLink() {
        navigator.clipboard.writeText(window.location.href).then(() => {
            const toast = document.getElementById('copy-toast');
            toast.classList.remove('opacity-0', 'pointer-events-none');
            setTimeout(() => {
                toast.classList.add('opacity-0', 'pointer-events-none');
            }, 2500);
        });
    }

    function shareEvent() {
        if (navigator.share) {
            navigator.share({
                title: <?php echo json_encode(($event['title'] ?? 'Event') . ' - Krosskhana'); ?>,
                text: <?php echo json_encode(mb_substr(trim(preg_replace('/\s+/', ' ', $event['description'] ?? '')), 0, 100)); ?>,
                url: window.location.href,
            }).catch(console.error);
        } else {
            copyCurrentLink();
        }
    }

    // Countdown Clock script
    (function initEventCountdown() {
        const countdownContainer = document.getElementById('countdown-timer');
        if (!countdownContainer) return;

        const rawTarget = (countdownContainer.getAttribute('data-target') || '').trim();
        if (!rawTarget) return;

        const normalizedTarget = /^\d{4}-\d{2}-\d{2}$/.test(rawTarget)
            ? rawTarget + 'T15:00:00+01:00'
            : rawTarget;
        const targetDate = new Date(normalizedTarget).getTime();
        if (Number.isNaN(targetDate)) return;

        const daysEl = document.getElementById('cd-days');
        const hoursEl = document.getElementById('cd-hours');
        const minutesEl = document.getElementById('cd-minutes');
        const secondsEl = document.getElementById('cd-seconds');

        function updateCountdown() {
            const now = Date.now();
            const diff = targetDate - now;

            if (diff <= 0) {
                if (daysEl) daysEl.textContent = '00';
                if (hoursEl) hoursEl.textContent = '00';
                if (minutesEl) minutesEl.textContent = '00';
                if (secondsEl) secondsEl.textContent = '00';
                return;
            }

            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);

            if (daysEl) daysEl.textContent = String(days).padStart(2, '0');
            if (hoursEl) hoursEl.textContent = String(hours).padStart(2, '0');
            if (minutesEl) minutesEl.textContent = String(minutes).padStart(2, '0');
            if (secondsEl) secondsEl.textContent = String(seconds).padStart(2, '0');
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    })();

    // Event Page Mailing List Signup Form
    const eventNewsletterForm = document.getElementById('event-newsletter-form');
    if (eventNewsletterForm) {
        eventNewsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const messageDiv = document.getElementById('event-newsletter-message');
            const originalHTML = submitBtn.innerHTML;

            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Subscribing...</span>';
            submitBtn.disabled = true;
            messageDiv.classList.add('hidden');

            fetch('forms/process-newsletter.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    messageDiv.innerHTML = `<div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300"><i class="fas fa-check-circle mr-1.5"></i>${data.message}</div>`;
                    messageDiv.classList.remove('hidden');
                    this.reset();
                } else {
                    messageDiv.innerHTML = `<div class="p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300"><i class="fas fa-exclamation-circle mr-1.5"></i>${data.message || 'Please check your details and try again.'}</div>`;
                    messageDiv.classList.remove('hidden');
                }
            })
            .catch(() => {
                messageDiv.innerHTML = '<div class="p-3 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300"><i class="fas fa-exclamation-circle mr-1.5"></i>An error occurred. Please try again.</div>';
                messageDiv.classList.remove('hidden');
            })
            .finally(() => {
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
            });
        });
    }
    // Photo Lightbox Modal
    function openPhotoLightbox(src, title, subtitle) {
        const modal = document.getElementById('photo-lightbox-modal');
        const img = document.getElementById('photo-lightbox-img');
        const titleEl = document.getElementById('photo-lightbox-title');
        const subEl = document.getElementById('photo-lightbox-subtitle');
        if (!modal || !img) return;
        img.src = src;
        img.alt = title || 'Event Flyer';
        if (titleEl) titleEl.textContent = title || '';
        if (subEl) subEl.textContent = subtitle || '';
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closePhotoLightbox() {
        const modal = document.getElementById('photo-lightbox-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closePhotoLightbox();
    });
    </script>

    <!-- Full-Resolution Photo Lightbox Modal -->
    <div id="photo-lightbox-modal" onclick="if (event.target === this) closePhotoLightbox()" class="fixed inset-0 z-[100] bg-black/92 backdrop-blur-md hidden flex items-center justify-center p-4 sm:p-6">
        <div class="relative max-w-3xl w-full flex flex-col items-center">
            <div class="w-full flex items-center justify-between mb-3 text-white">
                <div>
                    <h4 id="photo-lightbox-title" class="text-sm sm:text-base font-bold font-orbitron"></h4>
                    <p id="photo-lightbox-subtitle" class="text-xs text-gray-400"></p>
                </div>
                <button type="button" onclick="closePhotoLightbox()" class="w-10 h-10 rounded-full bg-white/10 hover:bg-red-600 text-white flex items-center justify-center transition-colors border border-white/20" aria-label="Close lightbox">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <img id="photo-lightbox-img" src="" alt="Event Flyer" class="max-h-[82vh] w-auto max-w-full object-contain rounded-2xl border border-white/15 shadow-2xl bg-black">
        </div>
    </div>
</body>
</html>
