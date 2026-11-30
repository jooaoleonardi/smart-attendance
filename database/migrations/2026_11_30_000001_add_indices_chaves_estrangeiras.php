<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índices nas chaves estrangeiras que o assistente de desempenho do Supabase apontou sem índice
 * (lint 0001_unindexed_foreign_keys). Só cria o que ainda não existe, então pode rodar em
 * qualquer banco; as tabelas são pequenas e o índice é criado em instantes.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> tabela => colunas */
    private array $indices = [
        'aluno_materia'       => ['aluno_id', 'materia_id'],
        'avisos_frequencia'   => ['materia_id'],
        'materia_professor'   => ['materia_id', 'professor_id'],
        'presenca_ajustes'    => ['aluno_id'],
        'presencas'           => ['materia_id', 'professor_id'],
        'solicitacoes_acesso' => ['aprovado_por'],
    ];

    public function up(): void
    {
        foreach ($this->indices as $tabela => $colunas) {
            foreach ($colunas as $coluna) {
                if (Schema::hasTable($tabela) && Schema::hasColumn($tabela, $coluna) && ! Schema::hasIndex($tabela, $this->nome($tabela, $coluna))) {
                    Schema::table($tabela, fn (Blueprint $t) => $t->index($coluna, $this->nome($tabela, $coluna)));
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indices as $tabela => $colunas) {
            foreach ($colunas as $coluna) {
                if (Schema::hasTable($tabela) && Schema::hasIndex($tabela, $this->nome($tabela, $coluna))) {
                    Schema::table($tabela, fn (Blueprint $t) => $t->dropIndex($this->nome($tabela, $coluna)));
                }
            }
        }
    }

    private function nome(string $tabela, string $coluna): string
    {
        return "{$tabela}_{$coluna}_fk_index";
    }
};
