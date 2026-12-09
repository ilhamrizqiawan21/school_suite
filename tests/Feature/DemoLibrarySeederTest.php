<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Library\Infrastructure\Models\LibraryCollection;
use Database\Seeders\DemoLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLibrarySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_is_public_idempotent_and_preserves_edits(): void
    {
        $school = School::query()->create(['name' => 'SMP Cakrawala Nusantara', 'npsn' => '20109988', 'level' => 'SMP']);
        $this->seed(DemoLibrarySeeder::class);
        $this->assertDatabaseCount('library_collections', 8);
        $book = LibraryCollection::query()->firstOrFail();
        $this->get('/perpustakaan')->assertOk()->assertSee($book->title);
        $book->update(['title' => 'Judul hasil penyuntingan', 'available_copies' => 2]);
        $this->seed(DemoLibrarySeeder::class);
        $this->assertDatabaseCount('library_collections', 8);
        $this->assertDatabaseHas('library_collections', ['id' => $book->id, 'school_id' => $school->id, 'title' => 'Judul hasil penyuntingan', 'available_copies' => 2]);
    }

    public function test_it_never_adds_demo_catalog_to_an_unrelated_school(): void
    {
        School::query()->create(['name' => 'Sekolah Mandiri', 'npsn' => '12345678', 'level' => 'SMP']);
        $this->seed(DemoLibrarySeeder::class);
        $this->assertDatabaseCount('library_collections', 0);
    }

    public function test_production_is_never_seeded(): void
    {
        School::query()->create(['name' => 'SMP Cakrawala Nusantara', 'npsn' => '20109988', 'level' => 'SMP']);
        $this->app->instance('env', 'production');
        $this->seed(DemoLibrarySeeder::class);
        $this->assertDatabaseCount('library_collections', 0);
    }
}
