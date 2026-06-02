<?php
require_once 'header.php';
$msg = $_GET['msg'] ?? '';
$types = $pdo->query("SELECT name FROM consultation_types ORDER BY name")->fetchAll();
$diagnoses = $pdo->query("SELECT diagnosis_name, diagnosis_code FROM diagnoses ORDER BY diagnosis_name")->fetchAll();
$interventions = $pdo->query("SELECT name FROM interventions ORDER BY name")->fetchAll();
$meds = $pdo->query("SELECT id, medicine_name, current_stock, unit FROM medicines ORDER BY medicine_name")->fetchAll();
// $employees = $pdo->query("SELECT employee_no,surname,first_name,gender,section,office_assignment FROM employees WHERE is_active=1 ORDER BY surname, first_name LIMIT 1000")->fetchAll();
$employees = $pdo->query("
    SELECT 
        employee_id AS employee_no,
        last_name AS surname,
        first_name,
        '' AS gender,
        section,
        office_based AS office_assignment
    FROM yas2.user_list
    ORDER BY last_name, first_name
    LIMIT 1000
")->fetchAll(PDO::FETCH_ASSOC);
$where = [];
$params = [];
foreach (['employee_no', 'surname', 'section'] as $f) {
    if (!empty($_GET[$f])) {
        $where[] = "$f LIKE ?";
        $params[] = '%' . $_GET[$f] . '%';
    }
}
if (!empty($_GET['date_from'])) {
    $where[] = 'date_of_consultation>=?';
    $params[] = $_GET['date_from'];
}
if (!empty($_GET['date_to'])) {
    $where[] = 'date_of_consultation<=?';
    $params[] = $_GET['date_to'];
}
$sql = 'SELECT c.*, GROUP_CONCAT(CONCAT(m.medicine_name," (",cm.quantity_used,")") SEPARATOR ", ") meds FROM consultation_entries c LEFT JOIN consultation_medicines cm ON cm.consultation_id=c.id LEFT JOIN medicines m ON m.id=cm.medicine_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' GROUP BY c.id ORDER BY c.date_of_consultation DESC, c.id DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold text-primary mb-0"><i class="bi bi-clipboard2-pulse me-2"></i>Consultation Entries</h3>
        <div class="text-muted">Medical consultation monitoring with linked medicine stock deduction</div>
    </div><button class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#entryModal"><i class="bi bi-plus-circle me-1"></i>New Entry</button>
</div>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<div class="card page-card mb-3">
    <div class="card-body">
        <form class="row g-2">
            <div class="col-md-2"><input type="date" name="date_from" value="<?= e($_GET['date_from'] ?? '') ?>" class="form-control"></div>
            <div class="col-md-2"><input type="date" name="date_to" value="<?= e($_GET['date_to'] ?? '') ?>" class="form-control"></div>
            <div class="col-md-2"><input name="employee_no" value="<?= e($_GET['employee_no'] ?? '') ?>" class="form-control" placeholder="Employee No"></div>
            <div class="col-md-2"><input name="surname" value="<?= e($_GET['surname'] ?? '') ?>" class="form-control" placeholder="Surname"></div>
            <div class="col-md-2"><input name="section" value="<?= e($_GET['section'] ?? '') ?>" class="form-control" placeholder="Section"></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-outline-primary w-100">Filter</button><a class="btn btn-success" href="export_consultations.php?<?= e(http_build_query($_GET)) ?>">Excel</a></div>
        </form>
    </div>
</div>
<div class="card page-card">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>Name</th>
                    <th>Section</th>
                    <th>Type</th>
                    <th>Diagnosis</th>
                    <th>Medicines Used</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $r): ?><tr>
                        <td><?= e($r['date_of_consultation']) ?></td>
                        <td><?= e($r['employee_no']) ?></td>
                        <td><?= e($r['surname'] . ', ' . $r['first_name']) ?></td>
                        <td><?= e($r['section']) ?></td>
                        <td><?= e($r['consultation_type']) ?></td>
                        <td><?= e($r['diagnosis_1']) ?></td>
                        <td><?= e($r['meds']) ?></td>
                        <td><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#view<?= $r['id'] ?>">View</button><a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete entry and return medicine stock?')" href="delete.php?id=<?= $r['id'] ?>">Delete</a></td>
                    </tr>
                    <div class="modal fade" id="view<?= $r['id'] ?>">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Entry Details</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-2">
                                        <div class="col-md-6"><b>Patient:</b> <?= e($r['first_name'] . ' ' . $r['surname']) ?></div>
                                        <div class="col-md-6"><b>Medicines:</b> <?= e($r['meds'] ?: 'None') ?></div>
                                        <div class="col-12"><b>Complaint:</b> <?= e($r['chief_complaint_1']) ?></div>
                                        <div class="col-12"><b>Remarks:</b> <?= e($r['remarks']) ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="modal fade" id="entryModal">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form method="post" action="save_entry.php" class="modal-content needs-validation" novalidate>
            <div class="modal-header">
                <h5 class="modal-title text-primary"><i class="bi bi-plus-square me-2"></i>New Consultation Entry</h5><button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label required">Date</label><input type="date" name="date_of_consultation" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-3"><label class="form-label">Time</label><input type="time" name="consultation_time" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Consultation Type</label><select name="consultation_type" class="form-select">
                            <option value="">Select</option><?php foreach ($types as $t): ?><option><?= e($t['name']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-md-3"><label class="form-label">NWR/WR</label><select name="nwr_wr" class="form-select">
                            <option></option>
                            <option>NWR</option>
                            <option>WR</option>
                        </select></div>
                    <div class="col-md-3">
                        <label class="form-label">Employee No.</label>
                        <input name="employee_no" id="employeeNo" class="form-control" list="employeeList">

                        <datalist id="employeeList">
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= e($emp['employee_no']) ?>">
                                    <?= e($emp['surname'] . ', ' . $emp['first_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required">Surname</label>
                        <input name="surname" id="surname" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required">First Name</label>
                        <input name="first_name" id="firstName" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Gender</label>
                        <select name="gender" id="gender" class="form-select">
                            <option></option>
                            <option>Male</option>
                            <option>Female</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Section</label>
                        <input name="section" id="section" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Office Assignment</label>
                        <input name="office_assignment" id="officeAssignment" class="form-control">
                    </div>
                    <div class="col-md-4"><label class="form-label">Seen by Doctor</label><input name="seen_by_doctor" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Chief Complaint 1</label><input name="chief_complaint_1" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Chief Complaint 2</label><input name="chief_complaint_2" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Diagnosis 1</label><select name="diagnosis_1" class="form-select">
                            <option></option><?php foreach ($diagnoses as $d): ?><option><?= e($d['diagnosis_name']) ?><?= $d['diagnosis_code'] !== '' ? ' - ' . e($d['diagnosis_code']) : '' ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Diagnosis 2</label><select name="diagnosis_2" class="form-select">
                            <option></option><?php foreach ($diagnoses as $d): ?><option><?= e($d['diagnosis_name']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Intervention 1</label><select name="intervention_1" class="form-select">
                            <option></option><?php foreach ($interventions as $i): ?><option><?= e($i['name']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Intervention 2</label><select name="intervention_2" class="form-select">
                            <option></option><?php foreach ($interventions as $i): ?><option><?= e($i['name']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-12">
                        <hr>
                        <h6 class="text-primary">Medicine Used <small class="text-muted">Stock will be deducted when saved</small></h6>
                    </div>
                    <div id="medRows" class="col-12">
                        <div class="row g-2 med-row mb-2">
                            <div class="col-md-7"><select name="medicine_id[]" class="form-select med-select">
                                    <option value="">No medicine</option><?php foreach ($meds as $m): ?><option value="<?= $m['id'] ?>" data-stock="<?= $m['current_stock'] ?>"><?= e($m['medicine_name']) ?> | Stock: <?= $m['current_stock'] ?> <?= e($m['unit']) ?></option><?php endforeach; ?>
                                </select></div>
                            <div class="col-md-3"><input type="number" name="quantity_used[]" min="0" class="form-control qty-input" placeholder="Qty used"></div>
                            <div class="col-md-2"><span class="stock-label badge bg-info text-dark mt-2">Stock: -</span></div>
                        </div>
                    </div>
                    <div class="col-12"><button type="button" class="btn btn-sm btn-outline-secondary" id="addMed">+ Add another medicine</button></div>
                    <div class="col-md-3"><label class="form-label">SL From</label><input type="date" name="date_sl_from" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">SL To</label><input type="date" name="date_sl_to" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">No. of Days SL</label><input type="number" step="0.5" name="no_of_days_sl" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Clinic Time Out</label><input type="time" name="clinic_time_out" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary">Save Entry</button></div>
        </form>
    </div>
</div>
<script>
    const employeeMaster = <?= json_encode($employees, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    (function() {
        'use strict';
        document.querySelectorAll('.needs-validation').forEach(form => form.addEventListener('submit', e => {
            let ok = true;
            document.querySelectorAll('.med-row').forEach(row => {
                const sel = row.querySelector('.med-select'),
                    qty = row.querySelector('.qty-input');
                const stock = parseInt(sel.selectedOptions[0]?.dataset.stock || 0);
                const q = parseInt(qty.value || 0);
                if (sel.value && (q <= 0 || q > stock)) {
                    qty.classList.add('is-invalid');
                    ok = false;
                } else qty.classList.remove('is-invalid');
            });
            if (!form.checkValidity() || !ok) {
                e.preventDefault();
                e.stopPropagation();
                alert('Please complete required fields and make sure medicine quantity is not greater than available stock.');
            }
            form.classList.add('was-validated');
        }));

        function bind(row) {
            const sel = row.querySelector('.med-select'),
                label = row.querySelector('.stock-label'),
                qty = row.querySelector('.qty-input');
            sel.addEventListener('change', () => {
                const stock = sel.selectedOptions[0]?.dataset.stock || '-';
                label.textContent = 'Stock: ' + stock;
                qty.max = stock;
            });
        }
        const employees = <?= json_encode($employees) ?>;

        document.getElementById('employeeNo').addEventListener('input', function() {
            const employeeNo = this.value.trim();

            const emp = employees.find(e => e.employee_no === employeeNo);

            if (emp) {
                document.getElementById('surname').value = emp.surname || '';
                document.getElementById('firstName').value = emp.first_name || '';
                document.getElementById('gender').value = emp.gender || '';
                document.getElementById('section').value = emp.section || '';
                document.getElementById('officeAssignment').value = emp.office_assignment || '';
            }
        });
        document.querySelectorAll('.med-row').forEach(bind);
        document.getElementById('addMed').onclick = () => {
            const clone = document.querySelector('.med-row').cloneNode(true);
            clone.querySelector('.med-select').value = '';
            clone.querySelector('.qty-input').value = '';
            clone.querySelector('.stock-label').textContent = 'Stock: -';
            document.getElementById('medRows').appendChild(clone);
            bind(clone);
        };
    })();
</script>
<?php require_once 'footer.php'; ?>