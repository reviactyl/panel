<?php

namespace App\Support;

use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;

class InstallationState
{
    /**
     * InstallationState constructor.
     */
    public function __construct(private Migrator $migrator) {}

    /**
     * Determine if the application has already been installed.
     */
    public function isInstalled(): bool
    {
        if (! $this->migrator->repositoryExists()) {
            return false;
        }

        // An empty migration table has no batch. Avoid sorting and loading the full history.
        $repository = $this->migrator->getRepository();

        return $repository instanceof DatabaseMigrationRepository
            ? $repository->getLastBatchNumber() !== null
            : $repository->getRan() !== [];
    }
}
