<?php
require_once __DIR__ . '/includes/config.php';

$eventSource = trim((string)($_GET['event'] ?? ''));
$slug = trim((string)($_GET['slug'] ?? ''));

if ($eventSource === '' && $slug !== '') {
    $pdo = getDBConnection();
    if ($pdo) {
        try {
            $normalizedSlug = normalizeKojoautoSlug($slug);
            $stmt = $pdo->prepare("SELECT title FROM events WHERE (slug = ? OR LOWER(slug) = ?) AND is_active = 1 LIMIT 1");
            $stmt->execute([$slug, $normalizedSlug]);
            $row = $stmt->fetch();
            if ($row && !empty($row['title'])) {
                $eventSource = normalizeKojoautoText($row['title']);
            }
        } catch (Throwable $e) {
            error_log('subscribe.php lookup error: ' . $e->getMessage());
        }
    }
}

$subscribeFormId = 'community-subscribe-form';
$subscribeMessageId = 'community-subscribe-message';
$subscribeSourceTag = $eventSource !== '' ? $eventSource : 'KrossKhana Event Community';
$subscribeHeading = 'Join the KrossKhana Community';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribe to KrossKhana Events - Krosskhana Motorsports</title>
    <meta name="description" content="Subscribe to Krosskhana Motorsports events and join the KrossKhana Community for first word on meets, shows, drifting, track days, and experiences in Nigeria.">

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
<body class="font-poppins bg-gradient-to-br from-gray-900 via-black to-gray-950 text-white min-h-screen flex flex-col selection:bg-red-600 selection:text-white">
    <!-- Navigation Bar -->
    <nav class="bg-black/70 backdrop-blur-xl border-b border-white/10 p-4 fixed w-full z-50 top-0 shadow-2xl">
        <div class="max-w-7xl mx-auto flex justify-between items-center px-2 sm:px-4">
            <a href="index.php" class="flex items-center space-x-3 group">
                <img src="assets/logos/Krosskhana-05.png" alt="Krosskhana Logo" class="h-11 w-auto transition-transform duration-300 group-hover:scale-105" />
                <span class="font-orbitron font-bold tracking-wider text-sm hidden sm:inline-block text-white">KROSSKHANA</span>
            </a>

            <div class="flex items-center gap-3">
                <a href="index.php#events" class="text-xs sm:text-sm font-semibold text-gray-300 hover:text-white px-3.5 py-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 transition-colors">
                    Events
                </a>
                <a href="index.php" class="bg-white/15 backdrop-blur-sm text-white hover:bg-white/25 transition-all duration-300 flex items-center gap-2 px-4 py-2 rounded-lg border border-white/20 text-xs sm:text-sm font-semibold">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Home</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-1 pt-28 pb-16 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl mx-auto">
            <div class="text-center mb-10">
                <?php if ($eventSource !== ''): ?>
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-red-600/20 text-red-400 border border-red-500/30 mb-4">
                    <i class="fas fa-calendar-check"></i>
                    <span>Subscribing for: <?php echo htmlspecialchars($eventSource, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <?php endif; ?>
                <h1 class="text-3xl sm:text-5xl font-black text-transparent bg-clip-text bg-gradient-to-r from-white via-gray-200 to-gray-400 font-orbitron tracking-tight mb-4">
                    Subscribe to KrossKhana Events
                </h1>
                <div class="w-28 h-1 bg-gradient-to-r from-red-600 via-white to-gray-500 mx-auto rounded-full"></div>
            </div>

            <?php include __DIR__ . '/includes/community-subscribe-form.php'; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-black border-t border-white/10 py-10">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <img src="assets/logos/Krosskhana-05.png" alt="Krosskhana Logo" class="h-12 w-auto mx-auto mb-4">
            <div class="flex flex-wrap justify-center gap-6 text-xs sm:text-sm text-gray-400 mb-4">
                <a href="index.php" class="hover:text-white transition-colors">Home</a>
                <a href="index.php#events" class="hover:text-white transition-colors">Events</a>
                <a href="privacy-policy.php" class="hover:text-white transition-colors">Privacy Policy</a>
                <a href="terms-of-service.php" class="hover:text-white transition-colors">Terms of Service</a>
                <a href="cookie-policy.php" class="hover:text-white transition-colors">Cookie Policy</a>
            </div>
            <p class="text-gray-500 text-xs">&copy; <?php echo date('Y'); ?> Krosskhana Motorsports. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
