#!/bin/bash

# CI Pre-check Script
# Run this before pushing to ensure your code will pass CI

set -e

echo "🚀 Running CI Pre-checks..."
echo ""

# Colors
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Track failures
FAILED=0

# Backend Checks
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "🐘 Backend Checks (PHP/Laravel)"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# PHPUnit Tests
echo "📝 Running PHPUnit tests..."
if php artisan test; then
    echo -e "${GREEN}✅ Tests passed${NC}"
else
    echo -e "${RED}❌ Tests failed${NC}"
    FAILED=1
fi
echo ""

# Code Coverage
echo "📊 Checking code coverage..."
if php artisan test --coverage --min=80 2>/dev/null; then
    echo -e "${GREEN}✅ Coverage is above 80%${NC}"
else
    echo -e "${YELLOW}⚠️  Coverage might be below 80%${NC}"
fi
echo ""

# PHPStan
echo "🔍 Running PHPStan static analysis..."
if [ -f "vendor/bin/phpstan" ]; then
    if ./vendor/bin/phpstan analyse app --level=5 --no-progress --memory-limit=256M; then
        echo -e "${GREEN}✅ PHPStan passed${NC}"
    else
        echo -e "${RED}❌ PHPStan found issues${NC}"
        FAILED=1
    fi
else
    echo -e "${YELLOW}⚠️  PHPStan not installed (composer require --dev phpstan/phpstan)${NC}"
fi
echo ""

# Laravel Pint
echo "🎨 Checking code style with Pint..."
if [ -f "vendor/bin/pint" ]; then
    if ./vendor/bin/pint --test; then
        echo -e "${GREEN}✅ Code style is correct${NC}"
    else
        echo -e "${RED}❌ Code style issues found${NC}"
        echo -e "${YELLOW}Run './vendor/bin/pint' to fix${NC}"
        FAILED=1
    fi
else
    echo -e "${YELLOW}⚠️  Pint not installed (composer require --dev laravel/pint)${NC}"
fi
echo ""

# Composer Security Audit
echo "🔒 Checking Composer dependencies for vulnerabilities..."
if composer audit; then
    echo -e "${GREEN}✅ No known vulnerabilities${NC}"
else
    echo -e "${RED}❌ Vulnerable dependencies found${NC}"
    FAILED=1
fi
echo ""

# Frontend Checks
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "⚡ Frontend Checks (TypeScript/Vue)"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# TypeScript Check
echo "📘 Running TypeScript type checking..."
if npm run type-check; then
    echo -e "${GREEN}✅ TypeScript types are correct${NC}"
else
    echo -e "${RED}❌ TypeScript errors found${NC}"
    FAILED=1
fi
echo ""

# Build Check
echo "🏗️  Building frontend..."
if npm run build; then
    echo -e "${GREEN}✅ Build successful${NC}"
else
    echo -e "${RED}❌ Build failed${NC}"
    FAILED=1
fi
echo ""

# ESLint
echo "🔍 Running ESLint..."
if command -v eslint &> /dev/null; then
    if npm run lint 2>/dev/null || npx eslint 'resources/js/**/*.{js,ts,vue}' --max-warnings 0; then
        echo -e "${GREEN}✅ ESLint passed${NC}"
    else
        echo -e "${RED}❌ ESLint found issues${NC}"
        echo -e "${YELLOW}Run 'npm run lint:fix' to auto-fix${NC}"
        FAILED=1
    fi
else
    echo -e "${YELLOW}⚠️  ESLint not configured${NC}"
fi
echo ""

# Prettier
echo "💅 Checking code formatting with Prettier..."
if command -v prettier &> /dev/null; then
    if npm run format:check 2>/dev/null || npx prettier --check 'resources/js/**/*.{js,ts,vue,css}'; then
        echo -e "${GREEN}✅ Code is properly formatted${NC}"
    else
        echo -e "${RED}❌ Formatting issues found${NC}"
        echo -e "${YELLOW}Run 'npm run format' to fix${NC}"
        FAILED=1
    fi
else
    echo -e "${YELLOW}⚠️  Prettier not configured${NC}"
fi
echo ""

# npm Security Audit
echo "🔒 Checking npm dependencies for vulnerabilities..."
if npm audit --audit-level=moderate; then
    echo -e "${GREEN}✅ No known vulnerabilities${NC}"
else
    echo -e "${YELLOW}⚠️  Vulnerable dependencies found${NC}"
    echo -e "${YELLOW}Run 'npm audit fix' to attempt automatic fixes${NC}"
fi
echo ""

# Summary
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "📊 Summary"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

if [ $FAILED -eq 0 ]; then
    echo -e "${GREEN}✨ All checks passed! You're ready to push.${NC}"
    exit 0
else
    echo -e "${RED}❌ Some checks failed. Please fix the issues before pushing.${NC}"
    exit 1
fi
