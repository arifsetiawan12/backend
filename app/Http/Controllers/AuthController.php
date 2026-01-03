<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use App\Models\User;
use App\Models\SaldoUser2210018;

class AuthController extends Controller
{
    // =========================
    // REGISTER
    // =========================
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // ✅ BUAT SALDO USER SAAT REGISTER
        SaldoUser2210018::create([
            'iduser_2210018' => $user->id,
            'jumlahsaldo_2210018' => 0
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'data' => $user
        ], 201);
    }

    // =========================
    // LOGIN
    // =========================
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = Auth::user();
        $token = $user->createToken('auth_token_arif')->plainTextToken;

        return response()->json([
            'token' => $token
        ]);
    }

    // =========================
    // GET SALDO USER
    // =========================
    public function getSaldoUser(Request $request)
    {
        $user = $request->user();

        $saldo = SaldoUser2210018::where(
            'iduser_2210018',
            $user->id
        )->first();

        return response()->json([
            'success' => true,
            'data' => [
                'jumlahsaldo' => $saldo->jumlahsaldo_2210018
            ]
        ]);
    }

    // =========================
    // LOGOUT
    // =========================
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully!'
        ]);
    }

    // =========================
    // DATA PENGGUNA
    // =========================
    public function dataPengguna(Request $request)
    {
        return response()->json([
            'user' => $request->user()
        ]);
    }

    // =========================
    // UPDATE USER
    // =========================
    public function updateUser(Request $request)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $request->user()->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if ($request->has('name')) {
            $user->name = $request->name;
        }

        if ($request->has('email')) {
            $user->email = $request->email;
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return response()->json([
            'message' => 'User updated successfully!',
            'data' => $user
        ]);
    }

    // =========================
    // UPDATE FOTO USER
    // =========================
    public function updateUserPhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,jpg,png|max:5120',
        ]);

        $user = $request->user();
        $file = $request->file('photo');

        $timestamp = time();
        $ext = $file->getClientOriginalExtension();
        $fileName = 'photo_' . $user->id . '_' . $timestamp . '.' . $ext;
        $fileNameThumb = 'photo_' . $user->id . '_' . $timestamp . '_thumb.' . $ext;

        // Simpan foto asli
        $storedPath = Storage::disk('public')->putFileAs(
            'photos',
            $file,
            $fileName
        );

        // Buat thumbnail menggunakan Intervention Image v3
        $imageManager = new ImageManager(new Driver());
        $image = $imageManager->read($file->getRealPath())
            ->resize(200, null, function ($constraint) {
                $constraint->aspectRatio();
            });

        Storage::disk('public')->put(
            'photos/thumbnail/' . $fileNameThumb,
            (string) $image->encode()
        );

        $user->photo2210018 = '/storage/' . $storedPath;
        $user->photo_thumb2210018 = '/storage/photos/thumbnail/' . $fileNameThumb;
        $user->save();

        return response()->json([
            'message' => 'Foto berhasil diperbarui!',
            'photo' => $user->photo2210018
        ]);
    }
}
