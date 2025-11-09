<?php
require_once 'auth_check.php';
checkAuth();
require_once 'config.php';

// 1. Total Employees by Department
$deptStats = $pdo->query("
    SELECT department, COUNT(*) as count
    FROM employees
    WHERE employment_status='Active'
    GROUP BY department
")->fetchAll();

// 2. Average Salary by Grade
$salaryByGrade = $pdo->query("
    SELECT e.salary_grade, sg.description, AVG(ec.basic_salary) as avg_salary, COUNT(*) as employee_count
    FROM employees e
    INNER JOIN employee_compensation ec ON e.employee_id = ec.employee_id
    LEFT JOIN salary_grades sg ON e.salary_grade = sg.grade_level
    WHERE e.employment_status='Active' AND ec.status='Active'
    GROUP BY e.salary_grade, sg.description
    ORDER BY e.salary_grade
")->fetchAll();

// 3. Total Payroll Cost per Month
$monthlyCosts = $pdo->query("
    SELECT pay_period, SUM(net_pay) as total_cost, COUNT(*) as employee_count
    FROM payroll
    WHERE status='Processed'
    GROUP BY pay_period
    ORDER BY payroll_id DESC
    LIMIT 6
")->fetchAll();

// 4. Benefit Enrollment Statistics
$benefitStats = $pdo->query("
    SELECT b.benefit_name, b.benefit_type, COUNT(eb.enrollment_id) as enrolled_count
    FROM benefits b
    LEFT JOIN employee_benefits eb ON b.benefit_id = eb.benefit_id AND eb.status='Active'
    GROUP BY b.benefit_id, b.benefit_name, b.benefit_type
")->fetchAll();

// 5. Compensation Distribution
$compStats = $pdo->query("
    SELECT 
        CASE 
            WHEN ec.basic_salary < 20000 THEN 'Under 20k'
            WHEN ec.basic_salary BETWEEN 20000 AND 35000 THEN '20k-35k'
            WHEN ec.basic_salary BETWEEN 35001 AND 50000 THEN '35k-50k'
            ELSE 'Above 50k'
        END as salary_range,
        COUNT(*) as employee_count
    FROM employee_compensation ec
    WHERE ec.status='Active'
    GROUP BY salary_range
    ORDER BY MIN(ec.basic_salary)
")->fetchAll();

// 6. Key Metrics
$totalEmployees = $pdo->query("SELECT COUNT(*) as cnt FROM employees WHERE employment_status='Active'")->fetch()['cnt'];
$avgSalary = $pdo->query("SELECT AVG(basic_salary) as avg FROM employee_compensation WHERE status='Active'")->fetch()['avg'];
$totalBenefitCost = $pdo->query("
    SELECT SUM(b.monthly_cost) as total
    FROM employee_benefits eb
    INNER JOIN benefits b ON eb.benefit_id = b.benefit_id
    WHERE eb.status='Active'
")->fetch()['total'];
$lastPayrollTotal = $pdo->query("SELECT SUM(net_pay) as total FROM payroll WHERE status='Processed' ORDER BY payroll_id DESC LIMIT 1")->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Analytics Dashboard - HR4 System</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- D3.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/d3/7.8.5/d3.min.js"></script>
    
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

        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-navy) 0%, var(--blue) 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .dashboard-header h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
        }

        .dashboard-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }

        .kpi-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            height: 100%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid;
        }

        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .kpi-card.primary { border-left-color: var(--primary-navy); }
        .kpi-card.success { border-left-color: var(--success); }
        .kpi-card.warning { border-left-color: var(--warning); }
        .kpi-card.info { border-left-color: var(--info); }

        .kpi-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
        }

        .kpi-icon.primary { background: linear-gradient(135deg, var(--primary-navy), var(--blue)); color: white; }
        .kpi-icon.success { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
        .kpi-icon.warning { background: linear-gradient(135deg, #ffc107, #ff9800); color: white; }
        .kpi-icon.info { background: linear-gradient(135deg, #17a2b8, #138496); color: white; }

        .kpi-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary-navy);
            margin-bottom: 0.3rem;
        }

        .kpi-label {
            color: var(--gray);
            font-size: 0.95rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .chart-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .chart-card h3 {
            font-weight: 600;
            color: var(--primary-navy);
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }

        .chart-container {
            position: relative;
            min-height: 300px;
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

        .badge-custom {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .insight-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
        }

        .insight-card h4 {
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .insight-card ul {
            margin-bottom: 0;
        }

        .insight-card ul li {
            margin-bottom: 0.5rem;
        }

        /* D3 Chart Styles */
        .bar-chart rect {
            transition: opacity 0.2s;
        }

        .bar-chart rect:hover {
            opacity: 0.8;
        }

        .axis text {
            font-size: 12px;
            fill: #666;
        }

        .axis path,
        .axis line {
            stroke: #ddd;
        }

        .tooltip {
            position: absolute;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.2s;
        }

        @media (max-width: 768px) {
            .dashboard-header h1 {
                font-size: 1.8rem;
            }
            
            .kpi-value {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Header -->
        <div class="dashboard-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-chart-line me-3"></i>HR Analytics Dashboard</h1>
                    <p>Real-time insights into your workforce and compensation data</p>
                </div>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="kpi-card primary">
                    <div class="kpi-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="kpi-value"><?php echo number_format($totalEmployees); ?></div>
                    <div class="kpi-label">Active Employees</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="kpi-card success">
                    <div class="kpi-icon success">
                        <i class="fas fa-peso-sign"></i>
                    </div>
                    <div class="kpi-value">₱<?php echo number_format($avgSalary, 0); ?></div>
                    <div class="kpi-label">Average Salary</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="kpi-card warning">
                    <div class="kpi-icon warning">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="kpi-value">₱<?php echo number_format($totalBenefitCost, 0); ?></div>
                    <div class="kpi-label">Monthly Benefits Cost</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="kpi-card info">
                    <div class="kpi-icon info">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="kpi-value">₱<?php echo number_format($lastPayrollTotal, 0); ?></div>
                    <div class="kpi-label">Last Payroll Total</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Department Distribution Chart -->
            <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <h3><i class="fas fa-building me-2"></i>Employees by Department</h3>
                    <div id="deptChart" class="chart-container"></div>
                </div>
            </div>

            <!-- Salary Distribution Chart -->
            <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie me-2"></i>Salary Distribution</h3>
                    <div id="salaryDistChart" class="chart-container"></div>
                </div>
            </div>
        </div>

        <!-- Salary by Grade Table & Chart -->
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-bar me-2"></i>Average Salary by Grade Level</h3>
                    <div id="gradeChart" class="chart-container"></div>
                </div>
            </div>

            <div class="col-lg-4 mb-4">
                <div class="chart-card">
                    <h3><i class="fas fa-table me-2"></i>Grade Summary</h3>
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>Grade</th>
                                    <th>Count</th>
                                    <th>Avg Salary</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($salaryByGrade as $grade): ?>
                                <tr>
                                    <td><strong>Grade <?php echo $grade['salary_grade']; ?></strong></td>
                                    <td><span class="badge bg-primary"><?php echo $grade['employee_count']; ?></span></td>
                                    <td><small>₱<?php echo number_format($grade['avg_salary'], 0); ?></small></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payroll Trends -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-line me-2"></i>Payroll Trends (Last 6 Periods)</h3>
                    <div id="payrollChart" class="chart-container"></div>
                </div>
            </div>
        </div>

        <!-- Benefits & Detailed Tables -->
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <h3><i class="fas fa-heart-pulse me-2"></i>Benefit Enrollment</h3>
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>Benefit Name</th>
                                    <th>Type</th>
                                    <th>Enrolled</th>
                                    <th>Coverage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($benefitStats as $benefit): 
                                    $coverage = round(($benefit['enrolled_count'] / $totalEmployees) * 100, 1);
                                    $badgeClass = $coverage > 75 ? 'success' : ($coverage > 50 ? 'warning' : 'danger');
                                ?>
                                <tr>
                                    <td><strong><?php echo $benefit['benefit_name']; ?></strong></td>
                                    <td><span class="badge bg-secondary"><?php echo $benefit['benefit_type']; ?></span></td>
                                    <td><?php echo $benefit['enrolled_count']; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                <div class="progress-bar bg-<?php echo $badgeClass; ?>" 
                                                     style="width: <?php echo $coverage; ?>%"></div>
                                            </div>
                                            <small><strong><?php echo $coverage; ?>%</strong></small>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="chart-card">
                    <h3><i class="fas fa-calendar-alt me-2"></i>Recent Payroll History</h3>
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>Pay Period</th>
                                    <th>Employees</th>
                                    <th>Total Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthlyCosts as $cost): ?>
                                <tr>
                                    <td><strong><?php echo $cost['pay_period']; ?></strong></td>
                                    <td><span class="badge bg-info"><?php echo $cost['employee_count']; ?></span></td>
                                    <td><strong class="text-success">₱<?php echo number_format($cost['total_cost'], 2); ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Insights Card -->
        <div class="insight-card">
            <h4><i class="fas fa-lightbulb me-2"></i>Key Insights & Observations</h4>
            <ul>
                <li><strong>Comprehensive Data Integration:</strong> This dashboard combines real-time data from all HR4 modules for complete workforce visibility</li>
                <li><strong>Live Updates:</strong> All metrics refresh automatically as you add or update employee records across the system</li>
                <li><strong>Strategic Planning:</strong> Use these analytics for workforce planning, budget forecasting, and compensation decisions</li>
                <li><strong>Complete Visibility:</strong> Track the full employee lifecycle from HCM → Compensation → Payroll → Benefits → Analytics</li>
            </ul>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Data from PHP
        const deptData = <?php echo json_encode($deptStats); ?>;
        const salaryGradeData = <?php echo json_encode($salaryByGrade); ?>;
        const payrollData = <?php echo json_encode(array_reverse($monthlyCosts)); ?>;
        const compData = <?php echo json_encode($compStats); ?>;

        // Department Bar Chart
        function createDeptChart() {
            const margin = {top: 20, right: 20, bottom: 60, left: 60};
            const width = document.getElementById('deptChart').offsetWidth - margin.left - margin.right;
            const height = 300 - margin.top - margin.bottom;

            const svg = d3.select('#deptChart')
                .append('svg')
                .attr('width', width + margin.left + margin.right)
                .attr('height', height + margin.top + margin.bottom)
                .append('g')
                .attr('transform', `translate(${margin.left},${margin.top})`);

            const x = d3.scaleBand()
                .range([0, width])
                .domain(deptData.map(d => d.department))
                .padding(0.2);

            const y = d3.scaleLinear()
                .domain([0, d3.max(deptData, d => parseInt(d.count))])
                .range([height, 0]);

            const colors = ['#120d4b', '#044bac', '#4a90e2', '#17a2b8', '#28a745'];

            svg.selectAll('.bar')
                .data(deptData)
                .enter()
                .append('rect')
                .attr('class', 'bar')
                .attr('x', d => x(d.department))
                .attr('width', x.bandwidth())
                .attr('y', height)
                .attr('height', 0)
                .attr('fill', (d, i) => colors[i % colors.length])
                .transition()
                .duration(800)
                .delay((d, i) => i * 100)
                .attr('y', d => y(parseInt(d.count)))
                .attr('height', d => height - y(parseInt(d.count)));

            svg.append('g')
                .attr('transform', `translate(0,${height})`)
                .call(d3.axisBottom(x))
                .selectAll('text')
                .attr('transform', 'rotate(-45)')
                .style('text-anchor', 'end');

            svg.append('g')
                .call(d3.axisLeft(y));

            // Add value labels
            svg.selectAll('.label')
                .data(deptData)
                .enter()
                .append('text')
                .attr('class', 'label')
                .attr('x', d => x(d.department) + x.bandwidth() / 2)
                .attr('y', d => y(parseInt(d.count)) - 5)
                .attr('text-anchor', 'middle')
                .style('font-weight', 'bold')
                .style('font-size', '12px')
                .text(d => d.count);
        }

        // Salary Distribution Pie Chart
        function createSalaryDistChart() {
            const width = document.getElementById('salaryDistChart').offsetWidth;
            const height = 300;
            const radius = Math.min(width, height) / 2 - 40;

            const svg = d3.select('#salaryDistChart')
                .append('svg')
                .attr('width', width)
                .attr('height', height)
                .append('g')
                .attr('transform', `translate(${width/2},${height/2})`);

            const colors = ['#dc3545', '#ffc107', '#28a745', '#17a2b8'];
            const color = d3.scaleOrdinal(colors);

            const pie = d3.pie()
                .value(d => parseInt(d.employee_count));

            const arc = d3.arc()
                .innerRadius(radius * 0.5)
                .outerRadius(radius);

            const arcs = svg.selectAll('arc')
                .data(pie(compData))
                .enter()
                .append('g');

            arcs.append('path')
                .attr('d', arc)
                .attr('fill', (d, i) => color(i))
                .attr('stroke', 'white')
                .style('stroke-width', '2px')
                .transition()
                .duration(1000)
                .attrTween('d', function(d) {
                    const i = d3.interpolate(d.startAngle, d.endAngle);
                    return function(t) {
                        d.endAngle = i(t);
                        return arc(d);
                    };
                });

            arcs.append('text')
                .attr('transform', d => `translate(${arc.centroid(d)})`)
                .attr('text-anchor', 'middle')
                .style('font-size', '12px')
                .style('font-weight', 'bold')
                .style('fill', 'white')
                .text(d => d.data.employee_count);

            // Legend
            const legend = svg.selectAll('.legend')
                .data(compData)
                .enter()
                .append('g')
                .attr('class', 'legend')
                .attr('transform', (d, i) => `translate(${radius + 20}, ${-radius + i * 25})`);

            legend.append('rect')
                .attr('width', 18)
                .attr('height', 18)
                .attr('fill', (d, i) => color(i));

            legend.append('text')
                .attr('x', 24)
                .attr('y', 9)
                .attr('dy', '.35em')
                .style('font-size', '12px')
                .text(d => d.salary_range);
        }

        // Grade Chart
        function createGradeChart() {
            const margin = {top: 20, right: 20, bottom: 40, left: 80};
            const width = document.getElementById('gradeChart').offsetWidth - margin.left - margin.right;
            const height = 300 - margin.top - margin.bottom;

            const svg = d3.select('#gradeChart')
                .append('svg')
                .attr('width', width + margin.left + margin.right)
                .attr('height', height + margin.top + margin.bottom)
                .append('g')
                .attr('transform', `translate(${margin.left},${margin.top})`);

            const x = d3.scaleBand()
                .range([0, width])
                .domain(salaryGradeData.map(d => `Grade ${d.salary_grade}`))
                .padding(0.3);

            const y = d3.scaleLinear()
                .domain([0, d3.max(salaryGradeData, d => parseFloat(d.avg_salary))])
                .range([height, 0]);

            const gradient = svg.append('defs')
                .append('linearGradient')
                .attr('id', 'barGradient')
                .attr('x1', '0%')
                .attr('y1', '100%')
                .attr('x2', '0%')
                .attr('y2', '0%');

            gradient.append('stop')
                .attr('offset', '0%')
                .attr('stop-color', '#044bac');

            gradient.append('stop')
                .attr('offset', '100%')
                .attr('stop-color', '#4a90e2');

            svg.selectAll('.bar')
                .data(salaryGradeData)
                .enter()
                .append('rect')
                .attr('class', 'bar')
                .attr('x', d => x(`Grade ${d.salary_grade}`))
                .attr('width', x.bandwidth())
                .attr('y', height)
                .attr('height', 0)
                .attr('fill', 'url(#barGradient)')
                .attr('rx', 5)
                .transition()
                .duration(800)
                .delay((d, i) => i * 100)
                .attr('y', d => y(parseFloat(d.avg_salary)))
                .attr('height', d => height - y(parseFloat(d.avg_salary)));

            svg.append('g')
                .attr('transform', `translate(0,${height})`)
                .call(d3.axisBottom(x));

            svg.append('g')
                .call(d3.axisLeft(y).tickFormat(d => `₱${d/1000}k`));
        }

        // Payroll Line Chart
        function createPayrollChart() {
            const margin = {top: 20, right: 20, bottom: 60, left: 80};
            const width = document.getElementById('payrollChart').offsetWidth - margin.left - margin.right;
            const height = 300 - margin.top - margin.bottom;

            const svg = d3.select('#payrollChart')
                .append('svg')
                .attr('width', width + margin.left + margin.right)
                .attr('height', height + margin.top + margin.bottom)
                .append('g')
                .attr('transform', `translate(${margin.left},${margin.top})`);

            const x = d3.scalePoint()
                .range([0, width])
                .domain(payrollData.map(d => d.pay_period));

            const y = d3.scaleLinear()
                .domain([0, d3.max(payrollData, d => parseFloat(d.total_cost))])
                .range([height, 0]);

            const line = d3.line()
                .x(d => x(d.pay_period))
                .y(d => y(parseFloat(d.total_cost)))
                .curve(d3.curveMonotoneX);

            const area = d3.area()
                .x(d => x(d.pay_period))
                .y0(height)
                .y1(d => y(parseFloat(d.total_cost)))
                .curve(d3.curveMonotoneX);

            svg.append('path')
                .datum(payrollData)
                .attr('fill', 'rgba(4, 75, 172, 0.1)')
                .attr('d', area);

            svg.append('path')
                .datum(payrollData)
                .attr('fill', 'none')
                .attr('stroke', '#044bac')
                .attr('stroke-width', 3)
                .attr('d', line);

            svg.selectAll('.dot')
                .data(payrollData)
                .enter()
                .append('circle')
                .attr('class', 'dot')
                .attr('cx', d => x(d.pay_period))
                .attr('cy', d => y(parseFloat(d.total_cost)))
                .attr('r', 0)
                .attr('fill', '#120d4b')
                .transition()
                .duration(800)
                .delay((d, i) => i * 100)
                .attr('r', 6);

            svg.append('g')
                .attr('transform', `translate(0,${height})`)
                .call(d3.axisBottom(x))
                .selectAll('text')
                .attr('transform', 'rotate(-45)')
                .style('text-anchor', 'end');

            svg.append('g')
                .call(d3.axisLeft(y).tickFormat(d => `₱${(d/1000).toFixed(0)}k`));

            // Add value labels on dots
            svg.selectAll('.label')
                .data(payrollData)
                .enter()
                .append('text')
                .attr('class', 'label')
                .attr('x', d => x(d.pay_period))
                .attr('y', d => y(parseFloat(d.total_cost)) - 10)
                .attr('text-anchor', 'middle')
                .style('font-size', '10px')
                .style('font-weight', 'bold')
                .style('fill', '#044bac')
                .text(d => `₱${(parseFloat(d.total_cost)/1000).toFixed(0)}k`);
        }

        // Initialize all charts
        window.addEventListener('load', function() {
            createDeptChart();
            createSalaryDistChart();
            createGradeChart();
            createPayrollChart();
        });

        // Make charts responsive
        window.addEventListener('resize', function() {
            d3.select('#deptChart').selectAll('*').remove();
            d3.select('#salaryDistChart').selectAll('*').remove();
            d3.select('#gradeChart').selectAll('*').remove();
            d3.select('#payrollChart').selectAll('*').remove();
            
            createDeptChart();
            createSalaryDistChart();
            createGradeChart();
            createPayrollChart();
        });

        // Add smooth scroll animation for page load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.kpi-card, .chart-card');
            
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