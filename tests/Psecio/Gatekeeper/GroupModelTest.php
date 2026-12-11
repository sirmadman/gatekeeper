<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

final class GroupModelTest extends Gatekeeper\Base
{
    /**
    * Test the addition of a user by ID to a group
    */
    #[Test]
    public function testAddUserByIdValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $group = new GroupModel($ds, array('id' => 1234));

        $this->assertTrue($group->addUser(1));
    }

    /**
    * Test the addiiton of a user by model to a group
    */
    #[Test]
    public function testAddUserByModelValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $group = new GroupModel($ds, array('id' => 1234));
        $user = new UserModel($ds, array('id' => 1234));

        $this->assertTrue($group->addUser($user));
    }

    /**
    * Test that a return of false is given when the group is invalid
    *     (missing an ID)
    */
    #[Test]
    public function testAddUserInvalidGroup(): void
    {
        $ds = $this->buildStub(true, 'save');
        $group = new GroupModel($ds);

        $this->assertFalse($group->addUser(1));
    }

    /**
    * Test adding a permission by ID
    */
    #[Test]
    public function testAddPermissionByIdValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $group = new GroupModel($ds, array('id' => 1234));

        $this->assertTrue($group->addPermission(1));
    }

    /**
    * Test adding a permission by a model instance
    */
    #[Test]
    public function testAddPermissionByModelValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $group = new GroupModel($ds, array('id' => 1234));
        $perm = new PermissionModel($ds, array('id' => 1234));

        $this->assertTrue($group->addPermission($perm));
    }

    /**
    * Test adding a permission by ID on an invalid group
    */
    #[Test]
    public function testAddPermissionByIdInvalid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $group = new GroupModel($ds);

        $this->assertFalse($group->addPermission(1));
    }

    /**
    * Test that a user is in a group
    */
    #[Test]
    public function testUserInGroup(): void
    {
        $data = array(
            array('name' => 'group1', 'id' => 1234)
        );
        $ds = $this->getMockBuilder('\Psecio\Gatekeeper\DataSource\Mysql')
        ->disableOriginalConstructor()
        ->onlyMethods(array('fetch'))
        ->getMock();

        $ds
        ->expects($this->once())
        ->method('fetch')
        ->willReturn($data);

        $group = new GroupModel($ds);

        $this->assertTrue($group->inGroup(1));
    }

    /**
    * Test adding a child by group model instance
    */
    #[Test]
    public function testAddChild(): void
    {
        $ds = $this->getMockBuilder('\Psecio\Gatekeeper\DataSource\Mysql')
        ->disableOriginalConstructor()
        ->onlyMethods(array('save'))
        ->getMock();

        $ds
        ->expects($this->once())
        ->method('save')
        ->willReturn(true);

        $group1 = new GroupModel($ds, array('id' => 1234));
        $group2 = new GroupModel($ds);

        $this->assertTrue($group1->addChild($group2));
    }

    /**
    * Test that false is returned when you try to add a child to a
    *     group not yet loaded
    */
    #[Test]
    public function testAddChildNoId(): void
    {
        $ds = $this->getStubBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->getStub();

        $group1 = new GroupModel($ds);
        $group2 = new GroupModel($ds);

        $this->assertFalse($group1->addChild($group2));
    }

    /**
    * Remove a valid child of the group by ID
    */
    #[Test]
    public function testRemoveChildByIdValid(): void
    {
        $ds = $this->getMockBuilder(Gatekeeper\DataSource\Stub::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array('find', 'delete'))
        ->getMock();

        $group = new GroupModel($ds, array('id' => 1234));
        $ds
        ->expects($this->once())
        ->method('find')
        ->willReturn($group);
        $ds
        ->method('delete')
        ->willReturn(true);

        $this->assertTrue($group->removeChild(1));
    }

    /**
    * Remove a valid child of the group by model instance
    */
    #[Test]
    public function testRemoveChildByModelValid(): void
    {
        $ds = $this->getMockBuilder(Gatekeeper\DataSource\Stub::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array('find', 'delete'))
        ->getMock();

        $group1 = new GroupModel($ds, array('id' => 1234));
        $group2 = new GroupModel($ds, array('id' => 4321));

        $ds
        ->expects($this->once())
        ->method('find')
        ->willReturn($group1);
        $ds
        ->expects($this->once())
        ->method('delete')
        ->willReturn(true);

        $this->assertTrue($group1->removeChild($group2));
    }

    /**
    * Test the false return of tyring to remove a child when no ID
    *     is set on the parent group
    */
    #[Test]
    public function testRemoveChildNoId(): void
    {
        $ds = $this->getStubBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->getStub();

        $group = new GroupModel($ds);
        $this->assertFalse($group->removeChild(1));
    }

    /**
    * Test that a group is not expired
    */
    #[Test]
    public function testGroupNotExpired(): void
    {
        $ds = $this->buildStub(true);
        $group = new GroupModel($ds, [
            'id' => 1234,
            'expire' => strtotime('+1 day')
        ]);

        $this->assertFalse($group->isExpired());
    }

    /**
    * Test that a group is marked as expired
    */
    #[Test]
    public function testGroupIsExpired(): void
    {
        $ds = $this->buildStub(true);
        $group = new GroupModel($ds, [
            'id' => 1234,
            'expire' => strtotime('-1 day')
        ]);

        $this->assertTrue($group->isExpired());
    }
}
