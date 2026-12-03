<?php

namespace Tests\Feature\Middleware;

use App\Http\Middleware\AddPanelReturnLink;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AddPanelReturnLinkTest extends TestCase
{
    public function test_it_adds_a_return_to_panel_link_to_html_pages(): void
    {
        $request = $this->requestForRoute('/pedidos', 'pedido.index');
        $response = new Response(
            '<html><head></head><body>Pedidos</body></html>',
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );

        $result = app(AddPanelReturnLink::class)->handle(
            $request,
            fn () => $response
        );

        $this->assertStringContainsString(
            'href="'.route('panel').'"',
            $result->getContent()
        );
        $this->assertStringContainsString(
            'panel-navigation.css',
            $result->getContent()
        );
        $this->assertSame(
            1,
            substr_count($result->getContent(), 'regresar-panel-flotante')
        );
    }

    public function test_it_does_not_add_the_link_to_the_panel_or_non_html_responses(): void
    {
        $middleware = app(AddPanelReturnLink::class);
        $panelResponse = new Response(
            '<html><head></head><body>Panel</body></html>',
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
        $panelResult = $middleware->handle(
            $this->requestForRoute('/panel', 'panel'),
            fn () => $panelResponse
        );

        $jsonResponse = new Response(
            '{"ok":true}',
            200,
            ['Content-Type' => 'application/json']
        );
        $jsonResult = $middleware->handle(
            $this->requestForRoute('/api/pedidos', 'api.pedidos'),
            fn () => $jsonResponse
        );

        $this->assertSame($panelResponse->getContent(), $panelResult->getContent());
        $this->assertSame($jsonResponse->getContent(), $jsonResult->getContent());
    }

    private function requestForRoute(string $uri, string $name): Request
    {
        $request = Request::create($uri);
        $route = new Route(['GET'], $uri, fn () => null);
        $route->name($name);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
