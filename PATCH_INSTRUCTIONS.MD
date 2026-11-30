## This Amazon Pay module has reached end of life. It supports Magento 2.1.0 - 2.2.3 only. Please upgrade to Magento 2.3 or later and [the current Amazon Pay module](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/master), and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) for its installation and configuration.

## Amazon Sign-in account linking update

There is a patch for every Amazon Pay 1.x version published on Magento Marketplace (`repo.magento.com`), Packagist or GitHub, in a folder named after the Amazon Pay version:

| Amazon Pay | Published on | Came with | Folder |
|---|---|---|---|
| 1.0.1 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.1`](patches/1.0.1) |
| 1.0.2 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.2`](patches/1.0.2) |
| 1.0.3 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.3`](patches/1.0.3) |
| 1.0.4 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.4`](patches/1.0.4) |
| 1.0.5 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.5`](patches/1.0.5) |
| 1.0.6 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.6`](patches/1.0.6) |
| 1.0.7 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.7`](patches/1.0.7) |
| 1.0.8 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.8`](patches/1.0.8) |
| 1.0.9 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.9`](patches/1.0.9) |
| 1.0.10 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.0.10`](patches/1.0.10) |
| 1.1.0 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.1.0`](patches/1.1.0) |
| 1.1.1 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.1.1`](patches/1.1.1) |
| 1.1.2 | Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.1.2`](patches/1.1.2) |
| 1.1.3 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.1.3`](patches/1.1.3) |
| 1.1.4 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.1.4`](patches/1.1.4) |
| 1.1.5 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x | [`patches/1.1.5`](patches/1.1.5) |
| 1.2.0 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.0`](patches/1.2.0) |
| 1.2.1 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.1`](patches/1.2.1) |
| 1.2.2 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.2`](patches/1.2.2) |
| 1.2.3 | Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.3`](patches/1.2.3) |
| 1.2.4 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.4`](patches/1.2.4) |
| 1.2.5 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.5`](patches/1.2.5) |
| 1.2.6 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.6`](patches/1.2.6) |
| 1.2.7 | Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.7`](patches/1.2.7) |
| 1.2.8 | Magento Marketplace, Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.2.8`](patches/1.2.8) |
| 1.3.0 | Packagist and GitHub | installed separately, for Magento 2.1.x and 2.2.0 - 2.2.3 | [`patches/1.3.0`](patches/1.3.0) |

Magento 2.1.0 - 2.2.3 don't bundle Amazon Pay, so use the folder of the Amazon Pay version you installed, not of your Magento version. On Amazon Pay 2.0.x (bundled with Magento 2.2.4 and 2.2.5), use the [2.x branch instructions](https://github.com/amzn/amazon-payments-magento-2-plugin/blob/2.x/PATCH_INSTRUCTIONS.MD) instead, and on 2.1.0 or later the [2.1.x branch instructions](https://github.com/amzn/amazon-payments-magento-2-plugin/blob/2.1.x/PATCH_INSTRUCTIONS.MD).

### Which patch files you need

Amazon Pay 1.x was published in two ways, and each needs different patch files:

- **From Magento Marketplace (repo.magento.com):** three packages, `amzn/amazon-pay-and-login-with-amazon-core-module`, `amzn/login-with-amazon-module` and `amzn/amazon-pay-module`, in `vendor/amzn/`. Use the three patches named after them: `amazon-pay-and-login-with-amazon-core-module.patch`, `login-with-amazon-module.patch` and `amazon-pay-module.patch`. Their paths start at the package folder. The table shows which versions Marketplace has. 1.1.0 has no core patch: nothing in its core module changes.
- **From Packagist or GitHub:** one package, `amzn/amazon-pay-and-login-magento-2-module`, with all three modules (`Amazon_Core`, `Amazon_Login` and `Amazon_Payment`) in its `src/` folder. Use `amazon-pay-and-login-magento-2-module.patch`. Its paths start at `src/`. Every folder has this patch.

To see which one you have, run:

```
composer show amzn/amazon-pay-module
```

- **It shows the package:** you have the Marketplace packages. Check the version of each one, because they can differ:
  ```
  composer show amzn/amazon-pay-and-login-with-amazon-core-module
  composer show amzn/login-with-amazon-module
  composer show amzn/amazon-pay-module
  ```
  Take each patch from the folder of that package's version. `composer show amzn/amazon-pay-and-login-magento-2-module` may show another version, or `type : metapackage`: that package has no files of its own, and installing it from Marketplace can pull newer module versions (its 1.1.x releases allow any 1.x version of the modules). Don't add `amazon-pay-and-login-magento-2-module.patch` on these installs: with `composer-exit-on-patch-failure`, Composer stops with `Cannot apply patch`.
- **It says `Package "amzn/amazon-pay-module" not found`:** run `composer show amzn/amazon-pay-and-login-magento-2-module` and use `amazon-pay-and-login-magento-2-module.patch` from the folder of that version.
- **The modules are in `app/code/Amazon`:** see [Installations in `app/code`](#installations-in-appcode).

### 1. Install the patch tools

Make sure the `patch` utility is installed on your server:
- Debian based Linux distributions: `apt install patch`
- Red Hat based Linux distributions: `yum install patch`

Install `composer-patches`:

```
composer require cweagans/composer-patches
```

packagist.org no longer serves Composer 1. If `composer --version` shows 1.x, update to Composer 2.2 LTS first: `composer self-update --2.2`.

### 2. Add the patches to `composer.json`

Add the patches to the `extra` section of your Magento `composer.json`. **Change the folder name in each URL (`1.2.8` in the examples) and the label (`Amazon Pay 1.2.8`) to your installed version.**

Packagist or GitHub install, one patch under the package name `amzn/amazon-pay-and-login-magento-2-module`:

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patches": {
            "amzn/amazon-pay-and-login-magento-2-module": {
                "Amazon Pay 1.2.8": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/1.x/patches/1.2.8/amazon-pay-and-login-magento-2-module.patch"
            }
        }
    }
```

Marketplace install, three patches, each under its own package name and from the folder of that package's version:

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patches": {
            "amzn/amazon-pay-and-login-with-amazon-core-module": {
                "Amazon Pay 1.2.8": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/1.x/patches/1.2.8/amazon-pay-and-login-with-amazon-core-module.patch"
            },
            "amzn/login-with-amazon-module": {
                "Amazon Pay 1.2.8": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/1.x/patches/1.2.8/login-with-amazon-module.patch"
            },
            "amzn/amazon-pay-module": {
                "Amazon Pay 1.2.8": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/1.x/patches/1.2.8/amazon-pay-module.patch"
            }
        }
    }
```

Use these package names. composer-patches only patches packages that are installed, so an entry under another name is skipped without an error. On 1.1.0, leave out the core entry.

### 3. Apply the patches

```
composer -v install
composer update --lock
```

The output shows `Applying patches for` each package with the patch URL, and Composer writes a `PATCHES.txt` into each patched package folder in `vendor/amzn/`.

#### Applying the patches without `composer-patches`

You can also apply the patches with the `patch` utility directly. Composer puts the original files back the next time it reinstalls the package (for example on `composer install` from a clean `vendor`, or a Magento upgrade). Use this only to check the patches, or when you re-apply them after every Composer run.

Download the patch files for your version into the Magento root, then check that they apply. `--dry-run` changes no files.

Packagist or GitHub install:

```
patch -d vendor/amzn/amazon-pay-and-login-magento-2-module -p1 --dry-run < amazon-pay-and-login-magento-2-module.patch
```

Marketplace install:

```
patch -d vendor/amzn/amazon-pay-and-login-with-amazon-core-module -p1 --dry-run < amazon-pay-and-login-with-amazon-core-module.patch
patch -d vendor/amzn/login-with-amazon-module -p1 --dry-run < login-with-amazon-module.patch
patch -d vendor/amzn/amazon-pay-module -p1 --dry-run < amazon-pay-module.patch
```

The commands list the files they would patch. If any line says `FAILED` or `Reversed (or previously applied) patch detected`, stop: the patch doesn't match your installed version, or it is already applied. When `patch` asks `Assume -R? [n]`, answer `n`.

When the dry run is clean, run the same commands without `--dry-run` to apply the patches.

The paths in each patch start at its package folder, so `-d` has to point at that folder. Instead of `-d`, you can `cd` into the package folder and run `patch -p1 --dry-run < /path/to/the.patch`.

To undo a patch applied this way, run the same command with `-R`.

### 4. Deploy the change in Magento

```
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:clean
```

### 5. Check the update

The patch adds `.1` to the version the module reports. It doesn't change `module.xml` or `composer.json`, so `composer show` and `setup_module` keep the installed versions.

The admin version is under **Stores > Configuration > Sales > Payment Methods > Amazon Pay**. The plugin version is sent to Amazon as "Plugin Version" in the order reference's custom information.

| Amazon Pay | Admin shows | Sent to Amazon |
|---|---|---|
| 1.0.1 – 1.1.0 | no version field | `1.11.0.1` |
| 1.1.1 | `1.0.1.1` | `1.11.0.1` |
| 1.1.2, 1.1.3 | `1.1.2.1`, `1.1.3.1` | `1.1.2.1`, `1.1.3.1` |
| 1.1.4, 1.1.5 | `1.1.4.1`, `1.1.5.1` | `1.1.3.1` |
| 1.2.0 – 1.3.0 | `<version>.1`, for example `1.2.8.1` | the same as the admin |

Before 1.2.0 these versions come from `module.xml` or fixed strings in the code, not from the release number. That's why 1.1.4 and 1.1.5 send `1.1.3.1`.

### Installations in `app/code`

- **From a clone of this repository:** `git pull` the [1.x](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/1.x) branch.
- **From a ZIP:** download the [1.x](https://github.com/amzn/amazon-payments-magento-2-plugin/archive/refs/heads/1.x.zip) branch again and replace the module files.
- **If you can't update**, apply `amazon-pay-and-login-magento-2-module.patch` from the folder of your version. `app/code/Amazon/Core/composer.json` shows the version under `"version"`. With the modules in `app/code/Amazon/Core`, `Login` and `Payment`, from the Magento root:
  ```
  patch -d app/code/Amazon -p2 --dry-run < amazon-pay-and-login-magento-2-module.patch
  patch -d app/code/Amazon -p2 < amazon-pay-and-login-magento-2-module.patch
  ```
  The first command only checks the patch. Run the second when the check shows no `FAILED` lines. Here the modules sit directly in `app/code/Amazon`, without `src/`, so this layout uses `-p2`.

Then run the commands from [step 4](#4-deploy-the-change-in-magento).
