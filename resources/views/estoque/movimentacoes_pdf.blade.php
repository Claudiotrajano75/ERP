<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Extrato de Movimentações de Estoque</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; margin: 14px; }
        .header { border-bottom: 2px solid #312e81; padding-bottom: 8px; margin-bottom: 12px; }
        .header h2 { margin: 0 0 4px 0; font-size: 15px; color: #1e1b4b; }
        .header p { margin: 0; font-size: 10px; color: #64748b; }
        .kpis { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpis td { border: 1px solid #e2e8f0; background: #f8fafc; padding: 6px 10px; width: 25%; }
        .kpis .k-label { font-size: 9px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpis .k-val { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th { background: #1e1b4b; color: #fff; text-align: left; padding: 6px 7px; font-size: 9px; text-transform: uppercase; }
        table.grid td { border-bottom: 1px solid #e2e8f0; padding: 5px 7px; vertical-align: middle; }
        table.grid tr:nth-child(even) td { background: #f8fafc; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .in { color: #15803d; font-weight: bold; }
        .out { color: #b91c1c; font-weight: bold; }
        .muted { color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    @php
        $fmtQtd = function ($v) {
            $f = (float) $v;
            return (abs($f - round($f)) < 0.0005)
                ? number_format($f, 0, ',', '.')
                : rtrim(rtrim(number_format($f, 3, ',', '.'), '0'), ',');
        };
    @endphp

    <div class="header">
        <h2>Extrato de Movimentações de Estoque (Kardex)</h2>
        <p>
            <strong>{{ $empresa->nome }}</strong> ({{ $empresa->cpf_cnpj }})
            &nbsp;|&nbsp; Gerado em {{ date('d/m/Y H:i') }}
            @if(!empty($filtros['start_date']) || !empty($filtros['end_date']))
                &nbsp;|&nbsp; Período: {{ !empty($filtros['start_date']) ? date('d/m/Y', strtotime($filtros['start_date'])) : '...' }}
                até {{ !empty($filtros['end_date']) ? date('d/m/Y', strtotime($filtros['end_date'])) : '...' }}
            @endif
        </p>
    </div>

    <table class="kpis">
        <tr>
            <td><div class="k-label">Movimentações</div><div class="k-val">{{ $stats['total'] }}</div></td>
            <td><div class="k-label">Total Entradas</div><div class="k-val in">+{{ $fmtQtd($stats['entradas']) }}</div></td>
            <td><div class="k-label">Total Saídas</div><div class="k-val out">-{{ $fmtQtd($stats['saidas']) }}</div></td>
            <td><div class="k-label">Ajustes Manuais</div><div class="k-val">{{ $stats['ajustes'] }}</div></td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>Data</th>
                <th>Produto</th>
                <th class="text-center">Tipo</th>
                <th>Origem / Doc.</th>
                <th>Local</th>
                <th class="text-end">Antes</th>
                <th class="text-end">Movimento</th>
                <th class="text-end">Saldo Após</th>
                <th class="text-end">Custo Unit.</th>
                <th>Observação</th>
                <th>Usuário</th>
            </tr>
        </thead>
        <tbody>
            @forelse($itens as $item)
                @php
                    $qtd = (float) $item->quantidade;
                    $apos = (float) $item->estoque_atual;
                    $antes = $item->tipo === 'incremento' ? ($apos - $qtd) : ($apos + $qtd);
                    $un = $item->produto ? ($item->produto->unidade ?: 'UN') : 'UN';
                    $custoU = $item->custo_unitario !== null ? (float)$item->custo_unitario : ($item->produto ? (float)($item->produto->valor_compra ?? 0) : 0);
                @endphp
                <tr>
                    <td>{{ __data_pt($item->created_at) }}</td>
                    <td>
                        <strong>{{ $item->produto ? $item->produto->nome : '--' }}</strong>
                        @if($item->produtoVariacao)
                            <div class="muted">Var.: {{ $item->produtoVariacao->descricao }}</div>
                        @endif
                    </td>
                    <td class="text-center {{ $item->tipo === 'incremento' ? 'in' : 'out' }}">
                        {{ $item->tipo === 'incremento' ? 'Entrada' : 'Saída' }}
                    </td>
                    <td>
                        {{ $item->tipoTransacao() }}
                        @if($item->codigo_transacao > 0)
                            <span class="muted">#{{ $item->codigo_transacao }}</span>
                        @endif
                    </td>
                    <td class="muted">{{ $item->localizacao ? $item->localizacao->descricao : '--' }}</td>
                    <td class="text-end">{{ $fmtQtd($antes) }}</td>
                    <td class="text-end {{ $item->tipo === 'incremento' ? 'in' : 'out' }}">
                        {{ $item->tipo === 'incremento' ? '+' : '-' }}{{ $fmtQtd($qtd) }} {{ $un }}
                    </td>
                    <td class="text-end"><strong>{{ $fmtQtd($apos) }} {{ $un }}</strong></td>
                    <td class="text-end">R$ {{ number_format($custoU, 2, ',', '.') }}</td>
                    <td class="muted">{{ $item->observacao ?: '--' }}</td>
                    <td>{{ $item->user ? $item->user->name : '--' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center">Nenhuma movimentação encontrada para os filtros aplicados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

