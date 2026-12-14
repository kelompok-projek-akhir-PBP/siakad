<?php

namespace App\Http\Controllers\BulkImport;

use App\Http\Controllers\Controller;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public function index(): View
    {
        $majors = Major::where('is_active', true)->orderBy('name')->get();

        return view('pages.master-data.student.import', compact('majors'));
    }

    public function template(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_siswa.csv"',
        ];

        $columns = ['nis', 'email', 'name', 'gender', 'birth_place', 'birth_date', 'phone'];
        $example = ['20260001', 'siswa1@example.com', 'Budi Santoso', 'L', 'Jakarta', '2008-05-14', '081234567890'];

        return response()->stream(function () use ($columns, $example) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $columns);
            fputcsv($handle, $example);
            fclose($handle);
        }, 200, $headers);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'major_id' => ['required', 'exists:majors,id'],
            'status' => ['required', 'in:aktif,lulus,tidak_aktif'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');

        if ($handle === false) {
            toastr()->error('Gagal membaca file CSV.');

            return back();
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            toastr()->error('File CSV kosong atau format tidak valid.');

            return back();
        }

        $header = array_map(fn ($col) => strtolower(trim((string) $col)), $header);
        $requiredColumns = ['nis', 'email', 'name', 'gender', 'birth_place', 'birth_date', 'phone'];

        foreach ($requiredColumns as $col) {
            if (! in_array($col, $header, true)) {
                fclose($handle);
                toastr()->error("Kolom '{$col}' tidak ditemukan di header CSV.");

                return back();
            }
        }

        $rows = [];
        $lineNumber = 1;

        while (($data = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($data) !== count($header)) {
                fclose($handle);
                toastr()->error("Jumlah kolom pada baris {$lineNumber} tidak sesuai.");

                return back();
            }

            $row = array_combine($header, array_map('trim', $data));
            $row['gender'] = strtoupper($row['gender'] ?? '');
            $rows[] = [
                'line' => $lineNumber,
                'data' => $row,
            ];
        }

        fclose($handle);

        if (empty($rows)) {
            toastr()->error('Tidak ada data siswa untuk diimport.');

            return back();
        }

        $seenNis = [];
        $seenEmails = [];

        foreach ($rows as $entry) {
            $line = $entry['line'];
            $row = $entry['data'];

            if (isset($seenNis[$row['nis']])) {
                $msg = "Baris {$line} (NIS: {$row['nis']}): NIS duplikat di dalam file CSV (sama dengan baris {$seenNis[$row['nis']]}).";
                toastr()->error($msg);

                return back()->withInput()->withErrors(['file' => $msg]);
            }
            $seenNis[$row['nis']] = $line;

            $emailKey = strtolower($row['email']);
            if (isset($seenEmails[$emailKey])) {
                $msg = "Baris {$line} (Email: {$row['email']}): Email duplikat di dalam file CSV (sama dengan baris {$seenEmails[$emailKey]}).";
                toastr()->error($msg);

                return back()->withInput()->withErrors(['file' => $msg]);
            }
            $seenEmails[$emailKey] = $line;

            $validator = Validator::make($row, [
                'nis' => ['required', 'string', 'max:50', 'unique:students,nis', 'unique:users,name'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'name' => ['required', 'string', 'max:255'],
                'gender' => ['required', 'in:L,P'],
                'birth_place' => ['required', 'string', 'max:255'],
                'birth_date' => ['required', 'date'],
                'phone' => ['required', 'string', 'max:30'],
            ]);

            if ($validator->fails()) {
                $firstError = $validator->errors()->first();
                $identifier = $row['nis'] !== '' ? "NIS: {$row['nis']}" : 'NIS kosong';
                $msg = "Baris {$line} ({$identifier}): {$firstError}";
                toastr()->error($msg);

                return back()->withInput()->withErrors(['file' => $msg]);
            }
        }

        try {
            DB::transaction(function () use ($rows, $validated) {
                foreach ($rows as $entry) {
                    $row = $entry['data'];

                    $user = User::create([
                        'name' => $row['nis'],
                        'email' => $row['email'],
                        'password' => $row['phone'],
                        'avatar' => null,
                    ]);
                    $user->assignRole('student');

                    Student::create([
                        'user_id' => $user->id,
                        'nis' => $row['nis'],
                        'name' => $row['name'],
                        'gender' => $row['gender'],
                        'birth_place' => $row['birth_place'],
                        'birth_date' => $row['birth_date'],
                        'phone' => $row['phone'],
                        'major_id' => $validated['major_id'],
                        'status' => $validated['status'],
                    ]);
                }
            });
        } catch (\Throwable $e) {
            $msg = 'Import dibatalkan karena terjadi kesalahan database: '.$e->getMessage();
            toastr()->error($msg);

            return back()->withInput()->withErrors(['file' => $msg]);
        }

        toastr()->success('Berhasil mengimport '.count($rows).' data siswa.');

        return redirect()->route('students.index');
    }
}
