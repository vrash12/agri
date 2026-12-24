<?php

namespace Tests\Unit;

use App\Modules\Climate\Infrastructure\RecentRainfallService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\TestCase;

class RecentRainfallServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.display_timezone' => 'Asia/Manila', 'climate.sources.recent_rain.baseline_years' => 3,
            'climate.sources.recent_rain.endpoint' => 'https://archive-api.open-meteo.com/v1/archive']);
        $this->at('2026-10-15T08:00:00+00:00');
        Http::preventStrayRequests();
        Sleep::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_complete_period_is_compared_with_the_same_dates_in_one_dataset(): void
    {
        $this->fakeRain();
        $result = $this->read();

        $this->assertTrue($result['available']);
        $this->assertSame('2026-09-14', $result['period_start']);
        $this->assertSame('2026-10-13', $result['period_end']);
        $this->assertSame('2026-10-13', $result['observed_on']);
        $this->assertSame(60.0, $result['rainfall_mm']);
        $this->assertSame(120.0, $result['baseline_mm']);
        $this->assertSame(-50.0, $result['anomaly_percent']);
        $this->assertSame([3, 3, 30], [$result['baseline_years'], $result['baseline_years_requested'], $result['days_available']]);
        $this->assertNull($result['status_message']);

        $sent = Http::recorded()->map(fn ($pair) => $pair[0]->data())->all();
        $this->assertCount(4, $sent);
        $this->assertSame([['2026-09-07', '2026-10-13'], ['2025-09-14', '2025-10-13'], ['2024-09-14', '2024-10-13'], ['2023-09-14', '2023-10-13']],
            array_map(fn ($query) => [$query['start_date'], $query['end_date']], $sent));
        $this->assertSame(['ecmwf_ifs'], array_values(array_unique(array_column($sent, 'models'))));
        $this->assertSame(['Asia/Manila'], array_values(array_unique(array_column($sent, 'timezone'))));
        // Only a weather query and the municipality reference point leave the system.
        $this->assertEqualsCanonicalizing(['latitude', 'longitude', 'start_date', 'end_date', 'daily', 'timezone', 'models'], array_keys($sent[0]));
    }

    public function test_the_window_follows_the_philippine_calendar_day(): void
    {
        $this->at('2026-10-15T17:00:00+00:00');
        $this->fakeRain();
        $this->assertSame('2026-10-14', $this->read()['period_end']);
    }

    public function test_missing_newest_days_move_the_window_back_to_complete_dates(): void
    {
        $this->fakeRain(fn ($date, $mm) => $date > '2026-10-10' ? null : $mm);
        $result = $this->read();
        $this->assertSame(['2026-09-11', '2026-10-10'], [$result['period_start'], $result['period_end']]);
        $this->assertSame('2025-10-10', Http::recorded()[1][0]->data()['end_date']);
    }

    public function test_gaps_are_never_totalled_or_counted_as_zero_rain(): void
    {
        foreach ([null, -1, 'unknown', 2500] as $bad) {
            Http::swap(new Factory);
            $this->fakeRain(fn ($date, $mm) => $date === '2026-09-30' ? $bad : $mm);
            $result = $this->read();
            $this->assertFalse($result['available']);
            $this->assertArrayNotHasKey('rainfall_mm', $result);
            $this->assertStringContainsString('not counted as zero', $result['status_message']);
            Http::assertSentCount(1);
        }
    }

    public function test_repeated_dates_are_not_used(): void
    {
        Http::fake(function ($request) {
            $body = $this->body($request->data(), fn ($date, $mm) => $mm);
            $body['daily']['time'][20] = $body['daily']['time'][19];

            return Http::response($body);
        });
        $this->assertFalse($this->read()['available']);
    }

    public function test_an_incomplete_earlier_year_removes_the_comparison_but_keeps_the_total(): void
    {
        $this->fakeRain(fn ($date, $mm) => $date === '2024-10-01' ? null : $mm);
        $result = $this->read();
        $this->assertSame(60.0, $result['rainfall_mm']);
        $this->assertSame(2, $result['baseline_years']);
        $this->assertNull($result['baseline_mm']);
        $this->assertNull($result['anomaly_percent']);
        $this->assertNotNull($result['status_message']);
    }

    public function test_real_zero_rain_is_kept_and_a_zero_reference_has_no_percentage(): void
    {
        $this->fakeRain(fn () => 0);
        $result = $this->read();
        $this->assertSame([0.0, 0.0], [$result['rainfall_mm'], $result['baseline_mm']]);
        $this->assertNull($result['anomaly_percent']);
    }

    public function test_leap_day_references_still_cover_thirty_days(): void
    {
        $this->at('2028-03-02T04:00:00+00:00');
        $this->fakeRain();
        $this->assertSame('2028-02-29', $this->read()['period_end']);
        foreach (Http::recorded()->slice(1) as [$request]) {
            $query = $request->data();
            $this->assertSame(29, (int) CarbonImmutable::parse($query['start_date'])->diffInDays(CarbonImmutable::parse($query['end_date'])));
        }
    }

    public function test_busy_provider_is_retried_and_an_outage_is_a_failure_not_missing_rain(): void
    {
        Http::fakeSequence()->push(['error' => true], 429)->whenEmpty(Http::response(['error' => true], 503));
        try {
            $this->read();
            $this->fail('An outage must not look like an ordinary missing reading.');
        } catch (RequestException $exception) {
            $this->assertSame(503, $exception->response->status());
        }
        Http::assertSentCount(3);
    }

    public function test_unexpected_units_or_shapes_are_rejected(): void
    {
        foreach ([['daily_units' => ['precipitation_sum' => 'inch']], ['daily' => null]] as $change) {
            Http::swap(new Factory);
            Http::fake(fn ($request) => Http::response(array_replace($this->body($request->data(), fn ($date, $mm) => $mm), $change)));
            try {
                $this->read();
                $this->fail('An unexpected response was accepted.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('unexpected response', $exception->getMessage());
            }
        }
    }

    public function test_invalid_reference_points_never_reach_the_provider(): void
    {
        Http::fake();
        foreach ([['latitude' => 999, 'longitude' => 120], ['latitude' => 15], []] as $point) {
            $this->assertFalse(app(RecentRainfallService::class)->forCoordinates($point)['available']);
        }
        Http::assertNothingSent();
    }

    private function read(): array
    {
        return app(RecentRainfallService::class)->forCoordinates(['latitude' => 15.6651, 'longitude' => 120.6412]);
    }

    /** Synthetic rain: 2 mm a day in the current year and 4 mm in every earlier year. */
    private function fakeRain(?callable $change = null): void
    {
        Http::fake(fn ($request) => Http::response($this->body($request->data(), $change ?? fn ($date, $mm) => $mm)));
    }

    private function body(array $query, callable $value): array
    {
        $dates = $amounts = [];
        for ($day = CarbonImmutable::parse($query['start_date']); $day->lte(CarbonImmutable::parse($query['end_date'])); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
            $amounts[] = $value($day->toDateString(), $day->year === CarbonImmutable::now()->year ? 2 : 4.0);
        }

        return ['daily_units' => ['time' => 'iso8601', 'precipitation_sum' => 'mm'], 'daily' => ['time' => $dates, 'precipitation_sum' => $amounts]];
    }

    private function at(string $time): void
    {
        Carbon::setTestNow($time);
        CarbonImmutable::setTestNow($time);
    }
}
