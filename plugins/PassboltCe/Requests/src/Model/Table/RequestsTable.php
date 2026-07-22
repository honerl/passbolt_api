<?php
declare(strict_types=1);

namespace Passbolt\Requests\Model\Table;

use Cake\Database\Expression\QueryExpression;
use Cake\ORM\Query;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Passbolt\Requests\Model\Entity\Request;

/**
 * Requests Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Employees
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Reviewers
 * @method \Passbolt\Requests\Model\Entity\Request get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \Passbolt\Requests\Model\Entity\Request newEntity(array $data, array $options = [])
 * @method \Passbolt\Requests\Model\Entity\Request patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method \Passbolt\Requests\Model\Entity\Request|false save(\Cake\Datasource\EntityInterface $entity, \ArrayAccess|array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class RequestsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('requests');
        $this->setDisplayField('application');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Employees', [
            'className' => 'Users',
            'foreignKey' => 'employee_id',
        ]);
        $this->belongsTo('Reviewers', [
            'className' => 'Users',
            'foreignKey' => 'reviewed_by',
        ]);
        $this->belongsTo('Deleters', [
            'className' => 'Users',
            'foreignKey' => 'deleted_by',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->uuid('id', __('The request id should be a valid UUID.'))
            ->allowEmptyString('id', null, 'create');

        $validator
            ->uuid('employee_id', __('The employee id should be a valid UUID.'))
            ->requirePresence('employee_id', 'create', __('An employee id is required.'))
            ->notEmptyString('employee_id', __('The employee id should not be empty.'));

        $validator
            ->utf8Extended('machine_id', __('The machine id should be a valid UTF8 string.'))
            ->maxLength('machine_id', 255, __('The machine id length should be maximum 255 characters.'))
            ->allowEmptyString('machine_id');

        $validator
            ->utf8Extended('application', __('The application should be a valid UTF8 string.'))
            ->maxLength('application', 255, __('The application length should be maximum 255 characters.'))
            ->requirePresence('application', 'create', __('An application is required.'))
            ->notEmptyString('application', __('The application should not be empty.'));

        $validator
            ->utf8Extended('reason', __('The reason should be a valid UTF8 string.'))
            ->requirePresence('reason', 'create', __('A reason is required.'))
            ->notEmptyString('reason', __('The reason should not be empty.'));

        $validator
            ->ascii('status', __('The status should be a valid ASCII string.'))
            ->maxLength('status', 32, __('The status length should be maximum 32 characters.'))
            ->requirePresence('status', 'create', __('A status is required.'))
            ->notEmptyString('status', __('The status should not be empty.'))
            ->inList('status', Request::STATUSES, __(
                'The status must be one of the following: {0}.',
                implode(', ', Request::STATUSES)
            ));

        $validator
            ->uuid('reviewed_by', __('The reviewer id should be a valid UUID.'))
            ->allowEmptyString('reviewed_by');

        $validator
            ->dateTime('completed_at', ['ymd'], __('The completed date should be a valid date.'))
            ->allowEmptyDateTime('completed_at');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->addCreate($rules->existsIn('employee_id', 'Employees'), 'employee_exists', [
            'errorField' => 'employee_id',
            'message' => __('The employee does not exist.'),
        ]);
        $rules->add($rules->existsIn('reviewed_by', 'Reviewers'), 'reviewer_exists', [
            'allowNullableNulls' => true,
            'errorField' => 'reviewed_by',
            'message' => __('The reviewer does not exist.'),
        ]);
        $rules->addUpdate($rules->existsIn('deleted_by', 'Deleters'), 'deleter_exists', [
            'allowNullableNulls' => true,
        ]);

        return $rules;
    }

    public function findNotDeleted(Query $query): Query
    {
        return $query->where(function (QueryExpression $exp) {
            return $exp->isNull($this->aliasField('deleted'));
        });
    }
}
