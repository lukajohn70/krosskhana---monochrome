<?php
/**
 * Email Utilities for Krosskhana Website
 * Uses PHPMailer with external SMTP service for reliable email delivery
 */

// Include PHPMailer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Include email templates
require_once __DIR__ . '/email-templates.php';

// Include functions for ticket generation
require_once __DIR__ . '/functions.php';

// Email Configuration - Now defined in config.php
// SMTP Configuration - Now defined in config.php

/**
 * Send email using PHPMailer with SMTP
 */
function sendEmail($to, $subject, $message, $isHTML = true) {
    // Check if PHPMailer is available
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;
            
            // Timeout settings to prevent hanging
            $mail->Timeout = 10; // 10 seconds timeout
            $mail->SMTPKeepAlive = false; // Don't keep connection alive
            
            // Recipients
            $mail->setFrom(FROM_EMAIL, FROM_NAME);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML($isHTML);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            if (!$isHTML) {
                $mail->AltBody = strip_tags($message);
            }
            
            $mail->send();
            error_log("Email sent successfully via SMTP to: " . $to);
            return true;
            
        } catch (Exception $e) {
            $errorInfo = isset($mail) && !empty($mail->ErrorInfo) ? $mail->ErrorInfo : $e->getMessage();
            error_log("SMTP failed for {$to}: {$errorInfo}. Attempting native mail() fallback...");
        }
    } else {
        error_log("PHPMailer not found. Attempting native mail() fallback...");
    }

    // Native PHP mail() fallback
    try {
        $fromEmail = defined('FROM_EMAIL') ? FROM_EMAIL : 'info@krosskhana.org';
        $fromName = defined('FROM_NAME') ? FROM_NAME : 'Krosskhana Motorsports';
        
        $headers = [];
        $headers[] = 'MIME-Version: 1.0';
        if ($isHTML) {
            $headers[] = 'Content-type: text/html; charset=utf-8';
        } else {
            $headers[] = 'Content-type: text/plain; charset=utf-8';
        }
        $headers[] = 'From: ' . $fromName . ' <' . $fromEmail . '>';
        $headers[] = 'Reply-To: ' . $fromEmail;
        $headers[] = 'X-Mailer: PHP/' . phpversion();

        $headerStr = implode("\r\n", $headers);
        $additionalParams = '-f' . $fromEmail;

        $sent = @mail($to, $subject, $message, $headerStr, $additionalParams);
        if (!$sent) {
            $sent = @mail($to, $subject, $message, $headerStr);
        }

        if ($sent) {
            error_log("Email sent successfully via native mail() to: " . $to);
            return true;
        } else {
            error_log("Native mail() also failed to send to: " . $to);
        }
    } catch (Throwable $nativeEx) {
        error_log("Native mail() exception: " . $nativeEx->getMessage());
    }

    return false;
}

/**
 * Send admin notification for form submissions
 */
function sendAdminNotification($formType, $formData) {
    $subject = "New $formType Submission - Krosskhana Website";
    
    // Generate ticket number
    $ticketNumber = generate_ticket_number();
    
    // Create content
    $content = '
    <div style="margin-bottom: 20px;">
        <h2 style="color: #ffffff; margin-bottom: 12px;">New ' . htmlspecialchars($formType) . ' Submission</h2>
        <p style="color: #a3a3a3; margin-bottom: 20px;">Received on ' . date('F j, Y \a\t g:i A') . '</p>
    </div>
    ' . getFormDataDisplay($formData) . '
    <div class="highlight">
        <p style="margin: 0; color: #ffffff;"><strong>Next Steps:</strong></p>
        <ul style="margin: 10px 0 0 0; padding-left: 20px; color: #d4d4d4;">
            <li>Review the submission details above</li>
            <li>Contact the client within 24 hours</li>
            <li>Update the client on status</li>
            <li>Use the reference code above for tracking</li>
        </ul>
    </div>';
    
    $message = getCompleteEmailTemplate("New $formType Submission", $content, $ticketNumber);
    
    return sendEmail(ADMIN_EMAIL, $subject, $message);
}

/**
 * Send confirmation email to user
 */
function sendConfirmationEmail($userEmail, $userName, $formType) {
    $subject = "Thank you for your $formType - Krosskhana";
    
    // Generate ticket number
    $ticketNumber = generate_ticket_number();
    
    // Create content
    $content = '
    <div style="margin-bottom: 20px;">
        <h2 style="color: #ffffff; margin-bottom: 12px;">Thank You!</h2>
        <p style="color: #e5e5e5; margin-bottom: 16px;">Dear <strong style="color:#ffffff;">' . htmlspecialchars($userName) . '</strong>,</p>
        <p style="color: #d4d4d4;">Thank you for your ' . htmlspecialchars($formType) . '. We have received your message and will get back to you within 24 hours.</p>
    </div>
    
    <div class="highlight">
        <p style="margin: 0; color: #ffffff;"><strong>What happens next?</strong></p>
        <ul style="margin: 10px 0 0 0; padding-left: 20px; color: #d4d4d4;">
            <li>Our team will review your submission</li>
            <li>We\'ll contact you within 24 hours</li>
            <li>We\'ll share next steps directly via email</li>
        </ul>
    </div>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="https://krosskhana.org" class="button">Visit Our Website</a>
    </div>
    
    <p style="color: #d4d4d4;">Best regards,<br><strong style="color: #ffffff;">The Krosskhana Team</strong></p>';
    
    $message = getCompleteEmailTemplate("Thank You!", $content, $ticketNumber);
    
    return sendEmail($userEmail, $subject, $message);
}

/**
 * Handle corporate partnership form email notifications
 */
function handleCorporatePartnershipEmail($company, $contactPerson, $roleTitle, $email, $phone, $websiteSocial, $partnershipType, $primaryInterest, $otherInterestText) {
    $formData = [
        'Company/Organization' => $company,
        'Contact Person' => $contactPerson,
        'Role/Title' => $roleTitle,
        'Email' => $email,
        'Phone' => $phone,
        'Website/Social' => $websiteSocial,
        'Partnership Type' => $partnershipType,
        'Primary Interest' => $primaryInterest,
        'Other Interest' => $otherInterestText
    ];
    
    $adminResult = sendAdminNotification('Corporate Partnership', $formData);
    $userResult = sendConfirmationEmail($email, $contactPerson, 'corporate partnership inquiry');
    
    return [
        'admin' => $adminResult,
        'user' => $userResult
    ];
}

/**
 * Handle sponsorship form email notifications
 */
function handleSponsorshipEmail($company, $contactPerson, $email, $phone, $sponsorshipType, $experienceLevel, $activationType, $investmentRange) {
    $formData = [
        'Company/Organization' => $company,
        'Contact Person' => $contactPerson,
        'Email' => $email,
        'Phone' => $phone,
        'Sponsorship Type' => $sponsorshipType,
        'Experience Level' => $experienceLevel,
        'Activation Type' => $activationType,
        'Investment Range' => $investmentRange
    ];
    
    $adminResult = sendAdminNotification('Sponsorship Inquiry', $formData);
    $userResult = sendConfirmationEmail($email, $contactPerson, 'sponsorship inquiry');
    
    return [
        'admin' => $adminResult,
        'user' => $userResult
    ];
}

/**
 * Handle racer registration form email notifications
 */
function handleRacerRegistrationEmail($firstName, $lastName, $email, $phone, $participationType, $racingExperience, $additionalInfo) {
    $formData = [
        'Name' => $firstName . ' ' . $lastName,
        'Email' => $email,
        'Phone' => $phone,
        'Participation Type' => $participationType,
        'Racing Experience' => $racingExperience,
        'Additional Information' => $additionalInfo
    ];
    
    $adminResult = sendAdminNotification('Racer Registration', $formData);
    $userResult = sendConfirmationEmail($email, $firstName . ' ' . $lastName, 'racer registration');
    
    return [
        'admin' => $adminResult,
        'user' => $userResult
    ];
}

/**
 * Handle contact form email notifications
 */
function handleContactFormEmail($name, $email, $subject, $message) {
    $formData = [
        'Name' => $name,
        'Email' => $email,
        'Subject' => $subject,
        'Message' => $message
    ];
    
    $adminResult = sendAdminNotification('Contact Form', $formData);
    $userResult = sendConfirmationEmail($email, $name, 'contact form submission');
    
    return [
        'admin' => $adminResult,
        'user' => $userResult
    ];
}

/**
 * Handle newsletter subscription email notifications
 */
function handleNewsletterSubscription($email, $firstName) {
    $adminResult = sendAdminNotification('Newsletter Subscription', [
        'Email' => $email,
        'First Name' => $firstName
    ]);
    $userResult = sendSubscriptionConfirmation($email, $firstName);
    
    return [
        'admin' => $adminResult,
        'user' => $userResult
    ];
}

/**
 * Send welcome email to new registered users
 */
function sendWelcomeEmail($userEmail, $userName, $role) {
    $subject = "Welcome to Krosskhana!";
    
    // Generate ticket number
    $ticketNumber = generate_ticket_number();
    
    // Create content
    $content = '
    <div style="margin-bottom: 20px;">
        <h2 style="color: #ffffff; margin-bottom: 12px;">Welcome to Krosskhana!</h2>
        <p style="color: #e5e5e5; margin-bottom: 16px;">Dear <strong style="color:#ffffff;">' . htmlspecialchars($userName) . '</strong>,</p>
        <p style="color: #d4d4d4;">Welcome to Krosskhana Motorsports! Your account has been successfully created as <strong style="color:#f87171;">' . htmlspecialchars($role) . '</strong>.</p>
    </div>
    
    <div class="highlight">
        <p style="margin: 0; color: #ffffff;"><strong>What you can do now:</strong></p>
        <ul style="margin: 10px 0 0 0; padding-left: 20px; color: #d4d4d4;">
            <li>Log in to your account</li>
            <li>Access exclusive motorsport &amp; lifestyle updates</li>
            <li>Connect with our team</li>
        </ul>
    </div>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="https://krosskhana.org" class="button">Get Started</a>
    </div>
    
    <p style="color: #a3a3a3;">If you have any questions, feel free to contact us anytime.</p>
    <p style="color: #d4d4d4;">Best regards,<br><strong style="color: #ffffff;">The Krosskhana Team</strong></p>';
    
    $message = getCompleteEmailTemplate("Welcome to Krosskhana!", $content, $ticketNumber);
    
    return sendEmail($userEmail, $subject, $message);
}

/**
 * Check if we're in development mode
 */
function isDevelopmentMode() {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    return in_array($host, ['localhost', '127.0.0.1', '::1']) || strpos($host, '.local') !== false;
}

/**
 * Development mode email logging (for testing without sending real emails)
 */
function logEmailInDevelopment($to, $subject, $message) {
    if (isDevelopmentMode()) {
        error_log("DEVELOPMENT MODE - Email would be sent:");
        error_log("To: " . $to);
        error_log("Subject: " . $subject);
        error_log("Message: " . $message);
        error_log("--- END EMAIL ---");
        return true;
    }
    return false;
}

/**
 * Send contact form reply email
 */
function sendContactReply($userEmail, $userName, $subject, $message, $ticketNumber = null) {
    $emailSubject = "Re: " . $subject;
    
    // Create content
    $content = '
    <div style="margin-bottom: 20px;">
        <h2 style="color: #ffffff; margin-bottom: 12px;">Response from Krosskhana</h2>
        <p style="color: #e5e5e5; margin-bottom: 16px;">Dear <strong style="color:#ffffff;">' . htmlspecialchars($userName) . '</strong>,</p>
        <p style="color: #d4d4d4;">Thank you for contacting Krosskhana Motorsports. Here is our response to your inquiry:</p>
    </div>';
    
    $content .= '
    <div class="highlight">
        <p style="margin: 0; color: #e5e5e5; line-height: 1.7;">' . nl2br(htmlspecialchars($message)) . '</p>
    </div>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="https://krosskhana.org" class="button">Visit Our Website</a>
    </div>
    
    <p style="color: #a3a3a3;">If you have any further questions, please don\'t hesitate to contact us.</p>
    <p style="color: #d4d4d4;">Best regards,<br><strong style="color: #ffffff;">The Krosskhana Team</strong></p>';
    
    $emailMessage = getCompleteEmailTemplate("Response from Krosskhana", $content, $ticketNumber);
    
    return sendEmail($userEmail, $emailSubject, $emailMessage);
}

/**
 * Send newsletter email to subscribers
 */
function sendNewsletterEmail($subscriberEmail, $firstName, $subject, $content) {
    // Personalize content
    $personalizedContent = str_replace('{{first_name}}', $firstName, $content);
    
    // Create email content
    $emailContent = '
    <div style="margin-bottom: 20px;">
        <h2 style="color: #ffffff; margin-bottom: 12px;">' . htmlspecialchars($subject) . '</h2>
        <p style="color: #e5e5e5; margin-bottom: 16px;">Dear <strong style="color:#ffffff;">' . htmlspecialchars($firstName) . '</strong>,</p>
    </div>
    
    <div style="color: #d4d4d4; line-height: 1.7;">
        ' . $personalizedContent . '
    </div>
    
    <div style="text-align: center; margin: 30px 0;">
        <a href="https://krosskhana.org" class="button">Visit Krosskhana</a>
    </div>
    
    <div style="border-top: 1px solid #262626; padding-top: 18px; margin-top: 28px;">
        <p style="color: #737373; font-size: 12px;">
            You received this email because you subscribed to the Krosskhana mailing list.<br>
            <a href="https://krosskhana.org/unsubscribe.php?email=' . urlencode($subscriberEmail) . '" style="color: #f87171;">Unsubscribe</a>
        </p>
    </div>';
    
    $emailMessage = getCompleteEmailTemplate($subject, $emailContent);
    
    return sendEmail($subscriberEmail, $subject, $emailMessage);
}

/**
 * Send subscription confirmation email
 */
function sendSubscriptionConfirmation($email, $firstName) {
    return sendEmail($email, "Welcome to Krosskhana Newsletter!", getWelcomeTemplate($firstName, 'Welcome to the Krosskhana community!'));
}
