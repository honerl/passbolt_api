<?php
declare(strict_types=1);

namespace Passbolt\Requests\Model\Dto;

use Cake\Http\Exception\BadRequestException;
use Passbolt\Requests\Model\Entity\Request;

class RequestUpdateStatusDto
{
    private const ALLOWED_FIELDS = [
        'status',
    ];

    private string $status;

    public function __construct(array $data)
    {
        $this->assertAllowedFields($data);
        if (!isset($data['status']) || !is_string($data['status'])) {
            throw new BadRequestException(__('A status is required.'));
        }
        if (!in_array($data['status'], Request::STATUSES, true)) {
            throw new BadRequestException(__('The status is not valid.'));
        }

        $this->status = $data['status'];
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    private function assertAllowedFields(array $data): void
    {
        $invalidFields = array_diff(array_keys($data), self::ALLOWED_FIELDS);
        if (!empty($invalidFields)) {
            throw new BadRequestException(__('The request data contains invalid fields.'));
        }
    }
}
