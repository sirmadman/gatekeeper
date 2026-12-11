<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

final class PermissionCollectionTest extends Gatekeeper\Base
{
    /**
    * Test the location of permissions of a group by ID
    */
    #[Test]
    public function testFindPermissionsByGroupId(): void
    {
        $groupId = 1;
        $return = array(
            array('name' => 'perm1', 'description' => 'Permission #1'),
            array('name' => 'perm2', 'description' => 'Permission #2')
        );

        $ds = $this->buildStub($return, 'fetch');
        $permissions = new PermissionCollection($ds);

        $permissions->findByGroupId($groupId);
        $this->assertCount(2, $permissions);
    }

    /**
    * Test to ensure permissions are returned when searched by child id
    */
    #[Test]
    public function testFindChidlrenByPermissionId(): void
    {
        $permId = 1;
        $return = array(
            array('name' => 'perm1', 'description' => 'Permission #1'),
            array('name' => 'perm2', 'description' => 'Permission #2')
        );

        $ds = $this->buildStub($return, 'fetch');
        $permissions = new PermissionCollection($ds);

        $permissions->findChildrenByPermissionId($permId);
        $this->assertCount(2, $permissions);
    }
}
