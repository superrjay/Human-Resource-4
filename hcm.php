<?php
require_once 'auth_check.php';
checkAuth(); // Check if logged in
require_once 'config.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_employee'])) {
    $stmt = $pdo->prepare("INSERT INTO employees (employee_code, first_name, last_name, email, department, job_position, salary_grade, date_hired) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['employee_code'],
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['email'],
        $_POST['department'],
        $_POST['job_position'],
        $_POST['salary_grade'],
        $_POST['date_hired']
    ]);
    $message = "Employee added successfully!";
}

// Get all employees
$employees = $pdo->query("SELECT e.*, sg.description as grade_desc FROM employees e LEFT JOIN salary_grades sg ON e.salary_grade = sg.grade_level ORDER BY e.employee_id DESC")->fetchAll();

// Get salary grades for dropdown
$grades = $pdo->query("SELECT * FROM salary_grades ORDER BY grade_level")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Core HCM - Employee Management</title>
</head>
<body>

    <?php if (isset($message)): ?>
        <p><strong><?php echo $message; ?></strong></p>
    <?php endif; ?>

    <h2>Add New Employee</h2>
    <form method="POST">
        <table>
            <tr>
                <td>Employee Code:</td>
                <td><input type="text" name="employee_code" required></td>
            </tr>
            <tr>
                <td>First Name:</td>
                <td><input type="text" name="first_name" required></td>
            </tr>
            <tr>
                <td>Last Name:</td>
                <td><input type="text" name="last_name" required></td>
            </tr>
            <tr>
                <td>Email:</td>
                <td><input type="email" name="email" required></td>
            </tr>
            <tr>
                <td>Department:</td>
                <td>
                    <select name="department" required>
                        <option value="">Select Department</option>
                        <option value="IT">IT</option>
                        <option value="HR">HR</option>
                        <option value="Finance">Finance</option>
                        <option value="Operations">Operations</option>
                        <option value="Sales">Sales</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Job Position:</td>
                <td><input type="text" name="job_position" required></td>
            </tr>
            <tr>
                <td>Salary Grade:</td>
                <td>
                    <select name="salary_grade" required>
                        <option value="">Select Grade</option>
                        <?php foreach ($grades as $grade): ?>
                            <option value="<?php echo $grade['grade_level']; ?>">
                                Grade <?php echo $grade['grade_level']; ?> - <?php echo $grade['description']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Date Hired:</td>
                <td><input type="date" name="date_hired" required></td>
            </tr>
            <tr>
                <td colspan="2">
                    <button type="submit" name="add_employee">Add Employee</button>
                </td>
            </tr>
        </table>
    </form>

    <h2>Employee List</h2>
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>ID</th>
                <th>Code</th>
                <th>Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Position</th>
                <th>Grade</th>
                <th>Date Hired</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($employees as $emp): ?>
            <tr>
                <td><?php echo $emp['employee_id']; ?></td>
                <td><?php echo $emp['employee_code']; ?></td>
                <td><?php echo $emp['first_name'] . ' ' . $emp['last_name']; ?></td>
                <td><?php echo $emp['email']; ?></td>
                <td><?php echo $emp['department']; ?></td>
                <td><?php echo $emp['job_position']; ?></td>
                <td>Grade <?php echo $emp['salary_grade']; ?> (<?php echo $emp['grade_desc']; ?>)</td>
                <td><?php echo $emp['date_hired']; ?></td>
                <td><?php echo $emp['employment_status']; ?></td>
                <td>
                    <a href="compensation.php?employee_id=<?php echo $emp['employee_id']; ?>">Set Compensation</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p><strong>Next Step:</strong> After adding employees, go to <a href="compensation.php">Compensation Planning</a> to set their salary.</p>
</body>
</html>