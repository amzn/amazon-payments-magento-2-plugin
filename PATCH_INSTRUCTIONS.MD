## This Amazon Pay module has been deprecated and [will be removed in Magento 2.5.0](https://devdocs-beta.magento.com/guides/v2.4/release-notes/commerce-2-4-2.html#vendor-developed-extensions). Please download [the new module from Magento Marketplace](https://marketplace.magento.com/amzn-amazon-pay-magento-2-module.html) and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) out for its installation and configuration.

## Amazon Sign-in account linking update


### 1. Install the patch tools

Make sure the `patch` utility is installed on your server:
- Debian based Linux distributions: `apt install patch`
- Red Hat based Linux distributions: `yum install patch`

Install `composer-patches`:

```
composer require cweagans/composer-patches
```

### 3. Add the patches to `composer.json`

Add the patches for your bundled version to the `extra` section of your Magento `composer.json`. The example below is for Magento 2.3.7-p4.

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patches": {
            "amzn/amazon-pay-and-login-with-amazon-core-module": {
                "Amazon Pay 3.9.1.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/3.0.x/patches/3.9.1.1/amazon-pay-and-login-with-amazon-core-module.patch"
            },
            "amzn/login-with-amazon-module": {
                "Amazon Pay 3.9.1.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/3.0.x/patches/3.9.1.1/login-with-amazon-module.patch"
            },
            "amzn/amazon-pay-module": {
                "Amazon Pay 3.9.1.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/3.0.x/patches/3.9.1.1/amazon-pay-module.patch"
            }
        }
    }
```

Apply all three patches.

### 4. Apply the patches

```
composer -v install
composer update --lock
```

#### Applying the patches without `composer-patches`

You can also apply the patches with the `patch` utility directly. Composer puts the original files back the next time it reinstalls the package (for example on `composer install` from a clean `vendor`, or a Magento upgrade). Use this only to check a patch, or when you re-apply it after every Composer run.

Download the three patch files for your bundled version into the Magento root, then check that each one applies. `--dry-run` changes no files:

```
patch -d vendor/amzn/amazon-pay-and-login-with-amazon-core-module -p1 --dry-run < amazon-pay-and-login-with-amazon-core-module.patch
patch -d vendor/amzn/login-with-amazon-module -p1 --dry-run < login-with-amazon-module.patch
patch -d vendor/amzn/amazon-pay-module -p1 --dry-run < amazon-pay-module.patch
```

Each command lists the files it would patch. If any line says `FAILED` or `Reversed (or previously applied) patch detected`, stop: the patch doesn't match your installed version, or it is already applied. When `patch` asks `Assume -R? [n]`, answer `n`.

When all three dry runs are clean, run the same commands without `--dry-run` to apply the patches.

The paths in each patch start at the package folder, so `-d` has to point at that folder. Instead of `-d`, you can `cd` into the package folder and run `patch -p1 --dry-run < /path/to/the.patch`.

To undo a patch applied this way, run the same command with `-R`.

### 5. Deploy the change in Magento

```
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:clean
```

`setup:upgrade` is required because the update raises the module version. Until it runs, Magento shows "Please upgrade your database".

### 6. Check the update

- In the Magento admin, go to **Stores > Configuration > Sales > Payment Methods > Amazon Pay**. The module version shows the updated version, for example `3.9.1.1`.
- All three modules show the updated version:
  ```
  SELECT module, schema_version, data_version FROM setup_module WHERE module LIKE 'Amazon\_%';
  ```

### Installations from GitHub

- **Installed in `app/code`** from a clone of this repository: `git pull` the [3.0.x](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/3.0.x) branch.
- **Installed in `app/code`** from a ZIP: download the [3.0.x](https://github.com/amzn/amazon-payments-magento-2-plugin/archive/refs/heads/3.0.x.zip) branch again and replace the module files.
- **Installed with Composer outside the Magento bundle**: `composer update amzn/amazon-pay-and-login-magento-2-module`.

If you can't update, a patch for the latest GitHub version, 3.9.1, raises it to 3.9.1.1: [3.9.1](patches/3.9.1). Unlike the bundled patches, it is one file for the whole repository, with paths starting at `src/`.
- **With Composer**: add it under your package name (the one `composer show` lists, for example `amzn/amazon-pay-and-login-magento-2-module`), as in [step 3](#3-add-the-patches-to-composerjson).
- **In `app/code`**, with the modules in `app/code/Amazon/Core`, `Login` and `Payment`, from the Magento root:
  ```
  patch -d app/code/Amazon -p2 --dry-run < amazon-pay-and-login-magento-2-module.patch
  patch -d app/code/Amazon -p2 < amazon-pay-and-login-magento-2-module.patch
  ```
  The first command only checks the patch. Run the second when the check shows no `FAILED` lines. Here the paths start at `src/`, so this layout uses `-p2`.

Then run the commands from [step 5](#5-deploy-the-change-in-magento).

## Earlier updates

These instructions update the bundled module to release 3.8.0. They are kept for reference: apply the [Amazon Sign-in account linking update](#amazon-sign-in-account-linking-update) on top of them.

- [Instructions for updating Magento 2.3.0, Amazon Pay 3.0.0 to 3.8.0](https://gist.github.com/zichicc/934438b59a0894b68fdb79f56a98dd00)
- [Instructions for updating Magento 2.3.1, Amazon Pay 3.1.4 to 3.8.0](https://gist.github.com/zichicc/1187fd850c8f865c90bfd8c79496be3a)
- [Instructions for updating Magento 2.3.2, Amazon Pay 3.2.9 to 3.8.0](https://gist.github.com/zichicc/7a2d4f18dbecf93ee3ff10aac8e0ac37)
- [Instructions for updating Magento 2.3.3, Amazon Pay 3.2.13 to 3.8.0](https://gist.github.com/zichicc/bc44b914badac1f53b6005a262298ee8)
- [Instructions for updating Magento 2.3.4, Amazon Pay 3.3.1 to 3.8.0](https://gist.github.com/zichicc/79831e03451e17c491fb8cd7dc20b6f8)
- [Instructions for updating Magento 2.3.5 and 2.3.5-p1, Amazon Pay 3.4.1 to 3.8.0](https://gist.github.com/zichicc/7d0d76b541070c3cdea77554c391c571)
- [Instructions for updating Magento 2.3.5-p2, Amazon Pay 3.4.1-p2 to 3.8.0](https://gist.github.com/zichicc/aafb15d6aa397cdf17c3a2e832ece0fb)
- [Instructions for updating Magento 2.3.6, Amazon Pay 3.4.1-p3 to 3.8.0](https://gist.github.com/zichicc/777bdfc834b357fb5ab72b3cf5d35d6d)
