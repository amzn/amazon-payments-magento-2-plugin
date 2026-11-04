## This Amazon Pay module has reached end of life. It supports Magento 2.2.6 - 2.2.11 only. Please upgrade to Magento 2.3 or later and [the current Amazon Pay module](https://github.com/amzn/amazon-payments-magento-2-plugin/tree/master), and check the [User Guide](https://amzn.github.io/amazon-payments-magento-2-plugin/overview.html#whats-new) for its installation and configuration.

## Amazon Sign-in account linking update

There is a patch for every Amazon Pay version that Magento 2.2.6 - 2.2.11 bundle, in a folder named after the Amazon Pay version:

| Magento | Bundled Amazon Pay | Folder |
|---|---|---|
| 2.2.6 | 2.1.0 | [`patches/2.1.0`](patches/2.1.0) |
| 2.2.7 | 2.1.2 | [`patches/2.1.2`](patches/2.1.2) |
| 2.2.8 | 2.1.3 | [`patches/2.1.3`](patches/2.1.3) |
| 2.2.9 | 2.2.14 | [`patches/2.2.14`](patches/2.2.14) |
| 2.2.10 | 2.2.18 | [`patches/2.2.18`](patches/2.2.18) |
| 2.2.11 | 2.3.1 | [`patches/2.3.1`](patches/2.3.1) |

Use the folder of the Amazon Pay version you have installed, not the one of your Magento version. If you updated Amazon Pay with the [earlier instructions](#earlier-updates), you have 2.3.1. `composer show amzn/amazon-pay-module` shows your installed version. On Amazon Pay 2.0.x (Magento 2.2.4 and 2.2.5), use the [2.x branch instructions](https://github.com/amzn/amazon-payments-magento-2-plugin/blob/2.x/PATCH_INSTRUCTIONS.MD) instead. If you installed Amazon Pay from GitHub or Packagist, see [Installations from GitHub](#installations-from-github).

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

If you can't update, use the patch for your GitHub version. Unlike the bundled patches, it is one file for the whole repository, `amazon-pay-and-login-magento-2-module.patch`, with paths starting at `src/`:

| Amazon Pay | Folder |
|---|---|
| 2.1.3 | [`patches/2.1.3`](patches/2.1.3) |
| 2.1.4 | [`patches/2.1.4`](patches/2.1.4) |
| 2.2.16 | [`patches/2.2.16`](patches/2.2.16) |
| 2.3.1 | [`patches/2.3.1`](patches/2.3.1) |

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

These instructions update the bundled module to release 2.3.1. They are kept for reference.

- [Instructions for updating Magento 2.2.6, Amazon Pay 2.1.0 to 2.3.1](https://gist.github.com/christianzichichi/b8ea7dc1699a0790e7510d34a24d6315)
- [Instructions for updating Magento 2.2.7, Amazon Pay 2.1.2 to 2.3.1](https://gist.github.com/christianzichichi/d39e5ff1cd7ced62b7149c83c59007ea)
- [Instructions for updating Magento 2.2.8, Amazon Pay 2.1.3 to 2.3.1](https://gist.github.com/christianzichichi/927c21b30cacdfd3fbacaeaad7d03fc8)
- [Instructions for updating Magento 2.2.9, Amazon Pay 2.2.14 to 2.3.1](https://gist.github.com/christianzichichi/44ddfd3300e282ba4232714c759529ea)
- [Instructions for updating Magento 2.2.10, Amazon Pay 2.2.18 to 2.3.1](https://gist.github.com/christianzichichi/79b3b023c0c3f497718ec550c2be1e0f)
