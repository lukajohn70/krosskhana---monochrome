<?php
ob_start(); // Buffer output so PHP warnings/notices don't corrupt JSON
require_once __DIR__ . '/../includes/config.php';

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(['status' => 'error', 'message' => 'Invalid request method'], 405);
}

$formMode = trim((string)($_POST['form_mode'] ?? 'compact'));
$isCommunityForm = ($formMode === 'event_community');

// Get form data
$name = sanitizeInput($_POST['name'] ?? '');
$email = sanitizeInput($_POST['email'] ?? '');
$sourceTag = sanitizeInput($_POST['source_tag'] ?? '');

$allowedEventInterests = [
    'Car shows & exhibitions',
    'Car meets & hangouts',
    'Cruises & road trips',
    'Drag racing',
    'Drifting',
    'Track days',
    'Rallies',
    'Karting',
    'Car photography & content sessions',
    'Motorsport watch parties (F1, etc.)',
    'Other'
];

$allowedInvolvementLevels = [
    "I'll come watch and vibe",
    'I want to show my car',
    'I want to compete / drive',
    'I want to volunteer or create content',
    'I want to partner or sponsor'
];

$allowedLocations = [
    'Abuja',
    'Lagos',
    'Port Harcourt',
    'Kano',
    'Other'
];

$whatsappNumber = '';
$selectedInterests = [];
$eventInterestsJson = null;
$eventInterestsDisplay = '';
$involvementLevel = null;
$carMakeModel = null;
$location = null;
$additionalNotes = null;
$keepInTouchConsent = isset($_POST['keep_in_touch_consent']) && in_array((string)$_POST['keep_in_touch_consent'], ['1', 'on', 'true', 'yes'], true) ? 1 : 0;
$privacyConsent = isset($_POST['privacy_consent']) && in_array((string)$_POST['privacy_consent'], ['1', 'on', 'true', 'yes'], true) ? 1 : 0;

// Validate required fields
if (empty($name) || empty($email)) {
    sendJSONResponse(['status' => 'error', 'message' => 'Full name and email address are required'], 400);
}

// Validate email format
if (!validateEmail($email)) {
    sendJSONResponse(['status' => 'error', 'message' => 'Please enter a valid email address'], 400);
}

if (!$privacyConsent) {
    sendJSONResponse(['status' => 'error', 'message' => 'Please accept the Privacy Policy to continue'], 400);
}

if ($isCommunityForm) {
    $rawWhatsapp = trim(strip_tags((string)($_POST['whatsapp_number'] ?? '')));
    $whatsappDigits = preg_replace('/\D+/', '', $rawWhatsapp);
    if ($rawWhatsapp === '' || strlen($whatsappDigits) < 7 || strlen($whatsappDigits) > 16) {
        sendJSONResponse(['status' => 'error', 'message' => 'Please enter a valid WhatsApp number with country code (e.g. +234 803 000 0000)'], 400);
    }
    $whatsappNumber = substr($rawWhatsapp, 0, 50);

    $rawInterests = $_POST['event_interests'] ?? [];
    if (!is_array($rawInterests)) {
        $rawInterests = [$rawInterests];
    }
    foreach ($rawInterests as $item) {
        $cleanItem = trim((string)$item);
        if (in_array($cleanItem, $allowedEventInterests, true) && !in_array($cleanItem, $selectedInterests, true)) {
            $selectedInterests[] = $cleanItem;
        }
    }
    if (empty($selectedInterests)) {
        sendJSONResponse(['status' => 'error', 'message' => 'Please select at least one motorsport or car-culture event you enjoy'], 400);
    }

    $otherInterestText = trim(strip_tags((string)($_POST['event_interests_other'] ?? '')));
    if ($otherInterestText !== '' && in_array('Other', $selectedInterests, true)) {
        $idx = array_search('Other', $selectedInterests, true);
        if ($idx !== false) {
            $selectedInterests[$idx] = 'Other: ' . substr($otherInterestText, 0, 120);
        }
    }
    $eventInterestsJson = json_encode($selectedInterests, JSON_UNESCAPED_UNICODE);
    $eventInterestsDisplay = implode(', ', $selectedInterests);

    $rawInvolvement = trim((string)($_POST['involvement_level'] ?? ''));
    if (!in_array($rawInvolvement, $allowedInvolvementLevels, true)) {
        sendJSONResponse(['status' => 'error', 'message' => 'Please select how involved you want to be'], 400);
    }
    $involvementLevel = $rawInvolvement;

    $rawCar = trim(strip_tags((string)($_POST['car_make_model'] ?? '')));
    $carMakeModel = $rawCar !== '' ? substr($rawCar, 0, 255) : null;

    $rawLocation = trim((string)($_POST['location'] ?? ''));
    if ($rawLocation !== '') {
        if (!in_array($rawLocation, $allowedLocations, true)) {
            sendJSONResponse(['status' => 'error', 'message' => 'Please select a valid location'], 400);
        }
        if ($rawLocation === 'Other') {
            $otherLocationText = trim(strip_tags((string)($_POST['location_other'] ?? '')));
            $location = $otherLocationText !== '' ? ('Other: ' . substr($otherLocationText, 0, 120)) : 'Other';
        } else {
            $location = $rawLocation;
        }
    }

    $rawNotes = trim(strip_tags((string)($_POST['additional_notes'] ?? '')));
    $additionalNotes = $rawNotes !== '' ? substr($rawNotes, 0, 2000) : null;

    if (!$keepInTouchConsent) {
        sendJSONResponse(['status' => 'error', 'message' => 'Please confirm that KrossKhana may contact you by WhatsApp and email'], 400);
    }
}

$pdo = getDBConnection();

if (!$pdo) {
    sendJSONResponse(['status' => 'error', 'message' => 'Database connection failed'], 500);
}

enforcePublicFormProtection($pdo, 'newsletter', $_POST, 6, 300, 2);

function assignSubscriberTag($pdo, $subscriberId, $tagName, $description = '', $color = '#3B82F6') {
    if (!$subscriberId || trim($tagName) === '') {
        return false;
    }
    $cleanName = substr(trim($tagName), 0, 100);
    $insertTag = $pdo->prepare("INSERT IGNORE INTO subscriber_tags (name, description, color) VALUES (?, ?, ?)");
    $insertTag->execute([$cleanName, $description, $color]);

    $tagStmt = $pdo->prepare("SELECT id FROM subscriber_tags WHERE name = ? LIMIT 1");
    $tagStmt->execute([$cleanName]);
    $tag = $tagStmt->fetch();
    if ($tag) {
        $assignStmt = $pdo->prepare("INSERT IGNORE INTO subscriber_tag_relationships (subscriber_id, tag_id) VALUES (?, ?)");
        $assignStmt->execute([$subscriberId, $tag['id']]);
        return true;
    }
    return false;
}

try {
    $subscriberId = null;
    $isUpdate = false;

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id, status FROM newsletter_subscriptions WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $subscriberId = (int) $existing['id'];
        if ($isCommunityForm) {
            $isUpdate = true;
            $stmt = $pdo->prepare("
                UPDATE newsletter_subscriptions
                SET name = ?,
                    whatsapp_number = ?,
                    event_interests = ?,
                    involvement_level = ?,
                    car_make_model = ?,
                    location = ?,
                    additional_notes = ?,
                    keep_in_touch_consent = ?,
                    privacy_consent = ?,
                    privacy_consent_at = NOW(),
                    source_tag = COALESCE(NULLIF(?, ''), source_tag),
                    status = 'active',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $name,
                $whatsappNumber,
                $eventInterestsJson,
                $involvementLevel,
                $carMakeModel,
                $location,
                $additionalNotes,
                $keepInTouchConsent,
                $privacyConsent,
                $sourceTag,
                $subscriberId
            ]);
        } elseif ($existing['status'] === 'active') {
            if (!empty($sourceTag)) {
                assignSubscriberTag($pdo, $subscriberId, 'Newsletter Only', 'General newsletter subscribers', '#3B82F6');
                assignSubscriberTag($pdo, $subscriberId, $sourceTag, 'Signed up via event page', '#DC2626');
                sendJSONResponse([
                    'status' => 'success',
                    'message' => "You're already on our mailing list and have been added to updates for {$sourceTag}!"
                ]);
            }
            sendJSONResponse(['status' => 'error', 'message' => 'This email is already subscribed to our newsletter'], 400);
        } else {
            // Reactivate subscription
            $stmt = $pdo->prepare("UPDATE newsletter_subscriptions SET name = ?, privacy_consent = ?, privacy_consent_at = NOW(), status = 'active', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $privacyConsent, $subscriberId]);
        }
    } else {
        if ($isCommunityForm) {
            $stmt = $pdo->prepare("
                INSERT INTO newsletter_subscriptions (
                    name, email, whatsapp_number, event_interests, involvement_level,
                    car_make_model, location, additional_notes, keep_in_touch_consent,
                    privacy_consent, privacy_consent_at, source_tag, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'active', NOW())
            ");
            $stmt->execute([
                $name,
                $email,
                $whatsappNumber,
                $eventInterestsJson,
                $involvementLevel,
                $carMakeModel,
                $location,
                $additionalNotes,
                $keepInTouchConsent,
                $privacyConsent,
                $sourceTag !== '' ? $sourceTag : 'Event Community Form'
            ]);
        } else {
            // Insert new compact newsletter subscription
            $stmt = $pdo->prepare("INSERT INTO newsletter_subscriptions (name, email, privacy_consent, privacy_consent_at, source_tag, status, created_at) VALUES (?, ?, ?, NOW(), ?, 'active', NOW())");
            $stmt->execute([$name, $email, $privacyConsent, $sourceTag !== '' ? $sourceTag : 'Footer Newsletter']);
        }
        $subscriberId = (int) $pdo->lastInsertId();
    }

    // Ensure tags are assigned
    if ($subscriberId) {
        assignSubscriberTag($pdo, $subscriberId, 'Newsletter Only', 'General newsletter subscribers', '#3B82F6');
        if ($isCommunityForm) {
            assignSubscriberTag($pdo, $subscriberId, 'KrossKhana Community', 'Joined via KrossKhana event community form', '#DC2626');
        }
        if (!empty($sourceTag)) {
            assignSubscriberTag($pdo, $subscriberId, $sourceTag, 'Signed up via event page', '#DC2626');
        }
    }

    // Prepare response immediately so the user does not wait on SMTP handshakes
    $successMessage = $isCommunityForm
        ? ($isUpdate
            ? "You're in! Your KrossKhana Community profile & event preferences have been updated."
            : "Welcome to the KrossKhana Community! You're subscribed for upcoming meets, events, and WhatsApp/email updates.")
        : 'Successfully subscribed to our newsletter! Check your inbox for your confirmation email.';

    $payload = json_encode([
        'status' => 'success',
        'message' => $successMessage
    ]);

    if (function_exists('ignore_user_abort')) {
        @ignore_user_abort(true);
    }
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code(200);
    header('Content-Type: application/json');
    header('Connection: close');
    header('Content-Length: ' . strlen($payload));
    header('X-Accel-Buffering: no');
    echo $payload;
    @flush();
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    }

    // Send email notifications after flushing the HTTP response
    try {
        require_once __DIR__ . '/../includes/form-notifications.php';
        $notificationSystem = new FormNotificationSystem($pdo);

        $formData = [
            'name' => $name,
            'email' => $email,
            'source_tag' => $sourceTag,
            'form_mode' => $formMode,
            'whatsapp_number' => $whatsappNumber,
            'event_interests' => $eventInterestsDisplay,
            'involvement_level' => $involvementLevel,
            'car_make_model' => $carMakeModel,
            'location' => $location,
            'additional_notes' => $additionalNotes,
            'keep_in_touch_consent' => $keepInTouchConsent,
            'privacy_consent' => $privacyConsent
        ];

        $notificationResult = $notificationSystem->sendNewsletterNotifications($formData);

        if (!empty($notificationResult['user_confirmation'])) {
            error_log("Newsletter: Welcome email sent to $email");
        } else {
            error_log("Newsletter: Failed to send welcome email to $email");
        }

        if (!empty($notificationResult['admin_notification'])) {
            error_log("Newsletter: Admin notification email sent");
        } else {
            error_log("Newsletter: Failed to send admin notification email");
        }
    } catch (Throwable $emailErr) {
        error_log("Newsletter notification error: " . $emailErr->getMessage());
    }
    exit;

} catch (Throwable $e) {
    error_log("Newsletter subscription error: " . $e->getMessage());
    sendJSONResponse(['status' => 'error', 'message' => 'Failed to subscribe. Please try again.'], 500);
}
?>
