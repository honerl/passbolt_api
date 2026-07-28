<?php
declare(strict_types=1);

namespace Passbolt\Requests\Test\TestCase\Service\Requests;

use App\Error\Exception\ValidationException;
use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Passbolt\Requests\Model\Dto\RequestCreateDto;
use Passbolt\Requests\Model\Entity\Request;
use Passbolt\Requests\Service\Requests\RequestsCreateService;
use Passbolt\Requests\Test\Factory\RequestFactory;

class RequestsCreateServiceTest extends AppTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->enableFeaturePlugin('requests');
    }

    public function testRequestsCreateService_Success(): void
    {
        $user = UserFactory::make()->user()->with('Profiles', ['workstation_id' => 'WS-001'])->persist();
        $service = new RequestsCreateService();
        $dto = new RequestCreateDto([
            'application' => 'Terminal',
            'reason' => 'Need support.',
        ]);

        $request = $service->create($this->makeUac($user), $dto);

        $this->assertSame($user->id, $request->employee_id);
        $this->assertSame('WS-001', $request->machine_id);
        $this->assertSame('Terminal', $request->application);
        $this->assertSame('Need support.', $request->reason);
        $this->assertSame(Request::STATUS_PENDING, $request->status);
        $this->assertNull($request->reviewed_by);
        $this->assertNull($request->completed_at);
        $this->assertNotEmpty($request->created);
        $this->assertNotEmpty($request->modified);
    }

    public function testRequestsCreateService_RejectsServerManagedFields(): void
    {
        $this->expectException(BadRequestException::class);

        new RequestCreateDto([
            'application' => 'Terminal',
            'reason' => 'Need support.',
            'machine_id' => 'ATTACKER-PC',
        ]);
    }

    public function testRequestsCreateService_RejectsOtherServerManagedFields(): void
    {
        $this->expectException(BadRequestException::class);

        new RequestCreateDto([
            'application' => 'Terminal',
            'reason' => 'Need support.',
            'status' => Request::STATUS_APPROVED,
        ]);
    }

    public function testRequestsCreateService_ErrorAdminCannotCreate(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $service = new RequestsCreateService();
        $dto = new RequestCreateDto([
            'application' => 'Terminal',
            'reason' => 'Need support.',
        ]);

        $this->expectException(ForbiddenException::class);
        try {
            $service->create($this->makeUac($admin), $dto);
        } finally {
            $this->assertSame(0, RequestFactory::count());
        }
    }

    public function testRequestsCreateService_ValidationError(): void
    {
        $user = UserFactory::make()->user()->with('Profiles', ['workstation_id' => 'WS-001'])->persist();
        $service = new RequestsCreateService();
        $dto = new RequestCreateDto([
            'application' => '',
            'reason' => '',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($this->makeUac($user), $dto);
    }

    public function testRequestsCreateService_ErrorMissingWorkstationId(): void
    {
        $user = UserFactory::make()->user()->persist();
        $service = new RequestsCreateService();
        $dto = new RequestCreateDto([
            'application' => 'Terminal',
            'reason' => 'Need support.',
        ]);

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessage('No Workstation ID is assigned to your account. Contact an administrator.');
        $service->create($this->makeUac($user), $dto);
    }
}
