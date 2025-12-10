#!/bin/bash

set -e

echo "🔍 Running code quality checks..."

# Check PHP syntax
echo "📝 Checking PHP syntax..."
find src -name "*.php" -exec php -l {} \;
find tests -name "*.php" -exec php -l {} \;

# Run PHPStan
echo "🎯 Running PHPStan..."
vendor/bin/phpstan analyse --configuration=phpstan.neon --memory-limit=2G

# Run PHP-CS-Fixer
echo "✨ Running PHP-CS-Fixer..."
vendor/bin/php-cs-fixer fix --diff --dry-run

# Run PHPMD
echo "🧹 Running PHPMD..."
if [ -f vendor/bin/phpmd ]; then
    vendor/bin/phpmd src text phpmd.xml.dist
fi

# Run PHPUnit tests
echo "🧪 Running PHPUnit tests..."
vendor/bin/phpunit --testdox

# Check for security issues
echo "🔒 Checking for security issues..."
if [ -f vendor/bin/security-checker ]; then
    vendor/bin/security-checker security:check
fi

# Check for unused dependencies
echo "📦 Checking for unused dependencies..."
if [ -f vendor/bin/composer-unused ]; then
    vendor/bin/composer-unused --no-progress
fi

echo "✅ All code quality checks passed!"