@extends('layouts.app', ['title' => 'Movimentações de Estoque'])

@section('css')
<style>
    /* ─── Cards de Estatísticas ─── */
    .stat-card { border: 0; border-radius: 16px; padding: 18px 20px; height: 100%; color: #fff; position: relative; overflow: hidden; transition: transform .18s ease, box-shadow .18s ease; }
    .stat-card:hover { transform: translateY(-3px); }
    .stat-card::after { content: ''; position: absolute; top: -44px; right: -44px; width: 130px; height: 130px; border-radius: 50%; background: rgba(255,255,255,.12); }
    .stat-indigo { background: linear-gradient(135deg,#6366f1,#4f46e5); box-shadow: 0 6px 18px rgba(79,70,229,.32); }
    .stat-green  { background: linear-gradient(135deg,#24c98a,#109f61); box-shadow: 0 6px 18px rgba(16,185,129,.32); }
    .stat-red    { background: linear-gradient(135deg,#fb7185,#dc2626); box-shadow: 0 6px 18px rgba(239,68,68,.32); }
    .stat-amber  { background: linear-gradient(135deg,#fbbf24,#d97706); box-shadow: 0 6px 18px rgba(245,158,11,.32); }
    .stat-card .st-label { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: rgba(255,255,255,.85); }
    .stat-card .st-value { font-size: 25px; font-weight: 800; color: #fff; margin-top: 4px; line-height: 1.1; }
    .stat-card .st-sub { font-size: 11.5px; color: rgba(255,255,255,.78); margin-top: 4px; }
    .stat-card .st-icon { width: 44px; height: 44px; border-radius: 13px; background: rgba(255,255,255,.22); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }

    /* ─── Filtro ─── */
    .filter-wrap { background: #fff; border: 1px solid #e9ecf3; border-radius: 14px; box-shadow: 0 1px 2px rgba(16,24,40,.04); padding: 18px 20px; margin-bottom: 18px; }
    .filter-title { font-size: 13px; font-weight: 700; color: #3f3e6a; text-transform: uppercase; letter-spacing: .5px; }
    .filter-title i { color: #4f46e5; margin-right: 6px; }
    .filter-wrap label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: #8c8ca6; margin-bottom: 5px; display: inline-flex; align-items: center; gap: 5px; }
    .filter-wrap label i { color: #a8a8c0; }
    .filter-wrap .form-control, .filter-wrap .form-select { height: 39px; border-radius: 10px; border: 1px solid #dcdce9; font-size: 13px; color: #1f2937; background: #fcfdfe; transition: all .15s ease; }
    .filter-wrap .form-control:focus, .filter-wrap .form-select:focus { border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79,70,229,.12); background: #fff; }
    .quick-date-btn { font-size: 11.5px; font-weight: 600; padding: 4px 10px; border-radius: 20px; border: 1px solid #e2e8f0; background: #f8fafc; color: #475569; text-decoration: none; transition: all .15s; }
    .quick-date-btn:hover, .quick-date-btn.active { background: #4f46e5; color: #fff; border-color: #4f46e5; }

    /* ─── Banner Kardex ─── */
    .kardex-banner { background: linear-gradient(135deg, #eef2ff 0%, #f5f3ff 100%); border: 1px solid #c7d2fe; border-radius: 12px; padding: 14px 18px; margin-bottom: 16px; }

    /* ─── Tabela ─── */
    .tb-wrap { border-radius: 14px; border: 1px solid #eef0f5; overflow: hidden; background: #fff; }
    .tb-wrap table { margin-bottom: 0; }
    .tb-wrap thead th { background: #f8f9fc; color: #5a5a7a; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: .4px; padding: 12px 14px; border-bottom: 1px solid #e8eaf6; white-space: nowrap; position: sticky; top: 0; z-index: 2; }
    .tb-wrap thead th a.sort-link { color: inherit; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
    .tb-wrap thead th a.sort-link:hover { color: #4f46e5; }
    .tb-wrap tbody td { padding: 11px 14px; vertical-align: middle; border-bottom: 1px solid #f0f2f8; font-size: 13px; color: #374151; }
    .tb-wrap tbody tr:hover { background: #f5f6fe; }
    .tb-wrap tbody tr.row-ajuste { background: #fffbeb; }
    .tb-wrap tbody tr.row-ajuste:hover { background: #fef3c7; }
    .tb-wrap tbody tr.row-estorno { background: #f5f3ff; }
    .tb-wrap tbody tr.row-estorno:hover { background: #ede9fe; }
    .tb-wrap tbody tr.row-perda { background: #fef2f2; }
    .tb-wrap tbody tr.row-perda:hover { background: #fee2e2; }
    .tb-wrap tbody tr:last-child td { border-bottom: none; }

    /* ─── Fluxo Saldo Antes -> Movimento -> Após ─── */
    .saldo-flow { display: inline-flex; align-items: center; gap: 6px; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .saldo-antes { color: #64748b; font-size: 12.5px; font-weight: 600; }
    .saldo-arrow { color: #cbd5e1; font-size: 12px; }
    .saldo-mov { font-weight: 800; font-size: 13px; padding: 2px 7px; border-radius: 6px; }
    .saldo-mov-in { background: #dcfce7; color: #15803d; }
    .saldo-mov-out { background: #fee2e2; color: #b91c1c; }
    .saldo-apos { font-weight: 800; font-size: 12.5px; padding: 3px 8px; border-radius: 7px; border: 1px solid #e2e8f0; background: #f8fafc; color: #0f172a; }
    .saldo-apos-low { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
    .saldo-apos-zero { background: #fee2e2; border-color: #ef4444; color: #991b1b; }
    .un-tag { font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-left: 2px; }

    /* ─── Pills ─── */
    .pill { display: inline-flex; align-items: center; gap: 4px; border-radius: 7px; padding: 3px 9px; font-size: 11px; font-weight: 700; white-space: nowrap; text-decoration: none; }
    .pill-ok { background: #dcfce7; color: #15803d; }
    .pill-red { background: #fee2e2; color: #b91c1c; }
    .pill-role { background: #eef0ff; color: #4338ca; }
    .pill-amber { background: #fef3c7; color: #b45309; }
    .pill-blue { background: #e0f2fe; color: #0369a1; }
    .pill-purple { background: #f3e8ff; color: #6b21a8; }
    .pill-muted { background: #f1f5f9; color: #64748b; }
    .doc-link { font-weight: 700; font-size: 11.5px; color: #4f46e5; text-decoration: none; margin-left: 4px; }
    .doc-link:hover { text-decoration: underline; }

    /* ─── Botões de Ação ─── */
    .btn-act { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; background: #fff; color: #475569; padding: 0; transition: all .15s; }
    .btn-act:hover { background: #4f46e5; color: #fff; border-color: #4f46e5; }

    /* ─── Cards Mobile (< 768px) ─── */
    .mob-mov-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; margin-bottom: 10px; box-shadow: 0 1px 3px rgba(15,23,42,.04); }
    .mob-mov-card.row-ajuste { border-left: 4px solid #f59e0b; background: #fffdf5; }

    .empty-state { padding: 52px 20px; text-align: center; }
    .empty-state i { font-size: 52px; color: #c5cae9; display: block; margin-bottom: 12px; }
    .empty-state p { color: #9e9eb8; font-size: 14px; margin: 0; }
</style>
@endsection

@section('content')
@php
    $fmtQtd = function ($v) {
        $f = (float) $v;
        return (abs($f - round($f)) < 0.0005)
            ? number_format($f, 0, ',', '.')
            : rtrim(rtrim(number_format($f, 3, ',', '.'), '0'), ',');
    };

    $fmtDataAmigavel = function ($dt) {
        if (!$dt) return '--';
        $c = \Carbon\Carbon::parse($dt);
        if ($c->isToday()) return 'Hoje ' . $c->format('H:i');
        if ($c->isYesterday()) return 'Ontem ' . $c->format('H:i');
        return $c->format('d/m/Y H:i');
    };

    $docUrl = function ($item) {
        if (empty($item->codigo_transacao) || (int) $item->codigo_transacao <= 0) return null;
        if ($item->tipo_transacao === 'venda_nfe') return route('nfe.show', $item->codigo_transacao);
        if ($item->tipo_transacao === 'venda_nfce') return route('nfce.show', $item->codigo_transacao);
        if ($item->tipo_transacao === 'compra') return route('compras.show', $item->codigo_transacao);
        return null;
    };

    $sortUrl = function ($col) {
        $curSort = request('sort', 'id');
        $curDir = request('dir', 'desc');
        $nextDir = ($curSort === $col && $curDir === 'desc') ? 'asc' : 'desc';
        return route('estoque.movimentacoes', array_merge(request()->all(), ['sort' => $col, 'dir' => $nextDir]));
    };

    $hoje = date('Y-m-d');
    $seteDias = date('Y-m-d', strtotime('-6 days'));
    $inicioMes = date('Y-m-01');
@endphp

<div class="mt-3 text-dark">
    <div class="row">
        <div class="card border-0 shadow-sm text-dark">

            <!-- ═══ Cabeçalho ═══ -->
            <div class="card-header modulo-header-gradient py-3 px-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1 modulo-title d-flex align-items-center gap-2">
                            <i class="ri-history-line"></i>
                            Movimentações de Estoque (Kardex)
                        </h4>
                        <p class="text-muted mb-0 modulo-subtitle fs-13">Auditoria completa com saldo antes, movimento, saldo após, origem clicável e alertas de estoque.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="dash-btn dash-btn-primary" id="btn-novo-ajuste" data-bs-toggle="modal" data-bs-target="#modal_estoque_ajuste">
                            <i class="ri-add-circle-line"></i> Nova Movimentação
                        </button>
                        <a href="{{ route('estoque.movimentacoes-export', array_merge(request()->all(), ['formato' => 'csv'])) }}" class="dash-btn dash-btn-light" title="Exportar para Excel (CSV)">
                            <i class="ri-file-excel-2-line text-success"></i> Excel
                        </a>
                        <a href="{{ route('estoque.movimentacoes-export', array_merge(request()->all(), ['formato' => 'pdf'])) }}" target="_blank" class="dash-btn dash-btn-light" title="Exportar Relatório PDF">
                            <i class="ri-file-pdf-line text-danger"></i> PDF
                        </a>
                        <a href="{{ route('estoque.index') }}" class="dash-btn dash-btn-light">
                            <i class="ri-arrow-left-line"></i> Estoque
                        </a>
                    </div>
                </div>
            </div>

            <div class="card-body p-3 p-md-4">

                {{-- ═══ BANNER MODO KARDEX (QUANDO FILTRADO POR PRODUTO) ═══ --}}
                @if($produtoKardex)
                <div class="kardex-banner d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <span class="badge bg-primary mb-1"><i class="ri-line-chart-line me-1"></i>Kardex Individual do Produto</span>
                        <h5 class="mb-0 fw-bold text-dark">{{ $produtoKardex->nome }}</h5>
                        <div class="fs-12 text-muted mt-1">
                            Unidade: <strong>{{ $produtoKardex->unidade ?: 'UN' }}</strong>
                            @if($produtoKardex->codigo_barras) &nbsp;&bull;&nbsp; Cód. Barras: <code>{{ $produtoKardex->codigo_barras }}</code> @endif
                            @if($produtoKardex->estoque_minimo > 0) &nbsp;&bull;&nbsp; Estoque Mínimo: <strong>{{ $fmtQtd($produtoKardex->estoque_minimo) }} {{ $produtoKardex->unidade ?: 'UN' }}</strong> @endif
                            @if($produtoKardex->estoque) &nbsp;&bull;&nbsp; Saldo Atual: <strong class="text-primary">{{ $fmtQtd($produtoKardex->estoque->quantidade) }} {{ $produtoKardex->unidade ?: 'UN' }}</strong> @endif
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-primary btn-ajustar-linha"
                            data-id="{{ $produtoKardex->id }}"
                            data-nome="{{ $produtoKardex->nome }}">
                            <i class="ri-equalizer-line me-1"></i> Ajustar este Produto
                        </button>
                        <a href="{{ route('estoque.movimentacoes') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="ri-close-line me-1"></i> Ver Todos os Produtos
                        </a>
                    </div>
                </div>
                @endif

                {{-- ═══ KPI CARDS ═══ --}}
                <div class="row g-3 mb-3">
                    <div class="col-6 col-xl-3">
                        <div class="stat-card stat-indigo">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><div class="st-label">Movimentações</div><div class="st-value">{{ number_format($stats['total'], 0, ',', '.') }}</div><div class="st-sub">Registros no filtro</div></div>
                                <div class="st-icon"><i class="ri-file-list-3-line"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="stat-card stat-green">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><div class="st-label">Entradas</div><div class="st-value">+{{ $fmtQtd($stats['entradas']) }}</div><div class="st-sub">Soma das quantidades</div></div>
                                <div class="st-icon"><i class="ri-arrow-down-line"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="stat-card stat-red">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><div class="st-label">Saídas</div><div class="st-value">-{{ $fmtQtd($stats['saidas']) }}</div><div class="st-sub">Soma das quantidades</div></div>
                                <div class="st-icon"><i class="ri-arrow-up-line"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="stat-card stat-amber">
                            <div class="d-flex justify-content-between align-items-start">
                                <div><div class="st-label">Ajustes Manuais</div><div class="st-value">{{ number_format($stats['ajustes'], 0, ',', '.') }}</div><div class="st-sub">Alterações fora de venda</div></div>
                                <div class="st-icon"><i class="ri-equalizer-line"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ═══ Filtros ═══ -->
                <div class="filter-wrap">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h5 class="filter-title mb-0">
                            <i class="ri-search-line"></i> Filtrar Movimentações
                        </h5>
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <span class="fs-11 text-muted fw-bold me-1">Atalhos:</span>
                            <a href="{{ route('estoque.movimentacoes', array_merge(request()->except('page'), ['start_date' => $hoje, 'end_date' => $hoje])) }}"
                               class="quick-date-btn {{ request('start_date') === $hoje && request('end_date') === $hoje ? 'active' : '' }}">Hoje</a>
                            <a href="{{ route('estoque.movimentacoes', array_merge(request()->except('page'), ['start_date' => $seteDias, 'end_date' => $hoje])) }}"
                               class="quick-date-btn {{ request('start_date') === $seteDias && request('end_date') === $hoje ? 'active' : '' }}">7 dias</a>
                            <a href="{{ route('estoque.movimentacoes', array_merge(request()->except('page'), ['start_date' => $inicioMes, 'end_date' => $hoje])) }}"
                               class="quick-date-btn {{ request('start_date') === $inicioMes && request('end_date') === $hoje ? 'active' : '' }}">Este mês</a>
                        </div>
                    </div>

                    <form method="get" action="{{ route('estoque.movimentacoes') }}">
                        @if(request('produto_id'))
                            <input type="hidden" name="produto_id" value="{{ request('produto_id') }}">
                        @endif
                        <div class="row g-2 align-items-end">
                            <div class="col-lg-3 col-md-6 col-12">
                                <label><i class="ri-box-3-line"></i> Produto / Cód. Barras / SKU</label>
                                <input type="text" name="produto" value="{{ request('produto') }}" class="form-control" placeholder="Nome, código de barras ou referência...">
                            </div>
                            <div class="col-lg-2 col-md-3 col-6">
                                <label><i class="ri-swap-line"></i> Tipo</label>
                                <select name="tipo" class="form-select">
                                    <option value="">Todos</option>
                                    <option value="incremento" @selected(request('tipo') === 'incremento')>Entrada</option>
                                    <option value="reducao" @selected(request('tipo') === 'reducao')>Saída</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3 col-6">
                                <label><i class="ri-exchange-line"></i> Origem</label>
                                <select name="tipo_transacao" class="form-select">
                                    <option value="">Todas</option>
                                    <option value="venda_nfe" @selected(request('tipo_transacao') === 'venda_nfe')>Venda NFe</option>
                                    <option value="venda_nfce" @selected(request('tipo_transacao') === 'venda_nfce')>Venda NFCe</option>
                                    <option value="compra" @selected(request('tipo_transacao') === 'compra')>Compra</option>
                                    <option value="alteracao_estoque" @selected(request('tipo_transacao') === 'alteracao_estoque')>Ajuste Manual</option>
                                    <option value="perda" @selected(request('tipo_transacao') === 'perda')>Perda / Quebra</option>
                                    <option value="estorno" @selected(request('tipo_transacao') === 'estorno')>Estorno</option>
                                    <option value="devolucao" @selected(request('tipo_transacao') === 'devolucao')>Devolução</option>
                                    <option value="transferencia" @selected(request('tipo_transacao') === 'transferencia')>Transferência</option>
                                </select>
                            </div>
                            @if(isset($locais) && $locais->count() > 1)
                            <div class="col-lg-2 col-md-4 col-12">
                                <label><i class="ri-store-2-line"></i> Local / Depósito</label>
                                <select name="local_id" class="form-select">
                                    <option value="">Todos</option>
                                    @foreach($locais as $loc)
                                        <option value="{{ $loc->id }}" @selected((string)request('local_id') === (string)$loc->id)>{{ $loc->descricao }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="col-lg-2 col-md-4 col-12">
                                <label><i class="ri-user-line"></i> Usuário</label>
                                <select name="user_id" class="form-select">
                                    <option value="">Todos</option>
                                    @foreach($usuarios as $u)
                                        <option value="{{ $u->id }}" @selected((string)request('user_id') === (string)$u->id)>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-1 col-md-4 col-6" style="min-width: 130px;">
                                <label><i class="ri-calendar-line"></i> De</label>
                                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
                            </div>
                            <div class="col-lg-1 col-md-4 col-6" style="min-width: 130px;">
                                <label><i class="ri-calendar-line"></i> Até</label>
                                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
                            </div>
                            <div class="col-auto ms-auto d-flex gap-2">
                                <button class="btn btn-primary px-3" type="submit" style="border-radius:10px; height:39px;">
                                    <i class="ri-search-line me-1"></i> Filtrar
                                </button>
                                <a class="btn btn-light border px-3 d-inline-flex align-items-center" href="{{ route('estoque.movimentacoes') }}" title="Limpar Filtros" style="border-radius:10px; height:39px;">
                                    <i class="ri-eraser-line"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- ═══ Tabela Desktop (>= 768px) ═══ -->
                <div class="tb-wrap d-none d-md-block">
                    <div class="table-responsive" style="max-height: 68vh; overflow-y: auto;">
                        <table class="table table-centered table-hover align-middle mb-0 text-dark">
                            <thead>
                                <tr>
                                    <th>
                                        <a class="sort-link" href="{{ $sortUrl('produto') }}">
                                            Produto <i class="ri-arrow-up-down-line fs-11"></i>
                                        </a>
                                    </th>
                                    <th>Origem / Doc.</th>
                                    <th class="text-end">Antes</th>
                                    <th class="text-end">
                                        <a class="sort-link justify-content-end" href="{{ $sortUrl('quantidade') }}">
                                            Movimento <i class="ri-arrow-up-down-line fs-11"></i>
                                        </a>
                                    </th>
                                    <th class="text-end">
                                        <a class="sort-link justify-content-end" href="{{ $sortUrl('saldo') }}">
                                            Após <i class="ri-arrow-up-down-line fs-11"></i>
                                        </a>
                                    </th>
                                    <th>Observação</th>
                                    <th>Usuário</th>
                                    <th>
                                        <a class="sort-link" href="{{ $sortUrl('data') }}">
                                            Data <i class="ri-arrow-up-down-line fs-11"></i>
                                        </a>
                                    </th>
                                    <th class="text-center" style="width: 90px;">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data as $item)
                                @php
                                    $qtd = (float) $item->quantidade;
                                    $apos = (float) $item->estoque_atual;
                                    $antes = $item->tipo === 'incremento' ? ($apos - $qtd) : ($apos + $qtd);
                                    $un = $item->produto ? ($item->produto->unidade ?: 'UN') : 'UN';
                                    $minimo = $item->produto ? (float) ($item->produto->estoque_minimo ?? 0) : 0;
                                    $temCustoHist = $item->custo_unitario !== null;
                                    $custoUnit = $temCustoHist ? (float) $item->custo_unitario : ($item->produto ? (float) ($item->produto->valor_compra ?? 0) : 0);
                                    $custoTotal = $custoUnit * $qtd;
                                    $linkDoc = $docUrl($item);
                                    $isAjuste = $item->tipo_transacao === 'alteracao_estoque';
                                    $isEstorno = $item->tipo_transacao === 'estorno';
                                    $isPerda = $item->tipo_transacao === 'perda';
                                    $jaEstornada = $item->estornadoPor !== null;
                                    $podeEstornar = !$isEstorno && !$jaEstornada && (\Auth::user()->can('estoque_edit') || __isAdmin());
                                    $rowClass = $isEstorno ? 'row-estorno' : ($isPerda ? 'row-perda' : ($isAjuste ? 'row-ajuste' : ''));

                                    $saldoClass = '';
                                    $saldoTitle = 'Saldo dentro do normal';
                                    if ($apos <= 0) {
                                        $saldoClass = 'saldo-apos-zero';
                                        $saldoTitle = 'Atenção: saldo zerado ou negativo!';
                                    } elseif ($minimo > 0 && $apos <= $minimo) {
                                        $saldoClass = 'saldo-apos-low';
                                        $saldoTitle = 'Alerta: abaixo do estoque mínimo (' . $fmtQtd($minimo) . ' ' . $un . ')';
                                    }

                                    $pillOrigem = match($item->tipo_transacao) {
                                        'compra' => 'pill-ok',
                                        'alteracao_estoque' => 'pill-amber',
                                        'perda' => 'pill-red',
                                        'estorno' => 'pill-purple',
                                        'venda_nfe' => 'pill-blue',
                                        default => 'pill-role',
                                    };
                                @endphp
                                <tr class="{{ $rowClass }}">
                                    <td>
                                        <div class="fw-semibold text-dark">
                                            {{ $item->produto ? $item->produto->nome : '--' }}
                                            @if($jaEstornada)
                                                <span class="badge bg-secondary ms-1 fs-10" title="Estornada pela mov. #{{ $item->estornadoPor->id }}">Estornada</span>
                                            @endif
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 align-items-center mt-1">
                                            @if($item->produtoVariacao)
                                                <span class="text-muted fs-11">Var.: {{ $item->produtoVariacao->descricao }}</span>
                                            @endif
                                            @if($item->produto && $item->produto->codigo_barras)
                                                <span class="text-muted fs-11 font-monospace">{{ $item->produto->codigo_barras }}</span>
                                            @endif
                                            @if($item->localizacao)
                                                <span class="badge bg-light text-secondary border fs-10"><i class="ri-store-2-line me-1"></i>{{ $item->localizacao->descricao }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span class="pill {{ $pillOrigem }}">
                                            @if($item->tipo_transacao === 'compra') <i class="ri-shopping-bag-3-line"></i>
                                            @elseif($isAjuste) <i class="ri-equalizer-line"></i>
                                            @elseif($isEstorno) <i class="ri-arrow-go-back-line"></i>
                                            @elseif($isPerda) <i class="ri-alert-line"></i>
                                            @else <i class="ri-receipt-line"></i>
                                            @endif
                                            {{ $item->tipoTransacao() }}
                                        </span>
                                        @if($isEstorno && $item->estorno_de_id)
                                            <span class="text-muted fs-11 ms-1">Ref. #{{ $item->estorno_de_id }}</span>
                                        @elseif($linkDoc)
                                            <a href="{{ $linkDoc }}" class="doc-link" title="Abrir documento de origem">#{{ $item->codigo_transacao }}</a>
                                        @elseif($item->codigo_transacao > 0)
                                            <span class="text-muted fs-11 ms-1">#{{ $item->codigo_transacao }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap" style="font-variant-numeric: tabular-nums;">
                                        <span class="saldo-antes" title="Saldo antes da movimentação">{{ $fmtQtd($antes) }}</span>
                                    </td>
                                    <td class="text-end text-nowrap" style="font-variant-numeric: tabular-nums;">
                                        <span class="saldo-mov {{ $item->tipo === 'incremento' ? 'saldo-mov-in' : 'saldo-mov-out' }}">
                                            {{ $item->tipo === 'incremento' ? '+' : '-' }}{{ $fmtQtd($qtd) }}<span class="un-tag">{{ $un }}</span>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap" style="font-variant-numeric: tabular-nums;">
                                        <span class="saldo-apos {{ $saldoClass }}" title="{{ $saldoTitle }}">
                                            {{ $fmtQtd($apos) }}<span class="un-tag">{{ $un }}</span>
                                            @if($apos <= 0)
                                                <i class="ri-error-warning-fill text-danger ms-1"></i>
                                            @elseif($minimo > 0 && $apos <= $minimo)
                                                <i class="ri-alert-fill text-warning ms-1"></i>
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-muted fs-12" title="{{ $item->observacao }}">
                                            {{ $item->observacao ? \Illuminate\Support\Str::limit($item->observacao, 36) : '--' }}
                                        </span>
                                    </td>
                                    <td><span class="text-muted fs-12">{{ $item->user ? $item->user->name : '--' }}</span></td>
                                    <td>
                                        <span class="text-muted fs-12" title="{{ __data_pt($item->created_at) }}">
                                            {{ $fmtDataAmigavel($item->created_at) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn-act btn-detalhe-mov" title="Ver detalhes"
                                                data-produto="{{ $item->produto ? $item->produto->nome : '--' }}"
                                                data-variacao="{{ $item->produtoVariacao ? $item->produtoVariacao->descricao : '' }}"
                                                data-unidade="{{ $un }}"
                                                data-tipo="{{ $item->tipo === 'incremento' ? 'Entrada' : 'Saída' }}"
                                                data-origem="{{ $item->tipoTransacao() }}"
                                                data-doc="{{ $item->codigo_transacao > 0 ? '#' . $item->codigo_transacao : '--' }}"
                                                data-doc-url="{{ $linkDoc ?: '' }}"
                                                data-antes="{{ $fmtQtd($antes) }} {{ $un }}"
                                                data-mov="{{ ($item->tipo === 'incremento' ? '+' : '-') . $fmtQtd($qtd) }} {{ $un }}"
                                                data-apos="{{ $fmtQtd($apos) }} {{ $un }}"
                                                data-minimo="{{ $minimo > 0 ? $fmtQtd($minimo) . ' ' . $un : 'Não definido' }}"
                                                data-custo-unit="R$ {{ number_format($custoUnit, 2, ',', '.') }} ({{ $temCustoHist ? 'histórico' : 'atual est.' }})"
                                                data-custo-total="R$ {{ number_format($custoTotal, 2, ',', '.') }}"
                                                data-local="{{ $item->localizacao ? $item->localizacao->descricao : 'Padrão' }}"
                                                data-obs="{{ $item->observacao ?: 'Sem observação registrada' }}"
                                                data-usuario="{{ $item->user ? $item->user->name : '--' }}"
                                                data-data="{{ __data_pt($item->created_at) }}"
                                                data-kardex-url="{{ route('estoque.movimentacoes', ['produto_id' => $item->produto_id]) }}">
                                                <i class="ri-eye-line"></i>
                                            </button>
                                            <div class="dropdown">
                                                <button type="button" class="btn-act" data-bs-toggle="dropdown" aria-expanded="false" title="Mais ações">
                                                    <i class="ri-more-2-fill"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('estoque.movimentacoes', ['produto_id' => $item->produto_id]) }}">
                                                            <i class="ri-line-chart-line me-2 text-primary"></i> Ver Kardex do Produto
                                                        </a>
                                                    </li>
                                                    @if($linkDoc)
                                                    <li>
                                                        <a class="dropdown-item" href="{{ $linkDoc }}">
                                                            <i class="ri-external-link-line me-2 text-info"></i> Abrir {{ $item->tipoTransacao() }} #{{ $item->codigo_transacao }}
                                                        </a>
                                                    </li>
                                                    @endif
                                                    @if($item->produto)
                                                    <li>
                                                        <button type="button" class="dropdown-item btn-ajustar-linha"
                                                            data-id="{{ $item->produto_id }}"
                                                            data-nome="{{ $item->produto->nome }}">
                                                            <i class="ri-equalizer-line me-2 text-warning"></i> Ajustar Estoque
                                                        </button>
                                                    </li>
                                                    @endif
                                                    @if($podeEstornar)
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <button type="button" class="dropdown-item text-danger btn-estornar-mov"
                                                            data-id="{{ $item->id }}"
                                                            data-url="{{ route('estoque.movimentacoes-estornar', $item->id) }}"
                                                            data-produto="{{ $item->produto ? $item->produto->nome : '--' }}"
                                                            data-resumo="{{ ($item->tipo === 'incremento' ? 'Entrada +' : 'Saída -') . $fmtQtd($qtd) . ' ' . $un }}"
                                                            data-inverso="{{ ($item->tipo === 'incremento' ? 'Saída -' : 'Entrada +') . $fmtQtd($qtd) . ' ' . $un }}">
                                                            <i class="ri-arrow-go-back-line me-2"></i> Estornar Movimentação
                                                        </button>
                                                    </li>
                                                    @endif
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <i class="ri-history-line"></i>
                                            <p>Nenhuma movimentação encontrada para os filtros selecionados.</p>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ═══ Cards Mobile (< 768px) ═══ -->
                <div class="d-md-none">
                    @forelse($data as $item)
                    @php
                        $qtd = (float) $item->quantidade;
                        $apos = (float) $item->estoque_atual;
                        $antes = $item->tipo === 'incremento' ? ($apos - $qtd) : ($apos + $qtd);
                        $un = $item->produto ? ($item->produto->unidade ?: 'UN') : 'UN';
                        $minimo = $item->produto ? (float) ($item->produto->estoque_minimo ?? 0) : 0;
                        $linkDoc = $docUrl($item);
                        $isAjuste = $item->tipo_transacao === 'alteracao_estoque';
                        $saldoClass = $apos <= 0 ? 'saldo-apos-zero' : (($minimo > 0 && $apos <= $minimo) ? 'saldo-apos-low' : '');
                    @endphp
                    <div class="mob-mov-card {{ $isAjuste ? 'row-ajuste' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-bold text-dark fs-13">{{ $item->produto ? $item->produto->nome : '--' }}</div>
                                <div class="fs-11 text-muted">{{ $fmtDataAmigavel($item->created_at) }} &bull; {{ $item->user ? $item->user->name : '--' }}</div>
                            </div>
                            <span class="pill {{ $isAjuste ? 'pill-amber' : ($item->tipo_transacao === 'compra' ? 'pill-ok' : 'pill-role') }}">
                                {{ $item->tipoTransacao() }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 border-top border-bottom">
                            <div class="saldo-flow">
                                <span class="saldo-antes">{{ $fmtQtd($antes) }}</span>
                                <span class="saldo-arrow">&rarr;</span>
                                <span class="saldo-mov {{ $item->tipo === 'incremento' ? 'saldo-mov-in' : 'saldo-mov-out' }}">
                                    {{ $item->tipo === 'incremento' ? '+' : '-' }}{{ $fmtQtd($qtd) }} {{ $un }}
                                </span>
                                <span class="saldo-arrow">&rarr;</span>
                                <span class="saldo-apos {{ $saldoClass }}">{{ $fmtQtd($apos) }} {{ $un }}</span>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route('estoque.movimentacoes', ['produto_id' => $item->produto_id]) }}" class="btn btn-sm btn-outline-primary py-0 px-2 fs-11">Kardex</a>
                                @if($linkDoc)
                                    <a href="{{ $linkDoc }}" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-11">#{{ $item->codigo_transacao }}</a>
                                @endif
                            </div>
                        </div>
                        @if($item->observacao)
                            <div class="fs-11 text-muted mt-2"><i class="ri-chat-1-line me-1"></i>{{ $item->observacao }}</div>
                        @endif
                    </div>
                    @empty
                    <div class="empty-state">
                        <i class="ri-history-line"></i>
                        <p>Nenhuma movimentação encontrada.</p>
                    </div>
                    @endforelse
                </div>

                <!-- ═══ Footer / Paginação ═══ -->
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
                    <div class="fs-12" style="color:#94a3b8;">Exibindo <strong>{{ $data->count() }}</strong> de <strong>{{ $data->total() }}</strong> registros</div>
                    <div>{!! $data->appends(request()->all())->links() !!}</div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- ═══ Modal: Detalhes da Movimentação ═══ --}}
<div class="modal fade" id="modal_detalhe_mov" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="ri-file-list-3-line text-primary me-1"></i> Detalhes da Movimentação</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="fs-11 text-muted text-uppercase fw-bold">Produto</div>
                    <div class="fw-bold fs-15 text-dark" id="det-produto">--</div>
                    <div class="fs-12 text-muted" id="det-variacao"></div>
                </div>
                <div class="p-3 rounded bg-light border mb-3 d-flex justify-content-around text-center">
                    <div>
                        <div class="fs-11 text-muted text-uppercase">Saldo Antes</div>
                        <div class="fw-bold fs-15" id="det-antes">--</div>
                    </div>
                    <div>
                        <div class="fs-11 text-muted text-uppercase">Movimento</div>
                        <div class="fw-bold fs-15 text-primary" id="det-mov">--</div>
                    </div>
                    <div>
                        <div class="fs-11 text-muted text-uppercase">Saldo Após</div>
                        <div class="fw-bold fs-15 text-dark" id="det-apos">--</div>
                    </div>
                </div>
                <div class="row g-2 fs-13">
                    <div class="col-6"><span class="text-muted">Tipo:</span> <strong id="det-tipo">--</strong></div>
                    <div class="col-6"><span class="text-muted">Origem:</span> <strong id="det-origem">--</strong></div>
                    <div class="col-6"><span class="text-muted">Documento:</span> <strong id="det-doc">--</strong></div>
                    <div class="col-6"><span class="text-muted">Est. Mínimo:</span> <strong id="det-minimo">--</strong></div>
                    <div class="col-6"><span class="text-muted">Custo Unit.:</span> <strong id="det-custo-unit">--</strong></div>
                    <div class="col-6"><span class="text-muted">Valor Mov.:</span> <strong id="det-custo-total">--</strong></div>
                    <div class="col-6"><span class="text-muted">Localização:</span> <strong id="det-local">--</strong></div>
                    <div class="col-6"><span class="text-muted">Usuário:</span> <strong id="det-usuario">--</strong></div>
                    <div class="col-12"><span class="text-muted">Data/Hora:</span> <strong id="det-data">--</strong></div>
                    <div class="col-12 mt-2">
                        <div class="text-muted fs-11 text-uppercase fw-bold">Observação / Motivo</div>
                        <div class="p-2 rounded bg-light border fs-12 mt-1" id="det-obs">--</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <a href="#" id="det-kardex-link" class="btn btn-outline-primary btn-sm">
                    <i class="ri-line-chart-line me-1"></i> Ver Kardex Completo
                </a>
                <div class="d-flex gap-2">
                    <a href="#" id="det-doc-link" class="btn btn-info btn-sm text-white d-none">
                        <i class="ri-external-link-line me-1"></i> Abrir Documento
                    </a>
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══ Modal: Estornar Movimentação (Lançamento Inverso) ═══ --}}
<div class="modal fade" id="modal_estornar_mov" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="post" id="form-estornar-mov" action="">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="ri-arrow-go-back-line me-1"></i> Estornar Movimentação</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 fs-12 mb-3">
                        <i class="ri-shield-check-line me-1"></i>
                        <strong>Auditoria segura:</strong> o registro original <strong>não será apagado</strong>. O sistema gerará uma nova movimentação inversa no Kardex.
                    </div>
                    <div class="mb-2 fs-13">
                        <span class="text-muted">Produto:</span> <strong id="est-produto">--</strong>
                    </div>
                    <div class="row g-2 mb-3 fs-12">
                        <div class="col-6">
                            <div class="p-2 rounded bg-light border">
                                <div class="text-muted">Movimentação Original</div>
                                <strong id="est-original">--</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded bg-light border border-danger">
                                <div class="text-danger">Lançamento Inverso</div>
                                <strong class="text-danger" id="est-inverso">--</strong>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="form-label fw-bold fs-12">Motivo do Estorno <span class="text-danger">*</span></label>
                        <textarea name="motivo" id="est-motivo" class="form-control" rows="3" minlength="5" maxlength="200" required placeholder="Descreva o motivo do estorno (mínimo 5 caracteres)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="ri-arrow-go-back-line me-1"></i> Confirmar Estorno
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ═══ Modal: Novo Ajuste / Movimentação Manual ═══ --}}
@include('estoque._modal_ajuste', ['redirect_to' => 'movimentacoes'])
@endsection

@section('js')
<script type="text/javascript">
    $(document).ready(function () {
        // Select2 de produtos dentro do modal de ajuste
        $('#estoque_ajuste_produto_id').select2({
            minimumInputLength: 2,
            language: 'pt-BR',
            placeholder: 'Digite para buscar o produto',
            width: '100%',
            dropdownParent: $('#modal_estoque_ajuste'),
            ajax: {
                cache: true,
                url: path_url + 'api/produtos',
                dataType: 'json',
                data: function (params) {
                    return {
                        pesquisa: params.term,
                        empresa_id: $('#empresa_id').val()
                    };
                },
                processResults: function (response) {
                    var results = [];
                    $.each(response, function (i, v) {
                        var o = {};
                        o.id = v.id;
                        o.text = v.nome + (v.codigo_barras ? ' (' + v.codigo_barras + ')' : '');
                        results.push(o);
                    });
                    return { results: results };
                }
            }
        });

        // Abrir modal de ajuste já pré-selecionando o produto da linha
        $(document).on('click', '.btn-ajustar-linha', function () {
            var id = $(this).data('id');
            var nome = $(this).data('nome');
            var $select = $('#estoque_ajuste_produto_id');
            var option = new Option(nome, id, true, true);
            $select.empty().append(option).trigger('change');
            $('#modal_estoque_ajuste').modal('show');
        });

        // Modal de detalhes da movimentação
        $(document).on('click', '.btn-detalhe-mov', function () {
            var $b = $(this);
            $('#det-produto').text($b.data('produto'));
            $('#det-variacao').text($b.data('variacao') ? 'Variação: ' + $b.data('variacao') : '');
            $('#det-antes').text($b.data('antes'));
            $('#det-mov').text($b.data('mov'));
            $('#det-apos').text($b.data('apos'));
            $('#det-tipo').text($b.data('tipo'));
            $('#det-origem').text($b.data('origem'));
            $('#det-doc').text($b.data('doc'));
            $('#det-minimo').text($b.data('minimo'));
            $('#det-custo-unit').text($b.data('custo-unit'));
            $('#det-custo-total').text($b.data('custo-total'));
            $('#det-local').text($b.data('local'));
            $('#det-usuario').text($b.data('usuario'));
            $('#det-data').text($b.data('data'));
            $('#det-obs').text($b.data('obs'));
            $('#det-kardex-link').attr('href', $b.data('kardex-url'));

            var docUrl = $b.data('doc-url');
            if (docUrl) {
                $('#det-doc-link').attr('href', docUrl).removeClass('d-none');
            } else {
                $('#det-doc-link').addClass('d-none');
            }

            $('#modal_detalhe_mov').modal('show');
        });

        // Modal de estorno com lançamento inverso
        $(document).on('click', '.btn-estornar-mov', function () {
            var $b = $(this);
            $('#form-estornar-mov').attr('action', $b.data('url'));
            $('#est-produto').text($b.data('produto'));
            $('#est-original').text($b.data('resumo'));
            $('#est-inverso').text($b.data('inverso'));
            $('#est-motivo').val('');
            $('#modal_estornar_mov').modal('show');
        });
    });
</script>
@endsection
