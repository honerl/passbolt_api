<?php
declare(strict_types=1);

namespace Passbolt\Requests\Controller\Requests;

use App\Controller\AppController;
use Passbolt\Requests\Service\Requests\RequestsIndexService;

class RequestsIndexController extends AppController
{
    public array $paginate = [
        'sortableFields' => [
            'Requests.application',
            'Requests.status',
            'Requests.created',
            'Requests.modified',
        ],
        'order' => [
            'Requests.created' => 'desc',
        ],
    ];

    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('ApiPagination', [
            'model' => 'Requests',
        ]);
    }

    public function index(): void
    {
        $this->assertJson();

        $requestsIndexService = new RequestsIndexService();
        $requests = $requestsIndexService->find($this->User->getAccessControl());
        $requests = $this->paginate($requests)->items();

        $this->success(__('The operation was successful.'), $requests);
    }
}
