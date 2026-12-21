@extends('layouts.app', ['title' => 'Lista de Pré-vendas'])

@section('css')
<style>
/* ─── Cards de Estatística (KPIs) ─── */
.stat-card {
    border-radius: 14px;
    padding: 18px 20px;
    color: #fff;
    position: relative;
    overflow: hidden;
    min-height: 105px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    transition: transform .2s ease, box-shadow .2s ease;
}
.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.stat-card .stat-icon {
    position: absolute;
    right: 14px;
    bottom: 8px;
    font-size: 52px;
    opacity: .18;
    line-height: 1;
    pointer-events: none;
}
.stat-card .stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .6px;
    opacity: .88;
}
.stat-card .stat-value {
    font-size: 24px;
    font-weight: 800;
    line-height: 1.1;
}
.stat-indigo { background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); }
.stat-green  { background: linear-gradient(135deg, #059669 0%, #047857 100%); }
.stat-amber  { background: linear-gradient(135deg, #d97706 0%, #b45309 100%); }
.stat-purple { background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%); }

/* ─── Filtro de Pesquisa Premium ─── */
.modulo-glass-filter-premium {
    background: #ffffff;
    border: 1px solid #eef0f6 !important;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.02);
    padding: 20px !important;
    margin-bottom: 24px;
}
.filtro-premium-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #f1f3f9;
    padding-bottom: 12px;
    margin-bottom: 16px;
}
.filtro-premium-title {
    font-size: 13px;
    font-weight: 700;
    color: #3f3e6a;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0;
}
.filtro-premium-title i {
    color: #4f46e5;
    margin-right: 6px;
}
.modulo-glass-filter-premium label {
    font-size: 11px !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #64748b !important;
    margin-bottom: 6px !important;
    display: flex;
    align-items: center;
    gap: 5px;
}
.modulo-glass-filter-premium .form-control,
.modulo-glass-filter-premium .form-select {
    height: 40px !important;
    border-radius: 9px !important;
    border: 1px solid #e2e8f0 !important;
    font-size: 13px !important;
    padding: 6px 12px !important;
    color: #334155 !important;
    background-color: #fcfdfe !important;
    transition: all 0.2s ease;
}
.modulo-glass-filter-premium .form-control:focus,
.modulo-glass-filter-premium .form-select:focus {
    border-color: #4f46e5 !important;
    background-color: #fff !important;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
}
.modulo-glass-filter-premium .btn-pesquisar {
    background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important;
    border: none !important;
    color: #fff !important;
    font-weight: 600 !important;
    height: 40px;
    border-radius: 9px !important;
    font-size: 13px !important;
    transition: all 0.2s ease !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.modulo-glass-filter-premium .btn-pesquisar:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25) !important;
}
.modulo-glass-filter-premium .btn-limpar {
    background: #f1f5f9 !important;
    border: 1px solid #e2e8f0 !important;
    color: #64748b !important;
    font-weight: 600 !important;
    height: 40px;
    border-radius: 9px !important;
    font-size: 13px !important;
    transition: all 0.2s ease !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.modulo-glass-filter-premium .btn-limpar:hover {
    background: #e2e8f0 !important;
    color: #334155 !important;
}

/* ─── Tabela ─── */
.tb-wrap { border-radius: 14px; border: 1px solid #eef0f5; overflow: hidden; background: #fff; }
.tb-wrap table { margin-bottom: 0; }
.tb-wrap thead th { background: #f8f9fc; color: #5a5a7a; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: .4px; padding: 13px 16px; border-bottom: 1px solid #e8eaf6; white-space: nowrap; }
.tb-wrap tbody td { padding: 13px 16px; vertical-align: middle; border-bottom: 1px solid #f0f2f8; font-size: 13.5px; color: #374151; }
.tb-wrap tbody tr:hover { background: #f5f6fe; }
.tb-wrap tbody tr:last-child td { border-bottom: none; }
.tb-wrap tbody tr.clickable { cursor: pointer; }

/* ─── Avatar do Cliente ─── */
.user-avatar {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #f0f4ff;
    color: #4f46e5;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

/* ─── Dropdown de Ações Moderno ─── */
.btn-action-trigger {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    transition: all 0.2s ease;
    padding: 0;
}
.btn-action-trigger:hover, 
.btn-action-trigger:focus,
.dropdown-action-menu.show .btn-action-trigger {
    background: #4f46e5;
    color: #ffffff;
    border-color: #4f46e5;
    box-shadow: 0 2px 8px rgba(79, 70, 229, 0.3);
}

.action-dropdown-card {
    min-width: 240px;
    border-radius: 14px !important;
    border: 1px solid rgba(0,0,0,0.06) !important;
    padding: 8px !important;
    background: #ffffff;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12), 0 4px 12px rgba(15, 23, 42, 0.06) !important;
    z-index: 1060;
}

.action-menu-item {
    display: flex !important;
    align-items: center;
    gap: 12px;
    padding: 8px 10px !important;
    border-radius: 10px;
    text-decoration: none;
    transition: all 0.18s ease;
    background: transparent;
    cursor: pointer;
}
.action-menu-item:hover {
    background-color: #f8fafc !important;
    transform: translateX(2px);
}
.action-menu-item:active {
    background-color: #f1f5f9 !important;
}

.action-item-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
    transition: all 0.18s ease;
}

.action-item-icon.icon-primary { background: #eff6ff; color: #2563eb; }
.action-item-icon.icon-info    { background: #f0f9ff; color: #0284c7; }
.action-item-icon.icon-purple  { background: #faf5ff; color: #7c3aed; }
.action-item-icon.icon-teal    { background: #f0fdfa; color: #0d9488; }
.action-item-icon.icon-success { background: #f0fdf4; color: #16a34a; }
.action-item-icon.icon-warning { background: #fffbeb; color: #d97706; }
.action-item-icon.icon-danger  { background: #fef2f2; color: #dc2626; }

.action-menu-item:hover .action-item-icon {
    transform: scale(1.08);
}

.action-item-content {
    display: flex;
    flex-direction: column;
    text-align: left;
    line-height: 1.2;
}
.action-item-title {
    font-size: 12.5px;
    font-weight: 700;
    color: #1e293b;
    letter-spacing: -0.1px;
}
.action-item-desc {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
    font-weight: 400;
}

.action-menu-item:hover .action-item-title {
    color: #0f172a;
}

.action-menu-item.text-danger:hover {
    background-color: #fef2f2 !important;
}
.action-menu-item.text-danger:hover .action-item-title {
    color: #b91c1c !important;
}

/* ─── Botão Finalizar em Destaque ─── */
.btn-finalizar-destaque {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    font-size: 11.5px !important;
    padding: 5px 11px !important;
    border-radius: 8px !important;
    border: none !important;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 32px;
    box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3) !important;
    transition: all 0.2s ease !important;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    white-space: nowrap;
}
.btn-finalizar-destaque:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(16, 185, 129, 0.45) !important;
    background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
    color: #ffffff !important;
}
.btn-finalizar-destaque:active {
    transform: translateY(0);
}

/* ─── Status Badges ─── */
.modulo-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.2px;
}
.modulo-badge-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.modulo-badge-warning { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }

/* ─── Empty State ─── */
.modulo-empty { padding: 48px 20px; text-align: center; }
.modulo-empty i { font-size: 44px; color: #cbd5e1; margin-bottom: 10px; display: block; }
.modulo-empty p { color: #94a3b8; font-size: 14px; margin: 0; }

/* ─── Barra Ao Vivo (Auto-Refresh Inteligente) ─── */
.pv-live-bar { display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1px solid #dcdce9; border-radius: 10px; padding: 4px 10px; color: #334155; font-size: 12px; box-shadow: 0 1px 3px rgba(15,23,42,.06); }
.pv-live-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; display: inline-block; box-shadow: 0 0 0 0 rgba(34,197,94,.7); animation: pvPulse 1.8s infinite; flex-shrink: 0; }
.pv-live-dot.paused { background: #94a3b8; animation: none; box-shadow: none; }
.pv-live-dot.error { background: #f59e0b; animation: none; }
@keyframes pvPulse { 0% { box-shadow: 0 0 0 0 rgba(34,197,94,.7); } 70% { box-shadow: 0 0 0 7px rgba(34,197,94,0); } 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); } }
.pv-live-btn { background: #f1f5f9; border: 1px solid #e2e8f0; color: #334155; width: 28px; height: 28px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: all .15s; padding: 0; font-size: 14px; }
.pv-live-btn:hover { background: #4f46e5; border-color: #4f46e5; color: #ffffff; }
.pv-live-select { background: #f8fafc; color: #1e293b; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 11.5px; font-weight: 600; padding: 2px 6px; height: 28px; cursor: pointer; }
.pv-live-select option { color: #0f172a; background: #fff; }
#pv-live-time { color: #64748b; }
.pv-spin { animation: pvSpin .7s linear infinite; }
@keyframes pvSpin { to { transform: rotate(360deg); } }
tr.row-novo-pedido { animation: pvNewRow 4.5s ease-out; }
@keyframes pvNewRow { 0% { background-color: #bbf7d0; } 35% { background-color: #dcfce7; } 100% { background-color: transparent; } }
</style>
@endsection

@section('content')
<div class="mt-3 text-dark">
    <div class="row">
        <div class="card border-0 shadow-sm text-dark modulo-form-card">

            <!-- ═══ CABEÇALHO ═══ -->
            <div class="card-header modulo-header-gradient py-3 px-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1 modulo-title d-flex align-items-center gap-2">
                            <i class="ri-shopping-cart-2-line"></i>
                            Pré-vendas
                        </h4>
                        <p class="text-muted mb-0 modulo-subtitle fs-13">
                            Visualize, filtre e gerencie pré-vendas antes de finalizá-las como NFe ou NFCe.
                        </p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @php
                            $temFiltroAtivo = request()->filled('cliente_id')
                                || request()->filled('codigo')
                                || request()->filled('start_date')
                                || request()->filled('end_date')
                                || (request()->has('status') && request('status') !== '' && request('status') !== null)
                                || request()->filled('local_id');
                        @endphp
                        <button type="button" class="dash-btn dash-btn-light" data-bs-toggle="collapse" data-bs-target="#collapseFiltroPreVenda" aria-expanded="{{ $temFiltroAtivo ? 'true' : 'false' }}" aria-controls="collapseFiltroPreVenda">
                            <i class="ri-filter-3-line"></i>
                            <span>Filtros</span>
                            @if($temFiltroAtivo)
                                <span class="badge bg-primary rounded-pill ms-1">Ativo</span>
                            @endif
                        </button>
                        <div class="pv-live-bar" id="pv-live-bar" title="Atualização automática de novas pré-vendas">
                            <span class="pv-live-dot" id="pv-live-dot"></span>
                            <span class="fw-semibold" id="pv-live-status">Ao vivo</span>
                            <span class="opacity-75 d-none d-sm-inline" id="pv-live-time" style="font-size:11px;"></span>
                            <select id="pv-live-interval" class="pv-live-select" title="Intervalo de verificação">
                                <option value="5000" selected>5s</option>
                                <option value="10000">10s</option>
                                <option value="30000">30s</option>
                            </select>
                            <button type="button" class="pv-live-btn" id="pv-btn-sound" title="Som de alerta ligado">
                                <i class="ri-volume-up-line" id="pv-icon-sound"></i>
                            </button>
                            <button type="button" class="pv-live-btn" id="pv-btn-toggle" title="Pausar atualização automática">
                                <i class="ri-pause-line" id="pv-icon-toggle"></i>
                            </button>
                            <button type="button" class="pv-live-btn" id="pv-btn-refresh" title="Atualizar agora">
                                <i class="ri-refresh-line" id="pv-icon-refresh"></i>
                            </button>
                        </div>
                        @can('pre_venda_create')
                        <a href="{{ route('pre-venda.create') }}" class="dash-btn dash-btn-primary">
                            <i class="ri-add-circle-line"></i> Nova Pré-venda
                        </a>
                        @endcan
                    </div>
                </div>
            </div>

            <div class="card-body p-4">

                <!-- ═══ CARDS DE ESTATÍSTICA (KPIS) ═══ -->
                @if(isset($stats))
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-6">
                        <div class="stat-card stat-indigo">
                            <div>
                                <div class="stat-label">Total de Pré-vendas</div>
                                <div class="stat-value mt-1" id="kpi-total-pedidos">{{ $stats['total_pedidos'] }}</div>
                            </div>
                            <i class="ri-file-list-3-line stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card stat-green">
                            <div>
                                <div class="stat-label">Recebidas (Finalizadas)</div>
                                <div class="stat-value mt-1" id="kpi-total-recebidas">{{ $stats['total_recebidas'] }}</div>
                            </div>
                            <i class="ri-checkbox-circle-line stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card stat-amber">
                            <div>
                                <div class="stat-label">Pendentes</div>
                                <div class="stat-value mt-1" id="kpi-total-pendentes">{{ $stats['total_pendentes'] }}</div>
                            </div>
                            <i class="ri-time-line stat-icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-card stat-purple">
                            <div>
                                <div class="stat-label">Faturamento Total</div>
                                <div class="stat-value mt-1" id="kpi-total-faturamento">R$ {{ __moeda($stats['total_faturamento']) }}</div>
                            </div>
                            <i class="ri-money-dollar-circle-line stat-icon"></i>
                        </div>
                    </div>
                </div>
                @endif

                <!-- ═══ FILTROS DE BUSCA PREMIUM (COLAPSÁVEL) ═══ -->
                <div class="collapse {{ $temFiltroAtivo ? 'show' : '' }}" id="collapseFiltroPreVenda">
                <div class="modulo-glass-filter-premium">
                    <div class="filtro-premium-header">
                        <h5 class="filtro-premium-title">
                            <i class="ri-search-line"></i> Filtrar Pré-vendas
                        </h5>
                    </div>

                    {!!Form::open()->fill(request()->all())->get()!!}
                    <div class="row g-3">
                        <div class="col-md-3 col-12">
                            <label class="form-label"><i class="ri-user-line"></i> Cliente</label>
                            {!!Form::select('cliente_id', '')->attrs(['class' => 'select2 form-select'])!!}
                        </div>
                        <div class="col-md-2 col-6">
                            <label class="form-label"><i class="ri-hashtag"></i> Código</label>
                            {!!Form::text('codigo', '')->attrs(['class' => 'form-control', 'placeholder' => 'Nº do código'])!!}
                        </div>
                        <div class="col-md-2 col-6">
                            <label class="form-label"><i class="ri-calendar-line"></i> Data Inicial</label>
                            {!!Form::date('start_date', '')->attrs(['class' => 'form-control'])!!}
                        </div>
                        <div class="col-md-2 col-6">
                            <label class="form-label"><i class="ri-calendar-line"></i> Data Final</label>
                            {!!Form::date('end_date', '')->attrs(['class' => 'form-control'])!!}
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label"><i class="ri-checkbox-circle-line"></i> Status</label>
                            {!!Form::select('status', '', [
                                '' => 'Todas as Pré-vendas',
                                '1' => 'Pendentes',
                                '0' => 'Recebidas'
                            ])->attrs(['class' => 'form-select'])!!}
                        </div>
                        @if(__countLocalAtivo() > 1)
                            <div class="col-md-3 col-12">
                                <label class="form-label"><i class="ri-store-2-line"></i> Local</label>
                                {!!Form::select('local_id', '', ['' => 'Todos os Locais'] + __getLocaisAtivoUsuario()->pluck('descricao', 'id')->all())
                                ->attrs(['class' => 'select2 form-select'])!!}
                            </div>
                        @endif
                        <div class="col-md-3 col-12 ms-auto d-flex align-items-end">
                            <div class="d-flex gap-2 w-100">
                                <button class="btn btn-pesquisar flex-grow-1" type="submit">
                                    <i class="ri-search-line"></i> Buscar
                                </button>
                                <a class="btn btn-limpar px-3" href="{{ route('pre-venda.index') }}" title="Limpar Filtros">
                                    <i class="ri-eraser-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    {!!Form::close()!!}
                </div>
                </div>

                <!-- ═══ TABELA DE PRÉ-VENDAS ═══ -->
                <div class="tb-wrap mb-4">
                    <div class="table-responsive" style="min-height: 280px;">
                        <table class="table table-centered table-hover align-middle mb-0 text-dark">
                            <thead>
                                <tr>
                                    {{-- 1ª Coluna: Ações antes de Cliente --}}
                                    <th class="text-center" style="width: 130px;">Ações</th>
                                    <th>Cliente</th>
                                    @if(__countLocalAtivo() > 1)
                                        <th style="width: 110px;">Local</th>
                                    @endif
                                    <th>Data Cadastro</th>
                                    <th>Valor Total</th>
                                    <th class="text-center" style="width: 120px;">Status</th>
                                </tr>
                            </thead>
                            <tbody id="pre-venda-tbody">
                                @include('pre_venda.partials._rows')
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ═══ PAGINAÇÃO ═══ -->
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-4">
                    <div>
                        <h5 class="m-0 text-dark fs-14">Total em Pré-vendas: <strong class="text-success fs-16" id="total-pagina-valor">R$ {{ __moeda($data->sum('valor_total')) }}</strong></h5>
                    </div>
                    <div>
                        {!! $data->appends(request()->all())->links() !!}
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@include('modals._finalizar_pre_venda', ['not_submit' => true])
@endsection

@section('js')
<script src="/js/pre_venda.js?v={{ filemtime(public_path('js/pre_venda.js')) }}"></script>
<script>
(function () {
    const POLL_URL = @json(route('pre-venda.poll'));
    let currentHash = @json($pollHash ?? '');
    let currentMaxId = {{ (int) ($pollMaxId ?? 0) }};
    let timerId = null;
    let isFetching = false;

    let paused = localStorage.getItem('pv_live_paused') === '1';
    let soundOn = localStorage.getItem('pv_live_sound') !== '0';
    let intervalMs = parseInt(localStorage.getItem('pv_live_interval') || '5000', 10);
    if (![5000, 10000, 30000].includes(intervalMs)) intervalMs = 5000;

    const $dot = $('#pv-live-dot');
    const $status = $('#pv-live-status');
    const $time = $('#pv-live-time');
    const $select = $('#pv-live-interval');
    const $iconSound = $('#pv-icon-sound');
    const $iconToggle = $('#pv-icon-toggle');
    const $iconRefresh = $('#pv-icon-refresh');

    $select.val(String(intervalMs));

    function playNewOrderBeep() {
        if (!soundOn) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            [880, 1174.66].forEach((freq, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, ctx.currentTime + idx * 0.12);
                gain.gain.setValueAtTime(0.08, ctx.currentTime + idx * 0.12);
                gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + idx * 0.12 + 0.18);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + idx * 0.12);
                osc.stop(ctx.currentTime + idx * 0.12 + 0.2);
            });
        } catch (e) {}
    }

    function syncControlsUi() {
        $dot.removeClass('paused error');
        if (paused) {
            $dot.addClass('paused');
            $status.text('Pausado');
            $iconToggle.removeClass('ri-pause-line').addClass('ri-play-line');
            $('#pv-btn-toggle').attr('title', 'Retomar atualização automática');
        } else {
            $status.text('Ao vivo');
            $iconToggle.removeClass('ri-play-line').addClass('ri-pause-line');
            $('#pv-btn-toggle').attr('title', 'Pausar atualização automática');
        }
        if (soundOn) {
            $iconSound.removeClass('ri-volume-mute-line').addClass('ri-volume-up-line');
            $('#pv-btn-sound').attr('title', 'Som de alerta ligado (clique para silenciar)');
        } else {
            $iconSound.removeClass('ri-volume-up-line').addClass('ri-volume-mute-line');
            $('#pv-btn-sound').attr('title', 'Som silenciado (clique para ativar)');
        }
    }

    function devePausarTemporariamente() {
        if (document.hidden) return true;
        if ($('.modal.show').length > 0) return true;
        if ($('.dropdown-menu.show').length > 0) return true;
        return false;
    }

    function executarPoll(force) {
        if (isFetching) return;
        if (!force && (paused || devePausarTemporariamente())) return;

        isFetching = true;
        if (force) $iconRefresh.addClass('pv-spin');

        const params = new URLSearchParams(window.location.search);
        params.set('hash', currentHash);
        if (force) params.set('force', '1');

        // Usa fetch() nativo para rodar 100% silencioso (sem disparar o spinner global do jQuery ajaxStart)
        fetch(POLL_URL + '?' + params.toString(), {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(function (resp) {
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            return resp.json();
        })
        .then(function (res) {
            $dot.removeClass('error');
            if (!paused) $status.text('Ao vivo');
            if (res && res.checked_at) {
                $time.text(res.checked_at);
            }
            if (res && res.changed) {
                const prevMaxId = currentMaxId;
                currentHash = res.hash || currentHash;
                currentMaxId = parseInt(res.max_id || 0, 10);

                if (res.stats) {
                    $('#kpi-total-pedidos').text(res.stats.total_pedidos);
                    $('#kpi-total-recebidas').text(res.stats.total_recebidas);
                    $('#kpi-total-pendentes').text(res.stats.total_pendentes);
                    $('#kpi-total-faturamento').text(res.stats.total_faturamento_fmt);
                }
                if (res.total_pagina_fmt) {
                    $('#total-pagina-valor').text(res.total_pagina_fmt);
                }
                if (typeof res.html === 'string') {
                    $('#pre-venda-tbody').html(res.html);
                }

                if (!force && prevMaxId > 0 && currentMaxId > prevMaxId) {
                    let novosCount = 0;
                    $('#pre-venda-tbody tr[data-prevenda-id]').each(function () {
                        const id = parseInt($(this).attr('data-prevenda-id'), 10);
                        if (id > prevMaxId) {
                            $(this).addClass('row-novo-pedido');
                            novosCount++;
                        }
                    });
                    playNewOrderBeep();
                    if (typeof toastr !== 'undefined') {
                        toastr.info(
                            novosCount > 1
                                ? novosCount + ' novas pré-vendas recebidas no caixa!'
                                : 'Nova pré-venda recebida no caixa!',
                            'Pré-venda em Tempo Real'
                        );
                    }
                }
            }
        })
        .catch(function () {
            if (!paused) {
                $dot.addClass('error');
                $status.text('Reconectando...');
            }
        })
        .finally(function () {
            isFetching = false;
            $iconRefresh.removeClass('pv-spin');
        });
    }

    function reiniciarTimer() {
        if (timerId) clearInterval(timerId);
        if (!paused) {
            timerId = setInterval(() => executarPoll(false), intervalMs);
        }
    }

    $('#pv-btn-toggle').on('click', function () {
        paused = !paused;
        localStorage.setItem('pv_live_paused', paused ? '1' : '0');
        syncControlsUi();
        reiniciarTimer();
        if (!paused) executarPoll(false);
    });

    $('#pv-btn-sound').on('click', function () {
        soundOn = !soundOn;
        localStorage.setItem('pv_live_sound', soundOn ? '1' : '0');
        syncControlsUi();
        if (soundOn) playNewOrderBeep();
    });

    $('#pv-btn-refresh').on('click', function () {
        executarPoll(true);
    });

    $select.on('change', function () {
        intervalMs = parseInt($(this).val(), 10) || 5000;
        localStorage.setItem('pv_live_interval', String(intervalMs));
        reiniciarTimer();
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && !paused) {
            executarPoll(false);
        }
    });

    // Ao fechar o modal de finalização, checa imediatamente se houve mudança
    $(document).on('hidden.bs.modal', '#finalizar_pre_venda', function () {
        if (!paused) setTimeout(() => executarPoll(false), 400);
    });

    syncControlsUi();
    reiniciarTimer();
})();
</script>
@endsection
