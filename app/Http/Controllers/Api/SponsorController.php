<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sponsor;
use App\Services\MediaCompressor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SponsorController extends Controller
{
    private function transform(Sponsor $s, $forPublic = false): array
    {
        $data = [
            'id'           => $s->id,
            'type'         => Str::startsWith($s->file_type, 'video') ? 'video' : 'image',
            'file_path'    => $s->file_path,
            'file_name'    => $s->file_name,
            'duration'     => $s->duration,
            'isActive'     => (bool) $s->is_active,
            'created_at'   => $s->created_at,
        ];

        // ✅ KALAU UNTUK ADMIN (DASHBOARD), TAMBAHKAN TITLE & SPONSOR_NAME
        if (!$forPublic) {
            $data['title'] = $s->title;
            $data['sponsor_name'] = $s->sponsor_name;
        }

        return $data;
    }

    /**
     * Aturan: hanya boleh 1 iklan yang aktif dalam satu waktu.
     * Nonaktifkan semua iklan lain selain $exceptId.
     */
    private function deactivateOthers($exceptId = null): void
    {
        Sponsor::where('is_active', true)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->update(['is_active' => false]);
    }

    public function index()
    {
        $sponsors = Sponsor::orderByDesc('created_at')->get();
        // ✅ UNTUK ADMIN (forPublic = false) → DENGAN title & sponsor_name
        return response()->json(['success' => true, 'data' => $sponsors->map(fn ($s) => $this->transform($s, false))]);
    }

    public function show($id)
    {
        $sponsor = Sponsor::findOrFail($id);
        // ✅ UNTUK ADMIN (forPublic = false) → DENGAN title & sponsor_name
        return response()->json(['success' => true, 'data' => $this->transform($sponsor, false)]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'        => 'required|string|max:255',
            'sponsor_name' => 'required|string|max:255',
            'duration'     => 'required|integer|min:1|max:60',
            'file'         => 'required|file|mimes:jpg,jpeg,png,gif,mp4,mov,avi|max:51200',
            'is_active'    => 'nullable|in:0,1',
        ]);

        $file = $request->file('file');
        $media = MediaCompressor::store($file, 'sponsors');
        $wantsActive = $request->boolean('is_active', true);

        $sponsor = DB::transaction(function () use ($request, $media, $wantsActive) {
            // Hanya 1 iklan boleh aktif: kalau iklan baru ini aktif, nonaktifkan yang lain dulu.
            if ($wantsActive) {
                $this->deactivateOthers();
            }

            return Sponsor::create([
                'title'        => $request->title,
                'sponsor_name' => $request->sponsor_name,
                'duration'     => $request->duration,
                'is_active'    => $wantsActive,
                'file_path'    => $media['file_path'],
                'file_type'    => $media['file_type'],
                'file_name'    => $media['file_name'],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Iklan berhasil ditambahkan',
            'data'    => $this->transform($sponsor, false),
        ]);
    }

    public function update(Request $request, $id)
    {
        $sponsor = Sponsor::findOrFail($id);

        $request->validate([
            'title'        => 'required|string|max:255',
            'sponsor_name' => 'required|string|max:255',
            'duration'     => 'required|integer|min:1|max:60',
            'file'         => 'nullable|file|mimes:jpg,jpeg,png,gif,mp4,mov,avi|max:51200',
            'is_active'    => 'nullable|in:0,1',
        ]);

        $wantsActive = $request->boolean('is_active', true);

        $data = [
            'title'        => $request->title,
            'sponsor_name' => $request->sponsor_name,
            'duration'     => $request->duration,
            'is_active'    => $wantsActive,
        ];

        if ($request->hasFile('file')) {
            if ($sponsor->file_path) {
                MediaCompressor::delete($sponsor->file_path);
            }
            $file = $request->file('file');
            $media = MediaCompressor::store($file, 'sponsors');
            $data['file_path'] = $media['file_path'];
            $data['file_type'] = $media['file_type'];
            $data['file_name'] = $media['file_name'];
        }

        DB::transaction(function () use ($sponsor, $data, $wantsActive) {
            // Hanya 1 iklan boleh aktif: kalau iklan ini diaktifkan, nonaktifkan yang lain dulu.
            if ($wantsActive) {
                $this->deactivateOthers($sponsor->id);
            }
            $sponsor->update($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Iklan berhasil diupdate',
            'data'    => $this->transform($sponsor->fresh(), false),
        ]);
    }

    public function destroy($id)
    {
        $sponsor = Sponsor::findOrFail($id);
        if ($sponsor->file_path) {
            MediaCompressor::delete($sponsor->file_path);
        }
        $sponsor->delete();

        return response()->json(['success' => true, 'message' => 'Iklan berhasil dihapus']);
    }

    public function toggle($id)
    {
        $sponsor = Sponsor::findOrFail($id);
        $willBeActive = ! $sponsor->is_active;

        DB::transaction(function () use ($sponsor, $willBeActive) {
            // Hanya 1 iklan boleh aktif: kalau iklan ini baru diaktifkan, nonaktifkan yang lain dulu.
            if ($willBeActive) {
                $this->deactivateOthers($sponsor->id);
            }
            $sponsor->is_active = $willBeActive;
            $sponsor->save();
        });

        return response()->json(['success' => true, 'data' => ['isActive' => (bool) $sponsor->is_active]]);
    }

    // ==========================================
    // ✅ UNTUK CAPTIVE PORTAL (PUBLIC)
    //    TANPA title & sponsor_name
    // ==========================================
    public function active()
    {
        $sponsors = Sponsor::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>', now()))
            ->get();

        // ✅ forPublic = TRUE → TANPA title & sponsor_name
        return response()->json(['success' => true, 'data' => $sponsors->map(fn ($s) => $this->transform($s, true))]);
    }

    // ==========================================
    // ✅ UNTUK DASHBOARD ADMIN
    //    DENGAN title & sponsor_name
    // ==========================================
    public function activeForAdmin()
    {
        $sponsors = Sponsor::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>', now()))
            ->get();

        // ✅ forPublic = FALSE → DENGAN title & sponsor_name
        return response()->json(['success' => true, 'data' => $sponsors->map(fn ($s) => $this->transform($s, false))]);
    }

    public function getFile($id)
    {
        $sponsor = Sponsor::findOrFail($id);
        $path = storage_path('app/public/' . $sponsor->file_path);

        if (! file_exists($path)) {
            abort(404);
        }
        return response()->file($path);
    }
}