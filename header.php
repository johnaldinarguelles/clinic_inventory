<?php require_once 'auth.php'; require_login(); ?>
<!doctype html>
<html>
<head>
  <title>Clinic Inventory System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark medical-nav shadow-sm sticky-top">
  <div class="container-fluid px-4">
    <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-heart-pulse-fill me-2"></i>Clinic Inventory</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div id="nav" class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="reports.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-clipboard2-pulse me-1"></i>Consultations</a></li>
        <li class="nav-item"><a class="nav-link" href="medicines.php"><i class="bi bi-capsule me-1"></i>Medicine Stocks</a></li>
        <li class="nav-item"><a class="nav-link" href="medicine_transactions.php"><i class="bi bi-arrow-left-right me-1"></i>Stock History</a></li>
        <li class="nav-item"><a class="nav-link" href="employees.php"><i class="bi bi-people me-1"></i>Employees</a></li>
        <?php if($_SESSION['role']==='admin'): ?>
          <li class="nav-item"><a class="nav-link" href="audit_logs.php"><i class="bi bi-shield-check me-1"></i>Audit Logs</a></li>
          <li class="nav-item"><a class="nav-link" href="users.php"><i class="bi bi-person-gear me-1"></i>Users</a></li>
        <?php endif; ?>
      </ul>
      <span class="navbar-text text-white-50 me-3 small"><?=e($_SESSION['full_name'])?> (<?=e($_SESSION['role'])?>)</span>
      <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
    </div>
  </div>
</nav>
<main class="container-fluid px-4 py-4">
