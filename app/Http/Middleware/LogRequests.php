<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LogRequests
{
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $startTime = microtime(true);

        // unique ID per visitors
        Log::withContext([
            'request_id' => (string) Str::uuid(),
            'user_id'    => $request->user()?->id,
        ]);

        // log their incoming request
        Log::debug('--> Incoming Request', [
            'method' => $request->method(),
            'url'    => $request->fullUrl(),
            'route'  => $request->route()?->getName() ?? $request->route()?->getActionName(),
            'input'  => $request->except(['password', 'password_confirmation', '_token']),
        ]);

        // goes to controller
        $response = $next($request);

        // what did the controller returned?
        $responseDetails = [
            'status'      => $response->getStatusCode(),
            'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
        ];

        // if its redirect()
        if ($response instanceof RedirectResponse) {
            $responseDetails['type']        = 'redirect';
            $responseDetails['redirect_to'] = $response->getTargetUrl();
        // if its view()
        } elseif ($response instanceof Response && $response->getOriginalContent() instanceof View) {
            $view = $response->getOriginalContent();
            $responseDetails['type']      = 'view';
            $responseDetails['view_name'] = $view->name();
            $responseDetails['view_keys'] = array_keys($view->getData());
        } else {
            $responseDetails['type'] = $response->headers->get('Content-Type', 'other');
        }

        // log the response
        Log::debug('<-- Outgoing Response', $responseDetails);

        return $response;
    }
}