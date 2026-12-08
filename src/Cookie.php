<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

declare(strict_types=1);

namespace Bayfront\Cookies;

class Cookie
{

    public const SAME_SITE_LAX = 'Lax';
    public const SAME_SITE_STRICT = 'Strict';
    public const SAME_SITE_NONE = 'None';

    /**
     * PHP version which added native support for the "partitioned" cookie option.
     */
    private const PARTITIONED_MIN_PHP_VERSION_ID = 80500;

    /**
     * Returns value of single $_COOKIE array key or entire array, with optional default value.
     *
     * NOTE: Cookie values are supplied by the client and should always be validated.
     *
     * @param string|null $key
     * @param mixed|null $default (Default value to return if the array key is not found)
     * @return mixed
     */
    public static function get(?string $key = NULL, mixed $default = NULL): mixed
    {

        if (NULL === $key) {
            return $_COOKIE;
        }

        return $_COOKIE[$key] ?? $default;

    }

    /**
     * Checks if $_COOKIE array key exists.
     *
     * @param string $key
     * @return bool
     */
    public static function has(string $key): bool
    {
        return isset($_COOKIE[$key]);
    }

    /**
     * Creates a cookie.
     *
     * Returns false without sending the cookie if headers have already been sent,
     * or if the options would cause the cookie to be rejected by the browser:
     *
     *   - $same_site is not None, Lax, Strict (case-insensitive) or an empty string
     *   - $same_site is None and $secure is false
     *   - $partitioned is true and $secure is false, or PHP < 8.5
     *   - The name begins with "__Secure-" and $secure is false
     *   - The name begins with "__Host-" and $secure is false, $path is not "/" or $domain is not empty
     *
     * @param string $name (Cookie name)
     * @param string $value (Cookie value)
     * @param int $minutes (Minutes from now until the cookie expires. 0 = end of session, < 0 = delete)
     * @param string $path (Path on the server in which the cookie will be available)
     * @param string $domain (Domain/subdomain that the cookie is available to)
     * @param bool $secure (Transmit the cookie only over a secure https connection)
     * @param bool $http_only (Accessible only through the http protocol)
     * @param string $same_site (Acceptable values of None, Lax or Strict)
     * @param bool $partitioned (Partitioned/CHIPS cookie. Requires PHP 8.5+ and $secure)
     * @return bool
     */
    public static function set(string $name, string $value, int $minutes = 0, string $path = '/', string $domain = '', bool $secure = true, bool $http_only = true, string $same_site = self::SAME_SITE_LAX, bool $partitioned = false): bool
    {

        if (self::isRejectedBySetcookie($name, $path, $domain)) {
            /*
             * setcookie() validates these arguments before checking whether headers
             * have been sent, so this throws the same ValueError as in previous versions.
             */
            setcookie($name, $value, ['path' => $path, 'domain' => $domain]);
            return false;
        }

        $same_site = self::normalizeSameSite($same_site);

        if (NULL === $same_site
            || !self::isValidOptions($name, $path, $domain, $secure, $same_site, $partitioned)) {
            return false;
        }

        if ($minutes < 0) {
            $expires = 1; // Unix epoch + 1: always in the past, regardless of clock skew
        } else if ($minutes === 0) {
            $expires = 0; // End of session
        } else {
            $expires = time() + 60 * $minutes;
        }

        $options = [
            'expires' => $expires,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'httponly' => $http_only
        ];

        if ($same_site !== '') {
            $options['samesite'] = $same_site;
        }

        if ($partitioned) {
            $options['partitioned'] = true;
        }

        if (!static::sendCookie($name, $value, $options)) {
            return false;
        }

        // Keep $_COOKIE in sync without reloading the page

        if ($minutes < 0) {
            unset($_COOKIE[$name]);
        } else {
            $_COOKIE[$name] = $value;
        }

        return true;

    }

    /**
     * Removes validity of cookie.
     *
     * The $path, $domain, $secure, $http_only, $same_site and $partitioned values
     * should match those which the cookie was set with.
     *
     * @param string $name
     * @param string $path (Path on the server for the cookie to be removed)
     * @param string $domain
     * @param bool $secure
     * @param bool $http_only
     * @param string $same_site
     * @param bool $partitioned
     * @return bool (Whether the expired cookie was sent to the browser)
     */
    public static function forget(string $name, string $path = '/', string $domain = '', bool $secure = true, bool $http_only = true, string $same_site = self::SAME_SITE_LAX, bool $partitioned = false): bool
    {
        $sent = self::set($name, '', -1, $path, $domain, $secure, $http_only, $same_site, $partitioned); // Expire in browser
        unset($_COOKIE[$name]); // Remove from script
        return $sent;
    }

    /**
     * Removes the validity of all cookies.
     *
     * Every cookie sent with the request is expired, including cookies set by other
     * applications on the same domain. Array cookies (e.g. "prefs[theme]") are
     * expired individually.
     *
     * NOTE: Cookies set with a different path, domain, secure, http_only, same_site or partitioned
     * value than those given here will not be deleted.
     *
     * @param string $path
     * @param string $domain
     * @param bool $secure
     * @param bool $http_only
     * @param string $same_site
     * @param bool $partitioned
     * @return void
     */
    public static function forgetAll(string $path = '/', string $domain = '', bool $secure = true, bool $http_only = true, string $same_site = self::SAME_SITE_LAX, bool $partitioned = false): void
    {

        foreach (self::cookieNames($_COOKIE) as $name) {
            self::set($name, '', -1, $path, $domain, $secure, $http_only, $same_site, $partitioned);
        }

        $_COOKIE = [];

    }

    /**
     * Sends the cookie header.
     *
     * Returns false instead of sending if headers have already been sent.
     *
     * @param string $name
     * @param string $value
     * @param array{expires: int, path: string, domain: string, secure: bool, httponly: bool, samesite?: 'Lax'|'Strict'|'None', partitioned?: true} $options (setcookie options array)
     * @return bool
     */
    protected static function sendCookie(string $name, string $value, array $options): bool
    {

        if (headers_sent()) {
            return false;
        }

        return setcookie($name, $value, $options);

    }

    /**
     * Normalizes SameSite value to its canonical case.
     *
     * @param string $same_site
     * @return 'Lax'|'Strict'|'None'|''|null (NULL if invalid)
     */
    private static function normalizeSameSite(string $same_site): ?string
    {

        return match (strtolower($same_site)) {
            'lax' => self::SAME_SITE_LAX,
            'strict' => self::SAME_SITE_STRICT,
            'none' => self::SAME_SITE_NONE,
            '' => '', // Omit the attribute
            default => NULL
        };

    }

    /**
     * Checks options for combinations which browsers (or PHP) reject.
     *
     * @param string $name
     * @param string $path
     * @param string $domain
     * @param bool $secure
     * @param string $same_site
     * @param bool $partitioned
     * @return bool
     */
    private static function isValidOptions(string $name, string $path, string $domain, bool $secure, string $same_site, bool $partitioned): bool
    {

        if ($same_site === self::SAME_SITE_NONE && !$secure) {
            return false;
        }

        if ($partitioned && (!$secure || PHP_VERSION_ID < self::PARTITIONED_MIN_PHP_VERSION_ID)) {
            return false;
        }

        if (strncasecmp($name, '__Secure-', 9) === 0 && !$secure) {
            return false;
        }

        if (strncasecmp($name, '__Host-', 7) === 0 && (!$secure || $path !== '/' || $domain !== '')) {
            return false;
        }

        return true;

    }

    /**
     * Checks for arguments which setcookie() rejects by throwing a ValueError.
     *
     * @param string $name
     * @param string $path
     * @param string $domain
     * @return bool
     */
    private static function isRejectedBySetcookie(string $name, string $path = '', string $domain = ''): bool
    {
        return $name === ''
            || strpbrk($name, "=,; \t\r\n\013\014") !== false
            || strpbrk($path, ",; \t\r\n\013\014") !== false
            || strpbrk($domain, ",; \t\r\n\013\014") !== false;
    }

    /**
     * Returns the cookie names needed to expire every cookie in the array,
     * flattening array cookies into "name[key][subkey]" form.
     * Names which setcookie() would reject are omitted.
     *
     * @param array<mixed> $cookies
     * @param string $prefix
     * @return string[]
     */
    private static function cookieNames(array $cookies, string $prefix = ''): array
    {

        $names = [];

        foreach ($cookies as $key => $value) {

            $name = $prefix === '' ? (string)$key : $prefix . '[' . $key . ']';

            if (is_array($value)) {
                array_push($names, ...self::cookieNames($value, $name));
            } else if (!self::isRejectedBySetcookie($name)) {
                $names[] = $name; // Skip names which setcookie() would reject with a ValueError
            }

        }

        return $names;

    }

}
