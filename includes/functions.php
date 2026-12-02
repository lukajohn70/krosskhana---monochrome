<?php
/**
 * Utility Functions for Krosskhana Website
 * Provides common functions used across the application
 */

/**
 * Generate a unique ticket number for form submissions
 * Format: KK-YYYYMMDD-XXXX (e.g., KK-20240825-0001)
 */
function generate_ticket_number() {
    $prefix = 'KK';
    $date = date('Ymd');
    $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    return $prefix . '-' . $date . '-' . $random;
}

/**
 * Generate a unique reference number for orders/bookings
 * Format: KK-REF-YYYYMMDD-XXXX (e.g., KK-REF-20240825-0001)
 */
function generate_reference_number() {
    $prefix = 'KK-REF';
    $date = date('Ymd');
    $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    return $prefix . '-' . $date . '-' . $random;
}

/**
 * Validate email address format
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Sanitize input data
 */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a secure random token
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Format phone number for display
 */
function formatPhoneNumber($phone) {
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Format based on length
    if (strlen($phone) === 11 && substr($phone, 0, 1) === '0') {
        // Nigerian format: 08012345678 -> +234 801 234 5678
        return '+234 ' . substr($phone, 1, 3) . ' ' . substr($phone, 4, 3) . ' ' . substr($phone, 7, 4);
    } elseif (strlen($phone) === 13 && substr($phone, 0, 3) === '234') {
        // International format: 2348012345678 -> +234 801 234 5678
        return '+234 ' . substr($phone, 3, 3) . ' ' . substr($phone, 6, 3) . ' ' . substr($phone, 9, 4);
    } elseif (strlen($phone) === 10) {
        // US format: 1234567890 -> (123) 456-7890
        return '(' . substr($phone, 0, 3) . ') ' . substr($phone, 3, 3) . '-' . substr($phone, 6, 4);
    }
    
    // Return as is if no specific format matches
    return $phone;
}

/**
 * Format currency amount
 */
function formatCurrency($amount, $currency = 'NGN') {
    $symbols = [
        'NGN' => '₦',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£'
    ];
    
    $symbol = $symbols[$currency] ?? $currency;
    
    if ($currency === 'NGN') {
        return $symbol . number_format($amount, 0, '.', ',');
    }
    
    return $symbol . number_format($amount, 2, '.', ',');
}

/**
 * Get time ago string (e.g., "2 hours ago", "3 days ago")
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($diff / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}

/**
 * Truncate text to specified length
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Generate a slug from text
 */
function generateSlug($text) {
    // Convert to lowercase
    $text = strtolower($text);
    
    // Replace spaces with hyphens
    $text = preg_replace('/\s+/', '-', $text);
    
    // Remove special characters
    $text = preg_replace('/[^a-z0-9\-]/', '', $text);
    
    // Remove multiple hyphens
    $text = preg_replace('/-+/', '-', $text);
    
    // Remove leading and trailing hyphens
    $text = trim($text, '-');
    
    return $text;
}

/**
 * Check if string contains profanity (basic implementation)
 */
function containsProfanity($text) {
    $profanityList = [
        'badword1', 'badword2', 'badword3' // Add actual profanity words here
    ];
    
    $text = strtolower($text);
    
    foreach ($profanityList as $word) {
        if (strpos($text, $word) !== false) {
            return true;
        }
    }
    
    return false;
}

/**
 * Get file extension from filename
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Check if file type is allowed
 */
function isAllowedFileType($filename, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf']) {
    $extension = getFileExtension($filename);
    return in_array($extension, $allowedTypes);
}

/**
 * Get file size in human readable format
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Generate a random password
 */
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    
    return $password;
}

/**
 * Check if request is AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get client IP address
 */
function getClientIP() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Log activity for audit purposes
 */
function logActivity($action, $details = '', $userId = null) {
    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'action' => $action,
        'details' => $details,
        'user_id' => $userId,
        'ip_address' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
    ];
    
    // Log to file (you can modify this to log to database)
    $logEntry = json_encode($logData) . "\n";
    file_put_contents(__DIR__ . '/../logs/activity.log', $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Send JSON response
 * Cleans any buffered output (warnings/notices) before sending clean JSON
 */
function sendJSONResponse($data, $statusCode = 200) {
    // Clear any stray output (PHP warnings, notices, etc.) that would corrupt JSON
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Check if user is logged in (basic implementation)
 */
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Get base URL
 */
function getBaseURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['SCRIPT_NAME']);
    
    return $protocol . '://' . $host . $path;
}

/**
 * Get current page URL
 */
function getCurrentURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $uri = $_SERVER['REQUEST_URI'];
    
    return $protocol . '://' . $host . $uri;
}

/**
 * Normalize split/hyphenated Kojo Auto variants to "Kojoauto" in display text.
 */
function normalizeKojoautoText($text) {
    if ($text === null || $text === '') {
        return $text;
    }
    return preg_replace('/\bkojo[\s_-]*auto\b/i', 'Kojoauto', (string)$text);
}

/**
 * Normalize Kojoauto event slugs so "kojo-auto" becomes "kojoauto".
 */
function normalizeKojoautoSlug($slug) {
    if ($slug === null || $slug === '') {
        return $slug;
    }
    return preg_replace('/kojo[-_]+auto/i', 'kojoauto', strtolower((string)$slug));
}

/**
 * Normalize Kojoauto naming fields across an event record before rendering or saving.
 */
function normalizeKojoautoEvent(array $event) {
    foreach (['title', 'description', 'badge_text', 'button_text'] as $field) {
        if (isset($event[$field])) {
            $event[$field] = normalizeKojoautoText($event[$field]);
        }
    }
    if (isset($event['slug'])) {
        $event['slug'] = normalizeKojoautoSlug($event['slug']);
    }
    return $event;
}

/**
 * Resolve TCP-level client IP for rate limiting (ignores spoofable X-Forwarded-For headers).
 */
function getRateLimitClientIP() {
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
        return $ip;
    }
    return '0.0.0.0';
}

/**
 * Ensure the rate_limits table exists before querying it.
 */
function ensureRateLimitsTable(PDO $pdo) {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $ensured = true;
    try {
        $pdo->exec("
        CREATE TABLE IF NOT EXISTS rate_limits (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            rate_key VARCHAR(128) NOT NULL,
            ip_address VARCHAR(64) NOT NULL,
            action_name VARCHAR(64) NOT NULL,
            attempts INT NOT NULL DEFAULT 1,
            window_start DATETIME NOT NULL,
            last_attempt DATETIME NOT NULL,
            UNIQUE KEY uniq_rate_key (rate_key),
            INDEX idx_window_start (window_start),
            INDEX idx_ip_action (ip_address, action_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } catch (Throwable $e) {
        error_log('ensureRateLimitsTable error: ' . $e->getMessage());
    }
}

/**
 * Check and increment an IP-scoped rate limit bucket.
 *
 * @return array{allowed: bool, remaining: int, retry_after: int}
 */
function checkRateLimit($pdo, $actionName, $maxAttempts = 5, $windowSeconds = 300, $scopeSuffix = '') {
    if (!$pdo instanceof PDO) {
        return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];
    }

    try {
        ensureRateLimitsTable($pdo);

        if (random_int(1, 25) === 1) {
            $pdo->exec("DELETE FROM rate_limits WHERE last_attempt < DATE_SUB(NOW(), INTERVAL 1 DAY)");
        }

        $ip = getRateLimitClientIP();
        $cleanAction = substr(preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$actionName), 0, 64);
        $rateKey = hash('sha256', $cleanAction . '|' . $ip . '|' . (string)$scopeSuffix);

        $stmt = $pdo->prepare("SELECT attempts, TIMESTAMPDIFF(SECOND, window_start, NOW()) AS elapsed FROM rate_limits WHERE rate_key = ? LIMIT 1");
        $stmt->execute([$rateKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['elapsed'] === null || (int)$row['elapsed'] >= $windowSeconds) {
            $upsert = $pdo->prepare("
                INSERT INTO rate_limits (rate_key, ip_address, action_name, attempts, window_start, last_attempt)
                VALUES (?, ?, ?, 1, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    ip_address = VALUES(ip_address),
                    action_name = VALUES(action_name),
                    attempts = 1,
                    window_start = NOW(),
                    last_attempt = NOW()
            ");
            $upsert->execute([$rateKey, $ip, $cleanAction]);
            return ['allowed' => true, 'remaining' => max(0, $maxAttempts - 1), 'retry_after' => 0];
        }

        $attempts = (int)$row['attempts'];
        $elapsed = max(0, (int)$row['elapsed']);

        if ($attempts >= $maxAttempts) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'retry_after' => max(1, $windowSeconds - $elapsed)
            ];
        }

        $upd = $pdo->prepare("UPDATE rate_limits SET attempts = attempts + 1, last_attempt = NOW() WHERE rate_key = ?");
        $upd->execute([$rateKey]);

        return [
            'allowed' => true,
            'remaining' => max(0, $maxAttempts - ($attempts + 1)),
            'retry_after' => 0
        ];
    } catch (Throwable $e) {
        error_log('checkRateLimit error: ' . $e->getMessage());
        return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];
    }
}

/**
 * Secret key for form timing/signature verification.
 */
function getBotShieldSecret() {
    return defined('JWT_SECRET') && JWT_SECRET !== '' ? JWT_SECRET : 'krosskhana-form-shield-2026';
}

/**
 * Render an off-screen honeypot input and signed render-timestamp fields for public forms.
 */
function renderBotShieldFields($formKey = 'public_form') {
    $ts = (string)time();
    $cleanForm = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$formKey);
    $sig = hash_hmac('sha256', $ts . '|' . $cleanForm, getBotShieldSecret());

    return '<div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;pointer-events:none;">'
        . '<label>Leave this field blank</label>'
        . '<input type="text" name="website_url_confirm" value="" tabindex="-1" autocomplete="off" />'
        . '</div>'
        . '<input type="hidden" name="_kk_form" value="' . htmlspecialchars($cleanForm, ENT_QUOTES, 'UTF-8') . '" />'
        . '<input type="hidden" name="_kk_ts" value="' . htmlspecialchars($ts, ENT_QUOTES, 'UTF-8') . '" />'
        . '<input type="hidden" name="_kk_sig" value="' . htmlspecialchars($sig, ENT_QUOTES, 'UTF-8') . '" />';
}

/**
 * Verify honeypot and signed form-load timing token.
 *
 * @return array{valid: bool, reason: string}
 */
function verifyBotShield(array $postData, $expectedFormKey = null, $minSeconds = 2, $requireToken = true, $maxAgeSeconds = 172800) {
    if (trim((string)($postData['website_url_confirm'] ?? '')) !== '') {
        return ['valid' => false, 'reason' => 'honeypot'];
    }

    $ts = trim((string)($postData['_kk_ts'] ?? ''));
    $sig = trim((string)($postData['_kk_sig'] ?? ''));
    $formKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', trim((string)($postData['_kk_form'] ?? '')));

    if ($ts === '' && $sig === '') {
        return $requireToken
            ? ['valid' => false, 'reason' => 'missing_token']
            : ['valid' => true, 'reason' => 'ok'];
    }

    if (!ctype_digit($ts) || $sig === '' || $formKey === '') {
        return ['valid' => false, 'reason' => 'malformed_token'];
    }

    if ($expectedFormKey !== null && $formKey !== preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$expectedFormKey)) {
        return ['valid' => false, 'reason' => 'form_mismatch'];
    }

    $expectedSig = hash_hmac('sha256', $ts . '|' . $formKey, getBotShieldSecret());
    if (!hash_equals($expectedSig, $sig)) {
        return ['valid' => false, 'reason' => 'invalid_signature'];
    }

    $age = time() - (int)$ts;
    if ($age < $minSeconds || $age > $maxAgeSeconds) {
        return ['valid' => false, 'reason' => $age < $minSeconds ? 'too_fast' : 'expired'];
    }

    return ['valid' => true, 'reason' => 'ok'];
}

/**
 * Enforce anti-bot checks and IP rate limiting on JSON form endpoints.
 */
function enforcePublicFormProtection($pdo, $actionName, array $postData, $maxAttempts = 5, $windowSeconds = 300, $minSeconds = 2, $requireToken = true) {
    $shield = verifyBotShield($postData, $actionName, $minSeconds, $requireToken);
    if (!$shield['valid']) {
        $msg = ($shield['reason'] === 'too_fast')
            ? 'Please take a moment to review your details before submitting.'
            : 'Submission verification failed. Please refresh the page and try again.';
        sendJSONResponse(['status' => 'error', 'message' => $msg], 400);
    }

    $rate = checkRateLimit($pdo, 'form_' . $actionName, $maxAttempts, $windowSeconds);
    if (!$rate['allowed']) {
        header('Retry-After: ' . $rate['retry_after']);
        $minutes = max(1, (int)ceil($rate['retry_after'] / 60));
        sendJSONResponse([
            'status' => 'error',
            'message' => "Too many submissions from your network. Please wait about {$minutes} minute" . ($minutes > 1 ? 's' : '') . " before trying again."
        ], 429);
    }
}
