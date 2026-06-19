<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Otp;
use App\Models\OtpCode;

class OtpLogController extends Controller
{
    public function index()
    {
        $otps = Otp::with('user')->latest()->get();
        $otpCodes = OtpCode::latest()->get();

        return view('admin.otp-logs.index', compact('otps', 'otpCodes'));
    }
}
