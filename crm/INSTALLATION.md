# Installation Guide - Agency CRM

Complete CRM system with Expense Tracking, Lead Management, Task Management, Client Management, and Invoice Management.

## Quick Start

### Step 1: Database Setup

1. **Import the database schema:**
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   
   Or manually:
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `agency_crm`
   - Import the `database/schema.sql` file

### Step 2: Configuration

1. **Update database credentials** in `includes/db.php`:
   ```php
   $dsn = "mysql:host=localhost;dbname=agency_crm;charset=utf8";
   $username = "root";
   $password = ""; // Update with your MySQL password
   ```

2. **Update base URL** in `includes/config.php` if needed:
   ```php
   define('BASE_URL', '/CRM'); // Change if your app is at a different path
   ```
   
   - For XAMPP: `/CRM`
   - For production at root: `''` (empty string)
   - For subdirectory: `/your-path`

### Step 3: Run Setup Script

1. **Run the setup script** to initialize users and categories:
   ```bash
   php setup.php
   ```
   
   Or access via browser:
   ```
   http://localhost/CRM/setup.php
   ```

2. This will:
   - Create/update admin and employee users with proper password hashes
   - Create default expense categories
   - Create uploads directories if needed (invoices, task-files, client-documents)

### Step 4: Set Permissions

1. **Set write permissions** for uploads directories:
   ```bash
   # Linux/Mac
   chmod 755 assets/uploads/invoices
   chmod 755 assets/uploads/task-files
   chmod 755 assets/uploads/client-documents
   
   # Windows (XAMPP)
   # Usually works by default, but if needed:
   # Right-click folder > Properties > Security > Edit > Add write permissions
   ```

### Step 5: Access the Application

1. **Open your browser** and navigate to:
   ```
   http://localhost/CRM/login.php
   ```

2. **Login with default credentials:**
   - **Admin:** admin@agency.com / admin123
   - **Employee:** employee@agency.com / employee123

3. **Change passwords** after first login for security!

## File Structure

```
/CRM
    /assets
        /css
            dark-mode.css
            mobile.css
        /js
            main.js
        /images
            logo-dark.png
            logo-light.png
        /uploads
            /invoices (invoice files)
            /task-files (task attachments)
            /client-documents (client documents)
    /cron
        recurring-invoices.php (cron job for recurring invoices)
    /database
        schema.sql
    /includes
        config.php (configuration)
        db.php (database connection & helpers)
        header.php (header template)
        footer.php (footer template)
    /pages
        /api
            common.php (AJAX API endpoints)
            dashboard.php (dashboard API)
            timer.php (task timer API)
            attendance.php (attendance API)
        add-expense.php
        view-expenses.php
        edit-expense.php
        delete-expense.php
        expense-categories.php
        approve-expenses.php
        reports.php
        add-lead.php
        view-leads.php
        edit-lead.php
        lead-details.php
        lead-reports.php
        convert-lead.php
        add-task.php
        view-tasks.php
        task-details.php
        task-dashboard.php
        task-reports.php
        add-client.php
        view-clients.php
        client-details.php
        client-invoices.php
        invoice-create.php
        invoices.php
        invoice-view.php
        invoice-pdf.php
        invoice-pay.php
        recurring-invoices.php
        payments.php
        employee-dashboard.php
        profile.php
    index.php (admin dashboard)
    login.php
    logout.php
    register-admin.php
    register-employee.php
    setup.php (setup script)
    README.md
    INSTALLATION.md
    AJAX_GUIDE.md
```

## Troubleshooting

### Database Connection Error

**Problem:** "Database connection failed"

**Solution:**
1. Check if MySQL service is running
2. Verify database credentials in `includes/db.php`
3. Ensure database `agency_crm` exists
4. Check MySQL port (default: 3306)

### File Upload Error

**Problem:** "Failed to upload file" or "Permission denied"

**Solution:**
1. Check directory permissions:
   ```bash
   chmod 755 assets/uploads/invoices
   chmod 755 assets/uploads/task-files
   chmod 755 assets/uploads/client-documents
   ```
2. Check PHP upload settings in `php.ini`:
   ```ini
   upload_max_filesize = 10M
   post_max_size = 10M
   ```
3. Ensure directories exist:
   ```bash
   mkdir -p assets/uploads/invoices
   mkdir -p assets/uploads/task-files
   mkdir -p assets/uploads/client-documents
   ```

### Session Issues

**Problem:** "Session not working" or "Redirect loops"

**Solution:**
1. Check PHP session configuration
2. Clear browser cookies
3. Ensure `session_start()` is called
4. Check session directory permissions

### Login Not Working

**Problem:** "Invalid email or password"

**Solution:**
1. Run `setup.php` to regenerate password hashes
2. Check if users exist in database:
   ```sql
   SELECT * FROM users;
   ```
3. Verify password hashing is working

### Path Issues

**Problem:** "404 Not Found" or broken links

**Solution:**
1. Update `BASE_URL` in `includes/config.php`
2. Check web server document root
3. Verify file paths are correct
4. Check `.htaccess` if using Apache

## Requirements

- **PHP:** 7.4 or higher (8.0+ recommended)
- **MySQL:** 5.7 or higher (8.0+ recommended)
- **Web Server:** Apache/Nginx
- **PHP Extensions:**
  - PDO
  - PDO_MySQL
  - GD (for image handling)
  - mbstring
  - JSON
  - Session
  - Fileinfo (for file uploads)

## Production Deployment

### 1. Security Checklist

- [ ] Change default passwords
- [ ] Update database credentials
- [ ] Set proper file permissions
- [ ] Enable HTTPS
- [ ] Update `BASE_URL` in config.php
- [ ] Review and restrict file upload types
- [ ] Set up proper error logging
- [ ] Disable error display in production

### 2. Database Backup

```bash
mysqldump -u root -p agency_crm > backup.sql
```

### 3. File Permissions

```bash
# Set directory permissions
find . -type d -exec chmod 755 {} \;

# Set file permissions
find . -type f -exec chmod 644 {} \;

# Set upload directory permissions
chmod 755 assets/uploads/invoices
chmod 755 assets/uploads/task-files
chmod 755 assets/uploads/client-documents
```

### 4. Environment Variables

Consider using environment variables for sensitive data:
```php
// .env file
DB_HOST=localhost
DB_NAME=agency_crm
DB_USER=root
DB_PASS=your_password
BASE_URL=/CRM
```

## Support

For issues or questions:
1. Check the README.md file
2. Review code comments
3. Check error logs
4. Verify database and file permissions

## Features Overview

### Core Modules

1. **Expense Management**
   - Track and categorize expenses
   - Upload invoice files
   - Approval workflow
   - Reports and analytics

2. **Lead Management**
   - Add and manage leads
   - Bulk import from CSV
   - Lead conversion to clients
   - Lead tracking and reports

3. **Task Management**
   - Create and assign tasks
   - Task timer tracking
   - Priority and status management
   - Task reports and analytics

4. **Client Management**
   - Client database
   - Client documents storage
   - Client invoice tracking

5. **Invoice Management**
   - Create invoices
   - Recurring invoices
   - Payment tracking
   - PDF generation
   - Invoice reports

6. **Dashboard & Analytics**
   - Real-time KPIs
   - Charts and graphs
   - User-specific dashboards
   - Auto-refresh functionality

## Cron Jobs Setup

For recurring invoices, set up a cron job:

```bash
# Run every day at midnight
0 0 * * * /usr/bin/php /path/to/CRM/cron/recurring-invoices.php
```

Or add to crontab:
```bash
crontab -e
# Add: 0 0 * * * /usr/bin/php /path/to/CRM/cron/recurring-invoices.php
```

## Version

2.0.0 - Full CRM System Release
