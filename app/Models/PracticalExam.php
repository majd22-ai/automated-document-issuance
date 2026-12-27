<?php

namespace App\Models;

class PracticalExam extends LicenseExam
{
    public static function examType(): string
    {
        return 'practical';
    }

    public function isPositive(): bool
    {
        return (bool) $this->passed;
    }
}
