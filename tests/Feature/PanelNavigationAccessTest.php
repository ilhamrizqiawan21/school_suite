<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Infrastructure\Models\Enrollment;
use App\Modules\Academic\Infrastructure\Models\TeachingAssignment;
use App\Modules\Core\Infrastructure\Models\Role;
use App\Modules\Learning\Infrastructure\Models\AssignmentSubmission;
use App\Modules\Learning\Infrastructure\Models\LearningAssignment;
use App\Modules\Learning\Infrastructure\Models\LearningMaterial;
use App\Modules\Learning\Infrastructure\Models\LearningMaterialRead;
use App\Shared\Navigation\SidebarNavigationService;
use Database\Seeders\PilotSchoolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelNavigationAccessTest extends TestCase
{
    use RefreshDatabase;

    private const KIOSK_REQUESTS_ABOVE_SHARED_LIMIT = 70;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PilotSchoolSeeder::class);
    }

    /** @return array<string, array{string}> */
    public static function rolesUsingPermittedShortcuts(): array
    {
        $roles = ['counselor', 'librarian', 'parent', 'alumni', 'committee', 'ptsp', 'receptionist', 'picket', 'security_guard', 'task_force', 'signatory'];

        return array_combine($roles, array_map(fn (string $role): array => [$role], $roles));
    }

    /** Pintasan dasbor peran ini diambil dari menu, jadi setiap menu yang tampil harus bisa dibuka. */
    #[DataProvider('rolesUsingPermittedShortcuts')]
    public function test_every_visible_menu_can_be_opened_by_the_role(string $role): void
    {
        $user = $this->userWithRole($role);
        $hrefs = $this->menuHrefs();
        $keys = array_intersect(app(SidebarNavigationService::class)->visibleKeys($user), array_keys($hrefs));

        $this->assertNotEmpty($keys);
        foreach ($keys as $key) {
            $status = $this->actingAs($user)->get($hrefs[$key])->getStatusCode();
            $this->assertSame(200, $status, "{$role} membuka {$hrefs[$key]}");
        }
    }

    public function test_kiosk_has_its_own_request_quota(): void
    {
        $picket = $this->userWithRole('picket');
        $this->actingAs($picket);

        for ($i = 1; $i <= self::KIOSK_REQUESTS_ABOVE_SHARED_LIMIT; $i++) {
            $this->getJson('/kios-presensi/stats')->assertOk();
        }

        $this->get('/piket/izin-keluar')->assertOk();
    }

    public function test_learning_progress_counts_only_matching_student_and_subject(): void
    {
        $teacher = User::where('email', 'budi@pilot.sch.id')->firstOrFail();
        $teaching = TeachingAssignment::whereHas('teacher', fn ($query) => $query->where('user_id', $teacher->id))->firstOrFail();
        $enrollments = Enrollment::where('class_group_id', $teaching->class_group_id)->where('term_id', $teaching->term_id)->orderBy('id')->take(2)->get();
        $this->assertCount(2, $enrollments);
        $owner = ['school_id' => $teacher->school_id, 'teaching_assignment_id' => $teaching->id, 'created_by' => $teacher->id, 'published_at' => now()];
        $material = LearningMaterial::create([...$owner, 'title' => 'Materi satu']);
        LearningMaterial::create([...$owner, 'title' => 'Materi dua']);
        $task = LearningAssignment::create([...$owner, 'title' => 'Tugas', 'max_score' => 50, 'allow_late' => true, 'revision_limit' => 1]);
        LearningMaterialRead::create(['learning_material_id' => $material->id, 'enrollment_id' => $enrollments[0]->id, 'read_at' => now()]);
        AssignmentSubmission::create(['learning_assignment_id' => $task->id, 'enrollment_id' => $enrollments[0]->id, 'content' => 'Jawaban', 'status' => 'late', 'review_status' => 'reviewed', 'submitted_at' => now(), 'score' => 40]);

        foreach ([[1, 1, 1, 80], [0, 0, 0, null]] as $index => [$read, $submitted, $late, $score]) {
            $this->actingAs($teacher)
                ->get('/pembelajaran/progress?'.http_build_query(['class' => $teaching->class_group_id, 'subject' => $teaching->subject_id, 'search' => $enrollments[$index]->student->nis]))
                ->assertInertia(fn (Assert $page) => $page
                    ->has('rows', 1)
                    ->where('rows.0.materials_read', $read)
                    ->where('rows.0.materials_total', 2)
                    ->where('rows.0.assignments_submitted', $submitted)
                    ->where('rows.0.assignments_total', 1)
                    ->where('rows.0.late_count', $late)
                    ->where('rows.0.average_score', $score));
        }
    }

    private function userWithRole(string $role): User
    {
        $user = User::where('email', 'admin@pilot.sch.id')->firstOrFail()->replicate();
        $user->forceFill([
            'role_id' => Role::where('name', $role)->firstOrFail()->id,
            'username' => 'uji_'.$role,
            'email' => $role.'@uji.sch.id',
            'must_change_password' => false,
        ])->save();

        return $user->fresh();
    }

    /** @return array<string, string> */
    private function menuHrefs(): array
    {
        $source = (string) file_get_contents(resource_path('js/lib/navigation.ts'));
        preg_match_all("/href: '([^']+)',.*?key: '([^']+)'/", $source, $matches);

        return array_combine($matches[2], $matches[1]);
    }
}
