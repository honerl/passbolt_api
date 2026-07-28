<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class V5130AddWorkstationIdToProfiles extends AbstractMigration
{
    public function change(): void
    {
        $this
            ->table('profiles')
            ->addColumn('workstation_id', 'string', [
                'default' => null,
                'limit' => 255,
                'null' => true,
                'after' => 'last_name',
            ])
            ->save();
    }
}
