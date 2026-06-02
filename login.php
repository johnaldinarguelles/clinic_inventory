<?php
session_start(); require_once 'db.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $stmt=$pdo->prepare("SELECT * FROM users WHERE username=? AND is_active=1 LIMIT 1");
  $stmt->execute([trim($_POST['username'] ?? '')]);
  $u=$stmt->fetch();
  if($u && password_verify($_POST['password'] ?? '', $u['password'])){
    $_SESSION['user_id']=$u['id']; $_SESSION['full_name']=$u['full_name']; $_SESSION['role']=$u['role'];
    header('Location: index.php'); exit;
  } else $error='Invalid username or password.';
}
?>
<!doctype html><html><head><title>Clinic Login</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/style.css" rel="stylesheet"></head>
<body class="login-bg"><div class="container"><div class="row min-vh-100 align-items-center justify-content-center"><div class="col-md-5 col-lg-4">
<div class="card shadow-lg border-0 rounded-4"><div class="card-body p-4"><div class="text-center mb-4"><div class="medical-logo">✚</div><h4 class="fw-bold text-primary">Clinic Inventory System</h4><p class="text-muted small">Nurse consultation and medicine monitoring</p></div>
<?php if($error): ?><div class="alert alert-danger py-2"><?=e($error)?></div><?php endif; ?>
<form method="post" novalidate><div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control" required autofocus></div><div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div><button class="btn btn-primary w-100">Login</button></form>
<div class="small text-muted mt-3">Default: <b>admin</b> / <b>admin123</b></div></div></div></div></div></div></body></html>