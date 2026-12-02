
# Secured Allowance Monitoring System
### XAMPP Installation, Configuration, and Security Testing Guide

## 1. Project Overview

The Secured Allowance Monitoring System is a PHP and MySQL web application designed to help users manage their allowance, expenses, budgets, and transaction history.

The system also implements authentication and security features such as email OTP verification, CAPTCHA, account lockout, password recovery, session protection, and administrator-only security monitoring.

### Technologies Used

- PHP
- MySQL
- HTML
- CSS
- JavaScript
- XAMPP
- Apache
- phpMyAdmin
- Git and GitHub

---

## 2. Installation Requirements

Install the following software:

- XAMPP with Apache, MySQL, and PHP
- A modern web browser
- Git (for development and version control)

### Installation Steps

1. Install and open XAMPP.
2. Start Apache and MySQL using the XAMPP Control Panel.
3. Copy the project folder named `secured_allowance` into:

   `C:\xampp\htdocs\secured_allowance`

4. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

5. Create a database named:

   `secured_allowance`

6. Import the project's `database.sql` file.
7. Open the database configuration file:

   `backend/db_connect.php`

8. Confirm that the MySQL port is set to `3307`:

   ```php
   $port = (int)(getenv('DB_PORT') ?: 3307);
   ```

   If your local MySQL server uses a different port, configure the correct port through your local environment.

9. Open the registration page:

   `http://localhost/secured_allowance/frontend/register.php`

10. Configure Gmail SMTP before testing email verification, login OTP, password reset, and security alert notifications.

**Important:** The project is configured to use MySQL port `3307`. Do not change it to `3306` unless your local MySQL server actually uses that port.

---

## 3. Gmail SMTP Configuration

The system uses Gmail SMTP to deliver OTP verification codes, password reset links, and security notifications.

### Configuration Steps

1. Sign in to the Gmail account configured for the application.
2. Enable Google 2-Step Verification.
3. Generate a Google App Password.
4. Open the local configuration file:

   `backend/config_local.php`

5. Configure the following settings using your own Gmail account and App Password:

   ```text
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_ENCRYPTION=tls
   MAIL_USERNAME=your-gmail-address
   MAIL_PASSWORD=your-gmail-app-password
   MAIL_FROM=your-gmail-address
   MAIL_FROM_NAME=AMS Security
   ```

6. Save the configuration file.
7. Restart Apache.
8. Test registration and login OTP delivery.

### Security Reminders

- Never use your normal Gmail password for SMTP.
- Use a Google App Password.
- Never upload `config_local.php` to GitHub.
- Never include passwords, OTPs, reset tokens, or encryption keys in documentation.
- Do not enable email-body logging on a public or production server.

The optional `MAIL_LOG_ENABLED=1` setting may write email contents to a local log file. Keep it disabled unless required for controlled local debugging.

---

## 4. Registration Process

The registration form uses three steps.

### Step 1: Personal Information

The user provides:

- Full name
- Age
- Birthdate

The server validates the submitted information and checks whether the age matches the birthdate.

The accepted age range is 13–120.

### Step 2: Account Details

The user provides:

- Username
- Email address
- Password
- Password confirmation

The system validates the username, email address, and password requirements.

### Step 3: Authentication Questions

The user must:

- Select exactly three different authentication questions.
- Provide answers to the selected questions.
- Accept the privacy consent.
- Complete the CAPTCHA challenge.

All important registration values are validated again by the backend. Client-side validation is not treated as a replacement for server-side validation.

---

## 5. Authentication and Account Security

The system includes the following authentication features:

### Email Verification

Users must complete the required email verification process before normal login access is granted.

### Login OTP

After submitting valid login credentials and CAPTCHA, the user must enter the OTP delivered through the configured email account.

The OTP is subject to expiration, attempt limits, and single-use validation.

### Account Lockout

Repeated incorrect login attempts trigger progressive account lockout.

The configured lockout tiers are:

- Tier 1: 15 seconds
- Tier 2: 30 seconds
- Tier 3: 60 seconds

The system also records failed login activity.

### Forgot Password

The password recovery process requires the user to complete the configured authentication-question verification before a password reset link is issued.

Reset tokens are hashed, time-limited, and single-use.

### Change Password

Logged-in users can change their passwords after providing the correct current password and satisfying the password requirements.

The system also checks password history to prevent recent password reuse.

---

## 6. Implemented Security Protections

The project includes the following security protection areas:

1. Prepared SQL statements to reduce SQL injection risks.
2. Password hashing using PHP password hashing functions.
3. Server-side input validation.
4. Output escaping to reduce Cross-Site Scripting (XSS) risks.
5. CSRF token validation for protected requests.
6. Secure, HttpOnly, and SameSite session cookie settings.
7. Session ID regeneration after successful OTP authentication.
8. CAPTCHA validation.
9. OTP hashing, expiration, attempt limits, and single-use enforcement.
10. Hashed password reset tokens with expiration and single-use enforcement.
11. Account lockout and failed login tracking.
12. Security alert notifications and event logging.
13. Role-based authorization, audit logging, and a read-only administrator security dashboard.

These protections should be tested against the actual application code before being considered fully verified.

---

## 7. Security Testing Procedures

Perform these tests using local test accounts.

### Test 1: Registration

1. Open the registration page.
2. Complete all three registration steps.
3. Submit valid information.
4. Confirm that invalid or missing information is rejected.

### Test 2: CAPTCHA

1. Open the registration or login page.
2. Refresh the CAPTCHA challenge.
3. Enter an incorrect CAPTCHA value.
4. Confirm that the request is rejected.

### Test 3: Authentication Questions

1. Select three different questions.
2. Attempt to select the same question more than once.
3. Confirm that duplicate selections are prevented.
4. Confirm that the backend rejects duplicate questions if client-side restrictions are bypassed.

### Test 4: Login OTP

1. Enter valid login credentials.
2. Complete the CAPTCHA.
3. Retrieve the OTP from the configured email inbox.
4. Enter the OTP.
5. Try submitting the same OTP again.
6. Confirm that a previously used OTP cannot be reused.

### Test 5: Account Lockout

1. Enter an incorrect password repeatedly.
2. Confirm that the configured progressive lockout is applied.
3. Check whether the failed attempts are recorded.
4. Confirm that the appropriate security alert is generated.

### Test 6: Forgot Password

1. Open the Forgot Password page.
2. Enter the registered account information.
3. Complete authentication-question verification.
4. Retrieve the reset link from the configured email inbox.
5. Set a new valid password.
6. Confirm that the reset token cannot be reused.

### Test 7: Change Password

1. Log in to a test account.
2. Open the Change Password page.
3. Enter an incorrect current password.
4. Confirm that the change is rejected.
5. Enter the correct current password and a valid new password.
6. Confirm that the password-change event is recorded.

### Test 8: Security Monitoring

1. Log in using an authorized administrator account.
2. Open `frontend/admin_security.php`.
3. Review the security events and monitoring information.
4. Confirm that normal users cannot access the administrator dashboard.
5. Confirm that the dashboard does not provide event edit or delete controls.
6. Verify that the dashboard requests updated monitoring data every 60 seconds.

### Test 9: CSRF Protection

1. Open a protected form.
2. Submit a request with a missing or invalid CSRF token.
3. Confirm that the server rejects the request.

### Test 10: XSS Protection

1. Enter test HTML or JavaScript into a text field.
2. Submit the form.
3. Open the resulting page.
4. Confirm that the submitted content is displayed safely as text rather than executed.

### Test 11: Session Protection

1. Log in successfully.
2. Log out.
3. Press the browser Back button.
4. Attempt to access a protected page.
5. Confirm that the user must authenticate again.

### Test 12: Allowance and Expense Features

1. Log in to a normal user account.
2. Add an allowance record.
3. Add an expense record.
4. Set a monthly budget.
5. Review the Dashboard and History pages.
6. Confirm that the records are displayed correctly.

### Test 13: Monitoring Script

Run the monitoring script from the project directory using the command:

```bash
php scripts/monitor.php
```

The monitoring script is intended for command-line execution. Browser access to the scripts directory is restricted through its access-control configuration.

---

## 8. Administrator Security Monitoring

The project provides an administrator-only, read-only security dashboard at:

`frontend/admin_security.php`

The dashboard is designed to display security information such as:

- Successful and failed login activity
- Active account locks
- Active IP blocks
- OTP activity
- Security alert emails
- Failed login statistics
- Top IP addresses
- Security script flags
- Recent security events

The dashboard uses an administrator-protected JSON endpoint and periodically refreshes its displayed information.

### Administrator Account

Administrator credentials are intentionally not included in this README.

Use the administrator account configured for your local installation. Change any default password before using the system.

### Promoting a Verified Account to Administrator

If administrator access must be assigned to another verified account, an authorized database administrator may run:

```sql
USE secured_allowance;

UPDATE users
SET role = 'admin'
WHERE email = 'your-verified-email@example.com';
```

Replace the example email with the intended verified account.

After changing the role, log in again and complete OTP verification.

Non-administrator users should not be able to access administrator-only monitoring features.

---

## 9. Database Information

The project uses a MySQL database named:

`secured_allowance`

The database includes tables for account information, authentication, security monitoring, allowance records, budgets, and transactions.

Important table names include:

- `users`
- `user_security_questions`
- `account_security`
- `otp_codes`
- `password_resets`
- `security_events`
- `ip_security`
- `security_questions`
- `security_flags`
- `password_history`
- `budgets`
- `transactions`

The project may initialize or update required security-related database structures during application setup.

Always create a database backup before making changes to an existing database.

---

## 10. Fixed Project Settings

The project uses the following configured values:

| Setting | Configured Value |
|---|---|
| Minimum username length | 6 characters |
| Maximum username length | 20 characters |
| Minimum password length | 8 characters |
| Maximum full-name length | 50 characters |
| Forgot Password visibility | After 2 failed logins |
| First lockout tier | 3rd failure – 15 seconds |
| Second lockout tier | Next 3 failures – 30 seconds |
| Third lockout tier | Next 3 failures – 60 seconds |
| OTP expiration | 5 minutes |
| Idle session timeout | 15 minutes |
| IP failure threshold | 10 attempts within 10 minutes |
| Authentication questions | Exactly 3 different questions |

These values should remain consistent with the actual project configuration and the applicable handout requirements.

---

## 11. Privacy and Data Protection

The system processes personal and account-related information, including:

- Full name
- Age and birthdate
- Username
- Email address
- Password credentials
- Authentication-question answers
- IP address and user-agent information
- Allowance records
- Expense records
- Budget records
- Security events

The application uses authentication controls, password hashing, validation, access restrictions, and security logging to protect user information.

Users should be informed about the collection and purpose of their information through the application's privacy consent process.

The project should be handled in accordance with the Philippine Data Privacy Act of 2012 (Republic Act No. 10173).

---

## 12. GitHub Submission and Version Control

The project uses Git and GitHub for source-code version control.

The repository contains the application source code, database setup files, documentation, and project configuration examples.

### Files That Must Remain Private

Do not commit files containing:

- Real Gmail App Passwords
- Database production credentials
- OTP values
- Password reset tokens
- Encryption keys
- Private email logs
- Other sensitive local configuration values

The local configuration file `backend/config_local.php` and sensitive application logs should remain excluded from version control.

A sample configuration file may be provided to explain the required environment settings without exposing real credentials.

### Commit Guidelines

Every commit should represent an actual development improvement, correction, or documentation update.

Use clear commit messages that describe the changes made.

Example:

```bash
git add README_XAMPP.md
git commit -m "Improve README setup and security documentation"
git push origin main
```

Do not create empty or misleading commits.

---

## 13. Troubleshooting

### Apache Does Not Start

- Check whether another application is using Apache's configured ports.
- Review the XAMPP Apache error log.
- Confirm that the Apache configuration is valid.

### MySQL Connection Failed

- Confirm that MySQL is running in XAMPP.
- Check the database name.
- Confirm that the configured MySQL port matches the running server.
- This project uses port `3307` by default.

### OTP Email Is Not Received

- Check the Spam folder.
- Verify the Gmail SMTP username.
- Verify the Gmail App Password.
- Confirm that STARTTLS and port `587` are configured.
- Restart Apache after changing local configuration.

### Database or Table Errors

- Confirm that `database.sql` was imported.
- Check the database connection settings.
- Review the PHP and MySQL error logs.
- Back up existing records before attempting database repairs.

---

## 14. Production Deployment Notes

This project is configured for local development and testing using XAMPP.

Before public deployment:

- Use HTTPS.
- Store credentials in secure environment variables.
- Keep private configuration files outside public access.
- Protect application logs and database backups.
- Disable sensitive email-body logging.
- Review database permissions.
- Verify all security controls.
- Use secure production email configuration.
- Perform functional and security testing.

Do not use the local development configuration as a production deployment setup.

---

## 15. Project Repository

**Project Name:** Secured Allowance Monitoring System

**GitHub Repository:**

https://github.com/darwinkarlmorano-jpg/secured_allowance

**Development Environment:** PHP, MySQL, HTML, CSS, JavaScript, XAMPP, Apache, and phpMyAdmin.

**Database Port:** 3307

---

## End of Documentation
