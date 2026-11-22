<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';
redirect_if_logged_in();

$pdo = get_db();
$errors = [];
$successMsg = '';

$step = 'email';
if (isset($_SESSION['password_reset'])) {
    $step = !empty($_SESSION['password_reset']['verified']) ? 'reset' : 'verify';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'send_code') {
        $email = trim((string)($_POST['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } else {
            $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user === false) {
                $errors[] = 'No account found with this email address.';
            } else {
                $code = (string)random_int(100000, 999999);
                $subject = 'Password Reset Code - ' . MAIL_FROM_NAME;
                $body = "Hello {$user['name']},\n\n"
                    . "Your password reset verification code is: {$code}\n\n"
                    . "This code will expire in 10 minutes.\n\n"
                    . "Best regards,\n" . MAIL_FROM_NAME;

                if (send_app_email($email, $subject, $body)) {
                    $_SESSION['password_reset'] = [
                        'email'    => $email,
                        'code'     => $code,
                        'expires'  => time() + 600,
                        'verified' => false,
                    ];
                    $step = 'verify';
                    $successMsg = 'A 6-digit verification code has been sent to your email.';
                } else {
                    $errors[] = 'Failed to send verification email. Please try again later.';
                }
            }
        }
    } elseif ($action === 'verify_code') {
        $codeInput = trim((string)($_POST['code'] ?? ''));
        $resetData = $_SESSION['password_reset'] ?? null;

        if ($resetData === null || time() > (int)$resetData['expires']) {
            unset($_SESSION['password_reset']);
            $step = 'email';
            $errors[] = 'Verification code expired. Please request a new one.';
        } elseif ($codeInput !== (string)$resetData['code']) {
            $step = 'verify';
            $errors[] = 'Invalid verification code.';
        } else {
            $_SESSION['password_reset']['verified'] = true;
            $step = 'reset';
            $successMsg = 'Code verified. Please enter your new password.';
        }
    } elseif ($action === 'reset_password') {
        $resetData = $_SESSION['password_reset'] ?? null;
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($resetData === null || empty($resetData['verified'])) {
            unset($_SESSION['password_reset']);
            $step = 'email';
            $errors[] = 'Session expired. Please start again.';
        } elseif (strlen($newPassword) < 6) {
            $step = 'reset';
            $errors[] = 'Password must be at least 6 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $step = 'reset';
            $errors[] = 'Passwords do not match.';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE email = :email');
            $update->execute([
                ':hash'  => $hash,
                ':email' => $resetData['email'],
            ]);
            unset($_SESSION['password_reset']);
            $step = 'done';
            $successMsg = 'Your password has been reset successfully. You can now sign in.';
        }
    } elseif ($action === 'restart') {
        unset($_SESSION['password_reset']);
        $step = 'email';
    }
}

$pageTitle = 'Forgot Password - Invoice Mananger';
require __DIR__ . '/header.php';
?>

<div class="mx-auto max-w-md rounded-2xl border border-border bg-surface p-6 shadow-sm">
    <h1 class="mb-2 text-2xl font-bold text-text">Reset Password</h1>
    <p class="mb-5 text-sm text-text-muted">Recover access to your account using your email.</p>

    <?php if ($successMsg !== ''): ?>
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
            <?= e($successMsg) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($step === 'email'): ?>
        <form method="POST" action="forgot_password.php" class="space-y-4">
            <input type="hidden" name="action" value="send_code">
            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-text">Email Address</label>
                <input type="email" id="email" name="email" required
                       class="w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-text focus:border-primary focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-lg bg-primary py-2.5 font-semibold text-white transition hover:bg-primary-hover">
                Send Verification Code
            </button>
        </form>
    <?php elseif ($step === 'verify'): ?>
        <form method="POST" action="forgot_password.php" class="space-y-4">
            <input type="hidden" name="action" value="verify_code">
            <div>
                <label for="code" class="mb-1 block text-sm font-medium text-text">6-Digit Verification Code</label>
                <input type="text" id="code" name="code" maxlength="6" required placeholder="123456"
                       class="w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-text tracking-widest focus:border-primary focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-lg bg-primary py-2.5 font-semibold text-white transition hover:bg-primary-hover">
                Verify Code
            </button>
        </form>
        <form method="POST" action="forgot_password.php" class="mt-3 text-center">
            <input type="hidden" name="action" value="restart">
            <button type="submit" class="text-xs font-medium text-text-muted hover:text-text">Use a different email</button>
        </form>
    <?php elseif ($step === 'reset'): ?>
        <form method="POST" action="forgot_password.php" class="space-y-4">
            <input type="hidden" name="action" value="reset_password">
            <div>
                <label for="new_password" class="mb-1 block text-sm font-medium text-text">New Password</label>
                <input type="password" id="new_password" name="new_password" minlength="6" required
                       class="w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-text focus:border-primary focus:outline-none">
            </div>
            <div>
                <label for="confirm_password" class="mb-1 block text-sm font-medium text-text">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required
                       class="w-full rounded-lg border border-slate-300 bg-surface px-3 py-2 text-text focus:border-primary focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-lg bg-primary py-2.5 font-semibold text-white transition hover:bg-primary-hover">
                Save New Password
            </button>
        </form>
    <?php else: ?>
        <a href="login.php" class="block w-full rounded-lg bg-primary py-2.5 text-center font-semibold text-white transition hover:bg-primary-hover">
            Go to Sign In
        </a>
    <?php endif; ?>

    <p class="mt-4 text-center text-sm text-text-muted">
        Remembered your password? <a href="login.php" class="font-medium text-primary hover:underline">Sign In</a>
    </p>
</div>

<?php require __DIR__ . '/footer.php'; ?>
