<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;
use Psecio\Gatekeeper\UserGroupCollection;

final class UserGroupCollectionTest extends Gatekeeper\Base
{
    private function buildMysqlDataSourceMock(array $methods = ['save', 'fetch']): Gatekeeper\DataSource\Mysql
    {
        $ds = $this->getMockBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->onlyMethods($methods)
        ->getMock();

        return $ds;
    }

    /**
    * Test the location of groups a member is a part of
    */
    #[Test]
    public function testFindGroupsByUserId(): void
    {
        $userId = 1;
        $return = array(
            array('name' => 'group1', 'description' => 'Group #1'),
            array('name' => 'group2', 'description' => 'Group #2')
        );

        $ds = $this->buildStub($return, 'fetch');
        $groups = new UserGroupCollection($ds);

        $groups->findByUserId($userId);
        $this->assertCount(2, $groups);
    }

    /**
    * Test the creation of new collection items based on data given
    */
    #[Test]
    public function testCreateRecordsFromModelDataById(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(true);

        $userModel = new UserModel($ds, array('id' => 1));
        $data = array(array('id' => 1, 'name' => 'Group #1'));
        $ds
        ->expects($this->exactly(3))
        ->method('fetch')
        ->willReturn($data);

        $groupIdList = array(1, 2, 3);

        $groups = new UserGroupCollection($ds);
        $groups->create($userModel, $groupIdList);

        $this->assertEquals(
            count($groups->toArray()),
            count($groupIdList)
        );
    }

    /**
    * Test the creation of new collection items based on data given
    */
    #[Test]
    public function testCreateRecordsFromModelDataByName(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(true);

        $userModel = new UserModel($ds, array('id' => 1));
        $data = array(array('id' => 1, 'name' => 'Group #1'));
        $ds
        ->expects($this->exactly(3))
        ->method('fetch')
        ->willReturn($data);

        $groupNameList = array('group1', 'group2', 'group3');

        $groups = new UserGroupCollection($ds);
        $groups->create($userModel, $groupNameList);

        $this->assertEquals(
            count($groups->toArray()),
            count($groupNameList)
        );
    }
}
