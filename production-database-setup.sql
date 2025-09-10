-- Production Database Setup for Energy Monitor
-- Run this script on your production MySQL server

-- Create production database
CREATE DATABASE IF NOT EXISTS energy_monitor_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Create dedicated user for the application
CREATE USER IF NOT EXISTS 'energy_monitor_user'@'localhost' IDENTIFIED BY 'your_secure_password_here';

-- Grant necessary privileges
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON energy_monitor_prod.* TO 'energy_monitor_user'@'localhost';

-- Grant additional privileges for migrations
GRANT CREATE TEMPORARY TABLES, LOCK TABLES ON energy_monitor_prod.* TO 'energy_monitor_user'@'localhost';

-- Flush privileges
FLUSH PRIVILEGES;

-- Optimize MySQL for production
SET GLOBAL innodb_buffer_pool_size = 1073741824; -- 1GB, adjust based on your server RAM
SET GLOBAL innodb_log_file_size = 268435456; -- 256MB
SET GLOBAL innodb_flush_log_at_trx_commit = 2; -- Better performance, slight risk
SET GLOBAL query_cache_size = 67108864; -- 64MB
SET GLOBAL query_cache_type = 1;

-- Show current configuration
SHOW VARIABLES LIKE 'innodb_buffer_pool_size';
SHOW VARIABLES LIKE 'innodb_log_file_size';

-- Create indexes for better performance (run after migrations)
-- These will be created by Laravel migrations, but listed here for reference:
-- 
-- CREATE INDEX idx_readings_timestamp ON readings(timestamp);
-- CREATE INDEX idx_readings_device_id ON readings(device_id);
-- CREATE INDEX idx_readings_register_id ON readings(register_id);
-- CREATE INDEX idx_devices_gateway_id ON devices(gateway_id);
-- CREATE INDEX idx_registers_device_id ON registers(device_id);