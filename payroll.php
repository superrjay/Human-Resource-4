<?php
require_once 'auth_check.php';
checkAuth(); // Check if logged in
require_once 'config.php';

// Handle payroll processing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payroll'])) {
    $pay_period = $_POST['pay_period'];
    $payment_date = $_POST['payment_date'];
    
    // Get all employees with active compensation
    $stmt = $pdo->query("
        SELECT e.employee_id, ec.basic_salary, ec.allowances
        FROM employees e
        INNER JOIN employee_compensation ec ON e.employee_id = ec.employee_id
        WHERE e.employment_status='Active' AND ec.status='Active'
    ");
    
    $count = 0;
    while ($emp = $stmt->fetch()) {
        $basic_pay = $emp['basic_salary'];
        $allowances = $emp['allowances'];
        $gross_pay = $basic_pay + $allowances;
        
        // Simple tax calculation (10% for demo)
        $tax = $gross_pay * 0.10;
        
        // Get benefit deductions
        $benefit_stmt = $pdo->prepare("
            SELECT SUM(b.monthly_cost) as total_benefits
            FROM employee_benefits eb
            INNER JOIN benefits b ON eb.benefit_id = b.benefit_id
            WHERE eb.employee_id = ? AND eb.status='Active'
        ");
        $benefit_stmt->execute([$emp['employee_id']]);
        $benefit_deduction = $benefit_stmt->fetch()['total_benefits'] ?? 0;
        
        $total_deductions = $tax + $benefit_deduction;
        $net_pay = $gross_pay - $total_deductions;
        
        // Insert payroll record
        $insert = $pdo->prepare("
            INSERT INTO payroll (employee_id, pay_period, basic_pay, allowances, gross_pay, tax, deductions, net_pay, payment_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Processed')
        ");
        $insert->execute([
            $emp['employee_id'],
            $pay_period,
            $basic_pay,
            $allowances,
            $gross_pay,
            $tax,
            $total_deductions,
            $net_pay,
            $payment_date
        ]);
        $count++;
    }
    
    $message = "Payroll processed for {$count} employees!";
}

// Get payroll records
$payrolls = $pdo->query("
    SELECT p.*, e.employee_code, e.first_name, e.last_name, e.department
    FROM payroll p
    INNER JOIN employees e ON p.employee_id = e.employee_id
    ORDER BY p.payroll_id DESC
    LIMIT 50
")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payroll Management</title>
</head>
<body>

    <?php if (isset($message)): ?>
        <p><strong><?php echo $message; ?></strong></p>
    <?php endif; ?>

    <h2>Process Payroll</h2>
    <form method="POST">
        <table>
            <tr>
                <td>Pay Period:</td>
                <td><input type="text" name="pay_period" placeholder="e.g., October 2025" required></td>
            </tr>
            <tr>
                <td>Payment Date:</td>
                <td><input type="date" name="payment_date" required></td>
            </tr>
            <tr>
                <td colspan="2">
                    <button type="submit" name="process_payroll">Process Payroll for All Employees</button>
                </td>
            </tr>
        </table>
    </form>

    <h2>Payroll Records</h2>
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>ID</th>
                <th>Employee</th>
                <th>Department</th>
                <th>Pay Period</th>
                <th>Basic Pay</th>
                <th>Allowances</th>
                <th>Gross Pay</th>
                <th>Tax</th>
                <th>Deductions</th>
                <th>Net Pay</th>
                <th>Payment Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payrolls as $p): ?>
            <tr>
                <td><?php echo $p['payroll_id']; ?></td>
                <td><?php echo $p['employee_code'] . ' - ' . $p['first_name'] . ' ' . $p['last_name']; ?></td>
                <td><?php echo $p['department']; ?></td>
                <td><?php echo $p['pay_period']; ?></td>
                <td>₱<?php echo number_format($p['basic_pay'], 2); ?></td>
                <td>₱<?php echo number_format($p['allowances'], 2); ?></td>
                <td>₱<?php echo number_format($p['gross_pay'], 2); ?></td>
                <td>₱<?php echo number_format($p['tax'], 2); ?></td>
                <td>₱<?php echo number_format($p['deductions'], 2); ?></td>
                <td><strong>₱<?php echo number_format($p['net_pay'], 2); ?></strong></td>
                <td><?php echo $p['payment_date']; ?></td>
                <td><?php echo $p['status']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Payroll Formula (Demo):</h3>
    <ul>
        <li>Gross Pay = Basic Pay + Allowances</li>
        <li>Tax = Gross Pay × 10% (simplified)</li>
        <li>Total Deductions = Tax + Benefit Costs</li>
        <li>Net Pay = Gross Pay - Total Deductions</li>
    </ul>

    <p><strong>Next Step:</strong> Go to <a href="benefits.php">Benefits Administration</a> to enroll employees in HMO/Benefits.</p>
</body>
</html>