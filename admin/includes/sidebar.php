<!-- Sidebar Fallback Contrast & Scrollbar Styling -->
<style>
    #sidebar nav a { color: #d1d5db; }
    #sidebar nav a:hover,
    #sidebar nav a.sidebar-link-active { color: #ffffff; }
    #sidebar nav::-webkit-scrollbar { width: 5px; }
    #sidebar nav::-webkit-scrollbar-thumb { background: rgba(156, 163, 175, 0.35); border-radius: 9999px; }
</style>

<!-- Top Navigation -->
<nav class="bg-gray-900/80 backdrop-blur-xl shadow-2xl border-b border-gray-700/50 fixed top-0 left-0 right-0 z-40">
    <div class="flex justify-between h-16 px-3 sm:px-6 lg:px-8">
        <div class="flex items-center">
            <button id="sidebar-toggle" class="text-gray-300 hover:text-white p-2 rounded-md lg:hidden">
                <i class="fas fa-bars text-lg"></i>
            </button>
            <div class="flex-shrink-0 flex items-center ml-2 lg:ml-0">
                <img class="h-6 w-auto lg:h-8 hover:scale-110 transition-transform duration-300" src="../assets/logos/Krosskhana-02.png" alt="Krosskhana">
                <span class="ml-2 lg:ml-3 text-sm lg:text-xl font-bold text-white font-orbitron truncate max-w-32 lg:max-w-none"><?php echo $pageTitle ?? 'Admin Dashboard'; ?></span>
            </div>
        </div>
        <div class="flex items-center space-x-2 lg:space-x-4">
            <span class="text-gray-300 hidden lg:inline">Welcome, <?php echo htmlspecialchars(getCurrentAdminUsername() ?? 'Admin'); ?></span>
            <a href="logout.php" class="bg-gradient-to-r from-white to-gray-300 hover:from-gray-200 hover:to-gray-400 text-black px-2 py-1 lg:px-4 lg:py-2 rounded-lg text-xs lg:text-sm font-medium transition-all duration-300 transform hover:scale-105 shadow-lg">
                <i class="fas fa-sign-out-alt mr-1 lg:mr-2"></i><span class="hidden sm:inline">Logout</span>
            </a>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<?php
$currentAdminScript = basename($_SERVER['PHP_SELF'] ?? '');
$sidebarItems = [
    ['href' => 'index.php', 'icon' => 'fa-tachometer-alt', 'label' => 'Dashboard', 'matches' => ['index.php']],
    ['href' => 'newsletter.php', 'icon' => 'fa-newspaper', 'label' => 'Newsletter', 'matches' => ['newsletter.php']],
    ['href' => 'registrations.php', 'icon' => 'fa-car', 'label' => 'Registrations', 'matches' => ['registrations.php', 'registration-details.php']],
    ['href' => 'events.php', 'icon' => 'fa-calendar-alt', 'label' => 'Events', 'matches' => ['events.php', 'event-edit.php']],
    ['href' => 'explore.php', 'icon' => 'fa-compass', 'label' => 'Explore', 'matches' => ['explore.php']],
    ['href' => 'media.php', 'icon' => 'fa-photo-video', 'label' => 'Media & Videos', 'matches' => ['media.php']],
    ['href' => 'team.php', 'icon' => 'fa-users', 'label' => 'Team', 'matches' => ['team.php']],
    ['href' => 'contact.php', 'icon' => 'fa-envelope', 'label' => 'Contact', 'matches' => ['contact.php']],
    ['href' => 'corporate.php', 'icon' => 'fa-building', 'label' => 'Corporate', 'matches' => ['corporate.php']],
    ['href' => 'sponsorship.php', 'icon' => 'fa-handshake', 'label' => 'Sponsorship', 'matches' => ['sponsorship.php']],
    ['href' => 'campaigns.php', 'icon' => 'fa-bullhorn', 'label' => 'Campaigns', 'matches' => ['campaigns.php', 'campaign-details.php']],
    ['href' => 'users.php', 'icon' => 'fa-user-shield', 'label' => 'Admins', 'matches' => ['users.php']],
    ['href' => 'settings.php', 'icon' => 'fa-cog', 'label' => 'Settings', 'matches' => ['settings.php']],
];
?>
<div id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 bg-gray-900/95 backdrop-blur-xl shadow-2xl border-r border-gray-700/50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
    <div class="flex flex-col h-full">
        <!-- Sidebar Header -->
        <div class="flex items-center justify-center h-16 shrink-0 border-b border-gray-700/50">
            <img class="h-8 w-auto lg:h-10" src="../assets/logos/Krosskhana-02.png" alt="Krosskhana">
        </div>
        
        <!-- Sidebar Navigation -->
        <nav class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-3 py-3 lg:px-4 lg:py-4 space-y-1">
            <?php foreach ($sidebarItems as $item): 
                $isActive = in_array($currentAdminScript, $item['matches'], true);
            ?>
            <a href="<?php echo $item['href']; ?>" class="flex items-center px-3 py-2 lg:px-3.5 lg:py-2.5 text-gray-300 rounded-lg transition-all duration-200 hover:bg-gray-800/60 hover:text-white hover:shadow-lg <?php echo $isActive ? 'sidebar-link-active text-white bg-gray-800/80 border border-gray-700/70' : ''; ?>">
                <i class="fas <?php echo $item['icon']; ?> mr-2.5 lg:mr-3 w-4 text-center text-sm lg:text-base"></i>
                <span class="font-medium text-sm"><?php echo $item['label']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        
        <!-- Sidebar Footer -->
        <div class="p-3 lg:p-4 shrink-0 border-t border-gray-700/50">
            <div class="text-center">
                <p class="text-xs text-gray-500">Krosskhana Admin</p>
                <p class="text-xs text-gray-600 mt-1">v1.0.0</p>
            </div>
        </div>
    </div>
</div>

<!-- Overlay for mobile -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-20 lg:hidden hidden"></div>

<!-- Main Content -->
<div class="lg:ml-64 pt-16 bg-gray-50 min-h-screen">
    <div class="p-6">
