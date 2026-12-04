<?php
/**
 * Email Templates for Krosskhana Motorsports
 * Deliberate dark monochrome + motorsport crimson design with Orbitron/Poppins typography,
 * Krosskhana logo, inline-styled responsive blocks, and official social links on every email.
 */

/**
 * Safely escape text for HTML email output without double-encoding pre-sanitized entities.
 */
function escapeEmailHtml($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8', false);
}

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
 * Resolve publicly reachable site base URL for links in emails.
 */
function getEmailSiteUrl() {
    if (defined('SITE_URL') && SITE_URL !== '' && stripos(SITE_URL, 'localhost') === false && stripos(SITE_URL, '127.0.0.1') === false) {
        return rtrim(SITE_URL, '/');
    }
    return 'https://krosskhana.org';
}

/**
 * Get complete email template with Krosskhana header, logo, content, socials, and footer.
 */
function getCompleteEmailTemplate($title, $content, $ticketNumber = null, $preheader = '') {
    $template = getEmailHeader($title, $preheader);

    if ($ticketNumber) {
        $template .= getTicketNumberSection($ticketNumber);
    }

    $template .= $content . getEmailFooter();
    return $template;
}

/**
 * Get email header with Krosskhana branding, Orbitron/Poppins fonts, and logo.
 */
function getEmailHeader($title, $preheader = '') {
    $logoUrl = escapeEmailHtml(getEmailLogoUrl());
    $siteUrl = escapeEmailHtml(getEmailSiteUrl());
    $safeTitle = escapeEmailHtml($title);
    $safePreheader = escapeEmailHtml($preheader !== '' ? $preheader : $title . ' — Krosskhana Motorsports');

    return '<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="dark">
    <meta name="supported-color-schemes" content="dark">
    <title>' . $safeTitle . '</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Orbitron:wght@600;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap");
        body { font-family: "Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; line-height: 1.65; color: #e5e5e5; margin: 0; padding: 0; background-color: #050505; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        h1, h2, h3, h4, .font-orbitron { font-family: "Orbitron", "Poppins", "Segoe UI", Arial, sans-serif; letter-spacing: 0.03em; }
        a { color: #f87171; }
        table { border-collapse: collapse; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { border: 0; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        .kk-shell { width: 100%; background-color: #050505; padding: 28px 12px; }
        .kk-container { width: 100%; max-width: 620px; margin: 0 auto; background-color: #0f1014; border: 1px solid #262626; border-radius: 16px; overflow: hidden; }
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
            .kk-footer { padding: 24px 16px !important; }
            .kk-btn { display: block !important; width: auto !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#050505; color:#e5e5e5; font-family:\'Poppins\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Arial, sans-serif;">
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#050505; opacity:0;">
        ' . $safePreheader . '&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="kk-shell" style="width:100%; background-color:#050505; padding:28px 12px;">
        <tr>
            <td align="center" style="padding:0;">
                <!--[if mso]><table role="presentation" width="620" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="kk-container" style="width:100%; max-width:620px; margin:0 auto; background-color:#0f1014; border:1px solid #262626; border-radius:16px; overflow:hidden;">
                    <!-- Top Motorsport Crimson Accent Bar -->
                    <tr>
                        <td style="height:4px; background-color:#dc2626; font-size:0; line-height:0;">&nbsp;</td>
                    </tr>
                    <!-- Header with Logo -->
                    <tr>
                        <td align="center" class="kk-header" style="background-color:#000000; padding:32px 28px 24px 28px; border-bottom:1px solid #262626; text-align:center;">
                            <a href="' . $siteUrl . '" target="_blank" style="text-decoration:none; display:inline-block;">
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
 * Get ticket / reference number section.
 */
function getTicketNumberSection($ticketNumber) {
    return '
    <div class="ticket-section" style="background-color:#171920; border:1px dashed #dc2626; border-radius:12px; padding:18px 20px; margin:0 0 24px 0; text-align:center;">
        <div style="font-family:\'Orbitron\', Arial, sans-serif; font-size:11px; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:#a3a3a3; margin:0 0 6px 0;">Reference Code</div>
        <div class="ticket-number" style="font-family:\'Orbitron\', monospace; font-size:22px; font-weight:800; color:#ffffff; letter-spacing:0.12em; margin:4px 0;">' . escapeEmailHtml($ticketNumber) . '</div>
        <p style="margin:6px 0 0 0; font-size:12px; color:#737373;">Keep this reference code for your records</p>
    </div>';
}

/**
 * Get email footer with Krosskhana social media links & brand signature.
 */
function getEmailFooter() {
    $year = date('Y');
    $siteUrl = escapeEmailHtml(getEmailSiteUrl());

    return '
                        </td>
                    </tr>
                    <!-- Socials & Footer -->
                    <tr>
                        <td align="center" class="kk-footer" style="background-color:#08090c; padding:28px 24px; border-top:1px solid #262626; text-align:center;">
                            <div style="font-family:\'Orbitron\', Arial, sans-serif; font-size:11px; font-weight:700; letter-spacing:0.2em; text-transform:uppercase; color:#a3a3a3; margin:0 0 14px 0;">
                                Follow The Movement
                            </div>
                            <div style="margin:0 auto 18px auto; text-align:center;">
                                <a href="https://www.instagram.com/krosskhana/" target="_blank" style="display:inline-block; background-color:#171920; border:1px solid #333742; color:#ffffff; text-decoration:none; padding:9px 16px; border-radius:999px; font-family:\'Poppins\', Arial, sans-serif; font-size:12px; font-weight:600; margin:4px 4px;">
                                    Instagram
                                </a>
                                <a href="https://www.tiktok.com/@krosskhana" target="_blank" style="display:inline-block; background-color:#171920; border:1px solid #333742; color:#ffffff; text-decoration:none; padding:9px 16px; border-radius:999px; font-family:\'Poppins\', Arial, sans-serif; font-size:12px; font-weight:600; margin:4px 4px;">
                                    TikTok
                                </a>
                                <a href="' . $siteUrl . '" target="_blank" style="display:inline-block; background-color:#171920; border:1px solid #dc2626; color:#ffffff; text-decoration:none; padding:9px 16px; border-radius:999px; font-family:\'Poppins\', Arial, sans-serif; font-size:12px; font-weight:600; margin:4px 4px;">
                                    krosskhana.org
                                </a>
                            </div>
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
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>';
}

/**
 * Render a centered crimson pill badge for hero/header intros inside the email body.
 */
function getEmailBadgeHtml($label) {
    return '<span style="display:inline-block; background-color:#dc2626; color:#ffffff; font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:10px; font-weight:800; letter-spacing:0.16em; text-transform:uppercase; padding:5px 12px; border-radius:999px;">'
        . escapeEmailHtml($label)
        . '</span>';
}

/**
 * Render a consistent uppercase Orbitron section heading inside the email body.
 */
function getEmailSectionHeadingHtml($text) {
    return '<h3 style="font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; color:#ffffff; margin:22px 0 10px 0; font-size:13px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">'
        . escapeEmailHtml($text)
        . '</h3>';
}

/**
 * Render an inline-styled CTA button.
 */
function getEmailButtonHtml($url, $label, $variant = 'primary') {
    $safeUrl = escapeEmailHtml($url);
    $safeLabel = escapeEmailHtml($label);

    if ($variant === 'secondary') {
        $style = 'display:inline-block; background-color:#171920; border:1px solid #3f3f46; color:#ffffff; font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:12px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:none; padding:13px 24px; border-radius:10px; margin:5px 5px;';
    } else {
        $style = 'display:inline-block; background-color:#dc2626; border:1px solid #dc2626; color:#ffffff; font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:12px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:none; padding:13px 26px; border-radius:10px; margin:5px 5px;';
    }

    return '<a href="' . $safeUrl . '" target="_blank" class="kk-btn" style="' . $style . '">' . $safeLabel . '</a>';
}

/**
 * Render one or more CTA buttons centered with clean wrapping spacing.
 *
 * @param array $buttons Array of ['url' => ..., 'label' => ..., 'variant' => 'primary'|'secondary']
 */
function getEmailButtonGroupHtml(array $buttons) {
    if (empty($buttons)) {
        return '';
    }

    $html = '<div style="text-align:center; margin:26px 0 10px 0;">';
    foreach ($buttons as $btn) {
        if (empty($btn['url']) || empty($btn['label'])) {
            continue;
        }
        $html .= getEmailButtonHtml($btn['url'], $btn['label'], $btn['variant'] ?? 'primary');
    }
    $html .= '</div>';
    return $html;
}

/**
 * Render a dark callout card (either crimson left-accent or muted inset message box).
 */
function getEmailCalloutHtml($heading, $bodyHtml, $variant = 'accent') {
    if ($variant === 'muted') {
        $boxStyle = 'background-color:#13151b; border:1px solid #262626; border-radius:10px; padding:18px 20px; margin:16px 0; color:#d4d4d4; font-family:\'Poppins\', Arial, sans-serif; font-size:14px; line-height:1.7;';
    } else {
        $boxStyle = 'background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; border-radius:10px; padding:20px; margin:20px 0; color:#e5e5e5; font-family:\'Poppins\', Arial, sans-serif; font-size:14px; line-height:1.7;';
    }

    $html = '<div style="' . $boxStyle . '">';
    if ($heading !== '') {
        $html .= '<h3 style="font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; margin:0 0 12px 0; color:#ffffff; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em;">'
            . escapeEmailHtml($heading)
            . '</h3>';
    }
    $html .= $bodyHtml . '</div>';
    return $html;
}

/**
 * Render a compact stat / summary card (e.g. total active subscribers).
 */
function getEmailStatBoxHtml($label, $value, $note = '') {
    $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; background-color:#13151b; border:1px solid #262626; border-radius:10px; margin:18px 0;">
        <tr>
            <td style="padding:14px 18px; vertical-align:middle;">
                <div style="font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:10px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:#a3a3a3;">' . escapeEmailHtml($label) . '</div>';
    if ($note !== '') {
        $html .= '<div style="font-family:\'Poppins\', Arial, sans-serif; font-size:12px; color:#737373; margin-top:2px;">' . escapeEmailHtml($note) . '</div>';
    }
    $html .= '</td>
            <td align="right" style="padding:14px 18px; vertical-align:middle; text-align:right;">
                <span style="display:inline-block; background-color:#171920; border:1px solid #dc2626; color:#ffffff; font-family:\'Orbitron\', Arial, sans-serif; font-size:18px; font-weight:800; padding:6px 14px; border-radius:8px;">' . escapeEmailHtml($value) . '</span>
            </td>
        </tr>
    </table>';
    return $html;
}

/**
 * Get welcome template for newsletter subscribers.
 */
function getWelcomeTemplate($firstName, $welcomeMessage) {
    $safeName = escapeEmailHtml($firstName);
    $safeMsg = escapeEmailHtml($welcomeMessage);
    $siteUrl = getEmailSiteUrl();

    $listHtml = '<ul style="color:#d4d4d4; font-size:14px; line-height:1.8; margin:0; padding-left:18px;">
        <li style="margin-bottom:6px;">Early access to event tickets &amp; VIP paddock drops</li>
        <li style="margin-bottom:6px;">Race schedules, DJ lineups, and live track announcements</li>
        <li style="margin-bottom:6px;">Behind-the-scenes driver spotlights &amp; showcase highlights</li>
        <li style="margin-bottom:0;">Exclusive partner activations and community giveaways</li>
    </ul>';

    $content = '
    <div style="text-align:center; margin-bottom:24px;">
        ' . getEmailBadgeHtml('Official Crew') . '
        <h2 style="font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; color:#ffffff; margin:14px 0 8px 0; font-size:23px; font-weight:800; line-height:1.3;">
            Welcome to Krosskhana, ' . $safeName . '!
        </h2>
        <p style="color:#d4d4d4; font-size:15px; margin:0;">' . $safeMsg . '</p>
    </div>
    ' . getEmailCalloutHtml("What You'll Receive", $listHtml, 'accent') . '
    ' . getEmailButtonGroupHtml([
        ['url' => $siteUrl . '/event.php?slug=kojoauto-show-26', 'label' => 'Explore Upcoming Events', 'variant' => 'primary']
    ]);

    return getCompleteEmailTemplate('Welcome to Krosskhana', $content, null, 'Welcome to the Krosskhana Motorsports community, ' . $firstName . '!');
}

/**
 * Get confirmation template for form submissions.
 */
function getConfirmationTemplate($title, $content, $ticketNumber = null) {
    return getCompleteEmailTemplate($title, $content, $ticketNumber);
}

/**
 * Normalize rich HTML fragments (such as Quill campaign content) with safe inline styles
 * so dark-theme formatting holds up even in email clients that strip <style> blocks.
 */
function normalizeEmailBodyHtml($html) {
    $styleDefaults = [
        'p'          => 'color:#d4d4d4; font-family:\'Poppins\', Arial, sans-serif; font-size:15px; line-height:1.7; margin:0 0 16px 0;',
        'h1'         => 'color:#ffffff; font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:22px; font-weight:800; line-height:1.3; margin:22px 0 10px 0;',
        'h2'         => 'color:#ffffff; font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:18px; font-weight:700; line-height:1.35; margin:20px 0 10px 0;',
        'h3'         => 'color:#ffffff; font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:15px; font-weight:700; line-height:1.4; margin:18px 0 8px 0;',
        'h4'         => 'color:#ffffff; font-family:\'Orbitron\', \'Poppins\', Arial, sans-serif; font-size:14px; font-weight:700; line-height:1.4; margin:16px 0 8px 0;',
        'ul'         => 'color:#d4d4d4; font-family:\'Poppins\', Arial, sans-serif; font-size:15px; line-height:1.7; padding-left:20px; margin:0 0 16px 0;',
        'ol'         => 'color:#d4d4d4; font-family:\'Poppins\', Arial, sans-serif; font-size:15px; line-height:1.7; padding-left:20px; margin:0 0 16px 0;',
        'li'         => 'color:#d4d4d4; margin-bottom:8px;',
        'blockquote' => 'background-color:#171920; border-left:4px solid #dc2626; padding:14px 18px; margin:16px 0; color:#e5e5e5; border-radius:8px;',
        'a'          => 'color:#f87171; text-decoration:underline;',
    ];

    return preg_replace_callback('/<(p|h1|h2|h3|h4|ul|ol|li|blockquote|a)(\s+[^>]*)?>/i', function ($matches) use ($styleDefaults) {
        $tag = strtolower($matches[1]);
        $attrs = $matches[2] ?? '';
        if (stripos($attrs, 'style=') !== false) {
            return $matches[0];
        }
        return '<' . $matches[1] . $attrs . ' style="' . $styleDefaults[$tag] . '">';
    }, (string)$html);
}

/**
 * Get campaign email template.
 */
function getCampaignTemplate($title, $content) {
    $normalized = normalizeEmailBodyHtml($content);
    $wrappedContent = '<div style="color:#e5e5e5; font-family:\'Poppins\', Arial, sans-serif; font-size:15px; line-height:1.7;">' . $normalized . '</div>';
    return getCompleteEmailTemplate($title, $wrappedContent);
}

/**
 * Get email template wrapper for admin notifications & invitations.
 */
function getEmailTemplateWrapper($content, $title, $description = '') {
    return getCompleteEmailTemplate($title, $content, null, $description);
}

/**
 * Get form / record data display card for notifications.
 */
function getFormDataDisplay($formData, $heading = 'Submission Details') {
    $rowsHtml = '';
    $entries = [];

    foreach ((array)$formData as $field => $value) {
        if ($value !== null && $value !== '') {
            $entries[(string)$field] = (string)$value;
        }
    }

    $total = count($entries);
    $index = 0;

    foreach ($entries as $field => $value) {
        $index++;
        $borderStyle = ($index < $total) ? 'border-bottom:1px solid #232632;' : '';
        $isEmail = filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
        $safeValue = escapeEmailHtml($value);
        $renderedValue = $isEmail
            ? '<a href="mailto:' . $safeValue . '" style="color:#f87171; text-decoration:none; word-break:break-word;">' . $safeValue . '</a>'
            : nl2br($safeValue);

        $rowsHtml .= '<tr>
            <td style="padding:10px 12px 10px 0; color:#a3a3a3; font-family:\'Poppins\', Arial, sans-serif; font-size:13px; font-weight:600; width:140px; vertical-align:top; ' . $borderStyle . '">' . escapeEmailHtml($field) . ':</td>
            <td style="padding:10px 0; color:#ffffff; font-family:\'Poppins\', Arial, sans-serif; font-size:14px; vertical-align:top; word-break:break-word; ' . $borderStyle . '">' . $renderedValue . '</td>
        </tr>';
    }

    if ($rowsHtml === '') {
        $rowsHtml = '<tr><td style="padding:8px 0; color:#a3a3a3; font-size:14px;">No details provided.</td></tr>';
    }

    $tableHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; border-collapse:collapse;">' . $rowsHtml . '</table>';
    return getEmailCalloutHtml($heading, $tableHtml, 'accent');
}

/**
 * Get simple email template (unified with Krosskhana branding).
 */
function getSimpleEmailTemplate($title, $content) {
    return getCompleteEmailTemplate($title, $content);
}

/**
 * Convert HTML email content into clean plain-text AltBody (stripping <head>, <style>, <script>).
 */
function getEmailPlainText($html) {
    $text = (string)$html;
    $text = preg_replace('/<(head|style|script)\b[^>]*>.*?<\/\1>/is', '', $text);
    $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
    $text = preg_replace('/<\/(p|div|h1|h2|h3|h4|h5|h6|li|tr)>/i', "\n", $text);
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace("/[ \t]+/", ' ', $text);
    $text = preg_replace("/\n[ \t]+/", "\n", $text);
    $text = preg_replace("/\n{3,}/", "\n\n", $text);
    return trim($text);
}

/**
 * Predefined campaign templates used by admin/api/predefined-templates.php.
 */
function getPredefinedCampaignTemplates() {
    $siteUrl = getEmailSiteUrl();
    return [
        'newsletter' => [
            'name' => 'Monthly Crew Dispatch',
            'subject' => 'Krosskhana Crew Dispatch: Latest Track & Culture Updates',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">Here is everything happening inside the Krosskhana Motorsports paddock this month—upcoming showcases, driver features, and ways to pull up with the crew.</p>'
                . '<div style="background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; border-radius:10px; padding:18px; margin:18px 0;">'
                . '<h3 style="color:#ffffff; margin:0 0 10px 0; font-size:14px; text-transform:uppercase;">Highlights This Month</h3>'
                . '<ul style="color:#d4d4d4; margin:0; padding-left:18px;">'
                . '<li>Featured build &amp; driver spotlight from the Abuja paddock</li>'
                . '<li>Upcoming track schedule and live music lineup drops</li>'
                . '<li>Partner activations and community meet dates</li>'
                . '</ul></div>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">Visit Krosskhana</a></p>'
                . '<p style="color:#737373; font-size:12px;">You received this because you subscribed to Krosskhana updates. <a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
        'event_announcement' => [
            'name' => 'Event Announcement',
            'subject' => 'Official Announcement: Next Krosskhana Track & Music Experience',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">The grid is locked. Join us for our next flagship automotive culture and motorsport experience.</p>'
                . '<div style="background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; border-radius:10px; padding:18px; margin:18px 0;">'
                . '<h3 style="color:#ffffff; margin:0 0 10px 0; font-size:14px; text-transform:uppercase;">Event Details</h3>'
                . '<p style="color:#d4d4d4; margin:4px 0;"><strong style="color:#ffffff;">Event:</strong> [EVENT_NAME]</p>'
                . '<p style="color:#d4d4d4; margin:4px 0;"><strong style="color:#ffffff;">Date:</strong> [EVENT_DATE]</p>'
                . '<p style="color:#d4d4d4; margin:4px 0;"><strong style="color:#ffffff;">Location:</strong> [EVENT_LOCATION]</p>'
                . '</div>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '/event.php?slug=kojoauto-show-26" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">Get Event Details</a></p>'
                . '<p style="color:#737373; font-size:12px;"><a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
        'promotional' => [
            'name' => 'VIP Drop & Promo',
            'subject' => 'Exclusive Access for the Krosskhana Crew',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">As part of our official mailing list, you have early access to our latest pass and merch release.</p>'
                . '<div style="background-color:#171920; border:1px dashed #dc2626; border-radius:12px; padding:20px; margin:18px 0; text-align:center;">'
                . '<p style="color:#a3a3a3; font-size:12px; text-transform:uppercase; margin:0 0 6px 0;">Exclusive Offer</p>'
                . '<p style="color:#ffffff; font-size:18px; font-weight:700; margin:0 0 6px 0;">[OFFER_DETAILS]</p>'
                . '<p style="color:#f87171; font-size:14px; font-weight:700; margin:0;">Code: [PROMO_CODE] &bull; Valid until [EXPIRY_DATE]</p>'
                . '</div>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">Claim Access</a></p>'
                . '<p style="color:#737373; font-size:12px;"><a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
        'community_update' => [
            'name' => 'Community Spotlight',
            'subject' => 'Community Spotlight: Built for the Culture',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">Thank you for fueling the movement. Here is a closer look at the drivers, builders, and creatives pushing motorsport culture forward with Krosskhana.</p>'
                . '<p style="color:#d4d4d4;">[COMMUNITY_STORY]</p>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">Read More</a></p>'
                . '<p style="color:#737373; font-size:12px;"><a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
        'seasonal' => [
            'name' => 'Seasonal Dispatch',
            'subject' => 'Season Greetings from Krosskhana Motorsports',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">Wishing you high-revving energy and memorable drives this season from the entire Krosskhana crew.</p>'
                . '<p style="color:#d4d4d4;">[SEASONAL_MESSAGE]</p>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">Explore Krosskhana</a></p>'
                . '<p style="color:#737373; font-size:12px;"><a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
        'product_launch' => [
            'name' => 'Merch & Release Drop',
            'subject' => 'New Drop Live: Krosskhana Collection',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">Our newest release is officially live. Limited quantities—built for track days and after-hours culture.</p>'
                . '<p style="color:#d4d4d4;">[RELEASE_DETAILS]</p>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">View Release</a></p>'
                . '<p style="color:#737373; font-size:12px;"><a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
        'reminder' => [
            'name' => 'Event Reminder',
            'subject' => 'Reminder: Track Gates Open Soon',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">We are counting down to showtime. Here are your key arrival and schedule reminders so you do not miss a moment.</p>'
                . '<div style="background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; border-radius:10px; padding:18px; margin:18px 0;">'
                . '<p style="color:#d4d4d4; margin:4px 0;"><strong style="color:#ffffff;">Gates Open:</strong> [DOORS_TIME]</p>'
                . '<p style="color:#d4d4d4; margin:4px 0;"><strong style="color:#ffffff;">Venue:</strong> [VENUE_ADDRESS]</p>'
                . '</div>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '/event.php?slug=kojoauto-show-26" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">View Schedule</a></p>'
                . '<p style="color:#737373; font-size:12px;"><a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
        'feedback_request' => [
            'name' => 'Post-Event Feedback',
            'subject' => 'How Was Your Krosskhana Experience?',
            'content' => '<p style="color:#e5e5e5;">Hello <strong style="color:#ffffff;">{{name}}</strong>,</p>'
                . '<p style="color:#d4d4d4;">Thank you for pulling up to Krosskhana. Share a quick 1-minute review so we can make the next track experience even louder and smoother.</p>'
                . '<p style="text-align:center; margin:24px 0;"><a href="' . $siteUrl . '" style="display:inline-block; background-color:#dc2626; color:#ffffff; padding:12px 26px; text-decoration:none; border-radius:10px; font-weight:bold;">Share Feedback</a></p>'
                . '<p style="color:#737373; font-size:12px;"><a href="{{unsubscribe_url}}" style="color:#f87171;">Unsubscribe</a></p>',
        ],
    ];
}

/**
 * Get a single predefined campaign template by key.
 */
function getPredefinedTemplate($templateKey) {
    $templates = getPredefinedCampaignTemplates();
    return $templates[$templateKey] ?? null;
}
?>
