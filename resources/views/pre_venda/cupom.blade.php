<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Pré-Venda Nº {{ str_pad($item->id, 6, '0', STR_PAD_LEFT) }}</title>
    <style>
        @page {
            margin: 10px 10px 8px 10px !important;
            padding: 0 !important;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 8.5px;
            line-height: 1.35;
            color: #111;
            margin: 0;
            padding: 0;
            width: 100%;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }
        .muted { color: #444; }

        .divider {
            border: 0;
            border-top: 1px solid #000;
            margin: 7px 0;
            width: 100%;
        }
        .divider-light {
            border: 0;
            border-top: 1px solid #ccc;
            margin: 4px 0;
            width: 100%;
        }

        /* Cabeçalho Emitente */
        .emitente-fantasia {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
        }
        .emitente-razao {
            font-size: 8.5px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .emitente-info {
            font-size: 7.8px;
            line-height: 1.4;
            color: #222;
        }

        /* Título Pré-Venda */
        .doc-title {
            font-size: 10.5px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.3px;
            margin: 2px 0 5px 0;
        }
        .doc-code {
            font-size: 7.2px;
            color: #555;
            text-align: center;
            margin-top: -3px;
            margin-bottom: 5px;
        }

        /* Tabelas chave/valor */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td, th {
            padding: 1.5px 0;
            vertical-align: top;
        }

        .kv-table td.kv-label {
            text-align: left;
            color: #333;
            width: 40%;
        }
        .kv-table td.kv-value {
            text-align: right;
            color: #111;
            width: 60%;
        }

        /* Itens (layout limpo em 2 linhas) */
        .items-head {
            font-size: 7.8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            padding-bottom: 4px;
            border-bottom: 1px solid #bbb;
        }
        .item-block {
            padding: 4px 0;
        }
        .item-line-1 {
            font-size: 8.3px;
            line-height: 1.3;
            color: #111;
            word-wrap: break-word;
        }
        .item-code {
            font-weight: bold;
            margin-right: 4px;
        }
        .item-line-2 {
            font-size: 7.8px;
            color: #333;
            margin-top: 1px;
        }
        .item-subtotal {
            font-size: 8.5px;
            font-weight: bold;
            color: #111;
            text-align: right;
            white-space: nowrap;
        }

        /* Totais */
        .total-final-row td {
            padding-top: 5px;
            font-size: 11px;
            font-weight: bold;
            color: #000;
        }

        /* Rodapé */
        .termo {
            font-size: 7.5px;
            line-height: 1.4;
            color: #222;
            text-align: center;
            margin-top: 4px;
            padding: 0 4px;
        }
        .assinatura-box {
            margin-top: 26px;
            text-align: center;
        }
        .assinatura-linha {
            border-top: 1px solid #000;
            width: 82%;
            margin: 0 auto 4px auto;
        }
        .assinatura-label {
            font-size: 7.5px;
            color: #333;
        }
        .agradecimento {
            margin-top: 10px;
            text-align: center;
            font-size: 8.8px;
            font-weight: bold;
            color: #000;
        }
        .obs-box {
            font-size: 7.5px;
            color: #333;
            margin-top: 4px;
            word-wrap: break-word;
        }
    </style>
</head>
<body>
    @php
        $formatDoc = function ($doc) {
            $digits = preg_replace('/\D/', '', (string) $doc);
            if (strlen($digits) === 14) {
                return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits);
            }
            if (strlen($digits) === 11) {
                return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits);
            }
            return $doc;
        };

        $shortTipoPagamento = function ($codigo) {
            $nome = $codigo ? \App\Models\Nfce::getTipoPagamento($codigo) : 'Dinheiro';
            if (!$nome) {
                return 'Dinheiro';
            }
            $upper = mb_strtoupper($nome, 'UTF-8');
            if (str_contains($upper, 'PIX')) {
                return 'PIX';
            }
            if (str_contains($upper, 'CRÉDITO') || str_contains($upper, 'CREDITO')) {
                return 'Cartão de Crédito';
            }
            if (str_contains($upper, 'DÉBITO') || str_contains($upper, 'DEBITO')) {
                return 'Cartão de Débito';
            }
            if (str_contains($upper, 'DINHEIRO')) {
                return 'Dinheiro';
            }
            if (str_contains($upper, 'BOLETO')) {
                return 'Boleto Bancário';
            }
            if (str_contains($upper, 'TRANSFERÊNCIA') || str_contains($upper, 'TRANSFERENCIA')) {
                return 'Transferência';
            }
            return $nome;
        };

        $enderecoPartes = [];
        if (!empty($config->rua)) {
            $linhaRua = trim($config->rua . (!empty($config->numero) ? ', ' . $config->numero : ''));
            if (!empty($config->bairro)) {
                $linhaRua .= ' - ' . $config->bairro;
            }
            $enderecoPartes[] = $linhaRua;
        }
        if ($config->cidade) {
            $enderecoPartes[] = $config->cidade->nome . '/' . $config->cidade->uf;
        }
        $enderecoLinha = implode(' - ', $enderecoPartes);

        $telefoneEmitente = $config->celular ?: ($config->telefone ?? null);
        $clienteNome = $item->cliente ? ($item->cliente->razao_social ?: $item->cliente->nome) : ($item->nome ?: 'Consumidor Final');
        $clienteDoc = ($item->cliente && $item->cliente->cpf_cnpj) ? $item->cliente->cpf_cnpj : ($item->cpf ?: null);
        $vendedorNome = $item->vendedor ? $item->vendedor->nome : null;

        $totalItensCount = count($item->itens);
        $subtotalSoma = $item->valor_total + ($item->desconto ?? 0) - ($item->acrescimo ?? 0);
    @endphp

    @if (session()->has('flash_success'))
        <div style="text-align:center; margin-bottom:6px; padding:4px 6px; background:#d4edda; border-radius:3px; font-size:8.5px; font-weight:bold; color:#155724;">
            {{ session()->get('flash_success') }}
        </div>
    @endif

    <!-- 1. Cabeçalho Emitente -->
    <div class="text-center">
        <div class="emitente-fantasia">
            {{ $config->nome_fantasia ?: $config->nome }}
        </div>
        @if($config->nome_fantasia && $config->nome && (mb_strtoupper($config->nome_fantasia) !== mb_strtoupper($config->nome)))
            <div class="emitente-razao">
                {{ $config->nome }}
            </div>
        @endif
        <div class="emitente-info">
            @if($enderecoLinha)
                {{ $enderecoLinha }}<br>
            @endif
            @if($telefoneEmitente)
                Tel: {{ $telefoneEmitente }}<br>
            @endif
            CNPJ: {{ $formatDoc($config->cpf_cnpj) }}
            @if($config->ie)
                &nbsp;&nbsp;IE: {{ $config->ie }}
            @endif
        </div>
    </div>

    <hr class="divider">

    <!-- 2. Identificação da Pré-Venda -->
    <div class="doc-title">
        PRÉ-VENDA Nº {{ str_pad($item->id, 6, '0', STR_PAD_LEFT) }}
    </div>
    @if($item->codigo)
        <div class="doc-code">Código: #{{ $item->codigo }}</div>
    @endif

    <table class="kv-table">
        <tr>
            <td class="kv-label">Data: {{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y') }}</td>
            <td class="kv-value">{{ \Carbon\Carbon::parse($item->created_at)->format('H:i') }}</td>
        </tr>
        <tr>
            <td class="kv-label">Cliente:</td>
            <td class="kv-value bold">{{ $clienteNome }}</td>
        </tr>
        @if($clienteDoc)
        <tr>
            <td class="kv-label">CPF/CNPJ:</td>
            <td class="kv-value">{{ $formatDoc($clienteDoc) }}</td>
        </tr>
        @endif
        @if($vendedorNome)
        <tr>
            <td class="kv-label">Vendedor:</td>
            <td class="kv-value">{{ $vendedorNome }}</td>
        </tr>
        @endif
    </table>

    <hr class="divider">

    <!-- 3. Itens (2 linhas limpas por item) -->
    <table>
        <tr>
            <th class="items-head text-left">ITEM / DESCRIÇÃO</th>
            <th class="items-head text-right" style="width: 30%;">TOTAL</th>
        </tr>
    </table>

    @foreach($item->itens as $i)
        @php
            $unidade = $i->produto ? ($i->produto->unidade ?? 'UN') : 'UN';
            $descricao = $i->produto ? $i->produto->nome : ($i->descricao() ?? 'Item ' . $i->produto_id);
            $qtdFormatada = number_format($i->quantidade, ($i->quantidade == intval($i->quantidade) ? 0 : 2), ',', '.');
            $subTotal = $i->quantidade * $i->valor;
        @endphp
        <div class="item-block">
            <div class="item-line-1">
                <span class="item-code">{{ $i->produto_id }}</span>{{ $descricao }}
            </div>
            <table>
                <tr>
                    <td class="item-line-2 text-left">
                        {{ $qtdFormatada }} {{ mb_strtoupper($unidade) }} x R$ {{ number_format($i->valor, 2, ',', '.') }}
                    </td>
                    <td class="item-subtotal">
                        R$ {{ number_format($subTotal, 2, ',', '.') }}
                    </td>
                </tr>
            </table>
        </div>
    @endforeach

    <hr class="divider">

    <!-- 4. Totais -->
    <table class="kv-table">
        <tr>
            <td class="kv-label">Qtde. de itens</td>
            <td class="kv-value">{{ $totalItensCount }}</td>
        </tr>
        <tr>
            <td class="kv-label">Subtotal</td>
            <td class="kv-value">R$ {{ number_format($subtotalSoma, 2, ',', '.') }}</td>
        </tr>
        @if(($item->desconto ?? 0) > 0)
        <tr>
            <td class="kv-label">Desconto</td>
            <td class="kv-value">- R$ {{ number_format($item->desconto, 2, ',', '.') }}</td>
        </tr>
        @endif
        @if(($item->acrescimo ?? 0) > 0)
        <tr>
            <td class="kv-label">Acréscimo</td>
            <td class="kv-value">+ R$ {{ number_format($item->acrescimo, 2, ',', '.') }}</td>
        </tr>
        @endif
        <tr class="total-final-row">
            <td class="text-left">TOTAL</td>
            <td class="text-right">R$ {{ number_format($item->valor_total, 2, ',', '.') }}</td>
        </tr>
    </table>

    <hr class="divider">

    <!-- 5. Pagamento -->
    @if(count($item->fatura) > 1)
        <table class="kv-table">
            <tr>
                <td class="kv-label bold" style="width: 65%;">Pagamento</td>
                <td class="kv-value bold" style="width: 35%;">Valor</td>
            </tr>
            @foreach($item->fatura as $f)
                @php
                    $dataPag = \Carbon\Carbon::parse($f->vencimento ?? ($f->data_vencimento ?? $f->created_at))->format('d/m/Y');
                @endphp
                <tr>
                    <td class="kv-label" style="width: 65%;">{{ $shortTipoPagamento($f->tipo_pagamento) }} ({{ $dataPag }})</td>
                    <td class="kv-value" style="width: 35%;">R$ {{ number_format($f->valor_parcela ?? $f->valor, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </table>
    @else
        @php
            $fatUnica = count($item->fatura) === 1 ? $item->fatura->first() : null;
            $pagLabel = $shortTipoPagamento($fatUnica ? $fatUnica->tipo_pagamento : $item->tipo_pagamento);
            $pagData  = \Carbon\Carbon::parse($fatUnica ? ($fatUnica->vencimento ?? ($fatUnica->data_vencimento ?? $fatUnica->created_at)) : $item->created_at)->format('d/m/Y');
            $pagValor = $fatUnica ? ($fatUnica->valor_parcela ?? $fatUnica->valor) : $item->valor_total;
        @endphp
        <table class="kv-table">
            <tr>
                <td class="kv-label">Pagamento</td>
                <td class="kv-value bold">{{ $pagLabel }}</td>
            </tr>
            <tr>
                <td class="kv-label">Data</td>
                <td class="kv-value">{{ $pagData }}</td>
            </tr>
            <tr>
                <td class="kv-label">Valor</td>
                <td class="kv-value bold">R$ {{ number_format($pagValor, 2, ',', '.') }}</td>
            </tr>
        </table>
    @endif

    @if(!empty($item->observacao))
        <hr class="divider-light">
        <div class="obs-box">
            <span class="bold">Obs.:</span> {{ $item->observacao }}
        </div>
    @endif

    <hr class="divider">

    <!-- 6. Rodapé e Assinatura -->
    <div class="termo">
        Recebi a(s) mercadoria(s) acima descrita(s),<br>
        concordando com os prazos e condições de garantia.
    </div>

    <div class="assinatura-box">
        <div class="assinatura-linha"></div>
        <div class="assinatura-label">Assinatura do cliente</div>
    </div>

    <div class="agradecimento">
        Obrigado e volte sempre!
    </div>

</body>
</html>
