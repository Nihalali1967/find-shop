<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\LegalController as WebLegalController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class LegalController extends Controller
{
    /**
     * List privacy policies
     *
     * Public. Returns one entry per audience (user, shop-owner, admin) with the
     * public web URL that can be opened in a browser or WebView.
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "audience": "user",
     *       "title": "Customer privacy policy",
     *       "url": "https://example.com/privacy-policy/user",
     *       "updated_at": "2026-12-01"
     *     }
     *   ]
     * }
     */
    public function privacyPolicies(): JsonResponse
    {
        $data = collect(WebLegalController::POLICIES)
            ->map(fn (string $title, string $audience) => $this->summary($audience, $title))
            ->values();

        return response()->json(['data' => $data]);
    }

    /**
     * Get a privacy policy
     *
     * Public. `content_html` is the policy body (without site navigation),
     * ready to render in a WebView or HTML text component.
     *
     * @urlParam audience string required One of: user, shop-owner, admin. Example: user
     * @response 200 {
     *   "data": {
     *     "audience": "user",
     *     "title": "Customer privacy policy",
     *     "url": "https://example.com/privacy-policy/user",
     *     "updated_at": "2026-12-01",
     *     "contact_email": "privacy@example.com",
     *     "content_html": "<p>This policy explains…</p>"
     *   }
     * }
     */
    public function privacyPolicy(string $audience): JsonResponse
    {
        abort_unless(isset(WebLegalController::POLICIES[$audience]), 404);

        $title = WebLegalController::POLICIES[$audience];

        $html = trim(view("legal.privacy.{$audience}")->render())
            ."\n".trim(view('legal.privacy.common')->render());

        return response()->json([
            'data' => $this->summary($audience, $title) + [
                'contact_email' => config('marketplace.legal.contact_email'),
                'content_html' => $html,
            ],
        ]);
    }

    private function summary(string $audience, string $title): array
    {
        return [
            'audience' => $audience,
            'title' => $title,
            'url' => route('legal.privacy.show', $audience),
            'updated_at' => Carbon::parse(config('marketplace.legal.privacy_updated_at'))->toDateString(),
        ];
    }
}
