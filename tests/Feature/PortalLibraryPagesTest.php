<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Infrastructure\Models\Student;
use App\Modules\Core\Application\Services\RolePermissionRegistryService;
use App\Modules\Core\Infrastructure\Models\School;
use App\Modules\Library\Infrastructure\Models\LibraryCollection;
use App\Modules\Library\Infrastructure\Models\LibraryLoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Halaman perpustakaan pada tema `portal`. */
class PortalLibraryPagesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $user;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        config(['public_portal.theme' => 'portal']);
        Storage::fake('local');
        $this->travelTo('2026-12-27 10:00:00');

        $roles = app(RolePermissionRegistryService::class)->syncSystemRolesAndPermissions();
        $this->school = School::query()->create(['name' => 'SMA Negeri 1 Tirtamaya', 'npsn' => '30990001', 'level' => 'SMA', 'timezone' => 'Asia/Jakarta']);
        $this->user = $this->account($roles['student']->id, 'nadia');
        $this->student = Student::query()->create(['school_id' => $this->school->id, 'user_id' => $this->user->id, 'name' => 'Nadia Putri', 'nis' => '24001', 'nisn' => '0012345678', 'gender' => 'P', 'status' => 'active']);
    }

    private function account(int $roleId, string $username): User
    {
        return User::query()->create(['school_id' => $this->school->id, 'role_id' => $roleId, 'name' => ucfirst($username), 'username' => $username, 'email' => $username.'@example.test', 'password' => 'rahasia-uji-123', 'is_active' => true]);
    }

    /** @param array<string, mixed> $attributes */
    private function book(string $title, array $attributes = []): LibraryCollection
    {
        return LibraryCollection::query()->create([
            'school_id' => $this->school->id, 'code' => 'B-'.md5($title), 'title' => $title, 'category' => 'fiksi', 'format' => 'physical',
            'total_copies' => 2, 'available_copies' => 2, 'shelf_location' => 'C-3', 'access_level' => 'public', 'is_active' => true, ...$attributes,
        ]);
    }

    public function test_catalog_shows_shelf_and_availability_and_can_be_narrowed(): void
    {
        $this->get('/perpustakaan')->assertOk()->assertSee('Katalog buku belum diterbitkan.');

        $this->book('Laut Bercerita');
        $this->book('Atlas Sungai', ['category' => 'referensi', 'available_copies' => 0]);
        $this->book('Panduan Guru', ['access_level' => 'staff_only']);

        $this->get('/perpustakaan')->assertOk()->assertSee('2 judul.')->assertSee('C-3')->assertSee('Ada 2 dari 2')->assertSee('Sedang dipinjam')->assertDontSee('Panduan Guru');
        $this->get('/perpustakaan?ada=1')->assertSee('Laut Bercerita')->assertDontSee('Atlas Sungai');
        $this->get('/perpustakaan?kategori=referensi')->assertSee('Atlas Sungai')->assertDontSee('Laut Bercerita');
        $this->get('/perpustakaan?q[]=x&kategori[]=y')->assertOk();
        $this->get('/perpustakaan?q=tidakada')->assertSee('Tidak ada buku yang cocok.');
        $this->get('/perpustakaan/portal?search=laut&category=fiksi')->assertRedirect('/perpustakaan?q=laut&kategori=fiksi');
    }

    public function test_every_title_is_reachable_in_a_large_catalog(): void
    {
        foreach (range(1, 95) as $number) {
            $this->book(sprintf('Judul %03d', $number));
        }

        $this->get('/perpustakaan')->assertSee('95 judul.')->assertSee('Halaman 1 dari 4');
        $this->get('/perpustakaan?page=4&q=Judul')->assertSee('Judul 095')->assertSee('q=Judul&amp;page=3', false);
    }

    public function test_student_reserves_a_book_and_sees_it_in_their_loans(): void
    {
        $book = $this->book('Laut Bercerita');
        $url = "/perpustakaan/buku/{$book->id}";

        $this->get($url)->assertOk()->assertSee('Masuk untuk memesan')->assertDontSee('Pesan buku ini');
        $this->post($url.'/pesan')->assertRedirect('/login');
        $this->actingAs($this->user)->get($url)->assertSee('Pesan buku ini');
        $this->post($url.'/pesan')->assertRedirect($url);

        $loan = LibraryLoan::query()->firstOrFail();
        $this->get($url)->assertSee('Buku sudah dipesan.')->assertSee($loan->loan_code)->assertDontSee('Pesan buku ini');
        $this->get('/perpustakaan/pinjaman')->assertSee('Laut Bercerita')->assertSee($loan->loan_code)->assertSee('Ambil di perpustakaan');

        $loan->update(['status' => 'borrowed', 'due_at' => '2026-12-27']);
        $this->get('/perpustakaan/pinjaman')->assertSee('Kembalikan paling lambat 27 Desember 2026')->assertDontSee('Terlambat')->assertDontSee('Buat surat');
        $this->travelTo('2026-12-28 10:00:00');
        $this->get('/perpustakaan/pinjaman')->assertSee('Terlambat. Seharusnya kembali 27 Desember 2026');
    }

    public function test_clearance_letter_can_be_made_once_nothing_is_borrowed(): void
    {
        $this->get('/perpustakaan/pinjaman')->assertOk()->assertSee('Masuk dengan akun sekolah');
        $this->actingAs($this->user)->get('/perpustakaan/pinjaman')->assertSee('Buat surat');
        $this->post('/perpustakaan/bebas-pustaka', ['student_id' => $this->student->id])->assertRedirect();
        $this->get('/perpustakaan/pinjaman')->assertSee('Unduh surat (PDF)')->assertSee('27 Desember 2026');
    }

    public function test_restricted_titles_stay_hidden_and_unknown_books_are_not_found(): void
    {
        $staffOnly = $this->book('Panduan Guru', ['access_level' => 'staff_only']);

        $this->get("/perpustakaan/buku/{$staffOnly->id}")->assertNotFound();
        $this->get('/perpustakaan/buku/0')->assertNotFound();
        $this->get('/perpustakaan/buku/9999')->assertNotFound();
    }

    public function test_proposals_and_guest_book_reach_the_library(): void
    {
        $this->from('/perpustakaan/kunjungan')->post('/perpustakaan/kunjungan', ['visitor_name' => 'Tamu Uji', 'visitor_role' => 'guest', 'purpose' => 'Membaca'])->assertRedirect('/perpustakaan/kunjungan');
        $this->get('/perpustakaan/kunjungan')->assertSee('Tamu Uji');
        $this->assertDatabaseHas('library_visits', ['visitor_name' => 'Tamu Uji', 'visitor_role' => 'guest']);

        $this->get('/perpustakaan/usulan')->assertSee('Usulan dikirim dengan akun sekolah.');
        $this->actingAs($this->user)->post('/perpustakaan/usulan', ['title' => 'Bumi Manusia', 'reason' => 'Tugas sastra'])->assertRedirect();
        $this->get('/perpustakaan/usulan')->assertSee('Bumi Manusia')->assertSee('Menunggu keputusan');
    }

    public function test_closed_service_keeps_the_catalog_but_stops_requests(): void
    {
        $book = $this->book('Laut Bercerita');
        $this->school->update(['settings' => ['service_catalog' => ['perpustakaan' => ['available' => false, 'maintenance_message' => 'Perpustakaan pindah ruang.']]]]);

        $this->get('/perpustakaan')->assertSee('Laut Bercerita');
        $this->actingAs($this->user)->get("/perpustakaan/buku/{$book->id}")->assertSee('Perpustakaan pindah ruang.')->assertDontSee('Pesan buku ini');
        $this->from('/perpustakaan')->post("/perpustakaan/buku/{$book->id}/pesan")->assertSessionHasErrors('service');
        $this->assertDatabaseCount('library_loans', 0);
        $this->get('/perpustakaan/kunjungan')->assertSee('Buku tamu sedang ditutup.');
    }

    public function test_other_themes_do_not_get_the_portal_pages(): void
    {
        config(['public_portal.theme' => null]);
        foreach (['pinjaman', 'usulan', 'kunjungan', 'buku/1'] as $path) {
            $this->get('/perpustakaan/'.$path)->assertRedirect('/perpustakaan/portal');
        }
        $this->get('/perpustakaan/portal')->assertOk()->assertInertia(fn ($page) => $page->component('Public/Library/Index'));
    }
}
