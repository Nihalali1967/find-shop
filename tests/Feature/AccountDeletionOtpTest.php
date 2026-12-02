<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use App\Services\Sms\FakeSmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDeletionOtpTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sms.driver' => 'fake']);

        $this->user = User::factory()->create(['phone' => '+919876543210']);
    }

    private function code(): string
    {
        return FakeSmsGateway::last()['code'];
    }

    public function test_api_deletes_account_with_phone_and_otp_without_a_token(): void
    {
        $shop = Shop::create([
            'owner_id' => $this->user->id,
            'name' => 'Stone Hub',
            'name_key' => 'stone hub',
            'slug' => 'stone-hub',
            'locality' => 'Kochi',
            'pincode' => '682001',
            'address' => 'MG Road',
            'status' => Shop::STATUS_ACTIVE,
        ]);
        $token = $this->user->createToken('api', ['client'])->plainTextToken;

        $challengeId = $this->postJson('/api/v1/account/delete/otp/request', ['phone' => '9876543210'])
            ->assertOk()
            ->assertJsonPath('data.phone', '+919876543210')
            ->json('data.challenge_id');

        $this->postJson('/api/v1/account/delete/confirm', [
            'challenge_id' => $challengeId,
            'phone' => '9876543210',
            'code' => $this->code(),
            'reason' => 'Not needed',
        ])->assertOk()->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('users', ['id' => $this->user->id]);
        $this->assertDatabaseMissing('shops', ['id' => $shop->id]);
        $this->withApiToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_api_rejects_unknown_number(): void
    {
        $this->postJson('/api/v1/account/delete/otp/request', ['phone' => '9000000000'])
            ->assertNotFound()
            ->assertJsonPath('code', 'ACCOUNT_NOT_FOUND');
    }

    public function test_api_rejects_wrong_code_and_keeps_account(): void
    {
        $challengeId = $this->postJson('/api/v1/account/delete/otp/request', ['phone' => '+919876543210'])
            ->json('data.challenge_id');

        $wrong = $this->code() === '000000' ? '111111' : '000000';

        $this->postJson('/api/v1/account/delete/confirm', [
            'challenge_id' => $challengeId,
            'phone' => '+919876543210',
            'code' => $wrong,
        ])->assertUnprocessable()->assertJsonPath('code', 'OTP_INVALID');

        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
    }

    public function test_login_code_cannot_be_used_to_delete_account(): void
    {
        $challengeId = $this->postJson('/api/v1/auth/otp/request', ['phone' => '+919876543210', 'purpose' => 'client_login'])
            ->json('data.challenge_id');

        $this->postJson('/api/v1/account/delete/confirm', [
            'challenge_id' => $challengeId,
            'phone' => '+919876543210',
            'code' => $this->code(),
        ])->assertUnprocessable();

        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
    }

    public function test_resend_is_throttled_until_cooldown_passes(): void
    {
        $this->postJson('/api/v1/account/delete/otp/request', ['phone' => '+919876543210'])->assertOk();

        $this->postJson('/api/v1/account/delete/otp/resend', ['phone' => '+919876543210'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'OTP_THROTTLED');

        $this->travel(61)->seconds();

        $this->postJson('/api/v1/account/delete/otp/resend', ['phone' => '+919876543210'])->assertOk();
    }

    public function test_public_web_page_deletes_account_after_otp(): void
    {
        $this->get('/delete-account')->assertOk()->assertSee('Delete your account');

        $this->post('/delete-account/otp', ['phone' => '9876543210'])->assertRedirect('/delete-account');
        $this->get('/delete-account')->assertSee('+919876543210')->assertSee('Delete my account permanently');

        $this->post('/delete-account/confirm', ['code' => $this->code(), 'confirm' => '1'])
            ->assertRedirect('/delete-account/done');

        $this->get('/delete-account/done')->assertOk()->assertSee('Your account has been deleted');
        $this->assertDatabaseMissing('users', ['id' => $this->user->id]);
    }

    public function test_public_web_page_requires_confirmation_tick(): void
    {
        $this->post('/delete-account/otp', ['phone' => '9876543210']);

        $this->post('/delete-account/confirm', ['code' => $this->code()])
            ->assertSessionHasErrors('confirm');

        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
    }
}
