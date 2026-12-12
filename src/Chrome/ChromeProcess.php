<?php

namespace Laravel\Dusk\Chrome;

use Laravel\Dusk\OperatingSystem;
use RuntimeException;
use Symfony\Component\Process\Process;

class ChromeProcess
{
    /**
     * The path to the Chromedriver.
     */
    protected ?string $driver = null;

    /**
     * Create a new ChromeProcess instance.
     */
    public function __construct(?string $driver = null)
    {
        $this->driver = $driver;
    }

    /**
     * Build the process to run Chromedriver.
     *
     * @throws \RuntimeException
     */
    public function toProcess(array $arguments = []): Process
    {
        if ($this->driver) {
            $driver = $this->driver;
        } else {
            $filenames = [
                'linux' => 'chromedriver-linux',
                'linux-arm' => 'chromedriver-linux-arm',
                'mac' => 'chromedriver-mac',
                'mac-intel' => 'chromedriver-mac-intel',
                'mac-arm' => 'chromedriver-mac-arm',
                'win' => 'chromedriver-win.exe',
            ];

            $driver = __DIR__.'/../../bin'.DIRECTORY_SEPARATOR.$filenames[$this->operatingSystemId()];
        }

        $path = realpath($driver);

        if ($path === false) {
            throw new RuntimeException(
                "Invalid path to Chromedriver [{$driver}]. Make sure to install the Chromedriver first by running the dusk:chrome-driver command."
            );
        }

        $this->driver = $path;

        return $this->process($arguments);
    }

    /**
     * Build the Chromedriver with Symfony Process.
     */
    protected function process(array $arguments = []): Process
    {
        return new Process(
            array_merge([$this->driver], $arguments), null, $this->chromeEnvironment()
        );
    }

    /**
     * Get the Chromedriver environment variables.
     */
    protected function chromeEnvironment(): array
    {
        if ($this->onMac() || $this->onWindows()) {
            return [];
        }

        return ['DISPLAY' => $_ENV['DISPLAY'] ?? ':0'];
    }

    /**
     * Determine if Dusk is running on Windows or Windows Subsystem for Linux.
     */
    protected function onWindows(): bool
    {
        return OperatingSystem::onWindows();
    }

    /**
     * Determine if Dusk is running on Mac.
     */
    protected function onMac(): bool
    {
        return OperatingSystem::onMac();
    }

    /**
     * Determine OS ID.
     */
    protected function operatingSystemId(): string
    {
        return OperatingSystem::id();
    }
}
