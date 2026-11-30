<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function recovery_reply(int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function recovery_ip(): string {
    $forwarded = array_reverse(array_map('trim', explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))));
    foreach ($forwarded as $candidate) {
        if (filter_var($candidate, FILTER_VALIDATE_IP)) return $candidate;
    }
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : 'unknown';
}
function recovery_rate_limit(PDO $pdo, string $bucket, int $maxAttempts, int $windowSeconds): bool {
    $pdo->exec("DELETE FROM public.auth_rate_limits WHERE window_started_at < now() - interval '24 hours'");
    $sql = "INSERT INTO public.auth_rate_limits (bucket_key, window_started_at, attempts)
            VALUES (?, now(), 1)
            ON CONFLICT (bucket_key) DO UPDATE SET
              attempts = CASE WHEN public.auth_rate_limits.window_started_at <= now() - make_interval(secs => CAST(? AS integer))
                THEN 1 ELSE public.auth_rate_limits.attempts + 1 END,
              window_started_at = CASE WHEN public.auth_rate_limits.window_started_at <= now() - make_interval(secs => CAST(? AS integer))
                THEN now() ELSE public.auth_rate_limits.window_started_at END
            RETURNING attempts";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bucket, $windowSeconds, $windowSeconds]);
    return (int)$stmt->fetchColumn() <= $maxAttempts;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') recovery_reply(405, ['success'=>false, 'message'=>'Use POST for this action.']);
$action = (string)($_GET['action'] ?? '');
$data = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($data)) $data = [];

try {
    $ipHash = hash('sha256', recovery_ip());
    if ($action === 'request') {
        $email = mb_strtolower(trim((string)($data['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            recovery_reply(422, ['success'=>false, 'message'=>'Enter a valid account email address.']);
        }
        $emailHash = hash('sha256', $email);
        if (!recovery_rate_limit($pdo, 'password-reset-ip:' . $ipHash, 5, 3600)
            || !recovery_rate_limit($pdo, 'password-reset-email:' . $emailHash, 3, 3600)) {
            recovery_reply(429, ['success'=>false, 'message'=>'Too many recovery requests. Please try again later.']);
        }
        $apiKey = trim((string)getenv('RESEND_API_KEY'));
        $from = trim((string)getenv('PASSWORD_RESET_FROM'));
        $appUrl = rtrim(trim((string)getenv('APP_URL')), '/');
        if ($apiKey === '' || $from === '' || str_contains($from, "\r") || str_contains($from, "\n")
            || !preg_match('~^https://~i', $appUrl) || !filter_var($appUrl, FILTER_VALIDATE_URL)) {
            recovery_reply(503, ['success'=>false, 'message'=>'Email password recovery is not configured yet. Please contact the clinic administrator.']);
        }

        $lookup = $pdo->prepare("SELECT id, full_name, email FROM users WHERE LOWER(email)=LOWER(?) AND status='Active' LIMIT 1");
        $lookup->execute([$email]);
        $account = $lookup->fetch();
        if ($account) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $save = $pdo->prepare("UPDATE users SET password_reset_token_hash=?, password_reset_expires=now()+interval '30 minutes' WHERE id=?");
            $save->execute([$tokenHash, (int)$account['id']]);
            $resetUrl = $appUrl . '/#reset=' . rawurlencode($token);
            $safeName = htmlspecialchars((string)$account['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = '<p>Hello ' . $safeName . ',</p><p>We received a request to reset your VETCARE password.</p><p><a href="' . $safeUrl . '">Reset your password</a></p><p>This link expires in 30 minutes and can only be used once. If you did not request this, ignore this email.</p>';
            $payload = json_encode(['from'=>$from, 'to'=>[(string)$account['email']], 'subject'=>'Reset your VETCARE password', 'html'=>$html], JSON_UNESCAPED_SLASHES);
            $ch = curl_init('https://api.resend.com/emails');
            curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>15,
                CURLOPT_HTTPHEADER=>['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'], CURLOPT_POSTFIELDS=>$payload]);
            $mailBody = curl_exec($ch);
            $mailStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $mailError = curl_error($ch);
            curl_close($ch);
            if ($mailBody === false || $mailStatus < 200 || $mailStatus >= 300) {
                $pdo->prepare('UPDATE users SET password_reset_token_hash=NULL,password_reset_expires=NULL WHERE id=? AND password_reset_token_hash=?')->execute([(int)$account['id'], $tokenHash]);
                error_log('Password recovery email delivery failed (HTTP ' . $mailStatus . '): ' . $mailError);
                // Return the same response for known and unknown accounts to prevent enumeration.
            }
        }
        recovery_reply(200, ['success'=>true, 'message'=>'If an active account matches that email, a password reset link has been sent.']);
    }

    if ($action === 'reset') {
        $token = trim((string)($data['token'] ?? ''));
        $password = (string)($data['password'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) recovery_reply(400, ['success'=>false, 'message'=>'This reset link is invalid or has expired. Request a new one.']);
        if (strlen($password) < 8 || strlen($password) > 72) recovery_reply(422, ['success'=>false, 'message'=>'Password must be between 8 and 72 bytes.']);
        if (!recovery_rate_limit($pdo, 'password-reset-complete-ip:' . $ipHash, 10, 3600)) {
            recovery_reply(429, ['success'=>false, 'message'=>'Too many password reset attempts. Please try again later.']);
        }
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare('SELECT id FROM users WHERE password_reset_token_hash=? AND password_reset_expires>now() FOR UPDATE');
            $find->execute([hash('sha256', $token)]);
            $userId = (int)$find->fetchColumn();
            if (!$userId) {
                $pdo->rollBack();
                recovery_reply(400, ['success'=>false, 'message'=>'This reset link is invalid or has expired. Request a new one.']);
            }
            $update = $pdo->prepare('UPDATE users SET password_hash=?,auth_version=auth_version+1,password_reset_token_hash=NULL,password_reset_expires=NULL WHERE id=?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        recovery_reply(200, ['success'=>true, 'message'=>'Your password has been reset. You can now sign in with your new password.']);
    }
    recovery_reply(400, ['success'=>false, 'message'=>'Unknown password recovery action.']);
} catch (Throwable $e) {
    error_log('Password recovery endpoint error: ' . $e->getMessage());
    recovery_reply(500, ['success'=>false, 'message'=>'The server could not process the recovery request. Please try again later.']);
}
