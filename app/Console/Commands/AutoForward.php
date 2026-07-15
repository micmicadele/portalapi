<?php

namespace App\Console\Commands;

use App\Services\AutoForward as ServicesAutoForward;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutoForward extends Command
{
    protected $signature = 'autofoward:filings';
    protected $description = 'Triggers when hr application is not approve within 2 days and the approver id is equal to 1.';

    public function handle()
    {
        try {
            $services = new ServicesAutoForward;
            $services->updateCRD();
            $services->updateLeave();
            $services->updateOBT();
            $services->updateOBL();
            $services->updateOT();
            $services->updateUT();
            $services->updateWFH();

            Log::info('Scheduler is working: ' . now());
        } catch (Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }
    }
}
