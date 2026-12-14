<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Client;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LlcSiteController;
use App\Http\Controllers\ProductController;
use App\Models\PaymentMethod;
use App\Services\Gateways;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/* ---------------- Public ---------------- */
Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/start/{product:slug}', [Client\StartController::class, 'show'])->name('llc.start');
Route::post('/start/{product:slug}', [Client\StartController::class, 'details'])->middleware('throttle:30,1,r20')->name('llc.start.details');
Route::get('/start/{product:slug}/account', [Client\StartController::class, 'account'])->name('llc.account');
Route::post('/start/{product:slug}/account', [Client\StartController::class, 'createAccount'])->middleware('throttle:'.(app()->isLocal() ? 60 : 10).',1,r21')->name('llc.account.store');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/courses', [ProductController::class, 'index'])->defaults('group', 'courses')->name('courses');
Route::get('/digital-products', [ProductController::class, 'index'])->defaults('group', 'digital')->name('digital');
Route::get('/business-services', [ProductController::class, 'index'])->defaults('group', 'business')->name('business');
Route::get('/categories', [HomeController::class, 'categories'])->name('categories');
Route::get('/categories/{slug}', [HomeController::class, 'category'])->name('category');
Route::get('/business-bank-account', [HomeController::class, 'bank'])->name('bank');
Route::get('/llc-formation', [HomeController::class, 'llc'])->name('llc');
Route::get('/pricing', [HomeController::class, 'pricing'])->name('pricing');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');
Route::post('/contact', [HomeController::class, 'contactSend'])->middleware('throttle:5,1,r1')->name('contact.send');
Route::get('/faq', [HomeController::class, 'faq'])->name('faq');
Route::get('/privacy-policy', [HomeController::class, 'page'])->defaults('slug', 'privacy-policy')->name('privacy');
Route::get('/terms-and-conditions', [HomeController::class, 'page'])->defaults('slug', 'terms-and-conditions')->name('terms');
Route::get('/refund-policy', [HomeController::class, 'page'])->defaults('slug', 'refund-policy')->name('refund-policy');

/* ---------------- Global LLC storefront (404 on the ads site) ---------------- */
Route::controller(LlcSiteController::class)->group(function () {
    Route::get('/states', 'states')->name('llc.states');
    Route::get('/states/{slug}', 'state')->name('llc.state');
    Route::get('/services', 'services')->name('llc.services');
    Route::get('/services/{slug}', 'service')->name('llc.service');
    Route::get('/resources', 'resources')->name('llc.resources');
    Route::get('/resources/{slug}', 'article')->name('llc.article');
    Route::get('/llc-cost-calculator', 'calculator')->name('llc.calculator');
    Route::get('/find-my-plan', 'findPlan')->name('llc.find');
    Route::get('/track-order', 'track')->name('llc.track');
    Route::post('/track-order', 'trackLookup')->middleware('throttle:15,1,r2')->name('llc.track.lookup');
    Route::get('/book-consultation', 'consult')->name('llc.consult');
    Route::post('/book-consultation', 'consultStore')->middleware('throttle:5,1,r3')->name('llc.consult.store');
    Route::get('/robots.txt', 'robots');
    Route::get('/llms.txt', 'llms');
    Route::get('/sitemap.xml', 'sitemap');
});
Route::get('/ref/{code}', function (Request $r, string $code) {
    $r->session()->put('ref', $code);

    return redirect()->route('register');
})->name('referral.link');

/* ---------------- Live chat (guests + clients) ---------------- */
Route::prefix('chat')->name('chat.')->middleware('throttle:60,1,r4')->group(function () {
    Route::post('/start', [ChatController::class, 'start'])->name('start');
    Route::get('/messages', [ChatController::class, 'messages'])->name('messages');
    Route::post('/send', [ChatController::class, 'send'])->name('send');
    Route::get('/file/{message}', [ChatController::class, 'file'])->name('file');
});

/* ---------------- Webhooks (signature verified, CSRF exempt) ---------------- */
Route::post('/webhooks/stripe', function (Request $r, Gateways $gw) {
    $pm = PaymentMethod::where('driver', 'stripe')->where('is_active', true)->first();
    abort_unless($pm && $gw->handleStripeWebhook($pm, $r->getContent(), $r->header('Stripe-Signature')), 400);

    return response('ok');
});

/* Demo client: one link that signs in a sample customer with sample orders and documents. */
Route::get('/demo', function () {
    if (! \App\Services\DemoService::enabled()) {
        return response('Demo is switched off. Add APP_DEMO=true to the .env file, then reload.', 403);
    }
    $u = app(\App\Services\DemoService::class)->ensure();
    \Illuminate\Support\Facades\Auth::login($u);
    request()->session()->regenerate();

    return redirect('/dashboard');
})->name('demo');

/* ---------------- Auth ---------------- */
Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    Route::get('/register', fn () => redirect()->route('login', array_filter(['email' => request('email')])))->name('register'); // sign-up now lives on the sign-in page
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:'.(app()->isLocal() ? 60 : 10).',1,r5');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login/check', [AuthController::class, 'checkEmail'])->middleware('throttle:'.(app()->isLocal() ? 120 : 20).',1,r6')->name('login.check');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:'.(app()->isLocal() ? 60 : 8).',1,r7');
    Route::get('/login/code', [AuthController::class, 'showOtp'])->name('login.otp');
    Route::post('/login/code', [AuthController::class, 'verifyOtp'])->middleware('throttle:'.(app()->isLocal() ? 60 : 10).',1,r8')->name('login.otp.verify');
    Route::post('/login/code/resend', [AuthController::class, 'resendOtp'])->middleware('throttle:5,1,r9')->name('login.otp.resend');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:5,1,r10')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/email/verify', fn () => view('auth.verify'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect('/dashboard')->with('status', 'Email verified. Welcome aboard!');
    })->middleware('signed')->name('verification.verify');
    Route::post('/email/verify-code', [AuthController::class, 'verifyCode'])->middleware('throttle:10,1,r11')->name('verification.code');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerifyCode'])->middleware('throttle:5,1,r12')->name('verification.send');
});

/* ---------------- Client area ---------------- */
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [Client\AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/notifications', [Client\AccountController::class, 'notifications'])->name('notifications');
    Route::get('/profile', [Client\AccountController::class, 'profile'])->name('profile');
    Route::put('/profile', [Client\AccountController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [Client\AccountController::class, 'updatePassword'])->name('profile.password');

    Route::get('/wallet', [Client\WalletController::class, 'index'])->name('wallet');
    Route::get('/wallet/add-funds', [Client\WalletController::class, 'addFunds'])->name('wallet.add');
    Route::post('/wallet/deposit', [Client\WalletController::class, 'deposit'])->middleware('throttle:10,1,r13')->name('wallet.deposit');
    Route::get('/wallet/paypal/return', [Client\WalletController::class, 'paypalReturn'])->name('wallet.paypal.return');

    Route::get('/shop', [Client\ShopController::class, 'index'])->name('shop.index');
    Route::get('/shop/esim', [Client\ShopController::class, 'esim'])->name('shop.esim');
    Route::post('/shop/esim', [Client\ShopController::class, 'esimOrder'])->middleware('throttle:30,1,r24')->name('shop.esim.order');

    Route::get('/pay', [Client\PayController::class, 'show'])->name('pay');
    Route::post('/pay', [Client\PayController::class, 'submit'])->middleware('throttle:15,1,r22')->name('pay.submit');
    Route::get('/pay/done', [Client\PayController::class, 'done'])->name('pay.done');

    Route::post('/coupon/check', [Client\OrderController::class, 'couponCheck'])->middleware('throttle:40,1,r14')->name('coupon.check');
    Route::post('/checkout/{product}', [Client\OrderController::class, 'checkout'])->middleware('throttle:20,1,r15')->name('checkout');
    Route::get('/orders', [Client\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Client\OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/qr', [Client\OrderController::class, 'qr'])->name('orders.qr');
    Route::post('/orders/{order}/auto-renew', [Client\OrderController::class, 'autoRenew'])->name('orders.autorenew');
    Route::get('/orders/{order}/receipt', [Client\OrderController::class, 'receipt'])->name('orders.receipt');
    Route::post('/orders/{order}/messages', [Client\OrderController::class, 'message'])->middleware('throttle:30,1,r16')->name('orders.message');
    Route::get('/orders/{order}/documents/{document}/download', [Client\OrderController::class, 'downloadDocument'])->name('orders.documents.download');
    Route::get('/orders/{order}/documents/{document}/view', [Client\OrderController::class, 'viewDocument'])->name('orders.documents.view');
    Route::get('/documents', fn () => redirect()->route('my-llc.index'))->name('documents.index');
    Route::post('/orders/{order}/state-fee', [Client\OrderController::class, 'payStateFee'])->middleware('throttle:10,1,r17')->name('orders.state-fee');
    Route::post('/orders/{order}/info', [Client\OrderController::class, 'submitInfo'])->name('orders.info');
    Route::post('/orders/{order}/documents/{document}', [Client\OrderController::class, 'uploadDocument'])->name('orders.documents.upload');

    Route::get('/invoices', [Client\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [Client\InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/pay', [Client\InvoiceController::class, 'pay'])->middleware('throttle:10,1,r18')->name('invoices.pay');
    Route::get('/mailbox', [Client\LlcController::class, 'mailbox'])->name('mailbox.index');
    Route::get('/my-llc', [Client\OrderController::class, 'completedDocuments'])->name('my-llc.index');
    Route::get('/my-llc/{order}', [Client\LlcController::class, 'show'])->name('my-llc.show');
    Route::get('/my-llc/{order}/mail/{item}/download', [Client\LlcController::class, 'mailDownload'])->name('my-llc.mail.download');
    Route::post('/my-llc/{order}/mail/{item}/read', [Client\LlcController::class, 'mailRead'])->name('my-llc.mail.read');

    Route::get('/compliance', [Client\GrowthController::class, 'compliance'])->name('compliance.index');
    Route::get('/compliance/{item}/file', [Client\GrowthController::class, 'file'])->name('compliance.file');
    Route::post('/compliance/{item}/done', [Client\GrowthController::class, 'done'])->name('compliance.done');
    Route::get('/referrals', [Client\GrowthController::class, 'referrals'])->name('referrals.index');

    Route::get('/downloads', [Client\DownloadController::class, 'index'])->name('downloads.index');
    Route::get('/downloads/{grant}/get', [Client\DownloadController::class, 'get'])->middleware('throttle:30,1,r19')->name('downloads.get');

    Route::get('/support', [Client\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/support/tickets/new', [Client\TicketController::class, 'create'])->name('tickets.create');
    Route::post('/support/tickets', [Client\TicketController::class, 'store'])->name('tickets.store');
    Route::get('/support/tickets/{ticket}', [Client\TicketController::class, 'show'])->name('tickets.show');
    Route::post('/support/tickets/{ticket}/reply', [Client\TicketController::class, 'reply'])->name('tickets.reply');
});

/* ---------------- Admin / staff ---------------- */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified'])->group(function () {
    // staff + admin: assigned orders and chat
    Route::middleware(['role:super_admin,admin,staff', 'perm'])->group(function () {
        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [Admin\OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
        Route::get('/orders/{id}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('/orders/{id}/status', [Admin\OrderController::class, 'status'])->name('orders.status');
        Route::post('/orders/{id}/llc-stage', [Admin\OrderController::class, 'llcStage'])->name('orders.llc-stage');
        Route::post('/orders/{id}/services', [Admin\OrderController::class, 'saveServices'])->name('orders.services');
        Route::post('/orders/{id}/mailbox', [Admin\OrderController::class, 'sendMail'])->name('orders.mailbox.send');
        Route::get('/orders/{id}/mailbox/{item}/download', [Admin\OrderController::class, 'downloadMail'])->name('orders.mailbox.download');
        Route::post('/orders/{id}/send-document', [Admin\OrderController::class, 'sendDocument'])->name('orders.documents.send');
        Route::post('/orders/{id}/approve-stock', [Admin\OrderController::class, 'approveStock'])->name('orders.approve-stock');
        Route::post('/orders/{id}/deliver', [Admin\OrderController::class, 'deliver'])->name('orders.deliver');
        Route::post('/orders/{id}/deliver-esim', [Admin\OrderController::class, 'deliverEsim'])->name('orders.deliver-esim');
        Route::post('/orders/{id}/notes', [Admin\OrderController::class, 'note'])->name('orders.note');
        Route::post('/orders/{id}/documents', [Admin\OrderController::class, 'requestDocument'])->name('orders.documents.request');
        Route::post('/orders/{id}/documents/{document}/review', [Admin\OrderController::class, 'reviewDocument'])->name('orders.documents.review');
        Route::get('/orders/{id}/documents/{document}/download', [Admin\OrderController::class, 'downloadDocument'])->name('orders.documents.download');

        Route::get('/chat', [Admin\SupportController::class, 'chats'])->name('chat.index');
        Route::get('/chat/{conversation}', [Admin\SupportController::class, 'chat'])->name('chat.show');
        Route::get('/chat/{conversation}/poll', [Admin\SupportController::class, 'poll'])->name('chat.poll');
        Route::post('/chat/{conversation}/reply', [Admin\SupportController::class, 'reply'])->name('chat.reply');
        Route::post('/chat/{conversation}/close', [Admin\SupportController::class, 'closeChat'])->name('chat.close');
    });

    // admin only
    Route::middleware(['role:super_admin,admin,staff', 'perm'])->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('products', Admin\ProductController::class)->except(['show']);
        Route::post('/products/{product}/stock-upload', [Admin\ProductController::class, 'uploadStock'])->name('products.stock.upload');
        Route::get('/stock-template', [Admin\ProductController::class, 'stockTemplate'])->name('products.stock.template');
        Route::post('/products/{product}/files', [Admin\ProductController::class, 'uploadFile'])->name('products.files.store');
        Route::delete('/products/{product}/files/{file}', [Admin\ProductController::class, 'deleteFile'])->name('products.files.destroy');
        Route::post('/products/{product}/addons', [Admin\ProductController::class, 'addAddon'])->name('products.addons.store');
        Route::delete('/products/{product}/addons/{addon}', [Admin\ProductController::class, 'deleteAddon'])->name('products.addons.destroy');
        Route::post('/products/{product}/fields', [Admin\ProductController::class, 'addField'])->name('products.fields.store');
        Route::delete('/products/{product}/fields/{field}', [Admin\ProductController::class, 'deleteField'])->name('products.fields.destroy');

        Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('/orders/{order}/assign', [Admin\OrderController::class, 'assign'])->name('orders.assign');
        Route::post('/orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');

        Route::get('/clients', [Admin\ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/{user}', [Admin\ClientController::class, 'show'])->name('clients.show');
        Route::post('/clients/{user}/wallet', [Admin\ClientController::class, 'adjust'])->name('clients.wallet');
        Route::post('/clients/{user}/topup', [Admin\ClientController::class, 'topup'])->name('clients.topup');
        Route::put('/clients/{user}', [Admin\ClientController::class, 'update'])->name('clients.update');

        Route::get('/reports/deposits', [Admin\ReportController::class, 'deposits'])->name('reports.deposits');
        Route::get('/reports/sales', [Admin\ReportController::class, 'sales'])->name('reports.sales');

        Route::get('/invoices', [Admin\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [Admin\InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [Admin\InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [Admin\InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/cancel', [Admin\InvoiceController::class, 'cancel'])->name('invoices.cancel');

        Route::get('/coupons', [Admin\CouponController::class, 'index'])->name('coupons.index');
        Route::get('/coupons/create', [Admin\CouponController::class, 'create'])->name('coupons.create');
        Route::post('/coupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
        Route::get('/coupons/{coupon}/edit', [Admin\CouponController::class, 'edit'])->name('coupons.edit');
        Route::put('/coupons/{coupon}', [Admin\CouponController::class, 'update'])->name('coupons.update');
        Route::post('/coupons/{coupon}/toggle', [Admin\CouponController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');

        Route::get('/consultations', [Admin\LlcAdminController::class, 'consultations'])->name('consultations');
        Route::put('/consultations/{consultation}', [Admin\LlcAdminController::class, 'consultationUpdate'])->name('consultations.update');
        Route::get('/compliance', [Admin\LlcAdminController::class, 'compliance'])->name('compliance.index');
        Route::post('/compliance', [Admin\LlcAdminController::class, 'complianceStore'])->name('compliance.store');
        Route::post('/compliance/bulk', [Admin\LlcAdminController::class, 'complianceBulk'])->name('compliance.bulk');
        Route::post('/compliance/{item}/done', [Admin\LlcAdminController::class, 'complianceDone'])->name('compliance.done');
        Route::post('/compliance/{item}/bill', [Admin\LlcAdminController::class, 'complianceBill'])->name('compliance.bill');
        Route::delete('/compliance/{item}', [Admin\LlcAdminController::class, 'complianceDestroy'])->name('compliance.destroy');

        Route::get('/emails', [Admin\EmailController::class, 'index'])->name('emails.index');
        Route::get('/emails/templates/{key}', [Admin\EmailController::class, 'edit'])->name('emails.edit');
        Route::put('/emails/templates/{key}', [Admin\EmailController::class, 'update'])->name('emails.update');
        Route::delete('/emails/templates/{key}', [Admin\EmailController::class, 'reset'])->name('emails.reset');
        Route::post('/emails/templates/{key}/toggle', [Admin\EmailController::class, 'toggle'])->name('emails.toggle');
        Route::post('/emails/templates/{key}/test', [Admin\EmailController::class, 'test'])->name('emails.test');
        Route::post('/emails/preview', [Admin\EmailController::class, 'preview'])->name('emails.preview');
        Route::get('/emails/design', [Admin\EmailController::class, 'design'])->name('emails.design');
        Route::put('/emails/design', [Admin\EmailController::class, 'saveDesign'])->name('emails.design.save');
        Route::get('/emails/compose', [Admin\EmailController::class, 'compose'])->name('emails.compose');
        Route::post('/emails/compose', [Admin\EmailController::class, 'send'])->name('emails.send');
        Route::get('/emails/log', [Admin\EmailController::class, 'log'])->name('emails.log');
        Route::get('/emails/log/{id}', [Admin\EmailController::class, 'logShow'])->whereNumber('id')->name('emails.log.show');

        Route::middleware('role:super_admin')->group(function () {
            Route::get('/staff', [Admin\StaffController::class, 'index'])->name('staff.index');
            Route::post('/staff', [Admin\StaffController::class, 'store'])->name('staff.store');
            Route::put('/staff/{user}', [Admin\StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staff/{user}', [Admin\StaffController::class, 'destroy'])->name('staff.destroy');
            Route::get('/logo', [Admin\BrandingController::class, 'index'])->name('branding.index');
            Route::post('/logo', [Admin\BrandingController::class, 'store'])->name('branding.store');
            Route::delete('/logo', [Admin\BrandingController::class, 'destroy'])->name('branding.destroy');
            Route::post('/favicon', [Admin\BrandingController::class, 'storeFavicon'])->name('branding.favicon.store');
            Route::delete('/favicon', [Admin\BrandingController::class, 'destroyFavicon'])->name('branding.favicon.destroy');
        });

        Route::get('/deposits', [Admin\FinanceController::class, 'deposits'])->name('deposits');
        Route::post('/deposits/{deposit}/approve', [Admin\FinanceController::class, 'approve'])->name('deposits.approve');
        Route::post('/deposits/{deposit}/reject', [Admin\FinanceController::class, 'reject'])->name('deposits.reject');
        Route::get('/deposits/{deposit}/proof', [Admin\FinanceController::class, 'proof'])->name('deposits.proof');
        Route::get('/transactions', [Admin\FinanceController::class, 'transactions'])->name('transactions');
        Route::get('/transactions/export', [Admin\FinanceController::class, 'export'])->name('transactions.export');
        Route::get('/payment-methods', [Admin\FinanceController::class, 'methods'])->name('methods');
        Route::get('/payment-methods/create', [Admin\FinanceController::class, 'methodCreate'])->name('methods.create');
        Route::post('/payment-methods', [Admin\FinanceController::class, 'methodStore'])->name('methods.store');
        Route::get('/payment-methods/{method}/edit', [Admin\FinanceController::class, 'methodEdit'])->name('methods.edit');
        Route::post('/payment-methods/{method}/toggle', [Admin\FinanceController::class, 'methodToggle'])->name('methods.toggle');
        Route::delete('/payment-methods/{method}', [Admin\FinanceController::class, 'methodDestroy'])->name('methods.destroy');
        Route::put('/payment-methods/{method}', [Admin\FinanceController::class, 'updateMethod'])->name('methods.update');

        Route::get('/tickets', [Admin\SupportController::class, 'tickets'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [Admin\SupportController::class, 'ticket'])->name('tickets.show');
        Route::post('/tickets/{ticket}/reply', [Admin\SupportController::class, 'ticketReply'])->name('tickets.reply');

        Route::get('/content', [Admin\ContentController::class, 'pages'])->name('content');
        Route::put('/content/pages/{page}', [Admin\ContentController::class, 'updatePage'])->name('content.page');
        Route::post('/content/faqs', [Admin\ContentController::class, 'storeFaq'])->name('content.faq.store');
        Route::delete('/content/faqs/{faq}', [Admin\ContentController::class, 'deleteFaq'])->name('content.faq.destroy');
    });
});
