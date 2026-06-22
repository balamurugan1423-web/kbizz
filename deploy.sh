#!/bin/bash
# KBizz production automated deployment script
set -e

echo "================================================="
echo "  Deploying KBizz Backend API (Production)       "
echo "================================================="

# 1. Fetch latest source
echo "Pulling latest code changes..."
git pull origin main

# 2. Install dependencies (Production mode)
echo "Installing Composer dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction

# 3. Cache config, routes, and views
echo "Caching Laravel assets..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Migrate database updates (Production safe)
echo "Running database migrations..."
php artisan migrate --force

# 5. Restart queue daemon
echo "Restarting Laravel queue workers..."
php artisan queue:restart

echo "================================================="
echo "  Backend API Deployment Successful!            "
echo "================================================="
