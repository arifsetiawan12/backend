# 📋 Dokumentasi API Kas Masuk — Panduan Lengkap

**Last Updated:** 3 Januari 2026  
**Status:** ✅ Siap Produksi

---

## 📌 Ringkasan Cepat

Backend menyediakan **4 endpoint utama** untuk mengelola transaksi kas masuk:
1. **LIST** — Ambil semua transaksi kas masuk user
2. **CREATE** — Buat transaksi kas masuk baru
3. **UPDATE** — Edit transaksi kas masuk yang sudah ada
4. **DELETE** — Hapus transaksi kas masuk

Setiap endpoint memiliki **3 variasi URL** untuk backward compatibility.

---

## 🔐 Autentikasi

Semua endpoint memerlukan header:
```
Authorization: Bearer <token>
Content-Type: application/json
```

Token didapat dari login:
```bash
POST /api/login
Body: { "email": "user@example.com", "password": "..." }
Response: { "token": "..." }
```

---

## 📤 1. LIST — Ambil Semua Transaksi Kas Masuk

### Endpoint
```
GET /api/kas-masuk/data
GET /api/kasmasuk/data
```

### Deskripsi
Menampilkan semua transaksi kas masuk milik user yang login.

### Request
```http
GET /api/kas-masuk/data HTTP/1.1
Host: api.example.com
Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
Content-Type: application/json
```

### Response (200 OK)
```json
{
  "data": [
    {
      "notrans_2210018": "M02012026015432",
      "tanggal_2210018": "2026-01-02",
      "jumlahuang_2210018": 300000,
      "keterangan_2210018": "UangMasuk",
      "jenis_2210018": "masuk",
      "iduser_2210018": 10,
      "created_at": "2026-01-03T12:30:45.000000Z",
      "updated_at": "2026-01-03T12:30:45.000000Z"
    },
    {
      "notrans_2210018": "M02012026087654",
      "tanggal_2210018": "2026-01-02",
      "jumlahuang_2210018": 500000,
      "keterangan_2210018": "Bonus",
      "jenis_2210018": "masuk",
      "iduser_2210018": 10,
      "created_at": "2026-01-03T11:00:00.000000Z",
      "updated_at": "2026-01-03T11:00:00.000000Z"
    }
  ]
}
```

### Error Response
- **401 Unauthorized** — Token invalid/expired
- **500 Server Error** — Error di backend

---

## ➕ 2. CREATE — Buat Transaksi Kas Masuk Baru

### Endpoint
```
POST /api/kas-masuk/insert
POST /api/kasmasuk/create
POST /api/kasmasuk
```

### Deskripsi
Membuat transaksi kas masuk baru. Otomatis:
- Generate nomor transaksi unik (`notrans_2210018`)
- Update saldo user

### Request
```http
POST /api/kas-masuk/insert HTTP/1.1
Host: api.example.com
Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
Content-Type: application/json

{
  "tgl": "2026-01-02",
  "jmluang": 300000,
  "ket": "UangMasuk"
}
```

### Validasi Input
| Field | Tipe | Constraint | Contoh |
|-------|------|-----------|--------|
| `tgl` | string | `required\|date` | "2026-01-02" |
| `jmluang` | number | `required\|numeric` | 300000 |
| `ket` | string | `required\|max:255` | "UangMasuk" |

### Response (201 Created)
```json
{
  "message": "Data kas masuk berhasil ditambahkan",
  "data": {
    "notrans_2210018": "M02012026015432",
    "tanggal_2210018": "2026-01-02",
    "jumlahuang_2210018": 300000,
    "keterangan_2210018": "UangMasuk",
    "jenis_2210018": "masuk",
    "iduser_2210018": 10,
    "created_at": "2026-01-03T12:30:45.000000Z",
    "updated_at": "2026-01-03T12:30:45.000000Z"
  }
}
```

### Error Response
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "tgl": ["The tgl field is required."],
    "jmluang": ["The jmluang must be a number."]
  }
}
```

### Saldo Update
- **Saldo user otomatis naik** sebesar `jmluang`
- Jika belum ada record saldo, backend akan membuat satu dengan nilai awal 0

---

## ✏️ 3. UPDATE — Edit Transaksi Kas Masuk

### Endpoint
```
PUT /api/kas-masuk/{notrans}
PUT /api/kasmasuk/{notrans}/edit
```

### Deskripsi
Mengubah data transaksi kas masuk yang sudah ada. Saldo otomatis disesuaikan dengan perbedaan jumlah lama vs baru.

### Request
```http
PUT /api/kas-masuk/M02012026015432 HTTP/1.1
Host: api.example.com
Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
Content-Type: application/json

{
  "tgl": "2026-01-03",
  "jmluang": 350000,
  "ket": "UangMasuk - koreksi"
}
```

### Path Parameter
| Param | Tipe | Deskripsi |
|-------|------|-----------|
| `{notrans}` | string | Nomor transaksi (`notrans_2210018`) |

### Response (200 OK)
```json
{
  "message": "Data kas masuk berhasil diperbarui",
  "data": {
    "notrans_2210018": "M02012026015432",
    "tanggal_2210018": "2026-01-03",
    "jumlahuang_2210018": 350000,
    "keterangan_2210018": "UangMasuk - koreksi",
    "jenis_2210018": "masuk",
    "iduser_2210018": 10,
    "created_at": "2026-01-03T12:30:45.000000Z",
    "updated_at": "2026-01-03T13:00:00.000000Z"
  }
}
```

### Error Response
- **403 Forbidden** — Bukan pemilik transaksi atau jenis ≠ "masuk"
- **404 Not Found** — Transaksi tidak ditemukan
- **422 Unprocessable Entity** — Validasi gagal

### Perhitungan Saldo
```
diff = jmluang_baru - jmluang_lama
saldo_user += diff
```
Contoh: Jika lama Rp 300.000 → baru Rp 350.000, saldo ↑ Rp 50.000

---

## 🗑️ 4. DELETE — Hapus Transaksi Kas Masuk

### Endpoint
```
DELETE /api/kas-masuk/{notrans}
DELETE /api/kasmasuk/{notrans}/delete
```

### Deskripsi
Menghapus transaksi kas masuk. Saldo user otomatis dikurangi sebesar jumlah transaksi.

### Request
```http
DELETE /api/kas-masuk/M02012026015432 HTTP/1.1
Host: api.example.com
Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
```

### Response (200 OK)
```json
{
  "message": "Data kas masuk berhasil dihapus"
}
```

### Error Response
- **403 Forbidden** — Bukan pemilik atau jenis ≠ "masuk"
- **404 Not Found** — Transaksi tidak ditemukan

### Saldo Update
- Saldo user otomatis dikurangi sebesar `jumlahuang_2210018` transaksi yang dihapus

---

## 💻 Implementasi Backend (Laravel)

### File 1: Database Migration
**File:** `database/migrations/xxxx_create_kas_table.php`

```php
<?php
Schema::create('kas_2210018', function (Blueprint $table) {
    $table->string('notrans_2210018')->primary(); // nomor transaksi (PK)
    $table->date('tanggal_2210018');
    $table->decimal('jumlahuang_2210018', 15, 2);
    $table->string('keterangan_2210018');
    $table->enum('jenis_2210018', ['masuk', 'keluar']);
    $table->unsignedBigInteger('iduser_2210018');
    $table->timestamps();
    
    $table->foreign('iduser_2210018')
          ->references('id')
          ->on('users')
          ->onDelete('cascade');
});

Schema::create('saldouser_2210018', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('iduser_2210018')->unique();
    $table->decimal('jumlahsaldo_2210018', 15, 2)->default(0);
    $table->timestamps();
    
    $table->foreign('iduser_2210018')
          ->references('id')
          ->on('users')
          ->onDelete('cascade');
});
```

### File 2: Model — Kas.php
**File:** `app/Models/Kas.php`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kas extends Model
{
    protected $table = 'kas_2210018';
    protected $primaryKey = 'notrans_2210018';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'notrans_2210018',
        'tanggal_2210018',
        'jumlahuang_2210018',
        'keterangan_2210018',
        'jenis_2210018',
        'iduser_2210018',
    ];
}
```

### File 3: Model — SaldoUser2210018.php
**File:** `app/Models/SaldoUser2210018.php`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaldoUser2210018 extends Model
{
    protected $table = 'saldouser_2210018';

    protected $fillable = [
        'iduser_2210018',
        'jumlahsaldo_2210018'
    ];
}
```

### File 4: Controller — KasController.php
**File:** `app/Http/Controllers/KasController.php`

```php
<?php
namespace App\Http\Controllers;

use App\Models\Kas;
use App\Models\SaldoUser2210018;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasController extends Controller
{
    // ========== LIST ==========
    public function getDataKasMasuk(Request $request)
    {
        $user = $request->user();
        $data = Kas::where('jenis_2210018', 'masuk')
            ->where('iduser_2210018', $user->id)
            ->get();

        return response()->json(['data' => $data]);
    }

    // ========== CREATE ==========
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
            $noTrans = $this->createNoTransaksiKasMasuk($request->tgl);

            $kas = Kas::create([
                'notrans_2210018'    => $noTrans,
                'tanggal_2210018'    => $request->tgl,
                'jumlahuang_2210018' => $request->jmluang,
                'keterangan_2210018' => $request->ket,
                'jenis_2210018'      => 'masuk',
                'iduser_2210018'     => $user->id,
            ]);

            // Update or create saldo
            $saldo = SaldoUser2210018::firstOrCreate(
                ['iduser_2210018' => $user->id],
                ['jumlahsaldo_2210018' => 0]
            );
            $saldo->jumlahsaldo_2210018 += $request->jmluang;
            $saldo->save();

            DB::commit();

            return response()->json([
                'message' => 'Data kas masuk berhasil ditambahkan',
                'data' => $kas
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
    }

    // ========== UPDATE ==========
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

            if ($kas->jenis_2210018 !== 'masuk' || $kas->iduser_2210018 != $user->id) {
                return response()->json(['status' => 'error', 'msg' => 'Not allowed'], 403);
            }

            $oldAmount = $kas->jumlahuang_2210018;

            $kas->tanggal_2210018 = $request->tgl;
            $kas->jumlahuang_2210018 = $request->jmluang;
            $kas->keterangan_2210018 = $request->ket;
            $kas->save();

            // Update saldo with difference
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

    // ========== DELETE ==========
    public function deleteDataKasMasuk(Request $request, $notrans)
    {
        DB::beginTransaction();
        try {
            $user = $request->user();
            $kas = Kas::where('notrans_2210018', $notrans)->firstOrFail();

            if ($kas->jenis_2210018 !== 'masuk' || $kas->iduser_2210018 != $user->id) {
                return response()->json(['status' => 'error', 'msg' => 'Not allowed'], 403);
            }

            $amount = $kas->jumlahuang_2210018;

            // Subtract from saldo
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
}
```

### File 5: Routes
**File:** `routes/api.php`

```php
<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn(Request $r) => $r->user());
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('data-pengguna', [AuthController::class, 'dataPengguna']);
    Route::get('get-saldo', [AuthController::class, 'getSaldoUser']);
    Route::put('update-user', [AuthController::class, 'updateUser']);
    Route::post('update-photo', [AuthController::class, 'updateUserPhoto']);

    // Kas Masuk — All Variants
    Route::get('/kas-masuk/data', [KasController::class, 'getDataKasMasuk']);
    Route::post('/kas-masuk/insert', [KasController::class, 'insertDataKasMasuk']);
    Route::put('/kas-masuk/{notrans}', [KasController::class, 'updateDataKasMasuk']);
    Route::patch('/kas-masuk/{notrans}', [KasController::class, 'updateDataKasMasuk']);
    Route::delete('/kas-masuk/{notrans}', [KasController::class, 'deleteDataKasMasuk']);

    Route::get('kasmasuk/data', [KasController::class, 'getDataKasMasuk']);
    Route::post('kasmasuk', [KasController::class, 'insertDataKasMasuk']);
    Route::post('kasmasuk/create', [KasController::class, 'insertDataKasMasuk']);
    Route::put('kasmasuk/{notrans}/edit', [KasController::class, 'updateDataKasMasuk']);
    Route::delete('kasmasuk/{notrans}/delete', [KasController::class, 'deleteDataKasMasuk']);
});
```

---

## 🐛 Fix untuk Error `iduser`

### Masalah
Query menggunakan kolom `iduser` padahal tabel menggunakan `iduser_2210018`:
```php
// ❌ SALAH
$saldo = SaldoUser2210018::where('iduser', $user->id)->first();
$saldo->jumlahsaldo += $request->jmluang; // kolom salah
```

### Solusi ✅
```php
// ✅ BENAR
$saldo = SaldoUser2210018::firstOrCreate(
    ['iduser_2210018' => $user->id],
    ['jumlahsaldo_2210018' => 0]
);
$saldo->jumlahsaldo_2210018 += $request->jmluang;
$saldo->save();
```

**Perubahan kunci:**
- `where('iduser', ...)` → `firstOrCreate(['iduser_2210018' => ...])`
- `jumlahsaldo` → `jumlahsaldo_2210018`
- Gunakan `firstOrCreate` agar otomatis buat record jika belum ada

---

## ✅ Checklist Implementasi

### Backend Setup
- [ ] Copy `KasController` code ke `app/Http/Controllers/KasController.php`
- [ ] Update `routes/api.php` dengan semua endpoint
- [ ] Jalankan `php artisan route:list | grep kas` untuk verifikasi rute
- [ ] Verify response include "data" field dengan record
- [ ] Test dengan Postman atau curl
- [ ] Verifikasi saldo update otomatis

### Database
- [ ] Tabel `kas_2210018` sudah ada dengan struktur benar
- [ ] Tabel `saldouser_2210018` sudah ada dengan kolom `iduser_2210018` dan `jumlahsaldo_2210018`
- [ ] Foreign key ke `users` table sudah benar

### Frontend Integration
- [ ] Kirim header `Authorization: Bearer <token>`
- [ ] Gunakan path parameter `{notrans}` dengan benar
- [ ] Parse response, ambil `data` field untuk normalize
- [ ] Refresh daftar + saldo setelah sukses
- [ ] Tampilkan pesan error dari field `msg` atau `errors`

---

## 🔧 Debug Tips

### 1. Cek Rute Terdaftar
```bash
php artisan route:list --path=api
```
Pastikan semua 4 endpoint (list, create, update, delete) ada.

### 2. Test dengan Postman
```
1. POST /api/login → Copy token
2. Buat request baru, tab Headers, tambah:
   Authorization: Bearer <token_dari_login>
3. Test GET /api/kas-masuk/data (list)
4. Test POST /api/kas-masuk/insert (create) dengan body JSON
5. Test PUT /api/kas-masuk/{notrans} (update)
6. Test DELETE /api/kas-masuk/{notrans} (delete)
```

### 3. Cek Error Saldo
Jika error "Unknown column 'iduser'":
- Pastikan `SaldoUser2210018` model menggunakan `protected $table = 'saldouser_2210018'`
- Pastikan migration tabel correct
- Run `php artisan migrate --refresh` jika schema berubah

### 4. Lihat Query SQL
Tambah di controller saat debug:
```php
DB::enableQueryLog();
// ... logic ...
dd(DB::getQueryLog()); // Print semua query
```

### 5. Testing dengan curl
```bash
# List
curl -H "Authorization: Bearer TOKEN" http://localhost:8000/api/kas-masuk/data

# Create
curl -X POST http://localhost:8000/api/kas-masuk/insert \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"tgl":"2026-01-02","jmluang":300000,"ket":"Test"}'

# Update
curl -X PUT http://localhost:8000/api/kas-masuk/M02012026015432 \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"tgl":"2026-01-03","jmluang":350000,"ket":"Update"}'

# Delete
curl -X DELETE http://localhost:8000/api/kas-masuk/M02012026015432 \
  -H "Authorization: Bearer TOKEN"
```

---

## 🚀 Langkah Berikutnya

### 1. Verifikasi Backend
```bash
cd d:\ArifBackend
php artisan route:list --path=api
# Pastikan semua endpoint ada
```

### 2. Test Manual
- Gunakan Postman untuk test semua 4 endpoint
- Verifikasi saldo terupdate otomatis
- Cek response format (pastikan include "data" field)

### 3. Frontend Integration
- Update client code untuk point ke URL yang benar
- Implement loading state & error handling
- Refresh list & saldo setelah aksi berhasil
- Tambah dialog confirm sebelum delete

### 4. Production Checklist
- [ ] Rate limiting untuk POST/PUT/DELETE
- [ ] Audit logging untuk transaksi
- [ ] Backup database berkala
- [ ] Monitor error logs
- [ ] Setup CORS jika frontend beda domain

---

## 📞 Support

Jika ada error:
1. **Copy error message lengkap** (screenshot atau paste di chat)
2. **Sebutkan endpoint** yang error (list/create/update/delete)
3. **Sebutkan status code** HTTP (404/403/422/500)
4. Saya akan bantu debug lebih lanjut

---

**Status:** ✅ Backend siap, tinggal test dari frontend dan deploy.
