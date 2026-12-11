<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

class UserPermissionCollectionTest extends Gatekeeper\Base
{
    /**
    * Test the location of permissions of a member by ID
    */
    #[Test]
    public function testFindPermissionsByUserId(): void
    {
        $userId = 1;
        $return = array(
            array('name' => 'perm1', 'description' => 'Permission #1'),
            array('name' => 'perm2', 'description' => 'Permission #2')
        );

        $ds = $this->buildStub($return, 'fetch');
        $permissions = new UserPermissionCollection($ds);

        $permissions->findByUserId($userId);
        $this->assertCount(2, $permissions);
    }

    /**
    * Test the creation of a user permission relation by permission ID
    */
    #[Test]
    public function testCreateUserPermissionById(): void
    {
        $return = array(
            array('id' => 1, 'name' => 'perm5')
        );

        $ds = $this->buildMock($return, 'fetch');
        $permissions = new UserPermissionCollection($ds);
        $model = new UserPermissionModel($ds);

        $data = array(1, 2, 3);
        $permissions->getDb()->expects($this->exactly(count($data)))
        ->method('save');
        $permissions->create($model, $data);
    }

    /**
    * Test the creation of a user permission relation by permission model instance
    */
    #[Test]
    public function testCreateUserPermissionByModel(): void
    {
        $return = array(
            array('id' => 1, 'name' => 'perm5'),
            array('id' => 2, 'name' => 'perm6')
        );

        $ds = $this->buildMock($return, 'fetch');
        $permissions = new UserPermissionCollection($ds);
        $model = new UserPermissionModel($ds);

        $data = array(
            new PermissionModel($ds, array('id' => 1)),
            new PermissionModel($ds, array('id' => 2)),
            new PermissionModel($ds, array('id' => 3))
        );
        $permissions->getDb()->expects($this->never())
        ->method('save');
        $permissions->create($model, $data);
    }
}
