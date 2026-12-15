<?php

namespace App\Http\Controllers;

use App\Models\OwnerRecoveryCode;
use App\Services\PasswordRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerRecoveryCodeController extends Controller
{
    public function __construct(private readonly PasswordRecoveryService $recovery) {}

    public function index(Request $request): View
    {
        $owner = $request->user();
        abort_unless($owner->isOwner(), 403);

        $remaining = OwnerRecoveryCode::where('user_id', $owner->id)->whereNull('used_at')->count();
        $lastGenerated = OwnerRecoveryCode::where('user_id', $owner->id)->max('created_at');

        return view('auth.recovery-codes', [
            'remaining' => $remaining,
            'lastGenerated' => $lastGenerated ? \Carbon\Carbon::parse($lastGenerated) : null,
            'newCodes' => session('new_recovery_codes'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner->isOwner(), 403);

        $request->validate(['current_password' => ['required', 'current_password']]);
        $codes = $this->recovery->generateOwnerCodes($owner);

        return redirect()->route('owner.recovery-codes.index')
            ->with('success', 'Kode pemulihan baru dibuat. Simpan sekarang karena hanya tampil sekali.')
            ->with('new_recovery_codes', $codes);
    }
}
