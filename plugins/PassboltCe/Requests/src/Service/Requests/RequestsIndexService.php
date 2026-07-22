<?php
declare(strict_types=1);

namespace Passbolt\Requests\Service\Requests;

use App\Utility\UserAccessControl;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\TableRegistry;
use Passbolt\Requests\Model\Table\RequestsTable;

class RequestsIndexService
{
    private RequestsTable $Requests;

    public function __construct(?RequestsTable $requestsTable = null)
    {
        $this->Requests = $requestsTable ?? TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
    }

    public function find(UserAccessControl $uac): SelectQuery
    {
        $query = $this->Requests->find('notDeleted')
            ->contain(['Employees', 'Reviewers']);

        if (!$uac->isAdmin()) {
            $query->where([
                $this->Requests->aliasField('employee_id') => $uac->getId(),
            ]);
        }

        return $query;
    }
}
