CREATE DATABASE IF NOT EXISTS alumni_tracking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE alumni_tracking;

CREATE TABLE IF NOT EXISTS admins (
 admin_id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 full_name VARCHAR(150) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alumni (
 alumni_id INT AUTO_INCREMENT PRIMARY KEY,
 alumni_no VARCHAR(40) NOT NULL UNIQUE,
 first_name VARCHAR(100) NOT NULL,
 middle_name VARCHAR(100) DEFAULT NULL,
 last_name VARCHAR(100) NOT NULL,
 suffix VARCHAR(20) DEFAULT NULL,
 email VARCHAR(150) DEFAULT NULL,
 phone VARCHAR(40) DEFAULT NULL,
 program VARCHAR(150) NOT NULL,
 department VARCHAR(120) NOT NULL,
 batch_year YEAR NOT NULL,
 honors VARCHAR(100) DEFAULT NULL,
 current_job VARCHAR(180) DEFAULT NULL,
 employer VARCHAR(180) DEFAULT NULL,
 work_location VARCHAR(180) DEFAULT NULL,
 course_match ENUM('Match','Mismatch','Not Reported') NOT NULL DEFAULT 'Not Reported',
 account_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
 photo VARCHAR(255) DEFAULT NULL,
 bio TEXT DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_batch(batch_year), INDEX idx_department(department), INDEX idx_lastname(last_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS testimonials (
 testimonial_id INT AUTO_INCREMENT PRIMARY KEY,
 alumni_id INT DEFAULT NULL,
 display_name VARCHAR(180) NOT NULL,
 batch_label VARCHAR(100) DEFAULT NULL,
 program VARCHAR(150) DEFAULT NULL,
 position_text VARCHAR(255) DEFAULT NULL,
 message TEXT DEFAULT NULL,
 testimonial_type ENUM('text','video') NOT NULL DEFAULT 'text',
 video_path VARCHAR(255) DEFAULT NULL,
 photo VARCHAR(255) DEFAULT NULL,
 is_approved TINYINT(1) NOT NULL DEFAULT 0,
 is_relevant TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (alumni_id) REFERENCES alumni(alumni_id) ON DELETE SET NULL,
 INDEX idx_approved(is_approved)
) ENGINE=InnoDB;

-- Create your administrator account after importing database.sql:
-- Run create_admin.php once in your browser, then delete that file for security.


-- Social sign-in identities for alumni self-registration.
CREATE TABLE IF NOT EXISTS alumni_social_accounts (
 social_id INT AUTO_INCREMENT PRIMARY KEY,
 alumni_id INT NOT NULL,
 provider ENUM('google','facebook') NOT NULL,
 provider_user_id VARCHAR(191) NOT NULL,
 email VARCHAR(190) DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_provider_user(provider,provider_user_id),
 INDEX idx_social_alumni(alumni_id),
 CONSTRAINT fk_social_alumni FOREIGN KEY (alumni_id) REFERENCES alumni(alumni_id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- Local email/password accounts and email verification.
CREATE TABLE IF NOT EXISTS alumni_accounts (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 alumni_id INT NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) DEFAULT NULL,
 email_verified TINYINT(1) NOT NULL DEFAULT 0,
 verification_token_hash CHAR(64) DEFAULT NULL,
 verification_expires DATETIME DEFAULT NULL,
 auth_provider ENUM('local','google','facebook') NOT NULL DEFAULT 'local',
 provider_user_id VARCHAR(191) DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_provider_identity(auth_provider,provider_user_id),
 CONSTRAINT fk_account_alumni FOREIGN KEY (alumni_id) REFERENCES alumni(alumni_id) ON DELETE CASCADE
) ENGINE=InnoDB;
