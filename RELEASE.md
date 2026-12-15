# Release

Releases are created by the GitHub Action in `.github/workflows/release.yml` when a tag is pushed.

1. Turn the "Not yet released" section of `CHANGELOG.md` into the new version in a pull request and merge it.
2. Create a signed tag on `1.x`, verify it and push it:

```shell
git tag -as v<version> -m 'v<version>'
git tag -v v<version>
git push origin v<version>
```

or with the `make` target:

```shell
make VERSION=v<version> release
```

Packagist picks up the tag automatically.
