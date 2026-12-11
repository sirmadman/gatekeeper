<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use PDO;

class MockPdo extends PDO
{
    public function __construct()
    {
    }
}
