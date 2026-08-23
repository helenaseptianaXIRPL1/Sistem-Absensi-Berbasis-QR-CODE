<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jabatan;

class JabatanController extends Controller
{
        public function index()
    {
        return response()->json(Jabatan::orderByDesc('id_jabatan')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_jabatan' => ['required', 'string', 'max:255'],
            'gaji_pokok' => ['required', 'integer', 'min:0'],
        ]);

        $jabatan = Jabatan::create($validated);

        if ($request->expectsJson()) {
            return response()->json($jabatan, 201);
        }

        return redirect()
            ->route('hrd.data-karyawan')
            ->with('success', 'Jabatan berhasil ditambahkan');
    }

        public function update(Request $request, $id){
        $validated = $request->validate([
            'nama_jabatan' => ['required', 'string', 'max:255'],
            'gaji_pokok' => ['required', 'integer', 'min:0'],
        ]);

        $jabatan = Jabatan::findOrFail($id);
        $jabatan->update($validated);

        if ($request->expectsJson()) {
            return response()->json($jabatan, 200);
        }

        return redirect()
            ->route('hrd.data-karyawan')
            ->with('success', 'Jabatan berhasil diperbarui');
    }

        public function destroy($id)
    {   
        $jabatan = Jabatan::findOrFail($id);
        $jabatan->delete();

        if (request()->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->back()->with('success', 'Jabatan berhasil dihapus');
    }


}
