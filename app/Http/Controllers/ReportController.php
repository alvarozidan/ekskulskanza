<?php

namespace App\Http\Controllers;

use App\Enums\JenisLaporan;
use App\Exports\LaporanExport;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportService $service)
    {
    }

    public function index(Extracurricular $extracurricular): View
    {
        $daftarPeriode = AcademicYear::orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();

        $jenisOptions = collect(JenisLaporan::cases())
            ->filter(fn ($j) => $j !== JenisLaporan::Nilai || Gate::allows('kelolaNilai', $extracurricular))
            ->mapWithKeys(fn ($j) => [$j->value => $j->label()])
            ->all();

        return view('reports.index', [
            'ekskul' => $extracurricular,
            'periodeOptions' => $daftarPeriode->mapWithKeys(fn ($p) => [$p->id => $p->label()])->all(),
            'periodeAktifId' => $daftarPeriode->firstWhere('is_active', true)?->id,
            'jenisOptions' => $jenisOptions,
        ]);
    }

    public function download(Request $request, Extracurricular $extracurricular)
    {
        $input = $request->validate([
            'periode' => ['required', 'integer', 'exists:academic_years,id'],
            'jenis' => ['required', Rule::enum(JenisLaporan::class)],
            'format' => ['required', 'in:excel,pdf'],
        ]);

        $jenis = JenisLaporan::from($input['jenis']);

        if ($jenis === JenisLaporan::Nilai) {
            Gate::authorize('kelolaNilai', $extracurricular);
        }

        $periode = AcademicYear::findOrFail($input['periode']);
        $data = $this->service->susun($extracurricular, $periode, $jenis);

        $namaFile = Str::slug(implode(' ', [
            'laporan', $jenis->value, $extracurricular->kode_ekskul, str_replace('/', '-', $periode->label()),
        ]));

        if ($input['format'] === 'excel') {
            return Excel::download(
                new LaporanExport($data, $jenis->label(), $extracurricular->nama_ekskul, $periode->label()),
                $namaFile.'.xlsx'
            );
        }

        return Pdf::loadView('reports.pdf', [
            'data' => $data,
            'judul' => $jenis->label(),
            'ekskul' => $extracurricular->load('pembina'),
            'periode' => $periode,
        ])->setPaper('a4', 'portrait')->download($namaFile.'.pdf');
    }
}
