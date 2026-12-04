<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\Student\StudentStoreRequest;
use App\Http\Requests\MasterData\Student\StudentUpdateRequest;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));

        $majors = Major::where('is_active', true)->orderBy('name')->get();

        $students = Student::with(['major', 'user'])
            ->when($request->input('major_id'), function ($query, $majorId) {
                $query->where('major_id', $majorId);
            })
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('nis', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('pages.master-data.student.index', compact('students', 'majors'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $majors = Major::where('is_active', true)->orderBy('name')->get();

        return view('pages.master-data.student.create', compact('majors'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StudentStoreRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $avatarPath = null;
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $filename = uniqid('student_').'.'.$file->getClientOriginalExtension();
                $file->move(public_path('uploads/avatars/students'), $filename);
                $avatarPath = 'uploads/avatars/students/'.$filename;
            }

            $user = User::create([
                'name' => $validated['nis'],
                'email' => $validated['email'],
                'password' => $validated['phone'],
                'avatar' => $avatarPath,
            ]);
            $user->assignRole('student');

            Student::create([
                'user_id' => $user->id,
                'nis' => $validated['nis'],
                'name' => $validated['name'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'phone' => $validated['phone'],
                'major_id' => $validated['major_id'],
                'status' => $validated['status'],
            ]);
        });

        toastr()->success('Berhasil menambahkan data siswa');

        return redirect()->route('students.index');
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
        $student = Student::with('user')->findOrFail($id);
        $majors = Major::where('is_active', true)->orderBy('name')->get();

        return view('pages.master-data.student.edit', compact('student', 'majors'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StudentUpdateRequest $request, string $id)
    {
        $validated = $request->validated();
        $student = Student::with('user')->findOrFail($id);

        DB::transaction(function () use ($request, $validated, $student) {
            $user = $student->user;
            $avatarPath = $user->avatar;

            if ($request->hasFile('avatar')) {
                if ($avatarPath && File::exists(public_path($avatarPath))) {
                    File::delete(public_path($avatarPath));
                }

                $file = $request->file('avatar');
                $filename = uniqid('student_').'.'.$file->getClientOriginalExtension();
                $file->move(public_path('uploads/avatars/students'), $filename);
                $avatarPath = 'uploads/avatars/students/'.$filename;
            }

            $user->update([
                'name' => $validated['nis'],
                'email' => $validated['email'],
                'avatar' => $avatarPath,
            ]);

            $student->update([
                'nis' => $validated['nis'],
                'name' => $validated['name'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'phone' => $validated['phone'],
                'major_id' => $validated['major_id'],
                'status' => $validated['status'],
            ]);
        });

        toastr()->success('Berhasil memperbarui data siswa');

        return redirect()->route('students.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->filled('ids')) {
            $ids = (array) $request->input('ids');
            $students = Student::with('user')->whereIn('id', $ids)->get();
            foreach ($students as $student) {
                if ($student->user?->avatar && File::exists(public_path($student->user->avatar))) {
                    File::delete(public_path($student->user->avatar));
                }
                $student->user?->delete();
            }
            toastr()->success('Berhasil menghapus '.count($ids).' data siswa');

            return back();
        }

        $student = Student::with('user')->findOrFail($id);
        if ($student->user?->avatar && File::exists(public_path($student->user->avatar))) {
            File::delete(public_path($student->user->avatar));
        }
        $student->user?->delete();
        toastr()->success('Berhasil menghapus data siswa');

        return back();
    }
}
