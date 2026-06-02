<?php
require_once 'auth.php'; require_login();
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="medicine_stocks_'.date('Ymd_His').'.xls"');
$rows=$pdo->query('SELECT medicine_name,current_stock,unit,reorder_level,batch_number,supplier,expiration_date,updated_at FROM medicines ORDER BY medicine_name')->fetchAll();
echo "<table border='1'><tr><th>Medicine</th><th>Current Stock</th><th>Unit</th><th>Reorder Level</th><th>Batch No.</th><th>Supplier</th><th>Expiry Date</th><th>Status</th><th>Updated At</th></tr>";
foreach($rows as $r){ $status=((int)$r['current_stock'] <= (int)$r['reorder_level']) ? 'Low Stock' : 'OK'; if(!empty($r['expiration_date']) && $r['expiration_date'] < date('Y-m-d')) $status='Expired'; elseif(!empty($r['expiration_date']) && $r['expiration_date'] <= date('Y-m-d', strtotime('+60 days'))) $status='Expiring Soon'; echo '<tr><td>'.e($r['medicine_name']).'</td><td>'.e($r['current_stock']).'</td><td>'.e($r['unit']).'</td><td>'.e($r['reorder_level']).'</td><td>'.e($r['batch_number']).'</td><td>'.e($r['supplier']).'</td><td>'.e($r['expiration_date']).'</td><td>'.e($status).'</td><td>'.e($r['updated_at']).'</td></tr>'; }
echo '</table>';
?>
