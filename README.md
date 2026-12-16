# Magento 2 WebAPI Logger (REST)

A Magento module for logging all REST API requests as text files in var/log/webapi_rest/ folder.

## Installation steps

1. Get the module via composer
   ```
   composer require "vladflonta/magento2-webapi-log":"~0"
   ```

   or via git
   ```
   git clone https://github.com/vladflonta/magento2-webapi-log app/code/VladFlonta/WebApiLog
   ```

2. Enable module

```
bin/magento module:enable VladFlonta_WebApiLog
bin/magento setup:upgrade
```

## Usage

The modules logs requests to subfolders in the `var/log/webapi_rest` according to the REST route.

Example: var/log/webapi_rest/integration/admin/token/20181213_082324.log

Remark: Auth requests do not contain body / response to avoid a security breach.

The `Authorization`, `Cookie` and `Set-Cookie` headers are logged masked: the first and last character
around the SHA256 hash of the value, keeping the auth scheme, e.g. `Bearer e<SHA256:9f86d0…>Q`.
This is enough to tell whether two requests used the same token without exposing it.

Each log file starts with `<?php exit; ?>`, so the logged request data is not executed if a log file is
ever included as PHP.

## Tests

Run the unit tests from the Magento root:

```
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist vendor/vladflonta/magento2-webapi-log/Test/Unit
```


## License

This project is licensed under the [Open Software License (OSL 3.0)](http://opensource.org/licenses/osl-3.0.php)
