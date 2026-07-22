<?php
declare(strict_types=1);

namespace Passbolt\Requests\Service\Requests;

use App\Error\Exception\CustomValidationException;
use App\Utility\UserAccessControl;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\InternalErrorException;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use Cake\ORM\Exception\PersistenceFailedException;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validation;
use Passbolt\Requests\Model\Table\RequestsTable;
use Exception;

class RequestsDeleteService
{
    private RequestsTable $Requests;

    public function __construct(?RequestsTable $requestsTable = null)
    {
        $this->Requests = $requestsTable ?? TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
    }

    public function delete(UserAccessControl $uac, string $id): void
    {
        $uac->assertIsAdmin();

        if (!Validation::uuid($id)) {
            throw new BadRequestException(__('The request id should be a valid UUID.'));
        }

        try {
            $request = $this->Requests->find('notDeleted')->where([
                $this->Requests->aliasField('id') => $id,
            ])->firstOrFail();
        } catch (RecordNotFoundException $e) {
            throw new NotFoundException(__('The request does not exist or has been deleted.'), null, $e);
        }

        $request = $this->Requests->patchEntity($request, [
            'deleted' => DateTime::now(),
            'deleted_by' => $uac->getId(),
        ], ['accessibleFields' => [
            'deleted' => true,
            'deleted_by' => true,
        ]]);

        try {
            $this->Requests->saveOrFail($request);
        } catch (PersistenceFailedException $e) {
            $errors = $e->getEntity()->getErrors();

            throw new CustomValidationException(
                __('The request could not be deleted.'),
                $errors
            );
        } catch (Exception $e) { // @phpstan-ignore-line
            throw new InternalErrorException(__('The request could not be deleted.'), null, $e);
        }
    }
}
