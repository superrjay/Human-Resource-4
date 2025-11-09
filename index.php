<?php
require_once 'auth_check.php';
checkAuth(); // Check if logged in (any role)
require_once 'config.php';

// Get statistics for dashboard
$stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE employment_status='Active'");
$totalEmployees = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM payroll WHERE status='Processed' AND MONTH(payment_date) = MONTH(CURRENT_DATE)");
$processedPayroll = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(net_pay) as total FROM payroll WHERE status='Processed' AND MONTH(payment_date) = MONTH(CURRENT_DATE)");
$totalPayrollCost = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(DISTINCT employee_id) as total FROM employee_benefits WHERE status='Active'");
$enrolledBenefits = $stmt->fetch()['total'];

// Determine active module
$activeModule = $_GET['module'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html>
<head>
    <title>HR4 - Compensation & HR Intelligence System</title>
    <style>
        /* HR4 Modern Design System */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-navy: #120d4b;
            --cream: #eae8c3;
            --blue: #044bac;
            --gray: #828582;
            --white: #ffffff;
            --light-gray: #f5f5f5;
            --dark-gray: #333333;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--cream);
            color: var(--primary-navy);
            line-height: 1.6;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background: var(--primary-navy);
            color: var(--cream);
            padding: 20px 0;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .sidebar-subtitle {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: var(--cream);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: var(--blue);
        }

        .sidebar-menu a.active {
            background: rgba(255,255,255,0.15);
            border-left-color: var(--blue);
            font-weight: 600;
        }

        .sidebar-footer {
            padding: 20px;
            margin-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 0.85rem;
            opacity: 0.8;
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .module-content {
            background: var(--white);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        /* Dashboard Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--blue);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table th {
            background: var(--primary-navy);
            color: var(--cream);
            padding: 12px 15px;
            text-align: left;
        }

        table td {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        table tr:hover {
            background: rgba(4, 75, 172, 0.05);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary {
            background: var(--blue);
            color: var(--cream);
        }

        .btn-primary:hover {
            background: var(--primary-navy);
        }

        /* Module-specific styles */
        .module-section {
            margin-bottom: 30px;
        }

        .module-section h3 {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-title">HR4 System</div>
            <div class="sidebar-subtitle">Compensation & HR Intelligence</div>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="?module=analytics" class="<?php echo $activeModule == 'analytics' ? 'active' : ''; ?>">HR Analytics</a></li>
            <li><a href="?module=hcm" class="<?php echo $activeModule == 'hcm' ? 'active' : ''; ?>">Core HCM</a></li>
            <li><a href="?module=compensation" class="<?php echo $activeModule == 'compensation' ? 'active' : ''; ?>">Compensation Planning</a></li>
            <li><a href="?module=payroll" class="<?php echo $activeModule == 'payroll' ? 'active' : ''; ?>">Payroll Management</a></li>
            <li><a href="?module=benefits" class="<?php echo $activeModule == 'benefits' ? 'active' : ''; ?>">HMO & Benefits</a></li>
        </ul>
        
        <div class="sidebar-footer">
            <p>Welcome, <strong><?php echo $_SESSION['full_name']; ?></strong></p>
            <p>Role: <?php echo strtoupper($_SESSION['role']); ?></p>
            <p style="margin-top: 10px;"><a href="logout.php" style="color: var(--cream);">Logout</a></p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">

        <div class="module-content">
            <?php
            // Include the appropriate module content
            switch($activeModule) {
                case 'hcm':
                    include 'hcm.php';
                    break;
                case 'compensation':
                    include 'compensation.php';
                    break;
                case 'payroll':
                    include 'payroll.php';
                    break;
                case 'benefits':
                    include 'benefits.php';
                    break;
                default:
                    include 'analytics.php';
                    break;
            }
            ?>
        </div>
    </div>

    <?php
    // Define content for each module
    function getDashboardContent($pdo, $totalEmployees, $processedPayroll, $totalPayrollCost, $enrolledBenefits) {
        ob_start();
        ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $totalEmployees; ?></div>
                <div class="stat-label">Total Active Employees</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $processedPayroll; ?></div>
                <div class="stat-label">Payroll Processed This Month</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">₱<?php echo number_format($totalPayrollCost, 2); ?></div>
                <div class="stat-label">Total Payroll Cost</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $enrolledBenefits; ?></div>
                <div class="stat-label">Employees with Benefits</div>
            </div>
        </div>

        <div class="module-section">
            <h2>System Flow</h2>
            <ol>
                <li><strong>HCM:</strong> Add/Manage employee records (source of truth)</li>
                <li><strong>Compensation:</strong> Assign salary based on grade</li>
                <li><strong>Payroll:</strong> Process monthly salary computation</li>
                <li><strong>Benefits:</strong> Enroll employees in HMO/Benefits</li>
                <li><strong>Analytics:</strong> View reports and insights</li>
            </ol>
        </div>

        <div class="module-section">
            <h2>Quick Actions</h2>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="?module=hcm" class="btn btn-primary">Add New Employee</a>
                <a href="?module=compensation" class="btn btn-primary">Set Compensation</a>
                <a href="?module=payroll" class="btn btn-primary">Process Payroll</a>
                <a href="?module=benefits" class="btn btn-primary">Manage Benefits</a>
                <a href="?module=analytics" class="btn btn-primary">View Analytics</a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // For other modules, we would include their specific content
    // In a real implementation, you would create separate content files for each module
    // For this example, we'll just show a placeholder
    function getModuleContent($moduleName) {
        ob_start();
        ?>
        <div class="module-section">
            <p>This is the content for the <strong><?php echo ucfirst($moduleName); ?></strong> module.</p>
            <p>In a full implementation, this would contain all the functionality from the original <?php echo $moduleName; ?>.php file.</p>
            <p><a href="<?php echo $moduleName; ?>.php" class="btn btn-primary">Open in Separate Page</a></p>
        </div>
        <?php
        return ob_get_clean();
    }
    ?>

    <script>
        // Simple JavaScript for enhanced interactivity
        document.addEventListener('DOMContentLoaded', function() {
            // Highlight active module in sidebar
            const currentModule = '<?php echo $activeModule; ?>';
            const menuItems = document.querySelectorAll('.sidebar-menu a');
            
            menuItems.forEach(item => {
                if (item.getAttribute('href').includes(currentModule)) {
                    item.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>