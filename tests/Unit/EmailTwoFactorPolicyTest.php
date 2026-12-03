<?php

namespace Tests\Unit;

use App\Models\Usuarios\Usuario;
use App\Services\EmailTwoFactorPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class EmailTwoFactorPolicyTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_two_factor_is_skipped_only_for_this_browser_and_calendar_day(): void
    {
        Carbon::setTestNow(Carbon::parse(
            '2026-12-03 10:00:00',
            EmailTwoFactorPolicy::TIMEZONE
        ));
        $usuario = new Usuario();
        $usuario->forceFill([
            'id' => 23,
            'email_2fa_enabled' => true,
        ]);
        $request = Request::create('/');
        $policy = new EmailTwoFactorPolicy();

        $this->assertTrue($policy->requiresChallenge($usuario, $request));

        $request->cookies->set(
            EmailTwoFactorPolicy::DEVICE_VERIFIED_COOKIE,
            '23|2026-12-03'
        );
        $this->assertFalse($policy->requiresChallenge($usuario, $request));

        $request->cookies->set(
            EmailTwoFactorPolicy::DEVICE_VERIFIED_COOKIE,
            '24|2026-12-03'
        );
        $this->assertTrue($policy->requiresChallenge($usuario, $request));

        $request->cookies->set(
            EmailTwoFactorPolicy::DEVICE_VERIFIED_COOKIE,
            '23|2026-12-03'
        );
        Carbon::setTestNow(Carbon::parse(
            '2026-12-04 00:00:00',
            EmailTwoFactorPolicy::TIMEZONE
        ));
        $this->assertTrue($policy->requiresChallenge($usuario, $request));
    }

    public function test_two_factor_is_never_required_when_disabled(): void
    {
        $usuario = new Usuario();
        $usuario->forceFill(['email_2fa_enabled' => false]);

        $this->assertFalse(
            (new EmailTwoFactorPolicy())->requiresChallenge(
                $usuario,
                Request::create('/')
            )
        );
    }
}
