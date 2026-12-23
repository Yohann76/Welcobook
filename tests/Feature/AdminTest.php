<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Stripe\Collection;
use Stripe\Service\InvoiceService;
use Stripe\StripeClient;

const ADMIN_EMAIL = 'admin@example.com';

beforeEach(function () {
    $this->withoutVite();
    config(['admin.email' => ADMIN_EMAIL]);
});

test('the administrator sees the link and the feature statuses', function (bool $billingEnabled) {
    config(['billing.enabled' => $billingEnabled, 'cashier.secret' => 'sk_test_private']);
    $this->actingAs(User::factory()->create(['email' => ADMIN_EMAIL]));

    $this->get(route('home'))->assertSee(route('admin.stats'));
    $this->get(route('admin.features'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/features')
            ->where('featureGroups.0.features.0.enabled', $billingEnabled))
        ->assertDontSee('sk_test_private');
})->with([true, false]);

test('the statistics count users, paying clients and properties', function () {
    config(['cashier.secret' => null]);
    $admin = User::factory()->create(['email' => ADMIN_EMAIL]);
    $client = User::factory()->create();
    $client->properties()->create(['name' => 'Le Gîte']);
    $client->subscriptions()->create(['type' => 'default', 'stripe_id' => 'sub_1', 'stripe_status' => 'active']);
    User::factory()->create()->subscriptions()->create(['type' => 'default', 'stripe_id' => 'sub_2', 'stripe_status' => 'canceled']);

    $this->actingAs($admin)->get(route('admin.stats'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/stats')
        ->where('cards.0.value', '1')
        ->where('cards.1.value', '3')
        ->where('cards.4.value', '1')
        // Without Stripe the amount is unknown, not zero.
        ->where('cards.6.value', 'Indisponible'));
});

test('the collected amount adds up the paid Stripe invoices', function () {
    config(['cashier.secret' => 'sk_test_fake']);
    $invoices = Mockery::mock(InvoiceService::class);
    $invoices->shouldReceive('all')->once()->andReturn(Collection::constructFrom([
        'object' => 'list',
        'has_more' => false,
        'data' => [['id' => 'in_1', 'amount_paid' => 999], ['id' => 'in_2', 'amount_paid' => 1999]],
    ]));
    $stripe = Mockery::mock(StripeClient::class);
    $stripe->invoices = $invoices;
    app()->bind(StripeClient::class, fn () => $stripe);

    $this->actingAs(User::factory()->create(['email' => ADMIN_EMAIL]))
        ->get(route('admin.stats'))
        ->assertInertia(fn (Assert $page) => $page->where('cards.6.value', '29,98 €'));
});

test('other hosts cannot open any administration page', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertNotFound();
})->with(['admin.stats', 'admin.features', 'admin.scraping', 'admin.campaigns']);

test('the administrator can open the placeholder pages', function (string $route, string $component) {
    $this->actingAs(User::factory()->create(['email' => ADMIN_EMAIL]))
        ->get(route($route))
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([['admin.scraping', 'admin/scraping'], ['admin.campaigns', 'admin/campaigns']]);

test('other hosts get neither the link nor the page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('home'))->assertDontSee(route('admin.stats'));
    $this->get(route('admin.stats'))->assertNotFound();
});

test('guests are sent to the login page', function () {
    $this->get(route('home'))->assertDontSee(route('admin.stats'));
    $this->get(route('admin.stats'))->assertRedirect(route('login'));
});

test('an unverified address or a missing setting gives no access', function () {
    $this->actingAs(User::factory()->unverified()->create(['email' => ADMIN_EMAIL]));
    $this->get(route('home'))->assertDontSee(route('admin.stats'));
    $this->get(route('admin.stats'))->assertRedirect(route('verification.notice'));

    config(['admin.email' => null]);
    $this->actingAs(User::factory()->create());
    $this->get(route('admin.stats'))->assertNotFound();
});
