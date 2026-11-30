<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Rota de saúde (/up): responde em texto simples, sem carregar fonte ou script externos
 * (a página padrão do Laravel carregava recursos bloqueados pela CSP do sistema).
 */
class SaudeTest extends TestCase
{
    public function test_up_responde_ok_em_texto_simples(): void
    {
        $resposta = $this->get('/up');

        $resposta->assertOk();
        $this->assertSame('OK', $resposta->getContent());
        $this->assertStringStartsWith('text/plain', $resposta->headers->get('Content-Type'));
    }
}
