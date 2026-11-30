<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/helpers.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$secret = trim((string)getenv('CRON_SECRET'));
$provided = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
if ($secret === '' || !preg_match('/^Bearer\s+(.+)$/i', $provided, $m) || !hash_equals($secret, trim($m[1]))) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Unauthorized.']);
    exit;
}
try {
    $result = retry_photo_cleanup($pdo, 50);
    http_response_code(200);
    echo json_encode(['success'=>true,'result'=>$result]);
} catch (Throwable $e) {
    error_log('Scheduled photo cleanup failed: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Cleanup worker failed.']);
}
