#!/bin/bash

# Setup script for Laravel log permissions daily cron job
# This ensures log files always have correct permissions

echo "=========================================="
echo "Laravel Log Permissions - Cron Setup"
echo "=========================================="
echo ""

# Create the fix script if it doesn't exist
FIX_SCRIPT="/var/www/html/fix-log-permissions.sh"

if [ ! -f "$FIX_SCRIPT" ]; then
    cat > "$FIX_SCRIPT" << 'EOF'
#!/bin/bash
# Laravel Log Permissions Fixer
LOG_DIR="/var/www/html/storage/logs"
WEB_USER="apache"
WEB_GROUP="apache"

# Fix ownership
chown -R ${WEB_USER}:${WEB_GROUP} ${LOG_DIR}

# Fix permissions
find ${LOG_DIR} -type d -exec chmod 775 {} \;
find ${LOG_DIR} -type f -exec chmod 664 {} \;

# Log the action
echo "$(date '+%Y-%m-%d %H:%M:%S') - Log permissions fixed" >> ${LOG_DIR}/permission-fix.log
EOF
    chmod +x "$FIX_SCRIPT"
    echo "✅ Created fix script: $FIX_SCRIPT"
else
    echo "✅ Fix script already exists: $FIX_SCRIPT"
fi

# Run the fix script now
echo ""
echo "🔧 Fixing current permissions..."
bash "$FIX_SCRIPT"
echo "✅ Current permissions fixed"

# Add to crontab
echo ""
echo "📅 Setting up daily cron job..."

# Check if cron entry already exists
CRON_ENTRY="0 0 * * * /var/www/html/fix-log-permissions.sh >> /var/www/html/storage/logs/cron-fix.log 2>&1"

# Create cron file for root user
CRON_FILE="/var/spool/cron/root"

if [ -f "$CRON_FILE" ]; then
    if grep -q "fix-log-permissions.sh" "$CRON_FILE"; then
        echo "⚠️  Cron job already exists"
    else
        echo "$CRON_ENTRY" >> "$CRON_FILE"
        echo "✅ Added cron job to $CRON_FILE"
    fi
else
    # Create cron file
    echo "$CRON_ENTRY" > "$CRON_FILE"
    chmod 600 "$CRON_FILE"
    echo "✅ Created cron file with job: $CRON_FILE"
fi

# Also add Laravel scheduler cron if not exists
SCHEDULER_ENTRY="* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1"
if ! grep -q "schedule:run" "$CRON_FILE" 2>/dev/null; then
    echo "$SCHEDULER_ENTRY" >> "$CRON_FILE"
    echo "✅ Added Laravel scheduler to cron"
fi

echo ""
echo "=========================================="
echo "✅ Setup Complete!"
echo "=========================================="
echo ""
echo "📋 Cron Jobs Configured:"
echo "  1. Daily at midnight: Fix log permissions"
echo "  2. Every minute: Laravel scheduler"
echo ""
echo "📝 Log Files:"
echo "  - Permission fixes: storage/logs/permission-fix.log"
echo "  - Cron output: storage/logs/cron-fix.log"
echo ""
echo "🔍 Verify cron jobs:"
echo "  crontab -l"
echo ""
echo "🧪 Test fix script:"
echo "  /var/www/html/fix-log-permissions.sh"
echo ""

