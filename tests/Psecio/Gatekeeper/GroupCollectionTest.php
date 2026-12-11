<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;
use Psecio\Gatekeeper\GroupCollection;
use Psecio\Gatekeeper\GroupModel;

final class GroupCollectionTest extends Gatekeeper\Base
{
    /**
    * Test the location and conversion of child groups into instances
    */
    #[Test]
    public function testFindChildrenGroups(): void
    {
        $groupId = 1;
        $return = array(
            array('name' => 'group1', 'description' => 'Group #1'),
            array('name' => 'group2', 'description' => 'Group #2')
        );

        $ds = $this->buildStub($return, 'fetch');
        $groups = new GroupCollection($ds);

        $groups->findChildrenByGroupId($groupId);
        $this->assertCount(2, $groups->toArray());

        $groups = $groups->toArray();
        $this->assertTrue($groups[0] instanceof GroupModel);
    }
}
