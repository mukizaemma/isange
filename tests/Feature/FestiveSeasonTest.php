<?php

namespace Tests\Feature;

use App\Support\FestiveSeason;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FestiveSeasonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_runs_from_15_december_to_15_january_every_year(): void
    {
        $expected = [
            '12-14 23:59:59' => false,
            '12-15 00:00:00' => true,
            '12-31 23:59:59' => true,
            '01-01 00:00:00' => true,
            '01-15 23:59:59' => true,
            '01-16 00:00:00' => false,
            '07-01 12:00:00' => false,
            '10-10 12:00:00' => false,
        ];

        foreach ([2026, 2027, 2028, 2035] as $year) {
            foreach ($expected as $date => $active) {
                $at = CarbonImmutable::parse("$year-$date", 'Africa/Kigali')->utc();
                $this->assertSame($active, FestiveSeason::isActive($at), "$year-$date");
            }
        }
    }

    public function test_one_season_spans_the_new_year(): void
    {
        $december = CarbonImmutable::parse('2026-12-20', 'Africa/Kigali');
        $january = CarbonImmutable::parse('2027-01-10', 'Africa/Kigali');

        $this->assertSame(FestiveSeason::key($december), FestiveSeason::key($january));
        $this->assertSame('Merry Christmas and a Happy New Year from Isange', FestiveSeason::greeting('Isange', $december));
        $this->assertSame('Happy New Year from Isange', FestiveSeason::greeting('Isange', $january));
    }

    public function test_the_site_shows_the_festive_look_only_in_season(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-12-15 00:00:00', 'Africa/Kigali'));
        $this->get('/')->assertOk()
            ->assertSee('isange-festive-star', false)
            ->assertSee('isange-festive-lights', false)
            ->assertSee('Merry Christmas and a Happy New Year');

        $this->travelTo(CarbonImmutable::parse('2028-01-16 00:00:00', 'Africa/Kigali'));
        $this->get('/')->assertOk()
            ->assertDontSee('isange-festive', false);
    }
}
