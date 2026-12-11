<?php declare(strict_types=1);

namespace Psecio\Gatekeeper\Restrict;

use Psecio\Gatekeeper;
use Psecio\Gatekeeper\Exception\DataNotFoundException;

class IpTest extends Gatekeeper\Base
{
    /**
    * Test that an exception is thrown when the remote address cannot be found
    *
    * @expectedException \Psecio\Gatekeeper\Exception\DataNotFoundException
    */
    #[Test]
    public function testEvaluateNoAddress(): void
    {
        $ip = new Gatekeeper\Restrict\Ip(array());
        $this->expectException(Gatekeeper\Exception\DataNotFoundException::class);
        $ip->evaluate();
    }

    /**
    * Test that an "Allowed" valid match returns true
    */
    #[Test]
    public function testEvaluateAllowMatch(): void
    {
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
        $config = array(
            'ALLOW' => array('192.168.*')
        );

        $ip = new Gatekeeper\Restrict\Ip($config);
        $this->assertTrue($ip->evaluate());
    }

    /**
    * Test that a false is returned when a "deny" match is found
    */
    #[Test]
    public function testEvaluateDenyMatch(): void
    {
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
        $config = array(
            'DENY' => array('192.168.*')
        );

        $ip = new Gatekeeper\Restrict\Ip($config);
        $this->assertFalse($ip->evaluate());
    }

    /**
    * Test that a false is returned on an "allow" with no match
    */
    #[Test]
    public function testEvaluateAllowNoMatch(): void
    {
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
        $config = array(
            'ALLOW' => array('10.0.*')
        );

        $ip = new Gatekeeper\Restrict\Ip($config);
        $this->assertFalse($ip->evaluate());
    }
}
