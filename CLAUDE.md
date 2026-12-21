# api-platform-utils

Public Symfony bundle with shared helpers for API Platform. Behaviour is described in `docs/usage.md`: every change of it belongs there too.

## Rules

- The repository is public. Never mention the projects that use the package, their clients or their problems, in code, tests, commits, issues or PRs.
- A malformed value is never dropped or coerced: it is a 400 that names the parameter and nothing else.
- Anything that changes what an API accepts or returns is an option that is off by default, and an option that is off registers no service.
- Check how API Platform and Symfony behave in `vendor/`, not from memory. Where the package leans on such behaviour, a functional test in `tests/Functional` holds it with real status codes.
- Every getter is tested with a valid, missing, empty and malformed value and with an array.

## Commands

CI runs the tests, PHPStan and the coding standard on every pull request, with the oldest and the newest supported Symfony. Run them locally before opening one; PHP runs in Docker only:

```bash
docker build -t api-platform-utils-php .
docker run --rm -v "$PWD":/app api-platform-utils-php composer update
docker run --rm -v "$PWD":/app api-platform-utils-php composer test
docker run --rm -v "$PWD":/app api-platform-utils-php composer phpstan
docker run --rm -v "$PWD":/app api-platform-utils-php composer cs-fix
```

The tests must pass on every supported Symfony version, not only on the newest one that `composer update` installs. For an older one, pin every `symfony/*` package versioned with Symfony itself, for example `composer update --with symfony/http-kernel:8.1.* --with symfony/serializer:8.1.* …`, and check the result with `composer show 'symfony/*'`.
