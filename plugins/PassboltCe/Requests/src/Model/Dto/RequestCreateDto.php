<?php
declare(strict_types=1);

namespace Passbolt\Requests\Model\Dto;

use Cake\Http\Exception\BadRequestException;

class RequestCreateDto
{
    private const ALLOWED_FIELDS = [
        'machine_id',
        'application',
        'reason',
    ];

    private array $data;

    public function __construct(array $data)
    {
        $this->assertAllowedFields($data);
        $this->data = array_intersect_key($data, array_flip(self::ALLOWED_FIELDS));
    }

    public function toArray(): array
    {
        return $this->data;
    }

    private function assertAllowedFields(array $data): void
    {
        $invalidFields = array_diff(array_keys($data), self::ALLOWED_FIELDS);
        if (!empty($invalidFields)) {
            throw new BadRequestException(__('The request data contains invalid fields.'));
        }
    }
}
