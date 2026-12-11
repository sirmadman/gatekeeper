<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;
use InvalidArgumentException;

final class GatekeeperTest extends Gatekeeper\Base
{
    public function setUp(): void
    {
        // $config = array('test' => 1);
        // Gatekeeper::init(null, $config);
    }
    public function tearDown(): void
    {
    }

    /**
    * Test the getter/setter for datasources
    */
    #[Test]
    public function testGetSetDatasource(): void
    {
        $ds = $this->getStubBuilder(Gatekeeper\DataSource\Stub::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array('find', 'delete'))
        ->getStub();

        Gatekeeper\Gatekeeper::setDatasource($ds);
        $this->assertEquals(Gatekeeper\Gatekeeper::getDatasource(), $ds);
    }

    /**
    * Test the enable/disable of throttling
    */
    #[Test]
    public function testEnableDisableThrottle(): void
    {
        Gatekeeper\Gatekeeper::disableThrottle();
        $this->assertFalse(Gatekeeper\Gatekeeper::throttleStatus());

        Gatekeeper\Gatekeeper::enableThrottle();
        $this->assertTrue(Gatekeeper\Gatekeeper::throttleStatus());
    }

    /**
    * Test getting the user's throttle information (model instance)
    */
    #[Test]
    // public function testGetUserThrottle(): void
    // {
    //     $userId = 42;

    //     // This is our model that will be returned
    //     $ds = $this->buildMock(null);
    //     $throttle1 = new ThrottleModel($ds, array('userId' => $userId));

    //     $ds = $this->buildMock($throttle1, 'find');
    //     $throttle = new ThrottleModel($ds);

    //     $gk = $this->getMockBuilder('\Psecio\Gatekeeper\Gatekeeper')
    //         ->onlyMethods(array('findThrottleByUserId'))
    //         ->getMock();

    //     $config = array('name' => 'test');
    //     $gk::init(null, $config, $ds);

    //     $gk->method('findThrottleByUserId')
    //         ->willReturn($throttle);

    //     $result = $gk::getUserThrottle($userId);
    //     $this->assertEquals(42, $result->userId);
    // }

    /**
    * Test that a restriction is correctly made
    */
    #[Test]
    public function testCreateRestriction(): void
    {
        Gatekeeper\Gatekeeper::restrict('ip', array());
        $restrict = Gatekeeper\Gatekeeper::getRestrictions();
        $this->assertCount(1, $restrict);
        $this->assertTrue($restrict[0] instanceof Gatekeeper\Restrict\Ip);
    }

    /**
    * Test the creation of an invalid (not found) restriction
    *
    * @expectedException \InvalidArgumentException
    */
    #[Test]
    public function testCreateInvalidRestriction(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Gatekeeper\Gatekeeper::restrict('foobar', array());
    }

    /**
    * Test the hash equality checking
    */
    #[Test]
    public function testHashEqualsValid(): void
    {
        $hash = hash('sha256', strval(mt_rand()));
        $this->assertTrue(hash_equals($hash, $hash));
    }

    /**
    * Test that false is returned when the hashes are different lengths
    */
    #[Test]
    public function testHashEqualsDifferentLength(): void
    {
        $hash = hash('sha256', strval(mt_rand()));
        $this->assertFalse(hash_equals($hash, md5(strval(mt_rand()))));
    }
}
