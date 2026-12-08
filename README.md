## PHP cookies

Helper class to easily and safely work with cookies.

- [License](#license)
- [Author](#author)
- [Requirements](#requirements)
- [Installation](#installation)
- [Tests](#tests)
- [Usage](#usage)

## License

This project is open source and available under the [MIT License](LICENSE).

## Author

<img src="https://cdn1.onbayfront.com/bfm/brand/bfm-logo.svg" alt="Bayfront Media" width="250" />

- [Bayfront Media homepage](https://www.bayfrontmedia.com?utm_source=github&amp;utm_medium=direct)
- [Bayfront Media GitHub](https://github.com/bayfrontmedia)

## Requirements

- PHP `^8.0` (Tested up to `8.5`)
- Partitioned cookies require PHP `8.5`

## Installation

```shell
composer require bayfrontmedia/php-cookies
```

## Tests

```shell
composer install
composer test
composer analyse
```

## Usage

- [get](#get)
- [has](#has)
- [set](#set)
- [forget](#forget)
- [forgetAll](#forgetall)

<hr />

### get

**Description:**

Returns value of single `$_COOKIE` array key or entire array, with optional default value.

Cookie values are supplied by the client and should always be validated.

**Parameters:**

- `$key = NULL` (string|null)
- `$default = NULL` (mixed): Default value to return if the array key is not found

**Returns:**

- (mixed)

**Example:**

```php
use Bayfront\Cookies\Cookie;

print_r(Cookie::get());
```

<hr />

### has

**Description:**

Checks if `$_COOKIE` array key exists.

**Parameters:**

- `$key` (string)

**Returns:**

- (bool)

**Example:**

```php
use Bayfront\Cookies\Cookie;

if (Cookie::has('cart_id')) {
    // Do something
}
```

<hr />

### set

**Description:**

Creates a cookie.

Returns `false` without sending the cookie if headers have already been sent, 
or if the options would cause the cookie to be rejected by the browser:

- `$same_site` is not `None`, `Lax`, `Strict` (case-insensitive) or an empty string (which omits the attribute)
- `$same_site` is `None` and `$secure` is `false`
- `$partitioned` is `true` and `$secure` is `false`, or PHP is older than `8.5`
- The name begins with `__Secure-` and `$secure` is `false`
- The name begins with `__Host-` and `$secure` is `false`, `$path` is not `/` or `$domain` is not empty

The `Cookie::SAME_SITE_LAX`, `Cookie::SAME_SITE_STRICT` and `Cookie::SAME_SITE_NONE` 
constants can be used for `$same_site`.

See: [https://www.php.net/manual/en/function.setcookie.php](https://www.php.net/manual/en/function.setcookie.php)

**Parameters:**

- `$name` (string): Cookie name
- `$value` (string): Cookie value
- `$minutes = 0` (int): Minutes from now until the cookie expires. `0` expires at the end of the session, 
  and a negative value deletes the cookie
- `$path = '/'` (string): Path on the server in which the cookie will be available
- `$domain = ''` (string): Domain/subdomain that the cookie is available to
- `$secure = true` (bool): Transmit the cookie only over a secure https connection
- `$http_only = true` (bool): Accessible only through the http protocol
- `$same_site = 'Lax'` (string): Acceptable values of `None`, `Lax` or `Strict`
- `$partitioned = false` (bool): Partitioned (CHIPS) cookie. Requires PHP `8.5` and `$secure`

**Returns:**

- (bool)

**Example:**

```php
use Bayfront\Cookies\Cookie;

Cookie::set('cart_id', 'abc123', 60);
```

<hr />

### forget

**Description:**

Removes validity of cookie.

**Parameters:**

- `$name` (string)
- `$path = '/'` (string): Path on the server for the cookie to be removed
- `$domain = ''` (string): Same value that the cookie was set with
- `$secure = true` (bool): Same value that the cookie was set with
- `$http_only = true` (bool): Same value that the cookie was set with
- `$same_site = 'Lax'` (string): Same value that the cookie was set with. Acceptable values of `None`, `Lax` or `Strict`
- `$partitioned = false` (bool): Same value that the cookie was set with

**Returns:**

- (bool): Whether the expired cookie was sent to the browser. The cookie is removed from `$_COOKIE` either way.

**Example:**

```php
use Bayfront\Cookies\Cookie;

Cookie::forget('cart_id');
```

<hr />

### forgetAll

**Description:**

Removes the validity of all cookies.

Every cookie sent with the request is expired, including cookies set by other applications on the same domain. 
Array cookies (e.g. `prefs[theme]`) are expired individually.

NOTE: This will not delete cookies set with a different path, domain, secure, http_only, 
same_site or partitioned value than those given.

**Parameters:**

- `$path = '/'` (string)
- `$domain = ''` (string)
- `$secure = true` (bool)
- `$http_only = true` (bool)
- `$same_site = 'Lax'` (string)
- `$partitioned = false` (bool)

**Returns:**

- (void)

**Example:**

```php
use Bayfront\Cookies\Cookie;

Cookie::forgetAll();
```
