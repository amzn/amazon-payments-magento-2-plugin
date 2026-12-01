## This Amazon Pay module has reached end of life. It supports Magento 2.2.6 - 2.2.11 only. Please upgrade to Magento 2.3 or later and [the current Amazon Pay module](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/master), and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) for its installation and configuration.

## Amazon Sign-in account linking update

The update is one patch, [ASD-1338.patch](patches/ASD-1338.patch), for release 1.20.0 of the `Amazon_PayV2` module. It doesn't change the version: the module still reports 1.20.0 after you apply it.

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

Find the name of your Amazon Pay package:

```
composer show | grep amzn
```

It is `amzn/amazon-payments-magento-2-plugin` if you installed the module from GitHub with `composer require amzn/amazon-payments-magento-2-plugin:dev-V2checkout-1.2.x`, or `amzn/amazon-pay-v2-magento-2-module` if you installed it from Magento Marketplace. Add the patch under that name in the `extra` section of your Magento `composer.json`. The example below is for `amzn/amazon-payments-magento-2-plugin`.

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patchLevel": {
            "amzn/amazon-payments-magento-2-plugin": "-p4"
        },
        "patches": {
            "amzn/amazon-payments-magento-2-plugin": {
                "Amazon Sign-in account linking update": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/V2checkout-1.2.x/patches/ASD-1338.patch"
            }
        }
    }
```

The paths in the patch start at the Magento root (`vendor/amzn/amazon-pay-v2-magento-2-module/src/PayV2/...`), so `patchLevel` tells `composer-patches` to strip the first four parts and apply the patch from `src/PayV2/...` inside the package folder.

### 3. Apply the patch

```
composer -v install
composer update --lock
```

#### Applying the patch without `composer-patches`

You can also apply the patch with the `patch` utility directly. Composer puts the original files back the next time it reinstalls the package (for example on `composer install` from a clean `vendor`, or a Magento upgrade). Use this only to check the patch, or when you re-apply it after every Composer run.

Download [ASD-1338.patch](patches/ASD-1338.patch) into the Magento root, then check that it applies. `--dry-run` changes no files. Replace `amazon-payments-magento-2-plugin` with your package folder in `vendor/amzn`:

```
patch -d vendor/amzn/amazon-payments-magento-2-plugin -p4 --dry-run < ASD-1338.patch
```

The command lists the files it would patch. If any line says `FAILED` or `Reversed (or previously applied) patch detected`, stop: the patch doesn't match your installed version, or it is already applied. When `patch` asks `Assume -R? [n]`, answer `n`.

When the dry run is clean, run the same command without `--dry-run` to apply the patch.

To undo a patch applied this way, run the same command with `-R`.

### 4. Deploy the change in Magento

```
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:clean
```

### 5. Check the update

- The patch adds a new file, `src/PayV2/Model/SignInState.php`, inside the package folder (for example `vendor/amzn/amazon-payments-magento-2-plugin/src/PayV2/Model/SignInState.php`, or `app/code/Amazon/PayV2/Model/SignInState.php`). If it is there, the patch is applied.
- In the Magento admin, **Stores > Configuration > Sales > Payment Methods > Amazon Pay** still shows module version 1.20.0, and "Plugin Version" in the payload sent to Amazon stays `1.20.0 (v2)`: the patch doesn't change the version.

### Installations from GitHub

- **Installed in `app/code`** from a clone of this repository: `git pull` the [V2checkout-1.2.x](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/V2checkout-1.2.x) branch.
- **Installed in `app/code`** from a ZIP: download the [V2checkout-1.2.x](https://github.com/amzn/amazon-payments-magento-2-plugin/archive/refs/heads/V2checkout-1.2.x.zip) branch again and replace the module files.

If you can't update, apply the patch to the module in `app/code/Amazon/PayV2`. From the Magento root:

```
patch -d app/code/Amazon -p5 --dry-run < ASD-1338.patch
patch -d app/code/Amazon -p5 < ASD-1338.patch
```

The first command only checks the patch. Run the second when the check shows no `FAILED` lines. In this layout the patch paths are applied from `PayV2/...`, so it uses `-p5`.

Then run the commands from [step 4](#4-deploy-the-change-in-magento).
