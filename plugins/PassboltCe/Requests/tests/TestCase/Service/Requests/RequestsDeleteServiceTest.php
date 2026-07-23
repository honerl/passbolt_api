<?php
declare(strict_types=1);

namespace Passbolt\Requests\Test\TestCase\Service\Requests;

use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use Cake\Chronos\Chronos;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\ORM\TableRegistry;
use Passbolt\Requests\Service\Requests\RequestsDeleteService;
use Passbolt\Requests\Test\Factory\RequestFactory;

class RequestsDeleteServiceTest extends AppTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->enableFeaturePlugin('requests');
    }

    public function testDelete_Success(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()->persist();
        $service = new RequestsDeleteService();

        $service->delete($this->makeUac($admin), $request->id);

        $Requests = TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
        $deleted = $Requests->get($request->id);
        $this->assertNotNull($deleted->deleted);
        $this->assertSame($admin->id, $deleted->deleted_by);
    }

    public function testDelete_PreservesExistingData(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()
            ->status('pending')
            ->persist();
        $originalApplication = $request->application;
        $originalReason = $request->reason;
        $service = new RequestsDeleteService();

        $service->delete($this->makeUac($admin), $request->id);

        $Requests = TableRegistry::getTableLocator()->get('Passbolt/Requests.Requests');
        $deleted = $Requests->get($request->id);
        $this->assertSame($originalApplication, $deleted->application);
        $this->assertSame($originalReason, $deleted->reason);
    }

    public function testDelete_ErrorNonAdmin(): void
    {
        $user = UserFactory::make()->user()->persist();
        $request = RequestFactory::make()->persist();
        $service = new RequestsDeleteService();

        $this->expectException(ForbiddenException::class);
        $service->delete($this->makeUac($user), $request->id);
    }

    public function testDelete_ErrorInvalidUuid(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $service = new RequestsDeleteService();

        $this->expectException(BadRequestException::class);
        $service->delete($this->makeUac($admin), 'not-a-uuid');
    }

    public function testDelete_ErrorNotFound(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $service = new RequestsDeleteService();

        $this->expectException(NotFoundException::class);
        $service->delete($this->makeUac($admin), '00000000-0000-0000-0000-000000000000');
    }

    public function testDelete_ErrorAlreadyDeleted(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()
            ->deleted(Chronos::now())
            ->deletedBy($admin->id)
            ->persist();
        $service = new RequestsDeleteService();

        $this->expectException(NotFoundException::class);
        $service->delete($this->makeUac($admin), $request->id);
    }
}
