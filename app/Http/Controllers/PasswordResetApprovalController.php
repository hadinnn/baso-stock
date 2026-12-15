<?php

namespace App\Http\Controllers;

use App\Models\PasswordResetRequest;
use App\Services\PasswordRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordResetApprovalController extends Controller
{
    public function __construct(private readonly PasswordRecoveryService $recovery) {}

    public function approve(Request $request, PasswordResetRequest $passwordResetRequest): RedirectResponse
    {
        $this->recovery->approveReset($request->user(), $passwordResetRequest);

        return back()->with('success', "Reset password untuk {$passwordResetRequest->user->name} diizinkan (berlaku 15 menit).");
    }

    public function reject(Request $request, PasswordResetRequest $passwordResetRequest): RedirectResponse
    {
        $validated = $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.min' => 'Alasan minimal 5 karakter.'],
            ['reason' => 'alasan'],
        );

        $this->recovery->rejectReset($request->user(), $passwordResetRequest, $validated['reason']);

        return back()->with('success', "Permintaan lupa password {$passwordResetRequest->user->name} ditolak.");
    }
}
