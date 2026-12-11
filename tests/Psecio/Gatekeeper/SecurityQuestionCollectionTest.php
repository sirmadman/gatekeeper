<?php declare(strict_types=1);

namespace Psecio\Gatekeeper;

use Psecio\Gatekeeper;

final class SecurityQuestionCollectionTest extends Gatekeeper\Base
{
    /**
    * Test the location of security questions of a user by ID
    */
    #[Test]
    public function testFindQuestionsByUserId(): void
    {
        $userId = 1;
        $return = [
            ['question' => 'Arthur', 'answer' => 'Dent', 'user_id' => $userId],
            ['name' => 'Ford', 'description' => 'Prefect', 'user_id' => $userId]
        ];

        $ds = $this->buildStub($return, 'fetch');
        $questions = new SecurityQuestionCollection($ds);

        $questions->findByUserId($userId);
        $this->assertCount(2, $questions);
    }
}
