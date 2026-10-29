## This Amazon Pay module has reached end of life. It supports Magento 2.1.0 - 2.2.3 only. Please upgrade to Magento 2.3 or later and [the current Amazon Pay module](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/master), and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) for its installation and configuration.

## Amazon Sign-in account linking update

This patch updates Amazon Pay 1.3.0, the latest release of this branch, to 1.3.0.1. `composer show amzn/amazon-pay-and-login-magento-2-module` shows your installed version. On Amazon Pay 2.0.x, use the [2.x branch instructions](https://github.com/amzn/amazon-payments-magento-2-plugin/blob/2.x/PATCH_INSTRUCTIONS.MD) instead, and on 2.1.0 or later the [2.1.x branch instructions](https://github.com/amzn/amazon-payments-magento-2-plugin/blob/2.1.x/PATCH_INSTRUCTIONS.MD).

Amazon Pay 1.3.0 is one package, `amzn/amazon-pay-and-login-magento-2-module`, with all three modules (`Amazon_Core`, `Amazon_Login` and `Amazon_Payment`) in its `src/` folder. So there is one patch for all of them: [amazon-pay-and-login-magento-2-module.patch](patches/1.3.0/amazon-pay-and-login-magento-2-module.patch). Its paths start at `src/`.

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

Add the patch to the `extra` section of your Magento `composer.json`, under the package name `amzn/amazon-pay-and-login-magento-2-module`:

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patches": {
            "amzn/amazon-pay-and-login-magento-2-module": {
                "Amazon Pay 1.3.0": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/1.x/patches/1.3.0/amazon-pay-and-login-magento-2-module.patch"
            }
        }
    }
```

Use this package name. composer-patches only patches packages that are installed, and on 1.3.0 the modules aren't installed as separate packages, so an entry under any other name is skipped without an error.

### 3. Apply the patch

```
composer -v install
composer update --lock
```

The output shows `Applying patches for amzn/amazon-pay-and-login-magento-2-module` with the patch URL, and Composer writes `vendor/amzn/amazon-pay-and-login-magento-2-module/PATCHES.txt`.

#### Applying the patch without `composer-patches`

You can also apply the patch with the `patch` utility directly. Composer puts the original files back the next time it reinstalls the package (for example on `composer install` from a clean `vendor`, or a Magento upgrade). Use this only to check the patch, or when you re-apply it after every Composer run.

Download [amazon-pay-and-login-magento-2-module.patch](patches/1.3.0/amazon-pay-and-login-magento-2-module.patch) into the Magento root, then check that it applies. `--dry-run` changes no files:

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

- In the Magento admin, go to **Stores > Configuration > Sales > Payment Methods > Amazon Pay**. The module version shows `1.3.0.1`. The same version is sent to Amazon as "Plugin Version" in the order reference's custom information.
- `composer show` keeps 1.3.0 and `setup_module` keeps the `module.xml` versions: the patch adds `.1` in code, not in `module.xml` or `composer.json`.

### Installations in `app/code`

- **From a clone of this repository:** `git pull` the [1.x](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/1.x) branch.
- **From a ZIP:** download the [1.x](https://github.com/amzn/amazon-payments-magento-2-plugin/archive/refs/heads/1.x.zip) branch again and replace the module files.
- **If you can't update**, apply the same patch. With the modules in `app/code/Amazon/Core`, `Login` and `Payment`, from the Magento root:
  ```
  patch -d app/code/Amazon -p2 --dry-run < amazon-pay-and-login-magento-2-module.patch
  patch -d app/code/Amazon -p2 < amazon-pay-and-login-magento-2-module.patch
  ```
  The first command only checks the patch. Run the second when the check shows no `FAILED` lines. Here the modules sit directly in `app/code/Amazon`, without `src/`, so this layout uses `-p2`.

Then run the commands from [step 4](#4-deploy-the-change-in-magento).
