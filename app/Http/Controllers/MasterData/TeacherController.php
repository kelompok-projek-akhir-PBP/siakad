<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\Teacher\TeacherStoreRequest;
use App\Http\Requests\MasterData\Teacher\TeacherUpdateRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class TeacherController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $teachers = Teacher::with('user')
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('nip', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('pages.master-data.teacher.index', compact('teachers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('pages.master-data.teacher.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TeacherStoreRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $avatarPath = null;
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $filename = uniqid('teacher_').'.'.$file->getClientOriginalExtension();
                $file->move(public_path('uploads/avatars/teachers'), $filename);
                $avatarPath = 'uploads/avatars/teachers/'.$filename;
            }

            $user = User::create([
                'name' => $validated['nip'],
                'email' => $validated['email'],
                'password' => $validated['phone'],
                'avatar' => $avatarPath,
            ]);
            $user->assignRole('teacher');

            Teacher::create([
                'user_id' => $user->id,
                'nip' => $validated['nip'],
                'name' => $validated['name'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'phone' => $validated['phone'],
                'status' => $validated['status'],
            ]);
        });

        toastr()->success('Berhasil menambahkan data guru');

        return redirect()->route('teachers.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $teacher = Teacher::with('user')->findOrFail($id);

        return view('pages.master-data.teacher.edit', compact('teacher'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TeacherUpdateRequest $request, string $id)
    {
        $validated = $request->validated();
        $teacher = Teacher::with('user')->findOrFail($id);

        DB::transaction(function () use ($request, $validated, $teacher) {
            $user = $teacher->user;
            $avatarPath = $user->avatar;

            if ($request->hasFile('avatar')) {
                if ($avatarPath && File::exists(public_path($avatarPath))) {
                    File::delete(public_path($avatarPath));
                }

                $file = $request->file('avatar');
                $filename = uniqid('teacher_').'.'.$file->getClientOriginalExtension();
                $file->move(public_path('uploads/avatars/teachers'), $filename);
                $avatarPath = 'uploads/avatars/teachers/'.$filename;
            }

            $user->update([
                'name' => $validated['nip'],
                'email' => $validated['email'],
                'avatar' => $avatarPath,
            ]);

            $teacher->update([
                'nip' => $validated['nip'],
                'name' => $validated['name'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'phone' => $validated['phone'],
                'status' => $validated['status'],
            ]);
        });

        toastr()->success('Berhasil memperbarui data guru');

        return redirect()->route('teachers.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->filled('ids')) {
            $ids = (array) $request->input('ids');
            $teachers = Teacher::with('user')->whereIn('id', $ids)->get();
            foreach ($teachers as $teacher) {
                if ($teacher->user?->avatar && File::exists(public_path($teacher->user->avatar))) {
                    File::delete(public_path($teacher->user->avatar));
                }
                $teacher->user?->delete();
            }
            toastr()->success('Berhasil menghapus '.count($ids).' data guru');

            return back();
        }

        $teacher = Teacher::with('user')->findOrFail($id);
        if ($teacher->user?->avatar && File::exists(public_path($teacher->user->avatar))) {
            File::delete(public_path($teacher->user->avatar));
        }
        $teacher->user?->delete();
        toastr()->success('Berhasil menghapus data guru');

        return back();
    }
}
