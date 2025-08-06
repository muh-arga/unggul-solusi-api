<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PelangganController extends Controller
{

    public function index()
    {
        try {
            $pelanggan = Pelanggan::all();
        } catch (\Throwable $th) {
            throw new Exception('Gagal mengambil data pelanggan: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Data pelanggan berhasil diambil',
            'data' => $pelanggan,
        ], 200);
    }

    public function show($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        return response()->json([
            'status' => true,
            'message' => 'Data pelanggan berhasil diambil',
            'data' => $pelanggan,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_pelanggan' => ['required', 'string', 'max:100', Rule::unique('pelanggan', 'id_pelanggan')],
            'nama' => ['required', 'string', 'max:255'],
            'domisili' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'string', 'in:Laki-Laki,Perempuan'],
        ]);

        $validated = $validator->validate();

        try {
            $pelanggan = Pelanggan::create([
                'id_pelanggan' => $validated['id_pelanggan'],
                'nama' => $validated['nama'],
                'domisili' => $validated['domisili'],
                'jenis_kelamin' => $validated['jenis_kelamin']
            ]);
        } catch (\Throwable $th) {
            throw new Exception('Gagal menyimpan data pelanggan: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Pelanggan berhasil ditambahkan',
            'data' => $pelanggan,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:255'],
            'domisili' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'string', 'in:Laki-Laki,Perempuan'],
        ]);

        $validated = $validator->validate();

        try {
            $pelanggan->update([
                'nama' => $validated['nama'],
                'domisili' => $validated['domisili'],
                'jenis_kelamin' => $validated['jenis_kelamin']
            ]);
        } catch (\Throwable $th) {
            throw new Exception('Gagal mengupdate data pelanggan: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Pelanggan berhasil diupdate',
            'data' => $pelanggan,
        ], 200);
    }

    public function destroy($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        try {
            $pelanggan->delete();
        } catch (\Throwable $th) {
            throw new Exception('Gagal menghapus data pelanggan: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Pelanggan berhasil dihapus',
        ], 200);
    }
}
