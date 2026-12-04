<?php

namespace App\Http\Middleware;

use App\Services\AccessDenied;
use App\Services\PollAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Проверяет доступ к опросу по короткой ссылке ДО валидации формы */
class ResolvePollAccess
{
    public function __construct(private PollAccessService $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        $code = (string) $request->route('code');

        // экран «Спасибо» сразу после успешной отправки (Post/Redirect/Get)
        if ($request->isMethod('GET') && $request->session()->get('poll_thanks') === $code) {
            return response()->view('public.message', ['message' => 'Спасибо за прохождение опроса']);
        }

        $result = $this->access->check($code);

        if ($result instanceof AccessDenied) {
            if ($result->status === 404) {
                abort(404);
            }

            return response()->view('public.message', [
                'message' => $result->message,
                'details' => $result->details,
            ], $result->status);
        }

        $request->attributes->set('shortLink', $result);

        return $next($request);
    }
}
