<?php

namespace Laravel\Dusk;

use BadMethodCallException;
use Illuminate\Support\Traits\Macroable;

/**
 * @mixin \Facebook\WebDriver\Remote\RemoteKeyboard
 */
class Keyboard
{
    use Macroable {
        __call as macroCall;
    }

    /**
     * The browser instance.
     */
    public Browser $browser;

    /**
     * Create a keyboard instance.
     */
    public function __construct(Browser $browser)
    {
        $this->browser = $browser;
    }

    /**
     * Press the key using keyboard.
     */
    public function press(string $key): static
    {
        $this->pressKey($key);

        return $this;
    }

    /**
     * Release the given pressed key.
     */
    public function release(string $key): static
    {
        $this->releaseKey($key);

        return $this;
    }

    /**
     * Type the given keys using keyboard.
     *
     * @param  string|array<int, string>  $keys
     */
    public function type(string|array $keys): static
    {
        $this->sendKeys($keys);

        return $this;
    }

    /**
     * Pause for the given amount of milliseconds.
     */
    public function pause(int $milliseconds): static
    {
        $this->browser->pause($milliseconds);

        return $this;
    }

    /**
     * Dynamically call a method on the keyboard.
     *
     * @throws \BadMethodCallException
     */
    public function __call(string $method, array $parameters): mixed
    {
        if (static::hasMacro($method)) {
            return $this->macroCall($method, $parameters);
        }

        $keyboard = $this->browser->driver->getKeyboard();

        if (method_exists($keyboard, $method)) {
            $response = $keyboard->{$method}(...$parameters);

            if ($response === $keyboard) {
                return $this;
            } else {
                return $response;
            }
        }

        throw new BadMethodCallException("Call to undefined keyboard method [{$method}].");
    }
}
