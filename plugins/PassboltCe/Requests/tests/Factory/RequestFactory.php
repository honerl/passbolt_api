<?php
declare(strict_types=1);

namespace Passbolt\Requests\Test\Factory;

use App\Test\Factory\UserFactory;
use Cake\Chronos\Chronos;
use CakephpFixtureFactories\Factory\BaseFactory as CakephpBaseFactory;
use Faker\Generator;
use Passbolt\Requests\Model\Entity\Request;

/**
 * RequestFactory
 *
 * @method \Passbolt\Requests\Model\Entity\Request|\Passbolt\Requests\Model\Entity\Request[] persist()
 * @method \Passbolt\Requests\Model\Entity\Request getEntity()
 * @method \Passbolt\Requests\Model\Entity\Request[] getEntities()
 */
class RequestFactory extends CakephpBaseFactory
{
    protected function getRootTableRegistryName(): string
    {
        return 'Passbolt/Requests.Requests';
    }

    protected function setDefaultTemplate(): void
    {
        $this->setDefaultData(function (Generator $faker) {
            return [
                'machine_id' => $faker->bothify('machine-###'),
                'application' => $faker->word(),
                'reason' => $faker->sentence(),
                'status' => Request::STATUS_PENDING,
                'created' => Chronos::now(),
                'modified' => Chronos::now(),
                'completed_at' => null,
            ];
        });

        $this->with('Employees', UserFactory::make()->user());
    }

    public function employeeId(string $employeeId)
    {
        return $this->without('Employees')->setField('employee_id', $employeeId);
    }

    public function reviewedBy(?string $reviewedBy)
    {
        return $this->setField('reviewed_by', $reviewedBy);
    }

    public function status(string $status)
    {
        return $this->setField('status', $status);
    }

    public function completedAt(?Chronos $completedAt)
    {
        return $this->setField('completed_at', $completedAt);
    }

    public function deleted(Chronos $deleted)
    {
        return $this->setField('deleted', $deleted);
    }

    public function deletedBy(string $deletedBy)
    {
        return $this->setField('deleted_by', $deletedBy);
    }
}
