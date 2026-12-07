<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The demo seeders share one password across every account, including two
 * administrators. They must refuse to run against a production environment,
 * otherwise one `migrate:fresh --seed --force` creates known-credential
 * admins on a live database.
 */
class ProductionSeederGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_seeders_refuse_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, DB::table('capstone_groups')->count());
        $this->assertSame(0, DB::table('departments')->count());
    }
}
