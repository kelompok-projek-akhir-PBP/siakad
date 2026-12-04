<?php

namespace App\Http\Controllers\Lms;

use App\Services\Notification\NotificationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lms\StoreMaterialRequest;
use App\Http\Requests\Lms\UpdateMaterialRequest;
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
    public function __construct(private RoomAccess $access, private NotificationService $notifier,) 
    {
        //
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

            $this->addAttachments($material, $request);

            return $material;
        });

        if ($material->published_at !== null) {
            $this->notifier->materialPublished($material);
        }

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
            'canManage' => $this->access->canManage($request->user(), $room),
        ]);
    }

    public function edit(Request $request, LearningMaterial $learningMaterial)
    {
        $room = $this->manageRoom($request, $learningMaterial);
        $learningMaterial->load('attachments');

        return view('pages.lms.materials.edit', [
            'material' => $learningMaterial,
            'room' => $room,
        ]);
    }

    public function update(UpdateMaterialRequest $request, LearningMaterial $learningMaterial)
    {
        $pathsToDelete = [];

        DB::transaction(function () use ($request, $learningMaterial, &$pathsToDelete) {
            $learningMaterial->update([
                'title' => $request->input('title'),
                'body' => $request->input('body'),
            ]);

            $removeIds = array_map('intval', $request->input('remove_attachments', []));
            $toRemove = $learningMaterial->attachments()->whereIn('id', $removeIds)->get();

            foreach ($toRemove as $attachment) {
                if ($attachment->type === 'file' && $attachment->file_path) {
                    $pathsToDelete[] = $attachment->file_path;
                }
                $attachment->delete();
            }

            $this->addAttachments($learningMaterial, $request);
        });

        $this->deleteStoredFiles($pathsToDelete);

        toastr()->success('Materi berhasil diperbarui');

        return redirect()->route('lms.materials.show', $learningMaterial);
    }

    public function destroy(Request $request, LearningMaterial $learningMaterial)
    {
        $room = $this->manageRoom($request, $learningMaterial);

        $paths = $learningMaterial->attachments()
            ->where('type', 'file')
            ->pluck('file_path')
            ->filter()
            ->all();

        $learningMaterial->delete(); // baris lampiran ikut terhapus (cascade)
        $this->deleteStoredFiles($paths);

        toastr()->success('Materi berhasil dihapus');

        return redirect()->route('lms.rooms.show', $room);
    }

    public function publish(Request $request, LearningMaterial $learningMaterial)
    {
        $this->manageRoom($request, $learningMaterial);
        if ($learningMaterial->published_at === null) {
            $learningMaterial->update(['published_at' => now()]);
            $this->notifier->materialPublished($learningMaterial);
            toastr()->success('Materi berhasil diterbitkan');
        }

        return back();
    }

    public function unpublish(Request $request, LearningMaterial $learningMaterial)
    {
        $this->manageRoom($request, $learningMaterial);
        if ($learningMaterial->published_at !== null) {
            $learningMaterial->update(['published_at' => null]);
            toastr()->success('Materi disembunyikan dan disimpan sebagai draf');
        }
        return back();
    }

    private function manageRoom(Request $request, LearningMaterial $material): TeachingAssignment
    {
        $room = $material->teaching_assignment()->with(['subject', 'classroom.major'])->first();
        abort_unless($this->access->canManage($request->user(), $room), 403);

        return $room;
    }

    private function addAttachments(LearningMaterial $material, Request $request): void
    {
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

    private function deleteStoredFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $full = public_path($path);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }
}