<?php
declare(strict_types=1);

namespace Passbolt\Requests\Controller\Requests;

use App\Controller\AppController;
use Passbolt\Requests\Service\Requests\RequestsDeleteService;

class RequestsDeleteController extends AppController
{
    public function delete(string $id): void
    {
        $this->assertJson();
        $this->User->assertIsAdmin();
        (new RequestsDeleteService())->delete($this->User->getAccessControl(), $id);
        $this->success(__('The request was deleted successfully.'));
    }
}
