<?php

namespace App\Services;

use Carbon\Carbon;

class PriorityCalculatorService
{
    /**
     * @return array{score: int, level: string}
     */
    public function calculate(Carbon $startsAt, int $urgency = 3, int $importance = 3): array
    {
        $urgency = max(1, min(5, $urgency));
        $importance = max(1, min(5, $importance));

        $hoursUntilStart = now()->diffInHours($startsAt, false);

        // Jika jadwal sudah lewat waktunya, tetap diprioritaskan tinggi agar segera ditindaklanjuti
        if ($hoursUntilStart < 0) {
            $timeScore = 40;
        } else {
            $timeScore = match (true) {
                $hoursUntilStart <= 3 => 40,
                $hoursUntilStart <= 24 => 30,
                $hoursUntilStart <= 72 => 20,
                $hoursUntilStart <= 168 => 10, // 3-7 hari ke depan
                $hoursUntilStart <= 336 => 4,  // 7-14 hari ke depan
                default => 0,                  // lebih dari 2 minggu lagi
            };
        }

        $urgencyScore = ($urgency / 5) * 30;
        $importanceScore = ($importance / 5) * 30;

        $rawScore = $timeScore + $urgencyScore + $importanceScore;

        // Jika jadwal masih lebih dari 7 hari lagi, tahan skor agar tidak jadi HIGH mendadak
        if ($hoursUntilStart > 168) {
            $rawScore = min(65, $rawScore);
        }

        $score = (int) round(min(100, max(0, $rawScore)));

        $level = match (true) {
            $score >= 70 => 'high',
            $score >= 45 => 'medium',
            default => 'low',
        };

        return [
            'score' => $score,
            'level' => $level,
        ];
    }
}