<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Departemen;

class DepartemenController extends Controller
{

     public function index()
    {
        return response()->json(Departemen::orderByDesc('id_departemen')->get());
    }

    public function store(Request $request){
         $validated = $request->validate([
            'nama_departemen' => ['required', 'string', 'max:255'],
        ]);

        $departemen = Departemen::create($validated);

        if ($request->expectsJson()) {
            return response()->json($departemen, 201);
        }

        return redirect()
            ->route('hrd.data-karyawan')
            ->with('success', 'Departemen berhasil ditambahkan');
    }

    public function update(Request $request, $id){
        $validated = $request->validate([
            'nama_departemen' => ['required', 'string', 'max:255'],
        ]);

        $departemen = Departemen::findOrFail($id);
        $departemen->update($validated);

        if ($request->expectsJson()) {
            return response()->json($departemen, 200);
        }

        return redirect()
            ->route('hrd.data-karyawan')
            ->with('success', 'Departemen berhasil diperbarui');
    }

        public function destroy($id)
    {
        $departemen = Departemen::findOrFail($id);
        $departemen->delete();

        if (request()->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->back()->with('success', 'Departemen berhasil dihapus');
    }

}
