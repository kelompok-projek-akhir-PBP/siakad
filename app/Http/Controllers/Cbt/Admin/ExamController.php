<?php

namespace App\Http\Controllers\Cbt\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\StoreExamRequest;
use App\Http\Requests\Cbt\UpdateExamRequest;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Subject;
use App\Services\Cbt\ExamAccess;
use App\Services\Cbt\ExamToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    public function __construct(private ExamAccess $access)
    {
    }

    public function index(Request $request)
    {
        $exams = Exam::query()
            ->with(['subject', 'semester'])
            ->withCount(['questions', 'classrooms', 'attempts'])
            ->when($request->input('search'), fn ($q, $search) => $q->where('title', 'LIKE', "%{$search}%"))
            ->when($request->input('category'), fn ($q, $category) => $q->where('category', $category))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('open_at')
            ->paginate(10)
            ->withQueryString();
        return view('pages.cbt.admin.exams.index', compact('exams'));
    }

    public function create()
    {
        if (! $this->access->activeSemester()) {
            toastr()->error('Belum ada semester aktif. Aktifkan semester terlebih dahulu.');

            return redirect()->route('cbt.admin.exams.index');
        }
        return view('pages.cbt.admin.exams.create', $this->formData());
    }

    public function store(StoreExamRequest $request)
    {
        $data = $request->validated();
        $semester = $this->access->activeSemester();

        $exam = DB::transaction(function () use ($request, $data, $semester) {
            $exam = Exam::create([
                'semester_id' => $semester->id,
                'subject_id' => $data['subject_id'],
                'title' => $data['title'],
                'category' => $data['category'],
                'open_at' => $request->date('open_at'),
                'close_at' => $request->date('close_at'),
                'token' => $data['token'] ?? ExamToken::generate(),
                'token_updated_at' => now(),
                'status' => 'draf',
                'created_by_user_id' => $request->user()->id,
            ]);

            $exam->classrooms()->sync($data['classroom_ids']);
            return $exam;
        });

        toastr()->success('Ujian berhasil dibuat sebagai draf. Tambahkan soal lalu terbitkan.');
        return redirect()->route('cbt.admin.exams.show', $exam);
    }

    public function show(Exam $exam)
    {
        $exam->load(['subject', 'semester', 'classrooms.major'])
            ->loadCount(['questions', 'attempts']);

        $participantCount = ClassEnrollment::query()
            ->whereIn('classroom_id', $exam->classrooms->pluck('id'))
            ->where('academic_year_id', $exam->semester->academic_year_id)
            ->whereHas('student', fn ($q) => $q->where('status', 'aktif'))
            ->count();

        return view('pages.cbt.admin.exams.show', [
            'exam' => $exam,
            'participantCount' => $participantCount,
            'locked' => $exam->questionsLocked(),
            'durationMinutes' => $exam->durationInMinutes(),
        ]);
    }

    public function edit(Exam $exam)
    {
        $exam->load('classrooms');
        $lockMode = $exam->isLocked() ? 'full' : ($exam->hasAttempts() ? 'content' : null);

        return view('pages.cbt.admin.exams.edit', $this->formData() + [
            'exam' => $exam,
            'selectedClassroomIds' => $exam->classrooms->pluck('id')->all(),
            'lockMode' => $lockMode,
        ]);
    }

    public function update(UpdateExamRequest $request, Exam $exam)
    {
        $data = $request->validated();

        if ($exam->isLocked()) {
            $exam->update(['title' => $data['title']]);
            toastr()->success('Judul ujian diperbarui. Sembunyikan ujian (ke draf) untuk mengubah bagian lain.');

            return redirect()->route('cbt.admin.exams.show', $exam);
        }

        if ($exam->hasAttempts()) {
            $exam->update([
                'title' => $data['title'],
                'open_at' => $request->date('open_at'),
                'close_at' => $request->date('close_at'),
            ]);
            toastr()->success('Judul dan jadwal diperbarui. Mapel, kategori, dan kelas terkunci karena sudah ada pengerjaan siswa.');

            return redirect()->route('cbt.admin.exams.show', $exam);
        }

        DB::transaction(function () use ($request, $data, $exam) {
            $exam->update([
                'subject_id' => $data['subject_id'],
                'title' => $data['title'],
                'category' => $data['category'],
                'open_at' => $request->date('open_at'),
                'close_at' => $request->date('close_at'),
            ]);

            $exam->classrooms()->sync($data['classroom_ids']);
        });

        toastr()->success('Ujian berhasil diperbarui');
        return redirect()->route('cbt.admin.exams.show', $exam);
    }

    public function destroy(Exam $exam)
    {
        if ($exam->attempts()->exists()) {
            toastr()->error('Ujian sudah memiliki pengerjaan siswa, tidak dapat dihapus.');
            return back();
        }

        $exam->delete();
        toastr()->success('Ujian berhasil dihapus');
        return redirect()->route('cbt.admin.exams.index');
    }

    public function publish(Exam $exam)
    {
        if ($exam->isPublished()) {
            return back();
        }

        if ($exam->hasClosed() && ! $exam->attempts()->exists()) {
            toastr()->error('Waktu tutup sudah lewat. Ubah jadwal lewat Edit sebelum menerbitkan.');
            return back();
        }

        if (! $exam->questions()->exists()) {
            toastr()->error('Ujian belum memiliki soal.');
            return back();
        }

        if (! $exam->classrooms()->exists()) {
            toastr()->error('Ujian belum memiliki kelas peserta.');
            return back();
        }

        $exam->update(['status' => 'diterbitkan']);
        toastr()->success('Ujian berhasil diterbitkan');
        return back();
    }

    public function unpublish(Exam $exam)
    {
        if (! $exam->isPublished()) {
            return back();
        }

        $wasRunning = $exam->isOpen();
        $exam->update(['status' => 'draf']);

        toastr()->success($wasRunning
            ? 'Ujian dihentikan dan disembunyikan. Siswa yang sedang mengerjakan tidak dapat melanjutkan.'
            : 'Ujian dikembalikan ke draf');
        return back();
    }

    public function regenerateToken(Exam $exam)
    {
        $exam->update([
            'token' => ExamToken::generate(),
            'token_updated_at' => now(),
        ]);

        toastr()->success('Token diganti menjadi '.$exam->token);
        return back();
    }

    private function formData(): array
    {
        $semester = $this->access->activeSemester();

        return [
            'semester' => $semester,
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'classrooms' => Classroom::with('major')
                ->where('academic_year_id', $semester?->academic_year_id)
                ->orderBy('grade_level')
                ->orderBy('major_id')
                ->orderBy('class_number')
                ->get(),
            'longExamHours' => (int) config('siakad.cbt.long_exam_hours', 4),
        ];
    }
}