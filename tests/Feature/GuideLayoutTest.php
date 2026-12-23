<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('the published layout is independent of the draft and reads the latest questionnaire answers', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'La Maison des dunes']);
    $this->actingAs($host);

    $this->get(route('properties.guide.published', $property))->assertNotFound();
    $this->get(route('properties.guide.editor', $property))
        ->assertInertia(fn (Assert $page) => $page->component('guide/editor')
            ->has('layout.blocks', 7)
            ->where('revision', 0));

    $this->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => 'Bienvenue !']);

    $blocks = [
        ['type' => 'heading', 'props' => ['id' => 'heading-1', 'text' => 'Votre séjour']],
        ['type' => 'welcome', 'props' => ['id' => 'welcome', 'text' => 'Réponse non recopiée']],
    ];

    $this->put(route('properties.guide.saveLayout', $property), [
        'revision' => 0,
        'publish' => true,
        'theme' => ['palette' => 'ocean', 'font' => 'serif'],
        'blocks' => $blocks,
    ])->assertSessionHasNoErrors()->assertRedirect(route('properties.guide.published', $property));

    $this->put(route('properties.guide.saveLayout', $property), [
        'revision' => 1,
        'publish' => false,
        'theme' => ['palette' => 'clay', 'font' => 'sans'],
        'blocks' => array_reverse($blocks),
    ])->assertSessionHasNoErrors()->assertRedirect(route('properties.guide.editor', $property));

    $this->patch(route('properties.guide.update', [$property, 'welcome_message']), ['answer' => 'Bienvenue à Étretat !']);

    $this->get(route('properties.guide.published', $property))
        ->assertInertia(fn (Assert $page) => $page->component('guide/page')
            ->where('published', true)
            ->where('layout.theme.palette', 'ocean')
            ->where('layout.blocks.0.props.text', 'Votre séjour')
            ->missing('layout.blocks.1.props.text')
            ->where('sections.0.answers.0.value', 'Bienvenue à Étretat !'));

    $this->get(route('properties.guide.draft', $property))
        ->assertInertia(fn (Assert $page) => $page
            ->where('published', false)
            ->where('layout.theme.palette', 'clay')
            ->where('layout.blocks.0.type', 'welcome'));
});

test('layout saves reject unsupported blocks unsafe links and stale revisions', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'Le Gîte']);
    $this->actingAs($host);

    $url = route('properties.guide.saveLayout', $property);
    $payload = ['revision' => 0, 'publish' => false, 'theme' => ['palette' => 'sage', 'font' => 'sans']];

    $this->put($url, [...$payload, 'blocks' => [
        ['type' => 'unknown', 'props' => ['id' => 'unknown']],
        ['type' => 'link', 'props' => ['id' => 'link', 'url' => 'javascript:void(0)']],
    ]])->assertSessionHasErrors(['blocks.0.type', 'blocks.1.props.url']);

    $this->put($url, [...$payload, 'blocks' => []])->assertSessionHasNoErrors();

    $this->put($url, [...$payload, 'blocks' => []])->assertSessionHasErrors('revision');
    expect($property->welcomeGuide()->sole()->layout_revision)->toBe(1);
});

test('only the owner can edit and publish a guide', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'Le Gîte']);

    $this->get(route('properties.guide.editor', $property))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('properties.guide.editor', $property))->assertNotFound();
    $this->get(route('properties.guide.draft', $property))->assertNotFound();
    $this->put(route('properties.guide.saveLayout', $property))->assertNotFound();
});

test('images are resized re-encoded and scoped to their guide', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'Le Gîte']);
    $other = $host->properties()->create(['name' => 'Autre logement']);
    $this->actingAs($host);

    $file = UploadedFile::fake()->image('salon.jpg', 2000, 1000);
    $jpeg = $file->get();
    $marker = 'Test original metadata';
    file_put_contents($file->getPathname(), substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($marker) + 2).$marker.substr($jpeg, 2));

    $upload = $this->postJson(route('properties.guide.uploadImage', $property), ['image' => $file])
        ->assertCreated();

    $imageId = $upload->json('id');
    $imageUrl = route('properties.guide.image', [$property, $imageId]);
    $response = $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $bytes = $response->getContent();

    expect($bytes)->not->toContain($marker)
        ->and(getimagesizefromstring($bytes))->toMatchArray([1600, 800]);

    $this->get(route('properties.guide.image', [$other, $imageId]))->assertNotFound();

    $this->put(route('properties.guide.saveLayout', $other), [
        'revision' => 0,
        'publish' => true,
        'theme' => ['palette' => 'sage', 'font' => 'sans'],
        'blocks' => [['type' => 'image', 'props' => ['id' => 'image-1', 'image' => $imageId]]],
    ])->assertSessionHasErrors('blocks');

    $this->postJson(route('properties.guide.uploadImage', $property), [
        'image' => UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
    ])->assertUnprocessable()->assertJsonValidationErrors('image');

    $this->actingAs(User::factory()->create())->get($imageUrl)->assertNotFound();
    $this->actingAs($host)->delete(route('properties.destroy', $property))->assertRedirect(route('dashboard'));
    $this->assertDatabaseMissing('guide_images', ['id' => $imageId]);
});
