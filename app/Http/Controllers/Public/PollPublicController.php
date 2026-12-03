<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PollSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PollPublicController extends Controller
{
    public function __construct(private readonly PollSubmissionService $submissionService)
    {
    }

    public function show(string $code, Request $request): Response|View
    {
        $access = $this->submissionService->checkAccess($code, $request);

        if ($access['http_code'] === 404) {
            abort(404);
        }

        if ($access['http_code'] === 410) {
            return response()->view('public.status', [
                'message' => $access['message'],
            ], 410);
        }

        if ($access['http_code'] === 403) {
            return response()->view('public.status', [
                'message' => $access['message'],
                'startsAt' => $access['starts_at_formatted'] ?? null,
            ], 403);
        }

        if ($access['status'] === 'already_completed') {
            return response()->view('public.status', [
                'message' => $access['message'],
            ], 200);
        }

        $link = $access['link'];
        $poll = $access['poll'];

        $clickCookieValue = $this->submissionService->recordClickIfNeeded($link, $request);
        if ($clickCookieValue !== null) {
            Cookie::queue(cookie(
                PollSubmissionService::CLICK_COOKIE,
                $clickCookieValue,
                60,
                null,
                null,
                false,
                true
            ));
        }

        // Record form issue timestamp on first view (preserved across validation redirects)
        $issuedKey = "poll_issued_at_{$code}";
        if (!$request->session()->has($issuedKey)) {
            $request->session()->put($issuedKey, now()->timestamp);
        }

        $formToken = bin2hex(random_bytes(16));
        $request->session()->put("poll_form_token_{$code}_{$formToken}", true);

        return response()->view('public.poll', [
            'poll' => $poll,
            'link' => $link,
            'code' => $code,
            'formToken' => $formToken,
        ], 200);
    }

    public function submit(string $code, Request $request): RedirectResponse|Response
    {
        $rateKey = 'poll_submit:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            return response()->view('public.status', [
                'message' => 'Слишком много отправок. Пожалуйста, повторите попытку через минуту.',
            ], 429);
        }
        RateLimiter::hit($rateKey, 60);

        $access = $this->submissionService->checkAccess($code, $request);
        if ($access['http_code'] === 404) {
            abort(404);
        }
        if (in_array($access['http_code'], [410, 403], true)) {
            return response()->view('public.status', [
                'message' => $access['message'],
                'startsAt' => $access['starts_at_formatted'] ?? null,
            ], $access['http_code']);
        }
        if ($access['status'] === 'already_completed') {
            return response()->view('public.status', [
                'message' => $access['message'],
            ], 200);
        }

        $formToken = (string) $request->input('_form_token', '');
        $sessionTokenKey = "poll_form_token_{$code}_{$formToken}";
        if ($formToken === '' || !$request->session()->pull($sessionTokenKey)) {
            return redirect()->route('public.poll.show', $code);
        }

        $link = $access['link'];
        $poll = $access['poll'];
        $issuedAt = (int) $request->session()->get("poll_issued_at_{$code}", now()->timestamp);

        try {
            $this->submissionService->validateAndSubmit(
                $link,
                $poll,
                (array) $request->input('answers', []),
                $request,
                $issuedAt
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('public.poll.show', $code)
                ->withInput()
                ->withErrors($e->errors());
        } catch (HttpException $e) {
            return response()->view('public.status', [
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        $request->session()->forget("poll_issued_at_{$code}");

        $completedCookieValue = $this->submissionService->updatedCompletedCookieValue($request, $link->id);
        Cookie::queue(cookie(
            PollSubmissionService::COMPLETED_COOKIE,
            $completedCookieValue,
            60 * 24 * 365,
            null,
            null,
            false,
            true
        ));

        return redirect()->route('public.poll.thanks', $code);
    }

    public function thanks(string $code): View
    {
        return view('public.thanks', compact('code'));
    }
}
