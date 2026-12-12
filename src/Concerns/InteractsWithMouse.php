<?php

namespace Laravel\Dusk\Concerns;

use Facebook\WebDriver\Exception\ElementClickInterceptedException;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use Laravel\Dusk\Keyboard;
use Laravel\Dusk\OperatingSystem;

trait InteractsWithMouse
{
    /**
     * Move the mouse by offset X and Y.
     */
    public function moveMouse(int $xOffset, int $yOffset): static
    {
        (new WebDriverActions($this->driver))->moveByOffset(
            $xOffset, $yOffset
        )->perform();

        return $this;
    }

    /**
     * Move the mouse over the given selector.
     */
    public function mouseover(string $selector): static
    {
        $element = $this->resolver->findOrFail($selector);

        $this->driver->getMouse()->mouseMove($element->getCoordinates());

        return $this;
    }

    /**
     * Click the element at the given selector.
     */
    public function click(?string $selector = null): static
    {
        if (is_null($selector)) {
            (new WebDriverActions($this->driver))->click()->perform();

            return $this;
        }

        foreach ($this->resolver->all($selector) as $element) {
            try {
                $element->click();

                return $this;
            } catch (ElementClickInterceptedException $e) {
                //
            }
        }

        throw $e ?? new NoSuchElementException("Unable to locate element with selector [{$selector}].");
    }

    /**
     * Click the topmost element at the given pair of coordinates.
     */
    public function clickAtPoint(int $x, int $y): static
    {
        $this->driver->executeScript("document.elementFromPoint({$x}, {$y}).click()");

        return $this;
    }

    /**
     * Click the element at the given XPath expression.
     */
    public function clickAtXPath(string $expression): static
    {
        $this->driver
            ->findElement(WebDriverBy::xpath($expression))
            ->click();

        return $this;
    }

    /**
     * Perform a mouse click and hold the mouse button down at the given selector.
     */
    public function clickAndHold(?string $selector = null): static
    {
        if (is_null($selector)) {
            (new WebDriverActions($this->driver))->clickAndHold()->perform();
        } else {
            (new WebDriverActions($this->driver))->clickAndHold(
                $this->resolver->findOrFail($selector)
            )->perform();
        }

        return $this;
    }

    /**
     * Wait until the element at the given selector is enabled, then click it.
     */
    public function clickWhenEnabled(string $selector): static
    {
        $this->waitUntilEnabled($selector);
        $this->click($selector);

        return $this;
    }

    /**
     * Wait until the element at the given selector is visible, then click it.
     */
    public function clickWhenVisible(string $selector): static
    {
        $this->waitFor($selector);
        $this->click($selector);

        return $this;
    }

    /**
     * Double click the element at the given selector.
     */
    public function doubleClick(?string $selector = null): static
    {
        if (is_null($selector)) {
            (new WebDriverActions($this->driver))->doubleClick()->perform();
        } else {
            (new WebDriverActions($this->driver))->doubleClick(
                $this->resolver->findOrFail($selector)
            )->perform();
        }

        return $this;
    }

    /**
     * Right click the element at the given selector.
     */
    public function rightClick(?string $selector = null): static
    {
        if (is_null($selector)) {
            (new WebDriverActions($this->driver))->contextClick()->perform();
        } else {
            (new WebDriverActions($this->driver))->contextClick(
                $this->resolver->findOrFail($selector)
            )->perform();
        }

        return $this;
    }

    /**
     * Control click the element at the given selector.
     */
    public function controlClick(?string $selector = null): static
    {
        return $this->withKeyboard(function (Keyboard $keyboard) use ($selector) {
            $key = OperatingSystem::onMac() ? WebDriverKeys::META : WebDriverKeys::CONTROL;

            $keyboard->press($key);
            $this->click($selector);
            $keyboard->release($key);
        });
    }

    /**
     * Release the currently clicked mouse button.
     */
    public function releaseMouse(): static
    {
        (new WebDriverActions($this->driver))->release()->perform();

        return $this;
    }
}
