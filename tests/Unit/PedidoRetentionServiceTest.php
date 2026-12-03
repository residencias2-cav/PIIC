<?php

namespace Tests\Unit;

use App\Models\Compras\Pedido;
use App\Services\PedidoRetentionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PedidoRetentionServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('pedidos');
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('estado_solicitud');
            $table->timestamp('borrador_expira_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Schema::dropIfExists('pedidos');
        parent::tearDown();
    }

    public function test_it_soft_deletes_only_expired_drafts(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');
        DB::table('pedidos')->insert([
            [
                'estado_solicitud' => 'Borrador',
                'borrador_expira_at' => now()->subSecond(),
                'created_at' => now()->subDays(8),
                'updated_at' => now()->subDays(8),
            ],
            [
                'estado_solicitud' => 'Borrador',
                'borrador_expira_at' => now()->addDay(),
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ],
            [
                'estado_solicitud' => 'Rechazado por Gerencia',
                'borrador_expira_at' => now()->subDays(10),
                'created_at' => now()->subDays(20),
                'updated_at' => now()->subDays(20),
            ],
        ]);

        $expirados = app(PedidoRetentionService::class)->expireDrafts();

        $this->assertSame(1, $expirados);
        $this->assertSoftDeleted('pedidos', ['id' => 1]);
        $this->assertDatabaseHas('pedidos', [
            'id' => 2,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('pedidos', [
            'id' => 3,
            'deleted_at' => null,
        ]);
    }

    public function test_it_uses_created_at_for_legacy_drafts_without_expiration(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');
        DB::table('pedidos')->insert([
            'estado_solicitud' => 'Borrador',
            'borrador_expira_at' => null,
            'created_at' => now()->subDays(Pedido::BORRADOR_DURACION_DIAS),
            'updated_at' => now()->subDays(Pedido::BORRADOR_DURACION_DIAS),
        ]);

        $expirados = app(PedidoRetentionService::class)->expireDrafts();

        $this->assertSame(1, $expirados);
        $this->assertSoftDeleted('pedidos', ['id' => 1]);
    }

    public function test_new_drafts_receive_a_seven_day_expiration(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');

        $pedido = Pedido::create([
            'estado_solicitud' => 'Borrador',
        ]);

        $this->assertSame(
            now()->addDays(Pedido::BORRADOR_DURACION_DIAS)->timestamp,
            $pedido->borrador_expira_at->timestamp
        );
    }

    public function test_active_order_scope_compiles_with_both_expiration_branches(): void
    {
        $sql = Pedido::query()->sinBorradoresVencidos()->toSql();

        $this->assertStringContainsString('borrador_expira_at', $sql);
        $this->assertStringContainsString('created_at', $sql);
    }

    public function test_migration_backfills_existing_draft_expiration_dates(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');
        Schema::dropIfExists('pedidos');
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('estado_solicitud');
            $table->timestamps();
        });
        DB::table('pedidos')->insert([
            'estado_solicitud' => 'Borrador',
            'created_at' => '2026-11-20 08:15:00',
            'updated_at' => '2026-11-20 08:15:00',
        ]);

        $migration = require database_path(
            'migrations/2026_12_03_102000_add_expiration_to_pedido_drafts.php'
        );
        $migration->up();

        $this->assertDatabaseHas('pedidos', [
            'id' => 1,
            'borrador_expira_at' => '2026-11-27 08:15:00',
        ]);
    }
}
