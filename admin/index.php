<?php
require_once '../includes/config.php';
require_once 'includes/auth.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

$successMessage = $_SESSION['admin_flash_success'] ?? '';
unset($_SESSION['admin_flash_success']);

// Get dashboard statistics
$pdo = getDBConnection();
$stats = [];

if ($pdo) {
    // Newsletter stats - check if table exists first
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total, COUNT(CASE WHEN status = 'active' THEN 1 END) as active FROM newsletter_subscriptions");
        $newsletterStats = $stmt->fetch();
    } catch (PDOException $e) {
        // Newsletter table doesn't exist yet, use default values
        $newsletterStats = [
            'total' => 0,
            'active' => 0
        ];
    }
    
    // Racer registration stats - check if table exists first
    try {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
            COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected
            FROM racer_registrations");
        $racerStats = $stmt->fetch();
    } catch (PDOException $e) {
        // Racer registrations table doesn't exist yet, use default values
        $racerStats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0
        ];
    }
    
    // Corporate inquiry stats - check if table exists first
    try {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'contacted' THEN 1 END) as contacted,
            COUNT(CASE WHEN status = 'qualified' THEN 1 END) as qualified
            FROM corporate_inquiries");
        $corporateStats = $stmt->fetch();
    } catch (PDOException $e) {
        // Corporate inquiries table doesn't exist yet, use default values
        $corporateStats = [
            'total' => 0,
            'pending' => 0,
            'contacted' => 0,
            'qualified' => 0
        ];
    }
    
    // Sponsorship inquiry stats - check if table exists first
    try {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'contacted' THEN 1 END) as contacted,
            COUNT(CASE WHEN status = 'qualified' THEN 1 END) as qualified
            FROM sponsorship_inquiries");
        $sponsorshipStats = $stmt->fetch();
    } catch (PDOException $e) {
        // Sponsorship inquiries table doesn't exist yet, use default values
        $sponsorshipStats = [
            'total' => 0,
            'pending' => 0,
            'contacted' => 0,
            'qualified' => 0
        ];
    }
    
    // Contact inquiry stats - check if table exists first
    try {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'contacted' THEN 1 END) as contacted,
            COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved
            FROM contact_inquiries");
        $contactStats = $stmt->fetch();
    } catch (PDOException $e) {
        // Contact inquiries table doesn't exist yet, use default values
        $contactStats = [
            'total' => 0,
            'pending' => 0,
            'contacted' => 0,
            'resolved' => 0
        ];
    }
    
    // Campaign stats - check if table exists first
    try {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'draft' THEN 1 END) as drafts,
            COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled,
            COUNT(CASE WHEN status = 'sent' THEN 1 END) as sent
            FROM campaigns");
        $campaignStats = $stmt->fetch();
        
        // Add default values for tracking stats (these come from campaign_recipients table)
        $campaignStats['total_sent'] = 0;
        $campaignStats['total_opened'] = 0;
        $campaignStats['total_clicked'] = 0;
        
        // Get tracking stats from campaign_recipients if available
        try {
            $trackingStmt = $pdo->query("SELECT 
                COUNT(CASE WHEN status = 'sent' THEN 1 END) as total_sent,
                COUNT(CASE WHEN status = 'opened' THEN 1 END) as total_opened,
                COUNT(CASE WHEN status = 'clicked' THEN 1 END) as total_clicked
                FROM campaign_recipients");
            $trackingStats = $trackingStmt->fetch();
            
            if ($trackingStats) {
                $campaignStats['total_sent'] = $trackingStats['total_sent'] ?? 0;
                $campaignStats['total_opened'] = $trackingStats['total_opened'] ?? 0;
                $campaignStats['total_clicked'] = $trackingStats['total_clicked'] ?? 0;
            }
        } catch (PDOException $e) {
            // Tracking table doesn't exist yet, use default values
        }
        
    } catch (PDOException $e) {
        // Campaign table doesn't exist yet, use default values
        $campaignStats = [
            'total' => 0,
            'drafts' => 0,
            'scheduled' => 0,
            'sent' => 0,
            'total_sent' => 0,
            'total_opened' => 0,
            'total_clicked' => 0
        ];
    }
    
    // Events stats - check if table exists first
    try {
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN event_type = 'past' THEN 1 END) as past,
            COUNT(CASE WHEN event_type = 'upcoming' THEN 1 END) as upcoming,
            COUNT(CASE WHEN is_active = 1 THEN 1 END) as active
            FROM events");
        $eventStats = $stmt->fetch();
    } catch (PDOException $e) {
        $eventStats = [
            'total' => 0,
            'past' => 0,
            'upcoming' => 0,
            'active' => 0
        ];
    }
    
    $stats = [
        'newsletter' => $newsletterStats,
        'racer' => $racerStats,
        'events' => $eventStats,
        'corporate' => $corporateStats,
        'sponsorship' => $sponsorshipStats,
        'contact' => $contactStats,
        'campaign' => $campaignStats
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Krosskhana</title>
    <link rel="icon" type="image/png" href="../assets/logos/Krosskhana-05.png">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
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
    
    <!-- Custom Fonts -->
    <style>
        @font-face {
            font-family: 'Orbitron';
            src: url('../assets/fonts/Orbitron-VariableFont_wght.ttf') format('truetype');
            font-weight: 100 900;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'Orbitron';
            src: url('../assets/fonts/Orbitron-Regular.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'Orbitron';
            src: url('../assets/fonts/Orbitron-Bold.ttf') format('truetype');
            font-weight: 700;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'Orbitron';
            src: url('../assets/fonts/Orbitron-Black.ttf') format('truetype');
            font-weight: 900;
            font-style: normal;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-black to-gray-900 min-h-screen font-poppins">
    <?php $pageTitle = 'Admin Dashboard'; ?>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <?php if ($successMessage): ?>
        <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-800 shadow-sm">
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
        <?php endif; ?>
        <!-- Stats Cards -->
        <?php
        $statCards = [
            ['label' => 'Newsletter Subscribers', 'icon' => 'fa-newspaper', 'value' => $stats['newsletter']['total'] ?? 0, 'subValue' => $stats['newsletter']['active'] ?? 0, 'subLabel' => 'active'],
            ['label' => 'Racer Registrations', 'icon' => 'fa-car', 'value' => $stats['racer']['total'] ?? 0, 'subValue' => $stats['racer']['pending'] ?? 0, 'subLabel' => 'pending'],
            ['label' => 'Events', 'icon' => 'fa-calendar-alt', 'value' => $stats['events']['total'] ?? 0, 'subValue' => $stats['events']['upcoming'] ?? 0, 'subLabel' => 'upcoming'],
            ['label' => 'Corporate Inquiries', 'icon' => 'fa-building', 'value' => $stats['corporate']['total'] ?? 0, 'subValue' => $stats['corporate']['pending'] ?? 0, 'subLabel' => 'pending'],
            ['label' => 'Sponsorship Inquiries', 'icon' => 'fa-handshake', 'value' => $stats['sponsorship']['total'] ?? 0, 'subValue' => $stats['sponsorship']['pending'] ?? 0, 'subLabel' => 'pending'],
            ['label' => 'Contact Inquiries', 'icon' => 'fa-envelope', 'value' => $stats['contact']['total'] ?? 0, 'subValue' => $stats['contact']['pending'] ?? 0, 'subLabel' => 'pending'],
            ['label' => 'Email Campaigns', 'icon' => 'fa-bullhorn', 'value' => $stats['campaign']['total'] ?? 0, 'subValue' => $stats['campaign']['sent'] ?? 0, 'subLabel' => 'sent'],
        ];
        $quickActions = [
            ['href' => 'newsletter.php', 'icon' => 'fa-newspaper', 'label' => 'Newsletter'],
            ['href' => 'registrations.php', 'icon' => 'fa-car', 'label' => 'Registrations'],
            ['href' => 'events.php', 'icon' => 'fa-calendar-alt', 'label' => 'Events'],
            ['href' => 'corporate.php', 'icon' => 'fa-building', 'label' => 'Corporate'],
            ['href' => 'sponsorship.php', 'icon' => 'fa-handshake', 'label' => 'Sponsorship'],
            ['href' => 'contact.php', 'icon' => 'fa-envelope', 'label' => 'Contact'],
            ['href' => 'campaigns.php', 'icon' => 'fa-bullhorn', 'label' => 'Campaigns'],
        ];
        ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 mb-8">
            <?php foreach ($statCards as $card): ?>
            <div class="bg-white/90 backdrop-blur-xl overflow-hidden shadow-lg rounded-2xl border border-gray-200/70 hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
                <div class="p-5">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 bg-gradient-to-br from-gray-700 to-gray-900 rounded-xl flex items-center justify-center shrink-0 shadow">
                            <i class="fas <?php echo $card['icon']; ?> text-white text-base"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <dl>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 leading-snug"><?php echo $card['label']; ?></dt>
                                <dd class="text-2xl font-bold text-gray-900 mt-1"><?php echo $card['value']; ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-5 py-2.5 border-t border-gray-200/60">
                    <div class="text-xs sm:text-sm whitespace-nowrap">
                        <span class="text-gray-800 font-semibold"><?php echo $card['subValue']; ?></span>
                        <span class="text-gray-500 ml-1"><?php echo $card['subLabel']; ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white/90 backdrop-blur-xl shadow-lg rounded-2xl border border-gray-200/70 mb-8">
            <div class="px-6 py-4 border-b border-gray-200/60">
                <h3 class="text-lg font-medium text-gray-900 font-orbitron">Quick Actions</h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-7 gap-4">
                    <?php foreach ($quickActions as $qa): ?>
                    <a href="<?php echo $qa['href']; ?>" class="flex flex-col items-center justify-center p-4 bg-gray-50 rounded-xl hover:bg-gray-100 transition-all duration-200 border border-gray-200/70 hover:border-gray-300 group">
                        <i class="fas <?php echo $qa['icon']; ?> text-gray-700 group-hover:text-black text-2xl mb-2 transition-colors"></i>
                        <span class="text-sm font-medium text-gray-700 group-hover:text-black text-center"><?php echo $qa['label']; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Newsletter Subscriptions -->
            <div class="bg-white/90 backdrop-blur-xl shadow-2xl rounded-2xl border border-gray-200/50">
                <div class="px-6 py-4 border-b border-gray-200/50">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900 font-orbitron">Recent Newsletter Subscriptions</h3>
                        <a href="newsletter.php" class="text-gray-500 hover:text-gray-900 text-sm font-medium transition-colors duration-300">View All</a>
                    </div>
                </div>
                <div class="p-6">
                    <div id="recent-newsletter" class="space-y-4">
                        <!-- Content will be loaded via AJAX -->
                        <div class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-gray-600 text-2xl"></i>
                            <p class="text-gray-600 mt-2">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Racer Registrations -->
            <div class="bg-white/90 backdrop-blur-xl shadow-2xl rounded-2xl border border-gray-200/50">
                <div class="px-6 py-4 border-b border-gray-200/50">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900 font-orbitron">Recent Racer Registrations</h3>
                        <a href="registrations.php" class="text-gray-500 hover:text-gray-900 text-sm font-medium transition-colors duration-300">View All</a>
                    </div>
                </div>
                <div class="p-6">
                    <div id="recent-registrations" class="space-y-4">
                        <!-- Content will be loaded via AJAX -->
                        <div class="text-center py-8">
                            <i class="fas fa-spinner fa-spin text-gray-600 text-2xl"></i>
                            <p class="text-gray-600 mt-2">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <script src="includes/sidebar.js"></script>
    <script>
        // Load recent data
        document.addEventListener('DOMContentLoaded', function() {
            loadRecentNewsletter();
            loadRecentRegistrations();
        });

        function loadRecentNewsletter() {
            fetch('api/newsletter.php?limit=5')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('recent-newsletter');
                    if (data.status === 'success' && data.data.length > 0) {
                        container.innerHTML = data.data.map(sub => `
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-200/50">
                                <div>
                                    <p class="font-medium text-gray-900">${sub.name}</p>
                                    <p class="text-sm text-gray-600">${sub.email}</p>
                                </div>
                                <span class="px-2 py-1 text-xs font-medium rounded-full ${sub.status === 'active' ? 'bg-gray-200 text-gray-500' : 'bg-gray-300 text-gray-600'}">
                                    ${sub.status}
                                </span>
                            </div>
                        `).join('');
                    } else {
                        container.innerHTML = '<p class="text-gray-600 text-center py-4">No recent subscriptions</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading newsletter data:', error);
                    document.getElementById('recent-newsletter').innerHTML = '<p class="text-gray-600 text-center py-4">Error loading data</p>';
                });
        }

        function loadRecentRegistrations() {
            fetch('api/registrations.php?limit=5')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('recent-registrations');
                    if (data.status === 'success' && data.data.length > 0) {
                        container.innerHTML = data.data.map(reg => `
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-200/50">
                                <div>
                                    <p class="font-medium text-gray-900">${reg.full_name}</p>
                                    <p class="text-sm text-gray-600">${reg.email}</p>
                                </div>
                                <span class="px-2 py-1 text-xs font-medium rounded-full ${getStatusColor(reg.status)}">
                                    ${reg.status}
                                </span>
                            </div>
                        `).join('');
                    } else {
                        container.innerHTML = '<p class="text-gray-600 text-center py-4">No recent registrations</p>';
                    }
                })
                .catch(error => {
                    console.error('Error loading registration data:', error);
                    document.getElementById('recent-registrations').innerHTML = '<p class="text-gray-600 text-center py-4">Error loading data</p>';
                });
        }

        function getStatusColor(status) {
            switch(status) {
                case 'pending': return 'bg-gray-300 text-gray-500';
                case 'approved': return 'bg-gray-200 text-gray-500';
                case 'rejected': return 'bg-gray-500 text-gray-600';
                case 'contacted': return 'bg-gray-200 text-gray-500';
                default: return 'bg-gray-300 text-gray-600';
            }
        }
    </script>
</body>
</html>
