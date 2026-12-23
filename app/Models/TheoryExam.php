<?php

namespace App\Models;

class TheoryExam extends LicenseExam
{
    public static function examType(): string
    {
        return 'theory';
    }

    public function isPositive(): bool
    {
        return (bool) $this->passed;
    }
}
