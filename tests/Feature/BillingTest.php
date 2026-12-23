<?php

use App\Models\Property;
use App\Models\User;
use App\Notifications\PaymentFailed;
use App\Notifications\TrialEndingSoon;
use App\Support\HostAccess;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Stripe\Exception\ApiConnectionException;
use Stripe\Service\CustomerService;
use Stripe\StripeClient;

const TEST_WEBHOOK_SECRET = 'whsec_test';

beforeEach(function () {
    $this->withoutVite();
    config([
        'billing.enabled' => true,
        'billing.plans.standard.stripe_price' => 'price_standard',
        'billing.plans.unlimited.stripe_price' => 'price_unlimited',
        'cashier.webhook.secret' => TEST_WEBHOOK_SECRET,
    ]);
});

function trialingHost(int $daysLeft = 14): User
{
    $host = User::factory()->create();
    $host->forceFill(['trial_ends_at' => now()->addDays($daysLeft)])->save();

    return $host;
}

/** @param array<string, mixed> $attributes */
function subscribe(User $host, string $price, array $attributes = []): void
{
    $host->forceFill(['stripe_id' => 'cus_'.$host->id])->save();
    $host->subscriptions()->create([
        'type' => HostAccess::SUBSCRIPTION_TYPE,
        'stripe_id' => 'sub_'.$host->id,
        'stripe_status' => 'active',
        'stripe_price' => $price,
        ...$attributes,
    ]);
}

function addProperties(User $host, int $count): void
{
    foreach (range(1, $count) as $number) {
        $host->properties()->create(['name' => "Gîte $number"]);
    }
}

function publishedUrl(User $host): string
{
    /** @var Property $property */
    $property = $host->properties()->create(['name' => 'Le Gîte']);
    $guide = $property->welcomeGuide()->make();
    $guide->blocks = [];
    $guide->schema_version = 1;
    $guide->published_layout = ['blocks' => [], 'theme' => ['palette' => 'sage', 'font' => 'serif']];
    $guide->renewShareToken();
    $guide->save();

    return route('visit.show', $guide->share_token);
}

/** @param array<string, mixed> $event */
function sendWebhook(array $event, string $secret = TEST_WEBHOOK_SECRET): TestResponse
{
    $body = json_encode($event, JSON_THROW_ON_ERROR);
    $time = time();
    $signature = "t=$time,v1=".hash_hmac('sha256', "$time.$body", $secret);

    return test()->call('POST', '/stripe/webhook', server: [
        'HTTP_STRIPE_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], content: $body);
}

test('registration starts a fourteen day trial', function () {
    $this->freezeSecond();

    $this->post(route('register.store'), [
        'name' => 'Hôte',
        'email' => 'hote@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::sole()->trial_ends_at?->equalTo(now()->addDays(14)))->toBeTrue();
});

test('the trial and the standard plan stop at three properties', function (bool $subscribed) {
    $host = trialingHost();

    if ($subscribed) {
        subscribe($host, 'price_standard');
    }

    addProperties($host, 2);
    $this->actingAs($host)->post(route('properties.store'), ['name' => 'Troisième'])->assertRedirect(route('dashboard'));
    $this->post(route('properties.store'), ['name' => 'Quatrième'])->assertRedirect(route('billing.show'));
    $this->get(route('properties.create'))->assertRedirect(route('billing.show'));

    expect($host->properties()->count())->toBe(3);
})->with([false, true]);

test('the higher plan has no property limit', function () {
    $host = trialingHost();
    subscribe($host, 'price_unlimited');
    addProperties($host, 3);

    $this->actingAs($host)->post(route('properties.store'), ['name' => 'Quatrième'])->assertRedirect(route('dashboard'));
});

test('nothing is limited or suspended while billing is disabled', function () {
    config(['billing.enabled' => false]);
    $host = trialingHost(-60);
    addProperties($host, 3);

    $this->actingAs($host)->post(route('properties.store'), ['name' => 'Quatrième'])->assertRedirect(route('dashboard'));
    $this->get(publishedUrl($host))->assertOk();
    $this->get(route('billing.show'))->assertNotFound();
});

test('published guides stay online during the grace period only', function (int $trialDaysLeft, int $status) {
    $this->get(publishedUrl(trialingHost($trialDaysLeft)))->assertStatus($status);
})->with([
    'during the trial' => [1, 200],
    'during the grace period' => [-6, 200],
    'after the grace period' => [-8, 404],
]);

test('a cancelled subscription suspends guides after the grace period', function (int $endedDaysAgo, int $status) {
    $host = User::factory()->create();
    subscribe($host, 'price_standard', ['stripe_status' => 'canceled', 'ends_at' => now()->subDays($endedDaysAgo)]);

    $this->get(publishedUrl($host))->assertStatus($status);
})->with([[6, 200], [8, 404]]);

test('a failed payment keeps access while Stripe retries', function () {
    $host = User::factory()->create();
    subscribe($host, 'price_standard', ['stripe_status' => 'past_due']);

    $this->get(publishedUrl($host))->assertOk();
    expect(HostAccess::notice($host->refresh()))->toContain('paiement a échoué');
});

test('the billing page only offers plans that cover the properties', function () {
    $host = trialingHost(-30);
    addProperties($host, 4);

    $this->actingAs($host)->get(route('billing.show'))->assertInertia(fn (Assert $page) => $page
        ->component('billing')
        ->where('plans.0.available', false)
        ->where('plans.1.available', true));

    $this->post(route('billing.checkout', 'standard'))->assertRedirect(route('billing.show'));
    $this->post(route('billing.checkout', 'unknown'))->assertNotFound();
});

test('the webhook rejects unsigned calls and refuses to work without a secret', function () {
    $event = ['id' => 'evt_1', 'type' => 'customer.updated', 'data' => ['object' => ['id' => 'cus_1']]];

    sendWebhook($event, 'wrong-secret')->assertForbidden();

    config(['cashier.webhook.secret' => null]);
    sendWebhook($event)->assertServiceUnavailable();
});

test('a subscription webhook grants access and a deletion ends it', function () {
    $host = trialingHost();
    $host->forceFill(['stripe_id' => 'cus_hook'])->save();
    $subscription = [
        'id' => 'sub_hook',
        'customer' => 'cus_hook',
        'status' => 'active',
        'metadata' => ['type' => HostAccess::SUBSCRIPTION_TYPE],
        'items' => ['data' => [['id' => 'si_1', 'quantity' => 1, 'price' => ['id' => 'price_unlimited', 'product' => 'prod_1']]]],
    ];

    sendWebhook(['id' => 'evt_1', 'type' => 'customer.subscription.created', 'data' => ['object' => $subscription]])->assertOk();
    expect(HostAccess::currentPlan($host->refresh()))->toBe('unlimited');

    sendWebhook(['id' => 'evt_2', 'type' => 'customer.subscription.deleted', 'data' => ['object' => $subscription]])->assertOk();
    expect(HostAccess::currentPlan($host->refresh()))->toBeNull();
});

test('a failed payment sends one e-mail even when Stripe delivers the event twice', function () {
    Notification::fake();
    $host = User::factory()->create();
    subscribe($host, 'price_standard');
    $event = ['id' => 'evt_failed', 'type' => 'invoice.payment_failed', 'data' => ['object' => ['customer' => $host->stripe_id]]];

    sendWebhook($event)->assertOk();
    sendWebhook($event)->assertOk();

    Notification::assertSentToTimes($host, PaymentFailed::class, 1);
});

test('the trial reminder is sent once to hosts close to the end', function () {
    Notification::fake();
    $soon = trialingHost(2);
    $later = trialingHost(10);

    $this->artisan('billing:send-trial-reminders')->assertSuccessful();
    $this->artisan('billing:send-trial-reminders')->assertSuccessful();

    Notification::assertSentToTimes($soon, TrialEndingSoon::class, 1);
    Notification::assertNotSentTo($later, TrialEndingSoon::class);
});

test('deleting an account deletes the Stripe customer and keeps the account if Stripe fails', function (bool $stripeFails) {
    $host = User::factory()->create();
    subscribe($host, 'price_standard');

    $customers = Mockery::mock(CustomerService::class);
    $expectation = $customers->shouldReceive('delete')->once()->with($host->stripe_id);

    if ($stripeFails) {
        $expectation->andThrow(new ApiConnectionException('unreachable'));
    }

    $stripe = Mockery::mock(StripeClient::class);
    $stripe->customers = $customers;
    app()->bind(StripeClient::class, fn () => $stripe);

    $this->actingAs($host)->delete(route('profile.destroy'), ['password' => 'password']);

    expect($host->fresh() !== null)->toBe($stripeFails);
})->with([false, true]);
