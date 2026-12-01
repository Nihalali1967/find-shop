<?php

namespace App\Services\Account;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\Notification;
use App\Models\OnboardingGrant;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSearchDocument;
use App\Models\Shop;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Chat\ChatService;
use App\Services\Media\ImageProcessor;
use Illuminate\Support\Facades\DB;

/**
 * Self-service account erasure. Records are hard-deleted (not soft-deleted) so the
 * phone number, shop name and slug become free again and no personal data lingers.
 */
class AccountDeletionService
{
    public function __construct(private readonly ImageProcessor $images) {}

    /**
     * Delete a user account entirely, including the shop they own (if any).
     */
    public function deleteUser(User $user, ?string $reason = null, ?string $ip = null): void
    {
        $files = [];

        DB::transaction(function () use ($user, $reason, $ip, &$files) {
            if ($shop = Shop::withTrashed()->where('owner_id', $user->id)->first()) {
                $files = $this->purgeShop($shop);
            }

            $this->purgeConversations(Conversation::query()->where('client_id', $user->id)->pluck('id')->all());

            ConversationParticipant::query()
                ->where('participant_type', ChatService::TYPE_USER)
                ->where('participant_id', $user->id)
                ->delete();

            Notification::query()
                ->where('recipient_type', ChatService::TYPE_USER)
                ->where('recipient_id', $user->id)
                ->delete();

            OnboardingGrant::query()->where('user_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();

            AuditLogger::log('account.deleted', subject: $user, actor: $user, meta: array_filter(['reason' => $reason]), ip: $ip);

            $user->delete();
        });

        $this->deleteFiles($files);
    }

    /**
     * Delete the shop a user owns (products, images, chats). The user keeps their
     * customer account; only tokens issued for the shop app are revoked.
     */
    public function deleteShop(Shop $shop, ?string $reason = null, ?string $ip = null): void
    {
        $files = [];
        $owner = $shop->owner;

        DB::transaction(function () use ($shop, $owner, $reason, $ip, &$files) {
            AuditLogger::log('shop.self_deleted', subject: $shop, actor: $owner, meta: array_filter([
                'name' => $shop->name,
                'reason' => $reason,
            ]), ip: $ip);

            $files = $this->purgeShop($shop);

            $owner?->tokens()->get()
                ->filter(fn ($token) => collect($token->abilities)->contains(fn ($a) => str_starts_with($a, 'shop')))
                ->each->delete();
        });

        $this->deleteFiles($files);
    }

    /**
     * @return list<string> image paths to remove from storage after commit
     */
    protected function purgeShop(Shop $shop): array
    {
        $productIds = Product::withTrashed()->where('shop_id', $shop->id)->pluck('id')->all();

        $files = ProductImage::query()->whereIn('product_id', $productIds)->get(['path', 'thumb_path'])
            ->flatMap(fn ($image) => [$image->path, $image->thumb_path])
            ->filter()
            ->values()
            ->all();

        ProductImage::query()->whereIn('product_id', $productIds)->delete();
        ProductSearchDocument::query()->whereIn('product_id', $productIds)->delete();
        DB::table('product_colors')->whereIn('product_id', $productIds)->delete();
        DB::table('product_view_counts')->whereIn('product_id', $productIds)->delete();
        Product::withTrashed()->whereIn('id', $productIds)->forceDelete();

        $this->purgeConversations(Conversation::query()->where('shop_id', $shop->id)->pluck('id')->all());

        Notification::query()
            ->where('recipient_type', ChatService::TYPE_SHOP)
            ->where('recipient_id', $shop->id)
            ->delete();

        $shop->statusEvents()->delete();
        $shop->forceDelete();

        return $files;
    }

    /**
     * @param  list<int>  $ids
     */
    protected function purgeConversations(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        Message::query()->whereIn('conversation_id', $ids)->delete();
        ConversationParticipant::query()->whereIn('conversation_id', $ids)->delete();
        Conversation::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @param  list<string>  $paths
     */
    protected function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $this->images->delete($path);
        }
    }
}
