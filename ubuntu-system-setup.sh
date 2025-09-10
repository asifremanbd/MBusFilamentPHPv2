#!/bin/bash

# Ubuntu System Setup for Energy Monitor Production
# Run this script on your Ubuntu server as a user with sudo privileges

set -e

# Configuration
PHP_VERSION="8.1"
NODE_VERSION="18"
MYSQL_ROOT_PASSWORD="your_mysql_root_password"
APP_USER="energy-monitor"

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

log_step() {
    echo -e "${BLUE}[STEP]${NC} $1"
}

# Check Ubuntu version
log_step "Checking Ubuntu version..."
UBUNTU_VERSION=$(lsb_release -rs)
log_info "Ubuntu version: $UBUNTU_VERSION"

if [[ $(echo "$UBUNTU_VERSION >= 20.04" | bc -l) -eq 0 ]]; then
    log_error "Ubuntu 20.04 or higher is required"
    exit 1
fi

# Update system
log_step "Updating system packages..."
sudo apt update && sudo apt upgrade -y

# Install essential packages
log_step "Installing essential packages..."
sudo apt install -y \
    curl \
    wget \
    git \
    unzip \
    software-properties-common \
    apt-transport-https \
    ca-certificates \
    gnupg \
    lsb-release \
    ufw \
    fail2ban \
    htop \
    tree \
    vim \
    supervisor

# Install PHP and extensions
log_step "Installing PHP $PHP_VERSION and extensions..."
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y \
    php${PHP_VERSION} \
    php${PHP_VERSION}-fpm \
    php${PHP_VERSION}-mysql \
    php${PHP_VERSION}-redis \
    php${PHP_VERSION}-xml \
    php${PHP_VERSION}-curl \
    php${PHP_VERSION}-mbstring \
    php${PHP_VERSION}-zip \
    php${PHP_VERSION}-gd \
    php${PHP_VERSION}-intl \
    php${PHP_VERSION}-bcmath \
    php${PHP_VERSION}-soap \
    php${PHP_VERSION}-cli \
    php${PHP_VERSION}-common

# Install Composer
log_step "Installing Composer..."
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer

# Install Node.js and npm
log_step "Installing Node.js $NODE_VERSION..."
curl -fsSL https://deb.nodesource.com/setup_${NODE_VERSION}.x | sudo -E bash -
sudo apt install -y nodejs

# Install MySQL
log_step "Installing MySQL Server..."
sudo debconf-set-selections <<< "mysql-server mysql-server/root_password password $MYSQL_ROOT_PASSWORD"
sudo debconf-set-selections <<< "mysql-server mysql-server/root_password_again password $MYSQL_ROOT_PASSWORD"
sudo apt install -y mysql-server

# Secure MySQL installation
log_step "Securing MySQL installation..."
sudo mysql -u root -p"$MYSQL_ROOT_PASSWORD" <<EOF
DELETE FROM mysql.user WHERE User='';
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');
DROP DATABASE IF EXISTS test;
DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';
FLUSH PRIVILEGES;
EOF

# Install Redis
log_step "Installing Redis..."
sudo apt install -y redis-server
sudo systemctl enable redis-server

# Install Nginx
log_step "Installing Nginx..."
sudo apt install -y nginx
sudo systemctl enable nginx

# Install Python and pip
log_step "Installing Python 3 and pip..."
sudo apt install -y python3 python3-pip python3-venv python3-dev

# Create application user
log_step "Creating application user..."
if ! id "$APP_USER" &>/dev/null; then
    sudo useradd -m -s /bin/bash "$APP_USER"
    sudo usermod -aG www-data "$APP_USER"
    log_info "Created user: $APP_USER"
else
    log_info "User $APP_USER already exists"
fi

# Create application directories
log_step "Creating application directories..."
sudo mkdir -p /var/www/energy-monitor
sudo mkdir -p /opt/energy-monitor-service
sudo mkdir -p /var/log/energy-monitor
sudo mkdir -p /var/backups/energy-monitor

# Set ownership
sudo chown -R $APP_USER:www-data /var/www/energy-monitor
sudo chown -R $APP_USER:$APP_USER /opt/energy-monitor-service
sudo chown -R $APP_USER:$APP_USER /var/log/energy-monitor

# Configure PHP-FPM
log_step "Configuring PHP-FPM..."
sudo tee /etc/php/${PHP_VERSION}/fpm/pool.d/energy-monitor.conf > /dev/null <<EOF
[energy-monitor]
user = $APP_USER
group = www-data
listen = /run/php/php${PHP_VERSION}-fpm-energy-monitor.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.process_idle_timeout = 10s
pm.max_requests = 500
php_admin_value[error_log] = /var/log/energy-monitor/php-fpm.log
php_admin_flag[log_errors] = on
php_value[session.save_handler] = files
php_value[session.save_path] = /var/lib/php/sessions
EOF

# Configure firewall
log_step "Configuring firewall..."
sudo ufw --force enable
sudo ufw allow ssh
sudo ufw allow 'Nginx Full'
sudo ufw allow 3306  # MySQL (restrict this in production)

# Configure fail2ban
log_step "Configuring fail2ban..."
sudo tee /etc/fail2ban/jail.local > /dev/null <<EOF
[DEFAULT]
bantime = 3600
findtime = 600
maxretry = 3

[sshd]
enabled = true
port = ssh
logpath = /var/log/auth.log
maxretry = 3

[nginx-http-auth]
enabled = true
filter = nginx-http-auth
logpath = /var/log/nginx/error.log
maxretry = 3

[nginx-limit-req]
enabled = true
filter = nginx-limit-req
logpath = /var/log/nginx/error.log
maxretry = 3
EOF

sudo systemctl enable fail2ban
sudo systemctl restart fail2ban

# Optimize MySQL for production
log_step "Optimizing MySQL configuration..."
sudo tee -a /etc/mysql/mysql.conf.d/mysqld.cnf > /dev/null <<EOF

# Energy Monitor Production Optimizations
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
query_cache_size = 64M
query_cache_type = 1
max_connections = 200
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow.log
long_query_time = 2
EOF

# Configure Redis
log_step "Configuring Redis..."
sudo sed -i 's/# maxmemory <bytes>/maxmemory 256mb/' /etc/redis/redis.conf
sudo sed -i 's/# maxmemory-policy noeviction/maxmemory-policy allkeys-lru/' /etc/redis/redis.conf

# Set up log rotation
log_step "Setting up log rotation..."
sudo tee /etc/logrotate.d/energy-monitor > /dev/null <<EOF
/var/log/energy-monitor/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 0644 $APP_USER $APP_USER
    postrotate
        systemctl reload php${PHP_VERSION}-fpm
    endscript
}
EOF

# Create systemd service for monitoring
log_step "Creating monitoring service..."
sudo tee /etc/systemd/system/energy-monitor-health.service > /dev/null <<EOF
[Unit]
Description=Energy Monitor Health Check
After=network.target

[Service]
Type=oneshot
User=$APP_USER
ExecStart=/var/www/energy-monitor/monitor-production.sh
EOF

sudo tee /etc/systemd/system/energy-monitor-health.timer > /dev/null <<EOF
[Unit]
Description=Run Energy Monitor Health Check every 5 minutes
Requires=energy-monitor-health.service

[Timer]
OnCalendar=*:0/5
Persistent=true

[Install]
WantedBy=timers.target
EOF

# Restart services
log_step "Restarting services..."
sudo systemctl restart php${PHP_VERSION}-fpm
sudo systemctl restart nginx
sudo systemctl restart mysql
sudo systemctl restart redis-server

# Enable timer
sudo systemctl enable energy-monitor-health.timer

log_info "✅ Ubuntu system setup completed successfully!"
log_warn "Next steps:"
log_warn "1. Update MySQL root password in the deployment script"
log_warn "2. Run the deployment script: ./deploy-production.sh --initial"
log_warn "3. Configure your domain and SSL certificate"
log_warn "4. Update firewall rules for production (remove MySQL port 3306 access)"

echo ""
log_info "System Information:"
echo "PHP Version: $(php --version | head -n1)"
echo "Composer Version: $(composer --version)"
echo "Node.js Version: $(node --version)"
echo "NPM Version: $(npm --version)"
echo "MySQL Version: $(mysql --version)"
echo "Nginx Version: $(nginx -v 2>&1)"
echo "Redis Version: $(redis-server --version)"