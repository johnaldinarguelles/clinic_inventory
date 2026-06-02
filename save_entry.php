<?php
require_once 'auth.php'; require_login(); require_once 'audit.php';
if($_SERVER['REQUEST_METHOD']!=='POST') exit;
$fields=['date_of_consultation','consultation_time','nwr_wr','consultation_type','employee_no','surname','first_name','section','gender','office_assignment','chief_complaint_1','chief_complaint_2','diagnosis_1','diagnosis_2','intervention_1','intervention_2','date_sl_from','date_sl_to','no_of_days_sl','seen_by_doctor','remarks','clinic_time_out'];
$data=[]; foreach($fields as $f){ $data[$f]=($_POST[$f] ?? '') === '' ? null : trim($_POST[$f]); }
if(!$data['date_of_consultation'] || !$data['surname'] || !$data['first_name']) die('Required fields are missing.');
$medIds=$_POST['medicine_id'] ?? []; $qtys=$_POST['quantity_used'] ?? [];
try{
 $pdo->beginTransaction();
 if(!empty($data['employee_no'])){
   $emp=$pdo->prepare('SELECT * FROM employees WHERE employee_no=? FOR UPDATE'); $emp->execute([$data['employee_no']]); $oldEmp=$emp->fetch();
   if($oldEmp){
     $pdo->prepare('UPDATE employees SET surname=?, first_name=?, gender=?, section=?, office_assignment=?, is_active=1 WHERE employee_no=?')->execute([$data['surname'],$data['first_name'],$data['gender'],$data['section'],$data['office_assignment'],$data['employee_no']]);
   }else{
     $pdo->prepare('INSERT INTO employees (employee_no,surname,first_name,gender,section,office_assignment,created_by) VALUES (?,?,?,?,?,?,?)')->execute([$data['employee_no'],$data['surname'],$data['first_name'],$data['gender'],$data['section'],$data['office_assignment'],$_SESSION['user_id']]);
     audit_log($pdo,'CREATE','employees',$pdo->lastInsertId(),null,$data);
   }
 }
 $cols=implode(',',array_keys($data)).',created_by'; $ph=rtrim(str_repeat('?,',count($data)+1),',');
 $stmt=$pdo->prepare("INSERT INTO consultation_entries ($cols) VALUES ($ph)"); $stmt->execute([...array_values($data), $_SESSION['user_id']]); $cid=$pdo->lastInsertId();
 for($i=0;$i<count($medIds);$i++){
   $mid=(int)$medIds[$i]; $qty=(int)($qtys[$i]??0); if($mid<=0 || $qty<=0) continue;
   $check=$pdo->prepare('SELECT current_stock, medicine_name FROM medicines WHERE id=? FOR UPDATE'); $check->execute([$mid]); $m=$check->fetch();
   if(!$m) throw new Exception('Selected medicine not found.');
   if($qty > (int)$m['current_stock']) throw new Exception('Not enough stock for '.$m['medicine_name'].'. Available: '.$m['current_stock']);
   $prev=(int)$m['current_stock']; $new=$prev-$qty;
   $pdo->prepare('INSERT INTO consultation_medicines (consultation_id, medicine_id, quantity_used) VALUES (?,?,?)')->execute([$cid,$mid,$qty]);
   $pdo->prepare('UPDATE medicines SET current_stock=? WHERE id=?')->execute([$new,$mid]);
   $pdo->prepare('INSERT INTO medicine_stock_logs (medicine_id, action_type, quantity, previous_stock, new_stock, reference_type, reference_id, remarks, created_by) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$mid,'DEDUCT',$qty,$prev,$new,'CONSULTATION',$cid,'Consultation entry #'.$cid,$_SESSION['user_id']]);
 }
 audit_log($pdo,'CREATE','consultation_entries',$cid,null,$data);
 $pdo->commit(); header('Location: index.php?msg=Entry saved and medicine stock updated.');
}catch(Exception $e){ if($pdo->inTransaction()) $pdo->rollBack(); die('Save failed: '.e($e->getMessage())); }
?>
