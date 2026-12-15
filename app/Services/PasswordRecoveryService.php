<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\OwnerRecoveryCode;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola dua jalur lupa password tanpa layanan eksternal:
 * 1) Pegawai (PIC) & Admin: permintaan reset berbasis token sesi yang disetujui Owner di aplikasi.
 * 2) Owner: kode pemulihan sekali pakai (recovery codes) yang di-hash di database.
 */
class PasswordRecoveryService
{
    public const EXPIRY_MINUTES = 15;
    public const RECOVERY_CODE_COUNT = 6;

    public function submitUserReset(string $username, ?string $ip): string
    {
        $user = User::where('username', $username)->first();

        if (! $user || ! $user->is_active) {
            throw ValidationException::withMessages(['username' => 'Username tidak ditemukan atau akun sedang nonaktif.']);
        }

        if ($user->isOwner()) {
            throw ValidationException::withMessages(['username' => 'Akun Owner menggunakan tab Pemulihan Owner dengan kode pemulihan.']);
        }

        // Batalkan permintaan lama milik akun yang sama agar hanya ada 1 tiket aktif.
        PasswordResetRequest::where('user_id', $user->id)
            ->whereIn('status', [PasswordResetRequest::STATUS_PENDING, PasswordResetRequest::STATUS_APPROVED])
            ->update(['status' => PasswordResetRequest::STATUS_REJECTED, 'review_notes' => 'Digantikan permintaan baru.']);

        $plainToken = Str::random(64);

        $request = PasswordResetRequest::create([
            'user_id' => $user->id,
            'branch_id' => $user->branch_id,
            'token_hash' => hash('sha256', $plainToken),
            'status' => PasswordResetRequest::STATUS_PENDING,
            'ip_address' => $ip,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ]);

        ActivityLogger::record(
            'password_reset.request',
            "Pengajuan lupa password untuk akun {$user->username}.",
            $request,
            null,
            $user->branch_id,
            $user,
        );

        return $plainToken;
    }

    public function findByToken(?string $plainToken): ?PasswordResetRequest
    {
        if (! $plainToken) {
            return null;
        }

        return PasswordResetRequest::with('user', 'reviewer')
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();
    }

    public function approveReset(User $owner, PasswordResetRequest $request): void
    {
        DB::transaction(function () use ($owner, $request) {
            $locked = PasswordResetRequest::lockForUpdate()->findOrFail($request->id);

            if (! $locked->isPending()) {
                throw new BusinessRuleException('Permintaan ini sudah diproses atau telah kedaluwarsa.');
            }

            $locked->update([
                'status' => PasswordResetRequest::STATUS_APPROVED,
                'reviewed_by' => $owner->id,
                'reviewed_at' => now(),
                'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            ]);

            ActivityLogger::record(
                'password_reset.approve',
                "Menyetujui permintaan lupa password {$locked->user->username}.",
                $locked,
                null,
                $locked->branch_id,
                $owner,
            );
        });
    }

    public function rejectReset(User $owner, PasswordResetRequest $request, string $reason): void
    {
        DB::transaction(function () use ($owner, $request, $reason) {
            $locked = PasswordResetRequest::lockForUpdate()->findOrFail($request->id);

            if (! $locked->isPending()) {
                throw new BusinessRuleException('Permintaan ini sudah diproses atau telah kedaluwarsa.');
            }

            $locked->update([
                'status' => PasswordResetRequest::STATUS_REJECTED,
                'reviewed_by' => $owner->id,
                'reviewed_at' => now(),
                'review_notes' => $reason,
            ]);

            ActivityLogger::record(
                'password_reset.reject',
                "Menolak permintaan lupa password {$locked->user->username}.",
                $locked,
                ['reason' => $reason],
                $locked->branch_id,
                $owner,
            );
        });
    }

    public function completeUserReset(string $plainToken, string $newPassword): void
    {
        DB::transaction(function () use ($plainToken, $newPassword) {
            $locked = PasswordResetRequest::with('user')
                ->where('token_hash', hash('sha256', $plainToken))
                ->lockForUpdate()
                ->first();

            if (! $locked || ! $locked->isApproved()) {
                throw new BusinessRuleException('Izin reset password belum disetujui atau sudah kedaluwarsa.');
            }

            $user = $locked->user;
            $this->applyNewPassword($user, $newPassword);

            $locked->update([
                'status' => PasswordResetRequest::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            ActivityLogger::record(
                'password_reset.complete',
                "{$user->name} mengganti password melalui persetujuan Owner.",
                $user,
                null,
                $user->branch_id,
                $user,
            );
        });
    }

    /** @return array<int, string> daftar kode pemulihan polos (hanya ditampilkan sekali) */
    public function generateOwnerCodes(User $owner): array
    {
        abort_unless($owner->isOwner(), 403);

        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $codes[] = $this->randomRecoveryCode();
        }

        DB::transaction(function () use ($owner, $codes) {
            OwnerRecoveryCode::where('user_id', $owner->id)->delete();

            foreach ($codes as $code) {
                OwnerRecoveryCode::create([
                    'user_id' => $owner->id,
                    'code_hash' => Hash::make($this->normalizeCode($code)),
                ]);
            }

            ActivityLogger::record(
                'owner.recovery_codes_generated',
                "Membuat ulang kode pemulihan untuk {$owner->username}.",
                $owner,
                null,
                null,
                $owner,
            );
        });

        return $codes;
    }

    public function recoverOwnerWithCode(string $username, string $code, string $newPassword): void
    {
        $owner = User::where('username', $username)->where('role', User::ROLE_OWNER)->first();

        if (! $owner || ! $owner->is_active) {
            throw ValidationException::withMessages(['recovery_code' => 'Username Owner atau kode pemulihan tidak valid.']);
        }

        $normalized = $this->normalizeCode($code);

        DB::transaction(function () use ($owner, $normalized, $newPassword) {
            $candidates = OwnerRecoveryCode::where('user_id', $owner->id)
                ->whereNull('used_at')
                ->lockForUpdate()
                ->get();

            $matched = $candidates->first(fn (OwnerRecoveryCode $row) => Hash::check($normalized, $row->code_hash));

            if (! $matched) {
                ActivityLogger::record('login_failed', "Gagal pemulihan Owner {$owner->username}: kode tidak cocok.", $owner, null, null, $owner);
                throw ValidationException::withMessages(['recovery_code' => 'Username Owner atau kode pemulihan tidak valid.']);
            }

            $matched->update(['used_at' => now()]);
            $this->applyNewPassword($owner, $newPassword);

            ActivityLogger::record(
                'owner.recovery_reset',
                "Owner {$owner->username} mereset password menggunakan kode pemulihan.",
                $owner,
                null,
                null,
                $owner,
            );
        });
    }

    private function applyNewPassword(User $user, string $newPassword): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'must_change_password' => false,
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    private function randomRecoveryCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $part = function (int $len) use ($alphabet): string {
            $out = '';
            for ($i = 0; $i < $len; $i++) {
                $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            return $out;
        };

        return $part(4).'-'.$part(4);
    }

    private function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}
