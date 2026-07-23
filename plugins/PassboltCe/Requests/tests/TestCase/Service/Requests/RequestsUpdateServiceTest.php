<?php
declare(strict_types=1);

namespace Passbolt\Requests\Test\TestCase\Service\Requests;

use App\Test\Factory\UserFactory;
use App\Test\Lib\AppTestCase;
use Cake\Http\Exception\ForbiddenException;
use Passbolt\Requests\Model\Dto\RequestUpdateStatusDto;
use Passbolt\Requests\Model\Entity\Request;
use Passbolt\Requests\Service\Requests\RequestsUpdateService;
use Passbolt\Requests\Test\Factory\RequestFactory;

class RequestsUpdateServiceTest extends AppTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        $this->enableFeaturePlugin('requests');
    }

    public function testRequestsUpdateService_SuccessApprovedSetsReviewer(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()->status(Request::STATUS_PENDING)->persist();
        $service = new RequestsUpdateService();

        $updated = $service->update(
            $this->makeUac($admin),
            $request->id,
            new RequestUpdateStatusDto(['status' => Request::STATUS_APPROVED])
        );

        $this->assertSame(Request::STATUS_APPROVED, $updated->status);
        $this->assertSame($admin->id, $updated->reviewed_by);
        $this->assertNull($updated->completed_at);
    }

    public function testRequestsUpdateService_SuccessDoesNotOverwriteReviewerAfterApproval(): void
    {
        $adminA = UserFactory::make()->admin()->persist();
        $adminB = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()
            ->status(Request::STATUS_APPROVED)
            ->reviewedBy($adminA->id)
            ->persist();
        $service = new RequestsUpdateService();

        $updated = $service->update(
            $this->makeUac($adminB),
            $request->id,
            new RequestUpdateStatusDto(['status' => Request::STATUS_IN_PROGRESS])
        );

        $this->assertSame(Request::STATUS_IN_PROGRESS, $updated->status);
        $this->assertSame($adminA->id, $updated->reviewed_by);
        $this->assertNull($updated->completed_at);
    }

    public function testRequestsUpdateService_SuccessCompleteSetsCompletedAt(): void
    {
        $adminA = UserFactory::make()->admin()->persist();
        $adminB = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()
            ->status(Request::STATUS_IN_PROGRESS)
            ->reviewedBy($adminA->id)
            ->persist();
        $service = new RequestsUpdateService();

        $updated = $service->update(
            $this->makeUac($adminB),
            $request->id,
            new RequestUpdateStatusDto(['status' => Request::STATUS_COMPLETED])
        );

        $this->assertSame(Request::STATUS_COMPLETED, $updated->status);
        $this->assertSame($adminA->id, $updated->reviewed_by);
        $this->assertNotNull($updated->completed_at);
    }

    public function testRequestsUpdateService_ErrorNonAdmin(): void
    {
        $user = UserFactory::make()->user()->persist();
        $request = RequestFactory::make()->status(Request::STATUS_PENDING)->persist();
        $service = new RequestsUpdateService();

        $this->expectException(ForbiddenException::class);
        $service->update(
            $this->makeUac($user),
            $request->id,
            new RequestUpdateStatusDto(['status' => Request::STATUS_APPROVED])
        );
    }

    public function testRequestsUpdateService_ErrorInvalidTransition(): void
    {
        $admin = UserFactory::make()->admin()->persist();
        $request = RequestFactory::make()->status(Request::STATUS_PENDING)->persist();
        $service = new RequestsUpdateService();

        $this->expectException(ForbiddenException::class);
        $service->update(
            $this->makeUac($admin),
            $request->id,
            new RequestUpdateStatusDto(['status' => Request::STATUS_COMPLETED])
        );
    }
}
