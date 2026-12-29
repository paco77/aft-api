<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SetLog extends Model
{
    protected $fillable = [
        'exercise_log_id',
        'set_number',
        'weight',
        'weight_lb',
        'reps',
        'rpe',
    ];

    public function exerciseLog()
    {
        return $this->belongsTo(ExerciseLog::class);
    }

    protected static function booted()
    {
        $syncTonnage = function (SetLog $setLog) {
            if ($setLog->exercise_log_id) {
                $exerciseLog = ExerciseLog::find($setLog->exercise_log_id);
                if ($exerciseLog) {
                    $exerciseLog->recalculateTonnage();
                }
            }
        };

        static::saved($syncTonnage);
        static::deleted($syncTonnage);
    }
}
