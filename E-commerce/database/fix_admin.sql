-- ============================================================
-- ShopEase — Fix Admin Credentials Script
-- Run this in phpMyAdmin if the admin table already exists
-- and you need to reset admin to shopeasesep@gmail.com
-- ============================================================

-- Delete any old admin accounts
DELETE FROM admins WHERE email != 'shopeasesep@gmail.com';

-- Insert or update the correct admin (password: 3june2006shahzeb)
-- The hash below is for '3june2006shahzeb' — generated via PHP password_hash()
-- If this doesn't work, just visit your site once and db.php will auto-fix it
INSERT INTO admins (username, name, email, password, role)
VALUES ('shopeasesep', 'ShopEase Admin', 'shopeasesep@gmail.com',
        '$2y$10$PLACEHOLDER_RUN_SITE_TO_AUTO_GENERATE', 'admin')
ON DUPLICATE KEY UPDATE
    username = 'shopeasesep',
    name     = 'ShopEase Admin';

-- NOTE: The password hash above is a placeholder.
-- THE EASIEST WAY: Just visit your site URL (e.g. http://localhost/E-commerce/admin/login.php)
-- The site will auto-detect and let db.php create/seed the admin with the correct hash.
-- If the admins table was freshly created by db.php, the password 3june2006shahzeb will work immediately.
