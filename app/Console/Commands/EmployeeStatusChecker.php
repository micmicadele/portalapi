<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EmployeeStatusChecker extends Command
{
    protected $signature = 'autoupdate:employeestatus';
    protected $description = "Triggers when employee's separation date past current date.";

    public function handle()
    {
        try {
            DB::connection("pis")
                ->table("temployee")
                ->whereDate("separatedate", "<", Carbon::now()->format("Y-m-d"))
                ->whereNotNull("separatedate")
                ->where("eRem", "Active")
                ->update([
                    "eRem" => "Inactive"
                ]);
            Log::info('Employee status updated: ' . now());
        } catch (Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }
    }
}
