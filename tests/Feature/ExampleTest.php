<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_renders_the_vue_storefront(): void
    {
        $this->withoutVite();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('appName', 'Tabletop Supply')
            );
    }

    public function test_inertia_requests_receive_page_data(): void
    {
        $this->withoutVite();
        $initialPage = $this->get(route('home'))->inertiaPage();

        $this->get(route('home'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $initialPage['version'] ?? '',
        ])
            ->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Welcome')
            ->assertJsonPath('props.appName', 'Tabletop Supply');
    }
}
