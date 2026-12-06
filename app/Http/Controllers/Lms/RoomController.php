<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\TeachingAssignment;
use App\Services\Lms\RoomAccess;
use App\Services\Lms\RoomFeed;
use App\Services\Lms\RoomSummary;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function __construct(
        private RoomAccess $access,
        private RoomSummary $summary,
        private RoomFeed $feed,
    ) {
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
            'summary' => $this->summary->forRooms($rooms, false),
            'mode' => 'teaching',
            'heading' => 'Ruang Mengajar',
            'subheading' => 'Kelas dan mata pelajaran yang kamu ampu pada semester aktif.',
            'emptyText' => 'Kamu belum memiliki penugasan mengajar pada semester aktif.',
        ]);
    }

    public function learning(Request $request)
    {
        $user = $request->user();
        $rooms = $this->access->learningQuery($user)
            ->with(['subject', 'classroom.major', 'teacher'])
            ->orderBy('subject_id')
            ->get();

        return view('pages.lms.rooms.index', [
            'rooms' => $rooms,
            'summary' => $this->summary->forRooms($rooms, true, $this->access->studentId($user)),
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

        return view('pages.lms.rooms.show', [
            'room' => $teachingAssignment,
            'feed' => $this->feed->build($teachingAssignment, $isStudent, $this->access->studentId($user)),
            'isStudent' => $isStudent,
            'canManage' => $this->access->canManage($user, $teachingAssignment),
            'backUrl' => $isStudent ? route('lms.learning.index') : route('lms.teaching.index'),
        ]);
    }
}