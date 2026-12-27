<?php

namespace App\Models;

class MedicalExam extends LicenseExam
{
    public static function examType(): string
    {
        return 'medical';
    }

    public function isPositive(): bool
    {
        return $this->outcome === 'fit';
    }
}
