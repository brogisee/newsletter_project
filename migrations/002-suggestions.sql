-- Existing installations only. Run once in MySQL Workbench.
USE iscanews;
ALTER TABLE users ADD COLUMN is_moderator BOOLEAN NOT NULL DEFAULT FALSE;
CREATE TABLE suggestions (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 kind ENUM('tema','noticia') NOT NULL,
 title VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 attachment_name VARCHAR(180) NULL,
 attachment_path VARCHAR(100) NULL,
 attachment_mime VARCHAR(100) NULL,
 status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
 moderated_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 moderated_at TIMESTAMP NULL,
 INDEX (status,created_at),
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (moderated_by) REFERENCES users(id)
);
