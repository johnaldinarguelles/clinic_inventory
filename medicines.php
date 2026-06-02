<?php
require_once 'header.php';
require_once 'audit.php';
function redirect_med($msg, $type = 'success')
{
    header('Location: medicines.php?msg=' . urlencode($msg) . '&type=' . $type);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $name = trim($_POST['medicine_name'] ?? '');
            $qty = (int)($_POST['quantity'] ?? 0);
            $unit = trim($_POST['unit'] ?? 'pcs');
            $reorder = (int)($_POST['reorder_level'] ?? 10);
            $batch = trim($_POST['batch_number'] ?? '');
            $supplier = trim($_POST['supplier'] ?? '');
            // $expiry = ($_POST['expiration_date'] ?? '') ?: null;
            $expiration_date = $_POST['expiration_date'] ?? null;
            if ($name === '' || $qty < 0 || $reorder < 0) throw new Exception('Please provide valid medicine details.');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM medicines WHERE medicine_name=? FOR UPDATE');
            $stmt->execute([$name]);
            $old = $stmt->fetch();
            if ($old) {
                $newStock = (int)$old['current_stock'] + $qty;
                $pdo->prepare('UPDATE medicines SET current_stock=?, unit=?, reorder_level=?, batch_number=?, supplier=?, expiration_date=? WHERE id=?')
                    ->execute([$newStock, $unit, $reorder, $batch ?: null, $supplier ?: null, $expiration_date, $old['id']]);
                $mid = $old['id'];
                $new = array_merge($old, ['current_stock' => $newStock, 'unit' => $unit, 'reorder_level' => $reorder, 'batch_number' => $batch, 'supplier' => $supplier, 'expiration_date' => $expiration_date]);
                audit_log($pdo, 'RESTOCK', 'medicines', $mid, $old, $new);
            } else {
                $pdo->prepare('INSERT INTO medicines (medicine_name,current_stock,unit,reorder_level,batch_number,supplier,expiration_date) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$name, $qty, $unit, $reorder, $batch ?: null, $supplier ?: null, $expiration_date]);
                $mid = $pdo->lastInsertId();
                audit_log($pdo, 'CREATE', 'medicines', $mid, null, compact('name', 'qty', 'unit', 'reorder', 'batch', 'supplier', 'expiration_date'));
                $old = ['current_stock' => 0];
                $newStock = $qty;
            }
            if ($qty > 0) {
                $pdo->prepare('INSERT INTO medicine_stock_logs (medicine_id,action_type,quantity,previous_stock,new_stock,reference_type,remarks,created_by) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$mid, 'ADD', $qty, (int)($old['current_stock'] ?? 0), $newStock, 'RESTOCK', 'Added/restocked from Medicine Stocks module', $_SESSION['user_id']]);
            }
            $pdo->commit();
            redirect_med('Medicine added/restocked successfully.');
        }
        if ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['medicine_name'] ?? '');
            $stock = (int)($_POST['current_stock'] ?? 0);
            $unit = trim($_POST['unit'] ?? 'pcs');
            $reorder = (int)($_POST['reorder_level'] ?? 10);
            $batch = trim($_POST['batch_number'] ?? '');
            $supplier = trim($_POST['supplier'] ?? '');
            // $expiry = ($_POST['expiration_date'] ?? '') ?: null;
            $expiration_date = $_POST['expiration_date'] ?? null;
            if ($id <= 0 || $name === '' || $stock < 0 || $reorder < 0) throw new Exception('Please provide valid update details.');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM medicines WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $old = $stmt->fetch();
            if (!$old) throw new Exception('Medicine not found.');
            $pdo->prepare('UPDATE medicines SET medicine_name=?, current_stock=?, unit=?, reorder_level=?, batch_number=?, supplier=?, expiration_date=? WHERE id=?')
                ->execute([$name, $stock, $unit, $reorder, $batch ?: null, $supplier ?: null, $expiration_date, $id]);
            $new = array_merge($old, ['medicine_name' => $name, 'current_stock' => $stock, 'unit' => $unit, 'reorder_level' => $reorder, 'batch_number' => $batch, 'supplier' => $supplier, 'expiration_date' => $expiration_date]);
            audit_log($pdo, 'UPDATE', 'medicines', $id, $old, $new);
            $diff = $stock - (int)$old['current_stock'];
            if ($diff != 0) {
                $pdo->prepare('INSERT INTO medicine_stock_logs (medicine_id,action_type,quantity,previous_stock,new_stock,reference_type,remarks,created_by) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$id, 'ADJUST', abs($diff), (int)$old['current_stock'], $stock, 'MANUAL_ADJUST', 'Manual stock update', $_SESSION['user_id']]);
            }
            $pdo->commit();
            redirect_med('Medicine updated successfully.');
        }
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception('Invalid medicine selected.');
            $used = $pdo->prepare('SELECT COUNT(*) FROM consultation_medicines WHERE medicine_id=?');
            $used->execute([$id]);
            if ((int)$used->fetchColumn() > 0) throw new Exception('This medicine already has consultation records. It cannot be deleted. Set stock to 0 instead.');
            $old = $pdo->prepare('SELECT * FROM medicines WHERE id=?');
            $old->execute([$id]);
            $old = $old->fetch();
            $pdo->prepare('DELETE FROM medicines WHERE id=?')->execute([$id]);
            audit_log($pdo, 'DELETE', 'medicines', $id, $old, null);
            redirect_med('Medicine deleted successfully.');
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        redirect_med($e->getMessage(), 'danger');
    }
}
$rows = $pdo->query('SELECT * FROM medicines ORDER BY medicine_name')->fetchAll();
$msg = $_GET['msg'] ?? '';
$type = $_GET['type'] ?? 'success';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold text-primary mb-0"><i class="bi bi-capsule me-2"></i>Medicine Stocks Maintenance</h3>
        <div class="text-muted">Add or restock at the top. Update/Delete are available in each row.</div>
    </div>
    <button class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#addMedModal"><i class="bi bi-plus-circle me-1"></i>Add Medicine / Restock</button>
</div>
<?php if ($msg): ?><div class="alert alert-<?= e($type) ?>"><?= e($msg) ?></div><?php endif; ?>
<div class="card page-card">
    <div class="card-body">
        <div class="row g-2 mb-3">
            <div class="col-md-5"><input id="medicineSearch" class="form-control" placeholder="Search medicine, supplier, batch, status..."></div>
            <div class="col-md-7 text-md-end"><a class="btn btn-outline-primary btn-sm" href="medicine_transactions.php">Stock History</a> <a class="btn btn-success btn-sm" href="export_medicines.php"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="medicineTable">
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Stock</th>
                        <th>Unit</th>
                        <th>Reorder</th>
                        <th>Batch</th>
                        <th>Expiry</th>
                        <th>Supplier</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): $expired = $r['expiration_date'] && $r['expiration_date'] < date('Y-m-d');
                        $expiring = $r['expiration_date'] && $r['expiration_date'] >= date('Y-m-d') && $r['expiration_date'] <= date('Y-m-d', strtotime('+60 days')); ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['medicine_name']) ?></td>
                            <td class="fw-bold"><?= e($r['current_stock']) ?></td>
                            <td><?= e($r['unit']) ?></td>
                            <td><?= e($r['reorder_level']) ?></td>
                            <td><?= e($r['batch_number'] ?? '') ?></td>
                            <td><?= e($r['expiration_date'] ?? '') ?></td>
                            <td><?= e($r['supplier'] ?? '') ?></td>
                            <td><?php if ($expired): ?><span class="badge text-bg-danger">Expired</span><?php elseif ($expiring): ?><span class="badge text-bg-warning">Expiring Soon</span><?php elseif ($r['current_stock'] <= $r['reorder_level']): ?><span class="badge badge-low">Low Stock</span><?php else: ?><span class="badge badge-ok">OK</span><?php endif; ?></td>
                            <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editMed<?= $r['id'] ?>"><i class="bi bi-pencil-square"></i> Update</button> <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteMed<?= $r['id'] ?>"><i class="bi bi-trash"></i> Delete</button></td>
                        </tr>
                        <div class="modal fade" id="editMed<?= $r['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form method="post" class="modal-content needs-validation" novalidate><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Update Medicine</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button>
                                    </div>
                                    <div class="modal-body row g-3">
                                        <div class="col-md-6"><label class="form-label required">Medicine Name</label><input name="medicine_name" value="<?= e($r['medicine_name']) ?>" class="form-control" required maxlength="191"></div>
                                        <div class="col-md-3"><label class="form-label required">Current Stock</label><input type="number" name="current_stock" value="<?= e($r['current_stock']) ?>" min="0" class="form-control" required></div>
                                        <div class="col-md-3"><label class="form-label">Unit</label><input name="unit" value="<?= e($r['unit']) ?>" class="form-control" maxlength="50"></div>
                                        <div class="col-md-3"><label class="form-label required">Reorder Level</label><input type="number" name="reorder_level" value="<?= e($r['reorder_level']) ?>" min="0" class="form-control" required></div>
                                        <div class="col-md-3"><label class="form-label">Batch No.</label><input name="batch_number" value="<?= e($r['batch_number'] ?? '') ?>" class="form-control"></div>
                                        <div class="col-md-3"><label class="form-label">Expiry Date</label><input type="date" name="expiration_date" value="<?= e($r['expiration_date'] ?? '') ?>" class="form-control"></div>
                                        <div class="col-md-3"><label class="form-label">Supplier</label><input name="supplier" value="<?= e($r['supplier'] ?? '') ?>" class="form-control"></div>
                                        <div class="col-12">
                                            <div class="alert alert-info small mb-0">Stock changes create transaction history and audit logs.</div>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary">Save Update</button></div>
                                </form>
                            </div>
                        </div>
                        <div class="modal fade" id="deleteMed<?= $r['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="post" class="modal-content"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title text-danger">Delete Medicine</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button>
                                    </div>
                                    <div class="modal-body">Delete <b><?= e($r['medicine_name']) ?></b>?<br><span class="text-muted small">Used medicines cannot be deleted to protect history.</span></div>
                                    <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-danger">Delete</button></div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="addMedModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" class="modal-content needs-validation" novalidate><input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-1"></i>Add Medicine / Restock</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label required">Medicine Name</label><input name="medicine_name" class="form-control" required maxlength="191"></div>
                <div class="col-md-3"><label class="form-label required">Quantity to Add</label><input type="number" name="quantity" min="0" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Unit</label><input name="unit" value="pcs" class="form-control"></div>
                <div class="col-md-3"><label class="form-label required">Reorder Level</label><input type="number" name="reorder_level" value="10" min="0" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Batch No.</label><input name="batch_number" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Expiry Date</label><input type="date" name="expiration_date" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Supplier</label><input name="supplier" class="form-control"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>
<script>
    (function() {
        const search = document.getElementById('medicineSearch');
        if (search) {
            search.addEventListener('input', () => {
                const q = search.value.toLowerCase();
                document.querySelectorAll('#medicineTable tbody tr').forEach(tr => {
                    tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }
        document.querySelectorAll('.needs-validation').forEach(form => form.addEventListener('submit', e => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        }));
    })();
</script>
<?php require_once 'footer.php'; ?>