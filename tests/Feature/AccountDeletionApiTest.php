<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Shop;
use App\Models\Subcategory;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountDeletionApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Shop $shop;

    private Product $product;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(TaxonomySeeder::class);

        $this->owner = User::factory()->create();
        $this->shop = Shop::create([
            'owner_id' => $this->owner->id,
            'name' => 'Quarry Works',
            'name_key' => 'quarry works',
            'slug' => 'quarry-works',
            'locality' => 'Jaipur',
            'pincode' => '302001',
            'address' => 'Stone Market',
            'status' => Shop::STATUS_ACTIVE,
        ]);

        $this->product = Product::create([
            'shop_id' => $this->shop->id,
            'subcategory_id' => Subcategory::first()->id,
            'unit_id' => Unit::where('code', 'meter')->value('id'),
            'name' => 'Quarry marble',
            'title' => 'Quarry marble slab',
            'description' => 'Listing',
            'unit_count' => 1,
            'price_paise' => 90000,
            'status' => Product::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        Storage::disk('public')->put('products/q.jpg', 'img');
        ProductImage::create(['product_id' => $this->product->id, 'path' => 'products/q.jpg', 'sort_order' => 1]);

        $this->client = User::factory()->create();
    }

    private function startConversation(): Conversation
    {
        $token = $this->client->createToken('api', ['client'])->plainTextToken;

        $id = $this->withApiToken($token)
            ->postJson('/api/v1/client/conversations', ['product_id' => $this->product->id])
            ->assertCreated()
            ->json('data.id');

        $this->withApiToken($token)
            ->postJson("/api/v1/conversations/{$id}/messages", ['body' => 'Is this available?', 'client_message_id' => 'm1'])
            ->assertSuccessful();

        return Conversation::findOrFail($id);
    }

    public function test_deletion_requires_confirmation(): void
    {
        $token = $this->client->createToken('api', ['client'])->plainTextToken;

        $this->withApiToken($token)->deleteJson('/api/v1/me')->assertUnprocessable()->assertJsonValidationErrors('confirm');
        $this->withApiToken($token)->deleteJson('/api/v1/shop/account', ['confirm' => false])->assertUnprocessable();

        $this->assertDatabaseHas('users', ['id' => $this->client->id]);
    }

    public function test_client_can_delete_their_account(): void
    {
        $conversation = $this->startConversation();
        $token = $this->client->createToken('api', ['client'])->plainTextToken;

        $this->withApiToken($token)
            ->deleteJson('/api/v1/me', ['confirm' => true, 'reason' => 'No longer needed'])
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('users', ['id' => $this->client->id]);
        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
        $this->assertSame(0, Message::where('conversation_id', $conversation->id)->count());
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $this->client->id, 'tokenable_type' => User::class]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.deleted', 'subject_id' => $this->client->id]);

        // The shop is untouched and the token no longer works.
        $this->assertDatabaseHas('shops', ['id' => $this->shop->id]);
        $this->withApiToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_deleting_a_user_who_owns_a_shop_removes_the_shop(): void
    {
        $token = $this->owner->createToken('api', ['client'])->plainTextToken;

        $this->withApiToken($token)->deleteJson('/api/v1/me', ['confirm' => true])->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $this->owner->id]);
        $this->assertDatabaseMissing('shops', ['id' => $this->shop->id]);
        $this->assertDatabaseMissing('products', ['id' => $this->product->id]);
        Storage::disk('public')->assertMissing('products/q.jpg');
    }

    public function test_shop_owner_can_delete_their_shop_and_keep_customer_account(): void
    {
        $conversation = $this->startConversation();
        $shopToken = $this->owner->createToken('api', ['shop'])->plainTextToken;
        $clientToken = $this->owner->createToken('api', ['client'])->plainTextToken;

        $this->withApiToken($shopToken)
            ->deleteJson('/api/v1/shop/account', ['confirm' => true])
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('shops', ['id' => $this->shop->id]);
        $this->assertDatabaseMissing('products', ['id' => $this->product->id]);
        $this->assertDatabaseMissing('product_images', ['product_id' => $this->product->id]);
        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
        Storage::disk('public')->assertMissing('products/q.jpg');
        $this->assertDatabaseHas('audit_logs', ['action' => 'shop.self_deleted', 'subject_id' => $this->shop->id]);

        // Owner remains a customer; only shop tokens are revoked.
        $this->assertDatabaseHas('users', ['id' => $this->owner->id]);
        $this->withApiToken($shopToken)->getJson('/api/v1/me')->assertUnauthorized();
        $this->withApiToken($clientToken)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.capabilities.owns_shop', false);

        // Shop name is free to register again.
        $this->assertTrue(app(\App\Services\Shops\ShopService::class)->isNameAvailable('Quarry Works'));
    }

    public function test_suspended_shop_can_still_be_deleted(): void
    {
        $this->shop->forceFill(['status' => Shop::STATUS_SUSPENDED])->save();
        $token = $this->owner->createToken('api', ['shop:restricted'])->plainTextToken;

        $this->withApiToken($token)->deleteJson('/api/v1/shop/account', ['confirm' => true])->assertOk();

        $this->assertDatabaseMissing('shops', ['id' => $this->shop->id]);
    }

    public function test_deleting_shop_without_one_returns_not_found(): void
    {
        $token = $this->client->createToken('api', ['client'])->plainTextToken;

        $this->withApiToken($token)
            ->deleteJson('/api/v1/shop/account', ['confirm' => true])
            ->assertNotFound()
            ->assertJsonPath('code', 'SHOP_MISSING');
    }
}
