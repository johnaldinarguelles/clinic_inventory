<?php
require_once 'header.php'; require_once 'audit.php';
function redir_emp($msg,$type='success'){ header('Location: employees.php?msg='.urlencode($msg).'&type='.$type); exit; }
if($_SERVER['REQUEST_METHOD']==='POST'){
  $action=$_POST['action']??'';
  try{
    if($action==='save'){
      $id=(int)($_POST['id']??0); $employee_no=trim($_POST['employee_no']??''); $surname=trim($_POST['surname']??''); $first=trim($_POST['first_name']??''); $gender=trim($_POST['gender']??''); $section=trim($_POST['section']??''); $office=trim($_POST['office_assignment']??''); $active=isset($_POST['is_active'])?1:0;
      if($surname==='' || $first==='') throw new Exception('Surname and first name are required.');
      if($id>0){
        $old=$pdo->prepare('SELECT * FROM employees WHERE id=?'); $old->execute([$id]); $old=$old->fetch();
        $pdo->prepare('UPDATE employees SET employee_no=?,surname=?,first_name=?,gender=?,section=?,office_assignment=?,is_active=? WHERE id=?')->execute([$employee_no?:null,$surname,$first,$gender?:null,$section?:null,$office?:null,$active,$id]);
        audit_log($pdo,'UPDATE','employees',$id,$old,compact('employee_no','surname','first','gender','section','office','active'));
        redir_emp('Employee updated.');
      }else{
        $pdo->prepare('INSERT INTO employees (employee_no,surname,first_name,gender,section,office_assignment,is_active,created_by) VALUES (?,?,?,?,?,?,?,?)')->execute([$employee_no?:null,$surname,$first,$gender?:null,$section?:null,$office?:null,$active,$_SESSION['user_id']]);
        $id=$pdo->lastInsertId(); audit_log($pdo,'CREATE','employees',$id,null,compact('employee_no','surname','first','gender','section','office','active'));
        redir_emp('Employee added.');
      }
    }
    if($action==='delete'){
      $id=(int)($_POST['id']??0); $old=$pdo->prepare('SELECT * FROM employees WHERE id=?'); $old->execute([$id]); $old=$old->fetch();
      $pdo->prepare('DELETE FROM employees WHERE id=?')->execute([$id]); audit_log($pdo,'DELETE','employees',$id,$old,null); redir_emp('Employee deleted.');
    }
  }catch(Exception $e){ redir_emp($e->getMessage(),'danger'); }
}
$q=trim($_GET['q']??''); $params=[]; $sql='SELECT * FROM employees'; if($q!==''){ $sql.=' WHERE employee_no LIKE ? OR surname LIKE ? OR first_name LIKE ? OR section LIKE ?'; $params=array_fill(0,4,'%'.$q.'%'); } $sql.=' ORDER BY surname, first_name LIMIT 500'; $stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();
$msg=$_GET['msg']??''; $type=$_GET['type']??'success';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><div><h3 class="fw-bold text-primary mb-0"><i class="bi bi-people me-2"></i>Employee Masterlist</h3><div class="text-muted">Use this to avoid duplicate names and auto-fill consultation entries.</div></div><button class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#empModal"><i class="bi bi-person-plus me-1"></i>Add Employee</button></div>
<?php if($msg): ?><div class="alert alert-<?=e($type)?>"><?=e($msg)?></div><?php endif; ?>
<div class="card page-card"><div class="card-body"><form class="row g-2 mb-3"><div class="col-md-5"><input name="q" value="<?=e($q)?>" class="form-control" placeholder="Search employee no, name, section..."></div><div class="col-md-2"><button class="btn btn-outline-primary w-100">Search</button></div></form><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Employee No</th><th>Name</th><th>Gender</th><th>Section</th><th>Office</th><th>Status</th><th class="text-end">Action</th></tr></thead><tbody>
<?php foreach($rows as $r): ?>
<tr><td><?=e($r['employee_no'])?></td><td class="fw-semibold"><?=e($r['surname'].', '.$r['first_name'])?></td><td><?=e($r['gender'])?></td><td><?=e($r['section'])?></td><td><?=e($r['office_assignment'])?></td><td><?= $r['is_active']?'<span class="badge text-bg-success">Active</span>':'<span class="badge text-bg-secondary">Inactive</span>' ?></td><td class="text-end"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editEmp<?=$r['id']?>">Update</button> <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delEmp<?=$r['id']?>">Delete</button></td></tr>
<div class="modal fade" id="editEmp<?=$r['id']?>"><div class="modal-dialog modal-lg"><form method="post" class="modal-content needs-validation" novalidate><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$r['id']?>"><div class="modal-header"><h5 class="modal-title">Update Employee</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body row g-3"><?php $x=$r; include __DIR__.'/employee_form_fields.php'; ?></div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary">Save</button></div></form></div></div>
<div class="modal fade" id="delEmp<?=$r['id']?>"><div class="modal-dialog"><form method="post" class="modal-content"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><div class="modal-header"><h5 class="modal-title text-danger">Delete Employee</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body">Delete <b><?=e($r['surname'].', '.$r['first_name'])?></b>?</div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-danger">Delete</button></div></form></div></div>
<?php endforeach; ?></tbody></table></div></div></div>
<div class="modal fade" id="empModal"><div class="modal-dialog modal-lg"><form method="post" class="modal-content needs-validation" novalidate><input type="hidden" name="action" value="save"><div class="modal-header"><h5 class="modal-title">Add Employee</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body row g-3"><?php $x=[]; include __DIR__.'/employee_form_fields.php'; ?></div><div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary">Save</button></div></form></div></div>
<script>document.querySelectorAll('.needs-validation').forEach(form=>form.addEventListener('submit',e=>{if(!form.checkValidity()){e.preventDefault();e.stopPropagation();}form.classList.add('was-validated');}));</script>
<?php require_once 'footer.php'; ?>
