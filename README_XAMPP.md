# Secured Allowance Monitoring System – XAMPP Installation and Testing

## Installation

1. Install XAMPP with Apache, MySQL, and PHP. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the `secured_allowance` folder to `C:\xampp\htdocs\secured_allowance`.
3. Open `http://localhost/phpmyadmin` and import `database.sql`, or create a database named `secured_allowance` with the SQL shown in that file.
4. Open `backend/db_connect.php`. The supplied project keeps MySQL port **3307**. If your XAMPP MySQL is on the normal **3306**, change `$port = (int)(getenv('DB_PORT') ?: 3307);` to `3306`, or set `DB_PORT=3306` in the Apache/PHP environment.
5. Browse to `http://localhost/secured_allowance/frontend/register.php`.
6. The application automatically creates the security tables, adds the `age` and `birthdate` user fields, and seeds the administrator accounts on first request. No existing allowance/transaction tables are deleted.
7. Configure Gmail SMTP using the instructions below before testing registration, login OTP, password reset, or security alerts.

## Gmail: direct OTP delivery

The app now sends OTPs directly through Gmail SMTP. It does not use Mailpit. Gmail requires an **App Password** for SMTP; never put your normal Gmail password in the application.

1. Sign in to the Google account `isntdar@gmail.com` and enable **2-Step Verification** at `https://myaccount.google.com/security`.
2. Open `https://myaccount.google.com/apppasswords`, create an App Password named `AMS`, and copy the generated 16-character password.
3. Open `backend/config_local.php` and replace `PASTE_YOUR_NEW_GMAIL_APP_PASSWORD_HERE` with the new 16-character App Password, without spaces. The file already contains:
   ```text
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_ENCRYPTION=tls
   MAIL_USERNAME=isntdar@gmail.com
   MAIL_PASSWORD=your-16-character-gmail-app-password
   MAIL_FROM=isntdar@gmail.com
   MAIL_FROM_NAME=AMS Security
   ```
4. Keep `config_local.php` private and never publish or commit it with a real password.
5. Restart Apache after saving the file.
6. Open `http://localhost/secured_allowance/frontend/register.php` and register with `isntdar@gmail.com`.
7. After completing the three registration steps, the account is activated immediately and you are redirected to the login page.
8. Log in using the new credentials. A login OTP will still be sent directly to the same Gmail inbox for secure sign-in.
9. If no message arrives, check the Gmail Spam folder, confirm the App Password is correct, and use **Resend OTP** after the cooldown.

## Registration flow

Registration is a three-step form:

1. **Personal Info:** full name, age, and birthdate. The server checks that the age matches the birthdate and only accepts ages 13–120.
2. **Account Details:** username, email, password, and password confirmation.
3. **Authentication Questions:** three different recovery questions, privacy consent, and CAPTCHA.

The form is only a guided UI; all required values are validated again by `backend/register_action.php`.

The PHP mailer uses native sockets with Gmail STARTTLS and requires no Composer package. The optional `MAIL_LOG_ENABLED=1` setting writes full email bodies (including OTPs and reset links) to `backend/logs/mail.log`; it is off by default and should never be enabled on a public/production server.

## Step-by-step security testing

1. **Registration and login OTP:** complete all three registration steps. Confirm the account redirects to login immediately, then confirm that a fresh OTP is still required after entering the correct credentials.
2. **CAPTCHA:** use the visual CAPTCHA on login or registration. Click **Refresh** to receive a new challenge, then enter a wrong six-character CAPTCHA and confirm the request is rejected and the event appears in Security monitor.
3. **Authentication questions:** in registration, select a question. Confirm that the same question is disabled in the other selectors; the backend also rejects duplicates if client-side controls are bypassed.
4. **Login OTP:** enter the correct credentials and CAPTCHA. Copy the login OTP from the Gmail inbox, submit it once, then try the same code again; the second attempt must fail.
5. **Account lockout:** enter an incorrect password three times. Confirm the account is locked for 15 seconds; after three more failures it is locked for 30 seconds, and after three further failures for 60 seconds and a security alert is written to `mail.log`.
6. **Security alerts:** review the lockout alert and password-change alert in the Gmail inbox.
7. **Forgot password:** use Forgot password, open the reset email in Gmail, follow its link, set a strong password, and confirm the token cannot be reused.
8. **Change password:** while logged in, open Change password. Test a wrong current password, then a valid change. Confirm a password-change alert is recorded.
9. **Read-only monitoring:** open Security monitor. Confirm events are visible and there are no edit/delete controls. Confirm the page fetches `admin_security_data.php` every 60 seconds. Run the CLI-only monitor from the application folder: `php scripts/monitor.php`. The `scripts/.htaccess` file blocks browser access.
10. **CSRF:** submit a POST form after removing/changing its hidden `csrf` value. It must be rejected.
11. **Input protection:** enter HTML such as `<script>alert(1)</script>` in a description/name. It must display as text, not execute.
12. **Session protection:** log out, press Back, and open a protected page. It must redirect to login.
13. **Original features:** after login OTP, add an allowance, add an expense, set a monthly budget, and confirm Dashboard and History still work.

## Implemented protections (13)

1. Prepared statements; 2. password hashing with `password_hash`; 3. server-side validation; 4. output escaping against XSS; 5. CSRF tokens; 6. secure HttpOnly/SameSite session cookies; 7. session ID regeneration after OTP login; 8. CAPTCHA; 9. OTP hashing, expiry, attempt limit, and single use; 10. password reset tokens are hashed, time-limited, and single use; 11. account lockout and failed-attempt logging; 12. security alert email/logging; 13. authorization checks plus an audit trail and read-only dashboard.

## Notes

The original dashboard, transaction, history, and budget workflows remain in place. This upgrade adds security tables and pages; it does not delete existing records. For production, replace the local mail-log fallback with authenticated SMTP, move logs outside the web root, use HTTPS, and keep database credentials in environment variables.

## Updated Final Project fixed settings

This version uses the replacement values from Handout section 2.3: username length 6–20 characters; password minimum 8 characters; full-name field maximum 50 characters; Forgot Password becomes visible after 2 failed log-ins; tier 1 locks after the 3rd failure for 15 seconds, tier 2 after the next 3 failures for 30 seconds, and tier 3 after the next 3 failures for 60 seconds; OTP expires in 5 minutes; idle session timeout is 15 minutes; and the IP is blocked for repeated failures reaching 10 attempts within 10 minutes. Registration requires exactly 3 different questions from the seeded question bank, with hashed answers. The user must answer those questions before a reset link is issued.

The seed table is intentionally not included. The database bootstrap seeds the same question bank for every installation.

## Admin security monitoring

The project now supports an `admin` role and an admin-only, read-only security dashboard at `frontend/admin_security.php`. It shows successful/failed log-ins, active locks and IP blocks, OTPs sent/failed, alert emails, the 24-hour failure chart, top IPs, script flags, and the latest 50 filtered events. The JSON endpoint is admin-protected and the dashboard polls it every 60 seconds.

The supplied administrator account is pre-created for this project:

| Username | Email | Password | Role |
|---|---|---|---|
| `isntdar` | `isntdar@gmail.com` | `@May312005` | `admin` |

This is the only seeded administrator account. The old `Darwin@gmail.com` administrator is removed by the database bootstrap. The account is email-verified and the normal OTP step still runs at login. Change the password after the first successful login. If you prefer to promote a different account, use:

```sql
USE secured_allowance;
UPDATE users SET role = 'admin' WHERE email = 'your-verified-email@example.com';
```

Log in again with that account and complete the OTP. Admin accounts are routed automatically to the security monitor. Non-admin users who manually open the admin page are redirected to the normal dashboard.


## GitHub Submission

Local configuration files and sensitive email logs are excluded from version control.