#!/bin/bash
set -e

# branch to deploy: first argument, or working_version
BRANCH="${1:-working_version}"
REPO_URL="https://github.com/praveenkumarl/dsjv_php.git"
DEPLOY_TMP="$(mktemp -d ./.dsjv-deploy.XXXXXX)"
SWEPH_BACKUP="$DEPLOY_TMP/sweph"
VENDOR_BACKUP="$DEPLOY_TMP/vendor"
DB_CONFIG_BACKUP="$DEPLOY_TMP/db_config.php"

restore_server_files() {
    if [ -d "$SWEPH_BACKUP" ]; then
        if [ -e "sweph" ]; then
            mv "sweph" "$DEPLOY_TMP/deployed-sweph"
        fi
        mv "$SWEPH_BACKUP" "sweph"
        echo "Restored server sweph folder."
    fi

    if [ -d "$VENDOR_BACKUP" ]; then
        if [ -e "vendor" ]; then
            mv "vendor" "$DEPLOY_TMP/deployed-vendor"
        fi
        mv "$VENDOR_BACKUP" "vendor"
        echo "Restored server vendor folder."
    fi

    if [ -f "$DB_CONFIG_BACKUP" ]; then
        mv "$DB_CONFIG_BACKUP" db_config.php
        echo "Restored server db_config.php."
    fi

    if [ -d "$DEPLOY_TMP" ]; then
        rm -rf -- "$DEPLOY_TMP"
    fi
}

trap restore_server_files EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

echo "Starting delta deployment for branch: $BRANCH..."

# 1. Preserve server-specific files before syncing tracked files.
if [ -d "sweph" ]; then
    mv "sweph" "$SWEPH_BACKUP"
    echo "Temporarily preserved server sweph folder..."
fi

if [ -d "vendor" ]; then
    mv "vendor" "$VENDOR_BACKUP"
    echo "Temporarily preserved server vendor folder..."
fi

if [ -f "db_config.php" ]; then
    cp db_config.php "$DB_CONFIG_BACKUP"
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

# 5. Restore server-specific files; the EXIT trap also handles failures.
restore_server_files
trap - EXIT

# 6. Report database changes that are waiting. This never changes the database.
if [ -f scripts/migrate.php ]; then
    echo "Checking for pending database changes..."
    php scripts/migrate.php || echo "WARNING: could not check the database; the code was still deployed."
fi

echo "Deployment complete! Synced with $BRANCH (db_config.php, sweph, and vendor preserved)."