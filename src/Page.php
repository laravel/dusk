<?php

namespace Laravel\Dusk;

abstract class Page
{
    /**
     * Get the URL for the page.
     */
    abstract public function url(): string;

    /**
     * Assert that the browser is on the page.
     */
    public function assert(Browser $browser): void
    {
        //
    }

    /**
     * Get the element shortcuts for the page.
     */
    public function elements(): array
    {
        return [];
    }

    /**
     * Get the global element shortcuts for the site.
     */
    public static function siteElements(): array
    {
        return [];
    }
}
