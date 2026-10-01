<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

/**
 * Request state for the case-workflow controllers (cases, legacy cases,
 * hearings, reports).
 *
 * Their action handlers are long, multi-step workflows (e.g. an approved
 * coordinator request is merged into the posted fields and then executed), so
 * the posted fields are kept in a mutable array and an early exit from deep in
 * a workflow is expressed by throwing a response (HttpResponseException, the
 * same mechanism Laravel's abort() and validation use).
 */
trait HandlesLegacyRequest
{
    protected Request $request;

    /** Posted form fields (mutable during a workflow). */
    protected array $post = [];

    /** Query-string parameters. */
    protected array $get = [];

    /** Uploaded files keyed by field name (UploadedFile or arrays of them). */
    protected array $files = [];

    /** The signed-in account row. */
    protected array $user = [];

    protected function bootLegacyRequest(Request $request): void
    {
        $this->request = $request;
        $this->post = $request->post();
        $this->get = $request->query();
        $this->files = $request->allFiles();
        $this->user = $request->user()->getAttributes();
    }

    /** Ends the request with a redirect. */
    protected function redirectTo(string $url): never
    {
        throw new HttpResponseException(redirect()->to($url));
    }

    /** Ends the request with a JSON payload. */
    protected function jsonExit(array $payload, int $status = 200, int $options = 0): never
    {
        throw new HttpResponseException(response()->json($payload, $status, [], $options));
    }

    /** Ends the request with a plain-text error. */
    protected function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response($message, $status));
    }

    /** Ends the request with a rendered view. */
    protected function viewExit(string $view, array $data, int $status): never
    {
        throw new HttpResponseException(response()->view($view, $data, $status));
    }

    protected function isAjaxRequest(): bool
    {
        return strtolower((string) $this->request->header('X-Requested-With')) === 'xmlhttprequest';
    }
}
