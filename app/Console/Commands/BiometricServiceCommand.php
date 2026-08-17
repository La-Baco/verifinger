<?php

namespace App\Console\Commands;

use App\Services\Fingerprint\BiometricProcessManager;
use Illuminate\Console\Command;

class BiometricServiceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'biometric:service {action=status : Action to perform (status, start, stop, restart)} {--force : Force stop all instances}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage and monitor the ZKTeco ZK4500 Biometric Microservice background process';

    /**
     * Execute the console command.
     */
    public function handle(BiometricProcessManager $manager): int
    {
        $action = strtolower($this->argument('action'));
        $force = (bool) $this->option('force');

        switch ($action) {
            case 'start':
                $this->info('Starting Biometric Service background process...');
                $result = $manager->startService(6);

                if (!empty($result['success'])) {
                    $this->info($result['message'] ?? 'Biometric Service running.');
                    return Command::SUCCESS;
                }

                $this->error($result['message'] ?? 'Failed to start Biometric Service.');
                return Command::FAILURE;

            case 'stop':
                $this->info('Stopping Biometric Service background process...');
                $result = $manager->stopService($force);

                if (!empty($result['success'])) {
                    $this->info($result['message']);
                    return Command::SUCCESS;
                }

                $this->warn($result['message']);
                return Command::SUCCESS;

            case 'restart':
                $this->info('Restarting Biometric Service...');
                $manager->stopService(true);
                sleep(1);
                $result = $manager->startService(6);

                if (!empty($result['success'])) {
                    $this->info($result['message']);
                    return Command::SUCCESS;
                }

                $this->error($result['message']);
                return Command::FAILURE;

            case 'status':
            default:
                $diag = $manager->getDiagnosticInfo();
                $isRunning = $manager->isRunning(1);

                $this->table(
                    ['Component', 'Value'],
                    [
                        ['HTTP Status (127.0.0.1:8088)', $isRunning ? '<info>ONLINE / READY</info>' : '<error>OFFLINE</error>'],
                        ['Executable Exists', $diag['executable_exists'] ? '<info>YES</info>' : '<error>NO</error>'],
                        ['Executable Path', $diag['executable_path']],
                        ['Spawned By Current App', $diag['spawned_by_us'] ? 'YES' : 'NO / External'],
                    ]
                );

                return Command::SUCCESS;
        }
    }
}
