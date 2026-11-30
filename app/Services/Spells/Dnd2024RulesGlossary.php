<?php

namespace App\Services\Spells;

class Dnd2024RulesGlossary
{
    public function entries(): array
    {
        return [
            'blinded' => 'Cego: não enxerga e falha em testes que exigem visão. Seus ataques têm desvantagem e ataques contra você têm vantagem.',
            'charmed' => 'Enfeitiçado: não pode atacar nem causar dano ao encantador com habilidades ou efeitos mágicos. O encantador tem vantagem nas interações sociais com você.',
            'deafened' => 'Surdo: não ouve e falha automaticamente em testes de habilidade que dependem da audição.',
            'exhaustion' => 'Exaustão: cada nível reduz em 2 os testes de d20 e em 5 pés a Velocidade. O sexto nível é fatal. Descanso longo reduz um nível.',
            'frightened' => 'Amedrontado: desvantagem em testes de habilidade e ataques enquanto a fonte estiver visível; não pode se aproximar dela voluntariamente.',
            'grappled' => 'Agarrado: Velocidade 0; desvantagem em ataques contra outros alvos que não o agarrador, que pode deslocá-lo.',
            'incapacitated' => 'Incapacitado: não realiza ações, ações bônus ou reações, não fala, perde concentração e tem desvantagem na Iniciativa.',
            'invisible' => 'Invisível: vantagem na Iniciativa; efeitos que exigem visão não podem escolhê-lo se o observador não o vê. Contra quem não o vê, tem vantagem nos ataques e impõe desvantagem aos ataques recebidos.',
            'paralyzed' => 'Paralisado: incapacitado, Velocidade 0, falha em salvaguardas de Força e Destreza. Ataques recebidos têm vantagem; acertos a até 5 pés são críticos.',
            'petrified' => 'Petrificado: transformado em substância sólida, incapacitado, Velocidade 0, falha em salvaguardas de Força e Destreza. Ataques recebidos têm vantagem; resistência a todo dano e imunidade à condição Envenenado.',
            'poisoned' => 'Envenenado: desvantagem em ataques e testes de habilidade.',
            'prone' => 'Caído: rasteja ou gasta metade da Velocidade para levantar; ataques próprios com desvantagem. Ataques recebidos têm vantagem a até 5 pés e desvantagem além disso.',
            'restrained' => 'Impedido: Velocidade 0; ataques próprios e salvaguardas de Destreza com desvantagem; ataques recebidos com vantagem.',
            'stunned' => 'Atordoado: incapacitado, falha em salvaguardas de Força e Destreza e ataques recebidos têm vantagem.',
            'unconscious' => 'Inconsciente: incapacitado e caído, solta objetos, Velocidade 0, falha em salvaguardas de Força e Destreza. Ataques recebidos têm vantagem; acertos a até 5 pés são críticos.',
            'concentration' => 'Concentração: um efeito por vez. Sofrer dano exige salvaguarda de Constituição (CD 10 ou metade do dano, o maior, limitada a 30). Incapacitação ou morte encerra a concentração.',
            'ritual' => 'Ritual: quando elegível, a magia leva 10 minutos adicionais, não gasta espaço e não pode ser conjurada em círculo superior.',
            'advantage' => 'Vantagem: role dois d20 e use o maior resultado.',
            'disadvantage' => 'Desvantagem: role dois d20 e use o menor resultado.',
            'bloodied' => 'Ferido: metade dos pontos de vida máximos ou menos.',
            'difficult terrain' => 'Terreno difícil: cada pé de deslocamento custa um pé adicional.',
            'bonus action' => 'Ação bônus: no máximo uma por turno, quando uma regra permite.',
            'reaction' => 'Reação: resposta a um gatilho; após usá-la, aguarde o início do próximo turno para usar outra.',
        ];
    }
}
