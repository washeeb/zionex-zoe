<?php

use App\Domain\Church\ChurchYear;
use Carbon\CarbonImmutable;

// Owner, 2026-12-13: the church's own colour stays (the theme keeps it readable); the church-year colours are free, a
// switch for each church, off by default.

it('knows the seasons of the Western church year', function () {
    expect(ChurchYear::easter(2026)->toDateString())->toBe('2026-04-05')
        ->and(ChurchYear::easter(2027)->toDateString())->toBe('2027-03-28')
        ->and(ChurchYear::easter(2030)->toDateString())->toBe('2030-04-21')
        ->and(ChurchYear::adventSunday(2026)->toDateString())->toBe('2026-11-29')
        ->and(ChurchYear::adventSunday(2022)->toDateString())->toBe('2022-11-27'); // Christmas on a Sunday

    $on = fn (string $d) => ChurchYear::season(CarbonImmutable::parse($d))['key'];
    expect([
        $on('2026-01-01'), $on('2026-01-06'), $on('2026-01-07'), $on('2026-02-17'), $on('2026-02-18'), $on('2026-03-28'),
        $on('2026-03-29'), $on('2026-04-04'), $on('2026-04-05'), $on('2026-05-23'), $on('2026-05-24'), $on('2026-05-31'),
        $on('2026-06-01'), $on('2026-11-22'), $on('2026-11-29'), $on('2026-12-24'), $on('2026-12-25'), $on('2026-12-31'),
    ])->toBe([
        'christmas', 'epiphany', 'ordinary', 'ordinary', 'lent', 'lent',
        'holy_week', 'holy_week', 'easter', 'easter', 'pentecost', 'trinity',
        'ordinary', 'christ_the_king', 'advent', 'advent', 'christmas', 'christmas',
    ]);
    expect(ChurchYear::season(CarbonImmutable::parse('2026-02-18')))->toBe(['key' => 'lent', 'name' => 'Lent', 'colour' => ChurchYear::COLOURS['purple']]);
});

it('saves the church colour and the church-year switch, off by default, and shows the colour everywhere', function () {
    ['church' => $church, 'owner' => $owner] = givingChurch();
    expect($church->fresh()->church_year)->toBeFalse();
    $this->actingAs($owner)->getJson('/api/church')->assertOk()->assertJsonPath('colour', null)->assertJsonPath('church_year', false)
        ->assertJsonPath('accent', ['colour' => null, 'season' => null]);

    $this->actingAs($owner)->patchJson('/api/church', ['colour' => 'red'])->assertStatus(422);
    $this->actingAs($owner)->patchJson('/api/church', ['colour' => '#7c3aed'])->assertOk()->assertJsonPath('colour', '#7C3AED')
        ->assertJsonPath('accent.colour', '#7C3AED');
    $this->actingAs($owner)->getJson('/api/shell')->assertOk()->assertJsonPath('church.colour', '#7C3AED')->assertJsonPath('church.season', null);
    $this->getJson('/api/public')->assertOk()->assertJsonPath('colour', '#7C3AED');

    // Following the church year: the season's colour, in the church's own time zone.
    $this->travelTo(CarbonImmutable::parse('2026-02-18 10:00', $church->timezone));
    $this->actingAs($owner)->patchJson('/api/church', ['church_year' => true])->assertOk()->assertJsonPath('church_year', true)
        ->assertJsonPath('accent', ['colour' => ChurchYear::COLOURS['purple'], 'season' => 'Lent']);
    $this->actingAs($owner->fresh())->getJson('/api/shell')->assertOk()->assertJsonPath('church.season', 'Lent');
    $this->getJson('/api/public')->assertOk()->assertJsonPath('colour', ChurchYear::COLOURS['purple']);

    // Back to the church's own colour, and then to Zoe's.
    $this->actingAs($owner)->patchJson('/api/church', ['church_year' => false, 'colour' => null])->assertOk()
        ->assertJsonPath('accent', ['colour' => null, 'season' => null]);
});
