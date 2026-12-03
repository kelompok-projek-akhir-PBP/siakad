<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\TeachingAssignment;
use App\Services\Lms\RoomAccess;
use App\Models\LearningMaterial;
use Illuminate\Http\Request;
use App\Models\LmsTask;

class RoomController extends Controller
{
    public function __construct(private RoomAccess $access)
    {

    }

    public function index(Request $request)
    {
        $rooms = $this->access->query($request->user())->get();
        return view('pages.lms.rooms.index', compact('rooms'));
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
        ]);
    }
}