<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('the questionnaire saves each answer and resumes at the next question', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'La Maison des dunes']);
    $this->actingAs($host);

    $this->get(route('properties.guide.edit', $property))
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/question')
            ->where('question.key', 'welcome_message')
            ->where('position', 1)
            ->where('total', 9));

    $this->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => 'Bienvenue aux dunes !'])
        ->assertRedirect(route('properties.guide.edit', [$property, 'arrival_instructions']));

    $this->get(route('properties.guide.edit', $property))
        ->assertInertia(fn (Assert $page) => $page->where('question.key', 'arrival_instructions'));

    $this->patch(route('properties.guide.update', [$property, 'arrival_instructions']), [])
        ->assertRedirect(route('properties.guide.edit', [$property, 'access_code']));

    $this->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => 'Bienvenue à Étretat !'])
        ->assertRedirect();

    $this->get(route('properties.guide.edit', $property))
        ->assertInertia(fn (Assert $page) => $page->where('question.key', 'access_code'));

    $guide = $property->welcomeGuide()->sole();
    expect($guide->answers)->toBe(['welcome_message' => 'Bienvenue à Étretat !'])
        ->and($guide->schema_version)->toBe(1)
        ->and($guide->blocks)->toHaveCount(7)
        ->and($guide->blocks[0])->toBe(['type' => 'welcome', 'props' => ['id' => 'welcome']]);
});

test('finishing the questionnaire opens the preview assembled from the saved sections', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'La Maison des dunes', 'city' => 'Étretat']);
    $this->actingAs($host);

    foreach ([
        'welcome_message' => ['answer' => 'Bienvenue !'],
        'arrival_instructions' => ['answer' => 'Arrivée dès 16 h.'],
        'access_code' => [],
        'wifi_name' => ['answer' => 'Maison-des-dunes'],
        'wifi_password' => [],
        'amenities' => ['answer' => 'Les capsules sont dans le tiroir.'],
        'house_rules' => ['answer' => 'Merci de limiter le bruit après 22 h.'],
        'contacts' => ['answer' => 'Appelez la réception.'],
    ] as $question => $answer) {
        $this->patch(route('properties.guide.update', [$property, $question]), $answer)->assertSessionHasNoErrors();
    }

    $this->patch(route('properties.guide.update', [$property, 'recommendations']), ['answer' => 'La boulangerie sur la place.'])
        ->assertRedirect(route('properties.guide.preview', $property));

    $this->get(route('properties.guide.edit', $property))
        ->assertRedirect(route('properties.guide.preview', $property));

    $this->get(route('properties.guide.preview', $property))
        ->assertInertia(fn (Assert $page) => $page
            ->component('guide/preview')
            ->where('completed', true)
            ->where('property.city', 'Étretat')
            ->has('sections', 7)
            ->where('sections.2.answers.0.value', 'Maison-des-dunes')
            ->where('sections.6.answers.0.value', 'La boulangerie sur la place.'));
});

test('codes are encrypted at rest and masked in the questionnaire and preview', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'La Maison des dunes']);
    $this->actingAs($host);

    foreach (['welcome_message', 'arrival_instructions'] as $question) {
        $this->patch(route('properties.guide.update', [$property, $question]));
    }

    $accessCode = ' 0513-9A-87 ';
    $wifiPassword = ' Connexion-Pour-Les-Dunes ';

    $this->patch(route('properties.guide.update', [$property, 'access_code']), ['secret' => $accessCode]);
    $this->patch(route('properties.guide.update', [$property, 'wifi_name']), ['answer' => 'Dunes']);
    $this->patch(route('properties.guide.update', [$property, 'wifi_password']), ['secret' => $wifiPassword]);
    $this->patch(route('properties.guide.update', [$property, 'wifi_password']), ['secret' => '']);

    $guide = $property->welcomeGuide()->sole();
    $stored = DB::table('welcome_guides')->where('id', $guide->getKey())->sole();
    expect($guide->access_code)->toBe($accessCode)
        ->and($guide->wifi_password)->toBe($wifiPassword)
        ->and($stored->access_code)->not->toBe($accessCode)
        ->and($stored->wifi_password)->not->toBe($wifiPassword)
        ->and($guide->answers)->toBe(['wifi_name' => 'Dunes']);

    $this->get(route('properties.guide.edit', [$property, 'wifi_password']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('answer', null)
            ->where('hasSecret', true));

    $this->get(route('properties.guide.preview', $property))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sections.0.answers.0.value', 'Enregistré · masqué dans cet aperçu')
            ->where('sections.1.answers.1.value', 'Enregistré · masqué dans cet aperçu'))
        ->assertDontSee(trim($accessCode))
        ->assertDontSee(trim($wifiPassword));

    $this->from(route('properties.guide.edit', [$property, 'wifi_password']))
        ->patch(route('properties.guide.update', [$property, 'wifi_password']), ['secret' => str_repeat('x', 256)])
        ->assertSessionHasErrors('secret')
        ->assertSessionMissing('_old_input.secret');

    $this->patch(route('properties.guide.update', [$property, 'wifi_password']), ['remove_secret' => '1']);
    expect($guide->refresh()->wifi_password)->toBeNull();
});

test('only the verified owner can access the draft and questions unlock in order', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'La Maison des dunes']);

    $this->get(route('properties.guide.preview', $property))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('properties.guide.edit', $property))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs(User::factory()->create());
    $this->get(route('properties.guide.edit', $property))->assertNotFound();
    $this->get(route('properties.guide.preview', $property))->assertNotFound();
    $this->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => 'Hello'])
        ->assertNotFound();

    $this->actingAs($host);
    $this->patch(route('properties.guide.update', [$property, 'wifi_name']), ['answer' => 'Dunes'])
        ->assertNotFound();
    $this->from(route('properties.guide.edit', $property))
        ->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => ['invalide']])
        ->assertSessionHasErrors('answer');

    $this->assertDatabaseEmpty('welcome_guides');
});

test('deleting a property also deletes its draft guide', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'La Maison des dunes']);

    $this->actingAs($host)
        ->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => 'Bienvenue !'])
        ->assertSessionHasNoErrors();
    $guide = $property->welcomeGuide()->sole();

    $this->delete(route('properties.destroy', $property))->assertRedirect(route('dashboard'));

    $this->assertModelMissing($guide);
});
