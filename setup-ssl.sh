#!/bin/bash

# SSL Certificate Setup for Energy Monitor
# This script sets up Let's Encrypt SSL certificate

set -e

# Configuration
DOMAIN="your-domain.com"
EMAIL="your-email@domain.com"

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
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

# Check if domain is set
if [ "$DOMAIN" = "your-domain.com" ]; then
    log_error "Please update the DOMAIN variable in this script with your actual domain"
    exit 1
fi

# Check if email is set
if [ "$EMAIL" = "your-email@domain.com" ]; then
    log_error "Please update the EMAIL variable in this script with your actual email"
    exit 1
fi

log_info "Setting up SSL certificate for $DOMAIN"

# Install certbot
log_info "Installing certbot..."
sudo apt update
sudo apt install -y certbot python3-certbot-nginx

# Stop nginx temporarily
log_info "Stopping nginx temporarily..."
sudo systemctl stop nginx

# Obtain certificate
log_info "Obtaining SSL certificate..."
sudo certbot certonly --standalone -d "$DOMAIN" --email "$EMAIL" --agree-tos --non-interactive

# Update nginx configuration for SSL
log_info "Updating nginx configuration for SSL..."
sudo tee /etc/nginx/sites-available/energy-monitor > /dev/null <<EOF
# Redirect HTTP to HTTPS
server {
    listen 80;
    server_name $DOMAIN;
    return 301 https://\$server_name\$request_uri;
}

# HTTPS server
server {
    listen 443 ssl http2;
    server_name $DOMAIN;
    root /var/www/energy-monitor/public;
    index index.php;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/$DOMAIN/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/$DOMAIN/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512:ECDHE-RSA-AES256-GCM-SHA384:DHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 10m;

    # Security headers
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains; preload" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/javascript application/xml+rss application/json;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        
        # Security
        fastcgi_param HTTPS on;
        fastcgi_param SERVER_PORT 443;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Cache static assets
    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Let's Encrypt challenge
    location /.well-known/acme-challenge/ {
        root /var/www/html;
    }
}
EOF

# Test nginx configuration
log_info "Testing nginx configuration..."
sudo nginx -t

# Start nginx
log_info "Starting nginx..."
sudo systemctl start nginx

# Set up automatic renewal
log_info "Setting up automatic certificate renewal..."
sudo crontab -l 2>/dev/null | { cat; echo "0 12 * * * /usr/bin/certbot renew --quiet --nginx"; } | sudo crontab -

# Test SSL
log_info "Testing SSL certificate..."
if curl -s "https://$DOMAIN/api/health" > /dev/null; then
    log_info "✅ SSL certificate installed successfully!"
    log_info "Your site is now available at: https://$DOMAIN"
else
    log_warn "SSL certificate installed, but site may not be fully accessible yet"
fi

log_info "SSL setup completed!"
log_warn "Don't forget to update your .env file with the HTTPS URL"