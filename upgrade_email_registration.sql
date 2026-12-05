USE alumni_tracking;
ALTER TABLE alumni ADD COLUMN IF NOT EXISTS account_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved';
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
