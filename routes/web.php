<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\Shop;
use Illuminate\Support\Facades\Route;

/*
| Site institucional público — SEM produtos, preços, categorias ou imagens de produtos.
*/
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/sobre', 'about')->name('about');
    Route::get('/atendimento', 'service')->name('service');
    Route::get('/contato', 'contact')->name('contact');
    Route::get('/privacidade', 'privacy')->name('privacy');
    Route::get('/termos', 'terms')->name('terms');
});
Route::post('/contato', [ContactMessageController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

/*
| Autenticação e cadastro (visitantes).
*/
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'create'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/cadastro', [RegisterController::class, 'create'])->name('register');
    Route::post('/cadastro', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');
    Route::get('/esqueci-senha', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/esqueci-senha', [PasswordResetController::class, 'email'])->middleware('throttle:password')->name('password.email');
    Route::get('/redefinir-senha/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/redefinir-senha', [PasswordResetController::class, 'update'])->middleware('throttle:password')->name('password.update');
    Route::get('/confirmar-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/confirmar-email', [EmailVerificationController::class, 'resend'])->middleware('throttle:verification')->name('verification.send');
});
// Link do e-mail: assinado e com validade; não inicia sessão.
Route::get('/confirmar-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:verification'])->whereNumber('id')->name('verification.verify');
// Compatibilidade com o endereço antigo do login.
Route::redirect('/auth', '/entrar', 301);

Route::middleware('auth')->group(function () {
    Route::post('/sair', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/conta', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/conta', [AccountController::class, 'update'])->name('account.update');
    Route::put('/conta/senha', [AccountController::class, 'password'])->middleware('throttle:password')->name('account.password');
    Route::post('/conta/sessoes', [AccountController::class, 'logoutOtherSessions'])->middleware('throttle:password')->name('account.sessions');
    Route::post('/conta/enderecos', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put('/conta/enderecos/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::delete('/conta/enderecos/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');

    Route::get('/conta/2fa', [MfaController::class, 'setup'])->name('mfa.setup');
    Route::post('/conta/2fa', [MfaController::class, 'enable'])->middleware('throttle:mfa')->name('mfa.enable');
    Route::delete('/conta/2fa', [MfaController::class, 'disable'])->middleware('throttle:mfa')->name('mfa.disable');
    Route::get('/verificacao', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/verificacao', [MfaController::class, 'verify'])->middleware('throttle:mfa')->name('mfa.verify');
});

/*
| Catálogo privado e compras: login + conta ativa + e-mail verificado + 18 anos (recalculado) + permissão.
*/
Route::middleware(['auth', 'customer', 'throttle:shop'])->group(function () {
    Route::get('/catalogo', [Shop\CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/catalogo/{slug}', [Shop\CatalogController::class, 'show'])->where('slug', '[a-z0-9-]{1,120}')->name('catalog.show');
    Route::get('/carrinho', [Shop\CartController::class, 'show'])->name('cart.show');
    Route::post('/carrinho', [Shop\CartController::class, 'store'])->name('cart.store');
    Route::patch('/carrinho/{item}', [Shop\CartController::class, 'update'])->whereNumber('item')->name('cart.update');
    Route::delete('/carrinho/{item}', [Shop\CartController::class, 'destroy'])->whereNumber('item')->name('cart.destroy');
    Route::post('/carrinho/cupom', [Shop\CartController::class, 'coupon'])->name('cart.coupon');
    Route::get('/finalizar', [Shop\CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/finalizar', [Shop\CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    Route::get('/meus-pedidos', [Shop\OrderController::class, 'index'])->name('orders.index');
    Route::get('/meus-pedidos/{order}', [Shop\OrderController::class, 'show'])->name('orders.show');
    Route::post('/meus-pedidos/{order}/cancelar', [Shop\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/meus-pedidos/{order}/avaliar', [Shop\OrderController::class, 'review'])->name('orders.review');
});

// Endereços antigos do catálogo público passam a exigir login.
Route::redirect('/produtos', '/catalogo', 301);
Route::get('/produtos/{slug}', fn (string $slug) => redirect()->route('catalog.show', $slug, 301))->where('slug', '[a-z0-9-]{1,120}');

// Imagens privadas: exigem login e autorização (cliente apto ou equipe da loja).
Route::get('/media/produtos/{product}', [ProductImageController::class, 'show'])
    ->middleware(['auth', 'throttle:shop'])->whereUuid('product')->name('products.image');

/*
| Painel administrativo: equipe + 2FA (obrigatório para Super Admin) + permissão por rota.
| Operações críticas exigem confirmação recente de senha (password.confirm).
*/
Route::middleware(['auth', 'staff', 'throttle:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('index');
    Route::post('/loja', [Admin\DashboardController::class, 'switchStore'])->name('store.switch');

    Route::middleware('permission:orders.view')->group(function () {
        Route::get('/pedidos', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/pedidos/novo', [Admin\OrderController::class, 'create'])->middleware('permission:orders.create')->name('orders.create');
        Route::post('/pedidos', [Admin\OrderController::class, 'store'])->middleware('permission:orders.create')->name('orders.store');
        Route::get('/pedidos/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::post('/pedidos/{order}/status', [Admin\OrderController::class, 'transition'])->name('orders.transition');
        Route::post('/pedidos/{order}/entregador', [Admin\OrderController::class, 'assign'])->middleware('permission:deliveries.assign')->name('orders.assign');
        Route::post('/pedidos/{order}/cancelar', [Admin\OrderController::class, 'cancel'])->middleware('permission:orders.cancel')->name('orders.cancel');
        Route::post('/pedidos/{order}/pagamento', [Admin\OrderController::class, 'pay'])->middleware('permission:finance.manage|orders.manage')->name('orders.pay');
        Route::post('/pedidos/{order}/reembolso', [Admin\OrderController::class, 'refund'])->middleware(['permission:orders.refund|finance.refund', 'reauth'])->name('orders.refund');
    });

    Route::get('/cozinha', [Admin\KitchenController::class, 'index'])->middleware('permission:kitchen.view')->name('kitchen.index');
    Route::post('/cozinha/{order}', [Admin\KitchenController::class, 'update'])->middleware('permission:kitchen.update|orders.update')->name('kitchen.update');

    Route::middleware('permission:deliveries.view')->group(function () {
        Route::get('/entregas', [Admin\DeliveryController::class, 'index'])->name('deliveries.index');
        Route::post('/entregas/{order}', [Admin\DeliveryController::class, 'update'])->middleware('permission:deliveries.update|deliveries.manage')->name('deliveries.update');
        Route::post('/entregas/{order}/ocorrencia', [Admin\DeliveryController::class, 'occurrence'])->name('deliveries.occurrence');
    });

    Route::middleware('permission:products.view')->group(function () {
        Route::get('/produtos', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::post('/produtos', [Admin\ProductController::class, 'store'])->middleware('permission:products.create')->name('products.store');
        Route::post('/produtos/{product}', [Admin\ProductController::class, 'update'])->middleware('permission:products.update')->name('products.update');
        Route::delete('/produtos/{product}', [Admin\ProductController::class, 'destroy'])->middleware('permission:products.delete')->name('products.destroy');
        Route::post('/categorias', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categorias/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categorias/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::middleware('permission:coupons.view')->group(function () {
        Route::get('/cupons', [Admin\CouponController::class, 'index'])->name('coupons.index');
        Route::post('/cupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
        Route::put('/cupons/{coupon}', [Admin\CouponController::class, 'update'])->name('coupons.update');
        Route::delete('/cupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');
    });

    Route::get('/regioes', [Admin\DeliveryZoneController::class, 'index'])->middleware('permission:deliveries.manage|settings.view')->name('zones.index');
    Route::middleware('permission:deliveries.manage')->group(function () {
        Route::post('/regioes', [Admin\DeliveryZoneController::class, 'store'])->name('zones.store');
        Route::put('/regioes/{zone}', [Admin\DeliveryZoneController::class, 'update'])->name('zones.update');
        Route::delete('/regioes/{zone}', [Admin\DeliveryZoneController::class, 'destroy'])->name('zones.destroy');
    });

    Route::middleware('permission:settings.view')->group(function () {
        Route::get('/configuracoes', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/configuracoes/loja', [Admin\SettingsController::class, 'updateStore'])->middleware('permission:settings.update')->name('settings.store');
        Route::put('/configuracoes/site', [Admin\SettingsController::class, 'updateSite'])->middleware('permission:settings.update')->name('settings.site');
    });

    Route::middleware('permission:messages.view')->group(function () {
        Route::get('/mensagens', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::patch('/mensagens/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
        Route::delete('/mensagens/{message}', [Admin\MessageController::class, 'destroy'])->middleware('permission:messages.manage')->name('messages.destroy');
    });

    Route::middleware('permission:users.view|customers.view')->group(function () {
        Route::get('/usuarios', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [Admin\UserController::class, 'store'])->middleware(['permission:users.create', 'reauth'])->name('users.store');
        Route::put('/usuarios/{user}', [Admin\UserController::class, 'update'])->middleware('permission:users.update')->name('users.update');
        Route::get('/usuarios/{user}/permissoes', [Admin\UserController::class, 'overrides'])->middleware('permission:users.manage')->name('users.overrides');
        Route::put('/usuarios/{user}/perfis', [Admin\UserController::class, 'roles'])->middleware(['permission:users.update', 'reauth'])->name('users.roles');
        Route::put('/usuarios/{user}/permissoes', [Admin\UserController::class, 'permissions'])->middleware(['permission:users.manage', 'reauth'])->name('users.permissions');
        Route::put('/usuarios/{user}/status', [Admin\UserController::class, 'status'])->middleware(['permission:users.suspend|users.delete', 'reauth'])->name('users.status');
        Route::put('/usuarios/{user}/promover', [Admin\UserController::class, 'promote'])->middleware(['permission:users.manage', 'reauth'])->name('users.promote');
        Route::put('/usuarios/{user}/nascimento', [Admin\UserController::class, 'birthdate'])->middleware(['permission:users.update', 'reauth'])->name('users.birthdate');
    });

    Route::middleware('permission:roles.view')->group(function () {
        Route::get('/funcoes', [Admin\RoleController::class, 'index'])->name('roles.index');
        Route::post('/funcoes', [Admin\RoleController::class, 'store'])->middleware(['permission:roles.manage', 'reauth'])->name('roles.store');
        Route::put('/funcoes/{role}', [Admin\RoleController::class, 'update'])->middleware(['permission:roles.manage', 'reauth'])->name('roles.update');
    });

    Route::middleware('permission:stores.view')->group(function () {
        Route::get('/lojas', [Admin\StoreController::class, 'index'])->name('stores.index');
        Route::post('/lojas', [Admin\StoreController::class, 'store'])->middleware(['permission:stores.manage', 'reauth'])->name('stores.store');
        Route::put('/lojas/{store}', [Admin\StoreController::class, 'update'])->middleware(['permission:stores.manage', 'reauth'])->name('stores.update');
    });

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/relatorios', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/relatorios/exportar', [Admin\ReportController::class, 'export'])->middleware(['permission:reports.export', 'throttle:export'])->name('reports.export');
    });

    // Auditoria: somente leitura (não há rotas de edição/exclusão).
    Route::middleware('permission:audit.view')->group(function () {
        Route::get('/auditoria', [Admin\AuditController::class, 'index'])->name('audit.index');
        Route::get('/auditoria/exportar', [Admin\AuditController::class, 'export'])->middleware(['permission:audit.export', 'throttle:export'])->name('audit.export');
        Route::post('/auditoria/verificar', [Admin\AuditController::class, 'verify'])->middleware('permission:audit.manage')->name('audit.verify');
        Route::get('/auditoria/{log}', [Admin\AuditController::class, 'show'])->whereNumber('log')->name('audit.show');
    });
});
