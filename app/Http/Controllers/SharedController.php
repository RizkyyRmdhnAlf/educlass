<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SharedController extends Controller
{
    public function profile()
    {
        return view('shared.profile', ['user' => auth()->user()->load('student', 'teacher')]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);
        $user->update(['email' => $data['email'] ? Str::lower($data['email']) : null]);

        return back()->with('ok', 'Email disimpan.');
    }

    public function notifications()
    {
        return view('shared.notifications', ['items' => auth()->user()->inbox()->paginate(25)]);
    }

    public function openNotification(int $id)
    {
        $item = auth()->user()->inbox()->findOrFail($id);
        $item->read_at ?? $item->update(['read_at' => now()]);

        return redirect($item->url && str_starts_with($item->url, '/') && ! str_starts_with($item->url, '//') ? $item->url : route('notifications'));
    }

    public function readAll()
    {
        auth()->user()->inbox()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('ok', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function download(Attachment $attachment, Request $request)
    {
        $this->authorize('download', $attachment);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        $name = Uploads::cleanName($attachment->name);
        // Hanya PDF dan gambar yang boleh dibuka di browser; sisanya selalu diunduh.
        $inline = $request->boolean('lihat') && in_array($attachment->mime, ['application/pdf', 'image/png', 'image/jpeg'], true);

        return $disk->response($attachment->path, $name, [
            'Content-Type' => $inline ? $attachment->mime : 'application/octet-stream',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; sandbox",
        ], $inline ? 'inline' : 'attachment');
    }
}
