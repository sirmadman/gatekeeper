<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

class DotenvLoadTest extends Gatekeeper\Base
{
    #[Test]
    public function testLoadConfig(): void
    {
        $config = [
            'DB_USER' => 'username',
            'DB_PASS' => 'password',
            'DB_HOST' => 'localhost',
            'DB_NAME' => 'Gatekeeper',
        ];
        $result = Gatekeeper\Gatekeeper::loadConfig($config);
        $this->assertIsArray($result);
    }

    #[Test]
    public function testLoadConfigEnv(): void
    {
        $config = [];
        $result = Gatekeeper\Gatekeeper::loadConfig($config);
        $this->assertIsArray($result);
    }
}
