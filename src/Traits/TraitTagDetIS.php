<?php

namespace NFePHP\NFe\Traits;

use NFePHP\Common\DOMImproved;
use stdClass;
use DOMElement;
use DOMException;

/**
 * @method equilizeParameters($std, $possible)
 * @method conditionalNumberFormatting($value, $decimal = 2)
 * @property DOMImproved $dom
 * @property array $aIS
 * @property stdClass $stdIStot
 * @property bool $flagIS
 */
trait TraitTagDetIS
{
    /**
     * Grupo IS (Imposto Seletivo) UB01 pai H01
     * NT 2026.013: os valores vão no grupo gIS, com os grupos gInfAlcool (teor alcoólico)
     * e gRed (redução da alíquota). Sem vBCIS (ex.: CST 410) sai só CSTIS e cClassTribIS.
     * @param stdClass $std
     * @return DOMElement
     * @throws DOMException
     */
    public function tagIS(stdClass $std): DOMElement
    {
        $possible = [
            'item',
            'CSTIS',
            'cClassTribIS',
            'vBCIS',
            'pAlcool',
            'vTotalAlcoolFornecido',
            'pIS',
            'adRemIS',
            'uTrib',
            'qTrib',
            'pRedAliqIS',
            'pAliqEfetIS',
            'vIS'
        ];
        $std = $this->equilizeParameters($std, $possible);
        $identificador = "UB01 IS Item: $std->item -";
        //totalizador
        $this->flagIS = true;
        $this->stdIStot->vIS += (float) ($std->vIS ?? 0);
        //dados para calculo do vItem
        if (empty($this->aVItem[$std->item])) {
            $this->aVItem[$std->item] = $this->aVItemStruct;
        }
        $this->aVItem[$std->item]['vIS'] = ($std->vIS ?? 0);
        $is = $this->dom->createElement("IS");
        $this->dom->addChild(
            $is,
            (string) "CSTIS",
            $std->CSTIS,
            true,
            "$identificador Código de Situação Tributária do Imposto Seletivo"
        );
        $this->dom->addChild(
            $is,
            "cClassTribIS",
            (string) $std->cClassTribIS,
            true,
            "$identificador Código de Classificação Tributária do Imposto Seletivo"
        );
        if (isset($std->vBCIS)) {
            $gIS = $this->dom->createElement("gIS");
            $this->dom->addChild(
                $gIS,
                "vBCIS",
                $this->conditionalNumberFormatting($std->vBCIS),
                true,
                "$identificador Valor da Base de Cálculo do Imposto Seletivo"
            );
            if (isset($std->pAlcool)) {
                $gInfAlcool = $this->dom->createElement("gInfAlcool");
                $this->dom->addChild(
                    $gInfAlcool,
                    "pAlcool",
                    $this->conditionalNumberFormatting($std->pAlcool, 2),
                    true,
                    "$identificador Teor alcoólico"
                );
                $this->dom->addChild(
                    $gInfAlcool,
                    "vTotalAlcoolFornecido",
                    $this->conditionalNumberFormatting($std->vTotalAlcoolFornecido ?? null, 2),
                    false,
                    "$identificador Volume total de álcool fornecido no ano anterior"
                );
                $gIS->appendChild($gInfAlcool);
            }
            $this->dom->addChild(
                $gIS,
                "pIS",
                $this->conditionalNumberFormatting($std->pIS ?? 0, 4),
                true,
                "$identificador Alíquota do Imposto Seletivo"
            );
            $this->dom->addChild(
                $gIS,
                "adRemIS",
                $this->conditionalNumberFormatting($std->adRemIS ?? null, 4),
                false,
                "$identificador Alíquota específica por unidade de medida apropriada (adRemIS)"
            );
            if (!empty($std->uTrib) && !empty($std->qTrib)) {
                $this->dom->addChild(
                    $gIS,
                    "uTrib",
                    $std->uTrib,
                    true,
                    "$identificador Unidade de Medida Tributável"
                );
                $this->dom->addChild(
                    $gIS,
                    "qTrib",
                    $this->conditionalNumberFormatting($std->qTrib, 4),
                    true,
                    "$identificador Quantidade com base no campo uTrib informado"
                );
            }
            if (isset($std->pRedAliqIS)) {
                $gRed = $this->dom->createElement("gRed");
                $this->dom->addChild(
                    $gRed,
                    "pRedAliqIS",
                    $this->conditionalNumberFormatting($std->pRedAliqIS, 4),
                    true,
                    "$identificador Percentual da redução da alíquota do Imposto Seletivo"
                );
                $this->dom->addChild(
                    $gRed,
                    "pAliqEfetIS",
                    $this->conditionalNumberFormatting($std->pAliqEfetIS ?? 0, 4),
                    true,
                    "$identificador Alíquota efetiva do Imposto Seletivo"
                );
                $gIS->appendChild($gRed);
            }
            $this->dom->addChild(
                $gIS,
                "vIS",
                $this->conditionalNumberFormatting($std->vIS ?? 0),
                true,
                "$identificador Valor do Imposto Seletivo calculado"
            );
            $is->appendChild($gIS);
        }
        $this->aIS[$std->item] = $is;
        return $is;
    }
}
