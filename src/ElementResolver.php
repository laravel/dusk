<?php

namespace Laravel\Dusk;

use Exception;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\RemoteWebElement;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable;
use InvalidArgumentException;

class ElementResolver
{
    use Macroable;

    /**
     * The remote web driver instance.
     *
     * @var \Facebook\WebDriver\Remote\RemoteWebDriver
     */
    public ?RemoteWebDriver $driver = null;

    /**
     * The selector prefix for the resolver.
     *
     * @var string
     */
    public ?string $prefix = null;

    /**
     * Set the elements the resolver should use as shortcuts.
     *
     * @var array<string, string>
     */
    public array $elements = [];

    /**
     * The button finding methods.
     */
    protected array $buttonFinders = [
        'findById',
        'findButtonBySelector',
        'findButtonByName',
        'findButtonByValue',
        'findButtonByText',
    ];

    /**
     * Create a new element resolver instance.
     */
    public function __construct(RemoteWebDriver $driver, string $prefix = 'body')
    {
        $this->driver = $driver;
        $this->prefix = trim($prefix);
    }

    /**
     * Set the page elements the resolver should use as shortcuts.
     *
     * @param  array<string, string>  $elements
     */
    public function pageElements(array $elements): static
    {
        $this->elements = $elements;

        return $this;
    }

    /**
     * Resolve the element for a given input "field".
     *
     * @throws \Exception
     */
    public function resolveForTyping(string $field): RemoteWebElement
    {
        if (! is_null($element = $this->findById($field))) {
            return $element;
        }

        return $this->firstOrFail([
            "input[name='{$field}']", "textarea[name='{$field}']", $field,
        ]);
    }

    /**
     * Resolve the element for a given select "field".
     *
     * @throws \Exception
     */
    public function resolveForSelection(string $field): RemoteWebElement
    {
        if (! is_null($element = $this->findById($field))) {
            return $element;
        }

        return $this->firstOrFail([
            "select[name='{$field}']", $field,
        ]);
    }

    /**
     * Resolve all the options with the given value on the select field.
     *
     * @return \Facebook\WebDriver\Remote\RemoteWebElement[]
     *
     * @throws \Exception
     */
    public function resolveSelectOptions(string $field, array $values): array
    {
        $options = $this->resolveForSelection($field)
                ->findElements(WebDriverBy::tagName('option'));

        if (empty($options)) {
            return [];
        }

        return array_filter($options, function ($option) use ($values) {
            return in_array($option->getAttribute('value'), $values);
        });
    }

    /**
     * Resolve the element for a given radio "field" / value.
     *
     * @throws \Exception
     * @throws \InvalidArgumentException
     */
    public function resolveForRadioSelection(string $field, ?string $value = null): RemoteWebElement
    {
        if (! is_null($element = $this->findById($field))) {
            return $element;
        }

        if (is_null($value)) {
            throw new InvalidArgumentException(
                "No value was provided for radio button [{$field}]."
            );
        }

        return $this->firstOrFail([
            "input[type=radio][name='{$field}'][value='{$value}']", $field,
        ]);
    }

    /**
     * Resolve the element for a given checkbox "field".
     *
     * @throws \Exception
     */
    public function resolveForChecking(?string $field, ?string $value = null): RemoteWebElement
    {
        if (! is_null($element = $this->findById($field))) {
            return $element;
        }

        $selector = 'input[type=checkbox]';

        if (! is_null($field)) {
            $selector .= "[name='{$field}']";
        }

        if (! is_null($value)) {
            $selector .= "[value='{$value}']";
        }

        return $this->firstOrFail([
            $selector, $field,
        ]);
    }

    /**
     * Resolve the element for a given file "field".
     *
     * @throws \Exception
     */
    public function resolveForAttachment(string $field): RemoteWebElement
    {
        if (! is_null($element = $this->findById($field))) {
            return $element;
        }

        return $this->firstOrFail([
            "input[type=file][name='{$field}']", $field,
        ]);
    }

    /**
     * Resolve the element for a given "field".
     *
     * @throws \Exception
     */
    public function resolveForField(string $field): RemoteWebElement
    {
        if (! is_null($element = $this->findById($field))) {
            return $element;
        }

        return $this->firstOrFail([
            "input[name='{$field}']", "textarea[name='{$field}']",
            "select[name='{$field}']", "button[name='{$field}']", $field,
        ]);
    }

    /**
     * Resolve the element for a given button.
     *
     * @throws \InvalidArgumentException
     */
    public function resolveForButtonPress(string $button): RemoteWebElement
    {
        foreach ($this->buttonFinders as $method) {
            if (! is_null($element = $this->{$method}($button))) {
                return $element;
            }
        }

        throw new InvalidArgumentException(
            "Unable to locate button [{$button}]."
        );
    }

    /**
     * Resolve the element for a given button by selector.
     */
    protected function findButtonBySelector(string $button): ?RemoteWebElement
    {
        if (! is_null($element = $this->find($button))) {
            return $element;
        }

        return null;
    }

    /**
     * Resolve the element for a given button by name.
     */
    protected function findButtonByName(string $button): ?RemoteWebElement
    {
        if (! is_null($element = $this->find("input[type=submit][name='{$button}']")) ||
            ! is_null($element = $this->find("input[type=button][value='{$button}']")) ||
            ! is_null($element = $this->find("button[name='{$button}']"))) {
            return $element;
        }

        return null;
    }

    /**
     * Resolve the element for a given button by value.
     */
    protected function findButtonByValue(string $button): ?RemoteWebElement
    {
        foreach ($this->all('input[type=submit]') as $element) {
            if ($element->getAttribute('value') === $button) {
                return $element;
            }
        }

        return null;
    }

    /**
     * Resolve the element for a given button by text.
     */
    protected function findButtonByText(string $button): ?RemoteWebElement
    {
        // First, try to find a button with an exact text match...
        foreach ($this->all('button') as $element) {
            if (trim($element->getText()) === $button) {
                return $element;
            }
        }

        // If no exact match is found, fall back to a "contains" match...
        foreach ($this->all('button') as $element) {
            if (Str::contains($element->getText(), $button)) {
                return $element;
            }
        }

        return null;
    }

    /**
     * Attempt to find the selector by ID.
     */
    protected function findById(string $selector): ?RemoteWebElement
    {
        if (preg_match('/^#[\w\-:]+$/', $selector)) {
            return $this->driver->findElement(WebDriverBy::id(substr($selector, 1)));
        }

        return null;
    }

    /**
     * Find an element by the given selector or return null.
     */
    public function find(string $selector): ?RemoteWebElement
    {
        try {
            return $this->findOrFail($selector);
        } catch (Exception $e) {
            //
        }

        return null;
    }

    /**
     * Get the first element matching the given selectors.
     *
     * @throws \Exception
     */
    public function firstOrFail(array $selectors): RemoteWebElement
    {
        foreach ((array) $selectors as $selector) {
            try {
                return $this->findOrFail($selector);
            } catch (Exception $e) {
                //
            }
        }

        throw $e; // @phpstan-ignore variable.undefined
    }

    /**
     * Find an element by the given selector or throw an exception.
     */
    public function findOrFail(string $selector): RemoteWebElement
    {
        if (! is_null($element = $this->findById($selector))) {
            return $element;
        }

        return $this->driver->findElement(
            WebDriverBy::cssSelector($this->format($selector))
        );
    }

    /**
     * Find the elements by the given selector or return an empty array.
     *
     * @return \Facebook\WebDriver\Remote\RemoteWebElement[]
     */
    public function all(string $selector): array
    {
        try {
            return $this->driver->findElements(
                WebDriverBy::cssSelector($this->format($selector))
            );
        } catch (Exception $e) {
            //
        }

        return [];
    }

    /**
     * Format the given selector with the current prefix.
     */
    public function format(Component|string $selector): string
    {
        $sortedElements = collect($this->elements)->sortByDesc(function ($element, $key) {
            return strlen($key);
        })->toArray();

        $selector = str_replace(
            array_keys($sortedElements), array_values($sortedElements), $originalSelector = $selector
        );

        if (Str::startsWith($selector, '@') && $selector === $originalSelector) {
            $selector = preg_replace('/@([^\s\)]+)/', '['.Dusk::$selectorHtmlAttribute.'="$1"]', $selector);
        }

        return trim($this->prefix.' '.$selector);
    }
}
