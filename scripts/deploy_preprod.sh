#!/bin/bash
set -e

BRANCH="working_version"
REPO_URL="https://github.com/praveenkumarl/dsjv_php.git"

echo "Starting delta deployment for branch: $BRANCH..."

# 1. Back up server-specific db_config.php if it exists
if [ -f "db_config.php" ]; then
    cp db_config.php /tmp/db_config.php.bak
    echo "Backed up server db_config.php..."
fi

# 2. Initialize Git if needed
if [ ! -d ".git" ]; then
    echo "Initializing Git repository..."
    git init
    git remote add origin "$REPO_URL"
fi

# 3. Fetch latest changes
echo "Fetching latest changes..."
git fetch origin "+refs/heads/$BRANCH:refs/remotes/origin/$BRANCH"

# 4. Force checkout and reset all tracked files to match origin/$BRANCH
git checkout -f -B "$BRANCH" "origin/$BRANCH"
echo "Updating modified files..."
git reset --hard "origin/$BRANCH"

# 5. Restore server-specific db_config.php
if [ -f "/tmp/db_config.php.bak" ]; then
    mv /tmp/db_config.php.bak db_config.php
    echo "Restored server db_config.php."
fi

echo "Deployment complete! Synced with $BRANCH (db_config.php preserved)."