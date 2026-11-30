## This Amazon Pay module has reached end of life. It supports Magento 2.2.4 - 2.2.5 only. Please upgrade to Magento 2.3 or later and [the current Amazon Pay module](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/master), and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) for its installation and configuration.

## Amazon Sign-in account linking update

There is a patch for every Amazon Pay 2.0.x version published as a Composer package, in a folder named after the Amazon Pay version:

| Amazon Pay | Published on | Came with | Folder |
|---|---|---|---|
| 2.0.4 | Magento Marketplace (`repo.magento.com`) | Magento 2.2.4 at its release | [`patches/2.0.4`](patches/2.0.4) |
| 2.0.12 | Magento Marketplace (`repo.magento.com`) | Magento 2.2.5 at its release | [`patches/2.0.12`](patches/2.0.12) |
| 2.0.15 | Packagist and GitHub | an update of Magento 2.2.4 - 2.2.5 | [`patches/2.0.15`](patches/2.0.15) |
| 2.0.16 | Packagist and GitHub | an update of Magento 2.2.4 - 2.2.5 | [`patches/2.0.16`](patches/2.0.16) |

Use the folder of the Amazon Pay version you have installed, not the one of your Magento version. `composer show amzn/amazon-pay-and-login-magento-2-module` shows your installed version. Magento 2.2.4 and 2.2.5 accept any Amazon Pay 2.x version from 2.0.4, so the version depends on when Composer last installed or updated it. An installation or `composer update` made after these releases, including a new installation today, usually has Amazon Pay 2.1.0 or later. On Amazon Pay 2.1.0 or later, use the [2.1.x branch instructions](https://github.com/amzn/amazon-payments-magento-2-plugin/blob/2.1.x/PATCH_INSTRUCTIONS.MD) instead.

These versions are one package, `amzn/amazon-pay-and-login-magento-2-module`, with all three modules (`Amazon_Core`, `Amazon_Login` and `Amazon_Payment`) in its `src/` folder. So each folder has one patch for all of them, `amazon-pay-and-login-magento-2-module.patch`. Its paths start at `src/`.

### 1. Install the patch tools

Make sure the `patch` utility is installed on your server:
- Debian based Linux distributions: `apt install patch`
- Red Hat based Linux distributions: `yum install patch`

Install `composer-patches`:

```
composer require cweagans/composer-patches
```

packagist.org no longer serves Composer 1. If `composer --version` shows 1.x, update to Composer 2.2 LTS first: `composer self-update --2.2`.

### 2. Add the patch to `composer.json`

Add the patch to the `extra` section of your Magento `composer.json`, under the package name `amzn/amazon-pay-and-login-magento-2-module`. **Change the folder name in the URL (`2.0.16` in the example) and the label (`Amazon Pay 2.0.16`) to your installed version.**

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patches": {
            "amzn/amazon-pay-and-login-magento-2-module": {
                "Amazon Pay 2.0.16": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/2.x/patches/2.0.16/amazon-pay-and-login-magento-2-module.patch"
            }
        }
    }
```

Use this package name. composer-patches only patches packages that are installed, and on these releases the modules aren't installed as separate packages, so an entry under any other name is skipped without an error.

### 3. Apply the patch

```
composer -v install
composer update --lock
```

The output shows `Applying patches for amzn/amazon-pay-and-login-magento-2-module` with the patch URL, and Composer writes `vendor/amzn/amazon-pay-and-login-magento-2-module/PATCHES.txt`.

#### Applying the patch without `composer-patches`

You can also apply the patch with the `patch` utility directly. Composer puts the original files back the next time it reinstalls the package (for example on `composer install` from a clean `vendor`, or a Magento upgrade). Use this only to check the patch, or when you re-apply it after every Composer run.

Download `amazon-pay-and-login-magento-2-module.patch` from the folder of your version into the Magento root, then check that it applies. `--dry-run` changes no files:

```
patch -d vendor/amzn/amazon-pay-and-login-magento-2-module -p1 --dry-run < amazon-pay-and-login-magento-2-module.patch
```

The command lists the files it would patch. If any line says `FAILED` or `Reversed (or previously applied) patch detected`, stop: the patch doesn't match your installed version, or it is already applied. When `patch` asks `Assume -R? [n]`, answer `n`.

When the dry run is clean, run the same command without `--dry-run` to apply the patch.

The paths in the patch start at the package folder (`src/...`), so `-d` has to point at that folder. Instead of `-d`, you can `cd` into the package folder and run `patch -p1 --dry-run < /path/to/the.patch`.

To undo a patch applied this way, run the same command with `-R`.

### 4. Deploy the change in Magento

```
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:clean
```

### 5. Check the update

- In the Magento admin, go to **Stores > Configuration > Sales > Payment Methods > Amazon Pay**. The module version shows your installed version with `.1` added, for example `2.0.12.1` or `2.0.16.1`. The same version is sent to Amazon as "Plugin Version" in the order reference's custom information.
- `composer show` and `setup_module` keep the installed versions: the patch adds `.1` in code, not in `module.xml` or `composer.json`.

### Installations in `app/code`

- **From a clone of this repository:** `git pull` the [2.x](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/2.x) branch.
- **From a ZIP:** download the [2.x](https://github.com/amzn/amazon-payments-magento-2-plugin/archive/refs/heads/2.x.zip) branch again and replace the module files.
- **If you can't update**, apply `amazon-pay-and-login-magento-2-module.patch` from the folder of your version. `app/code/Amazon/Core/etc/module.xml` shows the version under `setup_version`. With the modules in `app/code/Amazon/Core`, `Login` and `Payment`, from the Magento root:
  ```
  patch -d app/code/Amazon -p2 --dry-run < amazon-pay-and-login-magento-2-module.patch
  patch -d app/code/Amazon -p2 < amazon-pay-and-login-magento-2-module.patch
  ```
  The first command only checks the patch. Run the second when the check shows no `FAILED` lines. Here the modules sit directly in `app/code/Amazon`, without `src/`, so this layout uses `-p2`.

  A copy of the 2.x branch taken between releases can show a version that isn't in the table, or code that doesn't match its version. Run the dry run with the patch from the folders `2.0.12`, `2.0.15` and `2.0.4`, in that order, and use the first one that shows no `FAILED` lines. If none of them applies, update the module files as described above.

Then run the commands from [step 4](#4-deploy-the-change-in-magento).
