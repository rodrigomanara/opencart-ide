[![Latest Stable Version](https://poser.pugx.org/rmanara/opencart_ide/v/stable)](https://packagist.org/packages/rmanara/opencart_ide)
[![Total Downloads](https://poser.pugx.org/rmanara/opencart_ide/downloads)](https://packagist.org/packages/rmanara/opencart_ide)
[![License](https://poser.pugx.org/rmanara/opencart_ide/license)](https://packagist.org/packages/rmanara/opencart_ide)
[![Latest Unstable Version](https://poser.pugx.org/rmanara/opencart_ide/v/unstable)](https://packagist.org/packages/rmanara/opencart_ide)
# opencart-ide

IDE autocompletion for the magic properties of OpenCart (`$this->db`, `$this->cart`, `$this->model_catalog_product`...).

It adds `@property` tags to the docblocks of `system/engine/controller.php` and `system/engine/model.php`. Only the docblocks change, and running it again refreshes the tags.

| opencart_ide | OpenCart                              | PHP      |
|--------------|---------------------------------------|----------|
| 2.x          | 4.x (tested with 4.1.0.4), 3.x (tested with 3.0.5.1) | >= 8.1   |
| 1.x          | 2.x, 3.x                              | >= 5.5.9 |

Do not use 1.x with OpenCart 4: it overwrites `controller.php` with an empty file.

## Install

```
composer require rmanara/opencart_ide:^2.0
```

Then add the scripts to the `composer.json` of your OpenCart project, so it runs on every install/update:

```
{
    "name": "opencart/opencart",
    ...
    "require": {
        ...
        "rmanara/opencart_ide": "^2.0"
    },
    "scripts": {
        "post-install-cmd": [
            "IDE\\Installer::Init"
        ],
        "post-update-cmd": [
            "IDE\\Installer::Init"
        ]
    }
}
```

After `composer install` you will see:

```
> IDE\Installer::Init
```

Then open any controller or model and type `$this->`.

Models are also found in OpenCart 4 extensions (`extension/<code>/...`) and in a renamed `admin` directory.
When a model exists in both admin and catalog, the property is typed with both classes.

## Tests

```
composer install
composer test
```
