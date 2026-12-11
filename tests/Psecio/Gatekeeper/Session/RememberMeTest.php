<?php declare(strict_types=1);

namespace Psecio\Gatekeeper\Session;

use Psecio\Gatekeeper\Base;
use Psecio\Gatekeeper\UserModel;
use Psecio\Gatekeeper\AuthTokenModel;
use Psecio\Gatekeeper\Session\RememberMe;
use PHPUnit\Framework\MockObject;

class RememberMeTest extends Base
{
    private function buildRememberMe(MockObject\Stub $ds, array $methods = []): RememberMe
    {
        $data = array('interval' => '+1 day');
        $rm = $this->getMockBuilder(RememberMe::class)
        ->setConstructorArgs(array($ds, $data))
        ->onlyMethods($methods)
        ->getMock();

        return $rm;
    }

    /**
    * Test the initialization of a full object with optional user
    */
    #[Test]
    public function testInitFullObject(): void
    {
        $return = true;
        $ds = $this->buildStub($return);
        $data = array('interval' => 86400);
        $user = new UserModel($ds, array(
            'id' => 1234
        ));

        $remember = new RememberMe($ds, $data, $user);
        $this->assertEquals($remember->getData(), $data);
        $this->assertEquals($remember->getUser(), $user);
        $this->assertEquals($remember->getExpireInterval(), $data['interval']);
    }

    /**
    * Test the valid setup of the "remember me" handling for the
    *  given user (does not set cookies)
    */
    #[Test]
    public function testSetupUserRememberValid(): void
    {
        $ds = $this->buildStub(true);
        $data = array('interval' => '+1 day');
        $user = new UserModel($ds, array('id' => 1234));
        $token = new AuthTokenModel($ds);

        $rm = $this->getMockBuilder(RememberMe::class)
        ->setConstructorArgs(array($ds, $data))
        ->onlyMethods(array('saveToken', 'getUserToken', 'setCookies'))
        ->getMock();

        $rm
        ->expects($this->once())
        ->method('saveToken')
        ->willReturn($token);
        $rm
        ->expects($this->once())
        ->method('getUserToken')
        ->willReturn($token);
        $rm
        ->expects($this->once())
        ->method('setCookies')
        ->willReturn(true);

        $this->assertTrue($rm->setup($user));
    }

    /**
    * Test the setup of "remember me" for a user where the auth
    *  token has expired
    */
    #[Test]
    public function testSetupUserRememberExpired(): void
    {
        $ds = $this->buildStub(true);
        $rm = $this->buildRememberMe(
            $ds,
            array(
                'saveToken',
                'getUserToken',
                'setCookies',
                'deleteToken'
            )
        );
        $token = new AuthTokenModel($ds, array(
            'expires' => '-1 day'
        ));
        $user = new UserModel($ds, array('id' => 1234));

        $rm
        ->expects($this->never())
        ->method('saveToken')
        ->willReturn($token);
        $rm
        ->expects($this->once())
        ->method('getUserToken')
        ->willReturn($token);
        $rm
        ->expects($this->never())
        ->method('setCookies')
        ->willReturn(true);
        $rm
        ->expects($this->once())
        ->method('deleteToken')
        ->willReturn(true);

        $this->assertFalse($rm->setup($user));
    }

    /**
    * Test when there's a save error on creating the new remember me auth token
    */
    #[Test]
    public function testSetupUserRememberNoSave(): void
    {
        $ds = $this->buildStub(true);
        $rm = $this->buildRememberMe($ds, array('saveToken', 'getUserToken'));
        $user = new UserModel($ds, array('id' => 1234));
        $token = new AuthTokenModel(
            $ds,
            array('expires' => '+1 day')
        );

        $rm
        ->expects($this->once())
        ->method('saveToken')
        ->willReturn(false);
        $rm
        ->expects($this->once())
        ->method('getUserToken')
        ->willReturn($token);

        $this->assertFalse($rm->setup($user));
    }

    /**
    * Test the setup of "remember me" for a user logging out
    */
    #[Test]
    public function testSetupUserRememberLogout(): void
    {
        $ds = $this->buildStub(true);
        $rm = $this->buildRememberMe(
            $ds,
            array('saveToken', 'getUserToken', 'setCookies', 'destroyToken')
        );
        $token = new AuthTokenModel($ds, array('expires' => '-1 day'));
        $user = new UserModel($ds, array('id' => 1234));

        $rm
        ->expects($this->never())
        ->method('saveToken')
        ->willReturn($token);
        $rm
        ->expects($this->once())
        ->method('getUserToken')
        ->willReturn($token);
        $rm
        ->expects($this->never())
        ->method('setCookies')
        ->willReturn(true);
        $rm
        ->expects($this->never())
        ->method('destroyToken')
        ->willReturn(true);

        $this->assertFalse($rm->setup($user));
    }

    /**
    * Find a token instance using the token string value
    */
    #[Test]
    public function testGetTokenByTokenValue(): void
    {
        $tokenString = md5('test1234');
        $token = new AuthTokenModel($this->buildStub(true), array('expires' => '+1 day'));
        $ds = $this->buildStub($token);
        $rm = $this->buildRememberMe($ds, ['getByToken']);
        $rm
        ->expects($this->once())
        ->method('getByToken')
        ->willReturn($token);

        $result = $rm->getByToken($tokenString);
        $this->assertEquals($result, $token);
    }

    /**
    * Find a token instance using the token string value
    */
    #[Test]
    public function testGetTokenByTokenId(): void
    {
        $tokenId = 1234;
        $token = new AuthTokenModel($this->buildStub(true), array('expires' => '+1 day'));
        $ds = $this->buildStub($token);
        $rm = $this->buildRememberMe($ds, ['getById']);
        $rm
        ->expects($this->once())
        ->method('getById')
        ->willReturn($token);

        $result = $rm->getById($tokenId);
        $this->assertEquals($result, $token);
    }

    /**
    * Test locating a token by the given user object
    */
    #[Test]
    public function testGetTokenByUser(): void
    {
        $user = new UserModel($this->buildStub(true), array('id' => 1234));
        $token = new AuthTokenModel($this->buildStub(true), array('expires' => '+1 day', 'userId' => $user->id));

        $ds = $this->buildStub($token);
        $rm = $this->buildRememberMe($ds, ['getUserToken']);
        $rm
        ->expects($this->once())
        ->method('getUserToken')
        ->willReturn($token);

        $result = $rm->getUserToken($user);
        $this->assertEquals($result, $token);
    }

    /**
    * Test the saving of a token value, that it returns a token instance
    *  on success
    */
    #[Test]
    public function testSaveTokenValue(): void
    {
        $tokenString = '1234';
        $user = new UserModel($this->buildStub(true), array('id' => 1234));
        $token = new AuthTokenModel($this->buildStub(true), array(
            'expires' => date('Y-m-d H:i:s', time() + 86400),
            'token' => $tokenString,
            'userId' => $user->id
        ));

        $ds = $this->buildStub(true, 'save');
        $rm = $this->buildRememberMe($ds, array('saveToken'));
        $rm
        ->expects($this->once())
        ->method('saveToken')
        ->willReturn($token);

        $result = $rm->saveToken($tokenString, $user);
        $this->assertEquals($result, $token);
    }
}
