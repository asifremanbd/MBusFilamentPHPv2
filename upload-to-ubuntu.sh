#!/bin/bash

# Upload Energy Monitor files to Ubuntu server
# Usage: ./upload-to-ubuntu.sh [server-ip] [username]

set -e

# Configuration
SERVER_IP="${1:-your-server-ip}"
USERNAME="${2:-ubuntu}"
REMOTE_DEPLOY_DIR="/tmp/energy-monitor-deploy"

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

# Validate parameters
if [ "$SERVER_IP" = "your-server-ip" ]; then
    log_error "Please provide server IP address"
    echo "Usage: $0 <server-ip> [username]"
    exit 1
fi

log_info "Uploading Energy Monitor to Ubuntu server: $SERVER_IP"

# Create deployment package
log_info "Creating deployment package..."
rm -rf /tmp/energy-monitor-package
mkdir -p /tmp/energy-monitor-package

# Copy application files
cp -r energy-monitor /tmp/energy-monitor-package/
cp -r python-modbus-service /tmp/energy-monitor-package/
cp *.sh /tmp/energy-monitor-package/
cp *.sql /tmp/energy-monitor-package/
cp .env /tmp/energy-monitor-package/ 2>/dev/null || true

# Create archive
cd /tmp/energy-monitor-package
tar -czf energy-monitor-deploy.tar.gz *
cd - > /dev/null

log_info "Package created: /tmp/energy-monitor-package/energy-monitor-deploy.tar.gz"

# Upload to server
log_info "Uploading to server..."
scp /tmp/energy-monitor-package/energy-monitor-deploy.tar.gz $USERNAME@$SERVER_IP:/tmp/

# Extract on server and run setup
log_info "Extracting and preparing on server..."
ssh $USERNAME@$SERVER_IP << 'EOF'
cd /tmp
rm -rf energy-monitor-deploy
mkdir -p energy-monitor-deploy
cd energy-monitor-deploy
tar -xzf ../energy-monitor-deploy.tar.gz

# Make scripts executable
chmod +x *.sh

echo "Files uploaded and extracted to /tmp/energy-monitor-deploy"
echo ""
echo "Next steps:"
echo "1. Run system setup: sudo ./ubuntu-system-setup.sh"
echo "2. Run deployment: sudo ./deploy-production.sh --initial"
echo "3. Configure SSL: sudo ./setup-ssl.sh"
EOF

log_info "✅ Upload completed successfully!"
log_warn "SSH into your server and run the deployment scripts:"
log_warn "ssh $USERNAME@$SERVER_IP"
log_warn "cd /tmp/energy-monitor-deploy"
log_warn "sudo ./ubuntu-system-setup.sh"

# Cleanup
rm -rf /tmp/energy-monitor-package