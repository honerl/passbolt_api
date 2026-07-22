<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class V5130AddDeletedToRequests extends AbstractMigration
{
    public function change(): void
    {
        $this
            ->table('requests')
            ->addColumn('deleted', 'datetime', [
                'default' => null,
                'limit' => null,
                'null' => true,
                'after' => 'completed_at',
            ])
            ->addColumn('deleted_by', 'uuid', [
                'default' => null,
                'null' => true,
                'encoding' => 'ascii',
                'collation' => 'ascii_general_ci',
                'after' => 'deleted',
            ])
            ->save();
    }
}
