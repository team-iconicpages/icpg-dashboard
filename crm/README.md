# Agency CRM - Expense Tracking Module

A complete Expense Tracking Module built with Core PHP, MySQL, HTML, TailwindCSS, and JavaScript.

## Features

- ✅ Track agency expenses in real time
- ✅ Categorize expenses (fuel, office rent, salaries, tools/subscriptions, miscellaneous)
- ✅ Attach invoice files (PDF/JPG/PNG)
- ✅ Approvals for expenses submitted by employees
- ✅ Monthly/Yearly expense reports
- ✅ Dashboard analytics with charts
- ✅ Export expenses (CSV)
- ✅ Role-based access (Admin vs Employee)

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/LAMP (for local development)

## Installation

### 1. Database Setup

1. Import the database schema:
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   
   Or manually:
   - Open phpMyAdmin
   - Create a new database named `agency_crm`
   - Import the `database/schema.sql` file

### 2. Configuration

1. Update database credentials in `includes/db.php`:
   ```php
   $dsn = "mysql:host=localhost;dbname=agency_crm;charset=utf8";
   $username = "root";
   $password = ""; // Update with your MySQL password
   ```

2. Update base URL in `includes/config.php` if needed:
   ```php
   define('BASE_URL', '/CRM'); // Change if your app is at a different path
   ```

3. Ensure the uploads directory has write permissions:
   ```bash
   chmod 755 assets/uploads/invoices
   ```

4. Run the setup script to initialize users and categories:
   ```bash
   php setup.php
   ```
   Or access it via browser: `http://localhost/CRM/setup.php`

### 3. Web Server Setup

1. Place the project in your web server directory:
   - XAMPP: `C:\xampp\htdocs\CRM`
   - WAMP: `C:\wamp\www\CRM`
   - LAMP: `/var/www/html/CRM`

2. Access the application:
   ```
   http://localhost/CRM/login.php
   ```

## Default Login Credentials

### Admin
- Email: `admin@agency.com`
- Password: `admin123`

### Employee
- Email: `employee@agency.com`
- Password: `employee123`

**Note:** Change these passwords after first login for security.

## File Structure

```
/CRM
    /assets
        /css
        /js
            main.js
        /uploads
            /invoices
    /database
        schema.sql
    /includes
        db.php
        header.php
        footer.php
    /pages
        add-expense.php
        view-expenses.php
        edit-expense.php
        delete-expense.php
        expense-categories.php
        approve-expenses.php
        reports.php
    index.php
    login.php
    logout.php
    README.md
```

## User Roles & Permissions

### Admin
- Add/Edit/Delete any expense
- Create/Edit/Delete expense categories
- Approve or Reject expenses
- Full analytics and reports
- View all users' expenses

### Employee
- Add expenses
- View own expenses only
- Upload invoice
- Track approval status
- Edit/Delete own pending expenses only

## Features Overview

### 1. Add Expense
- Select category
- Enter amount and date
- Add description
- Upload invoice (PDF/JPG/PNG, max 5MB)
- Status automatically set to "pending"

### 2. View Expenses
- Filter by date range, category, status, amount
- View all expenses (Admin) or own expenses (Employee)
- Download invoice files
- Edit/Delete expenses (with permission checks)

### 3. Approve Expenses (Admin Only)
- View pending expenses
- Approve or reject expenses
- View approved/rejected expenses
- Edit expenses directly

### 4. Expense Categories (Admin Only)
- Add new categories
- Edit existing categories
- Activate/Deactivate categories
- Delete unused categories

### 5. Reports
- Filter by date, category, user, status
- View summary statistics
- Category-wise totals
- Export to CSV

### 6. Dashboard
- Total Expenses (MTD, YTD)
- Pending/Approved statistics
- Monthly expense line chart
- Category distribution pie chart
- Top 5 highest expenses
- User-wise comparison (Admin only)

## Security Features

- ✅ PDO prepared statements (SQL injection prevention)
- ✅ XSS protection (HTML entity escaping)
- ✅ File upload validation (type and size)
- ✅ Role-based access control
- ✅ Session management
- ✅ Input validation
- ✅ Secure file storage

## File Upload

- Allowed types: PDF, JPG, JPEG, PNG
- Maximum size: 5MB
- Files are stored in `assets/uploads/invoices/`
- Files are renamed with timestamp and unique ID
- Old files are deleted when updating expenses

## Database Tables

### users
- User accounts with roles (admin/employee)

### expense_categories
- Expense categories with status (active/inactive)

### expenses
- Expense records with user, category, amount, description, date, status, and invoice file

## Troubleshooting

### Database Connection Error
- Check MySQL service is running
- Verify database credentials in `includes/db.php`
- Ensure database `agency_crm` exists

### File Upload Error
- Check directory permissions: `chmod 755 assets/uploads/invoices`
- Verify PHP upload settings in `php.ini`
- Check file size limits

### Session Issues
- Ensure `session_start()` is called
- Check PHP session configuration
- Clear browser cookies

### Permission Denied
- Verify user role in database
- Check session variables
- Ensure proper login

## Future Enhancements

- Budgeting (set monthly limits)
- Multi-currency support
- GST splitting
- OCR-based auto filling from invoice images
- Mobile-friendly PWA app
- Email notifications
- Recurring expenses
- Expense approval workflows

## Support

For issues or questions, please check the code comments or contact the development team.

## License

This project is proprietary software for Agency CRM.

## Version

1.0.0 - Initial Release
