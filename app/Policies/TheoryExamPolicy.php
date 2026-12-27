<?php

namespace App\Policies;

class TheoryExamPolicy extends BaseExamPolicy
{
    protected function type(): string
    {
        return 'theory';
    }
}
