<?php
declare(strict_types=1);

/**
 * Passbolt ~ Open source password manager for teams
 * Copyright (c) Passbolt SA (https://www.passbolt.com)
 *
 * Licensed under GNU Affero General Public License version 3 of the or any later version.
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Passbolt SA (https://www.passbolt.com)
 * @license       https://opensource.org/licenses/AGPL-3.0 AGPL License
 * @link          https://www.passbolt.com Passbolt(tm)
 * @since         2.0.0
 */
namespace App\Controller\Users;

use App\Model\Entity\Role;
use App\Model\Table\UsersTable;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;

/**
 * UsersAddController Class
 */
class UsersAddController extends UsersRegisterController
{
    /**
     * @var \App\Model\Table\UsersTable
     */
    protected UsersTable $Users;

    /**
     * @inheritDoc
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->Users = $this->fetchTable('Users');
    }

    /**
     * User add action (admin only)
     *
     * @throws \App\Error\Exception\ValidationException if user data does not validate
     * @throws \Exception
     * @return void
     */
    public function addPost()
    {
        $this->assertJson();

        if ($this->User->role() !== Role::ADMIN) {
            throw new ForbiddenException(__('Only administrators can add new users.'));
        }
        $data = $this->request->getData();
        $this->assertWorkstationId($data);
        $data['profile']['workstation_id'] = trim($data['profile']['workstation_id']);
        $user = $this->Users->register($data, $this->User->getAccessControl());
        $user = $this->Users->findView($user->id, Role::ADMIN)->first();
        $msg = __('The user was successfully added. This user now need to complete the setup.');
        $this->success($msg, $user);
    }

    /**
     * Assert a workstation id is provided for admin-created users.
     *
     * @param array $data Request data.
     * @return void
     */
    private function assertWorkstationId(array $data): void
    {
        $workstationId = $data['profile']['workstation_id'] ?? null;
        if (!is_string($workstationId) || trim($workstationId) === '') {
            throw new BadRequestException(__('A Workstation ID is required.'));
        }
        if (mb_strlen(trim($workstationId)) > 255) {
            throw new BadRequestException(__('The Workstation ID length should be maximum 255 characters.'));
        }
    }
}
