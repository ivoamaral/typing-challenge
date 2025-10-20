# Commit Message Guidelines

## Format

```
<type>(<scope>): <subject>

<body>

<footer>
```

## Types

- **feat**: A new feature
- **fix**: A bug fix
- **docs**: Documentation only changes
- **style**: Changes that do not affect the meaning of the code (white-space, formatting, etc)
- **refactor**: A code change that neither fixes a bug nor adds a feature
- **perf**: A code change that improves performance
- **test**: Adding missing tests or correcting existing tests
- **chore**: Changes to the build process or auxiliary tools and libraries

## Scope

The scope should be the name of the affected module:

- `backend`
- `frontend`
- `api`
- `ui`
- `store`
- `test`
- `ci`
- `deps`

## Examples

### Feature
```
feat(frontend): add real-time WPM calculation

Implemented live WPM updates that display as user types.
Added computed property in Pinia store to calculate words per minute
based on current input length and elapsed time.

Closes #123
```

### Bug Fix
```
fix(backend): correct accuracy calculation in anti-cheat

Fixed issue where accuracy was always showing 100% due to
incorrect keystroke validation. Now properly tracks whether
each keystroke matches the expected character.

Fixes #456
```

### Documentation
```
docs(readme): add CI/CD configuration guide

Added comprehensive documentation about GitHub Actions workflows,
local quality checks, and contribution guidelines.
```

### Refactor
```
refactor(store): simplify typing test state management

Removed redundant state variables and consolidated logic
into fewer computed properties. No functional changes.
```

### Style
```
style(frontend): format code with Prettier

Applied Prettier formatting to all Vue components and TypeScript files.
```

### Test
```
test(backend): add tests for ranking service

Added comprehensive unit tests for percentile calculation
and rank determination logic.

Coverage increased from 75% to 85%
```

### Chore
```
chore(deps): update Laravel to 11.x

Updated Laravel framework and related packages to latest versions.
Updated composer.lock accordingly.
```

## Rules

1. Use the imperative, present tense: "change" not "changed" nor "changes"
2. Don't capitalize the first letter
3. No dot (.) at the end
4. Limit the subject line to 50 characters
5. Wrap the body at 72 characters
6. Use the body to explain what and why vs. how
7. Reference issues and pull requests after the body

## Breaking Changes

If the commit introduces breaking changes, add `BREAKING CHANGE:` in the footer:

```
feat(api)!: change result endpoint response format

Changed the structure of the /api/results endpoint to include
additional metadata and pagination support.

BREAKING CHANGE: The response format has changed. Clients must update
to handle the new structure:

Before: { "data": [...] }
After: { "data": [...], "meta": {...}, "links": {...} }

Closes #789
```
