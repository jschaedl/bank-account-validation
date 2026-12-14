# bank-account-validation

A PHP library for validating German bank account numbers with the Deutsche Bundesbank check-digit methods and for
looking up bank data by bank code (Bankleitzahl).

**Status:** work in progress, not released yet. See [docs/PLAN.md](docs/PLAN.md) for the plan.

## Requirements

PHP 8.2 to 8.6.

## Development

```sh
make it        # install tools and run all checks
make tests     # run the test suite
make analyze   # run PHPStan
make cs-fix    # fix the coding style
```

## License

MIT, see [LICENSE](LICENSE).
