<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\ItemPenjualan;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PenjualanController extends Controller
{
    public function index()
    {
        try {
            $penjualan = Penjualan::with(['pelanggan', 'itemPenjualan.barang'])->get();
        } catch (\Throwable $th) {
            throw new Exception('Gagal mengambil data penjualan: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data penjualan',
            'data' => $penjualan,
        ]);
    }

    public function show($id)
    {
        $penjualan = Penjualan::with(['pelanggan', 'itemPenjualan.barang'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data penjualan',
            'data' => $penjualan,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_nota' => ['required', 'string', 'max:100', Rule::unique('penjualan', 'id_nota')],
            'tanggal' => ['required', 'date', 'date_format:Y-m-d'],
            'kode_pelanggan' => ['required', Rule::exists('pelanggan', 'id_pelanggan')],
            'barang' => ['required', 'array'],
            'barang.*.kode_barang' => ['required', 'max:255', Rule::exists('barang', 'kode')],
            'barang.*.qty' => ['required', 'integer', 'min:1']

        ], [
            'barang.*.kode_barang.required' => 'The kode barang field is required at barang :position.',
            'barang.*.kode_barang.in' => 'The kode barang field is invalid at barang :position.',
            'barang.*.qty.required' => 'The qty field is required at barang :position.',
            'barang.*.qty.integer' => 'The qty field must be integer at barang :position.',
            'barang.*.qty.min' => 'The qty field must be greater than 0 at barang :position.',
        ]);

        $validated = $validator->validate();

        $pelanggan = Pelanggan::where('id_pelanggan', $validated['kode_pelanggan'])->first();
        if (!$pelanggan) {
            throw new NotFoundHttpException("Pelanggan not found with kode: {$validated['kode_pelanggan']}");
        }

        $itemPenjualans = [];
        $subtotal = 0;

        if (isset($validated['barang'])) {
            foreach ($validated['barang'] as $item) {
                $barang = Barang::where('kode', $item['kode_barang'])->first();
                if (!$barang) {
                    throw new NotFoundHttpException("Barang not found with kode: {$item['kode_barang']}");
                }

                $subtotal += $item['qty'] * $barang->harga;

                $itemPenjualans[] = [
                    'kode_barang' => $item['kode_barang'],
                    'qty' => $item['qty'],
                ];
            }
        }

        DB::beginTransaction();
        try {
            $penjualan = Penjualan::create([
                'id_nota' => $validated['id_nota'],
                'tgl' => $validated['tanggal'],
                'kode_pelanggan' => $pelanggan->id_pelanggan,
                'subtotal' => $subtotal
            ]);

            if (!empty($itemPenjualans)) {
                $penjualan->itemPenjualan()->createMany($itemPenjualans);
            }

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw new Exception('Gagal menyimpan data penjualan: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Penjualan berhasil ditambahkan',
            'data' => $penjualan->load('itemPenjualan'),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $penjualan = Penjualan::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'tanggal' => ['required', 'date', 'date_format:Y-m-d'],
                'kode_pelanggan' => ['required', 'max:255', Rule::exists('pelanggan', 'id_pelanggan')],
                'barang' => ['nullable', 'array'],
                'barang.*.kode_barang' => ['required', 'max:255', Rule::exists('barang', 'kode')],
                'barang.*.qty' => ['required', 'integer', 'min:1']
            ], [
                'barang.*.kode_barang.required' => 'The kode barang field is required at barang :position.',
                'barang.*.kode_barang.in' => 'The kode barang field is invalid at barang :position.',
                'barang.*.qty.required' => 'The qty field is required at barang :position.',
                'barang.*.qty.integer' => 'The qty field must be integer at barang :position.',
                'barang.*.qty.min' => 'The qty field must be greater than 0 at barang :position.',
            ]);

            $validated = $validator->validate();

            $pelanggan = Pelanggan::where('id_pelanggan', $validated['kode_pelanggan'])->first();
            if (!$pelanggan) {
                throw new NotFoundHttpException("Pelanggan not found with kode: {$validated['kode_pelanggan']}");
            }

            $itemPenjualans = [];
            $subtotal = 0;

            if (isset($validated['barang'])) {
                foreach ($validated['barang'] as $item) {
                    $barang = Barang::where('kode', $item['kode_barang'])->first();
                    if (!$barang) {
                        throw new NotFoundHttpException("Barang not found with kode: {$item['kode_barang']}");
                    }

                    $subtotal += $item['qty'] * $barang->harga;

                    $itemPenjualans[] = [
                        'kode_barang' => $item['kode_barang'],
                        'qty' => $item['qty'],
                    ];
                }
            }

            $penjualan->update([
                'tgl' => $validated['tanggal'],
                'kode_pelanggan' => $pelanggan->id_pelanggan,
            ]);


            if (!empty($itemPenjualans)) {
                ItemPenjualan::where('nota', $penjualan->id_nota)->delete();
                $penjualan->itemPenjualan()->createMany($itemPenjualans);
                $penjualan->update(['subtotal' => $subtotal]);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Data penjualan berhasil diupdate',
                'data' => $penjualan->load('itemPenjualan')
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }


    public function destroy($id)
    {
        $penjualan = Penjualan::findOrFail($id);

        DB::beginTransaction();
        try {
            $penjualan->itemPenjualan()->delete();
            $penjualan->delete();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw new Exception('Gagal menghapus data penjualan: ' . $th->getMessage());
        }

        return response()->json([
            'status' => true,
            'message' => 'Penjualan berhasil dihapus',
        ], 200);
    }
}
