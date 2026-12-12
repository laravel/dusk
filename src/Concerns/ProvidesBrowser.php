<?php

namespace Laravel\Dusk\Concerns;

use Closure;
use Exception;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Runner\Version;
use ReflectionFunction;
use Throwable;

trait ProvidesBrowser
{
    /**
     * All of the active browser instances.
     */
    protected static Collection|array $browsers = [];

    /**
     * The callbacks that should be run on class tear down.
     */
    protected static array $afterClassCallbacks = [];

    /**
     * Tear down the Dusk test case class.
     */
    #[AfterClass]
    public static function tearDownDuskClass(): void
    {
        static::closeAll();

        foreach (static::$afterClassCallbacks as $callback) {
            $callback();
        }
    }

    /**
     * Register an "after class" tear down callback.
     */
    public static function afterClass(Closure $callback): void
    {
        static::$afterClassCallbacks[] = $callback;
    }

    /**
     * Create a new browser instance.
     *
     * @throws \Exception
     * @throws \Throwable
     */
    public function browse(Closure $callback): void
    {
        $browsers = $this->createBrowsersFor($callback);

        try {
            $callback(...$browsers->all());
        } catch (Exception $e) {
            $this->captureFailuresFor($browsers);
            $this->storeSourceLogsFor($browsers);

            throw $e;
        } catch (Throwable $e) {
            $this->captureFailuresFor($browsers);
            $this->storeSourceLogsFor($browsers);

            throw $e;
        } finally {
            $this->storeConsoleLogsFor($browsers);

            static::$browsers = $this->closeAllButPrimary($browsers);
        }
    }

    /**
     * Create the browser instances needed for the given callback.
     *
     * @throws \ReflectionException
     */
    protected function createBrowsersFor(Closure $callback): Collection
    {
        if (count(static::$browsers) === 0) {
            static::$browsers = collect([$this->newBrowser($this->createWebDriver())]);
        }

        $additional = $this->browsersNeededFor($callback) - 1;

        for ($i = 0; $i < $additional; $i++) {
            static::$browsers->push($this->newBrowser($this->createWebDriver()));
        }

        return static::$browsers;
    }

    /**
     * Create a new Browser instance.
     */
    protected function newBrowser(RemoteWebDriver $driver): Browser
    {
        return new Browser($driver);
    }

    /**
     * Get the number of browsers needed for a given callback.
     *
     * @throws \ReflectionException
     */
    protected function browsersNeededFor(Closure $callback): int
    {
        return (new ReflectionFunction($callback))->getNumberOfParameters();
    }

    /**
     * Capture failure screenshots for each browser.
     */
    protected function captureFailuresFor(Collection $browsers): void
    {
        $browsers->each(function ($browser, $key) {
            if (property_exists($browser, 'fitOnFailure') && $browser->fitOnFailure) {
                $browser->fitContent();
            }

            $name = $this->getCallerName();

            $browser->screenshot('failure-'.$name.'-'.$key);
        });
    }

    /**
     * Store the console output for the given browsers.
     */
    protected function storeConsoleLogsFor(Collection $browsers): void
    {
        $browsers->each(function ($browser, $key) {
            $name = $this->getCallerName();

            $browser->storeConsoleLog($name.'-'.$key);
        });
    }

    /**
     * Store the source code for the given browsers (if necessary).
     */
    protected function storeSourceLogsFor(Collection $browsers): void
    {
        $browsers->each(function ($browser, $key) {
            if (property_exists($browser, 'madeSourceAssertion') &&
                $browser->madeSourceAssertion) {
                $browser->storeSource($this->getCallerName().'-'.$key);
            }
        });
    }

    /**
     * Close all of the browsers except the primary (first) one.
     */
    protected function closeAllButPrimary(Collection $browsers): Collection
    {
        $browsers->slice(1)->each->quit(); // @phpstan-ignore method.notFound

        return $browsers->take(1);
    }

    /**
     * Close all of the active browsers.
     */
    public static function closeAll(): void
    {
        Collection::make(static::$browsers)->each->quit(); // @phpstan-ignore method.notFound

        static::$browsers = collect();
    }

    /**
     * Create the remote web driver instance.
     *
     * @throws \Exception
     */
    protected function createWebDriver(): RemoteWebDriver
    {
        return retry(5, function () {
            return $this->driver();
        }, 50);
    }

    /**
     * Get the browser caller name.
     */
    protected function getCallerName(): string
    {
        $name = version_compare(Version::id(), '10', '>=')
            ? $this->name()
            : $this->getName(false); // @phpstan-ignore-line

        $parts = array_filter([
            str_replace('\\', '_', get_class($this)),
            $name,
            str_replace(['\\', DIRECTORY_SEPARATOR, ' '], ['', '', '_'], $this->dataName()),
        ], fn ($part) => $part !== '');

        return substr(implode('_', $parts), -140);
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    abstract protected function driver(): RemoteWebDriver;
}
