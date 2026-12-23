<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/**
 * Penolakan yang memang benar menurut aturan bisnis (kode kedaluwarsa, tenggat lewat, dsb).
 * Pesannya aman ditampilkan ke pengguna; "reason" dipakai untuk pencatatan dan API.
 */
class RuleViolation extends RuntimeException
{
    public function __construct(public string $reason, string $message, public int $status = 422)
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        return true; // bukan kesalahan sistem, tidak perlu masuk log error
    }

    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'reason' => $this->reason, 'message' => $this->getMessage()], $this->status);
        }

        return back()->withInput($request->except(['password', 'password_confirmation', 'current_password']))->with('error', $this->getMessage());
    }
}
