<?php

namespace Laravel\Dusk\Chrome;

use Symfony\Component\Process\Process;

trait SupportsChrome
{
    /**
     * The path to the custom Chromedriver binary.
     */
    protected static ?string $chromeDriver = null;

    /**
     * The Chromedriver process instance.
     */
    protected static ?Process $chromeProcess = null;

    /**
     * Start the Chromedriver process.
     *
     * @throws \RuntimeException
     */
    public static function startChromeDriver(array $arguments = []): void
    {
        static::$chromeProcess = static::buildChromeProcess($arguments);

        static::$chromeProcess->start();

        static::afterClass(function () {
            static::stopChromeDriver();
        });
    }

    /**
     * Stop the Chromedriver process.
     */
    public static function stopChromeDriver(): void
    {
        if (static::$chromeProcess) {
            static::$chromeProcess->stop();
        }
    }

    /**
     * Build the process to run the Chromedriver.
     *
     * @throws \RuntimeException
     */
    protected static function buildChromeProcess(array $arguments = []): Process
    {
        return (new ChromeProcess(static::$chromeDriver))->toProcess($arguments);
    }

    /**
     * Set the path to the custom Chromedriver.
     */
    public static function useChromedriver(string $path): void
    {
        static::$chromeDriver = $path;
    }
}
