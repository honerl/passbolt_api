<?php
declare(strict_types=1);

namespace Passbolt\Requests\Service\Requests;

use App\Error\Exception\ValidationException;
use App\Utility\UserAccessControl;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\InternalErrorException;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use Cake\ORM\TableRegistry;
use Passbolt\Requests\Model\Dto\RequestUpdateStatusDto;
use Passbolt\Requests\Model\Entity\Request;
use Passbolt\Requests\Model\Table\RequestsTable;

class RequestsUpdateService
{
    private const ALLOWED_TRANSITIONS = [
        Request::STATUS_PENDING => [Request::STATUS_APPROVED, Request::STATUS_REJECTED],
        Request::STATUS_APPROVED => [Request::STATUS_IN_PROGRESS],
        Request::STATUS_IN_PROGRESS => [Request::STATUS_COMPLETED],
    ];

    private RequestsTable $Requests;

    public function __construct(?RequestsTable $requestsTable = null)
    {
        $this->Requests = $requestsTable ?? TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
    }

    public function update(UserAccessControl $uac, string $id, RequestUpdateStatusDto $requestDto): Request
    {
        $uac->assertIsAdmin();

        try {
            $request = $this->Requests->find('notDeleted')->where([
                $this->Requests->aliasField('id') => $id,
            ])->firstOrFail();
        } catch (RecordNotFoundException $e) {
            throw new NotFoundException(__('The request does not exist or has been deleted.'), null, $e);
        }

        $status = $requestDto->getStatus();
        $this->assertTransitionAllowed($request, $status);

        $data = ['status' => $status];
        if ($status === Request::STATUS_APPROVED || $status === Request::STATUS_REJECTED) {
            $data['reviewed_by'] = $uac->getId();
            $data['completed_at'] = null;
        } elseif ($status === Request::STATUS_COMPLETED) {
            $data['completed_at'] = DateTime::now();
        } else {
            $data['completed_at'] = null;
        }

        $request = $this->Requests->patchEntity($request, $data, [
            'accessibleFields' => [
                'status' => true,
                'reviewed_by' => true,
                'completed_at' => true,
            ],
        ]);
        $this->handleValidationErrors($request, __('Could not validate request data.'));

        $saved = $this->Requests->save($request);
        $this->handleValidationErrors($request, __('Could not validate request data.'));
        if (!$saved) {
            throw new InternalErrorException(__('The request could not be updated.'));
        }

        return $this->Requests->get($request->id, contain: ['Employees', 'Reviewers']);
    }

    public function assertTransitionAllowed(Request $request, string $status): void
    {
        $allowed = self::ALLOWED_TRANSITIONS[$request->status] ?? [];
        if (!in_array($status, $allowed, true)) {
            throw new ForbiddenException(__('This status transition is not allowed.'));
        }
    }

    private function handleValidationErrors(Request $request, string $message): void
    {
        if ($request->getErrors()) {
            throw new ValidationException($message, $request, $this->Requests);
        }
    }
}
