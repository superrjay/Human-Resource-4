<?php
require_once 'auth_check.php';
checkAuth(); // Check if logged in
require_once 'config.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['set_compensation'])) {
    // Deactivate old compensation
    $stmt = $pdo->prepare("UPDATE employee_compensation SET status='Inactive' WHERE employee_id=?");
    $stmt->execute([$_POST['employee_id']]);
    
    // Add new compensation
    $stmt = $pdo->prepare("INSERT INTO employee_compensation (employee_id, basic_salary, allowances, effective_date) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $_POST['employee_id'],
        $_POST['basic_salary'],
        $_POST['allowances'],
        $_POST['effective_date']
    ]);
    $message = "Compensation set successfully!";
}

// Get employee list for compensation
$employees = $pdo->query("
    SELECT e.*, 
           sg.min_salary, sg.max_salary, sg.description as grade_desc,
           ec.basic_salary, ec.allowances, ec.effective_date
    FROM employees e
    LEFT JOIN salary_grades sg ON e.salary_grade = sg.grade_level
    LEFT JOIN employee_compensation ec ON e.employee_id = ec.employee_id AND ec.status='Active'
    WHERE e.employment_status='Active'
    ORDER BY e.employee_id
")->fetchAll();

// If employee_id is in URL, pre-select it
$selected_employee_id = $_GET['employee_id'] ?? null;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Compensation Planning</title>
</head>
<body>

    <?php if (isset($message)): ?>
        <p><strong><?php echo $message; ?></strong></p>
    <?php endif; ?>

    <h2>Set Employee Compensation</h2>
    <form method="POST">
        <table>
            <tr>
                <td>Select Employee:</td>
                <td>
                    <select name="employee_id" id="employeeSelect" required onchange="updateSalaryRange()">
                        <option value="">Choose Employee</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['employee_id']; ?>" 
                                    data-min="<?php echo $emp['min_salary']; ?>"
                                    data-max="<?php echo $emp['max_salary']; ?>"
                                    data-grade="<?php echo $emp['salary_grade']; ?>"
                                    <?php echo ($selected_employee_id == $emp['employee_id']) ? 'selected' : ''; ?>>
                                <?php echo $emp['employee_code'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']; ?>
                                (Grade <?php echo $emp['salary_grade']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td colspan="2" id="salaryRangeInfo"></td>
            </tr>
            <tr>
                <td>Basic Salary:</td>
                <td><input type="number" name="basic_salary" step="0.01" required></td>
            </tr>
            <tr>
                <td>Monthly Allowances:</td>
                <td><input type="number" name="allowances" step="0.01" value="0"></td>
            </tr>
            <tr>
                <td>Effective Date:</td>
                <td><input type="date" name="effective_date" required></td>
            </tr>
            <tr>
                <td colspan="2">
                    <button type="submit" name="set_compensation">Set Compensation</button>
                </td>
            </tr>
        </table>
    </form>

    <script>
    function updateSalaryRange() {
        const select = document.getElementById('employeeSelect');
        const option = select.options[select.selectedIndex];
        const min = option.getAttribute('data-min');
        const max = option.getAttribute('data-max');
        const grade = option.getAttribute('data-grade');
        
        if (min && max) {
            document.getElementById('salaryRangeInfo').innerHTML = 
                '<strong>Salary Range for Grade ' + grade + ':</strong> ₱' + 
                parseFloat(min).toLocaleString() + ' - ₱' + parseFloat(max).toLocaleString();
        } else {
            document.getElementById('salaryRangeInfo').innerHTML = '';
        }
    }
    </script>

    <h2>Employee Compensation Summary</h2>
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Department</th>
                <th>Grade</th>
                <th>Salary Range</th>
                <th>Current Basic Salary</th>
                <th>Allowances</th>
                <th>Total Monthly</th>
                <th>Effective Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($employees as $emp): ?>
            <tr>
                <td><?php echo $emp['first_name'] . ' ' . $emp['last_name']; ?></td>
                <td><?php echo $emp['department']; ?></td>
                <td>Grade <?php echo $emp['salary_grade']; ?></td>
                <td>₱<?php echo number_format($emp['min_salary'], 2) . ' - ₱' . number_format($emp['max_salary'], 2); ?></td>
                <td>
                    <?php echo $emp['basic_salary'] ? '₱' . number_format($emp['basic_salary'], 2) : '<em>Not Set</em>'; ?>
                </td>
                <td>
                    <?php echo $emp['allowances'] ? '₱' . number_format($emp['allowances'], 2) : '₱0.00'; ?>
                </td>
                <td>
                    <?php 
                    if ($emp['basic_salary']) {
                        echo '₱' . number_format($emp['basic_salary'] + $emp['allowances'], 2);
                    } else {
                        echo '-';
                    }
                    ?>
                </td>
                <td><?php echo $emp['effective_date'] ?? '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p><strong>Next Step:</strong> After setting compensation, go to <a href="payroll.php">Payroll Management</a> to process salaries.</p>
</body>
</html>