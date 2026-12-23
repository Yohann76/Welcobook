<?php

use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

/** @param list<array{type: string, props: array<string, mixed>}> $blocks */
function publishSharedGuide(Property $property, array $blocks): void
{
    $revision = $property->welcomeGuide()->first()?->layout_revision ?? 0;

    test()->put(route('properties.guide.saveLayout', $property), [
        'revision' => $revision,
        'publish' => true,
        'theme' => ['palette' => 'ocean', 'font' => 'serif'],
        'blocks' => $blocks,
    ])->assertSessionHasNoErrors();
}

test('publishing allows the owner to activate sharing without exposing private fields', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'La Maison des dunes', 'city' => 'Étretat']);
    $this->actingAs($host)
        ->post(route('properties.guide.activateShare', $property))->assertNotFound();

    foreach ([
        'welcome_message' => ['answer' => 'Texte absent du livret publié'],
        'arrival_instructions' => ['answer' => 'Arrivée dès 16 h.'],
        'access_code' => ['secret' => 'access-code-private'],
        'wifi_name' => ['answer' => 'Maison-des-dunes'],
        'wifi_password' => ['secret' => 'wifi-password-private'],
    ] as $question => $answer) {
        $this->patch(route('properties.guide.update', [$property, $question]), $answer)->assertSessionHasNoErrors();
    }

    publishSharedGuide($property, [
        ['type' => 'arrival', 'props' => ['id' => 'arrival-custom']],
        ['type' => 'wifi', 'props' => ['id' => 'wifi-custom']],
    ]);

    $guide = $property->welcomeGuide()->sole();
    expect($guide->share_token)->toBeNull();

    $this->post(route('properties.guide.activateShare', $property))->assertRedirect(route('properties.guide.share', $property));
    $guide->refresh();
    expect($guide->share_token)->toMatch('/^[0-9a-f]{48}$/')
        ->and($guide->getRawOriginal('share_token'))->not->toBe($guide->share_token);

    $this->get(route('properties.guide.share', $property))->assertInertia(fn (Assert $page) => $page
        ->component('guide/share')
        ->where('url', $guide->shareUrl()));

    auth('web')->forgetUser();
    $this->assertGuest();

    $this->get(route('visit.show', $guide->share_token))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeaderMissing('Set-Cookie')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('access-code-private')
        ->assertDontSee('wifi-password-private')
        ->assertViewHas('guide', fn (array $data) => $data['property']['name'] === 'La Maison des dunes'
            && ! array_key_exists('id', $data['property'])
            && array_column($data['sections'], 'id') === ['arrival', 'wifi']
            && array_column($data['sections'][1]['answers'], 'value') === ['Maison-des-dunes']);
});

test('the link and QR stay stable after editing and are invalidated when renewed', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'Le Gîte']);
    $this->actingAs($host);

    $blocks = [['type' => 'welcome', 'props' => ['id' => 'welcome']]];
    publishSharedGuide($property, $blocks);

    $this->post(route('properties.guide.activateShare', $property))->assertRedirect();
    $guide = $property->welcomeGuide()->sole();
    $token = $guide->share_token;
    $version = $guide->share_token_hash;
    $oldQr = $this->get(route('properties.guide.shareQr', $property))->assertOk()->assertHeader('Content-Type', 'image/png')->getContent();

    $this->post(route('properties.guide.activateShare', $property))->assertRedirect();
    $this->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => 'Bienvenue !']);
    publishSharedGuide($property, $blocks);

    expect($guide->refresh()->share_token)->toBe($token);
    expect($this->get(route('properties.guide.shareQr', $property))->getContent())->toBe($oldQr);
    $this->get(route('visit.show', $token))->assertViewHas('guide', fn (array $data) => $data['sections'][0]['answers'][0]['value'] === 'Bienvenue !');

    $this->put(route('properties.guide.rotateShare', $property), ['version' => $version])->assertRedirect();
    $newToken = $guide->refresh()->share_token;
    expect($newToken)->not->toBe($token);

    $this->put(route('properties.guide.rotateShare', $property), ['version' => $version])->assertRedirect();
    expect($guide->refresh()->share_token)->toBe($newToken);

    $this->get(route('visit.show', $token))->assertNotFound();
    $this->get(route('visit.show', $newToken))->assertOk();
});

test('the owner can download one-page A4 and A5 flyers and other hosts cannot', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'Gîte près d’Étretat']);
    $this->actingAs($host);
    publishSharedGuide($property, []);
    $this->post(route('properties.guide.activateShare', $property));

    foreach (['a4' => '595.28 841.89', 'a5' => '420.94 595.28'] as $format => $size) {
        $pdf = $this->get(route('properties.guide.sharePdf', [$property, $format]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('welcobook-'.strtoupper($format).'.pdf')
            ->getContent();

        expect($pdf)->toStartWith('%PDF-')
            ->and($pdf)->toContain('/MediaBox [0 0 '.$size.']')
            ->and($pdf)->toContain('/Count 1');
    }

    $this->get(route('properties.guide.sharePdf', [$property, 'letter']))->assertNotFound();

    $this->actingAs(User::factory()->create());
    $this->get(route('properties.guide.share', $property))->assertNotFound();
    $this->get(route('properties.guide.shareQr', $property))->assertNotFound();
    $this->get(route('properties.guide.sharePdf', [$property, 'a4']))->assertNotFound();
    $this->post(route('properties.guide.activateShare', $property))->assertNotFound();
});

test('the guest image endpoint serves only published images under the current link', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'Le Gîte']);
    $this->actingAs($host);

    $upload = fn (string $name) => $this->postJson(route('properties.guide.uploadImage', $property), [
        'image' => UploadedFile::fake()->image($name, 20, 20),
    ])->assertCreated()->json('id');
    $included = $upload('salon.jpg');
    $hidden = $upload('brouillon.jpg');

    publishSharedGuide($property, [['type' => 'image', 'props' => ['id' => 'salon', 'image' => $included]]]);
    $this->post(route('properties.guide.activateShare', $property));

    $guide = $property->welcomeGuide()->sole();
    $token = $guide->share_token;

    $this->get(route('visit.image', [$token, $included]))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('visit.image', [$token, $hidden]))->assertNotFound();

    $this->put(route('properties.guide.rotateShare', $property), ['version' => $guide->share_token_hash]);
    $this->get(route('visit.image', [$token, $included]))->assertNotFound();
    $this->get(route('visit.image', [$guide->refresh()->share_token, $included]))->assertOk();
});

test('the public link rate limit applies across token requests', function () {
    for ($attempt = 0; $attempt < 120; $attempt++) {
        $this->get(route('visit.show', str_pad(dechex($attempt), 48, '0', STR_PAD_LEFT)))->assertNotFound();
    }

    $this->get(route('visit.show', str_repeat('f', 48)))->assertTooManyRequests();
});
