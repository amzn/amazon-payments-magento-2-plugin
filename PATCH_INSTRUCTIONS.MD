## This Amazon Pay module has reached end of life. It supports Magento 2.2.6 - 2.2.11 only. Please upgrade to Magento 2.3 or later and [the current Amazon Pay module](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/master), and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) for its installation and configuration.

## Amazon Sign-in account linking update

There is a patch for every Amazon Pay version that Magento 2.2.6 - 2.2.11 bundle, and for every 2.1.x - 2.3.x version published on Packagist or GitHub, in a folder named after the Amazon Pay version:

| Amazon Pay | Published on | Came with | Folder |
|---|---|---|---|
| 2.1.0 | Magento Marketplace | Magento 2.2.6 | [`patches/2.1.0`](patches/2.1.0) |
| 2.1.2 | Magento Marketplace | Magento 2.2.7 | [`patches/2.1.2`](patches/2.1.2) |
| 2.1.3 | Magento Marketplace, Packagist and GitHub | Magento 2.2.8 | [`patches/2.1.3`](patches/2.1.3) |
| 2.1.4 | Packagist and GitHub | installed separately | [`patches/2.1.4`](patches/2.1.4) |
| 2.2.14 | Magento Marketplace | Magento 2.2.9 | [`patches/2.2.14`](patches/2.2.14) |
| 2.2.16 | Packagist and GitHub | installed separately | [`patches/2.2.16`](patches/2.2.16) |
| 2.2.18 | Magento Marketplace | Magento 2.2.10 | [`patches/2.2.18`](patches/2.2.18) |
| 2.3.1 | Magento Marketplace, Packagist and GitHub | Magento 2.2.11 and Adobe Commerce 2.2.12, a new installation of Magento 2.2.4 - 2.2.5, or an [earlier update](#earlier-updates) | [`patches/2.3.1`](patches/2.3.1) |

Use the folder of the Amazon Pay version you have installed, not the one of your Magento version. `composer show amzn/amazon-pay-module` shows your installed version. If you applied one of the [earlier updates](#earlier-updates), use [`patches/2.3.1`](patches/2.3.1) instead. On Amazon Pay 2.0.x (Magento 2.2.4 and 2.2.5), use the [2.x branch instructions](https://github.com/amzn/amazon-payments-magento-2-plugin/blob/2.x/PATCH_INSTRUCTIONS.MD) instead. If you installed Amazon Pay from GitHub or Packagist, see [Installations from GitHub](#installations-from-github).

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

Add the patches to the `extra` section of your Magento `composer.json`. **Change the folder name in each URL (`2.3.1` in the example) and the label (`Amazon Pay 2.3.1`) to your installed version.** For example, on Magento 2.2.9 use `2.2.14`:

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patches": {
            "amzn/amazon-pay-and-login-with-amazon-core-module": {
                "Amazon Pay 2.3.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/2.1.x/patches/2.3.1/amazon-pay-and-login-with-amazon-core-module.patch"
            },
            "amzn/login-with-amazon-module": {
                "Amazon Pay 2.3.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/2.1.x/patches/2.3.1/login-with-amazon-module.patch"
            },
            "amzn/amazon-pay-module": {
                "Amazon Pay 2.3.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/2.1.x/patches/2.3.1/amazon-pay-module.patch"
            }
        }
    }
```

Apply all three patches. A patch from another version's folder doesn't match your files, and Composer stops with `Cannot apply patch`.

### 3. Apply the patches

```
composer -v install
composer update --lock
```

#### Applying the patches without `composer-patches`

You can also apply the patches with the `patch` utility directly. Composer puts the original files back the next time it reinstalls the package (for example on `composer install` from a clean `vendor`, or a Magento upgrade). Use this only to check a patch, or when you re-apply it after every Composer run.

Download the three patch files from the folder of your version (for example [patches/2.3.1](patches/2.3.1)) into the Magento root, then check that each one applies. `--dry-run` changes no files:

```
patch -d vendor/amzn/amazon-pay-and-login-with-amazon-core-module -p1 --dry-run < amazon-pay-and-login-with-amazon-core-module.patch
patch -d vendor/amzn/login-with-amazon-module -p1 --dry-run < login-with-amazon-module.patch
patch -d vendor/amzn/amazon-pay-module -p1 --dry-run < amazon-pay-module.patch
```

Each command lists the files it would patch. If any line says `FAILED` or `Reversed (or previously applied) patch detected`, stop: the patch doesn't match your installed version, or it is already applied. When `patch` asks `Assume -R? [n]`, answer `n`.

When all three dry runs are clean, run the same commands without `--dry-run` to apply the patches.

The paths in each patch start at the package folder, so `-d` has to point at that folder. Instead of `-d`, you can `cd` into the package folder and run `patch -p1 --dry-run < /path/to/the.patch`.

To undo a patch applied this way, run the same command with `-R`.

### 4. Deploy the change in Magento

```
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:clean
```

### 5. Check the update

- In the Magento admin, go to **Stores > Configuration > Sales > Payment Methods > Amazon Pay**. The module version shows your installed version with `.1` added, for example `2.2.14.1` or `2.3.1.1`. The same version is sent to Amazon as "Plugin Version" in the order reference's custom information.
- `setup_module` and `composer show` keep the installed version: the patch adds `.1` in code, not in `module.xml` or `composer.json`.

### Installations from GitHub

- **Installed in `app/code`** from a clone of this repository: `git pull` the [2.1.x](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/2.1.x) branch.
- **Installed in `app/code`** from a ZIP: download the [2.1.x](https://github.com/amzn/amazon-payments-magento-2-plugin/archive/refs/heads/2.1.x.zip) branch again and replace the module files.
- **Installed with Composer outside the Magento bundle**: `composer update amzn/amazon-pay-and-login-magento-2-module`.

If you can't update, use the patch for your GitHub version. Unlike the bundled patches, it is one file for the whole repository, `amazon-pay-and-login-magento-2-module.patch`, with paths starting at `src/`. Take it from the folder of your version in the [table above](#amazon-sign-in-account-linking-update): every version published on Packagist or GitHub has it.

`composer show amzn/amazon-pay-and-login-magento-2-module` shows your version. In `app/code`, `app/code/Amazon/Core/etc/module.xml` shows it under `setup_version`.

- **With Composer**: add it under your package name (the one `composer show` lists, for example `amzn/amazon-pay-and-login-magento-2-module`), as in [step 2](#2-add-the-patches-to-composerjson), with your version in the folder name and the label.
- **In `app/code`**, with the modules in `app/code/Amazon/Core`, `Login` and `Payment`, from the Magento root:
  ```
  patch -d app/code/Amazon -p2 --dry-run < amazon-pay-and-login-magento-2-module.patch
  patch -d app/code/Amazon -p2 < amazon-pay-and-login-magento-2-module.patch
  ```
  The first command only checks the patch. Run the second when the check shows no `FAILED` lines. Here the paths start at `src/`, so this layout uses `-p2`.

Then run the commands from [step 4](#4-deploy-the-change-in-magento).

## Earlier updates

These instructions update the bundled module to release 2.3.1. You don't need them for the account linking update: on a bundled version, use the folder of that version from the [table above](#amazon-sign-in-account-linking-update).

If you already applied one of them, your module files are 2.3.1, but `composer show` still shows the bundled version. Use [`patches/2.3.1`](patches/2.3.1), not the folder of the bundled version: its patches are made for the bundled files and can fail on 2.3.1 files. Keep the earlier patches in `composer.json` and add the 2.3.1 patches after them, under the same package names. composer-patches applies them in that order. The example is for the update from 2.2.18:

```
        "patches": {
            "amzn/amazon-pay-and-login-with-amazon-core-module": {
                "2.2.18->2.3.1": "https://raw.githubusercontent.com/bear-mmartin/patchmatrix/master/patches/Magento2.2/amzn/amazon-pay-and-login-with-amazon-core-module/2.2.18-2.3.1.patch",
                "Amazon Pay 2.3.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/2.1.x/patches/2.3.1/amazon-pay-and-login-with-amazon-core-module.patch"
            },
            "amzn/login-with-amazon-module": {
                "2.2.18->2.3.1": "https://raw.githubusercontent.com/bear-mmartin/patchmatrix/master/patches/Magento2.2/amzn/login-with-amazon-module/2.2.18-2.3.1.patch",
                "Amazon Pay 2.3.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/2.1.x/patches/2.3.1/login-with-amazon-module.patch"
            },
            "amzn/amazon-pay-module": {
                "2.2.18->2.3.1": "https://raw.githubusercontent.com/bear-mmartin/patchmatrix/master/patches/Magento2.2/amzn/amazon-pay-module/2.2.18-2.3.1.patch",
                "Amazon Pay 2.3.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/2.1.x/patches/2.3.1/amazon-pay-module.patch"
            }
        }
```

Then follow [step 3](#3-apply-the-patches) to [step 5](#5-check-the-update). The module version in the admin shows `2.3.1.1`.

- [Instructions for updating Magento 2.2.6, Amazon Pay 2.1.0 to 2.3.1](https://gist.github.com/zichicc/b8ea7dc1699a0790e7510d34a24d6315)
- [Instructions for updating Magento 2.2.7, Amazon Pay 2.1.2 to 2.3.1](https://gist.github.com/zichicc/d39e5ff1cd7ced62b7149c83c59007ea)
- [Instructions for updating Magento 2.2.8, Amazon Pay 2.1.3 to 2.3.1](https://gist.github.com/zichicc/927c21b30cacdfd3fbacaeaad7d03fc8)
- [Instructions for updating Magento 2.2.9, Amazon Pay 2.2.14 to 2.3.1](https://gist.github.com/zichicc/44ddfd3300e282ba4232714c759529ea)
- [Instructions for updating Magento 2.2.10, Amazon Pay 2.2.18 to 2.3.1](https://gist.github.com/zichicc/79b3b023c0c3f497718ec550c2be1e0f)
