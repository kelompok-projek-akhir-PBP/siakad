<?php

namespace App\Http\Controllers\BulkImport;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherImportController extends Controller
{
    public function index(): View
    {
        return view('pages.master-data.teacher.import');
    }

    public function template(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_guru.csv"',
        ];

        $columns = ['nip', 'email', 'name', 'gender', 'birth_place', 'birth_date', 'phone'];
        $example = ['198501012010011001', 'guru1@example.com', 'Siti Aminah', 'P', 'Bandung', '1985-01-01', '081234567890'];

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
            'status' => ['required', 'in:aktif,tidak aktif'],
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
        $requiredColumns = ['nip', 'email', 'name', 'gender', 'birth_place', 'birth_date', 'phone'];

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
            toastr()->error('Tidak ada data guru untuk diimport.');

            return back();
        }

        $seenNip = [];
        $seenEmails = [];

        foreach ($rows as $entry) {
            $line = $entry['line'];
            $row = $entry['data'];

            if (isset($seenNip[$row['nip']])) {
                $msg = "Baris {$line} (NIP: {$row['nip']}): NIP duplikat di dalam file CSV (sama dengan baris {$seenNip[$row['nip']]}).";
                toastr()->error($msg);

                return back()->withInput()->withErrors(['file' => $msg]);
            }
            $seenNip[$row['nip']] = $line;

            $emailKey = strtolower($row['email']);
            if (isset($seenEmails[$emailKey])) {
                $msg = "Baris {$line} (Email: {$row['email']}): Email duplikat di dalam file CSV (sama dengan baris {$seenEmails[$emailKey]}).";
                toastr()->error($msg);

                return back()->withInput()->withErrors(['file' => $msg]);
            }
            $seenEmails[$emailKey] = $line;

            $validator = Validator::make($row, [
                'nip' => ['required', 'string', 'max:50', 'unique:teachers,nip', 'unique:users,name'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'name' => ['required', 'string', 'max:255'],
                'gender' => ['required', 'in:L,P'],
                'birth_place' => ['required', 'string', 'max:255'],
                'birth_date' => ['required', 'date'],
                'phone' => ['required', 'string', 'max:30'],
            ]);

            if ($validator->fails()) {
                $firstError = $validator->errors()->first();
                $identifier = $row['nip'] !== '' ? "NIP: {$row['nip']}" : 'NIP kosong';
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
                        'name' => $row['nip'],
                        'email' => $row['email'],
                        'password' => $row['phone'],
                        'avatar' => null,
                    ]);
                    $user->assignRole('teacher');

                    Teacher::create([
                        'user_id' => $user->id,
                        'nip' => $row['nip'],
                        'name' => $row['name'],
                        'gender' => $row['gender'],
                        'birth_place' => $row['birth_place'],
                        'birth_date' => $row['birth_date'],
                        'phone' => $row['phone'],
                        'status' => $validated['status'],
                    ]);
                }
            });
        } catch (\Throwable $e) {
            $msg = 'Import dibatalkan karena terjadi kesalahan database: '.$e->getMessage();
            toastr()->error($msg);

            return back()->withInput()->withErrors(['file' => $msg]);
        }

        toastr()->success('Berhasil mengimport '.count($rows).' data guru.');

        return redirect()->route('teachers.index');
    }
}
