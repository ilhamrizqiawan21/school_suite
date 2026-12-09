<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Library\Infrastructure\Models\LibraryCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoLibrarySeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $school = School::query()->where('npsn', '20109988')->first();
        if ($school === null) {
            return;
        }

        $books = [
            ['BIN-001', 'Menulis Cerita dari Lingkungan Sekitar', 'Ratna Prameswari', 'buku_teks'],
            ['MAT-001', 'Matematika dalam Kehidupan Sehari-hari', 'Damar Wicaksana', 'buku_teks'],
            ['IPA-001', 'Mengenal Ekosistem Nusantara', 'Laras Puspita', 'buku_teks'],
            ['IPS-001', 'Atlas Budaya dan Geografi Indonesia', 'Tim Pustaka Cakrawala', 'referensi'],
            ['FIK-001', 'Petualangan di Bukit Cahaya', 'Nadia Kirana', 'fiksi'],
            ['AGM-001', 'Akhlak Mulia dalam Pergaulan', 'Hasan Fadillah', 'agama'],
            ['INF-001', 'Teknologi dan Literasi Digital', 'Raka Pradipta', 'referensi'],
            ['JRN-001', 'Jurnal Karya Ilmiah Pelajar Nusantara', 'Redaksi Cakrawala', 'jurnal'],
        ];

        DB::transaction(function () use ($school, $books): void {
            foreach ($books as $index => [$code, $title, $author, $category]) {
                LibraryCollection::query()->firstOrCreate(
                    ['school_id' => $school->id, 'code' => $code],
                    ['title' => $title, 'author' => $author, 'publisher' => 'Pustaka Cakrawala',
                        'publish_year' => 2026, 'category' => $category, 'format' => 'physical',
                        'total_copies' => 5, 'available_copies' => 5, 'shelf_location' => 'A-'.($index + 1),
                        'description' => 'Bacaan pendamping untuk kegiatan literasi dan pembelajaran siswa.',
                        'access_level' => 'public', 'is_active' => true],
                );
            }
        });
    }
}
