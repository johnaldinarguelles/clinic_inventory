<?php
require_once 'auth.php'; require_login(); require_once 'audit.php';
$id=(int)($_GET['id'] ?? 0); if($id<=0){ header('Location: index.php'); exit; }
try{
 $pdo->beginTransaction();
 $old=$pdo->prepare('SELECT * FROM consultation_entries WHERE id=?'); $old->execute([$id]); $old=$old->fetch();
 $items=$pdo->prepare('SELECT cm.*, m.current_stock FROM consultation_medicines cm JOIN medicines m ON m.id=cm.medicine_id WHERE cm.consultation_id=? FOR UPDATE'); $items->execute([$id]);
 foreach($items->fetchAll() as $it){
   $prev=(int)$it['current_stock']; $new=$prev+(int)$it['quantity_used'];
   $pdo->prepare('UPDATE medicines SET current_stock=? WHERE id=?')->execute([$new,$it['medicine_id']]);
   $pdo->prepare('INSERT INTO medicine_stock_logs (medicine_id, action_type, quantity, previous_stock, new_stock, reference_type, reference_id, remarks, created_by) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$it['medicine_id'],'RETURN',$it['quantity_used'],$prev,$new,'CONSULTATION_DELETE',$id,'Returned due to deleted consultation entry #'.$id,$_SESSION['user_id']]);
 }
 $pdo->prepare('DELETE FROM consultation_entries WHERE id=?')->execute([$id]);
 audit_log($pdo,'DELETE','consultation_entries',$id,$old,null);
 $pdo->commit(); header('Location: index.php?msg=Entry deleted and medicine stock returned.');
}catch(Exception $e){ if($pdo->inTransaction()) $pdo->rollBack(); die('Delete failed: '.e($e->getMessage())); }
?>
