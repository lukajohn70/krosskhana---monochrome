<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/email-helper.php';
require_once __DIR__ . '/email-templates.php';
require_once __DIR__ . '/notification-config.php';

/**
 * Form Notification System
 * Handles sending confirmation emails to users and notification emails to admins
 */
class FormNotificationSystem {
    private $pdo;
    private $emailHelper;
    private $adminEmails;
    private $noreplyEmail;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->emailHelper = new EmailHelper($pdo);
        $this->adminEmails = getAdminNotificationEmails($pdo);
        $this->noreplyEmail = getNoreplyEmail();
    }

    private function decodePlainText($value) {
        return html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Send contact form notifications
     */
    public function sendContactFormNotifications($formData) {
        $result = [
            'user_confirmation' => false,
            'admin_notification' => false
        ];
        
        if (isUserConfirmationsEnabled()) {
            $result['user_confirmation'] = $this->sendContactConfirmation($formData);
        }
        
        if (isAdminNotificationsEnabled()) {
            $result['admin_notification'] = $this->sendContactAdminNotification($formData);
        }
        
        return $result;
    }
    
    /**
     * Send newsletter subscription notifications
     */
    public function sendNewsletterNotifications($formData) {
        $result = [
            'user_confirmation' => false,
            'admin_notification' => false
        ];
        
        if (isUserConfirmationsEnabled()) {
            $result['user_confirmation'] = $this->sendNewsletterConfirmation($formData);
        }
        
        if (isAdminNotificationsEnabled()) {
            $result['admin_notification'] = $this->sendNewsletterAdminNotification($formData);
        }
        
        return $result;
    }
    
    /**
     * Send contact form confirmation to user
     */
    private function sendContactConfirmation($formData) {
        $name = $formData['name'];
        $email = $formData['email'];
        $subject = $formData['subject'];
        $message = $formData['message'];
        $inquiryType = $formData['inquiry_type'] ?? 'general';
        
        $detailsCard = getFormDataDisplay([
            'Subject' => $subject,
            'Inquiry Type' => ucfirst((string)$inquiryType),
            'Submitted' => date('F j, Y \a\t g:i A')
        ], 'Your Message Details');

        $messageBox = getEmailCalloutHtml('', '<div style="color:#e5e5e5;">' . nl2br(escapeEmailHtml($message)) . '</div>', 'muted');

        $confirmationContent = "
            <div style='text-align:center; margin-bottom:24px;'>
                " . getEmailBadgeHtml('Message Received') . "
                <h2 style='font-family:\"Orbitron\", \"Poppins\", Arial, sans-serif; color:#ffffff; margin:14px 0 8px 0; font-size:21px; font-weight:800;'>
                    Thanks for Reaching Out, " . escapeEmailHtml($name) . "!
                </h2>
                <p style='color:#d4d4d4; margin:0; font-size:15px;'>
                    We have received your message and our team will respond as soon as possible.
                </p>
            </div>
            " . $detailsCard . "
            " . getEmailSectionHeadingHtml('Your Message') . "
            " . $messageBox . "
            " . getEmailSectionHeadingHtml('What Happens Next') . "
            <ul style='color:#d4d4d4; line-height:1.8; padding-left:20px; margin:0 0 20px 0;'>
                <li style='margin-bottom:6px;'>Our team will review your message within 24 hours</li>
                <li style='margin-bottom:6px;'>We'll respond directly to your email address</li>
                <li style='margin-bottom:0;'>Email us anytime at <a href='mailto:info@krosskhana.org' style='color:#f87171; text-decoration:underline;'>info@krosskhana.org</a></li>
            </ul>
            <p style='color:#d4d4d4; margin:0;'>Best regards,<br><strong style='color:#ffffff;'>The Krosskhana Team</strong></p>
        ";
        
        $emailContent = getConfirmationTemplate(
            'Contact Form Confirmation - Krosskhana',
            $confirmationContent,
            'CONF-' . strtoupper(substr(md5($email . time()), 0, 8))
        );
        
        return $this->emailHelper->sendEmail(
            $email,
            "Thank you for contacting Krosskhana - We'll get back to you soon!",
            $emailContent,
            EMAIL_FROM_NAME,
            $this->noreplyEmail
        );
    }
    
    /**
     * Send contact form notification to admin
     */
    private function sendContactAdminNotification($formData) {
        $name = $formData['name'];
        $email = $formData['email'];
        $subject = $formData['subject'];
        $message = $formData['message'];
        $phone = $formData['phone'] ?? 'Not provided';
        $inquiryType = $formData['inquiry_type'] ?? 'general';
        $siteUrl = getEmailSiteUrl();
        
        $detailsCard = getFormDataDisplay([
            'Name' => $name,
            'Email' => $email,
            'Phone' => $phone !== '' ? $phone : 'Not provided',
            'Subject' => $subject,
            'Inquiry Type' => ucfirst((string)$inquiryType),
            'Submitted' => date('F j, Y \a\t g:i A')
        ], 'New Contact Inquiry');

        $messageBox = getEmailCalloutHtml('', '<div style="color:#e5e5e5;">' . nl2br(escapeEmailHtml($message)) . '</div>', 'muted');

        $buttons = getEmailButtonGroupHtml([
            [
                'url' => 'mailto:' . $this->decodePlainText($email) . '?subject=' . rawurlencode('Re: ' . $this->decodePlainText($subject)),
                'label' => 'Reply to Customer',
                'variant' => 'primary'
            ],
            [
                'url' => $siteUrl . '/admin/contact.php',
                'label' => 'View in Admin Panel',
                'variant' => 'secondary'
            ]
        ]);

        $notificationContent = "
            <div style='text-align:center; margin-bottom:22px;'>
                " . getEmailBadgeHtml('Contact Inquiry') . "
                <h2 style='font-family:\"Orbitron\", \"Poppins\", Arial, sans-serif; color:#ffffff; margin:14px 0 8px 0; font-size:21px; font-weight:800;'>
                    New Contact Submission
                </h2>
                <p style='color:#d4d4d4; margin:0; font-size:14px;'>
                    A visitor has submitted an inquiry on the Krosskhana website.
                </p>
            </div>
            " . $detailsCard . "
            " . getEmailSectionHeadingHtml('Message Content') . "
            " . $messageBox . "
            " . $buttons . "
        ";
        
        $emailContent = getEmailTemplateWrapper(
            $notificationContent,
            'New Contact Form Submission',
            'New contact inquiry from ' . $this->decodePlainText($name)
        );
        
        return $this->sendAdminNotification(
            'New Contact Form Submission - ' . $this->decodePlainText($subject),
            $emailContent
        );
    }
    
    /**
     * Send newsletter subscription confirmation to user
     */
    private function sendNewsletterConfirmation($formData) {
        $name = trim((string)($formData['name'] ?? ''));
        $email = $formData['email'];
        
        $parts = preg_split('/\s+/', $name);
        $firstName = !empty($parts[0]) ? $parts[0] : 'Friend';
        
        $emailContent = getWelcomeTemplate($firstName, 'Welcome to the Krosskhana community!');
        
        return $this->emailHelper->sendEmail(
            $email,
            'Welcome to Krosskhana Newsletter!',
            $emailContent,
            EMAIL_FROM_NAME,
            $this->noreplyEmail
        );
    }
    
    /**
     * Send newsletter subscription notification to admin
     */
    private function sendNewsletterAdminNotification($formData) {
        $name = $formData['name'];
        $email = $formData['email'];
        $sourceTag = trim((string)($formData['source_tag'] ?? ''));
        $siteUrl = getEmailSiteUrl();
        $activeCount = $this->getActiveSubscriberCount();

        $subscriberFields = [
            'Name' => $name,
            'Email' => $email,
        ];

        if (!empty($formData['whatsapp_number'])) {
            $subscriberFields['WhatsApp Number'] = $formData['whatsapp_number'];
        }
        if (!empty($formData['event_interests'])) {
            $subscriberFields['Event Interests'] = $formData['event_interests'];
        }
        if (!empty($formData['involvement_level'])) {
            $subscriberFields['Involvement'] = $formData['involvement_level'];
        }
        if (!empty($formData['car_make_model'])) {
            $subscriberFields['Car Make & Model'] = $formData['car_make_model'];
        }
        if (!empty($formData['location'])) {
            $subscriberFields['Based In'] = $formData['location'];
        }
        if (!empty($formData['additional_notes'])) {
            $subscriberFields['Additional Notes'] = $formData['additional_notes'];
        }
        if (!empty($formData['keep_in_touch_consent'])) {
            $subscriberFields['WhatsApp & Email Consent'] = 'Yes';
        }
        if (!empty($formData['privacy_consent'])) {
            $subscriberFields['Privacy Policy Consent'] = 'Accepted';
        }

        $subscriberFields['Source'] = $sourceTag !== '' ? $sourceTag : 'Website Newsletter';
        $subscriberFields['Subscribed'] = date('F j, Y \a\t g:i A');

        $detailsCard = getFormDataDisplay($subscriberFields, 'Subscriber Details');
        $statBox = getEmailStatBoxHtml(
            'Total Active Subscribers',
            (string)$activeCount,
            'Current active Krosskhana mailing list members'
        );
        $buttons = getEmailButtonGroupHtml([
            [
                'url' => $siteUrl . '/admin/newsletter.php',
                'label' => 'Manage Subscribers',
                'variant' => 'primary'
            ],
            [
                'url' => $siteUrl . '/admin/campaigns.php',
                'label' => 'Create Campaign',
                'variant' => 'secondary'
            ]
        ]);

        $notificationContent = "
            <div style='text-align:center; margin-bottom:22px;'>
                " . getEmailBadgeHtml('New Subscriber') . "
                <h2 style='font-family:\"Orbitron\", \"Poppins\", Arial, sans-serif; color:#ffffff; margin:14px 0 8px 0; font-size:21px; font-weight:800;'>
                    New Mailing List Subscriber
                </h2>
                <p style='color:#d4d4d4; margin:0; font-size:14px;'>
                    A new subscriber has joined the Krosskhana Motorsports mailing list.
                </p>
            </div>
            " . $detailsCard . "
            " . $statBox . "
            " . $buttons . "
        ";
        
        $emailContent = getEmailTemplateWrapper(
            $notificationContent,
            'New Newsletter Subscriber',
            'New mailing list subscriber: ' . $this->decodePlainText($name)
        );
        
        return $this->sendAdminNotification(
            'New Newsletter Subscriber - ' . $this->decodePlainText($name),
            $emailContent
        );
    }
    
    /**
     * Get active subscriber count
     */
    private function getActiveSubscriberCount() {
        if (!$this->pdo) {
            return 'Unknown';
        }
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM newsletter_subscriptions WHERE status = 'active'");
            $stmt->execute();
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 'Unknown';
        }
    }
    
    /**
     * Send general form notification (for other forms)
     */
    public function sendGeneralFormNotifications($formData, $formType) {
        $result = [
            'user_confirmation' => false,
            'admin_notification' => false
        ];
        
        if (isUserConfirmationsEnabled()) {
            $result['user_confirmation'] = $this->sendGeneralConfirmation($formData, $formType);
        }
        
        if (isAdminNotificationsEnabled()) {
            $result['admin_notification'] = $this->sendGeneralAdminNotification($formData, $formType);
        }
        
        return $result;
    }
    
    /**
     * Send general confirmation to user
     */
    private function sendGeneralConfirmation($formData, $formType) {
        $name = $formData['name'] ?? 'Valued Customer';
        $email = $formData['email'];
        $reference = strtoupper(substr(md5($email . time()), 0, 8));
        
        $detailsCard = getFormDataDisplay([
            'Form Type' => ucfirst((string)$formType),
            'Submitted' => date('F j, Y \a\t g:i A'),
            'Reference' => $reference
        ], 'Submission Details');

        $confirmationContent = "
            <div style='text-align:center; margin-bottom:24px;'>
                " . getEmailBadgeHtml('Submission Confirmed') . "
                <h2 style='font-family:\"Orbitron\", \"Poppins\", Arial, sans-serif; color:#ffffff; margin:14px 0 8px 0; font-size:21px; font-weight:800;'>
                    Thank You, " . escapeEmailHtml($name) . "!
                </h2>
                <p style='color:#d4d4d4; margin:0; font-size:15px;'>
                    We have received your " . escapeEmailHtml(strtolower((string)$formType)) . " form and will process it shortly.
                </p>
            </div>
            " . $detailsCard . "
            " . getEmailSectionHeadingHtml('What Happens Next') . "
            <ul style='color:#d4d4d4; line-height:1.8; padding-left:20px; margin:0 0 20px 0;'>
                <li style='margin-bottom:6px;'>Our team will review your submission</li>
                <li style='margin-bottom:6px;'>We'll process your request as soon as possible</li>
                <li style='margin-bottom:0;'>You'll receive further updates via email</li>
            </ul>
            <p style='color:#d4d4d4; margin:0;'>Best regards,<br><strong style='color:#ffffff;'>The Krosskhana Team</strong></p>
        ";
        
        $emailContent = getConfirmationTemplate(
            ucfirst((string)$formType) . ' Form Confirmation - Krosskhana',
            $confirmationContent,
            $reference
        );
        
        return $this->emailHelper->sendEmail(
            $email,
            'Thank you for your ' . ucfirst((string)$formType) . ' submission - Krosskhana',
            $emailContent,
            EMAIL_FROM_NAME,
            $this->noreplyEmail
        );
    }
    
    /**
     * Send general admin notification
     */
    private function sendGeneralAdminNotification($formData, $formType) {
        $name = $formData['name'] ?? 'Unknown';
        $displayFields = [];
        foreach ((array)$formData as $key => $val) {
            if ($val === null || $val === '') {
                continue;
            }
            $label = ucwords(str_replace('_', ' ', (string)$key));
            $displayFields[$label] = is_array($val) ? json_encode($val) : (string)$val;
        }
        $displayFields['Form Type'] = ucfirst((string)$formType);
        $displayFields['Submitted'] = date('F j, Y \a\t g:i A');

        $detailsCard = getFormDataDisplay($displayFields, 'New ' . ucfirst((string)$formType) . ' Submission');

        $notificationContent = "
            <div style='text-align:center; margin-bottom:22px;'>
                " . getEmailBadgeHtml('Form Alert') . "
                <h2 style='font-family:\"Orbitron\", \"Poppins\", Arial, sans-serif; color:#ffffff; margin:14px 0 8px 0; font-size:21px; font-weight:800;'>
                    New " . escapeEmailHtml(ucfirst((string)$formType)) . " Submission
                </h2>
                <p style='color:#d4d4d4; margin:0; font-size:14px;'>
                    A new " . escapeEmailHtml(strtolower((string)$formType)) . " form submission has been received on the Krosskhana website.
                </p>
            </div>
            " . $detailsCard . "
        ";
        
        $emailContent = getEmailTemplateWrapper(
            $notificationContent,
            'New ' . ucfirst((string)$formType) . ' Form Submission',
            'New ' . $formType . ' submission from ' . $this->decodePlainText($name)
        );
        
        return $this->sendAdminNotification(
            'New ' . ucfirst((string)$formType) . ' Form Submission - ' . $this->decodePlainText($name),
            $emailContent
        );
    }

    private function sendAdminNotification($subject, $emailContent) {
        $sent = false;

        foreach ($this->adminEmails as $adminEmail) {
            $sent = $this->emailHelper->sendEmail(
                $adminEmail,
                $subject,
                $emailContent,
                EMAIL_FROM_NAME,
                $this->noreplyEmail
            ) || $sent;
        }

        return $sent;
    }
}
?>
