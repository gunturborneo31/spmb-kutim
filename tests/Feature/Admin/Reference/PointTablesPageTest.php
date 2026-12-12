<?php

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\Role;
use App\Models\AchievementPoint;
use App\Models\DistancePoint;
use App\Models\User;
use Livewire\Livewire;

test('a distance band is saved and used to score a distance', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.reference.distance-points')
        ->call('create')
        ->set('min_meters', '0')
        ->set('max_meters', '1500')
        ->set('points', '100')
        ->call('save')
        ->assertHasNoErrors();

    expect(DistancePoint::pointsFor(1500))->toBe(100)
        ->and(DistancePoint::pointsFor(1501))->toBeNull();
});

test('overlapping distance bands are rejected', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    DistancePoint::factory()->create(['min_meters' => 0, 'max_meters' => 1000]);

    Livewire::test('pages::admin.reference.distance-points')
        ->call('create')
        ->set('min_meters', '1000')
        ->set('max_meters', '2000')
        ->set('points', '90')
        ->call('save')
        ->assertHasErrors(['min_meters']);

    expect(DistancePoint::count())->toBe(1);
});

test('the maximum distance can not be below the minimum', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.reference.distance-points')
        ->call('create')
        ->set('min_meters', '2000')
        ->set('max_meters', '1000')
        ->set('points', '90')
        ->call('save')
        ->assertHasErrors(['max_meters' => 'gte']);
});

test('an achievement point is saved and looked up by level, category and rank', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.reference.achievement-points')
        ->call('create')
        ->set('level', AchievementLevel::Province->value)
        ->set('category', AchievementCategory::QuranMemorization->value)
        ->set('rank', '1')
        ->set('points', '45')
        ->call('save')
        ->assertHasNoErrors();

    expect(AchievementPoint::pointsFor(AchievementLevel::Province, AchievementCategory::QuranMemorization, 1))->toBe(45);
});

test('a duplicate achievement point is rejected', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());
    AchievementPoint::factory()->create([
        'level' => AchievementLevel::Regency,
        'category' => AchievementCategory::Academic,
        'rank' => 1,
    ]);

    Livewire::test('pages::admin.reference.achievement-points')
        ->call('create')
        ->set('level', AchievementLevel::Regency->value)
        ->set('category', AchievementCategory::Academic->value)
        ->set('rank', '1')
        ->set('points', '30')
        ->call('save')
        ->assertHasErrors(['rank' => 'unique']);
});

test('ranks above 7 are rejected', function () {
    $this->actingAs(User::factory()->withRole(Role::AdminDinas)->create());

    Livewire::test('pages::admin.reference.achievement-points')
        ->call('create')
        ->set('level', AchievementLevel::School->value)
        ->set('category', AchievementCategory::Academic->value)
        ->set('rank', '8')
        ->set('points', '5')
        ->call('save')
        ->assertHasErrors(['rank' => 'max']);
});
