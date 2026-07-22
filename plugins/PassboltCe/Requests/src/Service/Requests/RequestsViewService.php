<?php
declare(strict_types=1);

namespace Passbolt\Requests\Service\Requests;

use App\Utility\UserAccessControl;
use Cake\ORM\TableRegistry;
use Passbolt\Requests\Model\Entity\Request;
use Passbolt\Requests\Model\Table\RequestsTable;

class RequestsViewService
{
    private RequestsTable $Requests;

    public function __construct(?RequestsTable $requestsTable = null)
    {
        $this->Requests = $requestsTable ?? TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
    }

    public function get(UserAccessControl $uac, string $id): Request
    {
        $query = $this->Requests->find('notDeleted')
            ->contain(['Employees', 'Reviewers'])
            ->where([
                $this->Requests->aliasField('id') => $id,
            ]);

        if (!$uac->isAdmin()) {
            $query->where([
                $this->Requests->aliasField('employee_id') => $uac->getId(),
            ]);
        }

        return $query->firstOrFail();
    }
}
