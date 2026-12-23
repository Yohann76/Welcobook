<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('the public home describes the guide and links to the demo and registration', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('Pour gîtes et locations saisonnières')
        ->assertSee('Voir un livret exemple')
        ->assertSee(route('demo'))
        ->assertSee(route('register'))
        ->assertSee('Tarifs envisagés')
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical"', false)
        ->assertHeaderMissing('X-Robots-Tag')
        ->assertDontSee('Airbnb');
});

test('navigation from Inertia opens a full public document', function () {
    $this->get(route('home'), ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', route('home'));
});

test('an authenticated owner can open their dashboard from the home page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Mon espace')
        ->assertSee(route('dashboard'));
});

test('the demo renders fictional guide data with no indexing', function () {
    $this->get(route('demo'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Exemple fictif')
        ->assertSee('Le Clos des Oliviers')
        ->assertViewHas('guide', fn (array $guide) => $guide['property']['name'] === 'Le Clos des Oliviers'
            && ! array_key_exists('id', $guide['property']));
});

test('the sitemap lists the public home and the privacy notice explains account deletion', function () {
    $this->get(route('robots'))
        ->assertOk()
        ->assertSee('Sitemap:')
        ->assertSee(route('sitemap'));

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('home'))
        ->assertDontSee(route('demo'));

    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Données personnelles')
        ->assertSee(route('profile.edit'));
});

test('footer links open the blog and the privacy rights section', function () {
    $this->get(route('home'))->assertSee(route('blog'))->assertSee(route('privacy').'#droits');
    $this->get(route('blog'))->assertOk()->assertSee('Que mettre dans le livret');
    $this->get(route('privacy'))->assertOk()->assertSee('id="droits"', false);
});
