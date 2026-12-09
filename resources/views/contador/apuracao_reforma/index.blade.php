@extends('layouts.app', ['title' => 'Apuração Reforma Tributária (IBS / CBS / IS)'])

@section('content')
<div class="mt-1">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <div>
                            <h4 class="mb-1">Apuração Não Cumulativa — IBS / CBS / IS (LC 214/2025)</h4>
                            <p class="text-muted mb-0">
                                Empresa: <strong>{{ $empresa->nome }}</strong> ({{ $empresa->cpf_cnpj }}) |
                                Regime: <span class="badge bg-primary">{{ \App\Models\Empresa::regimesApuracao()[$empresa->getRegimeApuracao()] ?? $empresa->getRegimeApuracao() }}</span>
                                @if($temDireitoCredito)
                                    <span class="badge bg-success">Aproveita Crédito IBS/CBS nas Compras</span>
                                @else
                                    <span class="badge bg-secondary">Sem Aproveitamento de Crédito no Regime Atual</span>
                                @endif
                            </p>
                        </div>
                        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
                            <div>
                                <label class="form-label mb-1 small">Data Inicial</label>
                                <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
                            </div>
                            <div>
                                <label class="form-label mb-1 small">Data Final</label>
                                <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="ri-filter-3-line"></i> Filtrar
                            </button>
                        </form>
                    </div>

                    @if($startDate < '2027-01-01')
                        <div class="alert alert-info py-2">
                            <i class="ri-information-line"></i>
                            <strong>Atenção (Período 2026):</strong> Em 2026 as alíquotas de IBS (0,1%) e CBS (0,9%) são de fase teste e compensáveis com PIS/COFINS. A cobrança efetiva entra em vigor em <strong>01/01/2027</strong> (e <strong>04/01/2027</strong> para Simples/MEI na NT 2025.002).
                        </div>
                    @endif

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="card border border-primary mb-0 h-100">
                                <div class="card-body">
                                    <span class="text-muted small text-uppercase fw-bold">Saldo IBS (Estadual + Municipal)</span>
                                    <h3 class="mt-2 mb-2 {{ $saldoIbs >= 0 ? 'text-primary' : 'text-success' }}">
                                        R$ {{ number_format($saldoIbs, 2, ',', '.') }}
                                    </h3>
                                    <div class="small text-muted">
                                        Débitos: R$ {{ number_format($totalDebitoIbs, 2, ',', '.') }}<br>
                                        (-) Devoluções: R$ {{ number_format($estornoIbs, 2, ',', '.') }}<br>
                                        (-) Créditos: R$ {{ number_format($creditoAproveitavelIbs, 2, ',', '.') }}
                                        @if(!$temDireitoCredito && $creditoBrutoIbs > 0)
                                            <span class="text-warning">(R$ {{ number_format($creditoBrutoIbs, 2, ',', '.') }} em XMLs, não aproveitável)</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card border border-info mb-0 h-100">
                                <div class="card-body">
                                    <span class="text-muted small text-uppercase fw-bold">Saldo CBS (Federal)</span>
                                    <h3 class="mt-2 mb-2 {{ $saldoCbs >= 0 ? 'text-info' : 'text-success' }}">
                                        R$ {{ number_format($saldoCbs, 2, ',', '.') }}
                                    </h3>
                                    <div class="small text-muted">
                                        Débitos: R$ {{ number_format($totalDebitoCbs, 2, ',', '.') }}<br>
                                        (-) Devoluções: R$ {{ number_format($estornoCbs, 2, ',', '.') }}<br>
                                        (-) Créditos: R$ {{ number_format($creditoAproveitavelCbs, 2, ',', '.') }}
                                        @if(!$temDireitoCredito && $creditoBrutoCbs > 0)
                                            <span class="text-warning">(R$ {{ number_format($creditoBrutoCbs, 2, ',', '.') }} em XMLs, não aproveitável)</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card border border-warning mb-0 h-100">
                                <div class="card-body">
                                    <span class="text-muted small text-uppercase fw-bold">IS — Imposto Seletivo a Recolher</span>
                                    <h3 class="mt-2 mb-2 text-warning">
                                        R$ {{ number_format($saldoIs, 2, ',', '.') }}
                                    </h3>
                                    <div class="small text-muted">
                                        Débitos IS: R$ {{ number_format($totalDebitoIs, 2, ',', '.') }}<br>
                                        (-) Devoluções IS: R$ {{ number_format($estornoIs, 2, ',', '.') }}<br>
                                        <span class="text-muted">Tributo monofásico/seletivo (sem crédito)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-2">Detalhamento por Origem ({{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }})</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Origem</th>
                                    <th class="text-center">Documentos</th>
                                    <th class="text-end">Base IBS/CBS</th>
                                    <th class="text-end">IBS</th>
                                    <th class="text-end">CBS</th>
                                    <th class="text-end">IS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge bg-danger me-1">Débito</span> NF-e de Saída (Aprovadas)</td>
                                    <td class="text-center">{{ $debitosNfe->qtd_notas }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfe->vbc, 2, ',', '.') }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfe->valor_ibs, 2, ',', '.') }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfe->valor_cbs, 2, ',', '.') }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfe->valor_is, 2, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-danger me-1">Débito</span> NFC-e / PDV (Aprovadas)</td>
                                    <td class="text-center">{{ $debitosNfce->qtd_notas }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfce->vbc, 2, ',', '.') }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfce->valor_ibs, 2, ',', '.') }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfce->valor_cbs, 2, ',', '.') }}</td>
                                    <td class="text-end">R$ {{ number_format($debitosNfce->valor_is, 2, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-warning text-dark me-1">Estorno</span> Devoluções (finNFe = 4)</td>
                                    <td class="text-center">{{ $devolucoes->qtd_notas }}</td>
                                    <td class="text-end">-</td>
                                    <td class="text-end text-success">- R$ {{ number_format($estornoIbs, 2, ',', '.') }}</td>
                                    <td class="text-end text-success">- R$ {{ number_format($estornoCbs, 2, ',', '.') }}</td>
                                    <td class="text-end text-success">- R$ {{ number_format($estornoIs, 2, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-success me-1">Crédito</span> Compras / Entradas (XMLs com crédito)</td>
                                    <td class="text-center">{{ $creditosCompras->qtd_notas }}</td>
                                    <td class="text-end">R$ {{ number_format($creditosCompras->vbc, 2, ',', '.') }}</td>
                                    <td class="text-end text-success">- R$ {{ number_format($creditoAproveitavelIbs, 2, ',', '.') }}</td>
                                    <td class="text-end text-success">- R$ {{ number_format($creditoAproveitavelCbs, 2, ',', '.') }}</td>
                                    <td class="text-end">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h5 class="mb-2">Comparativo 2026 (Teste) vs 2027/2028 (Efetivo)</h5>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Ano</th>
                                            <th>Fase</th>
                                            <th class="text-center">Docs</th>
                                            <th class="text-end">IBS</th>
                                            <th class="text-end">CBS</th>
                                            <th class="text-end">IS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($resumoAnual as $r)
                                            <tr>
                                                <td><strong>{{ $r['ano'] }}</strong></td>
                                                <td class="small">{{ $r['fase'] }}</td>
                                                <td class="text-center">{{ $r['docs'] }}</td>
                                                <td class="text-end">R$ {{ number_format($r['ibs'], 2, ',', '.') }}</td>
                                                <td class="text-end">R$ {{ number_format($r['cbs'], 2, ',', '.') }}</td>
                                                <td class="text-end">R$ {{ number_format($r['is'], 2, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <h5 class="mb-2">Auditoria Cadastral 2027 (Produtos da Empresa)</h5>
                            <div class="row g-2 mb-2">
                                <div class="col-4">
                                    <div class="p-2 border rounded text-center">
                                        <div class="small text-muted">Total Produtos</div>
                                        <strong>{{ $auditoria['total_produtos'] }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 border rounded text-center">
                                        <div class="small text-muted">Sem NCM Válido</div>
                                        <strong class="{{ $auditoria['sem_ncm'] > 0 ? 'text-danger' : 'text-success' }}">{{ $auditoria['sem_ncm'] }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 border rounded text-center">
                                        <div class="small text-muted">Sem CST/cClassTrib</div>
                                        <strong class="{{ max($auditoria['sem_cst_ibscbs'], $auditoria['sem_c_class_trib']) > 0 ? 'text-danger' : 'text-success' }}">
                                            {{ max($auditoria['sem_cst_ibscbs'], $auditoria['sem_c_class_trib']) }}
                                        </strong>
                                    </div>
                                </div>
                            </div>
                            <div class="progress mb-2" style="height: 20px;">
                                <div class="progress-bar {{ $auditoria['prontos_pct'] >= 100 ? 'bg-success' : 'bg-warning text-dark' }}" role="progressbar" style="width: {{ $auditoria['prontos_pct'] }}%">
                                    {{ $auditoria['prontos_pct'] }}% prontos para 2027 ({{ $auditoria['com_is'] }} com IS)
                                </div>
                            </div>
                            @if($produtosPendentes->count() > 0)
                                <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Produto (Pendências)</th>
                                                <th>NCM</th>
                                                <th>CST IBS/CBS</th>
                                                <th>cClassTrib</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($produtosPendentes as $p)
                                                <tr>
                                                    <td class="small">{{ $p->nome }}</td>
                                                    <td class="small {{ empty($p->ncm) ? 'text-danger fw-bold' : '' }}">{{ $p->ncm ?: 'Faltando' }}</td>
                                                    <td class="small {{ empty($p->cst_ibscbs) ? 'text-danger fw-bold' : '' }}">{{ $p->cst_ibscbs ?: 'Faltando' }}</td>
                                                    <td class="small {{ empty($p->c_class_trib) ? 'text-danger fw-bold' : '' }}">{{ $p->c_class_trib ?: 'Faltando' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="alert alert-success py-2 mb-0">
                                    <i class="ri-checkbox-circle-line"></i> Todos os produtos desta empresa possuem NCM, CST IBS/CBS e cClassTrib preenchidos!
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

