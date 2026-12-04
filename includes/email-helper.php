<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/email-templates.php';

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

/**
 * Email Helper Class
 * Provides functionality for sending emails using PHPMailer with SMTP configuration
 * Based on JLM's successful email system
 */
class EmailHelper {
    private $pdo;
    private $settings;
    private $isDevelopment;
    private $lastError = '';
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadSettings();
        $this->isDevelopment = $this->isDevelopmentMode();
    }

    public function getLastError() {
        return $this->lastError;
    }
    
    /**
     * Check if we're in development mode
     */
    public function isDevelopmentMode() {
        // Production mode - always send emails
        return false;
    }
    
    /**
     * Load email settings from database
     */
    private function loadSettings() {
        try {
            $stmt = $this->pdo->query("SELECT setting_key, setting_value FROM email_settings");
            $this->settings = [];
            while ($row = $stmt->fetch()) {
                $this->settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (PDOException $e) {
            error_log("Error loading email settings: " . $e->getMessage());
            $this->settings = [];
        }
    }
    
    /**
     * Send email using PHPMailer with SMTP (with config fallback and native mail fallback)
     */
    public function sendEmail($to, $subject, $content, $fromName = null, $fromEmail = null) {
        $this->lastError = '';
        $defaultFromName = defined('FROM_NAME') ? FROM_NAME : 'Krosskhana';
        $defaultFromEmail = defined('FROM_EMAIL') ? FROM_EMAIL : 'info@krosskhana.org';

        $fromName = $fromName ?: $this->getSettingValue('from_name', $defaultFromName);
        $fromEmail = $fromEmail ?: $this->getSettingValue('from_email', $defaultFromEmail);
        if (strcasecmp($fromEmail, 'noreply@krosskhana.org') === 0) {
            $fromEmail = $defaultFromEmail;
        }

        // Check if PHPMailer is available
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $this->lastError = 'PHPMailer library not found.';
            error_log("PHPMailer not found. Falling back to PHP mail().");
            return $this->sendViaBasicSMTP($to, $subject, $content, $fromName, $fromEmail);
        }

        // 1. Try DB email_settings only when complete credentials exist (avoids wasted timeout on blank DB config)
        $dbConfig = [
            'host' => $this->getSettingValue('smtp_host', defined('SMTP_HOST') ? SMTP_HOST : 'mail.krosskhana.org'),
            'port' => (int)$this->getSettingValue('smtp_port', defined('SMTP_PORT') ? SMTP_PORT : 587),
            'username' => $this->getSettingValue('smtp_username', defined('SMTP_USERNAME') ? SMTP_USERNAME : ''),
            'password' => $this->getSettingValue('smtp_password', defined('SMTP_PASSWORD') ? SMTP_PASSWORD : ''),
            'encryption' => strtolower((string)$this->getSettingValue('smtp_encryption', defined('SMTP_SECURE') ? SMTP_SECURE : 'tls')),
        ];

        $constConfig = [
            'host' => defined('SMTP_HOST') ? SMTP_HOST : 'mail.krosskhana.org',
            'port' => (int)(defined('SMTP_PORT') ? SMTP_PORT : 587),
            'username' => defined('SMTP_USERNAME') ? SMTP_USERNAME : '',
            'password' => defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '',
            'encryption' => strtolower((string)(defined('SMTP_SECURE') ? SMTP_SECURE : 'tls')),
        ];

        if ($dbConfig['host'] !== '' && $dbConfig['username'] !== '' && $dbConfig['password'] !== '') {
            if ($this->sendViaPHPMailer($to, $subject, $content, $fromName, $fromEmail, $dbConfig)) {
                return true;
            }
        }

        // 2. Retry with config.php SMTP constants if they differ from DB settings
        if ($constConfig['host'] !== '' && $constConfig['username'] !== '' && $constConfig['password'] !== '' && $constConfig !== $dbConfig) {
            if ($this->sendViaPHPMailer($to, $subject, $content, $defaultFromName, $defaultFromEmail, $constConfig)) {
                return true;
            }
        }

        // 3. Fallback to native PHP mail() (works on cPanel hosts that restrict external/loopback SMTP)
        return $this->sendViaBasicSMTP($to, $subject, $content, $fromName, $fromEmail);
    }
    
    /**
     * Send email using PHPMailer
     */
    private function sendViaPHPMailer($to, $subject, $content, $fromName, $fromEmail, array $smtpConfig = []) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $smtpConfig['host'] ?? (defined('SMTP_HOST') ? SMTP_HOST : 'mail.krosskhana.org');
            $mail->Port = (int)($smtpConfig['port'] ?? (defined('SMTP_PORT') ? SMTP_PORT : 587));
            $mail->Username = $smtpConfig['username'] ?? (defined('SMTP_USERNAME') ? SMTP_USERNAME : '');
            $mail->Password = $smtpConfig['password'] ?? (defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '');
            $mail->SMTPAuth = $mail->Username !== '' && $mail->Password !== '';

            $smtpEncryption = strtolower((string)($smtpConfig['encryption'] ?? (defined('SMTP_SECURE') ? SMTP_SECURE : 'tls')));
            if ($smtpEncryption === 'tls') {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($smtpEncryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = false;
                $mail->SMTPAutoTLS = false;
            }
            
            // Timeout settings to prevent hanging
            $mail->Timeout = 6;
            $mail->SMTPKeepAlive = false; // Don't keep connection alive
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ];
            

            
            // Ensure From matches authenticated SMTP mailbox when legacy noreply placeholder is stored in DB settings
            $effectiveFromEmail = $fromEmail;
            if ($mail->SMTPAuth && !empty($mail->Username) && strcasecmp($effectiveFromEmail, 'noreply@krosskhana.org') === 0) {
                $effectiveFromEmail = defined('FROM_EMAIL') ? FROM_EMAIL : $mail->Username;
            }

            // Recipients (supports single string or array of addresses)
            $recipients = is_array($to) ? array_values(array_unique(array_filter(array_map('trim', $to)))) : [trim((string)$to)];
            if (empty($recipients)) {
                $this->lastError = 'No recipients specified.';
                return false;
            }
            $mail->setFrom($effectiveFromEmail, $fromName);
            $mail->addAddress($recipients[0]);
            for ($i = 1; $i < count($recipients); $i++) {
                $mail->addBCC($recipients[$i]);
            }
            $replyTo = $this->getSettingValue('reply_to_email', defined('REPLY_TO_EMAIL') ? REPLY_TO_EMAIL : 'info@krosskhana.org');
            if ($replyTo) {
                $mail->addReplyTo($replyTo);
            }
            
            // Content
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'quoted-printable';
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $content;
            $mail->AltBody = function_exists('getEmailPlainText') ? getEmailPlainText($content) : strip_tags($content);
            
            $result = $mail->send();
            error_log("Email sent successfully via PHPMailer to: " . implode(', ', $recipients));
            return $result;
            
        } catch (Exception $e) {
            $err = isset($mail) && !empty($mail->ErrorInfo) ? $mail->ErrorInfo : $e->getMessage();
            $this->lastError = $err;
            error_log("PHPMailer Error: " . $err);
            return false;
        }
    }
    
    /**
     * Send email using native PHP mail() (fallback)
     */
    private function sendViaBasicSMTP($to, $subject, $content, $fromName, $fromEmail) {
        $safeFrom = $fromEmail ?: (defined('FROM_EMAIL') ? FROM_EMAIL : 'info@krosskhana.org');
        $replyTo = $this->getSettingValue('reply_to_email', defined('REPLY_TO_EMAIL') ? REPLY_TO_EMAIL : $safeFrom);
        $recipients = is_array($to) ? array_values(array_unique(array_filter(array_map('trim', $to)))) : [trim((string)$to)];
        if (empty($recipients)) {
            return false;
        }
        $primaryTo = $recipients[0];

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $fromName . ' <' . $safeFrom . '>',
            'Reply-To: ' . $replyTo,
            'X-Mailer: Krosskhana Mail System'
        ];
        if (count($recipients) > 1) {
            $headers[] = 'Bcc: ' . implode(', ', array_slice($recipients, 1));
        }
        
        $headerStr = implode("\r\n", $headers);
        $encodedSubject = preg_match('/[^\x20-\x7E]/', (string)$subject)
            ? '=?UTF-8?B?' . base64_encode((string)$subject) . '?='
            : $subject;
        $result = @mail($primaryTo, $encodedSubject, $content, $headerStr, '-f' . $safeFrom);
        if (!$result) {
            $result = @mail($primaryTo, $encodedSubject, $content, $headerStr);
        }
        if ($result) {
            error_log("Email sent via PHP mail() to: " . implode(', ', $recipients));
        } else {
            error_log("Failed to send email via PHP mail() to: " . implode(', ', $recipients));
            if ($this->lastError === '') {
                $this->lastError = 'Native PHP mail() returned false.';
            }
        }
        return $result;
    }
    
    /**
     * Process email template with placeholders
     */
    public function processTemplate($template, $data) {
        $content = $template;
        
        // Replace basic placeholders
        foreach ($data as $key => $value) {
            $content = str_replace('{{' . $key . '}}', $value, $content);
        }
        
        // Add tracking pixel if tracking token is provided
        if (isset($data['tracking_token'])) {
            $trackingPixel = '<img src="' . $this->getTrackingUrl($data['tracking_token']) . '" width="1" height="1" style="display:none;">';
            $content = str_replace('</body>', $trackingPixel . '</body>', $content);
        }
        
        // Process links for click tracking
        if (isset($data['tracking_token'])) {
            $content = $this->processLinksForTracking($content, $data['tracking_token']);
        }
        
        return $content;
    }
    
    /**
     * Get tracking URL for email opens
     */
    private function getTrackingUrl($token) {
        $baseUrl = $this->getBaseUrl();
        return $baseUrl . '/admin/tracking.php?token=' . urlencode($token);
    }
    
    /**
     * Process links for click tracking
     */
    private function processLinksForTracking($content, $token) {
        $baseUrl = $this->getBaseUrl();
        
        // Replace href on trackable links while preserving inline styles and other attributes
        $pattern = '/<a\b([^>]*?)\bhref=(["\'])([^"\']+)\2([^>]*)>/i';
        $content = preg_replace_callback($pattern, function($matches) use ($baseUrl, $token) {
            $beforeHref = $matches[1];
            $quote = $matches[2];
            $originalUrl = $matches[3];
            $afterHref = $matches[4];
            
            // Skip tracking links, unsubscribe links, anchor jumps, and mailto/tel links
            if (
                strpos($originalUrl, 'tracking.php') !== false ||
                strpos($originalUrl, 'unsubscribe') !== false ||
                stripos($originalUrl, 'mailto:') === 0 ||
                stripos($originalUrl, 'tel:') === 0 ||
                strpos($originalUrl, '#') === 0
            ) {
                return $matches[0];
            }
            
            $trackingUrl = $baseUrl . '/admin/tracking.php?click=1&token=' . urlencode($token) . '&url=' . urlencode($originalUrl);
            return '<a' . $beforeHref . 'href=' . $quote . $trackingUrl . $quote . $afterHref . '>';
        }, $content);
        
        return $content;
    }
    
    /**
     * Get base URL for tracking
     */
    private function getBaseUrl() {
        if (defined('SITE_URL') && SITE_URL !== '') {
            return rtrim(SITE_URL, '/');
        }
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host;
    }
    
    /**
     * Check if email settings are configured
     */
    public function isConfigured() {
        return !empty($this->settings['smtp_host']) || !empty($this->settings['from_email']);
    }
    
    /**
     * Get email settings
     */
    public function getSettings() {
        return $this->settings;
    }
    
    /**
     * Update email settings
     */
    public function updateSettings($newSettings) {
        foreach ($newSettings as $key => $value) {
            $stmt = $this->pdo->prepare("UPDATE email_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$value, $key]);
        }
        $this->loadSettings(); // Reload settings
    }

    private function getSettingValue($key, $fallback = null) {
        $value = $this->settings[$key] ?? null;
        if ($value === null) {
            return $fallback;
        }

        if (is_string($value) && trim($value) === '') {
            return $fallback;
        }

        return $value;
    }
    
    /**
     * Test email configuration
     */
    public function testConfiguration($testEmail = 'info@krosskhana.org') {
        $subject = 'Email Configuration Test - ' . date('H:i:s');
        $inner = '<p style="color:#e5e5e5;">This is a test email from <strong style="color:#ffffff;">Krosskhana Motorsports</strong> to verify your SMTP configuration, branding, and social links are delivering cleanly.</p>';
        $content = getCompleteEmailTemplate('Email Configuration Test', $inner);
        
        return $this->sendEmail($testEmail, $subject, $content);
    }
}

/**
 * Helper function to send campaign email
 */
function sendCampaignEmail($pdo, $recipient, $campaign, $trackingToken) {
    $emailHelper = new EmailHelper($pdo);
    
    // Prepare email data
    $emailData = [
        'name' => $recipient['name'] ?? '',
        'email' => $recipient['email'],
        'subject' => $campaign['subject'],
        'tracking_token' => $trackingToken,
        'unsubscribe_url' => getUnsubscribeUrl($recipient['email']),
        'web_version_url' => getWebVersionUrl($campaign['id'])
    ];
    
    // Use professional template
    $emailContent = getCampaignTemplate($campaign['subject'], $campaign['content']);
    
    // Process template with tracking
    $emailContent = $emailHelper->processTemplate($emailContent, $emailData);
    
    // Send email
    return $emailHelper->sendEmail(
        $recipient['email'],
        $campaign['subject'],
        $emailContent
    );
}

/**
 * Get unsubscribe URL
 */
function getUnsubscribeUrl($email) {
    $baseUrl = getEmailBaseUrl();
    return $baseUrl . '/unsubscribe.php?email=' . urlencode($email);
}

/**
 * Get web version URL
 */
function getWebVersionUrl($campaignId) {
    $baseUrl = getEmailBaseUrl();
    return $baseUrl . '/campaign-view.php?id=' . $campaignId;
}

/**
 * Get base URL for email functions
 */
function getEmailBaseUrl() {
    if (defined('SITE_URL') && SITE_URL !== '') {
        return rtrim(SITE_URL, '/');
    }
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $protocol . '://' . $host;
}
?>
