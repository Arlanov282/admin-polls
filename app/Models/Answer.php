<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    public $timestamps = false;

    protected $fillable = ['response_id', 'question_id', 'question_text', 'option_id', 'option_text', 'value_int', 'value_text'];

    protected function casts(): array
    {
        return ['value_int' => 'integer'];
    }
}
