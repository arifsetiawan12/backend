<?php

namespace App\Http\Controllers;

use App\Models\Kas;
use App\Models\KasKeluar;
use App\Models\SaldoUser;
use App\Models\SaldoUser2210018;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasController extends Controller
{
    public function getDataKasMasuk(Request $request)
    {
        $user = $request->user();

        $data = Kas::where('jenis_2210018', 'masuk')
            ->where('iduser_2210018', $user->id)
            ->get();

        return response()->json([
            'data' => $data
        ]);
    }

    private function createNoTransaksiKasMasuk($tanggal)
    {
        $random = rand(1000, 99999);
        $tgl = date('dmY', strtotime($tanggal));
        return 'M' . $tgl . $random;
    }

    public function insertDataKasMasuk(Request $request)
    {
        $request->validate([
            'tgl' => 'required|date',
            'jmluang' => 'required|numeric',
            'ket' => 'required|string|max:255',
        ]);

        DB::beginTransaction();

        try {
            $user = $request->user();
            
            // Validate user exists
            if (!$user) {
                throw new \Exception('User tidak ditemukan atau token invalid');
            }

            // Generate nomor transaksi dengan unique check
            $noTrans = $this->createNoTransaksiKasMasuk($request->tgl);
            
            // Check if nomor transaksi already exists (very rare but possible)
            $attempts = 0;
            while (Kas::where('notrans_2210018', $noTrans)->exists() && $attempts < 5) {
                $noTrans = $this->createNoTransaksiKasMasuk($request->tgl);
                $attempts++;
            }

            if ($attempts >= 5) {
                throw new \Exception('Gagal membuat nomor transaksi unik, coba lagi');
            }

            // Create kas record
            $kasData = [
                'notrans_2210018'    => $noTrans,
                'tanggal_2210018'    => $request->tgl,
                'jumlahuang_2210018' => (float) $request->jmluang,
                'keterangan_2210018' => $request->ket,
                'jenis_2210018'      => 'masuk',
                'iduser_2210018'     => $user->id,
            ];

            $kas = Kas::create($kasData);

            // Ensure kas was created
            if (!$kas || !$kas->notrans_2210018) {
                throw new \Exception('Gagal membuat record kas masuk');
            }

            // Create or update saldo
            $saldo = SaldoUser2210018::firstOrCreate(
                ['iduser_2210018' => $user->id],
                ['jumlahsaldo_2210018' => 0]
            );
            
            $saldo->jumlahsaldo_2210018 += (float) $request->jmluang;
            $saldo->save();

            DB::commit();

            return response()->json([
                'message' => 'Data kas masuk berhasil ditambahkan',
                'data' => $kas
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('insertDataKasMasuk error: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'status' => 'error',
                'msg' => 'Gagal membuat kas masuk: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateDataKasMasuk(Request $request, $notrans)
    {
        $request->validate([
            'tgl' => 'required|date',
            'jmluang' => 'required|numeric',
            'ket' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $user = $request->user();

            $kas = Kas::where('notrans_2210018', $notrans)->firstOrFail();

            // ensure this is kas masuk and owned by user
            if ($kas->jenis_2210018 !== 'masuk' || $kas->iduser_2210018 != $user->id) {
                return response()->json(['status' => 'error', 'msg' => 'Not allowed'], 403);
            }

            $oldAmount = $kas->jumlahuang_2210018;

            $kas->tanggal_2210018 = $request->tgl;
            $kas->jumlahuang_2210018 = $request->jmluang;
            $kas->keterangan_2210018 = $request->ket;
            $kas->save();

            // update saldo with the difference
            $saldo = SaldoUser2210018::firstOrCreate(
                ['iduser_2210018' => $user->id],
                ['jumlahsaldo_2210018' => 0]
            );

            $diff = $request->jmluang - $oldAmount;
            $saldo->jumlahsaldo_2210018 += $diff;
            $saldo->save();

            DB::commit();

            return response()->json([
                'message' => 'Data kas masuk berhasil diperbarui',
                'data' => $kas
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'msg' => $e->getMessage()]);
        }
    }

    public function deleteDataKasMasuk(Request $request, $notrans)
    {
        DB::beginTransaction();
        try {
            $user = $request->user();

            $kas = Kas::where('notrans_2210018', $notrans)->firstOrFail();

            // ensure this is kas masuk and owned by user
            if ($kas->jenis_2210018 !== 'masuk' || $kas->iduser_2210018 != $user->id) {
                return response()->json(['status' => 'error', 'msg' => 'Not allowed'], 403);
            }

            $amount = $kas->jumlahuang_2210018;

            // subtract from saldo (allow negative balances; adjust policy if needed)
            $saldo = SaldoUser2210018::firstOrCreate(
                ['iduser_2210018' => $user->id],
                ['jumlahsaldo_2210018' => 0]
            );

            $saldo->jumlahsaldo_2210018 -= $amount;
            $saldo->save();

            $kas->delete();

            DB::commit();

            return response()->json(['message' => 'Data kas masuk berhasil dihapus']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'msg' => $e->getMessage()]);
        }
    }

    // =============================================
    // KAS KELUAR — List, Create, Update, Delete
    // =============================================

    public function getDataKasKeluar(Request $request)
    {
        $user = $request->user();

        // KasKeluar model automatically filters by jenis='keluar'
        $data = KasKeluar::where('iduser_2210018', $user->id)->get();

        return response()->json([
            'data' => $data
        ]);
    }

    private function createNoTransaksiKasKeluar($tanggal)
    {
        $random = rand(1000, 99999);
        $tgl = date('dmY', strtotime($tanggal));
        return 'K' . $tgl . $random;
    }

    public function insertDataKasKeluar(Request $request)
    {
        $request->validate([
            'tgl' => 'required|date',
            'jmluang' => 'required|numeric',
            'ket' => 'required|string|max:255',
        ]);

        DB::beginTransaction();

        try {
            $user = $request->user();
            
            // Validate user exists
            if (!$user) {
                throw new \Exception('User tidak ditemukan atau token invalid');
            }

            // Generate nomor transaksi dengan unique check
            $noTrans = $this->createNoTransaksiKasKeluar($request->tgl);
            
            // Check if nomor transaksi already exists
            $attempts = 0;
            while (KasKeluar::withoutGlobalScopes()->where('notrans_2210018', $noTrans)->exists() && $attempts < 5) {
                $noTrans = $this->createNoTransaksiKasKeluar($request->tgl);
                $attempts++;
            }

            if ($attempts >= 5) {
                throw new \Exception('Gagal membuat nomor transaksi unik, coba lagi');
            }

            // Create kas keluar record - jenis automatically set to 'keluar'
            $kas = KasKeluar::create([
                'notrans_2210018'    => $noTrans,
                'tanggal_2210018'    => $request->tgl,
                'jumlahuang_2210018' => (float) $request->jmluang,
                'keterangan_2210018' => $request->ket,
                'iduser_2210018'     => $user->id,
            ]);

            // Ensure kas was created
            if (!$kas || !$kas->notrans_2210018) {
                throw new \Exception('Gagal membuat record kas keluar');
            }

            // Create or update saldo
            $saldo = SaldoUser2210018::firstOrCreate(
                ['iduser_2210018' => $user->id],
                ['jumlahsaldo_2210018' => 0]
            );
            
            $saldo->jumlahsaldo_2210018 -= (float) $request->jmluang;
            $saldo->save();

            DB::commit();

            return response()->json([
                'message' => 'Data kas keluar berhasil ditambahkan',
                'data' => $kas
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('insertDataKasKeluar error: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'status' => 'error',
                'msg' => 'Gagal membuat kas keluar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateDataKasKeluar(Request $request, $notrans)
    {
        $request->validate([
            'tgl' => 'required|date',
            'jmluang' => 'required|numeric',
            'ket' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $user = $request->user();

            // Use withoutGlobalScopes to bypass the jenis filter temporarily for finding
            $kas = KasKeluar::withoutGlobalScopes()
                ->where('notrans_2210018', $notrans)
                ->where('jenis_2210018', 'keluar')
                ->firstOrFail();

            // ensure owned by user
            if ($kas->iduser_2210018 != $user->id) {
                return response()->json(['status' => 'error', 'msg' => 'Not allowed'], 403);
            }

            $oldAmount = $kas->jumlahuang_2210018;

            $kas->tanggal_2210018 = $request->tgl;
            $kas->jumlahuang_2210018 = $request->jmluang;
            $kas->keterangan_2210018 = $request->ket;
            $kas->save();

            // update saldo with the difference (reverse operation for keluar)
            $saldo = SaldoUser2210018::firstOrCreate(
                ['iduser_2210018' => $user->id],
                ['jumlahsaldo_2210018' => 0]
            );

            $diff = $oldAmount - $request->jmluang; // reverse: old - new (for keluar)
            $saldo->jumlahsaldo_2210018 += $diff;
            $saldo->save();

            DB::commit();

            return response()->json([
                'message' => 'Data kas keluar berhasil diperbarui',
                'data' => $kas
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'msg' => $e->getMessage()]);
        }
    }

    public function deleteDataKasKeluar(Request $request, $notrans)
    {
        DB::beginTransaction();
        try {
            $user = $request->user();

            // Use withoutGlobalScopes to bypass the jenis filter temporarily for finding
            $kas = KasKeluar::withoutGlobalScopes()
                ->where('notrans_2210018', $notrans)
                ->where('jenis_2210018', 'keluar')
                ->firstOrFail();

            // ensure owned by user
            if ($kas->iduser_2210018 != $user->id) {
                return response()->json(['status' => 'error', 'msg' => 'Not allowed'], 403);
            }

            $amount = $kas->jumlahuang_2210018;

            // add back to saldo (reverse the subtraction)
            $saldo = SaldoUser2210018::firstOrCreate(
                ['iduser_2210018' => $user->id],
                ['jumlahsaldo_2210018' => 0]
            );

            $saldo->jumlahsaldo_2210018 += $amount;
            $saldo->save();

            $kas->delete();

            DB::commit();

            return response()->json(['message' => 'Data kas keluar berhasil dihapus']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'msg' => $e->getMessage()]);
        }
    }
}
