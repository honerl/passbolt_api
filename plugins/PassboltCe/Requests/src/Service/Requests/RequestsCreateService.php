<?php
declare(strict_types=1);

namespace Passbolt\Requests\Service\Requests;

use App\Error\Exception\ValidationException;
use App\Utility\UserAccessControl;
use Cake\Http\Exception\InternalErrorException;
use Cake\ORM\TableRegistry;
use Passbolt\Requests\Model\Dto\RequestCreateDto;
use Passbolt\Requests\Model\Entity\Request;
use Passbolt\Requests\Model\Table\RequestsTable;

class RequestsCreateService
{
    private RequestsTable $Requests;

    public function __construct(?RequestsTable $requestsTable = null)
    {
        $this->Requests = $requestsTable ?? TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
    }

    public function create(UserAccessControl $uac, RequestCreateDto $requestDto): Request
    {
        $request = $this->buildRequestEntity($uac, $requestDto);
        $this->handleValidationErrors($request, __('Could not validate request data.'));

        $saved = $this->Requests->save($request);
        $this->handleValidationErrors($request, __('Could not validate request data.'));
        if (!$saved) {
            throw new InternalErrorException(__('The request could not be created.'));
        }

        return $request;
    }

    private function buildRequestEntity(UserAccessControl $uac, RequestCreateDto $requestDto): Request
    {
        $data = $requestDto->toArray();
        $data['employee_id'] = $uac->getId();
        $data['status'] = Request::STATUS_PENDING;
        $data['reviewed_by'] = null;
        $data['completed_at'] = null;

        return $this->Requests->newEntity($data, [
            'accessibleFields' => [
                'employee_id' => true,
                'machine_id' => true,
                'application' => true,
                'reason' => true,
                'status' => true,
                'reviewed_by' => true,
                'completed_at' => true,
            ],
        ]);
    }

    private function handleValidationErrors(Request $request, string $message): void
    {
        if ($request->getErrors()) {
            throw new ValidationException($message, $request, $this->Requests);
        }
    }
}
