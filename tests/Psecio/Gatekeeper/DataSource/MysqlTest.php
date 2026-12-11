<?php declare(strict_types=1);

namespace Psecio\Gatekeeper\DataSource;

use Psecio\Gatekeeper;
use Psecio\Gatekeeper\DataSource\Mysql;

class MysqlTest extends Gatekeeper\Base
{
    #[Test]
    public function testCreatePdoOnConstruct(): void
    {
        $config = array(
            'username' => 'foo',
            'password' => 'bar',
            'name' => 'dbname',
            'host' => '127.0.0.1'
        );
        $pdo = $this->getStubBuilder(Gatekeeper\MockPdo::class)
        ->getStub();

        $mysql = $this->getStubBuilder(Gatekeeper\DataSource\Mysql::class)
        ->setConstructorArgs(array($config, $pdo))
        ->onlyMethods(array('buildPdo'))
        ->getStub();

        $this->assertEquals($mysql->getDb(), $pdo);
    }

    /**
    * Test the getter/setter of the DB instance
    *     (just uses a basic object)
    */
    #[Test]
    public function testGetSetDatabaseInstance(): void
    {
        $mysql = $this->getStubBuilder(Gatekeeper\DataSource\Mysql::class)
        ->disableOriginalConstructor()
        ->onlyMethods(array('buildPdo'))
        ->getStub();

        $db = (object)array('test' => 'foo');
        $mysql->setDb($db);

        $this->assertEquals($mysql->getDb(), $db);
    }

    /**
    * Test getting the table name for the model instance
    */
    #[Test]
    public function testGetTableName(): void
    {
        $config = array();
        $pdo = $this->getStubBuilder(Gatekeeper\MockPdo::class)
        ->getStub();

        $ds = $this->getStubBuilder(Gatekeeper\DataSource\Mysql::class)
        ->setConstructorArgs(array($config, $pdo))
        ->onlyMethods(array('buildPdo'))
        ->getStub();

        $mysql = $this->createMock(Gatekeeper\MockModel::class);
        $mysql
        ->expects($this->once())
        ->method('getTableName')
        ->willReturn("test");

        $this->assertEquals('test', $mysql->getTableName());
    }
}
