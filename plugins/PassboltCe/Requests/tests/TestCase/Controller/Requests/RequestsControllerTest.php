<?php
declare(strict_types=1);

namespace Passbolt\Requests\Test\TestCase\Controller\Requests;

use App\Test\Factory\UserFactory;
use App\Test\Lib\AppIntegrationTestCase;
use App\Utility\UuidFactory;
use Cake\Chronos\Chronos;
use Passbolt\Requests\Model\Entity\Request;
use Passbolt\Requests\Test\Factory\RequestFactory;
use PHPUnit\Framework\Assert;

class RequestsControllerTest extends AppIntegrationTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->enableFeaturePlugin('requests');
        $this->loadPlugins(['Passbolt/Requests' => ['routes' => true, 'bootstrap' => true]]);
    }

    public function testRequestsCreateController_Success(): void
    {
        $user = UserFactory::make()->user()->with('Profiles', ['workstation_id' => 'WS-001'])->persist();
        $this->logInAs($user);
        $data = [
            'application' => 'Terminal',
            'reason' => 'Need support.',
        ];

        $this->postJson('/requests.json', $data);

        $this->assertSuccess();
        $this->assertSame($user->id, $this->_responseJsonBody->employee_id);
        $this->assertSame('WS-001', $this->_responseJsonBody->machine_id);
        $this->assertSame(Request::STATUS_PENDING, $this->_responseJsonBody->status);
        $this->assertFalse(isset($this->_responseJsonBody->reviewed_by));
        $this->assertFalse(isset($this->_responseJsonBody->completed_at));
    }

    public function testRequestsCreateController_ErrorNotAuthenticated(): void
    {
        $this->postJson('/requests.json', [
            'application' => 'Terminal',
            'reason' => 'Need support.',
        ]);

        $this->assertAuthenticationError();
    }

    public function testRequestsCreateController_ErrorServerManagedField(): void
    {
        $this->logInAsUser();

        $this->postJson('/requests.json', [
            'application' => 'Terminal',
            'reason' => 'Need support.',
            'machine_id' => 'ATTACKER-PC',
        ]);

        $this->assertError(400);
    }

    public function testRequestsCreateController_ErrorMissingWorkstationId(): void
    {
        $this->logInAsUser();

        $this->postJson('/requests.json', [
            'application' => 'Terminal',
            'reason' => 'Need support.',
        ]);

        $this->assertError(400, 'No Workstation ID is assigned to your account. Contact an administrator.');
    }

    public function testRequestsIndexController_UserSeesOwnRequestsOnly(): void
    {
        $user = UserFactory::make()->user()->persist();
        $other = UserFactory::make()->user()->persist();
        RequestFactory::make()->employeeId($user->id)->persist();
        RequestFactory::make()->employeeId($other->id)->persist();
        $this->logInAs($user);

        $this->getJson('/requests.json');

        $this->assertSuccess();
        $this->assertCount(1, $this->_responseJsonBody);
        $this->assertSame($user->id, $this->_responseJsonBody[0]->employee_id);
    }

    public function testRequestsIndexController_AdminSeesAllRequests(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        RequestFactory::make(2)->persist();
        $this->logInAs($admin);

        $this->getJson('/requests.json');

        $this->assertSuccess();
        $this->assertCount(2, $this->_responseJsonBody);
    }

    public function testRequestsViewController_UserCannotViewAnotherUserRequest(): void
    {
        $user = UserFactory::make()->user()->persist();
        $other = UserFactory::make()->user()->persist();
        $request = RequestFactory::make()->employeeId($other->id)->persist();
        $this->logInAs($user);

        $this->getJson("/requests/{$request->id}.json");

        $this->assertError(404);
    }

    public function testRequestsViewController_AdminCanViewAnyRequest(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()->persist();
        $this->logInAs($admin);

        $this->getJson("/requests/{$request->id}.json");

        $this->assertSuccess();
        $this->assertSame($request->id, $this->_responseJsonBody->id);
    }

    public function testRequestsUpdateController_Success(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()->status(Request::STATUS_PENDING)->persist();
        $this->logInAs($admin);

        $this->patchJson("/requests/{$request->id}.json", ['status' => Request::STATUS_APPROVED]);

        $this->assertSuccess();
        $this->assertSame(Request::STATUS_APPROVED, $this->_responseJsonBody->status);
        $this->assertSame($admin->id, $this->_responseJsonBody->reviewed_by);
    }

    public function testRequestsUpdateController_ErrorNonAdmin(): void
    {
        $user = UserFactory::make()->user()->persist();
        $request = RequestFactory::make()->status(Request::STATUS_PENDING)->persist();
        $this->logInAs($user);

        $this->patchJson("/requests/{$request->id}.json", ['status' => Request::STATUS_APPROVED]);

        $this->assertError(403);
    }

    public function testRequestsUpdateController_ErrorInvalidUuid(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $this->logInAs($admin);

        $this->patchJson('/requests/nope.json', ['status' => Request::STATUS_APPROVED]);

        $this->assertError(400);
    }

    public function testRequestsViewController_ErrorNotFound(): void
    {
        $this->logInAsUser();

        $this->getJson('/requests/' . UuidFactory::uuid() . '.json');

        $this->assertError(404);
    }

    public function testRequestsDeleteController_Success(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()->persist();
        $this->logInAs($admin);

        $this->deleteJson("/requests/{$request->id}.json");

        $this->assertSuccess();
    }

    public function testRequestsDeleteController_ErrorNotAuthenticated(): void
    {
        $request = RequestFactory::make()->persist();

        $this->deleteJson("/requests/{$request->id}.json");

        $this->assertAuthenticationError();
    }

    public function testRequestsDeleteController_ErrorNonAdmin(): void
    {
        $user = UserFactory::make()->user()->persist();
        $request = RequestFactory::make()->persist();
        $this->logInAs($user);

        $this->deleteJson("/requests/{$request->id}.json");

        $this->assertError(403);
    }

    public function testRequestsDeleteController_ErrorNotFound(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $this->logInAs($admin);

        $this->deleteJson('/requests/' . UuidFactory::uuid() . '.json');

        $this->assertError(404);
    }

    public function testRequestsDeleteController_ErrorInvalidUuid(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $this->logInAs($admin);

        $this->deleteJson('/requests/nope.json');

        $this->assertError(400);
    }

    public function testRequestsDeleteController_ErrorAlreadyDeleted(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()
            ->deleted(Chronos::now())
            ->deletedBy($admin->id)
            ->persist();
        $this->logInAs($admin);

        $this->deleteJson("/requests/{$request->id}.json");

        $this->assertError(404);
    }

    public function testRequestsIndexController_DeletedRequestsExcludedForUser(): void
    {
        $user = UserFactory::make()->user()->persist();
        RequestFactory::make()->employeeId($user->id)->persist();
        RequestFactory::make()->employeeId($user->id)
            ->deleted(Chronos::now())
            ->deletedBy($user->id)
            ->persist();
        $this->logInAs($user);

        $this->getJson('/requests.json');

        $this->assertSuccess();
        $this->assertCount(1, $this->_responseJsonBody);
    }

    public function testRequestsIndexController_DeletedRequestsExcludedForAdmin(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        RequestFactory::make()->persist();
        RequestFactory::make()
            ->deleted(Chronos::now())
            ->deletedBy($admin->id)
            ->persist();
        $this->logInAs($admin);

        $this->getJson('/requests.json');

        $this->assertSuccess();
        $this->assertCount(1, $this->_responseJsonBody);
    }

    public function testRequestsViewController_DeletedRequestNotFound(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()
            ->deleted(Chronos::now())
            ->deletedBy($admin->id)
            ->persist();
        $this->logInAs($admin);

        $this->getJson("/requests/{$request->id}.json");

        $this->assertError(404);
    }

    public function testRequestsUpdateController_ErrorDeletedRequest(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()
            ->status(Request::STATUS_PENDING)
            ->deleted(Chronos::now())
            ->deletedBy($admin->id)
            ->persist();
        $this->logInAs($admin);

        $this->patchJson("/requests/{$request->id}.json", ['status' => Request::STATUS_APPROVED]);

        $this->assertError(404);
    }

    private function patchJson(string $url, array $data = []): void
    {
        $this->_sendRequest($url, 'PATCH', $data);
        $this->_responseJson = json_decode($this->_getBodyAsString());
        if (empty($this->_responseJson)) {
            $message = "The result of the request is not a valid json.\r\n";
            $message .= $this->_getBodyAsString();
            Assert::fail($message);
        }
        $this->_responseJsonHeader = $this->_responseJson->header;
        $this->_responseJsonBody = $this->_responseJson->body;
        $this->_responseJsonPagination = $this->_responseJson->header->pagination ?? null;
    }
}
