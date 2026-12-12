<?php

namespace Laravel\Dusk\Tests\Browser;

use Laravel\Dusk\Browser;

use function Orchestra\Testbench\laravel_version_compare;

class BrowserTest extends DuskTestCase
{
    public function test_it_can_browse_default_laravel_page()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->pause(500)
                ->assertSee(laravel_version_compare('13.0', '>=')
                    ? 'Let\'s get started'
                    : 'Laravel has an incredibly rich ecosystem.');
        });
    }

    public function test_it_handle_wait_for_text_in()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/tests/wait-for-text-in')
                ->assertSeeIn('@copy-button', 'Copy')
                ->press('@copy-button')
                ->assertSeeIn('@copy-button', 'Copied!')
                ->waitForTextIn('@copy-button', 'Copy', 3);
        });
    }

    public function test_it_clicks_the_first_visible_link_with_the_given_text()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/tests/links')
                ->clickLink('Profile')
                ->assertFragmentIs('profile')
                ->clickLink("Taylor's Page")
                ->assertFragmentIs('apostrophe')
                ->clickLink('Say "hi" \ back')
                ->assertFragmentIs('quotes')
                ->within('@nav', fn (Browser $nav) => $nav->clickLink('Settings'))
                ->assertFragmentIs('settings');
        });
    }

    public function test_it_sees_only_visible_links_with_the_given_text()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/tests/links')
                ->assertSeeLink('Profile')
                ->assertSeeLink("Taylor's Page")
                ->assertSeeLink('Say "hi" \ back')
                ->assertDontSeeLink('Only Hidden')
                ->assertDontSeeLink('Missing')
                ->within('@nav', function (Browser $nav) {
                    $nav->assertSeeLink('Settings')
                        ->assertDontSeeLink('Outside');
                });
        });
    }

    public function test_it_scrolls_to_the_given_element()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/tests/links')
                ->scrollTo('@bottom');

            $this->assertGreaterThan(0, $browser->script('return window.scrollY;')[0]);
        });
    }
}
