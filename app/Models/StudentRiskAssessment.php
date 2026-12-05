<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentRiskAssessment extends Model
{
    protected $fillable = [
        'alumni_id', 'period_key', 'period_inputs', 'risk_level', 'rule_results',
        'review_status', 'reviewer_notes', 'reviewer_id', 'reviewed_at',
    ];

    protected $casts = [
        'period_inputs' => 'array',
        'rule_results' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
