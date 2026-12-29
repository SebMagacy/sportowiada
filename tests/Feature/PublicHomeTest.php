<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicHomeTest extends TestCase
{
    public function test_home_uses_site_layout_with_login_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee(route('articles.index'))
            ->assertSee(route('filament.panel.auth.login'));
    }

    public function test_legacy_login_is_not_found(): void
    {
        $this->get('/login')->assertNotFound();
    }
}
