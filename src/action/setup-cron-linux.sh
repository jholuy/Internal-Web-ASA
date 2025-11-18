#!/bin/bash

# Linux/Unix Cron Setup for Auto-Alpha Generation
# Run this script to set up the cron job

echo "================================================"
echo "  Artha Solusi Aditama - Auto Alpha Cron Setup"
echo "================================================"
echo

# Get script directory
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_SCRIPT="$SCRIPT_DIR/auto-alpha-cron.php"

# Find PHP executable
PHP_EXE=""
if command -v php >/dev/null 2>&1; then
    PHP_EXE=$(which php)
elif [ -f "/usr/bin/php" ]; then
    PHP_EXE="/usr/bin/php"
elif [ -f "/opt/lampp/bin/php" ]; then
    PHP_EXE="/opt/lampp/bin/php"
else
    echo "[ERROR] PHP executable not found"
    echo "Please install PHP or specify the path manually"
    read -p "Enter full path to php executable: " PHP_EXE
fi

echo "[INFO] Using PHP: $PHP_EXE"
echo "[INFO] Script: $PHP_SCRIPT"
echo

# Check if PHP script exists
if [ ! -f "$PHP_SCRIPT" ]; then
    echo "[ERROR] PHP script not found: $PHP_SCRIPT"
    exit 1
fi

# Test PHP script
echo "Testing PHP script..."
if $PHP_EXE -l "$PHP_SCRIPT" >/dev/null 2>&1; then
    echo "[OK] PHP script syntax is valid"
else
    echo "[ERROR] PHP script has syntax errors"
    $PHP_EXE -l "$PHP_SCRIPT"
    exit 1
fi

# Create cron job entry
CRON_ENTRY="1 0 * * * $PHP_EXE \"$PHP_SCRIPT\" >> \"$SCRIPT_DIR/auto-alpha-cron.log\" 2>&1"

echo
echo "Setting up cron job..."
echo "Cron entry: $CRON_ENTRY"
echo

# Check if cron job already exists
if crontab -l 2>/dev/null | grep -q "auto-alpha-cron.php"; then
    echo "[INFO] Existing cron job found, removing..."
    crontab -l 2>/dev/null | grep -v "auto-alpha-cron.php" | crontab -
fi

# Add new cron job
(crontab -l 2>/dev/null; echo "$CRON_ENTRY") | crontab -

if [ $? -eq 0 ]; then
    echo "[SUCCESS] Auto-Alpha generation cron job created successfully!"
    echo
    echo "Cron Details:"
    echo "- Schedule: Daily at 00:01 (12:01 AM)"
    echo "- Command: $PHP_EXE \"$PHP_SCRIPT\""
    echo "- Log file: $SCRIPT_DIR/auto-alpha-cron.log"
    echo
    echo "Current cron jobs:"
    crontab -l | grep -E "(auto-alpha|#)"
    echo
    
    read -p "Do you want to test the script now? (y/N): " TEST_NOW
    if [[ $TEST_NOW =~ ^[Yy]$ ]]; then
        echo
        echo "Running test..."
        $PHP_EXE "$PHP_SCRIPT"
        echo
        echo "Check the log file: $SCRIPT_DIR/auto-alpha-cron.log"
    fi
else
    echo "[ERROR] Failed to create cron job"
    exit 1
fi

echo
echo "Manual Management:"
echo "=================="
echo "To view all cron jobs: crontab -l"
echo "To edit cron jobs: crontab -e"
echo "To remove this job: crontab -l | grep -v 'auto-alpha-cron.php' | crontab -"
echo
echo "Log file location: $SCRIPT_DIR/auto-alpha-cron.log"
echo "To monitor: tail -f \"$SCRIPT_DIR/auto-alpha-cron.log\""
echo