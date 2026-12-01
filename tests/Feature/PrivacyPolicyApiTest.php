<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPolicyApiTest extends TestCase
{
    public function test_lists_all_policies_without_authentication(): void
    {
        $this->getJson('/api/v1/privacy-policies')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.audience', 'user')
            ->assertJsonPath('data.1.audience', 'shop-owner')
            ->assertJsonPath('data.2.audience', 'admin')
            ->assertJsonPath('data.0.url', route('legal.privacy.show', 'user'));
    }

    public function test_returns_policy_content_for_each_audience(): void
    {
        foreach (['user', 'shop-owner', 'admin'] as $audience) {
            $response = $this->getJson("/api/v1/privacy-policies/{$audience}")
                ->assertOk()
                ->assertJsonPath('data.audience', $audience)
                ->assertJsonStructure(['data' => ['audience', 'title', 'url', 'updated_at', 'contact_email', 'content_html']]);

            $html = $response->json('data.content_html');
            $this->assertStringContainsString('Information we collect', $html);
            $this->assertStringContainsString('Contact us', $html);
            $this->assertStringNotContainsString('<html', $html);
        }
    }

    public function test_unknown_audience_returns_404(): void
    {
        $this->getJson('/api/v1/privacy-policies/nobody')->assertNotFound();
    }
}
