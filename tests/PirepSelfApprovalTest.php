<?php

namespace Tests;

use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use App\Services\PirepService;
use App\Services\UserService;

/**
 * Separacion de funciones: nadie aprueba su propio vuelo.
 *
 * Se bloquea en el servidor (Admin\PirepController@status), no solo ocultando el
 * boton: un POST fabricado tampoco cambia el estado. La auto-aprobacion del sistema
 * (rango del piloto / ACARS) no pasa por esa ruta y no se ve afectada.
 */
final class PirepSelfApprovalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->addData('base');
        $this->addData('fleet');
    }

    private function makeAdmin(): User
    {
        /** @var User $user */
        $user = User::factory()->create();
        app(UserService::class)->addUserToRole($user, 'admin');

        return $user;
    }

    /**
     * PIREP real (subflota + avion + rango) en estado Pending Approval.
     */
    private function makePendingPirep(): Pirep
    {
        $pirep = $this->createPirep();
        app(PirepService::class)->create($pirep);
        $pirep->update(['state' => PirepState::PENDING]);
        $pirep->refresh();

        return $pirep;
    }

    public function test_an_admin_cannot_accept_their_own_pirep(): void
    {
        $pirep = $this->makePendingPirep();
        app(UserService::class)->addUserToRole($this->user, 'admin');

        $this->actingAs($this->user)
            ->post(route('admin.pirep.status', [$pirep->id]), [
                'new_status'    => PirepState::ACCEPTED,
                'admin_comment' => 'intento propio',
            ])
            ->assertOk();

        $this->assertSame(PirepState::PENDING, $pirep->fresh()->state);
    }

    public function test_an_admin_can_accept_another_pilots_pirep(): void
    {
        $pirep = $this->makePendingPirep();
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post(route('admin.pirep.status', [$pirep->id]), [
                'new_status' => PirepState::ACCEPTED,
            ])
            ->assertOk();

        $this->assertSame(PirepState::ACCEPTED, $pirep->fresh()->state);
    }
}
