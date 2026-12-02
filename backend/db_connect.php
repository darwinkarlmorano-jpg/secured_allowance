<?php
$host = getenv('DB_HOST') ?: 'localhost'; $username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: ''; $database = getenv('DB_NAME') ?: 'secured_allowance';
$port = (int)(getenv('DB_PORT') ?: 3307); mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($host, $username, $password, $database, $port);
if ($conn->connect_error) die('Database connection failed. Check MySQL, database name, and DB_PORT (3307 by default).');
$conn->set_charset('utf8mb4');
$schema = [
"CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(50) NOT NULL, email VARCHAR(255) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role ENUM('user','admin') NOT NULL DEFAULT 'user', email_verified TINYINT(1) NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS account_security (email VARCHAR(255) PRIMARY KEY, failed_attempts INT NOT NULL DEFAULT 0, last_failed_at DATETIME NULL, locked_until DATETIME NULL, last_login_at DATETIME NULL, last_login_ip VARCHAR(45) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS otp_codes (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(255) NOT NULL, purpose VARCHAR(30) NOT NULL, code_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, attempts INT NOT NULL DEFAULT 0, used_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX otp_lookup(email,purpose,used_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS password_resets (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX reset_lookup(user_id,used_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS security_events (id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, email VARCHAR(255) NULL, event_type VARCHAR(60) NOT NULL, ip_address VARCHAR(45) NULL, user_agent VARCHAR(255) NULL, details VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX event_time(created_at), INDEX event_email(email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS budgets (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, month_year CHAR(7) NOT NULL, amount DECIMAL(12,2) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY unique_user_month (user_id, month_year)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS transactions (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, type ENUM('allowance','expense') NOT NULL, amount DECIMAL(12,2) NOT NULL, category VARCHAR(100) NOT NULL, description VARCHAR(255) NULL, transaction_date DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX user_date (user_id, transaction_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS ip_security (ip_address VARCHAR(45) PRIMARY KEY, failed_attempts INT NOT NULL DEFAULT 0, window_started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, blocked_until DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS security_questions (id INT AUTO_INCREMENT PRIMARY KEY, question_text VARCHAR(255) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS user_security_questions (user_id INT NOT NULL, question_id INT NOT NULL, answer_hash VARCHAR(255) NOT NULL, PRIMARY KEY(user_id, question_id), UNIQUE KEY one_question_per_user(user_id, question_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS security_flags (id BIGINT AUTO_INCREMENT PRIMARY KEY, pattern VARCHAR(50) NOT NULL, target VARCHAR(255) NOT NULL, severity ENUM('LOW','MED','HIGH') NOT NULL DEFAULT 'MED', details VARCHAR(255) NOT NULL, flag_date DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY daily_flag(pattern,target,flag_date), INDEX flag_time(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS password_history (id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX password_history_user(user_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
 ]; foreach ($schema as $sql) $conn->query($sql);
$conn->query("ALTER TABLE users MODIFY COLUMN full_name VARCHAR(50) NOT NULL");
$conn->query("ALTER TABLE users ADD COLUMN username VARCHAR(20) NULL UNIQUE AFTER full_name");
$conn->query("ALTER TABLE users ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password");
$conn->query("ALTER TABLE users ADD COLUMN privacy_consent_at DATETIME NULL");
$adminHash = '$2b$12$Hz9Yb99BFX8tnGENF4lGzO5BEoiPXuZNeYasG.iSqrMAkOaIzpXOS';
$adminSeed = $conn->prepare("INSERT INTO users (full_name,username,email,password,role,email_verified,is_active) VALUES ('Darwin Admin','Darwin0808','Darwin@gmail.com',?,'admin',1,1) ON DUPLICATE KEY UPDATE full_name='Darwin Admin',password=VALUES(password),role='admin',email_verified=1,is_active=1");
$adminSeed->bind_param('s', $adminHash); $adminSeed->execute();

$questions = [
    'What was the name of your first pet?',
    'Who was your best friend in elementary school?',
    'Who was your favorite teacher in high school?',
    'What is your mother’s maiden first name?',
    'What street did you live on in Grade 1?',
    'What was the first song you learned by heart?',
    'What was the name of your elementary school?',
    'What dish did you cook for the first time?'
];
foreach ($questions as $question) { $q = $conn->prepare("INSERT IGNORE INTO security_questions(question_text) VALUES(?)"); $q->bind_param('s', $question); $q->execute(); }
?>
