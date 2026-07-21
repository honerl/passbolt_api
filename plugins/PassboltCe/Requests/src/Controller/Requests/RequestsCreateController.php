<?php
declare(strict_types=1);

namespace Passbolt\Requests\Controller\Requests;

use App\Controller\AppController;
use Passbolt\Requests\Model\Dto\RequestCreateDto;
use Passbolt\Requests\Service\Requests\RequestsCreateService;

class RequestsCreateController extends AppController
{
    public function create(): void
    {
        $this->assertJson();

        $requestDto = new RequestCreateDto($this->getRequest()->getData());
        $requestsCreateService = new RequestsCreateService();
        $request = $requestsCreateService->create($this->User->getAccessControl(), $requestDto);

        $this->success(__('The request has been created successfully.'), $request);
    }
}
