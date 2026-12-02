<?php
ob_start(); // Buffer output so PHP warnings/notices don't corrupt JSON
require_once __DIR__ . '/../includes/config.php';

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(['status' => 'error', 'message' => 'Invalid request method'], 405);
}

// Get form data
$partnershipType = sanitizeInput($_POST['partnership_type'] ?? '');
$brandCollaboration = $partnershipType === 'brand_collaboration' ? 1 : 0;
$vendorOpportunities = $partnershipType === 'vendor_opportunities' ? 1 : 0;
$mediaRepresentative = $partnershipType === 'media_representative' ? 1 : 0;

$company = sanitizeInput($_POST['company'] ?? '');
$contactPerson = sanitizeInput($_POST['contact_person'] ?? '');
$roleTitle = sanitizeInput($_POST['role_title'] ?? '');
$email = sanitizeInput($_POST['email'] ?? '');
$phone = sanitizeInput($_POST['phone'] ?? '');
$websiteSocial = sanitizeInput($_POST['website_social'] ?? '');

$primaryInterest = sanitizeInput($_POST['primary_interest'] ?? '');
$eventIntegration = $primaryInterest === 'event_integration' ? 1 : 0;
$productShowcase = $primaryInterest === 'product_showcase' ? 1 : 0;
$brandActivation = $primaryInterest === 'brand_activation' ? 1 : 0;
$contentCollaboration = $primaryInterest === 'content_collaboration' ? 1 : 0;
$rdDemonstration = $primaryInterest === 'rd_demonstration' ? 1 : 0;
$otherInterest = $primaryInterest === 'other' ? 1 : 0;
$otherInterestText = sanitizeInput($_POST['other_interest_text'] ?? '');

// Validate required fields
if (empty($company) || empty($contactPerson) || empty($roleTitle) || empty($email) || empty($phone)) {
    sendJSONResponse(['status' => 'error', 'message' => 'Company, contact person, role/title, email, and phone are required'], 400);
}

if (!validateEmail($email)) {
    sendJSONResponse(['status' => 'error', 'message' => 'Please enter a valid email address'], 400);
}

if (!$brandCollaboration && !$vendorOpportunities && !$mediaRepresentative) {
    sendJSONResponse(['status' => 'error', 'message' => 'Please select a partnership type'], 400);
}

if (!$eventIntegration && !$productShowcase && !$brandActivation && !$contentCollaboration && !$rdDemonstration && !$otherInterest) {
    sendJSONResponse(['status' => 'error', 'message' => 'Please select a primary interest'], 400);
}

// Get database connection
$pdo = getDBConnection();

if (!$pdo) {
    sendJSONResponse(['status' => 'error', 'message' => 'Database connection failed'], 500);
}

enforcePublicFormProtection($pdo, 'corporate', $_POST, 5, 600, 3);

try {
    // Check if duplicate submission within 2 minutes to prevent rapid spamming
    $stmt = $pdo->prepare("SELECT id FROM corporate_inquiries WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
    $stmt->execute([$email]);
    $recentDuplicate = $stmt->fetch();
    
    if ($recentDuplicate) {
        sendJSONResponse(['status' => 'error', 'message' => 'You have already submitted an inquiry recently. Please wait a moment before submitting another.'], 400);
    }
    
    // Insert new corporate inquiry
    $stmt = $pdo->prepare("
        INSERT INTO corporate_inquiries (
            brand_collaboration, vendor_opportunities, media_representative,
            company, contact_person, role_title, email, phone, website_social,
            event_integration, product_showcase, brand_activation, content_collaboration,
            rd_demonstration, other_interest, other_interest_text, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $brandCollaboration, $vendorOpportunities, $mediaRepresentative,
        $company, $contactPerson, $roleTitle, $email, $phone, $websiteSocial,
        $eventIntegration, $productShowcase, $brandActivation, $contentCollaboration,
        $rdDemonstration, $otherInterest, $otherInterestText
    ]);
    
    $inquiryId = $pdo->lastInsertId();
    
    // Send email notifications safely without blocking submission
    $emailResults = ['user_confirmation' => false, 'admin_notification' => false];
    try {
        $emailResults = sendCorporateFormNotifications([
            'id' => $inquiryId,
            'company' => $company,
            'contact_person' => $contactPerson,
            'role_title' => $roleTitle,
            'email' => $email,
            'phone' => $phone,
            'website_social' => $websiteSocial,
            'brand_collaboration' => $brandCollaboration,
            'vendor_opportunities' => $vendorOpportunities,
            'media_representative' => $mediaRepresentative,
            'event_integration' => $eventIntegration,
            'product_showcase' => $productShowcase,
            'brand_activation' => $brandActivation,
            'content_collaboration' => $contentCollaboration,
            'rd_demonstration' => $rdDemonstration,
            'other_interest' => $otherInterest,
            'other_interest_text' => $otherInterestText
        ]);
    } catch (Throwable $te) {
        error_log("Corporate form notification dispatch error: " . $te->getMessage());
    }
    
    // Log email results
    if ($emailResults['user_confirmation']) {
        error_log("Corporate form: User confirmation email sent to $email");
    }
    if ($emailResults['admin_notification']) {
        error_log("Corporate form: Admin notification email sent");
    }
    
    sendJSONResponse([
        'status' => 'success', 
        'message' => 'Thank you for your corporate partnership inquiry! We will review your information and contact you soon.'
    ]);
    
} catch (Throwable $e) {
    error_log("Corporate inquiry error: " . $e->getMessage());
    sendJSONResponse(['status' => 'error', 'message' => 'Failed to save inquiry: ' . $e->getMessage()], 500);
}

/**
 * Send corporate form email notifications
 */
function sendCorporateFormNotifications($formData) {
    $result = [
        'user_confirmation' => false,
        'admin_notification' => false
    ];
    
    try {
        require_once __DIR__ . '/../includes/email-helper.php';
        require_once __DIR__ . '/../includes/notification-config.php';
        $emailHelper = new EmailHelper(getDBConnection());
        $adminEmails = getAdminNotificationEmails(getDBConnection());
        
        // Send confirmation email to user
        if (isUserConfirmationsEnabled()) {
            $userSubject = 'Corporate Partnership Inquiry Received - Krosskhana';
            $userContent = createCorporateUserConfirmation($formData);
            $result['user_confirmation'] = $emailHelper->sendEmail(
                $formData['email'],
                $userSubject,
                $userContent,
                'Krosskhana Corporate Team',
                defined('FROM_EMAIL') ? FROM_EMAIL : 'info@krosskhana.org'
            );
        }
        
        // Send notification email to admin
        if (isAdminNotificationsEnabled()) {
            $adminSubject = 'New Corporate Partnership Inquiry - ' . $formData['company'];
            $adminContent = createCorporateAdminNotification($formData);
            foreach ($adminEmails as $adminEmail) {
                $result['admin_notification'] = $emailHelper->sendEmail(
                    $adminEmail,
                    $adminSubject,
                    $adminContent,
                    'Krosskhana System',
                    defined('FROM_EMAIL') ? FROM_EMAIL : 'info@krosskhana.org'
                ) || $result['admin_notification'];
            }
        }
        
    } catch (Exception $e) {
        error_log("Corporate form email error: " . $e->getMessage());
    }
    
    return $result;
}

/**
 * Create user confirmation email content
 */
function createCorporateUserConfirmation($formData) {
    $interests = [];
    if ($formData['brand_collaboration']) $interests[] = 'Brand Collaboration';
    if ($formData['vendor_opportunities']) $interests[] = 'Vendor Opportunities';
    if ($formData['media_representative']) $interests[] = 'Media Representation';
    if ($formData['event_integration']) $interests[] = 'Event Integration';
    if ($formData['product_showcase']) $interests[] = 'Product Showcase';
    if ($formData['brand_activation']) $interests[] = 'Brand Activation';
    if ($formData['content_collaboration']) $interests[] = 'Content Collaboration';
    if ($formData['rd_demonstration']) $interests[] = 'R&D Demonstration';
    if ($formData['other_interest']) $interests[] = 'Other Interest';
    
    $interestsList = !empty($interests) ? implode(', ', $interests) : 'General Inquiry';
    
    require_once __DIR__ . '/../includes/email-templates.php';
    $inner = "
        <p style='color:#e5e5e5;'>Dear <strong style='color:#ffffff;'>" . htmlspecialchars($formData['contact_person']) . "</strong>,</p>
        <p style='color:#d4d4d4;'>Thank you for your interest in partnering with Krosskhana Motorsports! We have received your corporate partnership inquiry and look forward to exploring collaboration opportunities.</p>
        <div style='background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; padding:20px; border-radius:10px; margin:20px 0;'>
            <h3 style='color:#ffffff; margin:0 0 12px 0; font-size:14px; text-transform:uppercase;'>Your Inquiry Details</h3>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Company:</strong> " . htmlspecialchars($formData['company']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Contact Person:</strong> " . htmlspecialchars($formData['contact_person']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Role:</strong> " . htmlspecialchars($formData['role_title'] ?: 'Not specified') . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Email:</strong> " . htmlspecialchars($formData['email']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Phone:</strong> " . htmlspecialchars($formData['phone']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Areas of Interest:</strong> " . htmlspecialchars($interestsList) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Submitted:</strong> " . date('F j, Y \a\t g:i A') . "</p>
        </div>
        <h3 style='color:#ffffff; font-size:14px; text-transform:uppercase;'>What Happens Next</h3>
        <ul style='color:#d4d4d4; line-height:1.7;'>
            <li>Our partnership team will review your inquiry within 24–48 hours</li>
            <li>We'll schedule an initial consultation call to discuss collaboration opportunities</li>
            <li>We'll share a customized partnership proposal aligned with your brand goals</li>
        </ul>
        <p style='color:#d4d4d4;'>Best regards,<br><strong style='color:#ffffff;'>The Krosskhana Partnership Team</strong></p>
    ";
    return getCompleteEmailTemplate('Corporate Partnership Inquiry Received', $inner);
}

/**
 * Create admin notification email content
 */
function createCorporateAdminNotification($formData) {
    $interests = [];
    if ($formData['brand_collaboration']) $interests[] = 'Brand Collaboration';
    if ($formData['vendor_opportunities']) $interests[] = 'Vendor Opportunities';
    if ($formData['media_representative']) $interests[] = 'Media Representation';
    if ($formData['event_integration']) $interests[] = 'Event Integration';
    if ($formData['product_showcase']) $interests[] = 'Product Showcase';
    if ($formData['brand_activation']) $interests[] = 'Brand Activation';
    if ($formData['content_collaboration']) $interests[] = 'Content Collaboration';
    if ($formData['rd_demonstration']) $interests[] = 'R&D Demonstration';
    if ($formData['other_interest']) $interests[] = 'Other Interest';
    
    $interestsList = !empty($interests) ? implode(', ', $interests) : 'General Inquiry';
    
    require_once __DIR__ . '/../includes/email-templates.php';
    $inner = "
        <p style='color:#d4d4d4;'><strong style='color:#ffffff;'>Inquiry ID:</strong> #" . $formData['id'] . " &bull; <strong style='color:#ffffff;'>Received:</strong> " . date('F j, Y \a\t g:i A') . "</p>
        <div style='background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; padding:20px; border-radius:10px; margin:20px 0;'>
            <h3 style='color:#ffffff; margin:0 0 12px 0; font-size:14px; text-transform:uppercase;'>Company Information</h3>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Company Name:</strong> " . htmlspecialchars($formData['company']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Contact Person:</strong> " . htmlspecialchars($formData['contact_person']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Role/Title:</strong> " . htmlspecialchars($formData['role_title'] ?: 'Not specified') . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Website/Social:</strong> " . htmlspecialchars($formData['website_social'] ?: 'Not provided') . "</p>
        </div>
        <div style='background-color:#171920; border:1px solid #2a2d37; padding:20px; border-radius:10px; margin:20px 0;'>
            <h3 style='color:#ffffff; margin:0 0 12px 0; font-size:14px; text-transform:uppercase;'>Contact &amp; Interests</h3>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Email:</strong> " . htmlspecialchars($formData['email']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Phone:</strong> " . htmlspecialchars($formData['phone']) . "</p>
            <p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Primary Interests:</strong> " . htmlspecialchars($interestsList) . "</p>
            " . ($formData['other_interest_text'] ? "<p style='color:#d4d4d4; margin:6px 0;'><strong style='color:#a3a3a3;'>Additional Details:</strong> " . htmlspecialchars($formData['other_interest_text']) . "</p>" : "") . "
        </div>
        <div style='margin:24px 0;'>
            <a href='https://krosskhana.org/admin/corporate.php' style='background-color:#dc2626; color:#ffffff; padding:12px 22px; text-decoration:none; border-radius:8px; font-weight:bold; display:inline-block;'>
                View in Admin Panel
            </a>
        </div>
    ";
    return getCompleteEmailTemplate('New Corporate Partnership Inquiry', $inner);
}
?>
