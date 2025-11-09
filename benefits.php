<?php
require_once 'auth_check.php';
checkAuth();
require_once 'config.php';

// Handle benefit enrollment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['enroll_benefit'])) {
    $stmt = $pdo->prepare("INSERT INTO employee_benefits (employee_id, benefit_id, enrollment_date) VALUES (?, ?, ?)");
    $stmt->execute([
        $_POST['employee_id'],
        $_POST['benefit_id'],
        $_POST['enrollment_date']
    ]);
    $message = "Employee enrolled in benefit successfully!";
    $messageType = "success";
}

// Get employees
$employees = $pdo->query("SELECT * FROM employees WHERE employment_status='Active' ORDER BY first_name")->fetchAll();

// Get benefits
$benefits = $pdo->query("SELECT * FROM benefits ORDER BY benefit_name")->fetchAll();

// Get enrollments
$enrollments = $pdo->query("
    SELECT eb.*, 
           e.employee_code, e.first_name, e.last_name,
           b.benefit_name, b.benefit_type, b.monthly_cost
    FROM employee_benefits eb
    INNER JOIN employees e ON eb.employee_id = e.employee_id
    INNER JOIN benefits b ON eb.benefit_id = b.benefit_id
    WHERE eb.status='Active'
    ORDER BY eb.enrollment_id DESC
")->fetchAll();

// Calculate statistics
$totalEnrollments = count($enrollments);
$totalMonthlyCost = $pdo->query("
    SELECT SUM(b.monthly_cost) as total
    FROM employee_benefits eb
    INNER JOIN benefits b ON eb.benefit_id = b.benefit_id
    WHERE eb.status='Active'
")->fetch()['total'] ?? 0;

$avgCostPerEmployee = $totalEnrollments > 0 ? $totalMonthlyCost / $totalEnrollments : 0;

// Get benefit type distribution
$benefitTypeStats = $pdo->query("
    SELECT b.benefit_type, COUNT(eb.enrollment_id) as count, SUM(b.monthly_cost) as total_cost
    FROM benefits b
    LEFT JOIN employee_benefits eb ON b.benefit_id = eb.benefit_id AND eb.status='Active'
    GROUP BY b.benefit_type
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benefits Administration - HR4 System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Select2 for better dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <style>
        :root {
            --primary-navy: #120d4b;
            --cream: #eae8c3;
            --blue: #044bac;
            --light-blue: #4a90e2;
            --gray: #828582;
            --light-gray: #f8f9fa;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-navy) 0%, var(--blue) 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .page-header h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }

        .page-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }


        .content-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .content-card h3 {
            font-weight: 600;
            color: var(--primary-navy);
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-label {
            font-weight: 600;
            color: var(--primary-navy);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 0.2rem rgba(4, 75, 172, 0.15);
        }

        .btn-custom {
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-navy), var(--blue));
            color: white;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(4, 75, 172, 0.3);
            color: white;
        }

        .table-modern {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .table-modern thead {
            background: linear-gradient(135deg, var(--primary-navy), var(--blue));
            color: white;
        }

        .table-modern thead th {
            border: none;
            padding: 1rem;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table-modern tbody tr {
            transition: background 0.2s ease;
        }

        .table-modern tbody tr:hover {
            background: rgba(4, 75, 172, 0.05);
        }

        .table-modern tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        .badge-type {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .badge-hmo {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .badge-insurance {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
        }

        .badge-allowance {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: white;
        }

        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 1rem 1.5rem;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .info-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
        }

        .info-box h5 {
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .info-box ul {
            margin-bottom: 0;
        }

        .info-box ul li {
            margin-bottom: 0.5rem;
        }

        .benefit-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 1.5rem;
            height: 100%;
            transition: all 0.3s ease;
        }

        .benefit-card:hover {
            border-color: var(--blue);
            box-shadow: 0 5px 15px rgba(4, 75, 172, 0.15);
            transform: translateY(-3px);
        }

        .benefit-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .stats-value {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-heartbeat me-3"></i>Benefits</h1>
                    <p>Manage employee benefits, HMO, insurance, and allowances</p>
                </div>
            </div>
        </div>

        <!-- Alert Message -->
        <?php if (isset($message)): ?>
        <div class="alert alert-<?php echo $messageType ?? 'success'; ?> alert-custom alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <strong><?php echo $message; ?></strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>


        <div class="row">
            <!-- Enrollment Form -->
            <div class="col-lg-5 mb-4">
                <div class="content-card">
                    <h3><i class="fas fa-user-plus"></i>Enroll Employee in Benefit</h3>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Select Employee</label>
                            <select name="employee_id" class="form-select select2" required>
                                <option value="">Choose Employee</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo $emp['employee_id']; ?>">
                                        <?php echo $emp['employee_code'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Select Benefit</label>
                            <select name="benefit_id" class="form-select select2" required>
                                <option value="">Choose Benefit</option>
                                <?php foreach ($benefits as $benefit): ?>
                                    <option value="<?php echo $benefit['benefit_id']; ?>">
                                        <?php echo $benefit['benefit_name'] . ' (' . $benefit['benefit_type'] . ') - ₱' . number_format($benefit['monthly_cost'], 2); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Enrollment Date</label>
                            <input type="date" name="enrollment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <button type="submit" name="enroll_benefit" class="btn btn-primary-custom btn-custom w-100">
                            <i class="fas fa-check-circle me-2"></i>Enroll Employee
                        </button>
                    </form>
                </div>

                <!-- Info Box -->
                <div class="info-box">
                    <h5><i class="fas fa-info-circle me-2"></i>Important Notes</h5>
                    <ul>
                        <li>Benefit costs are automatically deducted during payroll processing</li>
                        <li>Employees can be enrolled in multiple benefits simultaneously</li>
                        <li>All enrollments are effective from the enrollment date</li>
                        <li>Monthly costs are prorated based on enrollment date</li>
                    </ul>
                </div>
            </div>

            <!-- Available Benefits -->
            <div class="col-lg-7 mb-4">
                <div class="content-card">
                    <h3><i class="fas fa-list"></i>Available Benefits</h3>
                    <div class="row g-3">
                        <?php foreach ($benefits as $b): 
                            $iconClass = '';
                            $badgeClass = '';
                            switch($b['benefit_type']) {
                                case 'HMO':
                                    $iconClass = 'fa-hospital';
                                    $badgeClass = 'badge-hmo';
                                    break;
                                case 'Insurance':
                                    $iconClass = 'fa-shield-alt';
                                    $badgeClass = 'badge-insurance';
                                    break;
                                case 'Allowance':
                                    $iconClass = 'fa-wallet';
                                    $badgeClass = 'badge-allowance';
                                    break;
                            }
                        ?>
                        <div class="col-md-6">
                            <div class="benefit-card">
                                <div class="benefit-icon" style="background: linear-gradient(135deg, var(--primary-navy), var(--blue)); color: white;">
                                    <i class="fas <?php echo $iconClass; ?>"></i>
                                </div>
                                <h5 class="mb-2"><?php echo $b['benefit_name']; ?></h5>
                                <span class="badge-type <?php echo $badgeClass; ?>"><?php echo $b['benefit_type']; ?></span>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-muted">Monthly Cost:</span>
                                        <strong class="text-primary" style="font-size: 1.2rem;">₱<?php echo number_format($b['monthly_cost'], 2); ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Enrollments -->
        <div class="content-card">
            <h3><i class="fas fa-clipboard-list"></i>Active Benefit Enrollments</h3>
            <div class="table-responsive">
                <table class="table table-modern table-hover">
                    <thead>
                        <tr>
                            <th><i class="fas fa-user me-2"></i>Employee</th>
                            <th><i class="fas fa-gift me-2"></i>Benefit</th>
                            <th><i class="fas fa-tag me-2"></i>Type</th>
                            <th><i class="fas fa-peso-sign me-2"></i>Monthly Cost</th>
                            <th><i class="fas fa-calendar me-2"></i>Enrollment Date</th>
                            <th><i class="fas fa-check-circle me-2"></i>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($enrollments)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">No active enrollments yet. Start by enrolling employees in benefits above.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($enrollments as $enroll): 
                                $badgeClass = '';
                                switch($enroll['benefit_type']) {
                                    case 'HMO': $badgeClass = 'badge-hmo'; break;
                                    case 'Insurance': $badgeClass = 'badge-insurance'; break;
                                    case 'Allowance': $badgeClass = 'badge-allowance'; break;
                                }
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="me-2" style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary-navy), var(--blue)); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                            <?php echo strtoupper(substr($enroll['first_name'], 0, 1) . substr($enroll['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <strong><?php echo $enroll['first_name'] . ' ' . $enroll['last_name']; ?></strong>
                                            <br><small class="text-muted"><?php echo $enroll['employee_code']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?php echo $enroll['benefit_name']; ?></strong></td>
                                <td><span class="badge-type <?php echo $badgeClass; ?>"><?php echo $enroll['benefit_type']; ?></span></td>
                                <td><strong class="text-success">₱<?php echo number_format($enroll['monthly_cost'], 2); ?></strong></td>
                                <td><?php echo date('M d, Y', strtotime($enroll['enrollment_date'])); ?></td>
                                <td><span class="badge bg-success"><i class="fas fa-check me-1"></i><?php echo $enroll['status']; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Next Steps -->
        <div class="content-card mt-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="mb-2"><i class="fas fa-arrow-right me-2"></i>Next Step: View Analytics</h4>
                    <p class="mb-0 text-muted">Go to the HR Analytics Dashboard to view comprehensive insights and reports about benefits enrollment and costs.</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="analytics.php" class="btn btn-primary-custom btn-custom">
                        <i class="fas fa-chart-line me-2"></i>View Analytics Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select an option'
            });

            // Add animation to cards on load
            const cards = document.querySelectorAll('.stats-card, .content-card, .benefit-card');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '0';
                        entry.target.style.transform = 'translateY(20px)';
                        
                        setTimeout(() => {
                            entry.target.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                            entry.target.style.opacity = '1';
                            entry.target.style.transform = 'translateY(0)';
                        }, 100);
                        
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });

            cards.forEach(card => observer.observe(card));
        });
    </script>
</body>
</html>