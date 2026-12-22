<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PassportPersonalAccessClientSeeder::class);
        $this->call(JobStatusSeeder::class);
        $this->call(ApplicationStatusSeeder::class);
        $this->call(JobClassificationSeeder::class);
        $this->call(CareerStatusSeeder::class);
        $this->call(InterviewTypeSeeder::class);
        $this->call(IndustrySeeder::class);

        if (app()->environment(['local', 'testing'])) {
            $this->call(LocalRbacSeeder::class);
            $this->call(CompanyRoleSeeder::class);
            $this->call(MessageSeeder::class);
            $this->call(MasterDataCategorySeeder::class);
            $this->call(MasterDataItemSeeder::class);
            $this->call(NotificationTypeSeeder::class);
            $this->call(MyanmarAdministrativeDivisionSeeder::class);
        }
    }
}
