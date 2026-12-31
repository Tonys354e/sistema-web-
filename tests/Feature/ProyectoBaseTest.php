<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * H0 — Proyecto base (SPEC §21).
 */
class ProyectoBaseTest extends TestCase
{
    public function test_la_pantalla_de_ingreso_muestra_el_layout(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Trámite documentario · Cáritas Abancay');
    }

    public function test_configuracion_regional_es_espanol_y_lima(): void
    {
        $this->assertSame('es', config('app.locale'));
        $this->assertSame('America/Lima', config('app.timezone'));
        $this->assertSame('America/Lima', date_default_timezone_get());
        $this->assertSame('El campo correo electrónico es obligatorio.', __('validation.required', ['attribute' => 'correo electrónico']));
    }

    public function test_sesion_vence_a_los_30_minutos(): void
    {
        $this->assertSame(30, config('session.lifetime'));
    }

    public function test_la_base_de_datos_usa_utf8mb4_spanish_ci_y_hora_de_lima(): void
    {
        $this->assertSame('utf8mb4_spanish_ci', DB::connection()->getConfig('collation'));

        $fila = DB::selectOne('SELECT @@session.time_zone AS zona, @@collation_database AS cotejamiento');
        $this->assertSame('-05:00', $fila->zona);
        $this->assertSame('utf8mb4_spanish_ci', $fila->cotejamiento);
    }
}
