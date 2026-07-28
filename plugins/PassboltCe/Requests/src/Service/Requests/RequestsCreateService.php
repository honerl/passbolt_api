<?php
declare(strict_types=1);

namespace Passbolt\Requests\Service\Requests;

use App\Error\Exception\ValidationException;
use App\Model\Table\UsersTable;
use App\Utility\UserAccessControl;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\InternalErrorException;
use Cake\ORM\TableRegistry;
use Passbolt\Requests\Model\Dto\RequestCreateDto;
use Passbolt\Requests\Model\Entity\Request;
use Passbolt\Requests\Model\Table\RequestsTable;

class RequestsCreateService
{
    private RequestsTable $Requests;

    private UsersTable $Users;

    /**
     * Constructor.
     *
     * @param \Passbolt\Requests\Model\Table\RequestsTable|null $requestsTable Requests table.
     */
    public function __construct(?RequestsTable $requestsTable = null, ?UsersTable $usersTable = null)
    {
        $this->Requests = $requestsTable ?? TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
        $this->Users = $usersTable ?? TableRegistry::getTableLocator()->get('Users');
    }

    /**
     * Create a request.
     *
     * @param \App\Utility\UserAccessControl $uac User access control.
     * @param \Passbolt\Requests\Model\Dto\RequestCreateDto $requestDto Request DTO.
     * @return \Passbolt\Requests\Model\Entity\Request
     * @throws \Cake\Http\Exception\ForbiddenException If an administrator tries to create a request.
     */
    public function create(UserAccessControl $uac, RequestCreateDto $requestDto): Request
    {
        if ($uac->isAdmin()) {
            throw new ForbiddenException(__('Administrators cannot create requests.'));
        }

        $request = $this->buildRequestEntity($uac, $requestDto);
        $this->handleValidationErrors($request, __('Could not validate request data.'));

        $saved = $this->Requests->save($request);
        $this->handleValidationErrors($request, __('Could not validate request data.'));
        if (!$saved) {
            throw new InternalErrorException(__('The request could not be created.'));
        }

        return $request;
    }

    /**
     * Build a request entity.
     *
     * @param \App\Utility\UserAccessControl $uac User access control.
     * @param \Passbolt\Requests\Model\Dto\RequestCreateDto $requestDto Request DTO.
     * @return \Passbolt\Requests\Model\Entity\Request
     */
    private function buildRequestEntity(UserAccessControl $uac, RequestCreateDto $requestDto): Request
    {
        $data = $requestDto->toArray();
        $data['employee_id'] = $uac->getId();
        $data['machine_id'] = $this->getWorkstationId($uac);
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

    /**
     * Get the authenticated user's workstation id.
     *
     * @param \App\Utility\UserAccessControl $uac User access control.
     * @return string
     */
    private function getWorkstationId(UserAccessControl $uac): string
    {
        $user = $this->Users->get($uac->getId(), contain: ['Profiles']);
        $workstationId = $user->profile->workstation_id ?? null;
        if (!is_string($workstationId) || trim($workstationId) === '') {
            throw new BadRequestException(__('No Workstation ID is assigned to your account. Contact an administrator.'));
        }

        return trim($workstationId);
    }

    /**
     * Handle request validation errors.
     *
     * @param \Passbolt\Requests\Model\Entity\Request $request Request entity.
     * @param string $message Error message.
     * @return void
     * @throws \App\Error\Exception\ValidationException If the request contains validation errors.
     */
    private function handleValidationErrors(Request $request, string $message): void
    {
        if ($request->getErrors()) {
            throw new ValidationException($message, $request, $this->Requests);
        }
    }
}
