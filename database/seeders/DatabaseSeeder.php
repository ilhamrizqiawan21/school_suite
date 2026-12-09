<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seedDemoDefault = app()->environment('local', 'testing');

        if (app()->isProduction() || filter_var(env('SEED_DEMO', $seedDemoDefault), FILTER_VALIDATE_BOOLEAN) === false) {
            $this->call([
                InitialSchoolSeeder::class,
            ]);

            return;
        }

        $this->call([
            PilotSchoolSeeder::class,
            DemoLandingPageSeeder::class,
            DemoAcademicContentSeeder::class,
            DemoRosterSeeder::class,
            DemoTeacherSessionsSeeder::class,
            DemoAssessmentContentSeeder::class,
            DemoLearningCommunicationSeeder::class,
            DemoCommunicationSeeder::class,
            DemoCorrespondenceSeeder::class,
            DemoStaffFacilitiesSeeder::class,
            DemoReportSeeder::class,
            DemoAdmissionsSeeder::class,
            DemoSchoolOperationsSeeder::class,
            DemoAlumniSeeder::class,
            DemoLibrarySeeder::class,
        ]);
    }
}
