<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\ScheduleAction;
use App\Models\ScheduleMessage;
use App\Services\PriorityCalculatorService;
use App\Services\ScheduleParserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class CommandCenterController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();

        $schedules = Schedule::where('user_id', $userId)
            ->where('status', '!=', 'completed')
            ->orderByDesc('priority_score')
            ->orderBy('starts_at')
            ->get();

        $upcomingReminders = Schedule::where('user_id', $userId)
            ->where('status', 'pending')
            ->whereNotNull('remind_at')
            ->where('remind_at', '<=', now()->addHours(24))
            ->orderBy('remind_at')
            ->limit(5)
            ->get();

        $pendingActions = ScheduleAction::with('schedule')
            ->where('user_id', $userId)
            ->where('status', 'draft')
            ->latest()
            ->get();

        $messages = ScheduleMessage::where('user_id', $userId)
            ->latest()
            ->limit(12)
            ->get()
            ->reverse();

        return view('command-center.index', compact(
            'schedules',
            'upcomingReminders',
            'pendingActions',
            'messages'
        ));
    }

    private function extractTextFromUploadedFile(\Illuminate\Http\UploadedFile $file): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if (in_array($ext, ['txt', 'md'], true)) {
            $content = file_get_contents($file->getRealPath());
            return $content !== false ? mb_substr(trim($content), 0, 3000) : null;
        }

        if ($ext === 'pdf') {
            $raw = file_get_contents($file->getRealPath());
            if ($raw === false) {
                return null;
            }

            $texts = [];

            // Ambil teks di dalam operator BT ... ET pada PDF berbasis teks
            if (preg_match_all('/BT\b(.*?)\bET\b/s', $raw, $blocks)) {
                foreach ($blocks[1] as $block) {
                    if (preg_match_all('/\((.*?)\)\s*Tj/s', $block, $strings)) {
                        foreach ($strings[1] as $str) {
                            $cleaned = preg_replace('/[^\PC\s]/u', '', stripcslashes($str));
                            if (trim($cleaned) !== '') {
                                $texts[] = $cleaned;
                            }
                        }
                    }
                }
            }

            $joined = preg_replace('/\s+/', ' ', trim(implode(' ', $texts)));
            return $joined !== '' ? mb_substr($joined, 0, 3000) : null;
        }

        return null;
    }

    public function storeChat(
        Request $request,
        ScheduleParserService $parser,
        PriorityCalculatorService $priorityCalculator
    ): RedirectResponse {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,txt,md,jpg,jpeg,png,webp',
            ],
        ], [
            'message.required_without' => 'Isi pesan jadwal atau lampirkan file surat undangan/foto terlebih dahulu.',
            'attachment.max' => 'Ukuran file maksimal 10 MB.',
            'attachment.mimes' => 'Format file yang didukung: PDF, DOC, DOCX, TXT, MD, JPG, JPEG, PNG, WEBP.',
        ]);

        $userId = Auth::id();
        $messageText = trim((string) ($validated['message'] ?? ''));

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentMime = null;
        $extractedText = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentMime = $file->getClientMimeType();
            $attachmentPath = $file->store('attachments', 'public');
            $extractedText = $this->extractTextFromUploadedFile($file);
        }

        $parsed = $parser->parseWithAttachment($messageText, $attachmentName, $extractedText);
        $priority = $priorityCalculator->calculate(
            $parsed['starts_at'],
            $parsed['urgency'],
            $parsed['importance']
        );

        DB::transaction(function () use (
            $userId,
            $messageText,
            $attachmentPath,
            $attachmentName,
            $attachmentMime,
            $parsed,
            $priority
        ) {
            $schedule = Schedule::create([
                'user_id' => $userId,
                'title' => $parsed['title'],
                'notes' => $parsed['notes'],
                'starts_at' => $parsed['starts_at'],
                'ends_at' => $parsed['ends_at'],
                'remind_at' => $parsed['remind_at'],
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
                'attachment_mime' => $attachmentMime,
                'urgency' => $parsed['urgency'],
                'importance' => $parsed['importance'],
                'priority_score' => $priority['score'],
                'priority_level' => $priority['level'],
                'status' => 'pending',
            ]);

            ScheduleMessage::create([
                'user_id' => $userId,
                'schedule_id' => $schedule->id,
                'role' => 'user',
                'content' => $messageText !== '' ? $messageText : "Mengirim file: {$attachmentName}",
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
                'attachment_mime' => $attachmentMime,
                'parsed_payload' => [
                    'starts_at' => $parsed['starts_at']->toDateTimeString(),
                    'priority' => $priority,
                    'has_attachment' => (bool) $attachmentPath,
                ],
            ]);

            $reply = "Siap, jadwal \"{$schedule->title}\" dicatat untuk "
                . $schedule->starts_at->format('d M Y, H:i')
                . " WIB dengan prioritas " . strtoupper($schedule->priority_level)
                . " (skor {$schedule->priority_score}).";

            if ($attachmentName) {
                $reply .= " File \"{$attachmentName}\" juga tersimpan.";
            }

            if (! empty($parsed['action'])) {
                ScheduleAction::create([
                    'user_id' => $userId,
                    'schedule_id' => $schedule->id,
                    'action_type' => $parsed['action']['action_type'],
                    'channel' => $parsed['action']['channel'],
                    'recipient' => $parsed['action']['recipient'],
                    'subject' => $parsed['action']['subject'],
                    'body' => $parsed['action']['body'],
                    'status' => 'draft',
                ]);

                $jenis = $parsed['action']['action_type'] === 'invitation' ? 'surat undangan' : 'pesan';
                $reply .= " Draft {$jenis} untuk {$parsed['action']['recipient']} juga sudah disiapkan.";
            }

            ScheduleMessage::create([
                'user_id' => $userId,
                'schedule_id' => $schedule->id,
                'role' => 'assistant',
                'content' => $reply,
            ]);
        });

        return back()->with('status', 'Jadwal & lampiran berhasil diproses asisten.');
    }

    public function completeSchedule(Schedule $schedule): RedirectResponse
    {
        abort_if($schedule->user_id !== Auth::id(), 403);

        $schedule->update(['status' => 'completed']);

        return back()->with('status', 'Jadwal ditandai selesai.');
    }

    public function sendAction(ScheduleAction $action): RedirectResponse
    {
        abort_if($action->user_id !== Auth::id(), 403);

        // Tahap awal: tandai terkirim & catat waktu kirim (nanti disambungkan ke Mail / WA Gateway)
        $action->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return back()->with('status', 'Pesan/undangan berhasil dikirim.');
    }
    public function updateSchedule(
        Request $request,
        Schedule $schedule,
        PriorityCalculatorService $priorityCalculator
    ): RedirectResponse {
        abort_if($schedule->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'priority_level' => ['required', 'in:high,medium,low'],
        ]);

        $startsAt = \Carbon\Carbon::parse($validated['starts_at']);

        [$urgency, $importance] = match ($validated['priority_level']) {
            'high' => [5, 5],
            'medium' => [3, 3],
            'low' => [1, 2],
        };

        $priority = $priorityCalculator->calculate($startsAt, $urgency, $importance);

        // Pastikan level prioritas sesuai pilihan manual user jika selisih waktu jauh
        $score = $priority['score'];
        if ($validated['priority_level'] === 'high' && $score < 70) {
            $score = 72;
        } elseif ($validated['priority_level'] === 'medium' && ($score < 45 || $score >= 70)) {
            $score = 58;
        } elseif ($validated['priority_level'] === 'low' && $score >= 45) {
            $score = 35;
        }

        $schedule->update([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'remind_at' => $startsAt->copy()->subMinutes(30),
            'urgency' => $urgency,
            'importance' => $importance,
            'priority_score' => $score,
            'priority_level' => $validated['priority_level'],
            'reminded_at' => null,
        ]);

        return back()->with('status', 'Jadwal dan prioritas berhasil diperbarui.');
    }
    public function destroySchedule(Schedule $schedule): RedirectResponse
    {
        abort_if($schedule->user_id !== Auth::id(), 403);

        DB::transaction(function () use ($schedule) {
            if ($schedule->attachment_path && Storage::disk('public')->exists($schedule->attachment_path)) {
                Storage::disk('public')->delete($schedule->attachment_path);
            }

            $schedule->delete();
        });

        return back()->with('status', 'Jadwal berhasil dihapus.');
    }
}