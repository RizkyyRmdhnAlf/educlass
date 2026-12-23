<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Attachment;
use App\Models\Course;
use App\Models\Material;
use App\Support\Notifier;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Materi dan pengumuman kelas. */
class ContentController extends Controller
{
    public function createMaterial(Course $course)
    {
        $this->authorize('manage', $course);

        return $this->materialForm(new Material(['course_id' => $course->id]), $course);
    }

    public function editMaterial(Material $material)
    {
        $this->authorize('manage', $material);

        return $this->materialForm($material, $material->course);
    }

    private function materialForm(Material $material, Course $course)
    {
        return view('teacher.material-form', ['material' => $material, 'course' => $course->load('subject', 'classroom'), 'maxMb' => Uploads::limitMb(), 'types' => Uploads::types()]);
    }

    public function storeMaterial(Request $request, Course $course)
    {
        $this->authorize('manage', $course);

        return $this->saveMaterial($request, new Material(['course_id' => $course->id]));
    }

    public function updateMaterial(Request $request, Material $material)
    {
        $this->authorize('manage', $material);

        return $this->saveMaterial($request, $material);
    }

    private function saveMaterial(Request $request, Material $material)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:50000'],
            'link' => ['nullable', 'url:http,https', 'max:1000'],
            'files' => ['nullable', 'array', 'max:5'], 'files.*' => Uploads::rules(),
            'remove' => ['nullable', 'array'], 'remove.*' => ['integer'],
            'publish' => ['nullable', 'boolean'],
        ]);

        $first = false;
        DB::transaction(function () use ($request, $material, $data, &$first) {
            $first = $request->boolean('publish') && ! $material->published_at;
            $material->fill(['title' => $data['title'], 'body' => $data['body'] ?? null, 'link' => $data['link'] ?? null,
                'published_at' => $request->boolean('publish') ? ($material->published_at ?? now()) : null])->save();
            foreach ($request->file('files', []) as $file) {
                Uploads::attach($material, $file, $request->user()->id);
            }
        });
        if ($material->exists && ! empty($data['remove'])) {
            Attachment::whereMorphedTo('attachable', $material)->whereIn('id', $data['remove'])->get()->each(fn ($a) => Uploads::delete($a));
        }
        if ($first) {
            $course = $material->course()->with('subject')->first();
            Notifier::toClasses([$course->class_id], 'materi', "Materi baru: {$material->title}", $course->subject->name, route('student.materials.show', $material, false));
        }

        return redirect()->route('teacher.courses.show', [$material->course_id, 'tab' => 'materi'])
            ->with('ok', $material->published_at ? 'Materi diterbitkan.' : 'Materi disimpan sebagai draf. Siswa belum bisa melihatnya.');
    }

    public function destroyMaterial(Material $material)
    {
        $this->authorize('manage', $material);
        $material->attachments->each(fn ($a) => Uploads::delete($a));
        $course = $material->course_id;
        $material->delete();

        return redirect()->route('teacher.courses.show', [$course, 'tab' => 'materi'])->with('ok', 'Materi dihapus.');
    }

    public function storeAnnouncement(Request $request, Course $course)
    {
        $this->authorize('manage', $course);
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'body' => ['required', 'string', 'max:5000']]);
        $item = $course->announcements()->create($data + ['published_at' => now()]);
        Notifier::toClasses([$course->class_id], 'pengumuman', $item->title, $item->body, route('student.courses.show', $course, false).'#pengumuman');

        return redirect()->route('teacher.courses.show', [$course, 'tab' => 'pengumuman'])->with('ok', 'Pengumuman diterbitkan.');
    }

    public function destroyAnnouncement(Announcement $announcement)
    {
        $this->authorize('manage', $announcement);
        $announcement->delete();

        return back()->with('ok', 'Pengumuman dihapus.');
    }
}
