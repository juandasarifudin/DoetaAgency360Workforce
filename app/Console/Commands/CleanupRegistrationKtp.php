<?php

namespace App\Console\Commands;

use App\Services\EmployeeRegistrationService;
use Illuminate\Console\Command;

class CleanupRegistrationKtp extends Command
{
    protected $signature = 'registration:cleanup-ktp';

    protected $description = 'Hapus permanen file KTP privat yang tidak lagi terkait registrasi Pending';

    public function handle(EmployeeRegistrationService $service): int
    {
        $deleted = $service->cleanupOrphanedKtpFiles();
        $this->info("Deleted {$deleted} orphaned private KTP file(s).");

        return self::SUCCESS;
    }
}
