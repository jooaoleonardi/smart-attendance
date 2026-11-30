# Banco de dados

PostgreSQL 17. Em produção as tabelas ficam no schema `laravel` do Supabase, separado do schema `public`, que é exposto pela API REST automática do Supabase. Nos testes automatizados, é usado SQLite em memória.

A estrutura é criada pelas migrations em [`database/migrations`](../database/migrations).

## Diagrama

```mermaid
erDiagram
    alunos ||--o{ aluno_materia : "matriculado em"
    materias ||--o{ aluno_materia : "tem"
    professores ||--o{ materia_professor : "leciona"
    materias ||--o{ materia_professor : "tem"
    alunos ||--o{ presencas : "registra"
    professores ||--o{ presencas : "abriu a chamada"
    materias ||--o{ presencas : "da aula"
    usuario_masters |o--o{ solicitacoes_acesso : "aprovou ou rejeitou"
    alunos ||--o{ justificativas : "justifica"
    materias ||--o{ justificativas : "da aula"
    materias ||--o{ presenca_ajustes : "historico"

    alunos {
        bigint id PK
        text ra "criptografado"
        string ra_search "blind index, único"
        text cpf "criptografado"
        string cpf_search "blind index, único"
        text nome
        text email "criptografado"
        string email_search "blind index, único"
        string password "bcrypt"
        text remember_token "token de primeiro acesso, criptografado"
    }
    professores {
        bigint id PK
        text cpf "criptografado"
        string cpf_search "único"
        text nome
        text email "criptografado"
        string email_search "único"
        string password
    }
    usuario_masters {
        bigint id PK
        text nome "criptografado"
        text email "criptografado"
        string email_search "único"
        string password
    }
    materias {
        bigint id PK
        string nome "único"
        string sala
        int carga_horaria
        int total_aulas "base do limite de faltas"
    }
    aluno_materia {
        bigint id PK
        bigint aluno_id FK
        bigint materia_id FK
        decimal prova1
        decimal trabalho1
        decimal trabalho2
        decimal prova2
    }
    materia_professor {
        bigint id PK
        bigint materia_id FK
        bigint professor_id FK
    }
    presencas {
        bigint id PK
        bigint aluno_id FK
        bigint professor_id FK
        bigint materia_id FK
        date data_aula
        string semestre "ex.: 2/2026"
        string horario "M, V ou N"
        string codigo_aula "identifica a chamada"
        string origem "qr, correcao ou justificativa"
    }
    presenca_ajustes {
        bigint id PK
        bigint presenca_id "sem FK: a presença pode ter sido apagada"
        bigint materia_id FK
        bigint aluno_id FK
        string codigo_aula
        string acao "marcou, desmarcou ou abonou"
        text motivo
        string autor_tipo
        bigint autor_id
    }
    justificativas {
        bigint id PK
        bigint aluno_id FK
        bigint materia_id FK
        string codigo_aula
        date data_aula
        text motivo
        string anexo_path "caminho no disco privado"
        string status "pendente, aprovada, recusada"
        text comentario_professor
        bigint decidida_por
    }
    solicitacoes_acesso {
        bigint id PK
        string tipo "aluno ou professor"
        text nome "criptografado"
        text email "criptografado"
        text cpf "criptografado"
        text ra "criptografado"
        string status "pendente, aprovado, rejeitado"
        text motivo_rejeicao
        bigint aprovado_por FK
    }
```

## Tabelas do sistema

| Tabela | Conteúdo | Observações |
|---|---|---|
| `alunos` | Alunos | `ra`, `cpf` e `email` criptografados, cada um com blind index único; *soft delete*; colunas `two_factor_*` (também em `professores` e `usuario_masters`) para a verificação em duas etapas, com segredo e códigos de recuperação criptografados |
| `professores` | Professores | `cpf` e `email` criptografados, com blind index único; *soft delete* |
| `usuario_masters` | Administradores | `nome` e `email` criptografados; *soft delete* |
| `materias` | Disciplinas | `nome` único; `total_aulas` define o limite de faltas; *soft delete* |
| `aluno_materia` | Matrículas e notas | Uma linha por aluno por matéria, com P1, T1, T2 e P2 (0 a 10, podem ficar vazias) |
| `materia_professor` | Quem leciona o quê | Uma matéria pode ter mais de um professor |
| `presencas` | Presenças | Uma linha por aluno por chamada (índice único `aluno_id` + `materia_id` + `codigo_aula`); `codigo_aula` agrupa a chamada; `origem` diz se veio do QR Code, de correção do professor ou de justificativa aprovada |
| `presenca_ajustes` | Histórico de correções e abonos | Nunca editado pela aplicação |
| `avisos_frequencia` | Avisos de baixa frequência enviados | Aluno, matéria, faltas, frequência e data; garante no máximo 1 aviso por matéria a cada 7 dias |
| `justificativa_anexos` | Atestados guardados no banco (`JUSTIFICATIVAS_DISK=banco`) | Conteúdo criptografado com a `APP_KEY` e tamanho; uma linha por justificativa, apagada junto com ela |
| `justificativas` | Justificativas de falta | Uma por falta (índice único `aluno_id` + `materia_id` + `codigo_aula`); o atestado fica no disco `justificativas`, nunca em pasta pública |
| `solicitacoes_acesso` | Pedidos públicos de cadastro | E-mail sem índice único, para permitir um novo pedido depois de uma rejeição |

## Tabelas de infraestrutura do Laravel

| Tabela | Uso |
|---|---|
| `sessions` | Sessões dos usuários (driver `database`) |
| `cache`, `cache_locks` | Códigos das chamadas (2 h) e sessões de eventos (8 h) |
| `jobs`, `job_batches`, `failed_jobs` | Fila (hoje o envio de e-mail é síncrono) |
| `users`, `password_reset_tokens` | Padrão do Laravel; não usadas pelos perfis do sistema |

## Integridade

- **Exclusão em cascata**: apagar de fato um aluno, professor ou matéria remove as matrículas, os vínculos e as presenças ligadas a ele. Como os três usam *soft delete*, o uso normal só marca o registro como excluído e preserva o histórico.
- **Unicidade de dados criptografados**: como o texto cifrado muda a cada gravação, a unicidade de e-mail, CPF e RA é garantida pelos índices únicos nas colunas `*_search`.
- **Quem aprovou um pedido**: se o administrador for removido, `solicitacoes_acesso.aprovado_por` fica vazio, sem apagar o pedido.
- **Índices nas chaves estrangeiras**: toda chave estrangeira tem índice (migration `2026_11_30_000001_add_indices_chaves_estrangeiras`, que atende ao aviso `unindexed_foreign_keys` do Supabase). A migration só cria o índice que ainda não existe.

## Dados de demonstração

O [`DatabaseSeeder`](../database/seeders/DatabaseSeeder.php) cria:

- 1 administrador, 6 professores e 21 alunos, todos com a senha `senha123`;
- 7 matérias, com professores e alunos vinculados;
- presenças em dias úteis das últimas semanas;
- para o aluno `aluno.teste@site.com`, notas lançadas e uma matéria em situação de atenção, para demonstrar os alertas.

Rodar o seed de novo não duplica dados: ele para se o administrador de teste já existir.

```bash
php artisan migrate:fresh --seed   # recria tudo do zero
```

> [!WARNING]
> Os *blind indexes* usam a `APP_KEY` como chave. Se a `APP_KEY` mudar, os dados já gravados deixam de ser encontrados. Recrie o banco ou rode `php artisan secure:data` com a chave nova.
