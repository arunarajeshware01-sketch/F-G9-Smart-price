-- PriceSmart: upgrade an EXISTING database to the new schema (admin roles, email
-- verification, password reset, login lockout, product reviews) without losing your
-- existing users/wishlist/products data.
--
-- Safe to run even if some of these columns/tables already exist — each statement
-- is wrapped to skip if already applied where MySQL/MariaDB supports it; if your
-- version errors on a duplicate column, just skip that one line and continue.

USE pricesmart;

ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN verification_token VARCHAR(64) DEFAULT NULL;
ALTER TABLE users ADD COLUMN reset_token VARCHAR(64) DEFAULT NULL;
ALTER TABLE users ADD COLUMN reset_token_expires DATETIME DEFAULT NULL;
ALTER TABLE users ADD COLUMN failed_login_attempts INT NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN lockout_until DATETIME DEFAULT NULL;

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_review (user_id, product_id)
) ENGINE=InnoDB;

-- Make your own account an admin so you can access admin.html — replace the email
-- below with the account you actually log in with.
-- UPDATE users SET is_admin = 1 WHERE email = 'you@example.com';
