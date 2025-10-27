# School Fees App (weekly daily-grid prototype)

This is a minimal PHP/MySQL prototype that demonstrates an admin login, dashboard, and a weekly daily grid where feeding fee, bus fee and attendance can be recorded with radio buttons for each student and day.

Quick setup (XAMPP on Windows):

1. Copy the `school_fees_app` folder into your XAMPP `htdocs` (already under `myproject` in this workspace).
2. Create the database and tables:

   - Open phpMyAdmin or mysql client and run the SQL in `db.sql`.

3. Edit `config.php` if your MySQL credentials are different (DB_HOST, DB_USER, DB_PASS).

4. Create some classes and students (via phpMyAdmin or SQL). Example SQL:

```sql
USE school_fees_app;
INSERT INTO classes (name) VALUES ('Form 1A');
INSERT INTO students (full_name, class_id, gender) VALUES ('Alice Smith', 1, 'F');
INSERT INTO students (full_name, class_id, gender) VALUES ('Bob Jones', 1, 'M');
```

5. Open the app in your browser:

   

6. Login with default admin credentials:

   username: admin
   password: admin123

Important notes:
- Change the default admin password after first login.
- This is a prototype. For production, harden sessions, input validation, CSRF protection, and secure credentials.
