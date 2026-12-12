<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsWithRetry;
use Database\Seeders\Simulation\SimulationData;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use SeedsWithRetry;

    public function run(): void
    {
        $this->step('Akun superadmin, admin, staff', function () {
            SimulationData::account('superadmin@gmail.com', 'Super Admin', 'superadmin');
            SimulationData::account('admin@gmail.com', 'Administrator', 'admin');
            SimulationData::account('staff@gmail.com', 'Staf Tata Usaha', 'staff');
            SimulationData::account('azharfauzan472@gmail.com', 'Azhar', 'superadmin');
            SimulationData::account('dhevasm2019@gmail.com@gmail.com', 'Ardiansyah', 'admin');
        });
    }
}
