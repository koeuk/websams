<?php

namespace Tests\Feature;

use App\Models\AttendanceStatus;
use App\Models\Gender;
use App\Models\YearLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The lookup tables are cached forever. Production uses a serializing store with
 * cache.serializable_classes = false, so cached models would come back as
 * __PHP_Incomplete_Class on the next request. Run them through the database store.
 */
class LookupCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'database', 'cache.serializable_classes' => false]);
        Cache::flush();
    }

    public function test_cached_lookups_survive_a_round_trip_through_the_cache_store(): void
    {
        foreach ([AttendanceStatus::class, Gender::class, YearLevel::class] as $model) {
            $model::cached();                       // first request: query and store
            Cache::forgetDriver('database');        // drop any in-memory copy, like a new request
            $fromCache = $model::cached();          // second request: read back from the store

            $this->assertNotEmpty($fromCache, $model);
            $this->assertInstanceOf($model, $fromCache->first(), $model);
        }

        $this->assertSame('Present', AttendanceStatus::cached()->get('present')->name);
        $this->assertSame('Female', Gender::labelFor('female'));
        $this->assertSame('Year 2', YearLevel::labelFor(2));
        $this->assertContains('present', AttendanceStatus::activeCodes());
    }
}
