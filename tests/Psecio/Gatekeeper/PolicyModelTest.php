<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper\PolicyModel;
use Psecio\Gatekeeper\Base;
use Psecio\Gatekeeper\DataSource\Stub;
use Psecio\Gatekeeper\Exception\InvalidExpressionException;

final class PolicyModelTest extends Base
{
    private PolicyModel $policy;

    public function setUp(): void
    {
        $ds = $this->buildStub(true, 'save');
        $this->policy = new PolicyModel($ds, ['id' => 1]);
    }

    public function tearDown(): void
    {
        unset($this->policy);
    }

    /**
    * Test that the evaluation passes for a single object
    *  with the type defined (array index)
    */
    #[Test]
    public function testPolicyEvaluateSingleObject(): void
    {
        $this->policy->load(['expression' => 'user.test == "foo"']);

        $user = (object)['test' => 'foo'];
        $data = ['user' => $user];

        $this->assertTrue($this->policy->evaluate($data));
    }

    /**
    * Test that the evaluation passes with multiple objects
    *  with types defined (array index)
    */
    #[Test]
    public function testPolicyEvaluateMultipleObject(): void
    {
        $this->policy->load([
            'expression' => 'user.test == "foo" and group.name == "test"'
        ]);

        $data = [
            'user' => (object)['test' => 'foo'],
            'group' => (object)['name' => 'test']
        ];
        $this->assertTrue($this->policy->evaluate($data));
    }

    /**
    * Test that the resolution of type by classname works
    *  in expression evaluation
    */
    #[Test]
    public function testPolicyEvaluateObjectByClassname(): void
    {
        $ds = $this->buildStub(true);
        $user = new UserModel($ds, ['username' => 'ccornutt']);

        $this->policy->load([
            'expression' => 'user.username == "ccornutt"'
        ]);
        $data = [$user];
        $this->assertTrue($this->policy->evaluate($data));
    }

    /**
    * Test that an testInvalidExpressionFailure is thrown when
    *  the expression fails
    *
    * @expectedException \Psecio\Gatekeeper\Exception\InvalidExpressionException
    */
    #[Test]
    public function testInvalidExpressionFailure(): void
    {
        $this->expectException(InvalidExpressionException::class);
        $this->policy->load([
            'expression' => 'user.username == "ccornutt"'
        ]);
        $data = [];
        $this->policy->evaluate($data);
    }

    /**
    * Test that an exception is thrown when no policy expression (by ID)
    *  is currently loaded
    *
    * @expectedException \Psecio\Gatekeeper\Exception\InvalidExpressionException
    */
    #[Test]
    public function testFailureWhenNoPolicyLoaded(): void
    {
        $ds = $this->buildStub(true);
        $policy = new PolicyModel($ds);

        $this->expectException(InvalidExpressionException::class);
        $this->policy->evaluate([]);
    }

    /**
    * Test the expression matching when a method is involved
    *  In this case, get a User's groups list and return just
    *  the names to see if a group exists/doesn't exist
    */
    #[Test]
    public function testPolicyEvaluateObjectWithFunction(): void
    {
        $ds = $this->buildStub(true);
        $groups = new GroupCollection($ds);
        $group = new GroupModel($ds, ['name' => 'group1']);
        $groups->add($group);

        $ds = $this->getStubBuilder(Stub::class)
        ->setConstructorArgs(array(array()))
        ->getStub();

        $user = new UserModel($ds, ['username' => 'ccornutt42']);

        // "group1" does exist
        //$this->policy->load(['expression' => '"group1" in user.groups.getName()']);
        //$this->assertTrue($this->policy->evaluate($user));

        // "group2" does not exist
        $this->policy->load(['expression' => '"group2" in user.groups.getName()']);
        $this->assertFalse($this->policy->evaluate($user));
    }
}
