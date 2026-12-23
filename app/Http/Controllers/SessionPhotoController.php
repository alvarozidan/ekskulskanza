<?php

namespace App\Http\Controllers;

use App\Models\EkskulSession;
use App\Models\EkskulSessionPhoto;
use App\Services\SessionPhotoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SessionPhotoController extends Controller
{
    public function __construct(private SessionPhotoService $service)
    {
    }

    public function index(EkskulSession $ekskulSession): View
    {
        return view('sessions.photos', [
            'sesi' => $ekskulSession->load(['extracurricular', 'academicYear', 'photos']),
        ]);
    }

    public function store(Request $request, EkskulSession $ekskulSession): RedirectResponse
    {
        $request->validate(
            [
                'foto' => ['required', 'array', 'max:'.SessionPhotoService::MAKS_FOTO],
                'foto.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
            ],
            [
                'foto.*.uploaded' => 'Upload gagal, ukuran foto terlalu besar.',
                'foto.*.dimensions' => 'Resolusi foto terlalu besar (maksimal 8000px).',
            ],
            ['foto' => 'Foto', 'foto.*' => 'Foto']
        );

        try {
            $this->service->upload($ekskulSession, $request->file('foto'), $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Foto berhasil diupload.');
    }

    public function show(EkskulSession $ekskulSession, EkskulSessionPhoto $photo)
    {
        abort_unless((int) $photo->session_id === $ekskulSession->id, 404);

        $path = Storage::disk('local')->path($photo->path);
        abort_unless(is_file($path), 404);

        return response()->file($path);
    }

    public function destroy(EkskulSession $ekskulSession, EkskulSessionPhoto $photo): RedirectResponse
    {
        abort_unless((int) $photo->session_id === $ekskulSession->id, 404);

        try {
            $this->service->delete($photo);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Foto dihapus.');
    }
}
