<?php

namespace App\Http\Controllers\Admin;

use App\Exports\TemplateSiswaExport;
use App\Http\Controllers\Controller;
use App\Imports\SiswaImport;
use App\Services\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class StudentImportController extends Controller
{
    public function __construct(private StudentImportService $service)
    {
    }

    public function form(): View
    {
        return view('admin.students.import');
    }

    public function template()
    {
        return Excel::download(new TemplateSiswaExport, 'template-import-siswa.xlsx');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'extensions:xlsx,csv', 'max:2048']],
            ['file.extensions' => 'File harus .xlsx atau .csv.']
        );

        try {
            $sheet = Excel::toArray(new SiswaImport, $request->file('file'))[0] ?? [];
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'File tidak bisa dibaca.');
        }

        $rows = [];
        foreach ($sheet as $i => $row) {
            if (collect($row)->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty()) {
                $rows[$i + 2] = $row; // nomor baris sesuai di Excel
            }
        }

        if ($rows === []) {
            return back()->with('error', 'File tidak berisi data.');
        }

        if (count($rows) > 1000) {
            return back()->with('error', 'Maksimal 1.000 baris per file.');
        }

        $kurang = array_diff(['nisn', 'nama_siswa', 'jenis_kelamin', 'kelas', 'kode_ekskul'], array_keys(reset($rows)));

        if ($kurang !== []) {
            return back()->with('error', 'Kolom tidak ditemukan: '.implode(', ', $kurang).'. Gunakan template.');
        }

        $token = (string) Str::uuid();
        $request->session()->put('import_siswa', ['token' => $token, 'rows' => $rows]);

        return view('admin.students.import-preview', [
            'hasil' => $this->service->analisis($rows),
            'token' => $token,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $simpanan = $request->session()->pull('import_siswa');

        if (! $simpanan || $simpanan['token'] !== $request->input('token')) {
            return redirect()->route('admin.students.import.form')
                ->with('error', 'Pratinjau sudah kedaluwarsa. Upload ulang file.');
        }

        set_time_limit(120);
        $r = $this->service->simpan($simpanan['rows']);

        return redirect()->route('admin.students.index')->with(
            'success',
            "Import selesai: {$r['baru']} siswa baru, {$r['diperbarui']} diperbarui, "
            ."{$r['keanggotaan']} keanggotaan ditambahkan, {$r['gagal']} gagal."
        );
    }
}
