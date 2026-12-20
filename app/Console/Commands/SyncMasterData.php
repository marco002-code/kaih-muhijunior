<?php

namespace App\Console\Commands;

use App\Services\MasterSyncService;
use Illuminate\Console\Command;

class SyncMasterData extends Command
{
    protected $signature = 'kaih:sync-master {--entity=all : all|academic_years|classrooms|teachers|students}';
    protected $description = 'Sinkronisasi data induk dari induk.muhijunior.id (tahun ajaran, kelas, guru, wali kelas, BK, dan siswa)';

    public function handle(MasterSyncService $syncService): int
    {
        $entity = $this->option('entity');
        $this->info("Memulai sinkronisasi data induk dari induk.muhijunior.id: {$entity}");

        $progress = fn (string $message) => $this->line("  {$message}");

        $result = match ($entity) {
            'academic_years' => $syncService->syncAcademicYears(),
            'classrooms'     => $syncService->syncClassrooms(),
            'teachers'       => $syncService->syncTeachers(),
            'students'       => $syncService->syncStudents(onProgress: $progress),
            default          => $syncService->syncAll(),
        };

        $this->info(sprintf(
            'Selesai. Created: %d, Updated: %d, Deactivated: %d',
            $result['created'] ?? 0,
            $result['updated'] ?? 0,
            $result['deactivated'] ?? 0
        ));

        return self::SUCCESS;
    }
}
