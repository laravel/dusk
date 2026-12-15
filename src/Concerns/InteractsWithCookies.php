<?php

namespace Laravel\Dusk\Concerns;

use DateTimeInterface;
use Facebook\WebDriver\Exception\NoSuchCookieException;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Crypt;

trait InteractsWithCookies
{
    /**
     * Get or set an encrypted cookie's value.
     *
     * @return ($value is null ? string|null : static)
     */
    public function cookie(string $name, ?string $value = null, int|DateTimeInterface|null $expiry = null, array $options = []): static|string|null
    {
        if (! is_null($value)) {
            return $this->addCookie($name, $value, $expiry, $options);
        }

        try {
            $cookie = $this->driver->manage()->getCookieNamed($name);
        } catch (NoSuchCookieException $e) {
            $cookie = null;
        }

        if ($cookie) {
            $decryptedValue = decrypt(rawurldecode($cookie['value']), $unserialize = false);

            $hasValuePrefix = strpos($decryptedValue, CookieValuePrefix::create($name, Crypt::getKey())) === 0;

            return $hasValuePrefix ? CookieValuePrefix::remove($decryptedValue) : $decryptedValue;
        }

        return null;
    }

    /**
     * Get or set an unencrypted cookie's value.
     *
     * @return ($value is null ? string|null : static)
     */
    public function plainCookie(string $name, ?string $value = null, int|DateTimeInterface|null $expiry = null, array $options = []): static|string|null
    {
        if (! is_null($value)) {
            return $this->addCookie($name, $value, $expiry, $options, false);
        }

        try {
            $cookie = $this->driver->manage()->getCookieNamed($name);
        } catch (NoSuchCookieException $e) {
            $cookie = null;
        }

        if ($cookie) {
            return rawurldecode($cookie['value']);
        }

        return null;
    }

    /**
     * Add the given cookie.
     */
    public function addCookie(string $name, string $value, int|DateTimeInterface|null $expiry = null, array $options = [], bool $encrypt = true): static
    {
        if ($encrypt) {
            $prefix = CookieValuePrefix::create($name, Crypt::getKey());

            $value = encrypt($prefix.$value, $serialize = false);
        }

        if ($expiry instanceof DateTimeInterface) {
            $expiry = $expiry->getTimestamp();
        }

        $this->driver->manage()->addCookie(
            array_merge($options, compact('expiry', 'name', 'value'))
        );

        return $this;
    }

    /**
     * Delete the given cookie.
     */
    public function deleteCookie(string $name): static
    {
        $this->driver->manage()->deleteCookieNamed($name);

        return $this;
    }
}
