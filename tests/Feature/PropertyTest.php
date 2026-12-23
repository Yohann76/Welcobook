<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

test('only verified hosts can manage properties', function () {
    $this->get(route('properties.create'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('properties.store'), ['name' => 'Le Gîte'])
        ->assertRedirect(route('verification.notice'));

    $this->assertDatabaseEmpty('properties');
});

test('a host can create edit and delete a property', function () {
    $host = User::factory()->create();
    $this->actingAs($host);

    $this->get(route('properties.create'))->assertOk();

    $this->post(route('properties.store'), ['name' => 'Le Gîte'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $property = $host->properties()->sole();
    expect($property->city)->toBeNull();

    $this->get(route('properties.edit', $property))
        ->assertInertia(fn (Assert $page) => $page
            ->component('properties/form')
            ->where('property.name', 'Le Gîte'));

    $this->patch(route('properties.update', $property), [
        'name' => 'Le Gîte des pins',
        'city' => 'Étretat',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'name' => 'Le Gîte des pins',
        'city' => 'Étretat',
    ]);

    $this->delete(route('properties.destroy', $property))->assertRedirect(route('dashboard'));

    $this->assertModelMissing($property);
});

test('a property requires a name and a valid city when supplied', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('properties.create'))
        ->post(route('properties.store'), ['name' => ' ', 'city' => ['Étretat']])
        ->assertRedirect(route('properties.create'))
        ->assertSessionHasErrors(['name', 'city']);

    $this->assertDatabaseEmpty('properties');
});

test('a host can only see and manage their own properties', function () {
    $host = User::factory()->create();
    $own = $host->properties()->create(['name' => 'Ma maison']);
    $other = User::factory()->create()->properties()->create(['name' => 'Autre maison']);

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('properties', 1)
            ->where('properties.0.id', $own->id));

    $this->get(route('properties.edit', $other))->assertNotFound();
    $this->patch(route('properties.update', $other), ['name' => 'Conserver le nom'])->assertNotFound();
    $this->delete(route('properties.destroy', $other))->assertNotFound();

    $this->assertDatabaseHas('properties', ['id' => $other->id, 'name' => 'Autre maison']);
});

test('deleting a host account removes its properties sessions and reset token', function () {
    $host = User::factory()->create();
    $property = $host->properties()->create(['name' => 'Le Gîte']);
    $other = User::factory()->create()->properties()->create(['name' => 'Autre maison']);
    Password::createToken($host);

    DB::table('sessions')->insert([
        'id' => 'other-device',
        'user_id' => $host->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($host)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('home'));

    $this->assertModelMissing($host);
    $this->assertModelMissing($property);
    $this->assertModelExists($other);
    $this->assertDatabaseMissing('sessions', ['user_id' => $host->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $host->email]);
});
