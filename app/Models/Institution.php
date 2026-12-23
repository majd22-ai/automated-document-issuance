<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Institution extends Model
{
    public const TYPES = ['medical' => 'جهة طبية', 'theory_center' => 'مركز اختبار نظري', 'practical_center' => 'مركز اختبار قيادة'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function staff()
    {
        return $this->hasMany(User::class, 'institution_id');
    }
}
