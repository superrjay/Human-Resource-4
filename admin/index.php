<?php
require_once '../auth_check.php';
checkAdmin();
require_once '../config.php';

// Get current tab or default to dashboard
$tab = $_GET['tab'] ?? 'dashboard';

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    switch($tab) {
        case 'users':
            // Handle Create User
            if (isset($_POST['create_user'])) {
                $username = $_POST['username'];
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $full_name = $_POST['full_name'];
                $email = $_POST['email'];
                $role = $_POST['role'];
                
                $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
                try {
                    $stmt->execute([$username, $password, $full_name, $email, $role]);
                    $message = "User created successfully!";
                    $messageType = "success";
                } catch (PDOException $e) {
                    $message = "Error: Username already exists!";
                    $messageType = "danger";
                }
            }
            
            // Handle Update User
            if (isset($_POST['update_user'])) {
                $user_id = $_POST['user_id'];
                $full_name = $_POST['full_name'];
                $email = $_POST['email'];
                $role = $_POST['role'];
                $status = $_POST['status'];
                
                // Update password only if provided
                if (!empty($_POST['password'])) {
                    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, role=?, status=?, password=? WHERE user_id=?");
                    $stmt->execute([$full_name, $email, $role, $status, $password, $user_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, role=?, status=? WHERE user_id=?");
                    $stmt->execute([$full_name, $email, $role, $status, $user_id]);
                }
                
                $message = "User updated successfully!";
                $messageType = "success";
            }
            break;
    }
}

// Handle Delete (GET request)
if (isset($_GET['delete']) && $tab == 'users') {
    $user_id = $_GET['delete'];
    // Prevent deleting yourself
    if ($user_id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id=?");
        $stmt->execute([$user_id]);
        $message = "User deleted successfully!";
        $messageType = "success";
    } else {
        $message = "You cannot delete your own account!";
        $messageType = "danger";
    }
}

// Load data based on current tab
switch($tab) {
    case 'dashboard':
        $totalHRUsers = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role='hr_user' AND status='Active'")->fetch()['total'];
        $totalAdmins = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role='admin' AND status='Active'")->fetch()['total'];
        $totalEmployees = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE employment_status='Active'")->fetch()['total'];
        $users = $pdo->query("SELECT * FROM users ORDER BY user_id DESC LIMIT 5")->fetchAll();
        break;
        
    case 'users':
        $users = $pdo->query("SELECT * FROM users ORDER BY user_id DESC")->fetchAll();
        // Get user for editing
        $edit_user = null;
        if (isset($_GET['edit'])) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id=?");
            $stmt->execute([$_GET['edit']]);
            $edit_user = $stmt->fetch();
        }
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo ucfirst($tab); ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- AOS Animation Library -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary: #120d4b;
            --secondary: #044bac;
            --accent: #eae8c3;
            --gray: #828582;
            --light: #f8f9fa;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --sidebar-width: 280px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f1f3f5;
            color: var(--primary);
            overflow-x: hidden;
        }

        /* ========== SIDEBAR ========== */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 2rem 0;
            z-index: 1000;
            box-shadow: 4px 0 20px rgba(18, 13, 75, 0.15);
            transition: transform 0.3s ease;
        }

        .sidebar-brand {
            padding: 0 2rem 2rem;
            border-bottom: 1px solid rgba(234, 232, 195, 0.2);
            margin-bottom: 2rem;
        }

        .sidebar-brand h3 {
            color: var(--accent);
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
        }

        .sidebar-brand p {
            color: rgba(234, 232, 195, 0.7);
            font-size: 0.85rem;
            margin: 0.25rem 0 0;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0 1rem;
        }

        .sidebar-nav-item {
            margin-bottom: 0.5rem;
        }

        .sidebar-nav-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.875rem 1rem;
            color: rgba(234, 232, 195, 0.8);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar-nav-link i {
            font-size: 1.25rem;
            width: 24px;
        }

        .sidebar-nav-link:hover {
            background: rgba(234, 232, 195, 0.1);
            color: var(--accent);
            transform: translateX(5px);
        }

        .sidebar-nav-link.active {
            background: rgba(234, 232, 195, 0.15);
            color: var(--accent);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* ========== MAIN CONTENT ========== */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        /* ========== HEADER ========== */
        .header {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 12px rgba(18, 13, 75, 0.08);
            position: sticky;
            top: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .header-title h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0;
            color: var(--primary);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: var(--light);
            border-radius: 50px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .user-details span {
            display: block;
            font-size: 0.85rem;
            color: var(--gray);
        }

        .user-details strong {
            font-size: 0.95rem;
            color: var(--primary);
        }

        /* ========== MOBILE MENU TOGGLE ========== */
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .mobile-menu-toggle:hover {
            background: rgba(4, 75, 172, 0.1);
        }

        /* ========== OVERLAY ========== */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            backdrop-filter: blur(4px);
        }

        .sidebar-overlay.show {
            display: block;
        }

        /* ========== CONTENT AREA ========== */
        .content-wrapper {
            padding: 2rem;
        }

        /* ========== STATS CARDS ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.75rem;
            box-shadow: 0 4px 20px rgba(18, 13, 75, 0.08);
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(18, 13, 75, 0.15);
        }

        .stat-card.primary { border-left-color: var(--primary); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-icon.primary { background: rgba(18, 13, 75, 0.1); color: var(--primary); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* ========== CARDS ========== */
        .card-modern {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(18, 13, 75, 0.08);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card-header-modern {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #e9ecef;
            background: linear-gradient(135deg, rgba(18, 13, 75, 0.05) 0%, rgba(4, 75, 172, 0.05) 100%);
        }

        .card-header-modern h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary);
        }

        .card-body-modern {
            padding: 2rem;
        }

        /* ========== TABLES ========== */
        .table-modern {
            width: 100%;
            margin-bottom: 0;
        }

        .table-modern thead th {
            background: var(--primary);
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem;
            border: none;
        }

        .table-modern tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e9ecef;
        }

        .table-modern tbody tr:hover {
            background: rgba(4, 75, 172, 0.05);
        }

        /* ========== FORMS ========== */
        .form-label-modern {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-control-modern {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control-modern:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(4, 75, 172, 0.1);
        }

        .form-select-modern {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-select-modern:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(4, 75, 172, 0.1);
        }

        /* ========== BUTTONS ========== */
        .btn-modern {
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary-modern {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%);
            color: white;
        }

        .btn-primary-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(4, 75, 172, 0.3);
            color: white;
        }

        /* ========== BADGES ========== */
        .badge-modern {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
        }

        /* ========== ALERTS ========== */
        .alert-modern {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .mobile-menu-toggle {
                display: block;
            }

            .header {
                padding: 1rem;
            }

            .header-title h1 {
                font-size: 1.5rem;
            }

            .content-wrapper {
                padding: 1rem;
            }

            .user-details {
                display: none;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .card-body-modern {
                padding: 1.5rem;
            }

            .table-responsive {
                font-size: 0.875rem;
            }
        }

        @media (max-width: 768px) {
            .header-title h1 {
                font-size: 1.25rem;
            }

            .stat-value {
                font-size: 1.75rem;
            }

            .card-header-modern {
                padding: 1rem 1.5rem;
            }

            .card-body-modern {
                padding: 1rem;
            }

            .btn-group .btn {
                padding: 0.25rem 0.5rem;
                font-size: 0.75rem;
            }
        }

        @media (max-width: 576px) {
            .header-actions {
                gap: 0.5rem;
            }

            .user-info {
                padding: 0.25rem 0.5rem;
            }

            .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.875rem;
            }

            .btn-modern {
                padding: 0.5rem 1rem;
                font-size: 0.875rem;
            }
        }

        /* ========== ANIMATIONS ========== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease both;
        }

        /* Smooth transitions for sidebar */
        .sidebar, .main-content {
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- ========== SIDEBAR OVERLAY ========== -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ========== SIDEBAR ========== -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h3>Admin Panel</h3>
            <p>System Administration</p>
        </div>
        
        <ul class="sidebar-nav">
            <li class="sidebar-nav-item">
                <a href="?tab=dashboard" class="sidebar-nav-link <?php echo $tab == 'dashboard' ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-nav-item">
                <a href="?tab=users" class="sidebar-nav-link <?php echo $tab == 'users' ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i>
                    <span>Manage Users</span>
                </a>
            </li>
            <li class="sidebar-nav-item">
                <a href="../index.php" class="sidebar-nav-link">
                    <i class="bi bi-grid"></i>
                    <span>HR4 System</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- ========== MAIN CONTENT ========== -->
    <div class="main-content">
        <!-- ========== HEADER ========== -->
        <header class="header">
            <div class="header-content">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="bi bi-list"></i>
                </button>
                
                <div class="header-title">
                    <h1><?php echo $tab == 'dashboard' ? 'Admin Dashboard' : 'User Management'; ?></h1>
                </div>
                
                <div class="header-actions">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <strong><?php echo $_SESSION['full_name']; ?></strong>
                            <span>Administrator</span>
                        </div>
                    </div>
                    <a href="../logout.php" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> 
                        <span class="d-none d-md-inline">Logout</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- ========== CONTENT WRAPPER ========== -->
        <div class="content-wrapper">
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-modern alert-dismissible fade show" role="alert" data-aos="fade-down">
                    <i class="bi bi-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php switch($tab): 
                case 'dashboard': ?>
                    <!-- Dashboard Stats -->
                    <div class="stats-grid" data-aos="fade-up">
                        <div class="stat-card primary">
                            <div class="stat-icon primary">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <div class="stat-value"><?php echo $totalAdmins; ?></div>
                            <div class="stat-label">Total Administrators</div>
                        </div>
                        
                        <div class="stat-card success">
                            <div class="stat-icon success">
                                <i class="bi bi-person-badge"></i>
                            </div>
                            <div class="stat-value"><?php echo $totalHRUsers; ?></div>
                            <div class="stat-label">Total HR Users</div>
                        </div>
                        
                        <div class="stat-card warning">
                            <div class="stat-icon warning">
                                <i class="bi bi-people-fill"></i>
                            </div>
                            <div class="stat-value"><?php echo $totalEmployees; ?></div>
                            <div class="stat-label">Total Employees</div>
                        </div>
                    </div>

                    <!-- Recent Users -->
                    <div class="card-modern" data-aos="fade-up" data-aos-delay="100">
                        <div class="card-header-modern">
                            <h3><i class="bi bi-clock-history"></i> Recent Users</h3>
                        </div>
                        <div class="card-body-modern">
                            <div class="table-responsive">
                                <table class="table table-modern">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Username</th>
                                            <th>Full Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><strong><?php echo $user['user_id']; ?></strong></td>
                                            <td><?php echo $user['username']; ?></td>
                                            <td><?php echo $user['full_name']; ?></td>
                                            <td><?php echo $user['email']; ?></td>
                                            <td><span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'primary'; ?> badge-modern"><?php echo strtoupper($user['role']); ?></span></td>
                                            <td><span class="badge bg-<?php echo $user['status'] == 'Active' ? 'success' : 'secondary'; ?> badge-modern"><?php echo $user['status']; ?></span></td>
                                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="?tab=users&edit=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                        <span class="d-none d-md-inline"> Edit</span>
                                                    </a>
                                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                                        <a href="?tab=users&delete=<?php echo $user['user_id']; ?>" 
                                                           class="btn btn-sm btn-outline-danger" 
                                                           onclick="return confirm('Are you sure you want to delete this user?')">
                                                            <i class="bi bi-trash"></i>
                                                            <span class="d-none d-md-inline"> Delete</span>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="btn btn-sm btn-outline-info" title="Current User">
                                                            <i class="bi bi-person-check"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php break; ?>

                <?php case 'users': ?>
                    <!-- User Management Section -->
                    <div class="row">
                        <!-- Create/Edit User Form -->
                        <div class="col-lg-4 mb-4">
                            <div class="card-modern" data-aos="fade-up">
                                <div class="card-header-modern">
                                    <h3>
                                        <i class="bi bi-<?php echo $edit_user ? 'pencil' : 'plus-circle'; ?>"></i>
                                        <?php echo $edit_user ? 'Edit User' : 'Create New User'; ?>
                                    </h3>
                                </div>
                                <div class="card-body-modern">
                                    <?php if ($edit_user): ?>
                                        <!-- Edit User Form -->
                                        <form method="POST">
                                            <input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Username</label>
                                                <input type="text" class="form-control-modern" value="<?php echo $edit_user['username']; ?>" readonly>
                                                <small class="text-muted">Username cannot be changed</small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Full Name</label>
                                                <input type="text" class="form-control-modern" name="full_name" value="<?php echo $edit_user['full_name']; ?>" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Email</label>
                                                <input type="email" class="form-control-modern" name="email" value="<?php echo $edit_user['email']; ?>">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Role</label>
                                                <select class="form-select-modern" name="role" required>
                                                    <option value="admin" <?php echo $edit_user['role']=='admin' ? 'selected' : ''; ?>>Admin</option>
                                                    <option value="hr_user" <?php echo $edit_user['role']=='hr_user' ? 'selected' : ''; ?>>HR User</option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Status</label>
                                                <select class="form-select-modern" name="status" required>
                                                    <option value="Active" <?php echo $edit_user['status']=='Active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="Inactive" <?php echo $edit_user['status']=='Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">New Password</label>
                                                <input type="password" class="form-control-modern" name="password" placeholder="Leave blank to keep current password">
                                            </div>
                                            
                                            <div class="d-grid gap-2">
                                                <button type="submit" name="update_user" class="btn btn-primary-modern btn-modern">
                                                    <i class="bi bi-check-circle"></i> Update User
                                                </button>
                                                <a href="?tab=users" class="btn btn-outline-secondary">Cancel</a>
                                            </div>
                                        </form>
                                    <?php else: ?>
                                        <!-- Create User Form -->
                                        <form method="POST">
                                            <div class="mb-3">
                                                <label class="form-label-modern">Username</label>
                                                <input type="text" class="form-control-modern" name="username" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Password</label>
                                                <input type="password" class="form-control-modern" name="password" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Full Name</label>
                                                <input type="text" class="form-control-modern" name="full_name" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Email</label>
                                                <input type="email" class="form-control-modern" name="email">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label-modern">Role</label>
                                                <select class="form-select-modern" name="role" required>
                                                    <option value="hr_user">HR User</option>
                                                    <option value="admin">Admin</option>
                                                </select>
                                            </div>
                                            
                                            <div class="d-grid">
                                                <button type="submit" name="create_user" class="btn btn-primary-modern btn-modern">
                                                    <i class="bi bi-plus-circle"></i> Create User
                                                </button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Users List -->
                        <div class="col-lg-8">
                            <div class="card-modern" data-aos="fade-up" data-aos-delay="100">
                                <div class="card-header-modern">
                                    <h3><i class="bi bi-people-fill"></i> All Users</h3>
                                </div>
                                <div class="card-body-modern">
                                    <div class="table-responsive">
                                        <table class="table table-modern">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Username</th>
                                                    <th>Full Name</th>
                                                    <th>Email</th>
                                                    <th>Role</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($users as $user): ?>
                                                <tr>
                                                    <td><strong><?php echo $user['user_id']; ?></strong></td>
                                                    <td><?php echo $user['username']; ?></td>
                                                    <td><?php echo $user['full_name']; ?></td>
                                                    <td><?php echo $user['email']; ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'primary'; ?> badge-modern">
                                                            <?php echo strtoupper($user['role']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $user['status'] == 'Active' ? 'success' : 'secondary'; ?> badge-modern">
                                                            <?php echo $user['status']; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="?tab=users&edit=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                <i class="bi bi-pencil"></i>
                                                                <span class="d-none d-md-inline"> Edit</span>
                                                            </a>
                                                            <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                                                <a href="?tab=users&delete=<?php echo $user['user_id']; ?>" 
                                                                   class="btn btn-sm btn-outline-danger" 
                                                                   onclick="return confirm('Are you sure you want to delete this user?')">
                                                                    <i class="bi bi-trash"></i>
                                                                    <span class="d-none d-md-inline"> Delete</span>
                                                                </a>
                                                            <?php else: ?>
                                                                <span class="btn btn-sm btn-outline-info" title="Current User">
                                                                    <i class="bi bi-person-check"></i>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php break; ?>

            <?php endswitch; ?>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- AOS Animation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <!-- Initialize -->
    <script>
        // Initialize AOS
        AOS.init({
            duration: 600,
            once: true,
            offset: 50
        });

        // Mobile sidebar functionality
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const mainContent = document.querySelector('.main-content');

        function toggleSidebar() {
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        }

        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', toggleSidebar);
        }

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', toggleSidebar);
        }

        // Close sidebar when clicking on a link (mobile)
        const sidebarLinks = document.querySelectorAll('.sidebar-nav-link');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 992) {
                    toggleSidebar();
                }
            });
        });

        // Auto-hide alerts after 5 seconds
        const alerts = document.querySelectorAll('.alert-modern');
        alerts.forEach(alert => {
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 5000);
        });

        // Form validation feedback
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!form.checkValidity()) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        });

        // Handle window resize
        function handleResize() {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        }

        window.addEventListener('resize', handleResize);

        // Smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    </script>
</body>
</html>