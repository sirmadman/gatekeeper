<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

class MockModel extends Gatekeeper\Model\Mysql
{
    protected $tableName = 'test';

    public function getTableName(): string
    {
        return $this->tableName;
    }
}
