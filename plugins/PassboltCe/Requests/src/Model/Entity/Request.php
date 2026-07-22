<?php
declare(strict_types=1);

namespace Passbolt\Requests\Model\Entity;

use Cake\ORM\Entity;

/**
 * Request Entity
 *
 * @property string $id
 * @property string $employee_id
 * @property string|null $machine_id
 * @property string $application
 * @property string $reason
 * @property string $status
 * @property string|null $reviewed_by
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property \Cake\I18n\DateTime|null $completed_at
 * @property \Cake\I18n\DateTime|null $deleted
 * @property string|null $deleted_by
 */
class Request extends Entity
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
    ];

    protected array $_accessible = [
        'id' => false,
        'employee_id' => false,
        'machine_id' => false,
        'application' => false,
        'reason' => false,
        'status' => false,
        'reviewed_by' => false,
        'created' => false,
        'modified' => false,
        'completed_at' => false,
        'deleted' => false,
        'deleted_by' => false,
        'employee' => false,
        'reviewer' => false,
    ];
}
