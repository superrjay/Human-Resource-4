-- HR4 Compensation & HR Intelligence Database
-- Run this in phpMyAdmin

CREATE DATABASE IF NOT EXISTS hr4_system;
USE hr4_system;

-- 1. Core HCM - Employee Master Data
CREATE TABLE employees (
    employee_id INT PRIMARY KEY AUTO_INCREMENT,
    employee_code VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100),
    department VARCHAR(50),
    job_position VARCHAR(50),
    salary_grade INT,
    date_hired DATE,
    employment_status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Compensation Planning - Salary Structure
CREATE TABLE salary_grades (
    grade_id INT PRIMARY KEY AUTO_INCREMENT,
    grade_level INT UNIQUE,
    min_salary DECIMAL(10,2),
    max_salary DECIMAL(10,2),
    description VARCHAR(100)
);

CREATE TABLE employee_compensation (
    compensation_id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT,
    basic_salary DECIMAL(10,2),
    allowances DECIMAL(10,2) DEFAULT 0,
    effective_date DATE,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id)
);

-- 3. Payroll Management
CREATE TABLE payroll (
    payroll_id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT,
    pay_period VARCHAR(20),
    basic_pay DECIMAL(10,2),
    allowances DECIMAL(10,2),
    gross_pay DECIMAL(10,2),
    tax DECIMAL(10,2),
    deductions DECIMAL(10,2),
    net_pay DECIMAL(10,2),
    payment_date DATE,
    status ENUM('Draft', 'Processed', 'Paid') DEFAULT 'Draft',
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id)
);

-- 4. HMO & Benefits
CREATE TABLE benefits (
    benefit_id INT PRIMARY KEY AUTO_INCREMENT,
    benefit_name VARCHAR(50),
    benefit_type ENUM('HMO', 'Insurance', 'Allowance'),
    monthly_cost DECIMAL(10,2)
);

CREATE TABLE employee_benefits (
    enrollment_id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT,
    benefit_id INT,
    enrollment_date DATE,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id),
    FOREIGN KEY (benefit_id) REFERENCES benefits(benefit_id)
);

-- Sample Data
INSERT INTO salary_grades (grade_level, min_salary, max_salary, description) VALUES
(1, 15000, 20000, 'Entry Level'),
(2, 20000, 30000, 'Junior Level'),
(3, 30000, 45000, 'Mid Level'),
(4, 45000, 60000, 'Senior Level'),
(5, 60000, 100000, 'Manager Level');

INSERT INTO benefits (benefit_name, benefit_type, monthly_cost) VALUES
('Basic HMO', 'HMO', 1500),
('Premium HMO', 'HMO', 3000),
('Life Insurance', 'Insurance', 500),
('Rice Allowance', 'Allowance', 2000);