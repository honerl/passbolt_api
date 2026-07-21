<?php
declare(strict_types=1);

namespace Passbolt\Requests\Controller\Requests;

use App\Controller\AppController;
use Cake\Http\Exception\BadRequestException;
use Cake\Validation\Validation;
use Passbolt\Requests\Service\Requests\RequestsViewService;

class RequestsViewController extends AppController
{
    public function view(string $id): void
    {
        $this->assertJson();

        if (!Validation::uuid($id)) {
            throw new BadRequestException(__('The request id should be a valid UUID.'));
        }

        $requestsViewService = new RequestsViewService();
        $request = $requestsViewService->get($this->User->getAccessControl(), $id);

        $this->success(__('The operation was successful.'), $request);
    }
}
