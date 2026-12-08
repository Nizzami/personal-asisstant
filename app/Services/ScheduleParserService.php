<?php

namespace App\Services;

use Carbon\Carbon;

class ScheduleParserService
{
    private const MONTHS = [
        'januari' => 1, 'jan' => 1,
        'februari' => 2, 'feb' => 2,
        'maret' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5,
        'juni' => 6, 'jun' => 6,
        'juli' => 7, 'jul' => 7,
        'agustus' => 8, 'agu' => 8, 'ags' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'okt' => 10,
        'november' => 11, 'nov' => 11,
        'desember' => 12, 'des' => 12,
    ];

    private const DAYS = [
        'minggu' => Carbon::SUNDAY,
        'ahad' => Carbon::SUNDAY,
        'senin' => Carbon::MONDAY,
        'selasa' => Carbon::TUESDAY,
        'rabu' => Carbon::WEDNESDAY,
        'kamis' => Carbon::THURSDAY,
        'jumat' => Carbon::FRIDAY,
        "jum'at" => Carbon::FRIDAY,
        'sabtu' => Carbon::SATURDAY,
    ];

    /**
     * @return array<string, mixed>
     */
    public function parse(string $prompt): array
    {
        $clean = trim($prompt);
        $lower = mb_strtolower($clean);

        $startsAt = $this->extractDateTime($lower);
        $remindAt = $startsAt->copy()->subMinutes(30);

        $urgency = str_contains($lower, 'urgent') || str_contains($lower, 'mendesak') || str_contains($lower, 'hari ini') ? 5 : 3;
        $importance = str_contains($lower, 'penting') || str_contains($lower, 'deadline') || str_contains($lower, 'rapat') || str_contains($lower, 'undangan') ? 4 : 3;

        $actionType = null;
        if (str_contains($lower, 'undangan') || str_contains($lower, 'undang')) {
            $actionType = 'invitation';
        } elseif (str_contains($lower, 'kirim pesan') || str_contains($lower, 'kabarin') || str_contains($lower, 'ingetin')) {
            $actionType = 'message';
        }

        preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $clean, $emailMatch);
        $recipient = $emailMatch[0] ?? null;

        $title = preg_replace('/\s+/', ' ', $clean);
        if (mb_strlen($title) > 90) {
            $title = mb_substr($title, 0, 87) . '...';
        }

        return [
            'title' => $title,
            'notes' => $clean,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'remind_at' => $remindAt,
            'urgency' => $urgency,
            'importance' => $importance,
            'action' => $actionType ? [
                'action_type' => $actionType,
                'channel' => $recipient ? 'email' : 'internal',
                'recipient' => $recipient ?? 'perlu ditentukan',
                'subject' => ($actionType === 'invitation' ? 'Undangan: ' : 'Pesan: ') . $title,
                'body' => $clean,
            ] : null,
        ];
    }

    private function extractDateTime(string $lower): Carbon
    {
        $now = now();
        [$hour, $minute] = $this->extractTime($lower);

        $date = $this->extractDate($lower, $now, $hour, $minute);

        return $date->copy()->setTime($hour, $minute, 0);
    }

    private function extractDate(string $lower, Carbon $now, int $hour, int $minute): Carbon
    {
        // 1. Tanggal spesifik + nama bulan Indonesia (contoh: "tanggal 23 desember" atau "23 des 2026")
        $monthPattern = implode('|', array_map(fn ($m) => preg_quote($m, '/'), array_keys(self::MONTHS)));
        if (preg_match('/\b(?:tanggal\s+|tgl\s+)?(\d{1,2})\s+(' . $monthPattern . ')(?:\s+(\d{4}))?\b/u', $lower, $match)) {
            $day = (int) $match[1];
            $month = self::MONTHS[$match[2]];
            $year = isset($match[3]) ? (int) $match[3] : $now->year;

            $candidate = Carbon::createFromDate($year, $month, $day)->setTime($hour, $minute, 0);

            if (! isset($match[3]) && $candidate->lt($now->copy()->startOfDay())) {
                $candidate->addYear();
            }

            return $candidate;
        }

        // 2. Relatif hari ("besok", "lusa", "hari ini")
        if (str_contains($lower, 'besok')) {
            return $now->copy()->addDay();
        }
        if (str_contains($lower, 'lusa')) {
            return $now->copy()->addDays(2);
        }
        if (str_contains($lower, 'hari ini')) {
            return $now->copy();
        }

        // 3. Nama hari ("hari kamis", "jumat", dst.)
        foreach (self::DAYS as $dayName => $carbonDay) {
            if (preg_match('/\b(?:hari\s+)?' . preg_quote($dayName, '/') . '\b/u', $lower)) {
                $targetTimeToday = $now->copy()->setTime($hour, $minute, 0);

                if ($now->dayOfWeek === $carbonDay && $targetTimeToday->gte($now)) {
                    return $targetTimeToday;
                }

                return $now->copy()->next($carbonDay);
            }
        }

        return $now->copy();
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function extractTime(string $lower): array
    {
        $hour = 9;
        $minute = 0;

        if (preg_match('/\bjam\s*(\d{1,2})(?:[:.](\d{2}))?\b/u', $lower, $match)) {
            $hour = (int) $match[1];
            $minute = isset($match[2]) ? (int) $match[2] : 0;
        } elseif (preg_match('/\b([01]?\d|2[0-3])[:.]([0-5]\d)\b/u', $lower, $match)) {
            $hour = (int) $match[1];
            $minute = (int) $match[2];
        }

        // Penyesuaian waktu pagi / siang / sore / malam
        if ($hour <= 12) {
            if (str_contains($lower, 'siang') && $hour >= 1 && $hour < 11) {
                $hour += 12;
            } elseif (str_contains($lower, 'sore') && $hour >= 1 && $hour < 12) {
                $hour += 12;
            } elseif (str_contains($lower, 'malam') && $hour >= 1 && $hour < 12) {
                $hour += 12;
            } elseif (str_contains($lower, 'pagi') && $hour === 12) {
                $hour = 0;
            }
        }

        $hour = max(0, min(23, $hour));
        $minute = max(0, min(59, $minute));

        return [$hour, $minute];
    }

    /**
     * @return array<string, mixed>
     */
    public function parseWithAttachment(?string $prompt, ?string $attachmentName = null, ?string $extractedText = null): array
    {
        $baseText = trim((string) $prompt);

        if ($baseText === '' && $attachmentName) {
            $cleanName = pathinfo($attachmentName, PATHINFO_FILENAME);
            $cleanName = str_replace(['_', '-'], ' ', $cleanName);
            $baseText = "Surat / Dokumen: {$cleanName}";
        }

        $combinedForParse = trim(implode("\n", array_filter([
            $baseText,
            $extractedText ? mb_substr(trim($extractedText), 0, 1500) : null,
        ])));

        $parsed = $this->parse($combinedForParse !== '' ? $combinedForParse : 'Jadwal baru');

        if ($baseText !== '') {
            $title = preg_replace('/\s+/', ' ', $baseText);
            if (mb_strlen($title) > 90) {
                $title = mb_substr($title, 0, 87) . '...';
            }
            $parsed['title'] = $title;
            $parsed['notes'] = $combinedForParse;
        }

        if ($attachmentName) {
            $parsed['importance'] = max(4, (int) $parsed['importance']);
        }

        return $parsed;
    }
}