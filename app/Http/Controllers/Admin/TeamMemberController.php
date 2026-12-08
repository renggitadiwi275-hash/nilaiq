<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use Illuminate\Http\Request;

/**
 * Halaman Tim Pengembang: identitas tiap anggota dikelola dari sini
 * tanpa perlu mengubah source code.
 */
class TeamMemberController extends Controller
{
    public function index()
    {
        $members = TeamMember::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.team.index', compact('members'));
    }

    public function create()
    {
        return view('admin.team.form', ['member' => new TeamMember(['sort_order' => TeamMember::max('sort_order') + 1])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $member = new TeamMember(collect($data)->except('photo')->all());

        if ($request->hasFile('photo')) {
            $member->photo_path = $this->storePublicFile($request->file('photo'), 'team');
        }
        $member->save();

        return redirect()->route('admin.tim-pengembang.index')->with('celebrate', 'Anggota '.$member->name.' berhasil ditambahkan.');
    }

    public function edit(TeamMember $teamMember)
    {
        return view('admin.team.form', ['member' => $teamMember]);
    }

    public function update(Request $request, TeamMember $teamMember)
    {
        $data = $this->validated($request);
        $teamMember->fill(collect($data)->except('photo')->all());

        if ($request->hasFile('photo')) {
            $this->deletePublicFile($teamMember->photo_path);
            $teamMember->photo_path = $this->storePublicFile($request->file('photo'), 'team');
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePublicFile($teamMember->photo_path);
            $teamMember->photo_path = null;
        }
        $teamMember->save();

        return redirect()->route('admin.tim-pengembang.index')->with('success', 'Data '.$teamMember->name.' berhasil diperbarui.');
    }

    public function destroy(TeamMember $teamMember)
    {
        $this->deletePublicFile($teamMember->photo_path);
        $teamMember->delete();

        return back()->with('success', 'Anggota tim telah dihapus.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nim' => ['required', 'string', 'max:30'],
            'responsibility' => ['required', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [], ['name' => 'nama lengkap', 'nim' => 'NIM', 'responsibility' => 'tugas/tanggung jawab', 'photo' => 'foto', 'sort_order' => 'urutan']);
    }
}
