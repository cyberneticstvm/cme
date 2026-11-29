<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckInRequest;
use App\Http\Requests\Admin\UpdateCheckInRequest;
use App\Models\Registration;
use App\RegistrationStatus;
use App\Services\RegistrationCertificateService;
use App\Services\RegistrationCheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function index(): View
    {
        return view('admin.check-in', [
            'checkedIn' => Registration::whereNotNull('checked_in_at')->count(),
            'activeCount' => Registration::where('status', '!=', RegistrationStatus::Cancelled)->count(),
            'recent' => Registration::whereNotNull('checked_in_at')->latest('checked_in_at')->latest('id')->limit(6)->get(),
        ]);
    }

    public function verify(CheckInRequest $request, RegistrationCheckInService $checkIn): JsonResponse
    {
        return response()->json($checkIn->verify($request->validated('code')));
    }

    public function store(CheckInRequest $request, RegistrationCheckInService $checkIn): JsonResponse
    {
        $result = $checkIn->checkIn($request->validated('code'), auth('admin')->user()->username);

        if ($result['state'] === 'checked_in') {
            $result['checked_in_total'] = Registration::whereNotNull('checked_in_at')->count();
        }

        return response()->json($result, $result['state'] === 'checked_in' ? 200 : 409);
    }

    public function update(UpdateCheckInRequest $request, Registration $registration, RegistrationCheckInService $checkIn, RegistrationCertificateService $certificates): RedirectResponse
    {
        $checkedIn = (bool) $request->validated('checked_in');
        $checkIn->updateManually($registration, $checkedIn, $request->user('admin')->username, $certificates);

        return to_route('admin.registrations.show', $registration)
            ->with('status', $checkedIn ? 'Delegate marked as checked in.' : 'Delegate check-in cleared.');
    }
}
