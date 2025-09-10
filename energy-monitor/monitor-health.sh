#!/bin/bash

# Energy Monitor Health Check Script
# This script monitors the application health and sends alerts if issues are detected

set -e

# Configuration
APP_DIR="/var/www/energy-monitor"
LOG_FILE="/var/log/energy-monitor-health.log"
ALERT_EMAIL="admin@your-domain.com"
MAX_RESPONSE_TIME=5000  # milliseconds
MAX_MEMORY_USAGE=80     # percentage
MAX_DISK_USAGE=85       # percentage

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Logging function
log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

# Check if application is responding
check_app_response() {
    log "Checking application response..."
    
    local url="https://your-domain.com/health"
    local response_time
    local http_code
    
    response_time=$(curl -o /dev/null -s -w "%{time_total}" "$url" || echo "0")
    http_code=$(curl -o /dev/null -s -w "%{http_code}" "$url" || echo "000")
    
    response_time_ms=$(echo "$response_time * 1000" | bc)
    
    if [ "$http_code" != "200" ]; then
        log "${RED}ERROR: Application not responding (HTTP $http_code)${NC}"
        return 1
    fi
    
    if (( $(echo "$response_time_ms > $MAX_RESPONSE_TIME" | bc -l) )); then
        log "${YELLOW}WARNING: Slow response time: ${response_time_ms}ms${NC}"
        return 2
    fi
    
    log "${GREEN}OK: Application responding in ${response_time_ms}ms${NC}"
    return 0
}

# Check database connectivity
check_database() {
    log "Checking database connectivity..."
    
    cd "$APP_DIR"
    
    if php artisan tinker --execute="DB::connection()->getPdo(); echo 'Database OK';" > /dev/null 2>&1; then
        log "${GREEN}OK: Database connection successful${NC}"
        return 0
    else
        log "${RED}ERROR: Database connection failed${NC}"
        return 1
    fi
}

# Check Redis connectivity
check_redis() {
    log "Checking Redis connectivity..."
    
    if redis-cli ping > /dev/null 2>&1; then
        log "${GREEN}OK: Redis connection successful${NC}"
        return 0
    else
        log "${RED}ERROR: Redis connection failed${NC}"
        return 1
    fi
}

# Check queue workers
check_queue_workers() {
    log "Checking queue workers..."
    
    local worker_count
    worker_count=$(systemctl is-active energy-monitor-worker 2>/dev/null | grep -c "active" || echo "0")
    
    if [ "$worker_count" -eq 0 ]; then
        log "${RED}ERROR: No queue workers running${NC}"
        return 1
    else
        log "${GREEN}OK: Queue workers are running${NC}"
        return 0
    fi
}

# Check disk usage
check_disk_usage() {
    log "Checking disk usage..."
    
    local disk_usage
    disk_usage=$(df / | awk 'NR==2 {print $5}' | sed 's/%//')
    
    if [ "$disk_usage" -gt "$MAX_DISK_USAGE" ]; then
        log "${RED}ERROR: High disk usage: ${disk_usage}%${NC}"
        return 1
    elif [ "$disk_usage" -gt 70 ]; then
        log "${YELLOW}WARNING: Moderate disk usage: ${disk_usage}%${NC}"
        return 2
    else
        log "${GREEN}OK: Disk usage: ${disk_usage}%${NC}"
        return 0
    fi
}

# Check memory usage
check_memory_usage() {
    log "Checking memory usage..."
    
    local memory_usage
    memory_usage=$(free | awk 'NR==2{printf "%.0f", $3*100/$2}')
    
    if [ "$memory_usage" -gt "$MAX_MEMORY_USAGE" ]; then
        log "${RED}ERROR: High memory usage: ${memory_usage}%${NC}"
        return 1
    elif [ "$memory_usage" -gt 60 ]; then
        log "${YELLOW}WARNING: Moderate memory usage: ${memory_usage}%${NC}"
        return 2
    else
        log "${GREEN}OK: Memory usage: ${memory_usage}%${NC}"
        return 0
    fi
}

# Check log file sizes
check_log_sizes() {
    log "Checking log file sizes..."
    
    local log_dir="$APP_DIR/storage/logs"
    local large_logs
    
    large_logs=$(find "$log_dir" -name "*.log" -size +100M 2>/dev/null || true)
    
    if [ -n "$large_logs" ]; then
        log "${YELLOW}WARNING: Large log files detected:${NC}"
        echo "$large_logs" | while read -r file; do
            log "  - $file ($(du -h "$file" | cut -f1))"
        done
        return 2
    else
        log "${GREEN}OK: Log file sizes are normal${NC}"
        return 0
    fi
}

# Check SSL certificate expiration
check_ssl_certificate() {
    log "Checking SSL certificate..."
    
    local domain="your-domain.com"
    local expiry_date
    local days_until_expiry
    
    expiry_date=$(echo | openssl s_client -servername "$domain" -connect "$domain:443" 2>/dev/null | openssl x509 -noout -dates | grep notAfter | cut -d= -f2)
    
    if [ -n "$expiry_date" ]; then
        days_until_expiry=$(( ($(date -d "$expiry_date" +%s) - $(date +%s)) / 86400 ))
        
        if [ "$days_until_expiry" -lt 7 ]; then
            log "${RED}ERROR: SSL certificate expires in $days_until_expiry days${NC}"
            return 1
        elif [ "$days_until_expiry" -lt 30 ]; then
            log "${YELLOW}WARNING: SSL certificate expires in $days_until_expiry days${NC}"
            return 2
        else
            log "${GREEN}OK: SSL certificate valid for $days_until_expiry days${NC}"
            return 0
        fi
    else
        log "${RED}ERROR: Could not check SSL certificate${NC}"
        return 1
    fi
}

# Send alert email
send_alert() {
    local subject="$1"
    local message="$2"
    
    if command -v mail >/dev/null 2>&1; then
        echo "$message" | mail -s "$subject" "$ALERT_EMAIL"
        log "Alert email sent to $ALERT_EMAIL"
    else
        log "WARNING: mail command not available, cannot send alert"
    fi
}

# Main health check function
run_health_check() {
    log "Starting health check..."
    
    local errors=0
    local warnings=0
    local error_messages=""
    local warning_messages=""
    
    # Run all checks
    if ! check_app_response; then
        case $? in
            1) errors=$((errors + 1)); error_messages+="Application not responding\n" ;;
            2) warnings=$((warnings + 1)); warning_messages+="Slow application response\n" ;;
        esac
    fi
    
    if ! check_database; then
        errors=$((errors + 1))
        error_messages+="Database connection failed\n"
    fi
    
    if ! check_redis; then
        errors=$((errors + 1))
        error_messages+="Redis connection failed\n"
    fi
    
    if ! check_queue_workers; then
        errors=$((errors + 1))
        error_messages+="Queue workers not running\n"
    fi
    
    if ! check_disk_usage; then
        case $? in
            1) errors=$((errors + 1)); error_messages+="High disk usage\n" ;;
            2) warnings=$((warnings + 1)); warning_messages+="Moderate disk usage\n" ;;
        esac
    fi
    
    if ! check_memory_usage; then
        case $? in
            1) errors=$((errors + 1)); error_messages+="High memory usage\n" ;;
            2) warnings=$((warnings + 1)); warning_messages+="Moderate memory usage\n" ;;
        esac
    fi
    
    if ! check_log_sizes; then
        case $? in
            2) warnings=$((warnings + 1)); warning_messages+="Large log files detected\n" ;;
        esac
    fi
    
    if ! check_ssl_certificate; then
        case $? in
            1) errors=$((errors + 1)); error_messages+="SSL certificate issue\n" ;;
            2) warnings=$((warnings + 1)); warning_messages+="SSL certificate expiring soon\n" ;;
        esac
    fi
    
    # Report results
    if [ $errors -gt 0 ]; then
        log "${RED}Health check completed with $errors error(s) and $warnings warning(s)${NC}"
        send_alert "Energy Monitor - Critical Issues Detected" "Errors:\n$error_messages\nWarnings:\n$warning_messages"
        exit 1
    elif [ $warnings -gt 0 ]; then
        log "${YELLOW}Health check completed with $warnings warning(s)${NC}"
        send_alert "Energy Monitor - Warnings Detected" "Warnings:\n$warning_messages"
        exit 2
    else
        log "${GREEN}Health check completed successfully - all systems operational${NC}"
        exit 0
    fi
}

# Script entry point
case "${1:-check}" in
    check)
        run_health_check
        ;;
    app)
        check_app_response
        ;;
    database)
        check_database
        ;;
    redis)
        check_redis
        ;;
    workers)
        check_queue_workers
        ;;
    disk)
        check_disk_usage
        ;;
    memory)
        check_memory_usage
        ;;
    logs)
        check_log_sizes
        ;;
    ssl)
        check_ssl_certificate
        ;;
    *)
        echo "Usage: $0 {check|app|database|redis|workers|disk|memory|logs|ssl}"
        echo "  check    - Run all health checks (default)"
        echo "  app      - Check application response"
        echo "  database - Check database connectivity"
        echo "  redis    - Check Redis connectivity"
        echo "  workers  - Check queue workers"
        echo "  disk     - Check disk usage"
        echo "  memory   - Check memory usage"
        echo "  logs     - Check log file sizes"
        echo "  ssl      - Check SSL certificate"
        exit 1
        ;;
esac