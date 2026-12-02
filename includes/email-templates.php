<?php
/**
 * Email Templates for Krosskhana Motorsports
 * Deliberate dark monochrome + motorsport crimson design with Orbitron/Poppins typography,
 * Krosskhana logo, and official social links on every email.
 */

/**
 * Resolve publicly reachable logo URL for email clients.
 */
function getEmailLogoUrl() {
    if (defined('SITE_URL') && SITE_URL !== '' && stripos(SITE_URL, 'localhost') === false && stripos(SITE_URL, '127.0.0.1') === false) {
        return rtrim(SITE_URL, '/') . '/assets/logos/Krosskhana-02.png';
    }
    return 'https://krosskhana.org/assets/logos/Krosskhana-02.png';
}

/**
 * Get complete email template with Krosskhana header, logo, content, socials, and footer
 */
function getCompleteEmailTemplate($title, $content, $ticketNumber = null) {
    $template = getEmailHeader($title);

    if ($ticketNumber) {
        $template .= getTicketNumberSection($ticketNumber);
    }

    $template .= $content . getEmailFooter();
    return $template;
}

/**
 * Get email header with Krosskhana branding, Orbitron/Poppins fonts, and logo
 */
function getEmailHeader($title) {
    $logoUrl = htmlspecialchars(getEmailLogoUrl(), ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars((string)$title, ENT_QUOTES, 'UTF-8');

    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . $safeTitle . '</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Orbitron:wght@600;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap");
        body { font-family: "Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.65; color: #e5e5e5; margin: 0; padding: 0; background-color: #050505; }
        h1, h2, h3, h4, .font-orbitron { font-family: "Orbitron", "Poppins", "Segoe UI", Arial, sans-serif; letter-spacing: 0.03em; }
        a { color: #f87171; }
        .kk-shell { width: 100%; background-color: #050505; padding: 28px 12px; }
        .kk-container { max-width: 620px; margin: 0 auto; background-color: #0f1014; border: 1px solid #262626; border-radius: 16px; overflow: hidden; }
        .kk-content { padding: 34px 30px; color: #e5e5e5; font-size: 15px; line-height: 1.7; }
        .kk-content p { color: #d4d4d4; margin: 0 0 16px 0; }
        .kk-content h2, .kk-content h3, .kk-content h4 { color: #ffffff; margin: 22px 0 10px 0; }
        .kk-content ul, .kk-content ol { color: #d4d4d4; padding-left: 20px; margin: 0 0 18px 0; }
        .kk-content li { margin-bottom: 8px; }
        .button { display: inline-block; background-color: #dc2626; color: #ffffff !important; padding: 13px 28px; text-decoration: none; border-radius: 10px; font-weight: 700; font-family: "Orbitron", "Poppins", Arial, sans-serif; font-size: 13px; letter-spacing: 0.06em; text-transform: uppercase; }
        .highlight { background-color: #171920; border: 1px solid #2a2d37; border-left: 4px solid #dc2626; padding: 20px; border-radius: 10px; margin: 22px 0; color: #e5e5e5; }
        .ticket-section { background-color: #171920; border: 1px dashed #dc2626; border-radius: 12px; padding: 20px; margin: 0 0 24px 0; text-align: center; }
        .ticket-number { font-size: 24px; font-weight: 800; color: #ffffff; font-family: "Orbitron", monospace; letter-spacing: 0.1em; margin: 8px 0; }
        @media only screen and (max-width: 600px) {
            .kk-shell { padding: 12px 6px !important; }
            .kk-content { padding: 24px 18px !important; }
            .kk-header { padding: 26px 18px 22px 18px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#050505; color:#e5e5e5; font-family:\'Poppins\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="kk-shell" style="width:100%; background-color:#050505; padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0" class="kk-container" style="width:100%; max-width:620px; margin:0 auto; background-color:#0f1014; border:1px solid #262626; border-radius:16px; overflow:hidden;">
                    <!-- Top Motorsport Crimson Accent Bar -->
                    <tr>
                        <td style="height:4px; background-color:#dc2626; font-size:0; line-height:0;">&nbsp;</td>
                    </tr>
                    <!-- Header with Logo -->
                    <tr>
                        <td align="center" class="kk-header" style="background-color:#000000; padding:32px 28px 24px 28px; border-bottom:1px solid #262626; text-align:center;">
                            <a href="https://krosskhana.org" target="_blank" style="text-decoration:none; display:inline-block;">
                                <img src="' . $logoUrl . '" alt="KROSSKHANA MOTORSPORTS" width="176" style="display:block; width:176px; max-width:100%; height:auto; margin:0 auto 14px auto; border:0; color:#ffffff; font-family:\'Orbitron\', Arial, sans-serif; font-weight:800; font-size:18px; letter-spacing:0.12em;">
                            </a>
                            <div style="font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:10px; font-weight:700; letter-spacing:0.22em; text-transform:uppercase; color:#dc2626; margin:0 0 8px 0;">
                                Krosskhana Motorsports
                            </div>
                            <h1 style="font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; color:#ffffff; margin:0; font-size:21px; font-weight:800; line-height:1.3; letter-spacing:0.03em;">
                                ' . $safeTitle . '
                            </h1>
                            <p style="font-family:\'Poppins\', Arial, sans-serif; color:#a3a3a3; margin:8px 0 0 0; font-size:12px; letter-spacing:0.04em;">
                                Fueling Culture. Driving Stories. Partnering for Impact.
                            </p>
                        </td>
                    </tr>
                    <!-- Main Content -->
                    <tr>
                        <td class="kk-content" style="padding:34px 30px; background-color:#0f1014; color:#e5e5e5; font-family:\'Poppins\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Arial, sans-serif; font-size:15px; line-height:1.7;">';
}

/**
 * Get ticket / reference number section
 */
function getTicketNumberSection($ticketNumber) {
    return '
    <div class="ticket-section" style="background-color:#171920; border:1px dashed #dc2626; border-radius:12px; padding:18px 20px; margin:0 0 24px 0; text-align:center;">
        <div style="font-family:\'Orbitron\', Arial, sans-serif; font-size:11px; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:#a3a3a3; margin:0 0 6px 0;">Reference Code</div>
        <div class="ticket-number" style="font-family:\'Orbitron\', monospace; font-size:22px; font-weight:800; color:#ffffff; letter-spacing:0.12em; margin:4px 0;">' . htmlspecialchars((string)$ticketNumber, ENT_QUOTES, 'UTF-8') . '</div>
        <p style="margin:6px 0 0 0; font-size:12px; color:#737373;">Keep this reference code for your records</p>
    </div>';
}

/**
 * Get email footer with Krosskhana social media links & brand signature
 */
function getEmailFooter() {
    $year = date('Y');
    return '
                        </td>
                    </tr>
                    <!-- Socials & Footer -->
                    <tr>
                        <td align="center" style="background-color:#08090c; padding:28px 24px; border-top:1px solid #262626; text-align:center;">
                            <div style="font-family:\'Orbitron\', Arial, sans-serif; font-size:11px; font-weight:700; letter-spacing:0.2em; text-transform:uppercase; color:#a3a3a3; margin:0 0 14px 0;">
                                Follow The Movement
                            </div>
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 20px auto;">
                                <tr>
                                    <td style="padding:0 5px;">
                                        <a href="https://www.instagram.com/krosskhana/" target="_blank" style="display:inline-block; background-color:#171920; border:1px solid #333742; color:#ffffff; text-decoration:none; padding:9px 16px; border-radius:999px; font-family:\'Poppins\', Arial, sans-serif; font-size:12px; font-weight:600;">
                                            Instagram
                                        </a>
                                    </td>
                                    <td style="padding:0 5px;">
                                        <a href="https://www.tiktok.com/@krosskhana" target="_blank" style="display:inline-block; background-color:#171920; border:1px solid #333742; color:#ffffff; text-decoration:none; padding:9px 16px; border-radius:999px; font-family:\'Poppins\', Arial, sans-serif; font-size:12px; font-weight:600;">
                                            TikTok
                                        </a>
                                    </td>
                                    <td style="padding:0 5px;">
                                        <a href="https://krosskhana.org" target="_blank" style="display:inline-block; background-color:#171920; border:1px solid #dc2626; color:#ffffff; text-decoration:none; padding:9px 16px; border-radius:999px; font-family:\'Poppins\', Arial, sans-serif; font-size:12px; font-weight:600;">
                                            krosskhana.org
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="font-family:\'Orbitron\', Arial, sans-serif; color:#ffffff; font-size:12px; font-weight:700; letter-spacing:0.1em; margin:0 0 6px 0;">
                                KROSSKHANA MOTORSPORTS
                            </p>
                            <p style="font-family:\'Poppins\', Arial, sans-serif; color:#a3a3a3; font-size:12px; margin:0 0 12px 0;">
                                Where automotive culture meets artistic expression &bull; Abuja, Nigeria
                            </p>
                            <p style="font-family:\'Poppins\', Arial, sans-serif; color:#737373; font-size:11px; line-height:1.6; margin:0;">
                                Questions? Reach us at <a href="mailto:info@krosskhana.org" style="color:#d4d4d4; text-decoration:underline;">info@krosskhana.org</a><br>
                                &copy; ' . $year . ' Krosskhana Motorsports. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
}

/**
 * Get welcome template for newsletter subscribers
 */
function getWelcomeTemplate($firstName, $welcomeMessage) {
    $safeName = htmlspecialchars((string)$firstName, ENT_QUOTES, 'UTF-8');
    $safeMsg = htmlspecialchars((string)$welcomeMessage, ENT_QUOTES, 'UTF-8');

    $content = '
    <div style="text-align:center; margin-bottom:26px;">
        <span style="display:inline-block; background-color:#dc2626; color:#ffffff; font-family:\'Orbitron\', Arial, sans-serif; font-size:10px; font-weight:800; letter-spacing:0.16em; text-transform:uppercase; padding:5px 12px; border-radius:999px;">
            Official Crew
        </span>
        <h2 style="font-family:\'Orbitron\', Arial, sans-serif; color:#ffffff; margin:14px 0 8px 0; font-size:24px; font-weight:800;">
            Welcome to Krosskhana, ' . $safeName . '!
        </h2>
        <p style="color:#d4d4d4; font-size:15px; margin:0;">' . $safeMsg . '</p>
    </div>

    <div style="background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; border-radius:12px; padding:22px; margin:22px 0;">
        <h3 style="font-family:\'Orbitron\', Arial, sans-serif; color:#ffffff; margin:0 0 12px 0; font-size:14px; text-transform:uppercase; letter-spacing:0.08em;">
            What You\'ll Receive
        </h3>
        <ul style="color:#d4d4d4; font-size:14px; line-height:1.8; margin:0; padding-left:18px;">
            <li>Early access to event tickets &amp; VIP paddock drops</li>
            <li>Race schedules, DJ lineups, and live track announcements</li>
            <li>Behind-the-scenes driver spotlights &amp; showcase highlights</li>
            <li>Exclusive partner activations and community giveaways</li>
        </ul>
    </div>

    <div style="text-align:center; margin:28px 0 10px 0;">
        <a href="https://krosskhana.org/event.php?slug=kojoauto-show-26" target="_blank" style="display:inline-block; background-color:#dc2626; color:#ffffff; font-family:\'Orbitron\', Arial, sans-serif; font-size:13px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:none; padding:14px 28px; border-radius:10px;">
            Explore Upcoming Events
        </a>
    </div>';

    return getCompleteEmailTemplate('Welcome to Krosskhana', $content);
}

/**
 * Get confirmation template for form submissions
 */
function getConfirmationTemplate($title, $content, $ticketNumber = null) {
    return getCompleteEmailTemplate($title, $content, $ticketNumber);
}

/**
 * Get campaign email template
 */
function getCampaignTemplate($title, $content) {
    $wrappedContent = '<div style="color:#e5e5e5; font-family:\'Poppins\', Arial, sans-serif; font-size:15px; line-height:1.7;">' . $content . '</div>';
    return getCompleteEmailTemplate($title, $wrappedContent);
}

/**
 * Get email template wrapper for admin notifications & invitations
 */
function getEmailTemplateWrapper($content, $title, $description = '') {
    return getCompleteEmailTemplate($title, $content);
}

/**
 * Get form data display for admin notifications
 */
function getFormDataDisplay($formData) {
    $html = '<div style="background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; padding:20px; border-radius:10px; margin:20px 0;">';
    $html .= '<h3 style="font-family:\'Orbitron\', Arial, sans-serif; margin:0 0 14px 0; color:#ffffff; font-size:14px; text-transform:uppercase; letter-spacing:0.08em;">Submission Details</h3>';

    foreach ($formData as $field => $value) {
        if (!empty($value)) {
            $html .= '<div style="margin-bottom:10px; font-size:14px;">';
            $html .= '<strong style="color:#a3a3a3;">' . htmlspecialchars((string)$field, ENT_QUOTES, 'UTF-8') . ':</strong> ';
            $html .= '<span style="color:#ffffff;">' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '</span>';
            $html .= '</div>';
        }
    }

    $html .= '</div>';
    return $html;
}

/**
 * Get simple email template (unified with Krosskhana branding)
 */
function getSimpleEmailTemplate($title, $content) {
    return getCompleteEmailTemplate($title, $content);
}
?>
