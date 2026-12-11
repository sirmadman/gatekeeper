<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;
use Psecio\Gatekeeper\UserModel;
use InvalidArgumentException;

final class UserModelTest extends Gatekeeper\Base
{
    private array $permissions = [1, 2, 3];
    private array $groups = [1, 2, 3];


    private function buildPermissionGroupUserStub(): UserModel
    {
        $user = $this->getStubBuilder(UserModel::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array('grantPermissions', 'grantGroups'))
        ->getStub();

        return $user;
    }

    private function buildMysqlDataSourceMock(string $method = 'save'): Gatekeeper\DataSource\Mysql
    {
        $ds = $this->getMockBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array($method))
        ->getMock();

        return $ds;
    }

    /**
    * Test that a 0 is returned when no throttle record is found (null)
    */
    #[Test]
    public function testFindThrottleAttemptsNoLogin(): void
    {
        $return = (object)array('attempts' => null);

        $ds = $this->buildStub($return);
        $user = new UserModel($ds);

        $result = $user->findAttemptsByUser(1);
        $this->assertEquals(0, $result);
    }

    /**
    * Check to be sure the blocked logic works correctly
    */
    #[Test]
    public function testUserIsBlocked(): void
    {
        $return = (object)array('status' => ThrottleModel::STATUS_BLOCKED);

        $ds = $this->buildStub($return);
        $user = new UserModel($ds);

        $this->assertTrue($user->isBanned());
    }

    /**
    * Test that the user does have the permission
    */
    #[Test]
    public function testUserHasPermission(): void
    {
        $return = (object)array('id' => 1234, 'name' => 'perm1');

        $ds = $this->buildStub($return);
        $user = new UserModel($ds);

        $this->assertTrue($user->hasPermission(1234));
    }

    #[Test]
    public function testUserInGroup(): void
    {
        $return = (object)array('id' => 1234, 'name' => 'group1', 'groupId' => 1234);

        $ds = $this->buildStub($return);
        $user = new UserModel($ds);

        $this->assertTrue($user->inGroup(1234));
    }

    /**
    * Test that false is returned if the group found is invalid (no ID)
    */
    #[Test]
    public function testUserInGroupInvalid(): void
    {
        $return = (object)array('id' => null, 'name' => 'group1', 'groupId' => 1234);

        $ds = $this->buildStub($return);
        $user = new UserModel($ds);

        $this->assertFalse($user->inGroup(1234));
    }

    /**
    * Test the clearing of the password reset handling
    */
    #[Test]
    public function testClearPasswordResetCode(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds, array('id' => 1234));

        $user->resetCode = hash('sha256', strval(mt_rand()));
        $user->resetCodeTimeout = date('m.d.Y H:i:s');

        $user->clearPasswordResetCode();
        $this->assertTrue(
            $user->resetCode === null && $user->resetCodeTimeout === null
        );
    }

    /**
    * Test that when the user isn't valid (no ID), false is returned
    */
    #[Test]
    public function testClearPasswordResetCodeBadUser(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);

        $this->assertFalse($user->clearPasswordResetCode());
    }

    /**
    * Test the hash checking on password resets for a valid situation
    */
    #[Test]
    public function testCheckPasswordResetCodeValid(): void
    {
        $code = hash('sha256', strval(mt_rand()));
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds, array('id' => 1234));
        $user->resetCode = $code;
        $user->resetCodeTimeout = date('Y/m/d H:i:s', strtotime('+1 day'));

        $this->assertTrue($user->checkResetPasswordCode($code));
        $this->assertTrue(
            $user->resetCode === null && $user->resetCodeTimeout === null
        );
    }

    /**
    * If an invalid user is defined (no ID), false is returned
    */
    #[Test]
    public function testCheckPasswordResetCodeBadUser(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);

        $this->assertFalse($user->checkResetPasswordCode('hash'));
    }

    /**
    * Test that an exception is thrown when the reset code is not present
    *
    * @expectedException \Psecio\Gatekeeper\Exception\PasswordResetInvalid
    */
    #[Test]
    public function testCheckPasswordResetInvalidCode(): void
    {
        $code = hash('sha256', strval(mt_rand()));
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds, array('id' => 1234));

        $this->expectException(Gatekeeper\Exception\PasswordResetInvalid::class);
        $user->checkResetPasswordCode('code');
    }

    /**
    * Test that an exception is thrown when the reset code has timed out
    *
    * @expectedException \Psecio\Gatekeeper\Exception\PasswordResetTimeout
    */
    #[Test]
    public function testCheckPasswordResetCodeTimeout(): void
    {
        $code = hash('sha256', strval(mt_rand()));
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds, array('id' => 1234));
        $user->resetCode = $code;
        $user->resetCodeTimeout = date('Y/m/d H:i:s', strtotime('-1 day'));

        $this->expectException(Gatekeeper\Exception\PasswordResetTimeout::class);
        $user->checkResetPasswordCode($code);
    }

    /**
    * Test the password code generation
    */
    #[Test]
    public function testPasswordResetCodeGeneration(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds, array('id' => 1234));

        // Defaults to 80, use a custom 100 too
        $this->assertEquals(strlen($user->getResetPasswordCode()), 80);
        $this->assertEquals(strlen($user->getResetPasswordCode(100)), 100);
    }

    /**
    * Test that an invalid user (no ID) returns false on code generation
    *  (the user is required as it saves the code when it generates it)
    */
    #[Test]
    public function testPasswordResetCodeGenerationBadUser(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);

        // Defaults to 80, use a custom 100 too
        $this->assertFalse($user->getResetPasswordCode());
    }

    /**
    * Test that a user is successfully deactivated (status change)
    */
    #[Test]
    public function testDeactivateUserValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds, array('id' => 1234));

        $user->deactivate();
        $this->assertEquals($user->status, $user::STATUS_INACTIVE);
    }

    /**
    * Test that false is returned when the user is invalid (no ID)
    */
    #[Test]
    public function testDeactivateUserInvalid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);

        $this->assertFalse($user->deactivate());
    }

    /**
    * Test that a user is successfully activated (status change)
    */
    #[Test]
    public function testActivateUserValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds, array('id' => 1234));

        $user->activate();
        $this->assertEquals($user->status, $user::STATUS_ACTIVE);
    }

    /**
    * Test that false is returned when the user is invalid (no ID)
    */
    #[Test]
    public function testActivateUserInvalid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);

        $this->assertFalse($user->activate());
    }

    /**
    * Test that a group can be added by using a Group ID
    */
    #[Test]
    public function testAddGroupByIdValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);

        $this->assertTrue($user->addGroup(1));
    }

    /**
    * Test that a group can be added by using a Group model
    */
    #[Test]
    public function testAddGroupByModelValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);

        $group = new GroupModel($ds, array('id' => 1234));
        $this->assertTrue($user->addGroup($group));
    }

    /**
    * Test that a permission can be added by ID
    */
    #[Test]
    public function testAddPermissionByIdValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);
        $this->assertTrue($user->addPermission(1));
    }

    /**
    * Test that a permission can be added by Permission model instance
    */
    #[Test]
    public function testAddPermissionByModelValid(): void
    {
        $ds = $this->buildStub(true, 'save');
        $user = new UserModel($ds);
        $perm = new PermissionModel($ds, array('id' => 1234));

        $this->assertTrue($user->addPermission($perm));
    }

    /**
    * Test the location of a record by username, mocked fetch
    */
    #[Test]
    public function testFindByUsername(): void
    {
        $username = 'ccornutt';
        $data = array(
            array('username' => $username)
        );
        $ds = $this->buildMysqlDataSourceMock('fetch');
        $ds
        ->expects($this->once())
        ->method('fetch')
        ->willReturn($data);

        $user = new UserModel($ds);
        $user->findByUsername($username);

        $this->assertEquals($user->username, $username);
    }

    /**
    * Test that a password needs a rehash
    *     In this case, it's a plain-text password that needs hashing
    */
    #[Test]
    public function testPasswordNeedsRehash(): void
    {
        $password = 'test1234';
        $ds = $this->buildStub(true);
        $user = new UserModel($ds);

        $postPassword = $user->prePassword($password);
        $this->assertNotEquals($password, $postPassword);
    }

    /**
    * Test that a true is returned when you add valid permissions by ID
    */
    #[Test]
    public function testGrantPermissionsByIdValid(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(true);

        $perms = array(1, 2, 3);
        $user = new UserModel($ds);
        $this->assertTrue($user->grantPermissions($perms));
    }

    /**
    * Try to add a set of permissions with a failed return (false)
    */
    #[Test]
    public function testGrantPermissionsByIdInalid(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(false);

        $user = new UserModel($ds);
        $this->assertFalse($user->grantPermissions(array(1, 2, 3)));
    }

    /**
    * Test that it understsands how to grant permissions by model instances too
    */
    #[Test]
    public function testGrantPermissionsByModelValid(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(true);

        $perms = array(
            new PermissionModel($ds, array('id' => 1)),
            new PermissionModel($ds, array('id' => 2)),
            new PermissionModel($ds, array('id' => 3))
        );
        $user = new UserModel($ds);
        $this->assertTrue($user->grantPermissions($perms));
    }

    /**
    * Test the addition of group accesss by ID
    */
    #[Test]
    public function testGrantGroupsByIdValid(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(true);

        $groups = array(1, 2, 3);
        $user = new UserModel($ds);
        $this->assertTrue($user->grantGroups($groups));
    }

    /**
    * Test the addition of group accesss by ID with failure
    */
    #[Test]
    public function testGrantGroupsByIdInvalid(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(false);

        $user = new UserModel($ds);
        $this->assertFalse($user->grantGroups(array(1, 2, 3)));
    }

    /**
    * Test the addition of group accesss by Group model
    */
    #[Test]
    public function testGrantGroupsByModelValid(): void
    {
        $ds = $this->buildMysqlDataSourceMock();
        $ds
        ->expects($this->exactly(3))
        ->method('save')
        ->willReturn(true);

        $groups = array(
            new GroupModel($ds, array('id' => 1)),
            new GroupModel($ds, array('id' => 2)),
            new GroupModel($ds, array('id' => 3))
        );
        $user = new UserModel($ds);
        $this->assertTrue($user->grantGroups($groups));
    }

    /**
    * Test using the generic "grant" method to grant both permissions and groups
    */
    #[Test]
    public function testGrantGroupsAndPermissionsAllValid(): void
    {
        $user = $this->buildPermissionGroupUserStub();
        $user->method('grantPermissions')->willReturn(true);
        $user->method('grantGroups')->willReturn(true);

        $result = $user->grant(array(
            'permissions' => $this->permissions,
            'groups' => $this->groups
        ));
        $this->assertTrue($result);
    }

    /**
    * Test the addition of groups, but with a failure in adding
    */
    #[Test]
    public function testGrantGroupsInvalid(): void
    {
        $user = $this->buildPermissionGroupUserStub();
        $user->method('grantPermissions')->willReturn(true);
        $user->method('grantGroups')->willReturn(false);

        $result = $user->grant(array(
            'permissions' => $this->permissions,
            'groups' => $this->groups
        ));
        $this->assertFalse($result);
    }

    /**
    * Test the addition of permissions, but with a failure in adding
    */
    #[Test]
    public function testGrantPermissionsInvalid(): void
    {
        $user = $this->buildPermissionGroupUserStub();
        $user->method('grantPermissions')->willReturn(false);
        $user->method('grantGroups')->willReturn(true);

        $result = $user->grant(array(
            'permissions' => $this->permissions,
            'groups' => $this->groups
        ));
        $this->assertFalse($result);
    }

    /**
    * Test the addition of a security question (valid)
    */
    #[Test]
    public function testAddSecurityQuestionValid(): void
    {
        $ds = $this->buildStub(true, 'save');

        $user = new UserModel($ds);
        $result = $user->addSecurityQuestion(array(
            'question' => 'Question 1',
            'answer' => 'Answer 1'
        ));
        $this->assertTrue($result);
    }

    /**
    * Testing the addition of the security question with
    *     no data being provided
    *
    * @expectedException \InvalidArgumentException
    */
    public function testAddSecurityQuestionNoData(): void
    {
        $ds = $this->buildStub(true, 'save');

        $user = new UserModel($ds);
        $this->expectException(InvalidArgumentException::class);
        $result = $user->addSecurityQuestion(array());
    }

    /**
    * Test that an exception is thrown when the password is the
    *     same as the security question
    *
    * @expectedException \InvalidArgumentException
    */
    #[Test]
    public function testAddSecurityQuestionSameAsPassword(): void
    {
        $ds = $this->buildStub(true, 'save');

        $passwordHash = password_hash('mypass', PASSWORD_DEFAULT);
        $user = new UserModel($ds, array('password' => $passwordHash));
        $this->expectException(InvalidArgumentException::class);
        $result = $user->addSecurityQuestion(array(
            'question' => 'Question #1',
            'answer' => 'mypass'
        ));
    }

    /**
    * Test finding a user by ID
    */
    #[Test]
    public function testFindUserById(): void
    {
        $userId = 1234;

        $ds = $this->buildStub(true);
        $user = new UserModel($ds, ['id' => $userId, 'username' => 'testuser1']);

        $ds = $this->buildStub($user, 'find');
        $user = new UserModel($ds);

        $result = $user->findByUserId($userId);
        $this->assertTrue($result->id === $userId);
        $this->assertTrue($result->username === 'testuser1');
    }
}
