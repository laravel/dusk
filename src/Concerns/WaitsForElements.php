<?php

namespace Laravel\Dusk\Concerns;

use Closure;
use Exception;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\ScriptTimeoutException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

trait WaitsForElements
{
    /**
     * Execute the given callback in a scoped browser once the selector is available.
     *
     * @param  string  $selector
     * @param  \Closure  $callback
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function whenAvailable(string $selector, Closure $callback, ?int $seconds = null): static
    {
        return $this->waitFor($selector, $seconds)->with($selector, $callback);
    }

    /**
     * Wait for the given selector to become visible.
     *
     * @param  string  $selector
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitFor(string $selector, ?int $seconds = null): static
    {
        $message = $this->formatTimeOutMessage('Waited %s seconds for selector', $selector);

        return $this->waitUsing($seconds, 100, function () use ($selector) {
            return $this->resolver->findOrFail($selector)->isDisplayed();
        }, $message);
    }

    /**
     * Wait for the given selector to be present in the DOM, regardless of visibility.
     *
     * @param  string  $selector
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitUntilPresent(string $selector, ?int $seconds = null): static
    {
        $message = $this->formatTimeOutMessage('Waited %s seconds for presence of selector', $selector);

        return $this->waitUsing($seconds, 100, function () use ($selector) {
            return ! is_null($this->resolver->find($selector));
        }, $message);
    }

    /**
     * Wait for the given selector to be removed.
     *
     * @param  string  $selector
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitUntilMissing(string $selector, ?int $seconds = null): static
    {
        $message = $this->formatTimeOutMessage('Waited %s seconds for removal of selector', $selector);

        return $this->waitUsing($seconds, 100, function () use ($selector) {
            try {
                $missing = ! $this->resolver->findOrFail($selector)->isDisplayed();
            } catch (NoSuchElementException $e) {
                $missing = true;
            }

            return $missing;
        }, $message);
    }

    /**
     * Wait for the given text to be removed.
     *
     * @param  array|string  $text
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitUntilMissingText(array|string $text, ?int $seconds = null): static
    {
        $text = Arr::wrap($text);

        $message = $this->formatTimeOutMessage('Waited %s seconds for removal of text', implode("', '", $text));

        return $this->waitUsing($seconds, 100, function () use ($text) {
            return ! Str::contains($this->resolver->findOrFail('')->getText(), $text);
        }, $message);
    }

    /**
     * Wait for the given text to become visible.
     *
     * @param  array|string  $text
     * @param  int|null  $seconds
     * @param  bool  $ignoreCase
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForText(array|string $text, ?int $seconds = null, bool $ignoreCase = false): static
    {
        $text = Arr::wrap($text);

        $message = $this->formatTimeOutMessage('Waited %s seconds for text', implode("', '", $text));

        return $this->waitUsing($seconds, 100, function () use ($text, $ignoreCase) {
            return Str::contains($this->resolver->findOrFail('')->getText(), $text, $ignoreCase);
        }, $message);
    }

    /**
     * Wait for the given text to become visible inside the given selector.
     *
     * @param  string  $selector
     * @param  array|string  $text
     * @param  int|null  $seconds
     * @param  bool  $ignoreCase
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForTextIn(string $selector, array|string $text, ?int $seconds = null, bool $ignoreCase = false): static
    {
        $message = 'Waited %s seconds for text "'.$this->escapePercentCharacters($text).'" in selector '.$selector;

        return $this->waitUsing($seconds, 100, function () use ($selector, $text, $ignoreCase) {
            return $this->assertSeeIn($selector, $text, $ignoreCase);
        }, $message);
    }

    /**
     * Wait for the given attribute to have the given value inside the given selector.
     *
     * @param  string  $selector
     * @param  string  $attribute
     * @param  string  $value
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForAttributeIn(string $selector, string $attribute, string $value, ?int $seconds = null): static
    {
        $message = 'Waited %s seconds for attribute ['.$attribute.'] with value "'.$this->escapePercentCharacters($value).'" in selector '.$selector;

        return $this->waitUsing($seconds, 100, function () use ($selector, $attribute, $value) {
            return $this->assertAttribute($selector, $attribute, $value);
        }, $message);
    }

    /**
     * Wait for the given link to become visible.
     *
     * @param  string  $link
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForLink(string $link, ?int $seconds = null): static
    {
        $message = $this->formatTimeOutMessage('Waited %s seconds for link', $link);

        return $this->waitUsing($seconds, 100, function () use ($link) {
            return $this->seeLink($link);
        }, $message);
    }

    /**
     * Wait for an input field to become visible.
     *
     * @param  string  $field
     * @param  int|null  $seconds
     * @return $this
     */
    public function waitForInput(string $field, ?int $seconds = null): static
    {
        return $this->waitFor("input[name='{$field}'], textarea[name='{$field}'], select[name='{$field}']", $seconds);
    }

    /**
     * Wait for the given location.
     *
     * @param  string  $path
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForLocation(string $path, ?int $seconds = null): static
    {
        $message = $this->formatTimeOutMessage('Waited %s seconds for location', $path);

        return Str::startsWith($path, ['http://', 'https://'])
            ? $this->waitUntil('`${location.protocol}//${location.host}${location.pathname}` == \''.$path.'\'', $seconds, $message)
            : $this->waitUntil("window.location.pathname == '{$path}'", $seconds, $message);
    }

    /**
     * Wait for the given location using a named route.
     *
     * @param  string  $route
     * @param  array  $parameters
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForRoute(string $route, array $parameters = [], ?int $seconds = null): static
    {
        return $this->waitForLocation(route($route, $parameters, false), $seconds);
    }

    /**
     * Wait until an element is enabled.
     *
     * @param  string  $selector
     * @param  int|null  $seconds
     * @return $this
     */
    public function waitUntilEnabled(string $selector, ?int $seconds = null): static
    {
        $message = $this->formatTimeOutMessage('Waited %s seconds for element to be enabled', $selector);

        $this->waitUsing($seconds, 100, function () use ($selector) {
            return $this->resolver->findOrFail($selector)->isEnabled();
        }, $message);

        return $this;
    }

    /**
     * Wait until an element is disabled.
     *
     * @param  string  $selector
     * @param  int|null  $seconds
     * @return $this
     */
    public function waitUntilDisabled(string $selector, ?int $seconds = null): static
    {
        $message = $this->formatTimeOutMessage('Waited %s seconds for element to be disabled', $selector);

        $this->waitUsing($seconds, 100, function () use ($selector) {
            return ! $this->resolver->findOrFail($selector)->isEnabled();
        }, $message);

        return $this;
    }

    /**
     * Wait until the given script returns true.
     *
     * @param  string  $script
     * @param  int|null  $seconds
     * @param  string|null  $message
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitUntil(string $script, ?int $seconds = null, ?string $message = null): static
    {
        if (! Str::startsWith($script, 'return ')) {
            $script = 'return '.$script;
        }

        if (! Str::endsWith($script, ';')) {
            $script = $script.';';
        }

        return $this->waitUsing($seconds, 100, function () use ($script) {
            return $this->driver->executeScript($script);
        }, $message);
    }

    /**
     * Wait until the Vue component's attribute at the given key has the given value.
     *
     * @param  string  $key
     * @param  string  $value
     * @param  string|null  $componentSelector
     * @param  int|null  $seconds
     * @return $this
     */
    public function waitUntilVue(string $key, string $value, ?string $componentSelector = null, ?int $seconds = null): static
    {
        $this->waitUsing($seconds, 100, function () use ($key, $value, $componentSelector) {
            return $value == $this->vueAttribute($componentSelector, $key);
        });

        return $this;
    }

    /**
     * Wait until the Vue component's attribute at the given key does not have the given value.
     *
     * @param  string  $key
     * @param  string  $value
     * @param  string|null  $componentSelector
     * @param  int|null  $seconds
     * @return $this
     */
    public function waitUntilVueIsNot(string $key, string $value, ?string $componentSelector = null, ?int $seconds = null): static
    {
        $this->waitUsing($seconds, 100, function () use ($key, $value, $componentSelector) {
            return $value != $this->vueAttribute($componentSelector, $key);
        });

        return $this;
    }

    /**
     * Wait for a JavaScript dialog to open.
     *
     * @param  int|null  $seconds
     * @return $this
     */
    public function waitForDialog(?int $seconds = null): static
    {
        $seconds = is_null($seconds) ? static::$waitSeconds : $seconds;

        $this->driver->wait($seconds, 100)->until(
            WebDriverExpectedCondition::alertIsPresent(), "Waited {$seconds} seconds for dialog."
        );

        return $this;
    }

    /**
     * Wait for the current page to reload.
     *
     * @param  \Closure|null  $callback
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForReload(?Closure $callback = null, ?int $seconds = null): static
    {
        $token = Str::random();

        $this->driver->executeScript("window['{$token}'] = {};");

        if ($callback) {
            $callback($this);
        }

        return $this->waitUsing($seconds, 100, function () use ($token) {
            return $this->driver->executeScript("return typeof window['{$token}'] === 'undefined';");
        }, 'Waited %s seconds for page reload.');
    }

    /**
     * Click an element and wait for the page to reload.
     *
     * @param  string|null  $selector
     * @param  int|null  $seconds
     * @return $this
     */
    public function clickAndWaitForReload(?string $selector = null, ?int $seconds = null): static
    {
        return $this->waitForReload(function ($browser) use ($selector) {
            $browser->click($selector);
        }, $seconds);
    }

    /**
     * Wait for the given event type to occur on a target.
     *
     * @param  string  $type
     * @param  string|null  $target
     * @param  int|null  $seconds
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitForEvent(string $type, ?string $target = null, ?int $seconds = null): static
    {
        $seconds = is_null($seconds) ? static::$waitSeconds : $seconds;

        if ($target !== 'document' && $target !== 'window') {
            $target = $this->resolver->findOrFail($target ?? '');
        }

        $this->driver->manage()->timeouts()->setScriptTimeout($seconds);

        try {
            $this->driver->executeAsyncScript(
                'eval(arguments[0]).addEventListener(arguments[1], () => arguments[2](), { once: true });',
                [$target, $type]
            );
        } catch (ScriptTimeoutException $e) {
            throw new TimeoutException("Waited {$seconds} seconds for event [{$type}].");
        }

        return $this;
    }

    /**
     * Wait for the given callback to be true.
     *
     * @param  int|null  $seconds
     * @param  int  $interval
     * @param  \Closure  $callback
     * @param  string|null  $message
     * @return $this
     *
     * @throws \Facebook\WebDriver\Exception\TimeoutException
     */
    public function waitUsing(?int $seconds, int $interval, Closure $callback, ?string $message = null): static
    {
        $seconds = is_null($seconds) ? static::$waitSeconds : $seconds;

        if (static::$pauseBeforeWaiting) {
            $this->pause($interval);
        }

        $this->driver->wait($seconds, $interval)->until(
            function ($driver) use ($callback) {
                try {
                    return $callback();
                } catch (Exception $e) {
                    return false;
                }
            },
            $message ? sprintf($message, $seconds) : "Waited {$seconds} seconds for callback."
        );

        return $this;
    }

    /**
     * Prepare custom TimeoutException message for sprintf().
     *
     * @param  string  $message
     * @param  string  $expected
     * @return string
     */
    protected function formatTimeOutMessage(string $message, string $expected): string
    {
        return $message.' ['.$this->escapePercentCharacters($expected).'].';
    }

    /**
     * Escape percent characters in preparation for sending the given message to "sprintf".
     *
     * @param  string  $message
     * @return string
     */
    protected function escapePercentCharacters(string $message): string
    {
        return str_replace('%', '%%', $message);
    }
}
