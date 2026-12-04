<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitPollRequest;
use App\Models\ShortLink;
use App\Services\PollSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicPollController extends Controller
{
    private const FOREVER = 60 * 24 * 365 * 5;

    public function __construct(private PollSubmissionService $submissions) {}

    public function show(Request $request, string $code): Response
    {
        /** @var ShortLink $link */
        $link = $request->attributes->get('shortLink');

        if ($this->submissions->alreadyCompleted($request, $link)) {
            return response()->view('public.message', ['message' => 'Вы уже прошли этот опрос']);
        }

        $counted = $this->submissions->registerVisit($request, $link);
        $token = $this->submissions->issueToken($link, old('_form_token'));

        $response = response()->view('public.poll', [
            'link' => $link,
            'poll' => $link->poll,
            'questions' => $link->poll->questions()->with('options')->get(),
            'token' => $token->token,
        ]);

        if ($counted) {
            $response->withCookie(cookie(PollSubmissionService::seenCookie($link), '1', PollSubmissionService::SEEN_MINUTES));
        }

        return $response;
    }

    public function submit(SubmitPollRequest $request, string $code): RedirectResponse
    {
        $link = $request->shortLink();

        if ($this->submissions->alreadyCompleted($request, $link)) {
            return redirect('/'.$code);
        }

        $result = $this->submissions->submit($link, $request->answers(), $request->input('_form_token'), $request);

        if ($result === PollSubmissionService::RESULT_OK) {
            // Post/Redirect/Get: после редиректа обновление страницы не отправит форму повторно
            return redirect('/'.$code)
                ->with('poll_thanks', $code)
                ->withCookie(cookie(PollSubmissionService::doneCookie($link), '1', self::FOREVER));
        }

        // RESULT_LIMIT или повторная отправка — GET покажет актуальное состояние
        return redirect('/'.$code);
    }
}
