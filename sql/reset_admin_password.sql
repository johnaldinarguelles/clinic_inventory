USE nurse_inventory_db;

UPDATE users
SET password = '$2y$10$/BhsfivCj4KwZARw4kvwduUbS7sZyky/2fKBUimymZD1UAB8qojcq',
    role = 'admin',
    is_active = 1
WHERE username = 'admin';

INSERT INTO users (full_name, username, password, role, is_active)
SELECT 'System Administrator', 'admin', '$2y$10$/BhsfivCj4KwZARw4kvwduUbS7sZyky/2fKBUimymZD1UAB8qojcq', 'admin', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');

-- Login: admin / admin123
