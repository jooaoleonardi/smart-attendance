<?php

namespace Tests\Unit;

use App\Support\AulasDaMateria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioAcademico;
use Tests\TestCase;

class AulasDaMateriaTest extends TestCase
{
    use RefreshDatabase, CriaCenarioAcademico;

    public function test_lista_uma_linha_por_aula_com_total_de_presentes(): void
    {
        [$professor, $materia] = $this->professorComMateria();
        $a1 = $this->alunoMatriculado($materia);
        $a2 = $this->alunoMatriculado($materia);
        $this->registrarAula($materia, $professor, [$a1, $a2], '2026-11-03');
        $this->registrarAula($materia, $professor, [$a1], '2026-11-10');

        $aulas = AulasDaMateria::listar($materia->id);

        $this->assertCount(2, $aulas);
        $this->assertSame('2026-11-10', $aulas[0]->data_aula);
        $this->assertSame(1, $aulas[0]->presentes);
        $this->assertSame(2, $aulas[1]->presentes);
    }

    public function test_faltas_do_aluno_exclui_aulas_com_presenca(): void
    {
        [$professor, $materia] = $this->professorComMateria();
        $a1 = $this->alunoMatriculado($materia);
        $a2 = $this->alunoMatriculado($materia);
        $this->registrarAula($materia, $professor, [$a1, $a2], '2026-11-03');
        $faltou = $this->registrarAula($materia, $professor, [$a1], '2026-11-10');

        $faltas = AulasDaMateria::faltasDoAluno($materia->id, $a2->id);

        $this->assertCount(1, $faltas);
        $this->assertSame($faltou, $faltas[0]->codigo_aula);
        $this->assertCount(0, AulasDaMateria::faltasDoAluno($materia->id, $a1->id));
    }

    public function test_aula_retorna_null_para_codigo_de_outra_materia(): void
    {
        [$professor, $materia] = $this->professorComMateria();
        [$p2, $outra] = $this->professorComMateria();
        $a = $this->alunoMatriculado($outra);
        $codigo = $this->registrarAula($outra, $p2, [$a]);

        $this->assertNull(AulasDaMateria::aula($materia->id, $codigo));
        $this->assertNotNull(AulasDaMateria::aula($outra->id, $codigo));
    }

    public function test_faltas_por_materia_nao_misturam_aulas_de_outra_materia(): void
    {
        // Com uma única coleção compartilhada entre as matérias, a falta de uma aparecia em todas
        [$profA, $materiaA] = $this->professorComMateria();
        [$profB, $materiaB] = $this->professorComMateria();
        $aluno = $this->alunoMatriculado($materiaA);
        \Illuminate\Support\Facades\DB::table('aluno_materia')->insert(['aluno_id' => $aluno->id, 'materia_id' => $materiaB->id]);
        $colegaA = $this->alunoMatriculado($materiaA);
        $colegaB = $this->alunoMatriculado($materiaB);
        $aulaA = $this->registrarAula($materiaA, $profA, [$colegaA], '2026-11-03');
        $aulaB = $this->registrarAula($materiaB, $profB, [$colegaB], '2026-11-04');

        $faltas = AulasDaMateria::faltasDoAlunoPorMateria($aluno->id, [$materiaA->id, $materiaB->id]);

        $this->assertSame([$aulaA], $faltas[$materiaA->id]->pluck('codigo_aula')->all());
        $this->assertSame([$aulaB], $faltas[$materiaB->id]->pluck('codigo_aula')->all());
    }

    public function test_tela_de_justificativas_lista_cada_falta_so_na_sua_materia(): void
    {
        [$profA, $materiaA] = $this->professorComMateria();
        [$profB, $materiaB] = $this->professorComMateria();
        $aluno = $this->alunoMatriculado($materiaA);
        \Illuminate\Support\Facades\DB::table('aluno_materia')->insert(['aluno_id' => $aluno->id, 'materia_id' => $materiaB->id]);
        $aulaA = $this->registrarAula($materiaA, $profA, [$this->alunoMatriculado($materiaA)], '2026-11-03');
        $aulaB = $this->registrarAula($materiaB, $profB, [$this->alunoMatriculado($materiaB)], '2026-11-04');

        $this->actingAs($aluno, 'alunos')->get('/aluno/justificativas')
            ->assertOk()
            ->assertSee('value="' . $aulaA . '" data-materia="' . $materiaA->id . '"', false)
            ->assertSee('value="' . $aulaB . '" data-materia="' . $materiaB->id . '"', false)
            ->assertDontSee('value="' . $aulaA . '" data-materia="' . $materiaB->id . '"', false)
            ->assertDontSee('value="' . $aulaB . '" data-materia="' . $materiaA->id . '"', false);
    }
}
