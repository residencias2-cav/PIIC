<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AddPanelReturnLink
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $contentType = strtolower(
            (string) $response->headers->get('Content-Type', '')
        );

        if (
            $request->routeIs('panel')
            || ! str_contains($contentType, 'text/html')
            || $response instanceof StreamedResponse
        ) {
            return $response;
        }

        $content = $response->getContent();

        if (
            ! is_string($content)
            || stripos($content, '</head>') === false
            || stripos($content, '</body>') === false
        ) {
            return $response;
        }

        $stylesheet = '<link rel="stylesheet" href="'
            .e(asset('css/panel-navigation.css'))
            .'">';
        $navigation = view('Components.panel-back-link')->render();

        $content = str_ireplace('</head>', $stylesheet.'</head>', $content);
        $content = str_ireplace('</body>', $navigation.'</body>', $content);
        $response->setContent($content);

        return $response;
    }
}
