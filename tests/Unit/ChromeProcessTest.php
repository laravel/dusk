<?php

namespace Laravel\Dusk\Tests\Unit;

use Laravel\Dusk\Chrome\ChromeProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Process\Process;

class ChromeProcessTest extends TestCase
{
    public function test_build_process_with_custom_driver()
    {
        $driver = __DIR__;

        $process = (new ChromeProcess($driver))->toProcess();

        $this->assertInstanceOf(Process::class, $process);
        $this->assertStringContainsString("$driver", $process->getCommandLine());
    }

    public function test_build_process_for_windows()
    {
        try {
            (new ChromeProcessWindows)->toProcess();
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('chromedriver-win.exe', $exception->getMessage());
        }
    }

    public function test_build_process_for_darwin_intel()
    {
        try {
            (new ChromeProcessDarwinIntel)->toProcess();
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('chromedriver-mac-intel', $exception->getMessage());
        }
    }

    public function test_build_process_for_darwin_arm()
    {
        try {
            (new ChromeProcessDarwinArm)->toProcess();
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('chromedriver-mac-arm', $exception->getMessage());
        }
    }

    public function test_build_process_for_linux()
    {
        try {
            (new ChromeProcessLinux)->toProcess();
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('chromedriver-linux', $exception->getMessage());
        }
    }

    public function test_build_process_for_linux_arm()
    {
        try {
            (new ChromeProcessLinuxArm)->toProcess();
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('chromedriver-linux-arm', $exception->getMessage());
        }
    }

    public function test_invalid_path()
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid path to Chromedriver [/not/a/valid/path]. Make sure to install the Chromedriver first by running the dusk:chrome-driver command.');

        (new ChromeProcess('/not/a/valid/path'))->toProcess();
    }
}

class ChromeProcessWindows extends ChromeProcess
{
    protected function onMac(): bool
    {
        return false;
    }

    protected function onWindows(): bool
    {
        return true;
    }

    protected function operatingSystemId(): string
    {
        return 'win';
    }
}

class ChromeProcessDarwinIntel extends ChromeProcess
{
    protected function onMac(): bool
    {
        return true;
    }

    protected function onWindows(): bool
    {
        return false;
    }

    protected function operatingSystemId(): string
    {
        return 'mac-intel';
    }
}

class ChromeProcessDarwinArm extends ChromeProcess
{
    protected function onMac(): bool
    {
        return true;
    }

    protected function onWindows(): bool
    {
        return false;
    }

    protected function operatingSystemId(): string
    {
        return 'mac-arm';
    }
}

class ChromeProcessLinux extends ChromeProcess
{
    protected function onArmMac(): bool
    {
        return false;
    }

    protected function onIntelMac(): bool
    {
        return false;
    }

    protected function onWindows(): bool
    {
        return false;
    }

    protected function operatingSystemId(): string
    {
        return 'linux';
    }
}

class ChromeProcessLinuxArm extends ChromeProcess
{
    protected function onWindows(): bool
    {
        return false;
    }

    protected function operatingSystemId(): string
    {
        return 'linux-arm';
    }
}
