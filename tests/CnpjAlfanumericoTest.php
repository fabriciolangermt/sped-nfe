<?php

declare(strict_types=1);

namespace NFePHP\NFe\Tests;

use NFePHP\Common\Certificate;
use NFePHP\NFe\Tests\Common\ToolsFake;

/**
 * CNPJ alfanumérico (IN RFB 2.229/2024) nos eventos e na distribuição, validados nos esquemas PL_010i.
 */
class CnpjAlfanumericoTest extends NFeTestCase
{
    private const CNPJS = ['12345678000195', '12ABC345000188', '12ABC34501DE35'];

    private function tools(string $cnpj): ToolsFake
    {
        $config = json_decode($this->configJson, true);
        $config['cnpj'] = $cnpj;
        $config['schemes'] = 'PL_010i';
        return new ToolsFake(json_encode($config), Certificate::readPfx($this->contentpfx, $this->passwordpfx));
    }

    private function chave(string $cnpj): string
    {
        return '352612' . $cnpj . '550010000000011123456780';
    }

    public function cnpjs(): array
    {
        return array_map(fn($cnpj) => [$cnpj], self::CNPJS);
    }

    /**
     * @dataProvider cnpjs
     */
    public function test_cancelamento_e_carta_de_correcao(string $cnpj): void
    {
        $chave = $this->chave($cnpj);
        $tools = $this->tools($cnpj);
        $tools->sefazCancela($chave, 'Justificativa do cancelamento', '135260000000001');
        $this->assertStringContainsString("ID110111{$chave}01", $tools->getRequest());
        $tools->sefazCCe($chave, 'Texto da carta de correcao');
        $this->assertStringContainsString("ID110110{$chave}01", $tools->getRequest());
    }

    /**
     * @dataProvider cnpjs
     */
    public function test_manifestacao_da_nota_do_fornecedor(string $cnpj): void
    {
        $chave = $this->chave($cnpj);
        $tools = $this->tools(self::CNPJS[0]);
        $tools->sefazManifesta($chave, 210210);
        $this->assertStringContainsString("ID210210{$chave}01", $tools->getRequest());
    }

    /**
     * @dataProvider cnpjs
     */
    public function test_distribuicao_por_cnpj_e_por_chave(string $cnpj): void
    {
        $tools = $this->tools($cnpj);
        $tools->sefazDistDFe(0);
        $this->assertStringContainsString("<CNPJ>{$cnpj}</CNPJ>", $tools->getRequest());
        $chave = $this->chave($cnpj);
        $tools = $this->tools(self::CNPJS[0]);
        $tools->sefazDownload($chave);
        $this->assertStringContainsString("<chNFe>{$chave}</chNFe>", $tools->getRequest());
    }
}
