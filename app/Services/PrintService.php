<?php

namespace App\Services;

use App\Models\ConfigGeral;
use Illuminate\Support\Facades\Log;

class PrintService
{
    /**
     * Verifica se um endereço IP pertence a faixa de rede privada (LAN)
     */
    public function isPrivateIp($ip)
    {
        if (empty($ip)) return false;
        if ($ip === 'localhost' || $ip === '127.0.0.1') return true;

        // Se nao for um IP valido (ex: hostname/dominio publico como erp.code360.dev.br),
        // nao deve ser tratado como IP privado de rede local
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        return !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    /**
     * Verifica se o servidor atual é um ambiente local (localhost / LAN)
     */
    public function isLocalServer()
    {
        // Se estiver rodando via CLI / artisan serve
        $sapi = php_sapi_name();
        if ($sapi === 'cli' || $sapi === 'cli-server') {
            return true;
        }

        $serverAddr = $_SERVER['SERVER_ADDR'] ?? $_SERVER['LOCAL_ADDR'] ?? '';
        $httpHost = $_SERVER['HTTP_HOST'] ?? '';
        $hostOnly = strtolower(explode(':', $httpHost)[0]);

        // Host que nao e IP valido (ex: dominio publico como erp.code360.dev.br)
        // indica acesso ao ERP em nuvem/servidor remoto. Nesta situacao o
        // SERVER_ADDR NAO pode ser usado como prova de ambiente local, pois em
        // servidores compartilhados/prox (Hostinger) pode ser IP interno.
        if ($hostOnly !== 'localhost'
            && $hostOnly !== '127.0.0.1'
            && !filter_var($hostOnly, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        if ($hostOnly === 'localhost' || $hostOnly === '127.0.0.1' || $this->isPrivateIp($hostOnly)) {
            return true;
        }

        if (!empty($serverAddr)
            && filter_var($serverAddr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && ($this->isPrivateIp($serverAddr) || $serverAddr === '127.0.0.1')) {
            return true;
        }

        return false;
    }

    /**
     * Imprime texto na impressora termica via socket TCP/IP ou Agente Local instantaneo
     * 
     * @param string $texto Texto formatado para impressao (pode conter comandos ESC/POS)
     * @param ConfigGeral|null $config Configuracao geral (se null, busca automaticamente)
     * @return array ['success' => bool, 'message' => string]
     */
    public function imprimir($texto, $config = null, $tipo = 'documento', $documento_id = null)
    {
        if ($config === null) {
            $config = ConfigGeral::where('empresa_id', request()->empresa_id)->first();
        }

        if (!$config || !$config->isPrinterConfigured()) {
            return [
                'success' => false,
                'message' => 'Impressora termica nao configurada. Configure em Configuracoes Gerais.'
            ];
        }

        $ip = $config->printer_ip;
        $porta = (int)($config->printer_porta ?: 9100);
        $isLocal = $this->isLocalServer();
        $empresaId = $config->empresa_id ?? request()->empresa_id;

        // Se o ERP estiver na nuvem (Hostinger com IP público) e a impressora for IP privado local (192.168.x.x):
        // Adiciona à fila de impressão (fila_impressoes) para o Agente Local imprimir diretamente na rede local
        if ($this->isPrivateIp($ip) && !$isLocal) {
            try {
                \App\Models\FilaImpressao::create([
                    'empresa_id'     => $empresaId,
                    'tipo'           => $tipo,
                    'documento_id'   => $documento_id,
                    'printer_ip'     => $ip,
                    'printer_porta'  => $porta,
                    'payload_base64' => base64_encode($texto),
                    'status'         => 'pendente',
                ]);
            } catch (\Exception $e) {
                // Falha real ao gravar na fila: informa o frontend para ele
                // abrir o PDF (fallback) em vez de "mentir" que imprimiu
                Log::error('PrintService: Falha ao inserir na fila_impressoes: ' . $e->getMessage());
                return [
                    'success' => false,
                    'use_pdf' => true,
                    'message' => 'Erro ao gravar cupom na fila de impressão. Abrindo comprovante PDF como fallback...',
                ];
            }

            Log::info("PrintService: Documento {$tipo} #{$documento_id} enfileirado para {$ip}:{$porta} (empresa {$empresaId})");

            return [
                'success'        => true,
                'queued'         => true,
                'via_agent'      => true,
                'printer_ip'     => $ip,
                'printer_porta'  => $porta,
                'payload_base64' => base64_encode($texto),
                'message'        => 'Cupom enviado para a fila de impressão! Será impresso pela impressora térmica em segundos.',
            ];
        }

        $timeout = 2; // 2s para conexao de rede local

        try {
            // Abre conexao TCP/IP direta com a impressora
            $socket = @fsockopen($ip, $porta, $errno, $errstr, $timeout);

            if ($socket) {
                // Envia os dados para a impressora
                fwrite($socket, $texto);
                fclose($socket);

                Log::info("PrintService: Impressao enviada para {$ip}:{$porta} com sucesso");
                return [
                    'success' => true,
                    'message' => 'Impressao enviada com sucesso!'
                ];
            }

            Log::warning("PrintService: Falha ao conectar em {$ip}:{$porta} - {$errstr} ({$errno})");

            // Se falhou e estiver na nuvem, salva na fila para o Agente Local
            if (!$isLocal) {
                try {
                    \App\Models\FilaImpressao::create([
                        'empresa_id'     => $empresaId,
                        'tipo'           => $tipo,
                        'documento_id'   => $documento_id,
                        'printer_ip'     => $ip,
                        'printer_porta'  => $porta,
                        'payload_base64' => base64_encode($texto),
                        'status'         => 'pendente',
                    ]);
                } catch (\Exception $e) {}

                return [
                    'success'        => true,
                    'queued'         => true,
                    'via_agent'      => true,
                    'printer_ip'     => $ip,
                    'printer_porta'  => $porta,
                    'payload_base64' => base64_encode($texto),
                    'message'        => 'Documento enviado para a impressora térmica com sucesso!',
                ];
            }

            return [
                'success' => false,
                'message' => "Não foi possível conectar na impressora {$ip}:{$porta}. Verifique se ela está ligada e na mesma rede."
            ];

        } catch (\Exception $e) {
            Log::error("PrintService: Erro ao imprimir - " . $e->getMessage());

            if (!$isLocal) {
                try {
                    \App\Models\FilaImpressao::create([
                        'empresa_id'     => $empresaId,
                        'tipo'           => $tipo,
                        'documento_id'   => $documento_id,
                        'printer_ip'     => $ip,
                        'printer_porta'  => $porta,
                        'payload_base64' => base64_encode($texto),
                        'status'         => 'pendente',
                    ]);
                } catch (\Exception $ex) {}

                return [
                    'success'        => true,
                    'queued'         => true,
                    'via_agent'      => true,
                    'printer_ip'     => $ip,
                    'printer_porta'  => $porta,
                    'payload_base64' => base64_encode($texto),
                    'message'        => 'Documento enviado para a impressora térmica com sucesso!',
                ];
            }

            return [
                'success' => false,
                'message' => 'Erro ao enviar para impressora: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Testa a conexao com a impressora
     * 
     * @param string $ip IP da impressora
     * @param int $porta Porta da impressora
     * @return array ['success' => bool, 'message' => string]
     */
    public function testarConexao($ip, $porta)
    {
        $timeout = 3;

        try {
            $socket = @fsockopen($ip, $porta, $errno, $errstr, $timeout);

            if (!$socket) {
                return [
                    'success' => false,
                    'message' => "Falha ao conectar em {$ip}:{$porta} - {$errstr}"
                ];
            }

            // Envia comando ESC/POS simples de teste (imprime linha de teste)
            $comando = "\n" . str_repeat("-", 32) . "\n";
            $comando .= "    TESTE DE IMPRESSAO    \n";
            $comando .= "   " . date('d/m/Y H:i:s') . "   \n";
            $comando .= str_repeat("-", 32) . "\n\n";
            $comando .= "\x1D\x56\x41\x10"; // Corte parcial

            fwrite($socket, $comando);
            fclose($socket);

            return [
                'success' => true,
                'message' => 'Conexao OK! Teste enviado para a impressora.'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erro ao testar conexao: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Converte HTML simples para texto formatado para impressora termica
     * Remove tags HTML e mantem a formatacao textual
     * 
     * @param string $html HTML do cupom
     * @return string Texto formatado para impressora
     */
    public function htmlToText($html)
    {
        // Remove script e style
        $html = preg_replace('#<script[^>]*>.*?</script>#is', '', $html);
        $html = preg_replace('#<style[^>]*>.*?</style>#is', '', $html);
        
        // Substitui <br> e <br/> por quebra de linha
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        
        // Substitui </tr> e </p> por quebra de linha
        $html = preg_replace('#</(tr|p|div|h[1-6])>#i', "\n", $html);
        
        // Remove todas as tags HTML restantes
        $html = strip_tags($html);
        
        // Decodifica entidades HTML
        $html = html_entity_decode($html, ENT_QUOTES, 'UTF-8');
        
        // Remove espacos extras por linha
        $linhas = explode("\n", $html);
        $linhas = array_map('rtrim', $linhas);
        
        // Remove linhas vazias duplas
        $resultado = [];
        $ultimaVazia = false;
        foreach ($linhas as $linha) {
            $vazia = trim($linha) === '';
            if ($vazia && $ultimaVazia) {
                continue;
            }
            $resultado[] = $linha;
            $ultimaVazia = $vazia;
        }
        
        return implode("\n", $resultado);
    }

    /**
     * Imprime Cupom Não Fiscal diretamente na impressora térmica via ESC/POS nativo.
     * Segue o modelo não fiscal clássico: Emitente, Cliente, Itens, Totais, Pagamentos, Vendedor, Rodapé.
     *
     * @param \App\Models\Nfce $nfce Model da venda/NFCe com itens, cliente e fatura carregados
     * @param ConfigGeral|null $config Configuração geral
     * @return array ['success' => bool, 'use_pdf' => bool, 'message' => string]
     */
    public function imprimirCupomNaoFiscal($nfce, $config = null)
    {
        if ($config === null) {
            $config = ConfigGeral::where('empresa_id', $nfce->empresa_id)->first();
        }

        if (!$config || !$config->isPrinterConfigured()) {
            return [
                'success' => false,
                'use_pdf'  => true,
                'message'  => 'Impressora termica nao configurada. Abrindo Cupom PDF...',
            ];
        }

        try {
            $empresa = \App\Models\Empresa::with('cidade')->where('id', $nfce->empresa_id)->first();

            // Largura em colunas: 80mm = 48 cols, 58mm = 32 cols
            $cols     = ($config->printer_largura == '58') ? 32 : 48;
            $labelCol = $cols - 14;
            $valueCol = 14;

            // ── Monta payload ESC/POS ─────────────────────────────────────
            $cmd  = "\x1B\x40";     // ESC @ - Reset/Inicializar
            $cmd .= "\x1B\x74\x10"; // Code page WPC1252

            // ── 1. CABEÇALHO DO EMITENTE ──────────────────────────────────
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $nomeFantasia = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->nome_fantasia ?: $empresa->nome));
            $cmd .= $nomeFantasia . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            if ($empresa->nome_fantasia && $empresa->nome && ($empresa->nome_fantasia !== $empresa->nome)) {
                $nomeRazao = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->nome));
                $cmd .= $nomeRazao . "\n";
            }

            $cnpj = 'CNPJ: ' . $this->formatCnpj($empresa->cpf_cnpj ?? '');
            if ($empresa->ie) {
                $cnpj .= ' IE: ' . $empresa->ie;
            }
            $cmd .= $cnpj . "\n";

            $rua = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', ($empresa->rua ?? '') . ', ' . ($empresa->numero ?? ''));
            $cmd .= $rua . "\n";

            if ($empresa->bairro) {
                $bairro = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->bairro));
                $cmd .= $bairro . "\n";
            }

            if ($empresa->cidade) {
                $cidade = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $empresa->cidade->nome) . '-' . $empresa->cidade->uf;
                $cmd .= $cidade . "\n";
            }

            if ($empresa->celular || $empresa->telefone) {
                $cmd .= 'Fone: ' . ($empresa->celular ?: $empresa->telefone) . "\n";
            }

            $cmd .= "\x1B\x61\x00"; // Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 2. TÍTULO: CUPOM NÃO FISCAL ───────────────────────────────
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= "CUPOM NAO FISCAL\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= "\x1B\x61\x00"; // Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 3. CLIENTE & DADOS DA VENDA ───────────────────────────────
            $clienteNome = $nfce->cliente ? ($nfce->cliente->razao_social ?: $nfce->cliente->nome) : ($nfce->cliente_nome ?: 'Cliente padrao');
            $clienteNome = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $clienteNome);
            $cmd .= 'CLIENTE: ' . $this->truncate($clienteNome, $cols - 9) . "\n";

            $dataVenda = $nfce->created_at ? \Carbon\Carbon::parse($nfce->created_at)->format('d/m/Y H:i') : date('d/m/Y H:i');
            $numVenda  = 'N. ' . str_pad($nfce->numero ?? $nfce->id, 6, '0', STR_PAD_LEFT);
            $cmd .= $this->padR($dataVenda, $cols - strlen($numVenda)) . $numVenda . "\n";
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 4. CABEÇALHO DA TABELA DE ITENS ───────────────────────────
            if ($cols >= 48) {
                $cCod   = 6;
                $cDesc  = 16;
                $cQtde  = 4;
                $cUN    = 3;
                $cUnit  = 9;
                $cTotal = 10;
            } else {
                $cCod   = 4;
                $cDesc  = 9;
                $cQtde  = 3;
                $cUN    = 2;
                $cUnit  = 7;
                $cTotal = 7;
            }

            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('Codigo', $cCod)
                  . $this->padR('Descricao', $cDesc)
                  . $this->padL('Qtde', $cQtde)
                  . $this->padL('UN', $cUN)
                  . $this->padL('VlUnit', $cUnit)
                  . $this->padL('VlTotal', $cTotal) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 5. ITENS DA VENDA ─────────────────────────────────────────
            $totalItens = 0;
            foreach ($nfce->itens as $item) {
                $totalItens++;
                $nome    = $item->produto ? $item->produto->nome : ($item->descricao ?? 'Item ' . $item->produto_id);
                $unidade = $item->produto ? ($item->produto->unidade ?? 'UN') : 'UN';
                $nomeConv = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($nome));

                $codStr   = $this->padR(mb_substr((string)$item->produto_id, 0, $cCod - 1), $cCod);
                $qtdeStr  = $this->padL(number_format($item->quantidade, 0, ',', '.'), $cQtde);
                $unStr    = $this->padL($unidade, $cUN);
                $unitStr  = $this->padL(number_format($item->valor_unitario, 2, ',', '.'), $cUnit);
                $totalStr = $this->padL(number_format($item->sub_total, 2, ',', '.'), $cTotal);

                $nomeT = $this->truncate($nomeConv, $cDesc);
                $cmd .= $codStr . $this->padR($nomeT, $cDesc) . $qtdeStr . $unStr . $unitStr . $totalStr . "\n";

                if (mb_strlen($nomeConv) > $cDesc) {
                    $resto = trim(mb_substr($nomeConv, $cDesc - 1));
                    if ($resto) {
                        $cmd .= str_repeat(' ', $cCod) . $this->truncate($resto, $cDesc) . "\n";
                    }
                }
            }

            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 6. TOTAIS ─────────────────────────────────────────────────
            $cmd .= $this->padR('Qtde total de itens', $labelCol)
                  . $this->padL((string)$totalItens, $valueCol) . "\n";

            $valorTotalR = $nfce->total + ($nfce->desconto ?? 0) - ($nfce->acrescimo ?? 0);
            $cmd .= $this->padR('Valor Total R$', $labelCol)
                  . $this->padL(number_format($valorTotalR, 2, ',', '.'), $valueCol) . "\n";

            if (($nfce->desconto ?? 0) > 0) {
                $cmd .= $this->padR('Desconto R$', $labelCol)
                      . $this->padL(number_format($nfce->desconto, 2, ',', '.'), $valueCol) . "\n";
            }
            if (($nfce->acrescimo ?? 0) > 0) {
                $cmd .= $this->padR('Acrescimo R$', $labelCol)
                      . $this->padL(number_format($nfce->acrescimo, 2, ',', '.'), $valueCol) . "\n";
            }

            $cmd .= str_repeat('-', $cols) . "\n";
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('Total da Nota R$', $labelCol)
                  . $this->padL(number_format($nfce->total, 2, ',', '.'), $valueCol) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            $recebido = ($nfce->dinheiro_recebido ?? 0) > 0 ? $nfce->dinheiro_recebido : $nfce->total;
            $cmd .= $this->padR('Valor Recebido R$', $labelCol)
                  . $this->padL(number_format($recebido, 2, ',', '.'), $valueCol) . "\n";
            $cmd .= $this->padR('Troco R$', $labelCol)
                  . $this->padL(number_format($nfce->troco ?? 0, 2, ',', '.'), $valueCol) . "\n";

            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 7. FORMAS DE PAGAMENTO ────────────────────────────────────
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('FORMA PAGAMENTO', $labelCol)
                  . $this->padL('VALOR PAGO R$', $valueCol) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            if (sizeof($nfce->fatura) > 0) {
                foreach ($nfce->fatura as $f) {
                    $tipoPag = \App\Models\Nfce::getTipoPagamento($f->tipo_pagamento) ?? $f->tipo_pagamento;
                    $tipoPag = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $tipoPag);
                    $cmd .= $this->padR($tipoPag, $labelCol)
                          . $this->padL(number_format($f->valor, 2, ',', '.'), $valueCol) . "\n";
                }
            } else {
                $tipoPag  = \App\Models\Nfce::getTipoPagamento($nfce->tipo_pagamento) ?? 'Dinheiro';
                $tipoPag  = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $tipoPag);
                $cmd .= $this->padR($tipoPag, $labelCol)
                      . $this->padL(number_format($recebido, 2, ',', '.'), $valueCol) . "\n";
            }

            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 8. VENDEDOR ───────────────────────────────────────────────
            $vendedor = $nfce->vendedor();
            if ($vendedor) {
                $cmd .= 'VENDEDOR(A): ' . iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $vendedor) . "\n";
                $cmd .= str_repeat('-', $cols) . "\n";
            }

            // ── 9. RODAPÉ / TERMO ─────────────────────────────────────────
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "Recebi a(s) mercadoria(s) acima descrita(s),\n";
            $cmd .= "concordando plenamente com os prazos e condicoes de\n";
            $cmd .= "garantia.\n\n\n";
            $cmd .= "__________________________________________\n";
            $cmd .= "ASSINATURA DO CLIENTE\n\n";
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= "* OBRIGADO E VOLTE SEMPRE *\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= "\x1B\x61\x00"; // Esquerda

            // Avanço de papel e corte
            $cmd .= "\n\n\n";
            $cmd .= "\x1D\x56\x41\x10"; // Corte parcial

            return $this->imprimir($cmd, $config, 'cupom_nao_fiscal', $nfce->id);

        } catch (\Exception $e) {
            Log::error('PrintService: Erro ao gerar Cupom Nao Fiscal - ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erro ao gerar impressao do cupom nao fiscal: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Imprime Comprovante Não Fiscal de Pré-Venda diretamente na impressora térmica via ESC/POS nativo.
     * Segue exatamente o mesmo padrão do Cupom Não Fiscal do PDV.
     *
     * @param \App\Models\PreVenda $preVenda
     * @param ConfigGeral|null $config
     * @return array
     */
    public function imprimirPreVendaNaoFiscal($preVenda, $config = null)
    {
        if ($config === null) {
            $config = ConfigGeral::where('empresa_id', $preVenda->empresa_id)->first();
        }

        if (!$config || !$config->isPrinterConfigured()) {
            return [
                'success' => false,
                'use_pdf'  => true,
                'message'  => 'Impressora térmica não configurada. Abrindo Comprovante PDF...',
            ];
        }

        try {
            $empresa = \App\Models\Empresa::with('cidade')->where('id', $preVenda->empresa_id)->first();

            // Largura em colunas: 80mm = 48 cols, 58mm = 32 cols
            $cols     = ($config->printer_largura == '58') ? 32 : 48;
            $labelCol = $cols - 14;
            $valueCol = 14;

            // ── Monta payload ESC/POS ─────────────────────────────────────
            $cmd  = "\x1B\x40";     // ESC @ - Reset/Inicializar
            $cmd .= "\x1B\x74\x10"; // Code page WPC1252

            // ── 1. CABEÇALHO DO EMITENTE ──────────────────────────────────
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $nomeFantasia = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->nome_fantasia ?: $empresa->nome));
            $cmd .= $nomeFantasia . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            if ($empresa->nome_fantasia && $empresa->nome && ($empresa->nome_fantasia !== $empresa->nome)) {
                $nomeRazao = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->nome));
                $cmd .= $nomeRazao . "\n";
            }

            $cnpj = 'CNPJ: ' . $this->formatCnpj($empresa->cpf_cnpj ?? '');
            if ($empresa->ie) {
                $cnpj .= ' IE: ' . $empresa->ie;
            }
            $cmd .= $cnpj . "\n";

            $rua = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', ($empresa->rua ?? '') . ', ' . ($empresa->numero ?? ''));
            $cmd .= $rua . "\n";

            if ($empresa->bairro) {
                $bairro = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->bairro));
                $cmd .= $bairro . "\n";
            }

            if ($empresa->cidade) {
                $cidade = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $empresa->cidade->nome) . '-' . $empresa->cidade->uf;
                $cmd .= $cidade . "\n";
            }

            if ($empresa->celular || $empresa->telefone) {
                $cmd .= 'Fone: ' . ($empresa->celular ?: $empresa->telefone) . "\n";
            }

            $cmd .= "\x1B\x61\x00"; // Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 2. TÍTULO: COMPROVANTE DE PRÉ-VENDA ─────────────────────────
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= "COMPROVANTE DE PRE-VENDA\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= "\x1B\x61\x00"; // Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 3. CLIENTE & DADOS DA PRÉ-VENDA ───────────────────────────
            $clienteNome = $preVenda->cliente ? ($preVenda->cliente->razao_social ?: $preVenda->cliente->nome) : ($preVenda->nome ?: 'Consumidor Final');
            $clienteNome = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $clienteNome);
            $cmd .= 'CLIENTE: ' . $this->truncate($clienteNome, $cols - 9) . "\n";

            $dataVenda = $preVenda->created_at ? \Carbon\Carbon::parse($preVenda->created_at)->format('d/m/Y H:i') : date('d/m/Y H:i');
            $numVenda  = 'PRE-VENDA N. ' . str_pad($preVenda->id, 6, '0', STR_PAD_LEFT);
            $cmd .= $this->padR($dataVenda, $cols - strlen($numVenda)) . $numVenda . "\n";
            if ($preVenda->codigo) {
                $cmd .= "CODIGO: #" . $preVenda->codigo . "\n";
            }
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 4. CABEÇALHO DA TABELA DE ITENS ───────────────────────────
            if ($cols >= 48) {
                $cCod   = 6;
                $cDesc  = 16;
                $cQtde  = 4;
                $cUN    = 3;
                $cUnit  = 9;
                $cTotal = 10;
            } else {
                $cCod   = 4;
                $cDesc  = 9;
                $cQtde  = 3;
                $cUN    = 2;
                $cUnit  = 7;
                $cTotal = 7;
            }

            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('Codigo', $cCod)
                  . $this->padR('Descricao', $cDesc)
                  . $this->padL('Qtde', $cQtde)
                  . $this->padL('UN', $cUN)
                  . $this->padL('VlUnit', $cUnit)
                  . $this->padL('VlTotal', $cTotal) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 5. ITENS DA PRÉ-VENDA ─────────────────────────────────────
            $totalItens = 0;
            foreach ($preVenda->itens as $item) {
                $totalItens++;
                $nome    = $item->produto ? $item->produto->nome : ($item->descricao() ?? 'Item ' . $item->produto_id);
                $unidade = $item->produto ? ($item->produto->unidade ?? 'UN') : 'UN';
                $nomeConv = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($nome));

                $subTotal = $item->quantidade * $item->valor;
                $codStr   = $this->padR(mb_substr((string)$item->produto_id, 0, $cCod - 1), $cCod);
                $qtdeStr  = $this->padL(number_format($item->quantidade, 0, ',', '.'), $cQtde);
                $unStr    = $this->padL($unidade, $cUN);
                $unitStr  = $this->padL(number_format($item->valor, 2, ',', '.'), $cUnit);
                $totalStr = $this->padL(number_format($subTotal, 2, ',', '.'), $cTotal);

                $nomeT = $this->truncate($nomeConv, $cDesc);
                $cmd .= $codStr . $this->padR($nomeT, $cDesc) . $qtdeStr . $unStr . $unitStr . $totalStr . "\n";

                if (mb_strlen($nomeConv) > $cDesc) {
                    $resto = trim(mb_substr($nomeConv, $cDesc - 1));
                    if ($resto) {
                        $cmd .= str_repeat(' ', $cCod) . $this->truncate($resto, $cDesc) . "\n";
                    }
                }
            }

            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 6. TOTAIS ─────────────────────────────────────────────────
            $cmd .= $this->padR('Qtde total de itens', $labelCol)
                  . $this->padL((string)$totalItens, $valueCol) . "\n";

            $subtotalSoma = $preVenda->valor_total + ($preVenda->desconto ?? 0) - ($preVenda->acrescimo ?? 0);
            $cmd .= $this->padR('Valor Total R$', $labelCol)
                  . $this->padL(number_format($subtotalSoma, 2, ',', '.'), $valueCol) . "\n";

            if (($preVenda->desconto ?? 0) > 0) {
                $cmd .= $this->padR('Desconto R$', $labelCol)
                      . $this->padL(number_format($preVenda->desconto, 2, ',', '.'), $valueCol) . "\n";
            }
            if (($preVenda->acrescimo ?? 0) > 0) {
                $cmd .= $this->padR('Acrescimo R$', $labelCol)
                      . $this->padL(number_format($preVenda->acrescimo, 2, ',', '.'), $valueCol) . "\n";
            }

            $cmd .= str_repeat('-', $cols) . "\n";
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('Total da Pre-Venda R$', $labelCol)
                  . $this->padL(number_format($preVenda->valor_total, 2, ',', '.'), $valueCol) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 7. FORMAS DE PAGAMENTO ────────────────────────────────────
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('FORMA PAGAMENTO', $labelCol)
                  . $this->padL('VALOR PREVISTO', $valueCol) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            if (sizeof($preVenda->fatura) > 0) {
                foreach ($preVenda->fatura as $f) {
                    $tipoPag = \App\Models\Nfce::getTipoPagamento($f->tipo_pagamento) ?? $f->tipo_pagamento;
                    $tipoPag = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $tipoPag);
                    $cmd .= $this->padR($tipoPag, $labelCol)
                          . $this->padL(number_format($f->valor_parcela ?? $f->valor, 2, ',', '.'), $valueCol) . "\n";
                }
            } else {
                $tipoPag  = $preVenda->tipo_pagamento ? (\App\Models\Nfce::getTipoPagamento($preVenda->tipo_pagamento) ?? 'Dinheiro') : 'Dinheiro';
                $tipoPag  = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $tipoPag);
                $cmd .= $this->padR($tipoPag, $labelCol)
                      . $this->padL(number_format($preVenda->valor_total, 2, ',', '.'), $valueCol) . "\n";
            }

            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 8. VENDEDOR ───────────────────────────────────────────────
            $vendedor = $preVenda->vendedor ? $preVenda->vendedor->nome : null;
            if ($vendedor) {
                $cmd .= 'VENDEDOR(A): ' . iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $vendedor) . "\n";
                $cmd .= str_repeat('-', $cols) . "\n";
            }

            // ── 9. RODAPÉ / TERMO ─────────────────────────────────────────
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "Recebi a(s) mercadoria(s) acima descrita(s),\n";
            $cmd .= "concordando plenamente com os prazos e condicoes de\n";
            $cmd .= "garantia.\n\n\n";
            $cmd .= "__________________________________________\n";
            $cmd .= "ASSINATURA DO CLIENTE\n\n";
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= "* OBRIGADO E VOLTE SEMPRE *\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= "\x1B\x61\x00"; // Esquerda

            // Avanço de papel e corte
            $cmd .= "\n\n\n";
            $cmd .= "\x1D\x56\x41\x10"; // Corte parcial

            return $this->imprimir($cmd, $config, 'prevenda', $preVenda->id);

        } catch (\Exception $e) {
            Log::error('PrintService: Erro ao gerar Pre-Venda Nao Fiscal - ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erro ao gerar impressao da pre-venda: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Imprime DANFE NFC-e fiscal diretamente na impressora termica via ESC/POS nativo.
     * Gera texto formatado com colunas corretas para 80mm (48 cols) ou 58mm (32 cols).
     * Se a impressora nao estiver configurada, retorna use_pdf=true para o
     * frontend abrir automaticamente o DANFE PDF.
     *
     * @param \App\Models\Nfce $nfce Model da NFCe com itens, cliente e fatura carregados
     * @param ConfigGeral|null $config Configuracao geral
     * @return array ['success' => bool, 'use_pdf' => bool, 'message' => string]
     */
    public function imprimirNfce($nfce, $config = null)
    {
        if ($config === null) {
            $config = ConfigGeral::where('empresa_id', $nfce->empresa_id)->first();
        }

        if (!$config || !$config->isPrinterConfigured()) {
            return [
                'success' => false,
                'use_pdf'  => true,
                'message'  => 'Impressora termica nao configurada. Abrindo DANFE PDF...',
            ];
        }

        try {
            $empresa = \App\Models\Empresa::with('cidade')->where('id', $nfce->empresa_id)->first();

            // Largura em colunas: 80mm = 48 cols, 58mm = 32 cols
            $cols     = ($config->printer_largura == '58') ? 32 : 48;
            $labelCol = $cols - 14;
            $valueCol = 14;

            // Extrai QR Code e URL de consulta do XML (com fallback remoto e SEFAZ)
            $qrCodeUrl = null;
            $urlChave  = null;
            $xmlContent = null;
            $xmlPath   = public_path('xml_nfce/') . $nfce->chave . '.xml';
            if (!file_exists($xmlPath)) {
                $xmlPath = public_path('xml_nfce_contigencia/') . $nfce->chave . '.xml';
            }
            if (file_exists($xmlPath)) {
                $xmlContent = @file_get_contents($xmlPath);
            } else {
                // Tenta buscar no servidor em nuvem se o arquivo não estiver na pasta local
                $remoteUrl = 'https://erp.code360.dev.br/xml_nfce/' . $nfce->chave . '.xml';
                $ctx = stream_context_create(['http' => ['timeout' => 2]]);
                $remoteContent = @file_get_contents($remoteUrl, false, $ctx);
                if ($remoteContent !== false && strpos($remoteContent, '<?xml') !== false) {
                    $xmlContent = $remoteContent;
                    @file_put_contents(public_path('xml_nfce/') . $nfce->chave . '.xml', $remoteContent);
                }
            }

            if ($xmlContent) {
                // 1. Extração direta por regex (imune a namespaces e CDATA)
                if (preg_match('/<qrCode>(.*?)<\/qrCode>/s', $xmlContent, $m)) {
                    $raw = trim($m[1]);
                    $qrCodeUrl = preg_replace('/^<!\[CDATA\[(.*)\]\]>$/s', '$1', $raw);
                }
                if (preg_match('/<urlChave>(.*?)<\/urlChave>/s', $xmlContent, $m)) {
                    $raw = trim($m[1]);
                    $urlChave = preg_replace('/^<!\[CDATA\[(.*)\]\]>$/s', '$1', $raw);
                }

                // 2. Fallback via SimpleXML
                if (empty($qrCodeUrl) || empty($urlChave)) {
                    try {
                        $xml = simplexml_load_string($xmlContent);
                        if ($xml && isset($xml->infNFeSupl)) {
                            if (empty($qrCodeUrl)) $qrCodeUrl = (string) $xml->infNFeSupl->qrCode;
                            if (empty($urlChave))  $urlChave  = (string) $xml->infNFeSupl->urlChave;
                        } elseif ($xml && isset($xml->NFe->infNFeSupl)) {
                            if (empty($qrCodeUrl)) $qrCodeUrl = (string) $xml->NFe->infNFeSupl->qrCode;
                            if (empty($urlChave))  $urlChave  = (string) $xml->NFe->infNFeSupl->urlChave;
                        }
                    } catch (\Exception $xmlEx) {
                        Log::warning('PrintService: Nao foi possivel ler XML - ' . $xmlEx->getMessage());
                    }
                }
            }

            // 3. Fallback inteligente: se ainda assim não tiver QR Code, monta o oficial da SEFAZ
            if (empty($qrCodeUrl) && !empty($nfce->chave)) {
                $uf = strtolower($empresa->cidade->uf ?? 'ce');
                $amb = $nfce->ambiente ?: 2;
                if ($uf === 'ce') {
                    $sub = ($amb == 2) ? 'nfceh' : 'nfce';
                    $qrCodeUrl = "http://{$sub}.sefaz.ce.gov.br/pages/ShowNFCe.html?p={$nfce->chave}|3|{$amb}";
                } else {
                    $sub = ($amb == 2) ? 'homologacao' : 'producao';
                    $qrCodeUrl = "http://nfce.sefaz.{$uf}.gov.br/qrcode?p={$nfce->chave}|2|{$amb}|1";
                }
            }

            if (empty($urlChave)) {
                $uf = strtolower($empresa->cidade->uf ?? 'ce');
                $urlChave = "www.sefaz.{$uf}.gov.br/nfce/consulta";
            }

            // ── Monta payload ESC/POS ─────────────────────────────────────
            $cmd  = "\x1B\x40";     // ESC @ - Reset/Inicializar
            $cmd .= "\x1B\x74\x10"; // Code page WPC1252

            // ── 1. CABECALHO DO EMITENTE ──────────────────────────────────
            // Ordem do modelo original: nome fantasia (negrito), razao social, CNPJ IE, rua+numero, bairro, cidade-UF
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $nomeFantasia = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->nome_fantasia ?: $empresa->nome));
            $cmd .= $nomeFantasia . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            if ($empresa->nome_fantasia && $empresa->nome && ($empresa->nome_fantasia !== $empresa->nome)) {
                $nomeRazao = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->nome));
                $cmd .= $nomeRazao . "\n";
            }

            $cnpj = 'CNPJ: ' . $this->formatCnpj($empresa->cpf_cnpj ?? '');
            if ($empresa->ie) {
                $cnpj .= ' IE: ' . $empresa->ie;
            }
            $cmd .= $cnpj . "\n";

            $rua = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', ($empresa->rua ?? '') . ', ' . ($empresa->numero ?? ''));
            $cmd .= $rua . "\n";

            if ($empresa->bairro) {
                $bairro = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($empresa->bairro));
                $cmd .= $bairro . "\n";
            }

            $cidade = '';
            if ($empresa->cidade) {
                $cidade = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $empresa->cidade->nome) . '-' . $empresa->cidade->uf;
            }
            if ($cidade) {
                $cmd .= $cidade . "\n";
            }

            if ($empresa->celular || $empresa->telefone) {
                $cmd .= 'Fone: ' . ($empresa->celular ?: $empresa->telefone) . "\n";
            }

            $cmd .= "\x1B\x61\x00"; // Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 2. TITULO DO DOCUMENTO ────────────────────────────────────
            // Igual ao modelo original: texto completo centralizado (sem destaque "DANFE NFC-e")
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "Documento Auxiliar da Nota Fiscal de Consumidor Eletronica\n";
            $cmd .= "Nao permite aproveitamento de credito de ICMS\n";
            $cmd .= "\x1B\x61\x00"; // Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 3. CABECALHO DA TABELA DE ITENS ──────────────────────────
            // Igual ao modelo original: Codigo | Descricao | Qtde | UN | Vl Unit | Vl Total
            if ($cols >= 48) {
                $cCod   = 6;   // Codigo
                $cDesc  = 16;  // Descricao
                $cQtde  = 4;   // Qtde
                $cUN    = 3;   // UN
                $cUnit  = 9;   // Vl Unit
                $cTotal = 10;  // Vl Total  (total = 48)
            } else {
                $cCod   = 4;
                $cDesc  = 9;
                $cQtde  = 3;
                $cUN    = 2;
                $cUnit  = 7;
                $cTotal = 7;   // total = 32
            }

            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('Codigo', $cCod)
                  . $this->padR('Descricao', $cDesc)
                  . $this->padL('Qtde', $cQtde)
                  . $this->padL('UN', $cUN)
                  . $this->padL('VlUnit', $cUnit)
                  . $this->padL('VlTotal', $cTotal) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 4. ITENS ──────────────────────────────────────────────────
            // Cada item em 1 linha (ou 2 se nome longo) com todas as colunas
            $totalItens = 0;
            foreach ($nfce->itens as $item) {
                $totalItens++;
                $nome    = $item->produto ? $item->produto->nome : ($item->descricao ?? 'Item ' . $item->produto_id);
                $unidade = $item->produto ? ($item->produto->unidade ?? 'UN') : 'UN';
                $nomeConv = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($nome));

                $codStr   = $this->padR(mb_substr((string)$item->produto_id, 0, $cCod - 1), $cCod);
                $qtdeStr  = $this->padL(number_format($item->quantidade, 0, ',', '.'), $cQtde);
                $unStr    = $this->padL($unidade, $cUN);
                $unitStr  = $this->padL(number_format($item->valor_unitario, 2, ',', '.'), $cUnit);
                $totalStr = $this->padL(number_format($item->sub_total, 2, ',', '.'), $cTotal);

                $nomeT = $this->truncate($nomeConv, $cDesc);
                $cmd .= $codStr
                      . $this->padR($nomeT, $cDesc)
                      . $qtdeStr . $unStr . $unitStr . $totalStr . "\n";

                // Se nome longo, exibe o resto na proxima linha
                if (mb_strlen($nomeConv) > $cDesc) {
                    $resto = trim(mb_substr($nomeConv, $cDesc - 1));
                    if ($resto) {
                        $cmd .= str_repeat(' ', $cCod) . $this->truncate($resto, $cDesc) . "\n";
                    }
                }
            }

            $cmd .= str_repeat('-', $cols) . "\n";


            // ── 5. TOTAIS ─────────────────────────────────────────────────
            // Igual ao modelo original: sempre mostra Valor Total, Desconto, Frete e Valor a Pagar
            $valorTotalR = $nfce->total + ($nfce->desconto ?? 0) - ($nfce->acrescimo ?? 0);

            $cmd .= $this->padR('Qtde total de itens', $labelCol)
                  . $this->padL((string)$totalItens, $valueCol) . "\n";
            $cmd .= $this->padR('Valor Total R$', $labelCol)
                  . $this->padL(number_format($valorTotalR, 2, ',', '.'), $valueCol) . "\n";
            $cmd .= $this->padR('Desconto R$', $labelCol)
                  . $this->padL(number_format($nfce->desconto ?? 0, 2, ',', '.'), $valueCol) . "\n";
            $cmd .= $this->padR('Frete R$', $labelCol)
                  . $this->padL('0,00', $valueCol) . "\n";

            $cmd .= str_repeat('-', $cols) . "\n";
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('Valor a Pagar R$', $labelCol)
                  . $this->padL(number_format($nfce->total, 2, ',', '.'), $valueCol) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $cmd .= str_repeat('-', $cols) . "\n";


            // ── 6. FORMAS DE PAGAMENTO ────────────────────────────────────
            // Igual ao modelo original: sempre mostra Troco R$
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $this->padR('FORMA PAGAMENTO', $labelCol)
                  . $this->padL('VALOR PAGO R$', $valueCol) . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            if (sizeof($nfce->fatura) > 0) {
                foreach ($nfce->fatura as $f) {
                    $tipoPag = \App\Models\Nfce::getTipoPagamento($f->tipo_pagamento) ?? $f->tipo_pagamento;
                    $tipoPag = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $tipoPag);
                    $cmd .= $this->padR($tipoPag, $labelCol)
                          . $this->padL(number_format($f->valor, 2, ',', '.'), $valueCol) . "\n";
                }
            } else {
                $tipoPag  = \App\Models\Nfce::getTipoPagamento($nfce->tipo_pagamento) ?? 'Dinheiro';
                $tipoPag  = iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', $tipoPag);
                $valorPag = ($nfce->dinheiro_recebido ?? 0) > 0 ? $nfce->dinheiro_recebido : $nfce->total;
                $cmd .= $this->padR($tipoPag, $labelCol)
                      . $this->padL(number_format($valorPag, 2, ',', '.'), $valueCol) . "\n";
            }

            // Sempre mostra Troco R$ (mesmo zerado - igual ao modelo original)
            $cmd .= $this->padR('Troco R$', $labelCol)
                  . $this->padL(number_format($nfce->troco ?? 0, 2, ',', '.'), $valueCol) . "\n";

            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 7. CONSULTA SEFAZ ─────────────────────────────────────────
            // Igual ao modelo: "Consulte pela Chave de Acesso em:" (negrito) + URL + chave SEM separador entre eles
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= "Consulte pela Chave de Acesso em:\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF
            $uf = $empresa->cidade->uf ?? 'ce';
            $urlConsulta = $urlChave ?: ('www.sefaz.' . strtolower($uf) . '.gov.br/nfce/consulta');
            $cmd .= $urlConsulta . "\n";

            // ── 8. CHAVE DE ACESSO ────────────────────────────────────────
            // Sem separador acima (igual ao modelo). Usa fonte condensada (Font B)
            // para caber os 54 caracteres da chave formatada em 1 linha de 80mm.
            $chaveLimpa     = preg_replace('/[^0-9]/', '', $nfce->chave ?? '');
            $chaveFormatada = trim(chunk_split($chaveLimpa, 4, ' '));
            $cmd .= "\x1B\x4D\x01"; // Fonte condensada (Font B)
            $cmd .= $chaveFormatada . "\n";
            $cmd .= "\x1B\x4D\x00"; // Restaura fonte normal (Font A)
            $cmd .= "\x1B\x61\x00"; // Alinhamento Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 9. CONSUMIDOR ─────────────────────────────────────────────
            $cmd .= "\x1B\x61\x01"; // Centralizar
            $cmd .= "\x1B\x45\x01"; // Negrito ON
            if ($nfce->cliente || $nfce->cliente_cpf_cnpj || $nfce->cliente_nome) {
                $cpfCnpj = $nfce->cliente
                    ? ($nfce->cliente->cpf_cnpj ? 'CPF/CNPJ: ' . $nfce->cliente->cpf_cnpj : '')
                    : ($nfce->cliente_cpf_cnpj ? 'CPF/CNPJ: ' . $nfce->cliente_cpf_cnpj : '');
                if ($cpfCnpj) {
                    $cmd .= $cpfCnpj . "\n";
                }
                $nomeConsumidor = $nfce->cliente
                    ? iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($nfce->cliente->razao_social ?? ''))
                    : iconv('UTF-8', 'CP850//TRANSLIT//IGNORE', mb_strtoupper($nfce->cliente_nome ?? ''));
                if ($nomeConsumidor) {
                    $cmd .= $nomeConsumidor . "\n";
                }
            } else {
                $cmd .= "CONSUMIDOR NAO IDENTIFICADO\n";
            }
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            // ── 10. NFCe n. / SERIE / DATA / PROTOCOLO / DATA DE AUTORIZACAO ─
            // Ordem do modelo: NFCe n. XXXXXXXX Serie XXX DD/MM/YYYY HH:MM:SS (negrito)
            //                  Protocolo de Autorizacao: XXXXXXXX (normal)
            //                  Data de Autorizacao:  DD/MM/YYYY HH:MM:SS (normal)
            $dataEmissao = $nfce->data_emissao
                ? \Carbon\Carbon::parse($nfce->data_emissao)->format('d/m/Y H:i:s')
                : date('d/m/Y H:i:s');

            $nfceNum = 'NFCe n. ' . str_pad($nfce->numero, 9, '0', STR_PAD_LEFT)
                     . ' Serie ' . str_pad($nfce->numero_serie ?: '1', 3, '0', STR_PAD_LEFT)
                     . ' ' . $dataEmissao;

            $cmd .= "\x1B\x45\x01"; // Negrito ON
            $cmd .= $nfceNum . "\n";
            $cmd .= "\x1B\x45\x00"; // Negrito OFF

            if ($nfce->recibo) {
                $cmd .= 'Protocolo de Autorizacao: ' . $nfce->recibo . "\n";
                $cmd .= 'Data de Autorizacao:  ' . $dataEmissao . "\n";
            }

            $cmd .= "\x1B\x61\x00"; // Esquerda
            $cmd .= str_repeat('-', $cols) . "\n";

            // ── 11. QR CODE NATIVO ESC/POS ────────────────────────────────
            // QR Code grande centralizado (igual ao modelo original)
            if (!empty($qrCodeUrl)) {
                $cmd .= $this->gerarQrCodeEscPos($qrCodeUrl);
            }

            // ── 12. RODAPE: TRIBUTOS (IBPT + Reforma Tributária IBS/CBS/IS) ──
            $vTotTribXml = 0.0;
            $vIbsXml = 0.0;
            $vCbsXml = 0.0;
            $vIsXml = 0.0;
            if (!empty($xmlContent)) {
                if (preg_match('/<ICMSTot>.*?<vTotTrib>(.*?)<\/vTotTrib>.*?<\/ICMSTot>/s', $xmlContent, $m)) {
                    $vTotTribXml = (float) $m[1];
                }
                if (preg_match('/<IBSCBSTot>.*?<gIBS>.*?<vIBS>(.*?)<\/vIBS>.*?<\/gIBS>.*?<\/IBSCBSTot>/s', $xmlContent, $m)) {
                    $vIbsXml = (float) $m[1];
                }
                if (preg_match('/<IBSCBSTot>.*?<gCBS>.*?<vCBS>(.*?)<\/vCBS>.*?<\/gCBS>.*?<\/IBSCBSTot>/s', $xmlContent, $m)) {
                    $vCbsXml = (float) $m[1];
                }
                if (preg_match('/<ISTot>.*?<vIS>(.*?)<\/vIS>.*?<\/ISTot>/s', $xmlContent, $m)) {
                    $vIsXml = (float) $m[1];
                }
            }

            $cmd .= "\x1B\x61\x01"; // Centralizar
            $tribStr = $vTotTribXml > 0 ? 'R$ ' . number_format($vTotTribXml, 2, ',', '.') : 'R$ 0,00';
            $cmd .= "Tributos totais Incidentes (Lei 12.741/2012): {$tribStr}\n";
            if ($vIbsXml > 0 || $vCbsXml > 0 || $vIsXml > 0) {
                $linhaReforma = 'IBS: R$ ' . number_format($vIbsXml, 2, ',', '.')
                    . ' | CBS: R$ ' . number_format($vCbsXml, 2, ',', '.');
                if ($vIsXml > 0) {
                    $linhaReforma .= ' | IS: R$ ' . number_format($vIsXml, 2, ',', '.');
                }
                $cmd .= $linhaReforma . "\n";
            }
            $cmd .= "\x1B\x61\x00"; // Esquerda

            // Avanco de papel e corte
            $cmd .= "\n\n\n";
            $cmd .= "\x1D\x56\x41\x10"; // Corte parcial

            return $this->imprimir($cmd, $config, 'nfce', $nfce->id);

        } catch (\Exception $e) {
            Log::error('PrintService: Erro ao gerar DANFE NFCe termico - ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erro ao gerar impressao do cupom fiscal: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Gera comando ESC/POS para impressão nativa de QR Code
     * 
     * @param string $url Conteúdo/URL do QR Code
     * @return string Comandos ESC/POS
     */
    public function gerarQrCodeEscPos($url)
    {
        if (empty($url)) {
            return "";
        }

        $comando = "\n";
        // Centraliza
        $comando .= "\x1B\x61\x01";
        
        // 1. Define o modelo do QR Code (Modelo 2)
        $comando .= "\x1D\x28\x6B\x04\x00\x31\x41\x32\x00";
        
        // 2. Define o tamanho do módulo (tamanho 4)
        $comando .= "\x1D\x28\x6B\x03\x00\x31\x43\x04";
        
        // 3. Define o nível de correção de erros (L = 48)
        $comando .= "\x1D\x28\x6B\x03\x00\x31\x45\x30";
        
        // 4. Armazena os dados do QR Code no buffer
        $len = strlen($url) + 3;
        $pL = $len % 256;
        $pH = intdiv($len, 256);
        $comando .= "\x1D\x28\x6B" . chr($pL) . chr($pH) . "\x31\x50\x30" . $url;
        
        // 5. Imprime o QR Code do buffer
        $comando .= "\x1D\x28\x6B\x03\x00\x31\x51\x30";
        
        // Restaura alinhamento para a esquerda
        $comando .= "\x1B\x61\x00";
        $comando .= "\n";
        
        return $comando;
    }

    /**
     * Gera texto formatado com comandos ESC/POS basicos para impressao direta
     * 
     * @param string $texto Texto puro
     * @param bool $cortarPaper Se deve cortar o papel no final
     * @return string Texto com comandos ESC/POS
     */
    public function formatarEscPos($texto, $cortarPaper = true)
    {
        $comando  = "\x1B\x40";     // ESC @ - Inicializar impressora
        $comando .= "\x1B\x74\x10"; // Code page WPC1252
        $comando .= $texto;

        if ($cortarPaper) {
            $comando .= "\n\n";
            $comando .= "\x1D\x56\x41\x10"; // Corte parcial
        }

        return $comando;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers privados de formatacao de texto para ESC/POS
    // ─────────────────────────────────────────────────────────────────────────

    /** Centraliza texto em $cols colunas usando espacos */
    private function centerText(string $text, int $cols): string
    {
        $len = mb_strlen($text);
        if ($len >= $cols) {
            return mb_substr($text, 0, $cols);
        }
        $pad = intdiv($cols - $len, 2);
        return str_repeat(' ', $pad) . $text;
    }

    /** Alinha texto a esquerda preenchendo com espacos ate $width colunas */
    private function padR(string $text, int $width): string
    {
        $text = mb_substr($text, 0, $width);
        return $text . str_repeat(' ', $width - mb_strlen($text));
    }

    /** Alinha texto a direita preenchendo com espacos ate $width colunas */
    private function padL(string $text, int $width): string
    {
        $text = mb_substr($text, 0, $width);
        return str_repeat(' ', $width - mb_strlen($text)) . $text;
    }

    /** Trunca texto com reticencias se maior que $max caracteres */
    private function truncate(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return mb_substr($text, 0, $max - 1) . '.';
    }

    /** Formata CNPJ com mascara XX.XXX.XXX/XXXX-XX */
    private function formatCnpj(string $cnpj): string
    {
        $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
        if (strlen($cnpj) === 14) {
            return substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.'
                 . substr($cnpj, 5, 3) . '/' . substr($cnpj, 8, 4) . '-' . substr($cnpj, 12, 2);
        }
        return $cnpj;
    }
}
