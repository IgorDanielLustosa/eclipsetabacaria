<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use App\Services\CartService;
use App\Services\StoreContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'settings' => fn () => SiteSetting::publicData(),
            'auth' => fn () => ['user' => $user ? $this->userPayload($request) : null],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }

    /** Dados mínimos para montar menus. A autorização real é sempre feita no servidor. */
    private function userPayload(Request $request): array
    {
        $user = $request->user();
        $payload = [
            'name' => $user->name,
            'email' => $user->email,
            'is_staff' => $user->isStaff(),
            'is_customer' => $user->isCustomer(),
            'is_super_admin' => $user->isSuperAdmin(),
            'eligible' => $user->isEligibleCustomer(),
            'cart_count' => 0,
        ];
        if ($payload['eligible']) {
            $payload['cart_count'] = app(CartService::class)->cartFor($user)->items()->sum('quantity');
        }
        if ($payload['is_staff']) {
            $context = app(StoreContext::class);
            $store = $context->current($user);
            $payload['store'] = $store?->only(['id', 'name']);
            $payload['stores'] = $context->available($user)->map->only(['id', 'name'])->values();
            $payload['permissions'] = $user->permissionsIn($store?->id);
            $payload['role'] = $user->roleLabel();
        }

        return $payload;
    }
}
