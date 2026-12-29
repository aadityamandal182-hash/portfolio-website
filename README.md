# Nepal All-in-One Management System

A starter business-management web application built with PHP, MySQL, HTML, CSS and JavaScript.

## Included modules
- Admin login
- Dashboard with counts, income, expenses and net balance
- Customers
- Employees
- Products / inventory
- Sales
- Expenses
- Search, add, edit and delete records
- NPR currency display
- Responsive professional-blue interface

## Requirements
- PHP 8.0+ (8.1+ recommended)
- MySQL 5.7+ or MariaDB
- XAMPP, WAMP, MAMP, or a PHP/MySQL web host

## Run locally with XAMPP
1. Install and start Apache and MySQL in XAMPP.
2. Extract this folder into `C:\xampp\htdocs\nepal_management_system`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database.sql`.
5. Check database settings in `config.php`. The default XAMPP values are host `127.0.0.1`, database `nepal_management`, user `root`, blank password.
6. Visit `http://localhost/nepal_management_system/`.
7. Sign in using:
   - Email: `admin@example.com`
   - Password: `password`

## Important security setup before real use
- Change the demo admin password immediately. The demo password is intentionally simple.
- Change DB_PASS to a strong database password on hosting.
- Use HTTPS on a public server.
- Add role-based permissions before giving accounts to staff.
- Back up the database regularly.
- Configure secure cookies and production error logging in your hosting environment.
- Do not use this starter as a real banking, payment-processing, medical-record, or other regulated system without a security review and the required compliance work.

## Notes
This is a functional starter, not a finished enterprise ERP. Sales and expenses are simple records; it does not yet generate tax-compliant VAT/PAN invoices, manage stock movements, process payments, or provide multi-user roles. Those should be added and tested to match your business and Nepal's current legal/accounting requirements.
