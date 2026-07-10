-- Reset default admin password for FoodHub Admin
-- Run in phpMyAdmin (database: foodhub)

UPDATE admin_users
SET password = 'admin@123',
    is_active = 1
WHERE email = 'admin@foodhub.com';

SELECT admin_id, email, is_active FROM admin_users WHERE email = 'admin@foodhub.com';

