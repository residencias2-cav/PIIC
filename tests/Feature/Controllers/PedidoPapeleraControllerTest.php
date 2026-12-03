<?php

namespace Tests\Feature\Controllers;

use App\Http\Controllers\Api\Compras\PedidoPapeleraController;
use App\Models\Catalogos\TipoUsuario;
use App\Models\Usuarios\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PedidoPapeleraControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('detalle_pedidos');
        Schema::dropIfExists('pedidos');
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('folio');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('gerencia_id');
            $table->string('estado_solicitud');
            $table->timestamp('borrador_expira_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('detalle_pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained()->cascadeOnDelete();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Schema::dropIfExists('detalle_pedidos');
        Schema::dropIfExists('pedidos');
        parent::tearDown();
    }

    public function test_restoring_a_draft_starts_a_new_seven_day_window_without_changing_its_creation_date(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');
        $createdAt = now()->subDays(15);
        DB::table('pedidos')->insert([
            'folio' => 'BORRADOR-VENCIDO-1',
            'created_by' => 7,
            'gerencia_id' => 17,
            'estado_solicitud' => 'Borrador',
            'borrador_expira_at' => now()->subDays(8),
            'deleted_at' => now()->subDays(8),
            'created_at' => $createdAt,
            'updated_at' => now()->subDays(8),
        ]);
        $this->actingAs($this->usuario('ADMIN', 1));

        app(PedidoPapeleraController::class)->restore(1);

        $this->assertDatabaseHas('pedidos', [
            'id' => 1,
            'deleted_at' => null,
            'borrador_expira_at' => now()->addDays(7)->toDateTimeString(),
            'created_at' => $createdAt->toDateTimeString(),
        ]);
    }

    public function test_permanent_deletion_removes_the_order_and_cascading_details(): void
    {
        DB::table('pedidos')->insert([
            'folio' => 'PAPELERA-1',
            'created_by' => 7,
            'gerencia_id' => 17,
            'estado_solicitud' => 'Pendiente de gerencia',
            'deleted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('detalle_pedidos')->insert(['pedido_id' => 1]);
        $this->actingAs($this->usuario('ADMIN', 1));

        app(PedidoPapeleraController::class)->forceDelete(1);

        $this->assertDatabaseMissing('pedidos', ['id' => 1]);
        $this->assertDatabaseMissing('detalle_pedidos', ['pedido_id' => 1]);
    }

    private function usuario(string $rol, int $id): Usuario
    {
        $usuario = new Usuario();
        $usuario->forceFill(['id' => $id]);
        $usuario->setRelation(
            'tipoUsuario',
            new TipoUsuario(['nombre' => $rol])
        );

        return $usuario;
    }
}
