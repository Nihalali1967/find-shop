<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPolicyTest extends TestCase
{
    public function test_privacy_index_is_public_and_links_every_policy(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee(route('legal.privacy.show', 'user'))
            ->assertSee(route('legal.privacy.show', 'shop-owner'))
            ->assertSee(route('legal.privacy.show', 'admin'));
    }

    public function test_each_audience_policy_is_public(): void
    {
        $this->get('/privacy-policy/user')->assertOk()->assertSee('Customer privacy policy');
        $this->get('/privacy-policy/shop-owner')->assertOk()->assertSee('Shop owner privacy policy');
        $this->get('/privacy-policy/admin')->assertOk()->assertSee('Administrator privacy policy');
    }

    public function test_unknown_audience_returns_404(): void
    {
        $this->get('/privacy-policy/layout')->assertNotFound();
        $this->get('/privacy-policy/nobody')->assertNotFound();
    }
}
