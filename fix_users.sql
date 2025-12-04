-- Update admin user with correct hash for 'admin123'
UPDATE users 
SET password = '$2y$10$xYp43.qg/O3TXsbw9WsPTOTqpyVxqTTGma83/rGgw5wLrGTICCBxS'
WHERE username = 'admin';

-- Update teller user with correct hash for 'teller123'
UPDATE users 
SET password = '$2y$10$nbQZW9bQGv//CM5t1oWkO.k3qd8EZrEtgiGAz8VGbssvBPw9tfcIC'
WHERE username = 'teller';