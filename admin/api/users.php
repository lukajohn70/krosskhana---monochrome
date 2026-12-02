<?php
ob_start();
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/email-helper.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminApiAuth();

$pdo = getDBConnection();
if (!$pdo) {
    sendJSONResponse(['status' => 'error', 'message' => 'Database connection failed'], 500);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    handleListAdmins($pdo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hasAdminRole('admin')) {
        sendJSONResponse(['status' => 'error', 'message' => 'Only full administrators can manage admin accounts.'], 403);
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $input = (strpos($contentType, 'application/json') !== false)
        ? (json_decode(file_get_contents('php://input'), true) ?: [])
        : $_POST;

    $action = $input['action'] ?? '';
    switch ($action) {
        case 'invite':
            handleInviteAdmin($pdo, $input);
            break;
        case 'resend_invite':
            handleResendInvite($pdo, $input);
            break;
        case 'toggle_status':
            handleToggleAdminStatus($pdo, $input);
            break;
        case 'delete':
            handleDeleteAdmin($pdo, $input);
            break;
        default:
            sendJSONResponse(['status' => 'error', 'message' => 'Invalid action'], 400);
    }
}

sendJSONResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);

function buildAdminInviteUrl($rawToken) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443 ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE && !empty($host)) {
        $basePath = rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/\\');
        $baseUrl = $protocol . $host . ($basePath === '/' ? '' : $basePath);
    } else {
        $baseUrl = defined('SITE_URL') && SITE_URL !== '' ? rtrim(SITE_URL, '/') : ($protocol . ($host ?: 'krosskhana.org'));
    }
    return $baseUrl . '/admin/accept-invite.php?token=' . urlencode($rawToken);
}

function sendAdminInvitationEmail($pdo, $email, $fullName, $role, $inviteUrl, $inviterUsername) {
    $greetingName = $fullName !== '' ? htmlspecialchars($fullName) : htmlspecialchars($email);
    $roleLabel = ucfirst(htmlspecialchars($role));
    $inviter = htmlspecialchars($inviterUsername ?: 'Krosskhana Admin');

    $bodyHtml = "
        <p style='color:#e5e5e5; font-size:15px;'>Hello <strong style='color:#ffffff;'>{$greetingName}</strong>,</p>
        <p style='color:#d4d4d4; font-size:14px;'>
            <strong style='color:#ffffff;'>{$inviter}</strong> has invited you to join the <strong style='color:#ffffff;'>Krosskhana Motorsports</strong> Admin Portal as a <strong style='color:#f87171;'>{$roleLabel}</strong>.
        </p>
        <div style='background-color:#171920; border:1px solid #2a2d37; border-left:4px solid #dc2626; padding:20px; border-radius:10px; margin:22px 0;'>
            <p style='margin:0 0 8px 0; color:#ffffff; font-family:\"Orbitron\", Arial, sans-serif; font-size:13px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase;'>
                Complete Your Profile Setup
            </p>
            <p style='margin:0; color:#a3a3a3; font-size:14px; line-height:1.6;'>
                Click the button below to choose your username, enter your profile details, and set your password. This invitation link expires in <strong style='color:#ffffff;'>72 hours</strong>.
            </p>
        </div>
        <div style='text-align:center; margin:28px 0;'>
            <a href='" . htmlspecialchars($inviteUrl) . "' style='display:inline-block; background-color:#dc2626; color:#ffffff; padding:14px 30px; text-decoration:none; border-radius:10px; font-family:\"Orbitron\", Arial, sans-serif; font-size:13px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;'>
                Set Up Your Admin Profile
            </a>
        </div>
        <p style='color:#737373; font-size:12px; word-break:break-all; line-height:1.6;'>
            If the button does not work, copy and paste this link into your browser:<br>
            <a href='" . htmlspecialchars($inviteUrl) . "' style='color:#f87171;'>" . htmlspecialchars($inviteUrl) . "</a>
        </p>
    ";

    $wrapped = getEmailTemplateWrapper(
        $bodyHtml,
        'You\'re Invited to Krosskhana Admin',
        'Set up your Krosskhana Admin profile'
    );

    $emailHelper = new EmailHelper($pdo);
    $sent = $emailHelper->sendEmail(
        $email,
        'Invitation: Set up your Krosskhana Admin profile',
        $wrapped
    );
    return [$sent, $emailHelper->getLastError()];
}

function handleListAdmins($pdo) {
    try {
        $sql = "
            SELECT u.id, u.username, u.full_name, u.email, u.phone, u.role,
                   u.is_active, u.invite_status, u.two_factor_enabled, u.last_login, u.created_at,
                   (
                       SELECT ai.expires_at
                       FROM admin_invitations ai
                       WHERE ai.admin_id = u.id AND ai.accepted_at IS NULL
                       ORDER BY ai.id DESC LIMIT 1
                   ) AS pending_expires_at
            FROM admin_users u
            ORDER BY FIELD(u.invite_status, 'pending', 'active'), u.created_at DESC
        ";
        $users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $stats = [
            'total' => count($users),
            'active' => 0,
            'pending' => 0,
        ];
        foreach ($users as $u) {
            if (($u['invite_status'] ?? 'active') === 'pending') {
                $stats['pending']++;
            } elseif ((int)$u['is_active'] === 1) {
                $stats['active']++;
            }
        }

        sendJSONResponse([
            'status' => 'success',
            'data' => $users,
            'stats' => $stats,
            'current_admin_id' => (int)(getCurrentAdminId() ?? 0),
        ]);
    } catch (PDOException $e) {
        error_log('List admins error: ' . $e->getMessage());
        sendJSONResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}

function handleInviteAdmin($pdo, $data) {
    $email = strtolower(trim($data['email'] ?? ''));
    $fullName = trim($data['full_name'] ?? '');
    $role = in_array($data['role'] ?? 'admin', ['admin', 'moderator'], true) ? $data['role'] : 'admin';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendJSONResponse(['status' => 'error', 'message' => 'Please provide a valid email address.'], 400);
    }

    try {
        $stmt = $pdo->prepare("SELECT id, invite_status, is_active FROM admin_users WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([$email]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing && ($existing['invite_status'] ?? 'active') === 'active' && (int)$existing['is_active'] === 1) {
            sendJSONResponse(['status' => 'error', 'message' => 'An active admin account with this email already exists.'], 400);
        }

        $inviterId = (int)(getCurrentAdminId() ?: 1);

        if ($existing) {
            $adminId = (int)$existing['id'];
            $upd = $pdo->prepare("UPDATE admin_users SET full_name = ?, role = ?, is_active = 0, invite_status = 'pending', invited_by = ?, updated_at = NOW() WHERE id = ?");
            $upd->execute([$fullName !== '' ? $fullName : null, $role, $inviterId, $adminId]);
        } else {
            $tempUsername = 'pending_' . bin2hex(random_bytes(5));
            $tempPassHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO admin_users (username, full_name, email, password_hash, role, invited_by, is_active, invite_status, must_setup_2fa) VALUES (?, ?, ?, ?, ?, ?, 0, 'pending', 1)");
            $ins->execute([$tempUsername, $fullName !== '' ? $fullName : null, $email, $tempPassHash, $role, $inviterId]);
            $adminId = (int)$pdo->lastInsertId();
        }

        // Invalidate any prior unused invitations for this admin
        $pdo->prepare("UPDATE admin_invitations SET accepted_at = NOW() WHERE admin_id = ? AND accepted_at IS NULL")->execute([$adminId]);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $invStmt = $pdo->prepare("INSERT INTO admin_invitations (admin_id, email, role, token_hash, invited_by, expires_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))");
        $invStmt->execute([$adminId, $email, $role, $tokenHash, $inviterId]);

        $inviteUrl = buildAdminInviteUrl($rawToken);
        [$emailSent, $emailError] = sendAdminInvitationEmail($pdo, $email, $fullName, $role, $inviteUrl, getCurrentAdminUsername());

        sendJSONResponse([
            'status' => 'success',
            'message' => $emailSent
                ? "Invitation sent to {$email}."
                : "Admin invite created for {$email}, but email delivery failed" . ($emailError ? " ({$emailError})" : "") . ". Copy the link below.",
            'email_sent' => (bool)$emailSent,
            'email_error' => $emailError,
            'invite_url' => $inviteUrl,
        ]);
    } catch (PDOException $e) {
        error_log('Invite admin error: ' . $e->getMessage());
        sendJSONResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}

function handleResendInvite($pdo, $data) {
    $adminId = (int)($data['id'] ?? 0);
    if ($adminId <= 0) {
        sendJSONResponse(['status' => 'error', 'message' => 'Invalid admin ID.'], 400);
    }

    try {
        $stmt = $pdo->prepare("SELECT id, email, full_name, role, invite_status FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$adminId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            sendJSONResponse(['status' => 'error', 'message' => 'Admin user not found.'], 404);
        }
        if (($user['invite_status'] ?? 'active') !== 'pending') {
            sendJSONResponse(['status' => 'error', 'message' => 'This admin has already completed their profile setup.'], 400);
        }

        $pdo->prepare("UPDATE admin_invitations SET accepted_at = NOW() WHERE admin_id = ? AND accepted_at IS NULL")->execute([$adminId]);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $invStmt = $pdo->prepare("INSERT INTO admin_invitations (admin_id, email, role, token_hash, invited_by, expires_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 72 HOUR))");
        $invStmt->execute([$adminId, $user['email'], $user['role'], $tokenHash, (int)(getCurrentAdminId() ?: 1)]);

        $inviteUrl = buildAdminInviteUrl($rawToken);
        [$emailSent, $emailError] = sendAdminInvitationEmail($pdo, $user['email'], $user['full_name'] ?? '', $user['role'], $inviteUrl, getCurrentAdminUsername());

        sendJSONResponse([
            'status' => 'success',
            'message' => $emailSent
                ? "Invitation re-sent to {$user['email']}."
                : "New invite link created for {$user['email']}, but email delivery failed" . ($emailError ? " ({$emailError})" : "") . ". Copy the link below.",
            'email_sent' => (bool)$emailSent,
            'email_error' => $emailError,
            'invite_url' => $inviteUrl,
        ]);
    } catch (PDOException $e) {
        error_log('Resend invite error: ' . $e->getMessage());
        sendJSONResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}

function handleToggleAdminStatus($pdo, $data) {
    $adminId = (int)($data['id'] ?? 0);
    $isActive = (int)($data['is_active'] ?? 0) === 1 ? 1 : 0;

    if ($adminId <= 0) {
        sendJSONResponse(['status' => 'error', 'message' => 'Invalid admin ID.'], 400);
    }
    if ($adminId === (int)(getCurrentAdminId() ?? 0)) {
        sendJSONResponse(['status' => 'error', 'message' => 'You cannot deactivate your own account.'], 400);
    }

    try {
        $stmt = $pdo->prepare("UPDATE admin_users SET is_active = ?, updated_at = NOW() WHERE id = ? AND invite_status = 'active'");
        $stmt->execute([$isActive, $adminId]);
        sendJSONResponse(['status' => 'success', 'message' => $isActive ? 'Admin account activated.' : 'Admin account deactivated.']);
    } catch (PDOException $e) {
        error_log('Toggle admin status error: ' . $e->getMessage());
        sendJSONResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}

function handleDeleteAdmin($pdo, $data) {
    $adminId = (int)($data['id'] ?? 0);
    if ($adminId <= 0) {
        sendJSONResponse(['status' => 'error', 'message' => 'Invalid admin ID.'], 400);
    }
    if ($adminId === (int)(getCurrentAdminId() ?? 0)) {
        sendJSONResponse(['status' => 'error', 'message' => 'You cannot delete your own account.'], 400);
    }

    try {
        $pdo->prepare("DELETE FROM admin_invitations WHERE admin_id = ?")->execute([$adminId]);
        $pdo->prepare("DELETE FROM admin_users WHERE id = ?")->execute([$adminId]);
        sendJSONResponse(['status' => 'success', 'message' => 'Admin account removed.']);
    } catch (PDOException $e) {
        error_log('Delete admin error: ' . $e->getMessage());
        sendJSONResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}
?>
