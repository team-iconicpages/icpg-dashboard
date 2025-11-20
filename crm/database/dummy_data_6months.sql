-- Agency CRM - 6 Months Dummy Data
-- This file contains realistic dummy data for the past 6 months
-- Run this after schema.sql to populate the database with test data

USE agency_crm;

-- ============================================
-- ADDITIONAL USERS (Employees)
-- ============================================
-- Use INSERT IGNORE to skip existing users (prevents duplicate entry error)
INSERT IGNORE INTO users (name, email, password, role, created_at) VALUES
('John Smith', 'john.smith@agency.com', '$2y$10$yVo0FTZsXNLgGFeeW42xVeUwNSphR3Z5Rbjnm6iLE4L50ryacbgkW', 'employee', DATE_SUB(NOW(), INTERVAL 5 MONTH)),
('Sarah Johnson', 'sarah.j@agency.com', '$2y$10$yVo0FTZsXNLgGFeeW42xVeUwNSphR3Z5Rbjnm6iLE4L50ryacbgkW', 'employee', DATE_SUB(NOW(), INTERVAL 4 MONTH)),
('Mike Wilson', 'mike.wilson@agency.com', '$2y$10$yVo0FTZsXNLgGFeeW42xVeUwNSphR3Z5Rbjnm6iLE4L50ryacbgkW', 'employee', DATE_SUB(NOW(), INTERVAL 3 MONTH)),
('Emily Davis', 'emily.d@agency.com', '$2y$10$yVo0FTZsXNLgGFeeW42xVeUwNSphR3Z5Rbjnm6iLE4L50ryacbgkW', 'employee', DATE_SUB(NOW(), INTERVAL 2 MONTH)),
('David Brown', 'david.brown@agency.com', '$2y$10$yVo0FTZsXNLgGFeeW42xVeUwNSphR3Z5Rbjnm6iLE4L50ryacbgkW', 'employee', DATE_SUB(NOW(), INTERVAL 1 MONTH));

-- Note: User IDs - 1=admin, 2=default employee, 3=John Smith, 4=Sarah Johnson, 5=Mike Wilson, 6=Emily Davis, 7=David Brown

-- ============================================
-- EXPENSES (Last 6 Months)
-- ============================================
-- Insert expenses for each month
INSERT INTO expenses (user_id, category_id, amount, description, expense_date, status, created_at) VALUES
-- Month 1 (6 months ago) - Using user IDs: 2=default employee, 3=John Smith
(2, 1, 2500.00, 'Fuel for client visits - Mumbai to Pune', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 5 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 5 DAY),
(2, 4, 1500.00, 'Adobe Creative Cloud subscription', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 10 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 10 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 3, 45000.00, 'Monthly salary - John Smith', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 1 DAY),
(2, 5, 800.00, 'Office snacks and beverages', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 15 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 15 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 1, 1800.00, 'Fuel expenses - multiple client meetings', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 20 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 20 DAY),

-- Month 2 (5 months ago)
(2, 2, 85000.00, 'Office rent - February', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 1 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 4, 899.00, 'Canva Pro subscription', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 8 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 8 DAY),
(2, 1, 3200.00, 'Fuel for multiple business trips', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 12 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 12 DAY),
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 3, 48000.00, 'Monthly salary - Sarah Johnson', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 1 DAY),
(2, 5, 1200.00, 'Team lunch meeting', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 25 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 25 DAY),

-- Month 3 (4 months ago)
(2, 2, 85000.00, 'Office rent - March', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 1 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 4, 2499.00, 'Slack Premium workspace', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 5 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 5 DAY),
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 3, 42000.00, 'Monthly salary - Mike Wilson', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 1 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 1, 2900.00, 'Fuel expenses', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 18 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 18 DAY),
(2, 5, 1500.00, 'Office supplies - stationery', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 22 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 22 DAY),

-- Month 4 (3 months ago)
(2, 2, 85000.00, 'Office rent - April', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 1 DAY),
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 1, 2100.00, 'Fuel for client presentations', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 7 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 7 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 4, 1999.00, 'HubSpot CRM subscription', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 12 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 12 DAY),
((SELECT id FROM users WHERE email = 'emily.d@agency.com'), 3, 45000.00, 'Monthly salary - Emily Davis', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 1 DAY),
(2, 5, 2500.00, 'Conference registration fee', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY),

-- Month 5 (2 months ago)
(2, 2, 85000.00, 'Office rent - May', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 1 DAY),
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 1, 3500.00, 'Fuel for multiple site visits', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY),
(2, 4, 1200.00, 'Mailchimp email marketing', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 15 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 15 DAY),
((SELECT id FROM users WHERE email = 'david.brown@agency.com'), 3, 43000.00, 'Monthly salary - David Brown', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 1 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 5, 1800.00, 'Team building activity', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 28 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 28 DAY),

-- Month 6 (1 month ago)
(2, 2, 85000.00, 'Office rent - June', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 1 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 1 DAY),
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 1, 2800.00, 'Fuel expenses', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 8 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 8 DAY),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), 4, 2999.00, 'AWS cloud hosting', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 12 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 12 DAY),
(2, 5, 900.00, 'Office maintenance', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 18 DAY, 'approved', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 18 DAY),
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 1, 2200.00, 'Fuel for client meetings', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 25 DAY, 'pending', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 25 DAY);

-- ============================================
-- LEADS (Last 6 Months)
-- ============================================
INSERT INTO leads (name, email, phone, source, status, priority, assigned_to, notes, created_at, updated_at) VALUES
('TechStart Solutions', 'contact@techstart.com', '+91-9876543210', 'website', 'converted', 'hot', (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Interested in web development services', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 3 DAY, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 10 DAY),
('Global Marketing Inc', 'info@globalmarketing.com', '+91-9876543211', 'referral', 'converted', 'hot', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'Looking for digital marketing solutions', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 15 DAY),
('Local Business Hub', 'hello@localbiz.com', '+91-9876543212', 'social_media', 'followup', 'warm', (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Need social media management', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 8 DAY, DATE_SUB(NOW(), INTERVAL 1 WEEK)),
('E-Commerce Pro', 'sales@ecommercepro.com', '+91-9876543213', 'email', 'contacted', 'warm', (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'E-commerce website development inquiry', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 12 DAY, DATE_SUB(NOW(), INTERVAL 2 WEEKS)),
('Startup Ventures', 'team@startupv.com', '+91-9876543214', 'website', 'new', 'cold', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'New startup looking for branding', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 15 DAY),
('Enterprise Corp', 'business@enterprisecorp.com', '+91-9876543215', 'linkedin', 'followup', 'hot', (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Enterprise-level project discussion', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 3 DAYS)),
('Small Business LLC', 'contact@smallbiz.com', '+91-9876543216', 'website', 'lost', 'cold', (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'Budget constraints, not moving forward', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 20 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH)),
('Brand Studio', 'hello@brandstudio.com', '+91-9876543217', 'referral', 'contacted', 'warm', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'Logo design and branding package', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 22 DAY, DATE_SUB(NOW(), INTERVAL 1 WEEK)),
('Digital Agency', 'info@digitalagency.com', '+91-9876543218', 'email', 'converted', 'hot', (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Full service digital agency partnership', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 5 DAY),
('Retail Chain', 'procurement@retailchain.com', '+91-9876543219', 'phone', 'followup', 'warm', (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'Multiple store website development', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 2 DAYS)),
('IT Services Co', 'sales@itservices.com', '+91-9876543220', 'website', 'new', 'cold', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'IT consulting services needed', DATE_SUB(NOW(), INTERVAL 2 WEEKS), DATE_SUB(NOW(), INTERVAL 2 WEEKS)),
('Creative Studio', 'contact@creativestudio.com', '+91-9876543221', 'social_media', 'contacted', 'warm', (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Content creation and video production', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 18 DAY, DATE_SUB(NOW(), INTERVAL 5 DAYS));

-- ============================================
-- CLIENTS (Converted from Leads)
-- ============================================
INSERT INTO clients (lead_id, name, company, email, phone, address, services, kyc_details, created_at, updated_at) VALUES
(1, 'Rajesh Kumar', 'TechStart Solutions', 'contact@techstart.com', '+91-9876543210', 'Mumbai, Maharashtra', 'Web Development, E-commerce Platform', 'GSTIN: 27AABCT1234M1Z5', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(2, 'Priya Sharma', 'Global Marketing Inc', 'info@globalmarketing.com', '+91-9876543211', 'Delhi, NCR', 'Digital Marketing, SEO Services', 'GSTIN: 07AABCT5678M2Z9', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 2 WEEKS)),
(9, 'Amit Patel', 'Digital Agency', 'info@digitalagency.com', '+91-9876543218', 'Bangalore, Karnataka', 'Full Stack Development, Cloud Solutions', 'GSTIN: 29AABCT9012M3Z6', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 1 WEEK)),
(NULL, 'Sneha Reddy', 'Cloud Solutions Ltd', 'sneha@cloudsolutions.com', '+91-9876543222', 'Hyderabad, Telangana', 'Cloud Migration, DevOps', 'GSTIN: 36AABCT3456M4Z1', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 8 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(NULL, 'Vikram Singh', 'Mobile Apps Pro', 'vikram@mobileapps.com', '+91-9876543223', 'Pune, Maharashtra', 'Mobile App Development, iOS/Android', 'GSTIN: 27AABCT7890M5Z2', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 12 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH));

-- ============================================
-- TASKS (Last 6 Months)
-- ============================================
INSERT INTO tasks (title, description, assigned_to, priority, status, start_date, due_date, created_by, created_at, updated_at) VALUES
-- Completed tasks
('Website Redesign - TechStart', 'Complete website redesign for TechStart Solutions', (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'high', 'approved', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 10 DAY, 1, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 12 DAY),
('SEO Campaign Setup', 'Set up SEO campaign for Global Marketing Inc', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'medium', 'approved', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 20 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 5 DAY, 1, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 7 DAY),
('E-commerce Platform Development', 'Develop e-commerce platform for new client', (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'high', 'completed', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 20 DAY, 1, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 12 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 22 DAY),
('Logo Design - Brand Studio', 'Create logo and brand identity for Brand Studio', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'medium', 'completed', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 25 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 10 DAY, 1, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 22 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 12 DAY),
('Cloud Migration Project', 'Migrate client infrastructure to cloud', (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'high', 'in_progress', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 2 WEEKS), 1, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 8 DAY, DATE_SUB(NOW(), INTERVAL 3 DAYS)),
('Mobile App Development', 'iOS and Android app development', (SELECT id FROM users WHERE email = 'emily.d@agency.com'), 'high', 'in_progress', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 1 WEEK), 1, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 3 DAY, DATE_SUB(NOW(), INTERVAL 2 DAYS)),
('Social Media Content Creation', 'Create monthly social media content calendar', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'low', 'pending', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 20 DAY, DATE_SUB(NOW(), INTERVAL 1 WEEK), 1, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 18 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 18 DAY),
('Website Maintenance', 'Monthly website maintenance and updates', (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'medium', 'pending', DATE_SUB(NOW(), INTERVAL 2 WEEKS), DATE_SUB(NOW(), INTERVAL 1 WEEK), 1, DATE_SUB(NOW(), INTERVAL 2 WEEKS), DATE_SUB(NOW(), INTERVAL 2 WEEKS)),
('Client Proposal - Retail Chain', 'Prepare proposal for retail chain project', (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'high', 'in_progress', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 8 DAY, DATE_SUB(NOW(), INTERVAL 3 DAYS), 1, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('Content Writing - Blog Posts', 'Write 10 blog posts for client website', (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'medium', 'pending', DATE_SUB(NOW(), INTERVAL 2 WEEKS), DATE_SUB(NOW(), INTERVAL 1 WEEK), 1, DATE_SUB(NOW(), INTERVAL 2 WEEKS), DATE_SUB(NOW(), INTERVAL 2 WEEKS));

-- ============================================
-- TASK TIMER DATA
-- ============================================
-- Timer data for completed tasks
-- Note: Task IDs will be auto-generated, so we'll use subqueries to get the correct task_id
INSERT INTO task_timer (task_id, user_id, start_time, end_time, total_seconds, created_at) VALUES
-- Task 1 (completed) - Website Redesign
((SELECT id FROM tasks WHERE title = 'Website Redesign - TechStart' LIMIT 1), (SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 15 DAY + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 15 DAY + INTERVAL 17 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 15 DAY),
((SELECT id FROM tasks WHERE title = 'Website Redesign - TechStart' LIMIT 1), (SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 20 DAY + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 20 DAY + INTERVAL 18 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 20 DAY),
((SELECT id FROM tasks WHERE title = 'Website Redesign - TechStart' LIMIT 1), (SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 25 DAY + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 25 DAY + INTERVAL 17 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 25 DAY),

-- Task 2 (completed) - SEO Campaign
((SELECT id FROM tasks WHERE title = 'SEO Campaign Setup' LIMIT 1), (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 20 DAY + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 20 DAY + INTERVAL 18 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 20 DAY),
((SELECT id FROM tasks WHERE title = 'SEO Campaign Setup' LIMIT 1), (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 25 DAY + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 25 DAY + INTERVAL 17 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 25 DAY),

-- Task 3 (completed) - E-commerce Platform
((SELECT id FROM tasks WHERE title = 'E-commerce Platform Development' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY + INTERVAL 17 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY),
((SELECT id FROM tasks WHERE title = 'E-commerce Platform Development' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY + INTERVAL 18 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY),
((SELECT id FROM tasks WHERE title = 'E-commerce Platform Development' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 25 DAY + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 25 DAY + INTERVAL 17 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 25 DAY),
((SELECT id FROM tasks WHERE title = 'E-commerce Platform Development' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 5 DAY + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 5 DAY + INTERVAL 18 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 5 DAY),

-- Task 4 (completed) - Logo Design
((SELECT id FROM tasks WHERE title = 'Logo Design - Brand Studio' LIMIT 1), (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 25 DAY + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 25 DAY + INTERVAL 17 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 25 DAY),
((SELECT id FROM tasks WHERE title = 'Logo Design - Brand Studio' LIMIT 1), (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY + INTERVAL 10 HOUR, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY + INTERVAL 18 HOUR, 28800, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY),

-- Task 5 (in progress - active timer) - Cloud Migration
((SELECT id FROM tasks WHERE title = 'Cloud Migration Project' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(NOW(), INTERVAL 1 WEEK) + INTERVAL 9 HOUR, NULL, 14400, DATE_SUB(NOW(), INTERVAL 1 WEEK)),

-- Task 6 (in progress - active timer) - Mobile App
((SELECT id FROM tasks WHERE title = 'Mobile App Development' LIMIT 1), (SELECT id FROM users WHERE email = 'emily.d@agency.com'), DATE_SUB(NOW(), INTERVAL 3 DAYS) + INTERVAL 10 HOUR, NULL, 18000, DATE_SUB(NOW(), INTERVAL 3 DAYS));

-- ============================================
-- INVOICES (Last 6 Months)
-- ============================================
-- Invoice sequences
INSERT INTO invoice_sequences (year, month, sequence) VALUES
(YEAR(DATE_SUB(NOW(), INTERVAL 6 MONTH)), MONTH(DATE_SUB(NOW(), INTERVAL 6 MONTH)), 2),
(YEAR(DATE_SUB(NOW(), INTERVAL 5 MONTH)), MONTH(DATE_SUB(NOW(), INTERVAL 5 MONTH)), 3),
(YEAR(DATE_SUB(NOW(), INTERVAL 4 MONTH)), MONTH(DATE_SUB(NOW(), INTERVAL 4 MONTH)), 4),
(YEAR(DATE_SUB(NOW(), INTERVAL 3 MONTH)), MONTH(DATE_SUB(NOW(), INTERVAL 3 MONTH)), 5),
(YEAR(DATE_SUB(NOW(), INTERVAL 2 MONTH)), MONTH(DATE_SUB(NOW(), INTERVAL 2 MONTH)), 3),
(YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH)), MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH)), 2);

-- Invoices
INSERT INTO invoices (invoice_number, client_id, issue_date, due_date, subtotal, discount, tax_total, total, status, notes, created_by, created_at, updated_at) VALUES
('ICPG/2024/01/0001', 1, DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 40 DAY, 150000.00, 5000.00, 27000.00, 172000.00, 'paid', 'Website redesign project', 1, DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 5 DAY),
('ICPG/2024/02/0001', 2, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 45 DAY, 80000.00, 0.00, 14400.00, 94400.00, 'paid', 'Digital marketing services', 1, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 10 DAY),
('ICPG/2024/03/0001', 1, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 35 DAY, 50000.00, 0.00, 9000.00, 59000.00, 'paid', 'Monthly maintenance', 1, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY),
('ICPG/2024/03/0002', 4, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 40 DAY, 200000.00, 10000.00, 34200.00, 224200.00, 'paid', 'Cloud migration project', 1, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY),
('ICPG/2024/04/0001', 3, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 8 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 38 DAY, 120000.00, 0.00, 21600.00, 141600.00, 'paid', 'E-commerce development', 1, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 8 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY),
('ICPG/2024/04/0002', 5, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 45 DAY, 180000.00, 0.00, 32400.00, 212400.00, 'partial', 'Mobile app development', 1, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY),
('ICPG/2024/05/0001', 2, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 3 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 33 DAY, 60000.00, 0.00, 10800.00, 70800.00, 'paid', 'SEO services', 1, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 3 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 15 DAY),
('ICPG/2024/05/0002', 1, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 40 DAY, 40000.00, 0.00, 7200.00, 47200.00, 'sent', 'Website updates', 1, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY),
('ICPG/2024/06/0001', 4, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 35 DAY, 75000.00, 3000.00, 12960.00, 84960.00, 'paid', 'Cloud maintenance', 1, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY, DATE_SUB(NOW(), INTERVAL 2 WEEKS));

-- Invoice items
INSERT INTO invoice_items (invoice_id, description, hsn_sac, quantity, unit_price, discount_amount, tax_percent, line_total) VALUES
(1, 'Website Redesign - Homepage', '998314', 1, 50000.00, 0.00, 18.00, 59000.00),
(1, 'Website Redesign - Product Pages', '998314', 1, 50000.00, 0.00, 18.00, 59000.00),
(1, 'Website Redesign - Contact & About', '998314', 1, 50000.00, 5000.00, 18.00, 54000.00),
(2, 'SEO Setup & Optimization', '998314', 1, 30000.00, 0.00, 18.00, 35400.00),
(2, 'Content Marketing', '998314', 1, 25000.00, 0.00, 18.00, 29500.00),
(2, 'Social Media Management', '998314', 1, 25000.00, 0.00, 18.00, 29500.00),
(3, 'Monthly Website Maintenance', '998314', 1, 50000.00, 0.00, 18.00, 59000.00),
(4, 'Cloud Migration Services', '998314', 1, 150000.00, 0.00, 18.00, 177000.00),
(4, 'Cloud Setup & Configuration', '998314', 1, 50000.00, 10000.00, 18.00, 47200.00),
(5, 'E-commerce Platform Development', '998314', 1, 120000.00, 0.00, 18.00, 141600.00),
(6, 'iOS App Development', '998314', 1, 90000.00, 0.00, 18.00, 106200.00),
(6, 'Android App Development', '998314', 1, 90000.00, 0.00, 18.00, 106200.00),
(7, 'SEO Optimization', '998314', 1, 60000.00, 0.00, 18.00, 70800.00),
(8, 'Website Updates & Bug Fixes', '998314', 1, 40000.00, 0.00, 18.00, 47200.00),
(9, 'Cloud Infrastructure Maintenance', '998314', 1, 75000.00, 3000.00, 18.00, 84960.00);

-- Payments
INSERT INTO payments (invoice_id, amount, payment_date, method, transaction_id, status, notes, reconciled_flag, reconciled_at, created_at) VALUES
(1, 172000.00, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 5 DAY, 'bank_transfer', 'TXN2024010501', 'completed', 'Full payment received', 1, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 6 DAY, DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 5 DAY),
(2, 94400.00, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 10 DAY, 'razorpay', 'RZP2024021001', 'completed', 'Payment received via Razorpay', 1, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 11 DAY, DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 10 DAY),
(3, 59000.00, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY, 'bank_transfer', 'TXN2024031501', 'completed', 'Monthly maintenance payment', 1, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 16 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY),
(4, 224200.00, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY, 'bank_transfer', 'TXN2024032001', 'completed', 'Cloud migration project payment', 1, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 21 DAY, DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY),
(5, 141600.00, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY, 'razorpay', 'RZP2024041001', 'completed', 'E-commerce project payment', 1, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 11 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 10 DAY),
(6, 100000.00, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 20 DAY, 'bank_transfer', 'TXN2024042001', 'completed', 'Partial payment - Mobile app', 1, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 21 DAY, DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 20 DAY),
(6, 112400.00, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY, 'razorpay', 'RZP2024050501', 'completed', 'Final payment - Mobile app', 1, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 6 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 5 DAY),
(7, 70800.00, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 15 DAY, 'bank_transfer', 'TXN2024051501', 'completed', 'SEO services payment', 1, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 16 DAY, DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 15 DAY),
(9, 84960.00, DATE_SUB(NOW(), INTERVAL 2 WEEKS), 'razorpay', 'RZP2024061501', 'completed', 'Cloud maintenance payment', 1, DATE_SUB(NOW(), INTERVAL 2 WEEKS) + INTERVAL 1 DAY, DATE_SUB(NOW(), INTERVAL 2 WEEKS));

-- ============================================
-- ATTENDANCE LOGS (Last 6 Months)
-- ============================================
-- Simplified attendance insertion (MySQL doesn't support WHILE in regular SQL)
-- Inserting sample attendance records instead
INSERT INTO attendance_logs (user_id, date, clock_in, break_start, break_end, clock_out, total_hours, late_mark, created_at, updated_at) VALUES
-- Employee 1 (John Smith) - Recent week
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(CURDATE(), INTERVAL 5 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 09:15:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 18:20:00'), 8.08, 0, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(CURDATE(), INTERVAL 4 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 09:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 18:00:00'), 8.00, 0, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(CURDATE(), INTERVAL 3 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 09:25:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 18:30:00'), 8.08, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 09:10:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 18:15:00'), 8.08, 0, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
((SELECT id FROM users WHERE email = 'john.smith@agency.com'), DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 09:05:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 18:10:00'), 8.08, 0, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY)),

-- Employee 2 (Sarah Johnson) - Recent week
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(CURDATE(), INTERVAL 5 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 09:20:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 18:25:00'), 8.08, 0, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(CURDATE(), INTERVAL 4 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 09:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 18:00:00'), 8.00, 0, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(CURDATE(), INTERVAL 3 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 09:30:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 18:35:00'), 8.08, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 09:15:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 18:20:00'), 8.08, 0, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
((SELECT id FROM users WHERE email = 'sarah.j@agency.com'), DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 09:10:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 18:15:00'), 8.08, 0, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY)),

-- Employee 3 (Mike Wilson) - Recent week
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(CURDATE(), INTERVAL 5 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 09:18:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 5 DAY), ' 18:22:00'), 8.07, 0, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(CURDATE(), INTERVAL 4 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 09:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 4 DAY), ' 18:00:00'), 8.00, 0, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(CURDATE(), INTERVAL 3 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 09:22:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 3 DAY), ' 18:28:00'), 8.10, 0, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(CURDATE(), INTERVAL 2 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 09:12:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 2 DAY), ' 18:18:00'), 8.10, 0, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
((SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), DATE_SUB(CURDATE(), INTERVAL 1 DAY), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 09:08:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 13:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 14:00:00'), CONCAT(DATE_SUB(CURDATE(), INTERVAL 1 DAY), ' 18:12:00'), 8.07, 0, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY));

-- ============================================
-- LEAD NOTES
-- ============================================
INSERT INTO lead_notes (lead_id, user_id, note, created_at) VALUES
(1, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Initial contact made. Client is very interested in website redesign.', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 3 DAY),
(1, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Sent proposal and quote. Waiting for client response.', DATE_SUB(NOW(), INTERVAL 6 MONTH) + INTERVAL 7 DAY),
(1, 1, 'Client approved proposal. Project kickoff meeting scheduled.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 5 DAY),
(2, (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'Referred by existing client. High-value prospect.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 5 DAY),
(2, (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'Discussed digital marketing strategy. Client wants SEO and social media.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 10 DAY),
(3, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Contacted via social media. Need follow-up call.', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 8 DAY),
(3, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Follow-up call completed. Sent social media package details.', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY),
(4, (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'E-commerce inquiry received. Requirements gathering in progress.', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 12 DAY),
(6, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Enterprise project discussed. Large budget available.', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 10 DAY),
(6, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Follow-up meeting scheduled for next week.', DATE_SUB(NOW(), INTERVAL 3 DAYS));

-- ============================================
-- TASK NOTES
-- ============================================
INSERT INTO task_notes (task_id, user_id, note, created_at) VALUES
((SELECT id FROM tasks WHERE title = 'Website Redesign - TechStart' LIMIT 1), (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Started working on homepage design. Initial wireframes ready.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 15 DAY),
((SELECT id FROM tasks WHERE title = 'Website Redesign - TechStart' LIMIT 1), (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Homepage design completed. Moving to product pages.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 20 DAY),
((SELECT id FROM tasks WHERE title = 'Website Redesign - TechStart' LIMIT 1), (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'All pages completed. Ready for client review.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 25 DAY),
((SELECT id FROM tasks WHERE title = 'SEO Campaign Setup' LIMIT 1), (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'SEO audit completed. Found several optimization opportunities.', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 20 DAY),
((SELECT id FROM tasks WHERE title = 'SEO Campaign Setup' LIMIT 1), (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'Keyword research done. Content strategy approved.', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 25 DAY),
((SELECT id FROM tasks WHERE title = 'E-commerce Platform Development' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'E-commerce platform architecture designed.', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 15 DAY),
((SELECT id FROM tasks WHERE title = 'E-commerce Platform Development' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'Database schema finalized. Starting development.', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 20 DAY),
((SELECT id FROM tasks WHERE title = 'E-commerce Platform Development' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'Core functionality completed. Testing in progress.', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 5 DAY),
((SELECT id FROM tasks WHERE title = 'Cloud Migration Project' LIMIT 1), (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'Cloud migration started. Moving databases first.', DATE_SUB(NOW(), INTERVAL 1 WEEK)),
((SELECT id FROM tasks WHERE title = 'Mobile App Development' LIMIT 1), (SELECT id FROM users WHERE email = 'emily.d@agency.com'), 'iOS app development in progress. UI design completed.', DATE_SUB(NOW(), INTERVAL 3 DAYS)),
((SELECT id FROM tasks WHERE title = 'Mobile App Development' LIMIT 1), (SELECT id FROM users WHERE email = 'emily.d@agency.com'), 'Android version started. Using same design principles.', DATE_SUB(NOW(), INTERVAL 2 DAYS));

-- ============================================
-- CLIENT NOTES
-- ============================================
INSERT INTO client_notes (client_id, user_id, note, created_at) VALUES
(1, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'Client is very responsive and provides quick feedback.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 12 DAY),
(1, 1, 'Payment received on time. Good client relationship.', DATE_SUB(NOW(), INTERVAL 5 MONTH) + INTERVAL 8 DAY),
(2, (SELECT id FROM users WHERE email = 'sarah.j@agency.com'), 'Client wants to expand digital marketing services.', DATE_SUB(NOW(), INTERVAL 4 MONTH) + INTERVAL 18 DAY),
(2, 1, 'Quarterly review meeting scheduled.', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 10 DAY),
(3, (SELECT id FROM users WHERE email = 'john.smith@agency.com'), 'New project discussion in progress.', DATE_SUB(NOW(), INTERVAL 2 MONTH) + INTERVAL 8 DAY),
(4, (SELECT id FROM users WHERE email = 'mike.wilson@agency.com'), 'Cloud migration completed successfully.', DATE_SUB(NOW(), INTERVAL 3 MONTH) + INTERVAL 5 DAY),
(5, (SELECT id FROM users WHERE email = 'emily.d@agency.com'), 'Mobile app ready for beta testing.', DATE_SUB(NOW(), INTERVAL 1 MONTH) + INTERVAL 10 DAY);

-- ============================================
-- END OF DUMMY DATA
-- ============================================

