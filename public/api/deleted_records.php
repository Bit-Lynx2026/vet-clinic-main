<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function deleted_reply(int $status, array $body): never { http_response_code($status); echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
$account = $_SESSION['account'] ?? null;
if (!is_array($account) || empty($account['id'])) deleted_reply(401, ['success'=>false,'message'=>'Please sign in again.']);
if (($account['role'] ?? '') !== 'Administrator') deleted_reply(403, ['success'=>false,'message'=>'Only administrators can recover deleted records.']);
$actor = (int)$account['id'];
$allowed = ['pets','vaccinations','adoption_records','users','clinic_closures'];
try {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $q = $pdo->prepare("SELECT id,entity_type,original_id,deleted_by,deleted_at,deletion_reason FROM public.deleted_records WHERE restored_at IS NULL AND purged_at IS NULL ORDER BY deleted_at DESC LIMIT 200");
    $q->execute(); deleted_reply(200, ['success'=>true,'records'=>$q->fetchAll(PDO::FETCH_ASSOC)]);
  }
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') deleted_reply(405,['success'=>false,'message'=>'Method not allowed.']);
  $input = json_decode(file_get_contents('php://input') ?: '{}', true); if (!is_array($input)) $input=[];
  $id = (int)($input['archive_id'] ?? 0); $action = (string)($_GET['action'] ?? '');
  if ($id < 1) deleted_reply(422,['success'=>false,'message'=>'Select a deleted record.']);
  $pdo->beginTransaction();
  $q = $pdo->prepare('SELECT * FROM public.deleted_records WHERE id=? AND restored_at IS NULL AND purged_at IS NULL FOR UPDATE');
  $q->execute([$id]); $archive = $q->fetch(PDO::FETCH_ASSOC);
  if (!$archive) { $pdo->rollBack(); deleted_reply(404,['success'=>false,'message'=>'Deleted record not found.']); }
  if ($action === 'restore') {
    $table = (string)$archive['entity_type']; if (!in_array($table,$allowed,true)) throw new RuntimeException('Unsupported record type.');
    $snapshot = json_decode((string)$archive['record_snapshot'],true);
    if (!is_array($snapshot) || !$snapshot) throw new RuntimeException('Archived data is invalid.');
    $columns=[]; $values=[];
    foreach ($snapshot as $column=>$value) {
      if (!preg_match('/^[a-z_][a-z0-9_]*$/i',(string)$column)) continue;
      $columns[]='"'.$column.'"'; $values[]=$value;
    }
    if (!$columns) throw new RuntimeException('No restorable fields found.');
    $sql='INSERT INTO public."'.$table.'" ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')';
    $pdo->prepare($sql)->execute($values);
    $pdo->prepare('UPDATE public.deleted_records SET restored_by=?,restored_at=now() WHERE id=?')->execute([$actor,$id]);
    $pdo->commit(); deleted_reply(200,['success'=>true,'message'=>'Record restored.']);
  }
  if ($action === 'purge') {
    $pdo->prepare("UPDATE public.deleted_records SET purged_by=?,purged_at=now(),record_snapshot='{}'::jsonb WHERE id=?")->execute([$actor,$id]);
    $pdo->commit(); deleted_reply(200,['success'=>true,'message'=>'Archived data permanently removed. Audit metadata retained.']);
  }
  $pdo->rollBack(); deleted_reply(400,['success'=>false,'message'=>'Unknown action.']);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  error_log('Deleted records API error: '.$e->getMessage());
  deleted_reply(409,['success'=>false,'message'=>'Unable to restore or purge this record. It may have a dependency conflict; review the database and try again.']);
}
