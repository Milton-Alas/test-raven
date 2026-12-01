<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\TestResults\Pages\ListTestResults;
use App\Filament\Resources\TestResults\Pages\ViewTestResult;
use App\Models\ActivityLog;
use App\Models\Candidate;
use App\Models\Career;
use App\Models\TestResult;
use App\Models\TestSession;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ResultCalculatorService;
use Database\Seeders\DiscrepancyPatternSeeder;
use Database\Seeders\PercentileTableUESSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * C2/C3 — Carrera en los resultados y reportes por carrera.
 *
 * El resultado guarda un snapshot de la carrera al calcularse (`career_id`), de
 * modo que un cambio posterior de carrera no altera los informes históricos. El
 * filtro de carrera de la tabla y el listado PDF se apoyan en ese snapshot.
 */
class CareerResultReportsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Carrera Resultado',
            'email' => 'admin.carrera.resultado@example.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    private function reporter(): User
    {
        return User::create([
            'name' => 'Reportero Carrera Resultado',
            'email' => 'reporter.carrera.resultado@example.test',
            'password' => 'password',
            'role' => User::ROLE_REPORTER,
            'is_active' => true,
        ]);
    }

    private function evaluador(): User
    {
        return User::create([
            'name' => 'Evaluador Carrera Resultado',
            'email' => 'evaluador.carrera.resultado@example.test',
            'password' => 'password',
            'role' => User::ROLE_EVALUADOR,
            'is_active' => true,
        ]);
    }

    private function autenticarComo(User $usuario): void
    {
        $this->actingAs($usuario);
        $this->flushSession();
    }

    private function carrera(
        string $codigo = 'L10405',
        string $nombre = 'Licenciatura en Filosofía'
    ): Career {
        return Career::create([
            'code' => $codigo,
            'name' => $nombre,
            'department' => 'Departamento de Prueba',
            'is_active' => true,
        ]);
    }

    private function aspirante(Career $career, int $n = 1): Candidate
    {
        return Candidate::create([
            'name' => "Aspirante {$n}",
            'email' => "aspirante{$n}@example.test",
            'dui_nit' => sprintf('%08d-9', $n),
            'password' => 'clave-123456',
            'age' => 20,
            'occupation' => 'Estudiante',
            'education_level' => 'Bachillerato',
            'career_id' => $career->id,
            'is_active' => true,
            'test_completed' => true,
            'test_completed_at' => now(),
        ]);
    }

    private function sesion(Candidate $candidate): TestSession
    {
        return TestSession::create([
            'candidate_id' => $candidate->id,
            'started_at' => now()->subMinutes(30),
            'completed_at' => now(),
            'status' => 'completed',
            'elapsed_time' => 1800,
        ]);
    }

    private function resultado(Candidate $candidate, TestSession $session, ?int $careerId): TestResult
    {
        return TestResult::create([
            'test_session_id' => $session->id,
            'candidate_id' => $candidate->id,
            'career_id' => $careerId,
            'series_a_score' => 10,
            'series_b_score' => 9,
            'series_c_score' => 8,
            'series_d_score' => 7,
            'series_e_score' => 6,
            'total_score' => 40,
            'percentile' => 80,
            'diagnostic_range' => 2,
            'diagnostic_label' => 'Superior al Término Medio',
            'is_valid' => true,
            'total_time_seconds' => 1800,
            'average_time_per_question' => 30,
            'calculated_at' => now(),
        ]);
    }

    /**
     * Crea una carrera con un aspirante y su resultado.
     */
    private function resultadoDeCarrera(Career $career, int $n = 1): TestResult
    {
        $candidate = $this->aspirante($career, $n);

        return $this->resultado($candidate, $this->sesion($candidate), $career->id);
    }

    // ------------------------------------------------------- C2 snapshot

    public function test_el_calculador_guarda_la_carrera_en_el_resultado(): void
    {
        $this->seed(PercentileTableUESSeeder::class);
        $this->seed(DiscrepancyPatternSeeder::class);

        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $session = $this->sesion($candidate);

        $result = app(ResultCalculatorService::class)->calculateResult($session);

        $this->assertNotNull($result);
        $this->assertSame($career->id, $result->career_id);
        $this->assertSame('Licenciatura en Filosofía', $result->career_name);
    }

    public function test_un_resultado_sin_snapshot_usa_la_carrera_del_candidato(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $result = $this->resultado($candidate, $this->sesion($candidate), null);

        $this->assertNull($result->career_id);
        $this->assertSame('Licenciatura en Filosofía', $result->career_name);
    }

    public function test_la_carrera_se_ve_en_la_tabla_y_el_detalle_del_resultado(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $result = $this->resultado($candidate, $this->sesion($candidate), $career->id);

        $this->autenticarComo($this->admin());

        Livewire::test(ListTestResults::class)
            ->assertSee('Licenciatura en Filosofía');

        Livewire::test(ViewTestResult::class, ['record' => $result->getRouteKey()])
            ->assertSee('Licenciatura en Filosofía');
    }

    public function test_la_carrera_se_ve_en_la_tabla_y_el_detalle_del_candidato(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);

        $this->autenticarComo($this->admin());

        Livewire::test(ListCandidates::class)
            ->assertSee('Licenciatura en Filosofía');

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
            ->assertSee('Licenciatura en Filosofía');
    }

    // -------------------------------------------------- C3 filtro de carrera

    public function test_el_filtro_de_carrera_muestra_solo_sus_resultados(): void
    {
        $filosofia = $this->carrera('L10405', 'Licenciatura en Filosofía');
        $psicologia = $this->carrera('L10407', 'Licenciatura en Psicología');

        $resultadoFilosofia = $this->resultadoDeCarrera($filosofia, 1);
        $resultadoPsicologia = $this->resultadoDeCarrera($psicologia, 2);

        $this->autenticarComo($this->admin());

        // Sin filtro: consolidado general, aparecen ambos.
        Livewire::test(ListTestResults::class)
            ->assertCanSeeTableRecords([$resultadoFilosofia, $resultadoPsicologia]);

        // Con filtro: solo la carrera elegida.
        Livewire::test(ListTestResults::class)
            ->filterTable('career_id', $filosofia->id)
            ->assertCanSeeTableRecords([$resultadoFilosofia])
            ->assertCanNotSeeTableRecords([$resultadoPsicologia]);
    }

    public function test_el_filtro_de_carrera_usa_el_snapshot_historico(): void
    {
        $filosofia = $this->carrera('L10405', 'Licenciatura en Filosofía');
        $psicologia = $this->carrera('L10407', 'Licenciatura en Psicología');

        $candidate = $this->aspirante($filosofia, 1);
        $result = $this->resultado($candidate, $this->sesion($candidate), $filosofia->id);

        // El aspirante cambia de carrera después de rendir: el resultado conserva
        // la carrera con la que se calculó.
        $candidate->update(['career_id' => $psicologia->id]);

        $this->autenticarComo($this->admin());

        Livewire::test(ListTestResults::class)
            ->filterTable('career_id', $filosofia->id)
            ->assertCanSeeTableRecords([$result]);

        Livewire::test(ListTestResults::class)
            ->filterTable('career_id', $psicologia->id)
            ->assertCanNotSeeTableRecords([$result]);
    }

    // ------------------------------------------------------- C3 PDF listado

    public function test_el_informe_individual_muestra_la_carrera_y_la_condicion(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $result = $this->resultado($candidate, $this->sesion($candidate), $career->id);

        $this->view('reports.raven-result', ['result' => $result])
            ->assertSee('Carrera:')
            ->assertSee('Licenciatura en Filosofía')
            ->assertSee('DUI/NIT:')
            ->assertSee('Condición:')
            ->assertSee('APTO');
    }

    public function test_el_informe_de_un_menor_muestra_su_id_aspirante_en_lugar_de_dui_nit(): void
    {
        $career = $this->carrera();

        $menor = Candidate::create([
            'name' => 'Menor Informe',
            'email' => 'menor.informe@example.test',
            'dui_nit' => null,
            'id_aspirante' => 'ASP-PDF-001',
            'birth_date' => now()->subYears(16)->toDateString(),
            'password' => 'clave-123456',
            'age' => 16,
            'occupation' => 'Estudiante',
            'education_level' => 'Bachillerato',
            'career_id' => $career->id,
            'is_active' => true,
            'test_completed' => true,
            'test_completed_at' => now(),
        ]);

        $result = $this->resultado($menor, $this->sesion($menor), $career->id);

        $this->view('reports.raven-result', ['result' => $result])
            ->assertSee('ID de Aspirante:')
            ->assertSee('ASP-PDF-001')
            ->assertDontSee('DUI/NIT:');
    }

    public function test_la_vista_del_listado_agrupa_por_carrera_y_muestra_la_condicion(): void
    {
        $filosofia = $this->carrera('L10405', 'Licenciatura en Filosofía');
        $psicologia = $this->carrera('L10407', 'Licenciatura en Psicología');

        $resultadoFilosofia = $this->resultadoDeCarrera($filosofia, 1);
        $resultadoPsicologia = $this->resultadoDeCarrera($psicologia, 2);

        $this->view('reports.raven-results-listing', [
            'resultados' => $resultadoFilosofia->newCollection([$resultadoFilosofia, $resultadoPsicologia]),
            'career' => null,
            'scope' => 'consolidado',
        ])
            ->assertSee('Consolidado general')
            ->assertSee('Licenciatura en Filosofía')
            ->assertSee('Licenciatura en Psicología')
            ->assertSee('APTO');
    }

    public function test_el_listado_pdf_consolidado_genera_archivo_y_se_audita(): void
    {
        $filosofia = $this->carrera('L10405', 'Licenciatura en Filosofía');
        $psicologia = $this->carrera('L10407', 'Licenciatura en Psicología');

        $this->resultadoDeCarrera($filosofia, 1);
        $this->resultadoDeCarrera($psicologia, 2);

        $admin = $this->admin();
        $this->autenticarComo($admin);

        Livewire::test(ListTestResults::class)
            ->callAction(TestAction::make('pdf_listado')->table())
            ->assertFileDownloaded();

        $log = ActivityLog::where('event', ActivityLogService::EVENT_EXPORTED)->latest('id')->firstOrFail();

        $this->assertSame($admin->id, $log->causer_id);
        $this->assertSame('pdf', $log->properties['export_format']);
        $this->assertSame('consolidado', $log->properties['report_scope']);
        $this->assertSame(2, $log->properties['results_count']);
        $this->assertNull($log->properties['career_id']);
    }

    public function test_el_listado_pdf_por_carrera_se_audita_con_la_carrera(): void
    {
        $filosofia = $this->carrera('L10405', 'Licenciatura en Filosofía');
        $psicologia = $this->carrera('L10407', 'Licenciatura en Psicología');

        $this->resultadoDeCarrera($filosofia, 1);
        $this->resultadoDeCarrera($psicologia, 2);

        $admin = $this->admin();
        $this->autenticarComo($admin);

        Livewire::test(ListTestResults::class)
            ->filterTable('career_id', $filosofia->id)
            ->callAction(TestAction::make('pdf_listado')->table())
            ->assertFileDownloaded();

        $log = ActivityLog::where('event', ActivityLogService::EVENT_EXPORTED)->latest('id')->firstOrFail();

        $this->assertSame('por_carrera', $log->properties['report_scope']);
        $this->assertSame($filosofia->id, $log->properties['career_id']);
        $this->assertSame('Licenciatura en Filosofía', $log->properties['career_name']);
        $this->assertSame(1, $log->properties['results_count']);
    }

    public function test_la_exportacion_excel_respeta_el_filtro_de_carrera(): void
    {
        $filosofia = $this->carrera('L10405', 'Licenciatura en Filosofía');
        $psicologia = $this->carrera('L10407', 'Licenciatura en Psicología');

        $this->resultadoDeCarrera($filosofia, 1);
        $this->resultadoDeCarrera($psicologia, 2);

        $this->autenticarComo($this->admin());

        Livewire::test(ListTestResults::class)
            ->filterTable('career_id', $filosofia->id)
            ->callAction(TestAction::make('exportar_excel')->table())
            ->assertFileDownloaded();

        $log = ActivityLog::where('event', ActivityLogService::EVENT_EXPORTED)->latest('id')->firstOrFail();

        $this->assertSame('xlsx', $log->properties['export_format']);
    }

    // ------------------------------------------------------- C3 permisos

    public function test_el_evaluador_solo_ve_el_informe_individual(): void
    {
        $career = $this->carrera();
        $result = $this->resultadoDeCarrera($career);

        $this->autenticarComo($this->evaluador());

        Livewire::test(ListTestResults::class)
            ->assertActionHidden(TestAction::make('pdf_listado')->table())
            ->assertActionVisible(TestAction::make('pdf')->table($result));
    }

    public function test_admin_y_reporter_pueden_descargar_el_listado(): void
    {
        $career = $this->carrera();
        $this->resultadoDeCarrera($career);

        foreach ([$this->admin(), $this->reporter()] as $usuario) {
            $this->autenticarComo($usuario);

            Livewire::test(ListTestResults::class)
                ->assertActionVisible(TestAction::make('pdf_listado')->table());
        }
    }
}
