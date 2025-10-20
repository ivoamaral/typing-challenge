# CI/CD Configuration Guide

## 🚀 Overview

This project uses GitHub Actions for continuous integration and code quality checks. Every pull request automatically runs tests, linting, and security scans.

## 📋 CI Workflows

### 1. **Main CI Pipeline** (`.github/workflows/ci.yml`)

Runs on every pull request and push to `main` or `dev` branches.

#### Backend Tests
- Runs on PHP 8.2 and 8.3
- Executes PHPUnit test suite
- Checks code coverage (minimum 80%)
- Uploads coverage reports to Codecov

#### Frontend Tests
- TypeScript type checking with `vue-tsc`
- Builds the Vue application
- Ensures no build errors

#### PHP Code Quality
- **PHPStan**: Static analysis (level 5)
- **Laravel Pint**: Code style checker

#### Security Checks
- Composer dependency audit
- npm dependency audit

### 2. **Code Quality Analysis** (`.github/workflows/code-quality.yml`)

Additional checks for code quality:

- **ESLint**: JavaScript/TypeScript/Vue linting
- **Prettier**: Code formatting verification
- **CodeQL**: Security vulnerability scanning
- **Dependency Review**: Checks for vulnerable dependencies

### 3. **Dependabot** (`.github/dependabot.yml`)

Automatically creates PRs for dependency updates:
- npm packages (weekly)
- Composer packages (weekly)
- GitHub Actions (monthly)

## 🛠️ Local Development

### Setup

Install development dependencies:

```bash
# PHP dependencies
composer require --dev phpstan/phpstan laravel/pint

# Node.js dependencies
npm install --save-dev eslint @typescript-eslint/parser @typescript-eslint/eslint-plugin eslint-plugin-vue prettier
```

### Running Checks Locally

#### Backend

```bash
# Run tests
php artisan test

# Run tests with coverage
php artisan test --coverage --min=80

# Static analysis
./vendor/bin/phpstan analyse app --level=5

# Code style check
./vendor/bin/pint --test

# Fix code style
./vendor/bin/pint
```

#### Frontend

```bash
# TypeScript check
npm run type-check

# Lint JavaScript/TypeScript/Vue
npm run lint

# Fix linting issues
npm run lint:fix

# Check formatting
npm run format:check

# Auto-format code
npm run format

# Run all frontend checks
npm run test
```

## 📝 Pull Request Checklist

Before creating a PR, ensure:

- [ ] All tests pass locally (`php artisan test`)
- [ ] Code style is correct (`./vendor/bin/pint --test`)
- [ ] TypeScript compiles without errors (`npm run type-check`)
- [ ] ESLint passes (`npm run lint`)
- [ ] Code is formatted (`npm run format`)
- [ ] No security vulnerabilities (`composer audit && npm audit`)

## 🔧 Configuration Files

### Backend

- **`phpstan.neon`**: PHPStan static analysis rules
- **`pint.json`**: Laravel Pint code style rules

### Frontend

- **`.eslintrc.json`**: ESLint configuration
- **`.eslintignore`**: Files to ignore for linting
- **`.prettierrc.json`**: Prettier formatting rules
- **`.prettierignore`**: Files to ignore for formatting

## 🎯 CI Status Badges

Add these badges to your README.md:

```markdown
![CI](https://github.com/ivoamaral/typing-challenge/workflows/CI/badge.svg)
![Code Quality](https://github.com/ivoamaral/typing-challenge/workflows/Code%20Quality%20&%20Analysis/badge.svg)
[![codecov](https://codecov.io/gh/ivoamaral/typing-challenge/branch/main/graph/badge.svg)](https://codecov.io/gh/ivoamaral/typing-challenge)
```

## 🚨 Troubleshooting

### CI Failing on Dependencies

If CI fails with dependency issues:

```bash
# Update Composer lock file
composer update --lock

# Update npm lock file
npm install
```

### PHPStan Errors

Ignore specific errors in `phpstan.neon`:

```yaml
parameters:
    ignoreErrors:
        - '#Your error pattern here#'
```

### ESLint Errors

To disable specific rules, update `.eslintrc.json`:

```json
{
  "rules": {
    "rule-name": "off"
  }
}
```

## 📊 Code Coverage

Coverage reports are generated and uploaded to Codecov:

- View coverage: https://codecov.io/gh/ivoamaral/typing-challenge
- Minimum coverage: 80%

To view coverage locally:

```bash
php artisan test --coverage
```

## 🔒 Security

### Dependency Scanning

- Composer and npm dependencies are scanned weekly
- Alerts are created for known vulnerabilities
- Dependabot creates PRs to update vulnerable packages

### CodeQL Analysis

- Scans for security vulnerabilities in PHP and JavaScript
- Runs on every PR
- Results visible in Security tab

## 📖 Best Practices

1. **Always run tests locally** before pushing
2. **Fix linting issues** immediately
3. **Keep dependencies updated** via Dependabot
4. **Review security alerts** promptly
5. **Maintain code coverage** above 80%
6. **Write meaningful commit messages**
7. **Use the PR template** when creating pull requests

## 🔄 Workflow Triggers

### When CI Runs

- **On Pull Request**: All checks run
- **On Push to main/dev**: All checks run
- **On Schedule**: Security scans run weekly

### Manual Trigger

You can manually trigger workflows from the GitHub Actions tab.

## 📚 Additional Resources

- [GitHub Actions Documentation](https://docs.github.com/en/actions)
- [PHPStan Documentation](https://phpstan.org/user-guide/getting-started)
- [Laravel Pint Documentation](https://laravel.com/docs/pint)
- [ESLint Documentation](https://eslint.org/docs/latest/)
- [Prettier Documentation](https://prettier.io/docs/en/index.html)

---

**Questions?** Open an issue or contact the maintainers.
