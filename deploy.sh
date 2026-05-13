#!/bin/bash
# Auto-deploy script triggered by GitHub webhook
# Deploy Singapore Crawfish Blog on push

set -e

# Log file
LOG_FILE="/home2/lfzvvfmy/logs/deploy.log"
mkdir -p "$(dirname "$LOG_FILE")"

# Deployment directory
DEPLOY_DIR="/home2/lfzvvfmy/public_html/blog"

echo "[$(date '+%Y-%m-%d %H:%M:%S')] Deploy started" >> "$LOG_FILE"

# Create deployment directory if needed
mkdir -p "$DEPLOY_DIR"

# Navigate to repo
cd "$DEPLOY_DIR"

# Pull latest code
git fetch origin
git checkout main
git reset --hard origin/main

# Install/update WordPress
if [ ! -f "wp-config.php" ]; then
  echo "[$(date '+%Y-%m-%d %H:%M:%S')] wp-config.php not found. Initial setup required." >> "$LOG_FILE"
else
  echo "[$(date '+%Y-%m-%d %H:%M:%S')] wp-config.php verified" >> "$LOG_FILE"
fi

# Set permissions
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod 755 deploy.sh

# Run WordPress core update (if needed)
if [ -f "wp-admin/includes/upgrade.php" ]; then
  echo "[$(date '+%Y-%m-%d %H:%M:%S')] WordPress core ready" >> "$LOG_FILE"
fi

echo "[$(date '+%Y-%m-%d %H:%M:%S')] Deploy completed successfully" >> "$LOG_FILE"
