<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BarangController extends Controller
{
    public function index()
    {
        try {
            $barang = Barang::all();
        } catch (\Throwable $th) {
            throw new Exception('Gagal mengambil data barang: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data barang',
            'data' => $barang,
        ], 200);
    }

    public function show($id)
    {
        $barang = Barang::findOrFail($id);

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data barang',
            'data' => $barang,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode' => ['required', 'string', 'max:100', Rule::unique('barang', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'decimal:0,2'],
        ]);

        $validated = $validator->validate();

        try {
            $barang = Barang::create([
                'kode' => $validated['kode'],
                'nama' => $validated['nama'],
                'kategori' => $validated['kategori'],
                'harga' => $validated['harga'],
            ]);
        } catch (\Throwable $th) {
            throw new Exception('Gagal menyimpan data barang: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Barang berhasil ditambahkan',
            'data' => $barang,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $barang = Barang::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'decimal:0,2'],
        ]);

        $validated = $validator->validate();

        try {
            $barang->update([
                'nama' => $validated['nama'],
                'kategori' => $validated['kategori'],
                'harga' => $validated['harga'],
            ]);
        } catch (\Throwable $th) {
            throw new Exception('Gagal mengupdate data barang: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Barang berhasil diupdate',
            'data' => $barang,
        ], 200);
    }

    public function destroy($id)
    {
        $barang = Barang::findOrFail($id);

        try {
            $barang->delete();
        } catch (\Throwable $th) {
            throw new Exception('Gagal menghapus data barang: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Barang berhasil dihapus',
        ], 200);
    }
}
