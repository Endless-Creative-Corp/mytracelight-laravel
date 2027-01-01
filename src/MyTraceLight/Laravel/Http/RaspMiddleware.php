<?php

namespace MyTraceLight\Laravel\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MyTraceLight\Rasp\BlockResponse;
use MyTraceLight\Rasp\Detection;
use MyTraceLight\Rasp\RaspBlockedException;
use MyTraceLight\Rasp\Rasp;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

/**
 * This middleware inspects requests for attacks and keeps their inputs for the sink checks, like `Rasp::checkSql()`.
 *
 * Add it after the `TrustProxies` middleware so the IP address of the client is known.
 */
class RaspMiddleware
{
    /**
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Versions of the PHP SDK before 1.1 do not have runtime protection
        if (!class_exists(Rasp::class)) {
            return $next($request);
        }

        $detection = $this->inspect($request);

        if ($detection !== null) {
            return $this->createBlockResponse($detection);
        }

        try {
            $response = $next($request);
        } catch (RaspBlockedException $e) {
            return $this->createBlockResponse($e->getDetection());
        }

        // The router turns exceptions into a response before they reach the middleware
        $exception = is_object($response) ? ($response->exception ?? null) : null;
        $blocked = $exception instanceof Throwable ? RaspBlockedException::findIn($exception) : null;

        return $blocked === null ? $response : $this->createBlockResponse($blocked->getDetection());
    }

    /**
     * The inputs of the request are needed until here because streamed responses run after `handle`.
     *
     * @param mixed $response
     */
    public function terminate(Request $request, $response): void
    {
        if (!class_exists(Rasp::class)) {
            return;
        }

        Rasp::endRequest();
        Rasp::getAgent()->refreshRemoteConfig();
    }

    private function inspect(Request $request): ?Detection
    {
        try {
            $server = $request->server->all();
            $server['CONTENT_TYPE'] = (string) $request->headers->get('Content-Type', '');

            return Rasp::getAgent()->inspectParts(
                $server,
                $request->headers->all(),
                $request->ip(),
                static function (string $contentType, int $maxBytes) use ($request): string {
                    return substr($request->getContent(), 0, $maxBytes);
                },
                $request->request->all(),
                $this->getFileNames($request),
                $this->getRouteParameters($request)
            );
        } catch (Throwable $e) {
            // Do not crash if the request cannot be inspected
        }

        return null;
    }

    /**
     * @return array<int, array{string, string}>
     */
    private function getFileNames(Request $request): array
    {
        $fileNames = [];

        foreach ($request->files->all() as $field => $files) {
            $files = [$files];

            array_walk_recursive($files, static function ($file) use (&$fileNames, $field): void {
                if ($file instanceof UploadedFile) {
                    // The path is only available since Symfony 7.1, the name has its directories removed
                    $name = method_exists($file, 'getClientOriginalPath') ? $file->getClientOriginalPath() : $file->getClientOriginalName();

                    $fileNames[] = [(string) $field, $name];
                }
            });
        }

        return $fileNames;
    }

    /**
     * The parameters are only known when the middleware is added to a route or group.
     *
     * @return array<array-key, mixed>
     */
    private function getRouteParameters(Request $request): array
    {
        $route = $request->route();

        if (is_array($route)) {
            // Lumen
            return is_array($route[2] ?? null) ? $route[2] : [];
        }

        return is_object($route) && $route->hasParameters() ? $route->parameters() : [];
    }

    private function createBlockResponse(Detection $detection): Response
    {
        return new Response(
            BlockResponse::getBody($detection),
            Rasp::getAgent()->getConfig()->getBlockStatus(),
            BlockResponse::getHeaders($detection)
        );
    }
}
