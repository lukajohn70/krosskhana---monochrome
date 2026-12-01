<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$rawToken = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$isValidToken = false;
$inviteRecord = null;
$error = '';

$pdo = getDBConnection();

if ($rawToken !== '' && $pdo) {
    try {
        $tokenHash = hash('sha256', $rawToken);
        $stmt = $pdo->prepare("
            SELECT ai.*, u.id AS user_id, u.full_name, u.phone, u.invite_status
            FROM admin_invitations ai
            JOIN admin_users u ON ai.admin_id = u.id
            WHERE ai.token_hash = ?
              AND ai.accepted_at IS NULL
              AND ai.expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $inviteRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($inviteRecord) {
            $isValidToken = true;
        } else {
            $error = 'This invitation link is invalid or has expired. Ask an existing administrator to send a new invitation.';
        }
    } catch (Exception $e) {
        error_log('Invite token verification error: ' . $e->getMessage());
        $error = 'A database error occurred while verifying your invitation.';
    }
} else {
    $error = 'No invitation token provided. Please open the invitation link sent to your email.';
}

$fullNameInput = $inviteRecord['full_name'] ?? '';
$usernameInput = '';
$phoneInput = $inviteRecord['phone'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isValidToken) {
    $fullNameInput = trim($_POST['full_name'] ?? '');
    $usernameInput = trim($_POST['username'] ?? '');
    $phoneInput = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($fullNameInput === '') {
        $error = 'Please enter your full name.';
    } elseif (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $usernameInput)) {
        $error = 'Username must be 3–50 characters and contain only letters, numbers, dots, underscores, or hyphens.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $checkUser = $pdo->prepare("SELECT id FROM admin_users WHERE LOWER(username) = LOWER(?) AND id != ? LIMIT 1");
            $checkUser->execute([$usernameInput, $inviteRecord['user_id']]);
            if ($checkUser->fetch()) {
                $error = 'That username is already taken. Please choose another one.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $updateStmt = $pdo->prepare("
                    UPDATE admin_users
                    SET username = ?,
                        full_name = ?,
                        phone = ?,
                        password_hash = ?,
                        is_active = 1,
                        invite_status = 'active',
                        must_setup_2fa = 1,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([
                    $usernameInput,
                    $fullNameInput,
                    $phoneInput !== '' ? $phoneInput : null,
                    $passwordHash,
                    $inviteRecord['user_id'],
                ]);

                $pdo->prepare("UPDATE admin_invitations SET accepted_at = NOW() WHERE id = ?")->execute([$inviteRecord['id']]);

                // Clear any existing admin session so the newly onboarded admin can sign in cleanly
                unset(
                    $_SESSION['admin_logged_in'],
                    $_SESSION['admin_2fa_verified'],
                    $_SESSION['admin_2fa_pending'],
                    $_SESSION['admin_2fa_user_id'],
                    $_SESSION['admin_2fa_action'],
                    $_SESSION['admin_user_id'],
                    $_SESSION['admin_username'],
                    $_SESSION['admin_role'],
                    $_SESSION['admin_email']
                );

                header('Location: login.php?invited=1');
                exit;
            }
        } catch (Exception $e) {
            error_log('Accept invite error: ' . $e->getMessage());
            $error = 'Failed to complete your profile setup. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Admin Profile - Krosskhana Admin</title>
    <link rel="icon" type="image/png" href="../assets/logos/Krosskhana-05.png">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        poppins: ['Poppins', 'sans-serif'],
                        orbitron: ['Orbitron', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        @font-face {
            font-family: 'Orbitron';
            src: url('../assets/fonts/Orbitron-VariableFont_wght.ttf') format('truetype');
            font-weight: 100 900;
            font-style: normal;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-black to-gray-900 min-h-screen font-poppins flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-6">
        <div class="text-center">
            <img class="mx-auto h-16 w-auto" src="../assets/logos/Krosskhana-02.png" alt="Krosskhana">
            <h2 class="mt-5 text-3xl font-extrabold text-white font-orbitron">
                Set Up Your Profile
            </h2>
            <?php if ($isValidToken): ?>
                <p class="mt-2 text-sm text-gray-400">
                    Invited as <span class="text-white font-semibold capitalize"><?php echo htmlspecialchars($inviteRecord['role']); ?></span>
                    &bull; <?php echo htmlspecialchars($inviteRecord['email']); ?>
                </p>
            <?php endif; ?>
        </div>

        <div class="bg-white/10 backdrop-blur-xl rounded-2xl p-8 shadow-2xl border border-white/20">
            <?php if ($error): ?>
                <div class="mb-5 p-4 rounded-xl text-sm bg-red-500/20 border border-red-500/40 text-red-200 flex items-start gap-3">
                    <i class="fas fa-exclamation-circle text-lg mt-0.5"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($isValidToken): ?>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($rawToken); ?>">

                    <div>
                        <label for="full_name" class="block text-sm font-medium text-gray-300 mb-1">Full Name *</label>
                        <input id="full_name" name="full_name" type="text" required value="<?php echo htmlspecialchars($fullNameInput); ?>"
                            class="w-full px-4 py-3 border border-white/20 rounded-lg placeholder-gray-400 text-white bg-white/10 focus:outline-none focus:ring-2 focus:ring-red-500"
                            placeholder="e.g. Jane Doe">
                    </div>

                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-300 mb-1">Username *</label>
                        <input id="username" name="username" type="text" required minlength="3" maxlength="50" value="<?php echo htmlspecialchars($usernameInput); ?>"
                            class="w-full px-4 py-3 border border-white/20 rounded-lg placeholder-gray-400 text-white bg-white/10 focus:outline-none focus:ring-2 focus:ring-red-500"
                            placeholder="e.g. janedoe">
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-300 mb-1">Phone Number (Optional)</label>
                        <input id="phone" name="phone" type="tel" value="<?php echo htmlspecialchars($phoneInput); ?>"
                            class="w-full px-4 py-3 border border-white/20 rounded-lg placeholder-gray-400 text-white bg-white/10 focus:outline-none focus:ring-2 focus:ring-red-500"
                            placeholder="e.g. 08012345678">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-300 mb-1">Password *</label>
                        <input id="password" name="password" type="password" required minlength="8"
                            class="w-full px-4 py-3 border border-white/20 rounded-lg placeholder-gray-400 text-white bg-white/10 focus:outline-none focus:ring-2 focus:ring-red-500"
                            placeholder="Minimum 8 characters">
                    </div>

                    <div>
                        <label for="password_confirm" class="block text-sm font-medium text-gray-300 mb-1">Confirm Password *</label>
                        <input id="password_confirm" name="password_confirm" type="password" required minlength="8"
                            class="w-full px-4 py-3 border border-white/20 rounded-lg placeholder-gray-400 text-white bg-white/10 focus:outline-none focus:ring-2 focus:ring-red-500"
                            placeholder="Re-enter your password">
                    </div>

                    <button type="submit" class="w-full py-3.5 px-4 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white font-bold rounded-xl shadow-lg transition-all">
                        Complete Profile &amp; Activate Account
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center">
                    <a href="login.php" class="inline-flex items-center px-5 py-2.5 bg-white text-black font-semibold rounded-lg text-sm hover:bg-gray-200 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Admin Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
