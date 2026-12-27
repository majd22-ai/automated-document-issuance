<?php

namespace App\Policies;

class MedicalExamPolicy extends BaseExamPolicy
{
    protected function type(): string
    {
        return 'medical';
    }
}
