<?php

namespace Laravel\Dusk;

abstract class Component
{
    /**
     * Get the root selector associated with this component.
     */
    abstract public function selector(): string;

    /**
     * Assert that the current page contains this component.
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
     * Allow this class to be used in place of a selector string.
     */
    public function __toString(): string
    {
        return '';
    }
}
