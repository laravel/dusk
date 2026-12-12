<?php

namespace Laravel\Dusk\Concerns;

use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\Remote\LocalFileDetector;
use Facebook\WebDriver\Remote\RemoteWebElement;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverSelect;
use Illuminate\Support\Arr;

trait InteractsWithElements
{
    use InteractsWithKeyboard;

    /**
     * Get all of the elements matching the given selector.
     *
     * @return \Facebook\WebDriver\Remote\RemoteWebElement[]
     */
    public function elements(string $selector): array
    {
        return $this->resolver->all($selector);
    }

    /**
     * Get the element matching the given selector.
     */
    public function element(string $selector): ?RemoteWebElement
    {
        return $this->resolver->find($selector);
    }

    /**
     * Click the link with the given text.
     */
    public function clickLink(string $link, string $element = 'a'): static
    {
        $selector = json_encode(trim($this->resolver->format("{$element}")));

        $link = json_encode($link);

        $this->driver->executeScript(<<<JS
            Array.from(document.querySelectorAll({$selector}))
                .find((element) => element.textContent.includes({$link})
                    && (element.offsetWidth || element.offsetHeight || element.getClientRects().length))
                .click();
            JS);

        return $this;
    }

    /**
     * Directly get or set the value attribute of an input field.
     *
     * @return ($value is null ? string|true|null : static)
     */
    public function value(string $selector, mixed $value = null): static|string|true|null
    {
        if (is_null($value)) {
            return $this->resolver->findOrFail($selector)->getAttribute('value');
        }

        $selector = $this->resolver->format($selector);

        $this->driver->executeScript(
            'document.querySelector('.json_encode($selector).').value = '.json_encode($value).';'
        );

        return $this;
    }

    /**
     * Get the text of the element matching the given selector.
     */
    public function text(string $selector): string
    {
        return $this->resolver->findOrFail($selector)->getText();
    }

    /**
     * Get the given attribute from the element matching the given selector.
     */
    public function attribute(string $selector, string $attribute): string|true|null
    {
        return $this->resolver->findOrFail($selector)->getAttribute($attribute);
    }

    /**
     * Send the given keys to the element matching the given selector.
     */
    public function keys(string $selector, mixed ...$keys): static
    {
        $this->resolver->findOrFail($selector)->sendKeys($this->parseKeys($keys));

        return $this;
    }

    /**
     * Type the given value in the given field.
     */
    public function type(string $field, string $value): static
    {
        $this->resolver->resolveForTyping($field)->clear()->sendKeys($value);

        return $this;
    }

    /**
     * Type the given value in the given field slowly.
     */
    public function typeSlowly(string $field, string $value, int $pause = 100): static
    {
        $this->clear($field)->appendSlowly($field, $value, $pause);

        return $this;
    }

    /**
     * Type the given value in the given field without clearing it.
     */
    public function append(string $field, string $value): static
    {
        $this->resolver->resolveForTyping($field)->sendKeys($value);

        return $this;
    }

    /**
     * Type the given value in the given field slowly without clearing it.
     */
    public function appendSlowly(string $field, string $value, int $pause = 100): static
    {
        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);

        if (is_array($characters)) {
            foreach ($characters as $character) {
                $this->append($field, $character)->pause($pause);
            }
        }

        return $this;
    }

    /**
     * Clear the given field.
     */
    public function clear(string $field): static
    {
        $this->resolver->resolveForTyping($field)->clear();

        return $this;
    }

    /**
     * Select the given value or random value of a drop-down field.
     */
    public function select(string $field, string|array|null $value = null): static
    {
        $element = $this->resolver->resolveForSelection($field);

        $options = $element->findElements(WebDriverBy::cssSelector('option:not([disabled])'));

        $select = $element->getTagName() === 'select' ? new WebDriverSelect($element) : null;

        $isMultiple = false;

        if (! is_null($select)) {
            if ($isMultiple = $select->isMultiple()) {
                $select->deselectAll();
            }
        }

        if (func_num_args() === 1) {
            $options[array_rand($options)]->click();
        } else {
            $value = collect(Arr::wrap($value))->transform(function ($value) {
                if (is_bool($value)) {
                    return $value ? '1' : '0';
                }

                return (string) $value;
            })->all();

            foreach ($options as $option) {
                if (in_array((string) $option->getAttribute('value'), $value)) {
                    $option->click();

                    if (! $isMultiple) {
                        break;
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Select the given value of a radio button field.
     */
    public function radio(string $field, string $value): static
    {
        $this->resolver->resolveForRadioSelection($field, $value)->click();

        return $this;
    }

    /**
     * Check the given checkbox.
     */
    public function check(string $field, ?string $value = null): static
    {
        $element = $this->resolver->resolveForChecking($field, $value);

        if (! $element->isSelected()) {
            $element->click();
        }

        return $this;
    }

    /**
     * Uncheck the given checkbox.
     */
    public function uncheck(string $field, ?string $value = null): static
    {
        $element = $this->resolver->resolveForChecking($field, $value);

        if ($element->isSelected()) {
            $element->click();
        }

        return $this;
    }

    /**
     * Attach the given file to the field.
     */
    public function attach(string $field, string $path): static
    {
        $element = $this->resolver->resolveForAttachment($field);

        $element->setFileDetector(new LocalFileDetector)->sendKeys($path);

        return $this;
    }

    /**
     * Press the button with the given text or name.
     */
    public function press(string $button): static
    {
        $this->resolver->resolveForButtonPress($button)->click();

        return $this;
    }

    /**
     * Press the button with the given text or name.
     */
    public function pressAndWaitFor(string $button, int $seconds = 5): static
    {
        $element = $this->resolver->resolveForButtonPress($button);

        $element->click();

        return $this->waitUsing($seconds, 100, function () use ($element) {
            return $element->isEnabled();
        });
    }

    /**
     * Drag an element to another element using selectors.
     */
    public function drag(string $from, string $to): static
    {
        (new WebDriverActions($this->driver))->dragAndDrop(
            $this->resolver->findOrFail($from), $this->resolver->findOrFail($to)
        )->perform();

        return $this;
    }

    /**
     * Drag an element up.
     */
    public function dragUp(string $selector, int $offset): static
    {
        return $this->dragOffset($selector, 0, -$offset);
    }

    /**
     * Drag an element down.
     */
    public function dragDown(string $selector, int $offset): static
    {
        return $this->dragOffset($selector, 0, $offset);
    }

    /**
     * Drag an element to the left.
     */
    public function dragLeft(string $selector, int $offset): static
    {
        return $this->dragOffset($selector, -$offset, 0);
    }

    /**
     * Drag an element to the right.
     */
    public function dragRight(string $selector, int $offset): static
    {
        return $this->dragOffset($selector, $offset, 0);
    }

    /**
     * Drag an element by the given offset.
     */
    public function dragOffset(string $selector, int $x = 0, int $y = 0): static
    {
        (new WebDriverActions($this->driver))->dragAndDropBy(
            $this->resolver->findOrFail($selector), $x, $y
        )->perform();

        return $this;
    }

    /**
     * Accept a JavaScript dialog.
     */
    public function acceptDialog(): static
    {
        $this->driver->switchTo()->alert()->accept();

        return $this;
    }

    /**
     * Type the given value in an open JavaScript prompt dialog.
     */
    public function typeInDialog(string $value): static
    {
        $this->driver->switchTo()->alert()->sendKeys($value);

        return $this;
    }

    /**
     * Dismiss a JavaScript dialog.
     */
    public function dismissDialog(): static
    {
        $this->driver->switchTo()->alert()->dismiss();

        return $this;
    }
}
