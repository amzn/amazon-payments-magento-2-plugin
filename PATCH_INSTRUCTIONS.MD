## This Amazon Pay module has been deprecated and [will be removed in Magento 2.5.0](https://devdocs-beta.magento.com/guides/v2.4/release-notes/commerce-2-4-2.html#vendor-developed-extensions). Please download [the new module from Magento Marketplace](https://marketplace.magento.com/amzn-amazon-pay-magento-2-module.html) and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) out for its installation and configuration.

## Amazon Sign-in account linking update

There is a patch for every Amazon Pay 4.x release (pre-releases excluded) published on Magento Marketplace (`repo.magento.com`), Packagist or GitHub, in a folder named after the Amazon Pay version:

| Amazon Pay | Published on | Came with | Folder |
|---|---|---|---|
| 4.0.0 | Packagist and GitHub | installed separately | [`patches/4.0.0`](patches/4.0.0) |
| 4.0.1 | Packagist and GitHub | installed separately | [`patches/4.0.1`](patches/4.0.1) |
| 4.0.2 | Magento Marketplace, Packagist and GitHub | Magento 2.4.0, 2.4.0-p1 | [`patches/4.0.2`](patches/4.0.2) |
| 4.0.3 | Packagist and GitHub | installed separately | [`patches/4.0.3`](patches/4.0.3) |
| 4.0.4 | Magento Marketplace, Packagist and GitHub | Magento 2.4.1, 2.4.1-p1 | [`patches/4.0.4`](patches/4.0.4) |
| 4.1.0 | Packagist and GitHub | installed separately | [`patches/4.1.0`](patches/4.1.0) |
| 4.1.1 | Packagist and GitHub | installed separately | [`patches/4.1.1`](patches/4.1.1) |
| 4.1.2 | Packagist and GitHub | installed separately | [`patches/4.1.2`](patches/4.1.2) |
| 4.1.3 | Packagist and GitHub | installed separately | [`patches/4.1.3`](patches/4.1.3) |
| 4.1.4 | Packagist and GitHub | installed separately | [`patches/4.1.4`](patches/4.1.4) |
| 4.2.0 | Magento Marketplace, Packagist and GitHub | Magento 2.4.2, 2.4.2-p1, or an [earlier update](#earlier-updates) | [`patches/4.2.0`](patches/4.2.0) |
| 4.2.0-p1 | Magento Marketplace | Magento 2.4.2-p2 | [`patches/4.2.0-p1`](patches/4.2.0-p1) |
| 4.2.1 | Magento Marketplace and the 4.0.x branch on GitHub | Magento 2.4.3 | [`patches/4.2.1`](patches/4.2.1) |
| 4.2.2 | Magento Marketplace | Magento 2.4.3-p1, 2.4.3-p2, 2.4.3-p3 | [`patches/4.2.2`](patches/4.2.2) |

Magento 2.4.4 and later don't bundle this module. Use the folder of the Amazon Pay version you have installed, not the one of your Magento version. `composer show amzn/amazon-pay-module` shows your installed version. If you applied one of the [earlier updates](#earlier-updates), use [`patches/4.2.0`](patches/4.2.0) instead. If you installed Amazon Pay from GitHub or Packagist, see [Installations from GitHub](#installations-from-github).

### 1. Install the patch tools

Make sure the `patch` utility is installed on your server:
- Debian based Linux distributions: `apt install patch`
- Red Hat based Linux distributions: `yum install patch`

Install `composer-patches`:

```
composer require cweagans/composer-patches
```

### 2. Add the patches to `composer.json`

Add the patches to the `extra` section of your Magento `composer.json`. **Change the folder name in each URL (`4.2.1` in the example) and the label (`Amazon Pay 4.2.1`) to your installed version.** For example, on Magento 2.4.1 use `4.0.4`:

```
    "extra": {
        "composer-exit-on-patch-failure": true,
        "patches": {
            "amzn/amazon-pay-and-login-with-amazon-core-module": {
                "Amazon Pay 4.2.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/4.0.x/patches/4.2.1/amazon-pay-and-login-with-amazon-core-module.patch"
            },
            "amzn/login-with-amazon-module": {
                "Amazon Pay 4.2.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/4.0.x/patches/4.2.1/login-with-amazon-module.patch"
            },
            "amzn/amazon-pay-module": {
                "Amazon Pay 4.2.1": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/4.0.x/patches/4.2.1/amazon-pay-module.patch"
            }
        }
    }
```

Apply all three patches, all from the folder of your version. Each patch is made for the files of its version: a patch from another folder can fail with `Cannot apply patch`.

### 3. Apply the patches

```
composer -v install
composer update --lock
```

#### Applying the patches without `composer-patches`

You can also apply the patches with the `patch` utility directly. Composer puts the original files back the next time it reinstalls the package (for example on `composer install` from a clean `vendor`, or a Magento upgrade). Use this only to check a patch, or when you re-apply it after every Composer run.

Download the three patch files from the folder of your version (for example [patches/4.2.1](patches/4.2.1)) into the Magento root, then check that each one applies. `--dry-run` changes no files:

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

- In the Magento admin, go to **Stores > Configuration > Sales > Payment Methods > Amazon Pay**. The module version shows your installed version with `.1` added, for example `4.0.4.1` or `4.2.1.1`. The same version is sent to Amazon as "Plugin Version" in the order reference's custom information.
- `setup_module` and `composer show` keep the installed version: the patch adds `.1` in code, not in `module.xml` or `composer.json`.

### Installations from GitHub

- **Installed in `app/code`** from a clone of this repository: `git pull` the [4.0.x](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/4.0.x) branch.
- **Installed in `app/code`** from a ZIP: download the [4.0.x](https://github.com/amzn/amazon-payments-magento-2-plugin/archive/refs/heads/4.0.x.zip) branch again and replace the module files.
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

These instructions update the bundled module to release 4.2.0. You don't need them for the account linking update: on a bundled version, use the folder of that version from the [table above](#amazon-sign-in-account-linking-update).

If you already applied one of them, your module files are 4.2.0, but `composer show` still shows the bundled version. Use [`patches/4.2.0`](patches/4.2.0), not the folder of the bundled version: its patches are made for the bundled files and can fail on 4.2.0 files. Keep the earlier patches in `composer.json` and add the 4.2.0 patches after them, under the same package names. composer-patches applies them in that order. The example is for the update from 4.0.4:

```
        "patches": {
            "amzn/amazon-pay-and-login-with-amazon-core-module": {
                "4.0.4->4.2.0": "https://raw.githubusercontent.com/bear-mmartin/patchmatrix/master/patches/Magento2.4/amzn/amazon-pay-and-login-with-amazon-core-module/4.0.4-4.2.0.patch",
                "Amazon Pay 4.2.0": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/4.0.x/patches/4.2.0/amazon-pay-and-login-with-amazon-core-module.patch"
            },
            "amzn/login-with-amazon-module": {
                "4.0.4->4.2.0": "https://raw.githubusercontent.com/bear-mmartin/patchmatrix/master/patches/Magento2.4/amzn/login-with-amazon-module/4.0.4-4.2.0.patch",
                "Amazon Pay 4.2.0": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/4.0.x/patches/4.2.0/login-with-amazon-module.patch"
            },
            "amzn/amazon-pay-module": {
                "4.0.4->4.2.0": "https://raw.githubusercontent.com/bear-mmartin/patchmatrix/master/patches/Magento2.4/amzn/amazon-pay-module/4.0.4-4.2.0.patch",
                "Amazon Pay 4.2.0": "https://raw.githubusercontent.com/amzn/amazon-payments-magento-2-plugin/4.0.x/patches/4.2.0/amazon-pay-module.patch"
            }
        }
```

Then follow [step 3](#3-apply-the-patches) to [step 5](#5-check-the-update). The module version in the admin shows `4.2.0.1`.

- [Instructions for updating Magento 2.4.0, Amazon Pay 4.0.2 to **Latest Release**](https://gist.github.com/zichicc/3819e6e7ca645c9d592c35f9cc0046c6)
- [Instructions for updating Magento 2.4.1, Amazon Pay 4.0.4 to **Latest Release**](https://gist.github.com/zichicc/35153459a02eda77c52312de8a27329f)
