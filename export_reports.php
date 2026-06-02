<?php
require_once 'auth.php'; require_login();
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="clinic_report_'.date('Ymd_His').'.xls"');
$year = (int)($_GET['year'] ?? date('Y'));
$month = $_GET['month'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$section = trim($_GET['section'] ?? '');
$diagnosis = trim($_GET['diagnosis'] ?? '');
$where=[];$params=[];
if($dateFrom!==''){$where[]='c.date_of_consultation >= ?';$params[]=$dateFrom;}
if($dateTo!==''){$where[]='c.date_of_consultation <= ?';$params[]=$dateTo;}
if($dateFrom==='' && $dateTo===''){$where[]='YEAR(c.date_of_consultation)=?';$params[]=$year;if($month!==''){$where[]='MONTH(c.date_of_consultation)=?';$params[]=(int)$month;}}
if($section!==''){$where[]='c.section LIKE ?';$params[]='%'.$section.'%';}
if($diagnosis!==''){$where[]='(c.diagnosis_1 LIKE ? OR c.diagnosis_2 LIKE ?)';$params[]='%'.$diagnosis.'%';$params[]='%'.$diagnosis.'%';}
$whereSql=$where?'WHERE '.implode(' AND ',$where):'';
$stmt=$pdo->prepare("SELECT c.date_of_consultation,c.employee_no,CONCAT(c.surname, ', ', c.first_name) patient,c.section,c.consultation_type,c.diagnosis_1,c.diagnosis_2,GROUP_CONCAT(CONCAT(m.medicine_name,' (',cm.quantity_used,')') SEPARATOR ', ') medicines,c.remarks FROM consultation_entries c LEFT JOIN consultation_medicines cm ON cm.consultation_id=c.id LEFT JOIN medicines m ON m.id=cm.medicine_id $whereSql GROUP BY c.id ORDER BY c.date_of_consultation DESC");
$stmt->execute($params);
$rows=$stmt->fetchAll();
function h($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
?>
<table border="1">
<tr><th colspan="10">Clinic Reports Export</th></tr>
<tr><th>Date</th><th>Employee No</th><th>Patient</th><th>Section</th><th>Type</th><th>Diagnosis 1</th><th>Diagnosis 2</th><th>Medicines</th><th>Remarks</th></tr>
<?php foreach($rows as $r): ?><tr><td><?=h($r['date_of_consultation'])?></td><td><?=h($r['employee_no'])?></td><td><?=h($r['patient'])?></td><td><?=h($r['section'])?></td><td><?=h($r['consultation_type'])?></td><td><?=h($r['diagnosis_1'])?></td><td><?=h($r['diagnosis_2'])?></td><td><?=h($r['medicines'])?></td><td><?=h($r['remarks'])?></td></tr><?php endforeach; ?>
</table>
<br>
<table border="1">
<tr><th colspan="4">Low Stock Monitoring</th></tr>
<tr><th>Medicine</th><th>Current Stock</th><th>Unit</th><th>Reorder Level</th><th>Expiry Date</th><th>Status</th></tr>
<?php foreach($pdo->query('SELECT medicine_name,current_stock,unit,reorder_level,expiration_date FROM medicines WHERE current_stock <= reorder_level OR (expiration_date IS NOT NULL AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)) ORDER BY expiration_date IS NULL, expiration_date ASC, current_stock ASC') as $r): ?><?php $st=((int)$r['current_stock'] <= (int)$r['reorder_level']) ? 'Low Stock' : ((!empty($r['expiration_date']) && $r['expiration_date'] < date('Y-m-d')) ? 'Expired' : 'Expiring Soon'); ?><tr><td><?=h($r['medicine_name'])?></td><td><?=h($r['current_stock'])?></td><td><?=h($r['unit'])?></td><td><?=h($r['reorder_level'])?></td><td><?=h($r['expiration_date'])?></td><td><?=h($st)?></td></tr><?php endforeach; ?>
</table>
