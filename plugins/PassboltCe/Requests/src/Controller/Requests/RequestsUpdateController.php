<?php
declare(strict_types=1);

namespace Passbolt\Requests\Controller\Requests;

use App\Controller\AppController;
use Cake\Http\Exception\BadRequestException;
use Cake\Validation\Validation;
use Passbolt\Requests\Model\Dto\RequestUpdateStatusDto;
use Passbolt\Requests\Service\Requests\RequestsUpdateService;

class RequestsUpdateController extends AppController
{
    public function update(string $id): void
    {
        $this->assertJson();
        $this->User->assertIsAdmin();

        if (!Validation::uuid($id)) {
            throw new BadRequestException(__('The request id should be a valid UUID.'));
        }

        $requestDto = new RequestUpdateStatusDto($this->getRequest()->getData());
        $requestsUpdateService = new RequestsUpdateService();
        $request = $requestsUpdateService->update($this->User->getAccessControl(), $id, $requestDto);

        $this->success(__('The request has been updated successfully.'), $request);
    }
}
