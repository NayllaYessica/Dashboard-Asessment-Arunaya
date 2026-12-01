<?php

namespace App\Console\Commands;

use App\Models\Organization;
use Illuminate\Console\Command;

class CreateOrganization extends Command
{
    protected $signature = 'arunaya:organization:create {name} {--type=recipient : recipient or donor}';

    protected $description = 'Create an Arunaya organization from a trusted console';

    public function handle(): int
    {
        $type = $this->option('type');

        if (! in_array($type, [Organization::TYPE_RECIPIENT, Organization::TYPE_DONOR], true)) {
            $this->error('Type must be recipient or donor.');

            return self::FAILURE;
        }

        $organization = Organization::create([
            'name' => trim($this->argument('name')),
            'type' => $type,
        ]);

        $this->info("Created organization #{$organization->id}: {$organization->name}");

        return self::SUCCESS;
    }
}
