<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\StoreMaterialRequest;
use App\Models\LearningMaterial;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\Lms\RoomAccess;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaterialController extends Controller
{
    public function __construct(private RoomAccess $access)
    {
    }

    public function create(Request $request, TeachingAssignment $teachingAssignment)
    {
        abort_unless($this->access->canManage($request->user(), $teachingAssignment), 403);
        $teachingAssignment->load(['subject', 'classroom.major']);
        return view('pages.lms.materials.create', ['room' => $teachingAssignment]);
    }

    public function store(StoreMaterialRequest $request, TeachingAssignment $teachingAssignment)
    {
        $teacher = Teacher::where('user_id', $request->user()->id)->firstOrFail();
        $material = DB::transaction(function () use ($request, $teachingAssignment, $teacher) {
            $material = LearningMaterial::create([
                'teaching_assignment_id' => $teachingAssignment->id,
                'title' => $request->input('title'),
                'body' => $request->input('body'),
                'created_by_teacher_id' => $teacher->id,
                'published_at' => $request->boolean('publish') ? now() : null,
            ]);

            $files = config('siakad.materials.allow_file_upload') ? $request->file('files', []) : [];
            foreach ($files as $file) {
                $material->attachments()->create($this->storeFile($file));
            }

            foreach (array_filter($request->input('links', [])) as $url) {
                $material->attachments()->create([
                    'type' => 'link',
                    'title' => $url,
                    'url' => $url,
                ]);
            }

            return $material;
        });

        toastr()->success('Materi berhasil disimpan');
        return redirect()->route('lms.materials.show', $material);
    }

    public function show(Request $request, LearningMaterial $learningMaterial)
    {
        $room = $learningMaterial->teaching_assignment()->with(['subject', 'classroom.major'])->first();
        abort_unless($this->access->canAccess($request->user(), $room), 403);

        if ($this->access->isStudent($request->user()) && $learningMaterial->published_at === null) {
            abort(404);
        }

        $learningMaterial->load(['attachments', 'creator']);

        return view('pages.lms.materials.show', [
            'material' => $learningMaterial,
            'room' => $room,
        ]);
    }

    private function storeFile(UploadedFile $file): array
    {
        $originalName = $file->getClientOriginalName();
        $size = $file->getSize();
        $extension = $file->extension();

        $name = Str::uuid().'.'.$extension;
        $file->move(public_path('uploads/materials'), $name);

        return [
            'type' => 'file',
            'title' => $originalName,
            'file_path' => 'uploads/materials/'.$name,
            'original_name' => $originalName,
            'file_size' => $size,
        ];
    }
}