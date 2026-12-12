<?php

namespace Laravel\Dusk\Console;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Laravel\Dusk\OperatingSystem;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * @copyright Originally created by Jonas Staudenmeir: https://github.com/staudenmeir/dusk-updater
 */
#[AsCommand(name: 'dusk:chrome-driver')]
class ChromeDriverCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dusk:chrome-driver {version?}
                    {--all : Install a ChromeDriver binary for every OS}
                    {--detect : Detect the installed Chrome / Chromium version}
                    {--proxy= : The proxy to download the binary through (example: "tcp://127.0.0.1:9000")}
                    {--ssl-no-verify : Bypass SSL certificate verification when installing through a proxy}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install the ChromeDriver binary';

    /**
     * Path to the bin directory.
     *
     * @var string
     */
    protected string $directory = __DIR__.'/../../bin/';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $version = $this->version();

        $all = $this->option('all');

        $currentOS = OperatingSystem::id();

        foreach (OperatingSystem::all() as $os) {
            if ($all || ($os === $currentOS)) {
                if ($all && $os === 'linux-arm' && version_compare($version, '153.0', '<')) {
                    continue;
                }

                $archive = $this->download($version, $os);

                $binary = $this->extract($archive);

                $this->rename($binary, $os);
            }
        }

        $message = 'ChromeDriver %s successfully installed for version %s.';

        $this->components->info(sprintf($message, $all ? 'binaries' : 'binary', $version));
    }

    /**
     * Get the desired ChromeDriver version.
     *
     * @return string
     */
    protected function version(): string
    {
        $version = $this->argument('version');

        if ($this->option('detect')) {
            $version = $this->detectChromeVersion(OperatingSystem::id());
        }

        if (! $version) {
            return $this->latestVersion();
        }

        if (preg_match('/^(\d+)/', $version, $matches) && (int) $matches[1] < 115) {
            throw new Exception('ChromeDriver versions older than 115 are not supported.');
        }

        if (! ctype_digit($version)) {
            return $version;
        }

        $version = (int) $version;

        $milestones = $this->resolveChromeVersionsPerMilestone();

        return $milestones['milestones'][$version]['version']
            ?? throw new Exception('Could not determine the ChromeDriver version.');
    }

    /**
     * Get the latest stable ChromeDriver version.
     *
     * @return string
     */
    protected function latestVersion(): string
    {
        $versions = json_decode($this->getUrl('https://googlechromelabs.github.io/chrome-for-testing/last-known-good-versions-with-downloads.json'), true);

        return $versions['channels']['Stable']['version']
            ?? throw new Exception('Could not get the latest ChromeDriver version.');
    }

    /**
     * Detect the installed Chrome / Chromium major version.
     *
     * @param  string  $os
     * @return string|false
     */
    protected function detectChromeVersion(string $os): string|false
    {
        foreach (OperatingSystem::chromeVersionCommands($os) as $command) {
            $process = Process::fromShellCommandline($command);

            $process->run();

            preg_match('/(\d+)(\.\d+){3}/', $process->getOutput(), $matches);

            if (! isset($matches[1])) {
                continue;
            }

            return $matches[1];
        }

        $this->components->error('Chrome version could not be detected.');

        return false;
    }

    /**
     * Download the ChromeDriver archive.
     *
     * @param  string  $version
     * @param  string  $os
     * @return string
     */
    protected function download(string $version, string $os): string
    {
        $url = $this->resolveChromeDriverDownloadUrl($version, $os);

        $resource = Utils::tryFopen($archive = $this->directory.'chromedriver.zip', 'w');

        $client = new Client();

        $response = $client->get($url, array_merge([
            'sink' => $resource,
            'verify' => $this->option('ssl-no-verify') === false,
        ], array_filter([
            'proxy' => $this->option('proxy'),
        ])));

        if ($response->getStatusCode() < 200 || $response->getStatusCode() > 299) {
            throw new Exception("Unable to download ChromeDriver from [{$url}].");
        }

        return $archive;
    }

    /**
     * Extract the ChromeDriver binary from the archive and delete the archive.
     *
     * @param  string  $archive
     * @return string
     *
     * @throws \Exception
     */
    protected function extract(string $archive): string
    {
        $zip = new ZipArchive;

        $zip->open($archive);

        $binary = null;

        for ($fileIndex = 0; $fileIndex < $zip->numFiles; $fileIndex++) {
            $filename = $zip->getNameIndex($fileIndex);

            if (Str::startsWith(basename($filename), 'chromedriver')) {
                $binary = $filename;

                $zip->extractTo($this->directory, $binary);

                break;
            }
        }

        $zip->close();

        unlink($archive);

        if (! $binary) {
            throw new Exception('Could not extract the ChromeDriver binary.');
        }

        return $binary;
    }

    /**
     * Rename the ChromeDriver binary and make it executable.
     *
     * @param  string  $binary
     * @param  string  $os
     * @return void
     */
    protected function rename(string $binary, string $os): void
    {
        $binary = str_replace(DIRECTORY_SEPARATOR, '/', $binary);

        $newName = Str::contains($binary, '/')
            ? Str::after(str_replace('chromedriver', 'chromedriver-'.$os, $binary), '/')
            : str_replace('chromedriver', 'chromedriver-'.$os, $binary);

        rename($this->directory.$binary, $this->directory.$newName);

        chmod($this->directory.$newName, 0755);
    }

    /**
     * Get the Chrome versions per milestone.
     *
     * @return array|null
     */
    protected function resolveChromeVersionsPerMilestone(): ?array
    {
        return json_decode(
            $this->getUrl('https://googlechromelabs.github.io/chrome-for-testing/latest-versions-per-milestone-with-downloads.json'), true
        );
    }

    /**
     * Resolve the download URL.
     *
     * @return string
     *
     * @throws \Exception
     */
    protected function resolveChromeDriverDownloadUrl(string $version, string $os): string
    {
        $slug = OperatingSystem::chromeDriverSlug($os);

        $milestone = (int) $version;

        $versions = $this->resolveChromeVersionsPerMilestone();

        /** @var array<string, mixed> $chromedrivers */
        $chromedrivers = $versions['milestones'][$milestone]['downloads']['chromedriver']
            ?? throw new Exception('Could not get the ChromeDriver version.');

        return collect($chromedrivers)->firstWhere('platform', $slug)['url']
            ?? throw new Exception('Could not get the ChromeDriver version.');
    }

    /**
     * Get the contents of a URL using the 'proxy' and 'ssl-no-verify' command options.
     *
     * @return string
     *
     * @throws \Exception
     */
    protected function getUrl(string $url): string
    {
        $client = new Client();

        $response = $client->get($url, array_merge([
            'verify' => $this->option('ssl-no-verify') === false,
        ], array_filter([
            'proxy' => $this->option('proxy'),
        ])));

        if ($response->getStatusCode() < 200 || $response->getStatusCode() > 299) {
            throw new Exception("Unable to fetch contents from [{$url}].");
        }

        return (string) $response->getBody();
    }
}
