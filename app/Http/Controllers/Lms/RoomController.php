<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Models\LmsTask;
use App\Models\TeachingAssignment;
use App\Services\Lms\RoomAccess;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function __construct(private RoomAccess $access)
    {
        
    }

    public function teaching(Request $request)
    {
        $rooms = $this->access->teachingQuery($request->user())
            ->with(['subject', 'classroom.major', 'teacher'])
            ->orderBy('classroom_id')
            ->orderBy('subject_id')
            ->get();

        return view('pages.lms.rooms.index', [
            'rooms' => $rooms,
            'mode' => 'teaching',
            'heading' => 'Ruang Mengajar',
            'subheading' => 'Kelas dan mata pelajaran yang kamu ampu pada semester aktif.',
            'emptyText' => 'Kamu belum memiliki penugasan mengajar pada semester aktif.',
        ]);
    }

    public function learning(Request $request)
    {
        $rooms = $this->access->learningQuery($request->user())
            ->with(['subject', 'classroom.major', 'teacher'])
            ->orderBy('subject_id')
            ->get();

        return view('pages.lms.rooms.index', [
            'rooms' => $rooms,
            'mode' => 'learning',
            'heading' => 'Ruang Belajar',
            'subheading' => 'Mata pelajaran di kelasmu pada semester aktif.',
            'emptyText' => 'Belum ada ruang pembelajaran untuk kelasmu pada semester aktif.',
        ]);
    }

    public function show(Request $request, TeachingAssignment $teachingAssignment)
    {
        $user = $request->user();
        abort_unless($this->access->canAccess($user, $teachingAssignment), 403);
        $teachingAssignment->load(['subject', 'classroom.major', 'teacher']);

        $isStudent = $this->access->isStudent($user);

        $materials = LearningMaterial::where('teaching_assignment_id', $teachingAssignment->id)
            ->when($isStudent, fn ($q) => $q->whereNotNull('published_at'))
            ->withCount('attachments')
            ->latest()
            ->get();

        $tasks = LmsTask::where('teaching_assignment_id', $teachingAssignment->id)
            ->when($isStudent, fn ($q) => $q->whereNotNull('published_at'))
            ->withCount('questions')
            ->latest()
            ->get();

        return view('pages.lms.rooms.show', [
            'room' => $teachingAssignment,
            'materials' => $materials,
            'tasks' => $tasks,
            'canManage' => $this->access->canManage($user, $teachingAssignment),
            'backUrl' => $isStudent ? route('lms.learning.index') : route('lms.teaching.index'),
        ]);
    }
}