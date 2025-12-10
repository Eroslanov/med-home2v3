#!/bin/bash

set -e

echo "🚀 Setting up CI environment..."

# Create test database
echo "🗄️ Creating test database..."
php bin/console doctrine:database:create --if-not-exists --env=test
php bin/console doctrine:schema:update --force --env=test

# Load fixtures if they exist
if [ -d src/DataFixtures ]; then
    echo "📂 Loading fixtures..."
    php bin/console doctrine:fixtures:load --no-interaction --env=test
fi

# Clear cache
echo "🧹 Clearing cache..."
php bin/console cache:clear --env=test

# Generate test coverage directory
echo "📊 Setting up coverage..."
mkdir -p var/coverage

echo "✅ CI environment setup complete!"