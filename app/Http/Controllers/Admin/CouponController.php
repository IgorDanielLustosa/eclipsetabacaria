<?php

namespace App\Http\Controllers\Admin;

use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/** Cupons da loja ativa; cupons globais (store_id NULL) só pelo Super Administrador. */
class CouponController extends AdminController
{
    public function index(): Response
    {
        $this->requirePermission('coupons.view');
        $coupons = Coupon::query()
            ->where(fn ($q) => $q->where('store_id', $this->currentStore()->id)
                ->when($this->user()->isSuperAdmin(), fn ($w) => $w->orWhereNull('store_id')))
            ->latest()->get();

        return $this->page('Admin/Coupons', [
            'coupons' => $coupons->map(fn (Coupon $c) => [
                ...$c->only(['id', 'code', 'type', 'max_uses', 'used_count', 'active']),
                'value' => (float) $c->value, 'min_subtotal' => (float) $c->min_subtotal, 'global' => $c->store_id === null,
                'starts_at' => $c->starts_at?->format('Y-m-d'), 'ends_at' => $c->ends_at?->format('Y-m-d'),
            ]),
            'abilities' => ['create' => $this->can('coupons.create'), 'update' => $this->can('coupons.update'),
                'delete' => $this->can('coupons.delete'), 'global' => $this->user()->isSuperAdmin()],
        ], 'Cupons');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requirePermission('coupons.create');
        $data = $this->validated($request);
        $coupon = new Coupon($data);
        $coupon->store_id = ($request->boolean('global') && $this->user()->isSuperAdmin()) ? null : $this->currentStore()->id;
        $coupon->save();

        return back()->with('success', 'Cupom criado.');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $this->requirePermission('coupons.update');
        $this->ensureCoupon($coupon);
        $coupon->update($this->validated($request, $coupon));

        return back()->with('success', 'Cupom atualizado.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $this->requirePermission('coupons.delete');
        $this->ensureCoupon($coupon);
        $coupon->delete();

        return back()->with('success', 'Cupom excluído.');
    }

    private function ensureCoupon(Coupon $coupon): void
    {
        $ok = $coupon->store_id === null ? $this->user()->isSuperAdmin() : (int) $coupon->store_id === $this->currentStore()->id;
        abort_unless($ok, 404);
    }

    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => mb_strtoupper(trim((string) $request->input('code')))]);

        return $request->validate([
            'code' => ['required', 'regex:/^[A-Z0-9_-]{3,40}$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0.01', $request->input('type') === 'percent' ? 'max:100' : 'max:100000'],
            'min_subtotal' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'active' => ['boolean'],
        ], ['code.regex' => 'Código: 3 a 40 letras, números, - ou _.']) + ['min_subtotal' => $request->input('min_subtotal') ?: 0];
    }
}
