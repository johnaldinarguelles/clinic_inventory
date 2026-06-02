<?php
function audit_log($pdo, $action, $tableName, $recordId = null, $oldData = null, $newData = null){
    try {
        $uid = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, table_name, record_id, old_value, new_value, ip_address, user_agent) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $uid,
            $action,
            $tableName,
            $recordId,
            $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_UNICODE),
            $newData === null ? null : json_encode($newData, JSON_UNESCAPED_UNICODE),
            $ip,
            $ua
        ]);
    } catch (Exception $e) {
        // Do not stop the main transaction if audit logging fails.
    }
}
?>
