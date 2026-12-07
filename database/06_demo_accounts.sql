-- 06_demo_accounts.sql
-- One admin and one customer for the demo. Fake names.
-- Run in bookshop-dev only. Shelo/Neo run it in prod at Step 12.
--
-- Do NOT put real passwords in this file. Make each hash on your laptop:
--   php -r "echo password_hash('yourpass', PASSWORD_DEFAULT);"
-- Paste the output in place of the two placeholders below, and share the
-- plain passwords in the GC privately.

INSERT INTO users (full_name, username, email, password_hash, phone, address, role) VALUES
('Demo Admin',    'admin',    'admin@librarium.test',    'PASTE_ADMIN_HASH_HERE',    NULL, NULL, 'admin'),
('Demo Customer', 'customer', 'customer@librarium.test', 'PASTE_CUSTOMER_HASH_HERE', '09171234567', 'Biñan, Laguna', 'customer');
