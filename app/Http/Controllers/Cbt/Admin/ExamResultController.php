<?php

namespace App\Http\Controllers\Cbt\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\Cbt\ExamFinalizer;
use App\Services\Notification\NotificationService;
use App\Support\ClassroomName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ExamResultController extends Controller
{
    public function __construct(private ExamFinalizer $finalizer, private NotificationService $notifier, ) 
    {
    }

    public function index(Exam $exam)
    {
        $exam->load(['subject', 'semester', 'classrooms.major']);
        $this->finalizer->finalizeOverdue($exam);

        $enrollments = ClassEnrollment::query()
            ->whereIn('classroom_id', $exam->classrooms->pluck('id'))
            ->where('academic_year_id', $exam->semester->academic_year_id)
            ->whereHas('student', fn ($q) => $q->where('status', 'aktif'))
            ->with(['student:id,nis,name', 'classroom.major'])
            ->get()
            ->sortBy(fn ($e) => ClassroomName::of($e->classroom).'|'.$e->student->name);

        $attempts = ExamAttempt::where('exam_id', $exam->id)
            ->withCount('violations')
            ->get()
            ->keyBy('student_id');

        $closed = $exam->hasClosed();

        $rows = $enrollments->map(function ($enrollment) use ($attempts, $closed) {
            $attempt = $attempts->get($enrollment->student_id);

            if ($attempt?->isSubmitted()) {
                $state = 'submitted';
            } elseif ($attempt) {
                $state = $attempt->is_locked ? 'locked' : 'working';
            } else {
                $state = $closed ? 'missed' : 'not_started';
            }

            return [
                'student' => $enrollment->student,
                'classroom' => $enrollment->classroom,
                'attempt' => $attempt,
                'state' => $state,
            ];
        })->values();

        $submitted = $rows->where('state', 'submitted');
        $scores = $submitted->map(fn ($row) => (float) $row['attempt']->score);

        $stats = [
            'participants' => $rows->count(),
            'submitted' => $submitted->count(),
            'working' => $rows->whereIn('state', ['working', 'locked'])->count(),
            'pending' => $rows->whereIn('state', ['not_started', 'missed'])->count(),
            'average' => $scores->isNotEmpty() ? round($scores->avg(), 2) : null,
            'highest' => $scores->max(),
            'lowest' => $scores->min(),
        ];

        $grace = (int) config('siakad.cbt.submit_grace_seconds', 30);
        $settled = now()->greaterThanOrEqualTo($exam->close_at->copy()->addSeconds($grace));

        return view('pages.cbt.admin.exams.results', [
            'exam' => $exam,
            'rows' => $rows,
            'stats' => $stats,
            'closed' => $closed,
            'settled' => $settled,
            'canAnnounce' => $exam->isPublished() && ! $exam->resultsAnnounced() && $settled,
            'warningLimit' => (int) config('siakad.cbt.warning_limit', 5),
        ]);
    }

    public function announce(Exam $exam)
    {
        if (! $exam->isPublished()) {
            toastr()->error('Ujian belum diterbitkan.');

            return back();
        }

        if ($exam->resultsAnnounced()) {
            return back();
        }

        $grace = (int) config('siakad.cbt.submit_grace_seconds', 30);
        if (now()->lessThan($exam->close_at->copy()->addSeconds($grace))) {
            toastr()->error('Ujian belum selesai. Tunggu hingga waktu tutup dan masa pengumpulan terlewati.');

            return back();
        }

        $this->finalizer->finalizeOverdue($exam);
        $exam->update(['results_announced_at' => now()]);
        $this->notifier->examResultsAnnounced($exam);
        toastr()->success('Hasil ujian diumumkan. Siswa kini dapat melihat nilainya.');
        return back();
    }

    public function unannounce(Exam $exam)
    {
        if (! $exam->resultsAnnounced()) {
            return back();
        }

        $exam->update(['results_announced_at' => null]);
        toastr()->success('Pengumuman ditarik. Siswa tidak lagi melihat nilainya.');
        return back();
    }

    public function extend(Request $request, Exam $exam)
    {
        if ($exam->resultsAnnounced()) {
            toastr()->error('Hasil sudah diumumkan. Tarik pengumuman terlebih dahulu.');

            return back();
        }

        $request->validate([
            'close_at' => ['required', 'date', 'after:now', 'after:'.$exam->close_at->format('Y-m-d H:i:s')],
        ], [
            'close_at.required' => 'Waktu tutup baru wajib diisi.',
            'close_at.after' => 'Waktu tutup baru harus setelah waktu sekarang dan setelah waktu tutup saat ini.',
        ]);

        $exam->update(['close_at' => $request->date('close_at')]);
        toastr()->success('Waktu tutup diperpanjang hingga '.$exam->close_at->locale('id')->isoFormat('D MMM YYYY, HH.mm'));
        return back();
    }

    public function reset(Request $request, Exam $exam, ExamAttempt $attempt)
    {
        abort_unless($attempt->exam_id === $exam->id, 404);

        $studentId = $attempt->student_id;
        $attempt->delete(); // jawaban dan pelanggaran ikut terhapus (cascade di database)

        Log::info('CBT: pengerjaan direset oleh admin', [
            'exam_id' => $exam->id,
            'student_id' => $studentId,
            'admin_user_id' => $request->user()->id,
        ]);

        toastr()->success('Pengerjaan siswa direset.');
        return back();
    }
}