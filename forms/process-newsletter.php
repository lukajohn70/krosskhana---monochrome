<?php
ob_start(); // Buffer output so PHP warnings/notices don't corrupt JSON
require_once __DIR__ . '/../includes/config.php';

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(['status' => 'error', 'message' => 'Invalid request method'], 405);
}

// Get form data
$name = sanitizeInput($_POST['name'] ?? '');
$email = sanitizeInput($_POST['email'] ?? '');
$sourceTag = sanitizeInput($_POST['source_tag'] ?? '');

// Validate required fields
if (empty($name) || empty($email)) {
    sendJSONResponse(['status' => 'error', 'message' => 'Name and email are required'], 400);
}

// Validate email format
if (!validateEmail($email)) {
    sendJSONResponse(['status' => 'error', 'message' => 'Please enter a valid email address'], 400);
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
    $alreadyActive = false;

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id, status FROM newsletter_subscriptions WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $subscriberId = (int) $existing['id'];
        if ($existing['status'] === 'active') {
            $alreadyActive = true;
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
            $stmt = $pdo->prepare("UPDATE newsletter_subscriptions SET name = ?, status = 'active', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $subscriberId]);
        }
    } else {
        // Insert new subscription
        $stmt = $pdo->prepare("INSERT INTO newsletter_subscriptions (name, email, status, created_at) VALUES (?, ?, 'active', NOW())");
        $stmt->execute([$name, $email]);
        $subscriberId = (int) $pdo->lastInsertId();
    }

    // Ensure "Newsletter Only" tag and optional event source tag are assigned
    if ($subscriberId) {
        assignSubscriberTag($pdo, $subscriberId, 'Newsletter Only', 'General newsletter subscribers', '#3B82F6');
        if (!empty($sourceTag)) {
            assignSubscriberTag($pdo, $subscriberId, $sourceTag, 'Signed up via event page', '#DC2626');
        }
    }
    
    // Send email notifications
    require_once __DIR__ . '/../includes/form-notifications.php';
    $notificationSystem = new FormNotificationSystem($pdo);
    
    $formData = [
        'name' => $name,
        'email' => $email
    ];
    
    $notificationResult = $notificationSystem->sendNewsletterNotifications($formData);
    
    // Log notification results
    if ($notificationResult['user_confirmation']) {
        error_log("Newsletter: Welcome email sent to $email");
    } else {
        error_log("Newsletter: Failed to send welcome email to $email");
    }
    
    if ($notificationResult['admin_notification']) {
        error_log("Newsletter: Admin notification email sent");
    } else {
        error_log("Newsletter: Failed to send admin notification email");
    }
    
    if ($notificationResult['user_confirmation']) {
        sendJSONResponse([
            'status' => 'success', 
            'message' => 'Successfully subscribed to our newsletter! Welcome email sent.'
        ]);
    } else {
        sendJSONResponse([
            'status' => 'success', 
            'message' => 'Successfully subscribed to our newsletter!'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Newsletter subscription error: " . $e->getMessage());
    sendJSONResponse(['status' => 'error', 'message' => 'Failed to subscribe. Please try again.'], 500);
}
?>
