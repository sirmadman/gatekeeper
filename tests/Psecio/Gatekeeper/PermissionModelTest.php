<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

final class PermissionModelTest extends Gatekeeper\Base
{
    /**
    * Test the addition of a child by ID to a permission
    */
    #[Test]
    public function testAddChildByIdValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $perm = new PermissionModel($ds, array('id' => 1234));

        $this->assertTrue($perm->addChild(1));
    }

    /**
    * Test the addition of a child by model instance to a permission
    */
    #[Test]
    public function testAddChildByModelValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $perm1 = new PermissionModel($ds, array('id' => 1234));
        $perm2 = new PermissionModel($ds, array('id' => 4321));

        $this->assertTrue($perm1->addChild($perm2));
    }

    /**
    * Test the invalid addition of a permission by ID
    */
    #[Test]
    public function testAddChildByIdInvalid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $perm = new PermissionModel($ds);

        $this->assertFalse($perm->addChild(1));
    }

    /**
    * Test the valid addition of a child by ID
    */
    #[Test]
    public function testRemoveChildByIdValid(): void
    {
        $ds = $this->getMockBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array('find', 'delete'))
        ->getMock();

        $perm = new PermissionModel($ds, array('id' => 1234));

        $ds
        ->expects($this->once())
        ->method('find')
        ->willReturn($perm);
        $ds
        ->expects($this->once())
        ->method('delete')
        ->willReturn(true);

        $this->assertTrue($perm->removeChild(1));
    }

    /**
    * Test the valid removal of a child by model instance
    */
    #[Test]
    public function testRemoveChildByModelValid(): void
    {
        $ds = $this->getMockBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array('find', 'delete'))
        ->getMock();

        $perm1 = new PermissionModel($ds, array('id' => 1234));
        $perm2 = new PermissionModel($ds);

        $ds
        ->expects($this->once())
        ->method('find')
        ->willReturn($perm1);
        $ds
        ->expects($this->once())
        ->method('delete')
        ->willReturn(true);

        $this->assertTrue($perm1->removeChild($perm2));
    }

    /**
    * Test the invalid removal of a child by ID
    */
    #[Test]
    public function testRemoveChildByIdInvalid(): void
    {
        $ds = $this->getStubBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->getStub();

        $perm = new PermissionModel($ds);
        $this->assertFalse($perm->removeChild(1));
    }

    /**
    * Test that a permission is not expired
    */
    #[Test]
    public function testPermissionNotExpired(): void
    {
        $ds = $this->buildStub(true);
        $perm = new PermissionModel($ds, [
            'id' => 1234,
            'expire' => strtotime('+1 day')
        ]);

        $this->assertFalse($perm->isExpired());
    }

    /**
    * Test that a permission is marked as expired
    */
    #[Test]
    public function testPermissionIsExpired(): void
    {
        $ds = $this->buildStub(true);
        $perm = new PermissionModel($ds, [
            'id' => 1234,
            'expire' => strtotime('-1 day')
        ]);

        $this->assertTrue($perm->isExpired());
    }
}
