<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\TeachingAssignment;
use App\Services\Lms\RoomAccess;
use App\Models\LearningMaterial;
use Illuminate\Http\Request;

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
        $materials = LearningMaterial::where('teaching_assignment_id', $teachingAssignment->id)
            ->when($this->access->isStudent($user), fn ($q) => $q->whereNotNull('published_at'))
            ->withCount('attachments')
            ->latest()
            ->get();

        return view('pages.lms.rooms.show', [
            'room' => $teachingAssignment,
            'materials' => $materials,
            'canManage' => $this->access->canManage($user, $teachingAssignment),
        ]);
    }
}