<?php

namespace App\Http\Middleware;

use App\RegistrationDeadline;
use App\WhatsAppContact;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrationIsOpen
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (RegistrationDeadline::isOpen()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            $number = WhatsAppContact::number();
            $contactDetails = $number === null ? '' : " at +{$number} by phone or WhatsApp";

            return response()->json([
                'message' => RegistrationDeadline::CLOSED_MESSAGE.'. '.RegistrationDeadline::SUPPORT_MESSAGE.$contactDetails.'.',
            ], Response::HTTP_GONE);
        }

        return to_route('registrations.create', status: Response::HTTP_SEE_OTHER);
    }
}
