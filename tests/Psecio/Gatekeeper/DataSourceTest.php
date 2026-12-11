<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

final class DataSourceTest extends Gatekeeper\Base
{
    /**
    * Test the getter/setter for the data source configuration
    */
    #[Test]
    public function testGetSetConfigFunction(): void
    {
        $config = array('test' => 'foo');
        $mockDataSource = $this->getMockBuilder(DataSource::class)
        ->setConstructorArgs(['config' => $config])
        ->getMock();
        $mockDataSource
        ->expects($this->once())
        ->method('getConfig')
        ->willReturn($config);
        $this->assertSame($config, $mockDataSource->getConfig());
    }

    /**
    * Test the setting for the data source configuration in constructor
    */
    #[Test]
    public function testGetSetConfigConstruct(): void
    {
        $config = array('test' => 'foo');
        $mockDataSource = $this->getMockBuilder(DataSource::class)
        ->setConstructorArgs([$config])
        ->getMock();
        $mockDataSource
        ->expects($this->once())
        ->method('getConfig')
        ->willReturn($config);
        $this->assertEquals($config, $mockDataSource->getConfig());
    }
}
