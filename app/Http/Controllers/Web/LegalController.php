<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class LegalController extends Controller
{
    /** Audience slug => human title. Order is the order shown on the index page. */
    public const POLICIES = [
        'user' => 'Customer privacy policy',
        'shop-owner' => 'Shop owner privacy policy',
        'admin' => 'Administrator privacy policy',
    ];

    public const AUDIENCES = ['user', 'shop-owner', 'admin'];

    public function index(): View
    {
        return view('legal.privacy.index', [
            'policies' => self::POLICIES,
        ]);
    }

    public function show(string $audience): View
    {
        abort_unless(isset(self::POLICIES[$audience]), 404);

        return view('legal.privacy.layout', [
            'audience' => $audience,
            'policyTitle' => self::POLICIES[$audience],
            'policies' => self::POLICIES,
        ]);
    }
}
