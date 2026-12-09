<?php

namespace App\Services;

use App\Models\ReformaTributariaVigencia;
use Carbon\Carbon;

/**
 * Motor centralizado da Reforma Tributária (LC 214/2025 e NT 2025.002).
 *
 * Responsável por:
 * - Resolver vigência por data de emissão (2026 teste vs 2027+ transição real);
 * - Definir obrigatoriedade de IBS/CBS para CRT 1 e 4 (Simples Nacional / MEI a partir de 04/01/2027 ou Simples Híbrido);
 * - Controlar extinção de PIS/COFINS e zeragem de IPI (salvo ZFM) a partir de 01/01/2027;
 * - Calcular base de cálculo correta de IBS/CBS (vProd - vDesc + vFrete + vOutro) e reduções (gRed);
 * - Calcular Imposto Seletivo (IS) quando aplicável em 2027+;
 * - Validar campos obrigatórios antes do envio à SEFAZ.
 */
class ReformaTributariaService
{
    public const SCHEMA_ATUAL = 'PL_010_V1.30';

    /**
     * Resolve a vigência aplicável para a data de emissão informada.
     */
    public function resolverVigencia(?string $dataEmissao = null): ReformaTributariaVigencia
    {
        $vigencia = ReformaTributariaVigencia::paraData($dataEmissao);

        if ($vigencia) {
            return $vigencia;
        }

        $data = $dataEmissao ? Carbon::parse($dataEmissao) : Carbon::now();
        $eh2027OuMaior = $data->year >= 2027;

        $fallback = new ReformaTributariaVigencia();
        $fallback->ano = $data->year;
        $fallback->descricao = $eh2027OuMaior ? 'Fallback 2027+' : 'Fallback 2026';
        $fallback->data_inicio = $data->copy()->startOfYear()->format('Y-m-d');
        $fallback->data_fim = $data->copy()->endOfYear()->format('Y-m-d');
        $fallback->aliquota_ibs_uf = 0.1000;
        $fallback->aliquota_ibs_mun = 0.0000;
        $fallback->aliquota_cbs = $eh2027OuMaior ? 8.7000 : 0.9000;
        $fallback->extinguir_pis_cofins = $eh2027OuMaior;
        $fallback->zerar_ipi_exceto_zfm = $eh2027OuMaior;
        $fallback->exigir_crt_simples_mei = $eh2027OuMaior;
        $fallback->data_inicio_crt_simples_mei = $eh2027OuMaior ? '2027-01-04' : null;
        $fallback->ativo = true;

        return $fallback;
    }

    /**
     * Verifica se o emitente deve gerar o grupo IBSCBS na data de emissão.
     *
     * - CRT 2 e 3 (Regime Normal / Sublimite): obrigatório desde 2026.
     * - CRT 1 e 4 (Simples Nacional / MEI):
     *     - Se simples_hibrido = true: obrigatório desde 2026;
     *     - Caso contrário: obrigatório a partir de 04/01/2027 (NT 2025.002).
     */
    public function deveGerarIBSCBS(int $crt, $emitente = null, ?string $dataEmissao = null): bool
    {
        if ($crt === 2 || $crt === 3) {
            return true;
        }

        if ($emitente && !empty($emitente->simples_hibrido)) {
            return true;
        }

        $vigencia = $this->resolverVigencia($dataEmissao);
        if (!$vigencia->exigir_crt_simples_mei) {
            return false;
        }

        $data = $dataEmissao
            ? Carbon::parse($dataEmissao)->format('Y-m-d')
            : Carbon::now()->format('Y-m-d');

        $inicioSimples = $vigencia->data_inicio_crt_simples_mei
            ? Carbon::parse($vigencia->data_inicio_crt_simples_mei)->format('Y-m-d')
            : '2027-01-04';

        return $data >= $inicioSimples;
    }

    /**
     * Em 01/01/2027 PIS e COFINS são extintos pela CBS.
     */
    public function deveExtinguirPisCofins(?string $dataEmissao = null): bool
    {
        return (bool) $this->resolverVigencia($dataEmissao)->extinguir_pis_cofins;
    }

    /**
     * Em 01/01/2027 o IPI é zerado, exceto para produtos que concorrem com a Zona Franca de Manaus.
     */
    public function deveZerarIpi($itemOuProduto = null, ?string $dataEmissao = null): bool
    {
        $vigencia = $this->resolverVigencia($dataEmissao);
        if (!$vigencia->zerar_ipi_exceto_zfm) {
            return false;
        }

        $concorreZfm = (bool) (
            ($itemOuProduto->concorre_zfm ?? false)
            || ($itemOuProduto->produto->concorre_zfm ?? false)
        );

        return !$concorreZfm;
    }

    /**
     * Calcula os dados de IBS, CBS e Imposto Seletivo (IS) de um item fiscal.
     */
    public function calcularItem(
        $item,
        $natureza,
        float $vProd,
        float $vDesc = 0.0,
        float $vFrete = 0.0,
        float $vOutro = 0.0,
        ?string $dataEmissao = null,
        int $crt = 1,
        $emitente = null
    ): array {
        $vigencia = $this->resolverVigencia($dataEmissao);
        $gerarIbsCbs = $this->deveGerarIBSCBS($crt, $emitente, $dataEmissao);

        $produto = is_object($item) && isset($item->produto) ? $item->produto : null;

        // Base de cálculo legal (LC 214/2025): valor do item - desconto + frete + outras despesas, sem o próprio IBS/CBS
        $vBC = max(0.0, round($vProd - $vDesc + $vFrete + $vOutro, 2));

        // Hierarquia: item -> produto -> natureza -> padrão
        $regime = $this->primeiroNaoVazio([
            $item->regime_ibscbs ?? null,
            $produto->regime_ibscbs ?? null,
            $natureza->regime_ibscbs ?? null,
        ], 'integral');

        $cst = $this->primeiroNaoVazio([
            $item->cst_ibscbs ?? null,
            $produto->cst_ibscbs ?? null,
            $natureza->cst_ibscbs ?? null,
        ], $this->cstPadraoPorRegime($regime));

        $cClassTrib = $this->primeiroNaoVazio([
            $item->c_class_trib ?? null,
            $produto->c_class_trib ?? null,
            $natureza->c_class_trib ?? null,
        ], $this->classTribPadraoPorRegime($regime));

        $percRedIbs = (float) $this->primeiroMaiorQueZero([
            $item->perc_red_ibs ?? 0,
            $produto->perc_red_ibs ?? 0,
            $natureza->perc_red_ibs ?? 0,
        ], $regime === 'zerada' ? 100.0 : 0.0);

        $percRedCbs = (float) $this->primeiroMaiorQueZero([
            $item->perc_red_cbs ?? 0,
            $produto->perc_red_cbs ?? 0,
            $natureza->perc_red_cbs ?? 0,
        ], $regime === 'zerada' ? 100.0 : 0.0);

        // Alíquotas base vêm da vigência por data de emissão (não sobrescreve 2026 vs 2027)
        $pIbsUf = (float) $vigencia->aliquota_ibs_uf;
        $pIbsMun = (float) $vigencia->aliquota_ibs_mun;
        $pCbs = (float) $vigencia->aliquota_cbs;

        // Se o item/produto/natureza tiver alíquota explícita diferente dos legados (0, 0.05, 0.10) no ano-teste 2026
        if ($vigencia->ano <= 2026) {
            $customIbs = $this->aliquotaCustomizada([
                $natureza->perc_ibs ?? null,
                $item->perc_ibs ?? null,
                $produto->perc_ibs ?? null,
            ]);
            if ($customIbs !== null) {
                $pIbsUf = $customIbs;
            }

            $customCbs = $this->aliquotaCustomizada([
                $natureza->perc_cbs ?? null,
                $item->perc_cbs ?? null,
                $produto->perc_cbs ?? null,
            ]);
            if ($customCbs !== null) {
                $pCbs = $customCbs;
            }
        }

        // Isento / Imune / Não incidência (CST 400/410) não gera gIBSCBS
        $semTributacao = in_array($cst, ['400', '410'], true) || $regime === 'isenta';

        $pIbsUfEfet = $percRedIbs > 0 ? round($pIbsUf * (1 - ($percRedIbs / 100)), 4) : $pIbsUf;
        $pIbsMunEfet = $percRedIbs > 0 ? round($pIbsMun * (1 - ($percRedIbs / 100)), 4) : $pIbsMun;
        $pCbsEfet = $percRedCbs > 0 ? round($pCbs * (1 - ($percRedCbs / 100)), 4) : $pCbs;

        if ($semTributacao) {
            $vIbsUf = 0.0;
            $vIbsMun = 0.0;
            $vIbs = 0.0;
            $vCbs = 0.0;
        } else {
            $vIbsUf = round($vBC * ($pIbsUfEfet / 100), 2);
            $vIbsMun = round($vBC * ($pIbsMunEfet / 100), 2);
            $vIbs = round($vIbsUf + $vIbsMun, 2);
            $vCbs = round($vBC * ($pCbsEfet / 100), 2);
        }

        // Imposto Seletivo (IS) — ativo a partir de 2027 para produtos marcados com incide_is
        $incideIs = (bool) (
            ($item->incide_is ?? false)
            || ($produto->incide_is ?? false)
            || ($natureza->incide_is ?? false)
        );
        $gerarIs = $vigencia->ano >= 2027 && $incideIs;

        $cstIs = $this->primeiroNaoVazio([
            $item->cst_is ?? null,
            $produto->cst_is ?? null,
            $natureza->cst_is ?? null,
        ], '000');

        $cClassTribIs = $this->primeiroNaoVazio([
            $item->c_class_trib_is ?? null,
            $produto->c_class_trib_is ?? null,
            $natureza->c_class_trib_is ?? null,
        ], '000001');

        $pIs = (float) $this->primeiroMaiorQueZero([
            $item->perc_is ?? 0,
            $produto->perc_is ?? 0,
            $natureza->perc_is ?? 0,
        ], 0.0);

        $vIs = $gerarIs ? round($vBC * ($pIs / 100), 2) : 0.0;

        return [
            'vigencia' => $vigencia,
            'gerar_ibscbs' => $gerarIbsCbs,
            'sem_tributacao' => $semTributacao,
            'regime_ibscbs' => $regime,
            'cst_ibscbs' => $cst,
            'c_class_trib' => str_pad(preg_replace('/[^0-9]/', '', $cClassTrib), 6, '0', STR_PAD_LEFT),
            'vBC' => $vBC,
            'pIBSUF' => $pIbsUf,
            'pRedIBS' => $percRedIbs,
            'pIBSUFEfet' => $pIbsUfEfet,
            'vIBSUF' => $vIbsUf,
            'pIBSMun' => $pIbsMun,
            'pIBSMunEfet' => $pIbsMunEfet,
            'vIBSMun' => $vIbsMun,
            'vIBS' => $vIbs,
            'pCBS' => $pCbs,
            'pRedCBS' => $percRedCbs,
            'pCBSEfet' => $pCbsEfet,
            'vCBS' => $vCbs,
            'gerar_is' => $gerarIs,
            'cst_is' => $cstIs,
            'c_class_trib_is' => str_pad(preg_replace('/[^0-9]/', '', $cClassTribIs), 6, '0', STR_PAD_LEFT),
            'vBCIS' => $vBC,
            'pIS' => $pIs,
            'vIS' => $vIs,
            'extinguir_pis_cofins' => (bool) $vigencia->extinguir_pis_cofins,
            'zerar_ipi' => $this->deveZerarIpi($item, $dataEmissao),
        ];
    }

    /**
     * Monta o stdClass para $nfe->tagIBSCBS() a partir do cálculo do item.
     */
    public function montarStdTagIBSCBS(int $itemIndex, array $calc, bool $isDevolucao = false): \stdClass
    {
        $std = new \stdClass();
        $std->item = $itemIndex;
        $std->CST = $calc['cst_ibscbs'];
        $std->cClassTrib = $calc['c_class_trib'];

        if (!$calc['sem_tributacao']) {
            $std->vBC = number_format($calc['vBC'], 2, '.', '');

            // IBS UF
            $std->gIBSUF_pIBSUF = number_format($calc['pIBSUF'], 4, '.', '');
            if ($calc['pRedIBS'] > 0) {
                $std->gIBSUF_pRedAliq = number_format($calc['pRedIBS'], 4, '.', '');
                $std->gIBSUF_pAliqEfet = number_format($calc['pIBSUFEfet'], 4, '.', '');
            }
            if ($isDevolucao && $calc['vIBSUF'] > 0) {
                $std->gIBSUF_vDevTrib = number_format($calc['vIBSUF'], 2, '.', '');
            }
            $std->gIBSUF_vIBSUF = number_format($calc['vIBSUF'], 2, '.', '');

            // IBS Municipal
            $std->gIBSMun_pIBSMun = number_format($calc['pIBSMun'], 4, '.', '');
            if ($calc['pRedIBS'] > 0 && $calc['pIBSMun'] > 0) {
                $std->gIBSMun_pRedAliq = number_format($calc['pRedIBS'], 4, '.', '');
                $std->gIBSMun_pAliqEfet = number_format($calc['pIBSMunEfet'], 4, '.', '');
            }
            $std->gIBSMun_vIBSMun = number_format($calc['vIBSMun'], 2, '.', '');

            $std->vIBS = number_format($calc['vIBS'], 2, '.', '');

            // CBS Federal
            $std->gCBS_pCBS = number_format($calc['pCBS'], 4, '.', '');
            if ($calc['pRedCBS'] > 0) {
                $std->gCBS_pRedAliq = number_format($calc['pRedCBS'], 4, '.', '');
                $std->gCBS_pAliqEfet = number_format($calc['pCBSEfet'], 4, '.', '');
            }
            if ($isDevolucao && $calc['vCBS'] > 0) {
                $std->gCBS_vDevTrib = number_format($calc['vCBS'], 2, '.', '');
            }
            $std->gCBS_vCBS = number_format($calc['vCBS'], 2, '.', '');
            $std->vCBS = number_format($calc['vCBS'], 2, '.', '');
        }

        return $std;
    }

    /**
     * Monta o stdClass para $nfe->tagIS() (Imposto Seletivo) quando aplicável.
     */
    public function montarStdTagIS(int $itemIndex, array $calc, $item = null): \stdClass
    {
        $std = new \stdClass();
        $std->item = $itemIndex;
        $std->CSTIS = $calc['cst_is'];
        $std->cClassTribIS = $calc['c_class_trib_is'];
        $std->vBCIS = number_format($calc['vBCIS'], 2, '.', '');
        $std->pIS = number_format($calc['pIS'], 4, '.', '');
        $std->vIS = number_format($calc['vIS'], 2, '.', '');

        if ($item && isset($item->produto->unidade) && isset($item->quantidade)) {
            $std->uTrib = $item->produto->unidade;
            $std->qTrib = number_format((float) $item->quantidade, 4, '.', '');
        }

        return $std;
    }

    /**
     * Validação pré-envio à SEFAZ: evita transmissões fadadas à rejeição.
     */
    public function validarDocumento($documento, $emitente, ?string $dataEmissao = null): array
    {
        $erros = [];
        $avisos = [];

        $crt = method_exists($emitente, 'getCRT')
            ? (int) $emitente->getCRT()
            : ($emitente->tributacao === 'Regime Normal' ? 3 : 1);

        $gerarIbsCbs = $this->deveGerarIBSCBS($crt, $emitente, $dataEmissao);
        $vigencia = $this->resolverVigencia($dataEmissao);

        if (!$documento->itens || count($documento->itens) === 0) {
            $erros[] = 'O documento não possui itens cadastrados.';
            return ['valido' => false, 'erros' => $erros, 'avisos' => $avisos];
        }

        foreach ($documento->itens as $idx => $item) {
            $num = $idx + 1;
            $nome = $item->produto->nome ?? "Item #{$num}";

            $ncm = preg_replace('/[^0-9]/', '', (string) ($item->ncm ?: ($item->produto->ncm ?? '')));
            if (strlen($ncm) !== 8) {
                $erros[] = "Item {$num} ({$nome}): NCM inválido ou ausente ('{$ncm}'). O NCM deve conter exatamente 8 dígitos.";
            }

            if (empty($item->cfop)) {
                $erros[] = "Item {$num} ({$nome}): CFOP não informado.";
            }

            if ($gerarIbsCbs) {
                $cst = $this->primeiroNaoVazio([
                    $item->cst_ibscbs ?? null,
                    $item->produto->cst_ibscbs ?? null,
                    $documento->natureza->cst_ibscbs ?? null,
                ], null);

                $cClass = $this->primeiroNaoVazio([
                    $item->c_class_trib ?? null,
                    $item->produto->c_class_trib ?? null,
                    $documento->natureza->c_class_trib ?? null,
                ], null);

                if (empty($cst)) {
                    $avisos[] = "Item {$num} ({$nome}): CST IBS/CBS não definido no cadastro (será aplicado padrão pelo regime).";
                }
                if (empty($cClass)) {
                    $avisos[] = "Item {$num} ({$nome}): cClassTrib não definido no cadastro (será aplicado padrão pelo regime).";
                }

                $incideIs = (bool) (($item->incide_is ?? false) || ($item->produto->incide_is ?? false));
                if ($vigencia->ano >= 2027 && $incideIs) {
                    $cstIs = $this->primeiroNaoVazio([$item->cst_is ?? null, $item->produto->cst_is ?? null], null);
                    $cClassIs = $this->primeiroNaoVazio([$item->c_class_trib_is ?? null, $item->produto->c_class_trib_is ?? null], null);
                    if (empty($cstIs) || empty($cClassIs)) {
                        $erros[] = "Item {$num} ({$nome}): marcado com Imposto Seletivo (IS), mas faltam CST IS ou cClassTribIS.";
                    }
                }
            }
        }

        return [
            'valido' => count($erros) === 0,
            'erros' => $erros,
            'avisos' => $avisos,
        ];
    }

    public static function regimesIbsCbs(): array
    {
        return [
            'integral' => 'Tributação Integral (CST 000)',
            'reduzida' => 'Alíquota Reduzida — LC 214/2025 (CST 200)',
            'zerada' => 'Alíquota Zero / Cesta Básica (CST 200)',
            'isenta' => 'Isenção / Imunidade / Não Incidência (CST 400/410)',
            'monofasica' => 'Tributação Monofásica (CST 620)',
        ];
    }

    private function cstPadraoPorRegime(string $regime): string
    {
        return match ($regime) {
            'reduzida', 'zerada' => '200',
            'isenta' => '400',
            'monofasica' => '620',
            default => '000',
        };
    }

    private function classTribPadraoPorRegime(string $regime): string
    {
        return match ($regime) {
            'reduzida' => '200001',
            'zerada' => '200003',
            'isenta' => '400001',
            'monofasica' => '620001',
            default => '000001',
        };
    }

    private function primeiroNaoVazio(array $valores, $padrao)
    {
        foreach ($valores as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return trim((string) $v);
            }
        }
        return $padrao;
    }

    private function primeiroMaiorQueZero(array $valores, float $padrao): float
    {
        foreach ($valores as $v) {
            if (is_numeric($v) && (float) $v > 0) {
                return (float) $v;
            }
        }
        return $padrao;
    }

    private function aliquotaCustomizada(array $valores): ?float
    {
        foreach ($valores as $v) {
            if (is_numeric($v)) {
                $f = round((float) $v, 4);
                // Ignora zeros e defaults legados da migration antiga (0.05 / 0.10)
                if ($f > 0 && !in_array($f, [0.05, 0.10], true)) {
                    return $f;
                }
            }
        }
        return null;
    }
}

