<?php

namespace App\Policies;

class PracticalExamPolicy extends BaseExamPolicy
{
    protected function type(): string
    {
        return 'practical';
    }
}
