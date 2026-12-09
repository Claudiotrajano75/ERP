@extends('layouts.app', ['title' => 'Reforma Tributária — Vigências 2026/2027'])

@section('content')
<div class="mt-3">
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm modulo-form-card">
                <div class="card-header modulo-header-gradient py-3 px-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <h4 class="mb-1 modulo-title d-flex align-items-center gap-2">
                                <i class="ri-scales-3-line"></i>
                                Reforma Tributária — Vigências & Alíquotas (LC 214/2025)
                            </h4>
                            <p class="text-muted mb-0 modulo-subtitle fs-13">
                                Conferência e gestão das alíquotas globais de IBS/CBS e regras de transição por data de emissão (2026 vs 2027+).
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('contador-reforma-vigencias.create') }}" class="dash-btn dash-btn-primary">
                                <i class="ri-add-circle-line me-1"></i> Nova Vigência
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="alert alert-warning border-0 d-flex align-items-start gap-2 mb-4" style="border-radius: 10px;">
                        <i class="ri-alert-line fs-20 mt-1"></i>
                        <div>
                            <strong>Atenção (Configuração Global do ERP SaaS):</strong>
                            As alíquotas e datas de vigência desta tela seguem a legislação federal (LC 214/2025 e NT 2025.002) e <strong>aplicam-se a todas as empresas do sistema</strong> conforme a data de emissão do documento fiscal.
                            A classificação específica de cada produto (NCM, CST IBS/CBS, <code>cClassTrib</code>, redução de alíquota e Imposto Seletivo) continua isolada por empresa em <em>Padrão de Tributação</em> e <em>Produtos</em>.
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Ano</th>
                                    <th>Descrição</th>
                                    <th>Período de Vigência</th>
                                    <th class="text-end">IBS UF (%)</th>
                                    <th class="text-end">IBS Mun (%)</th>
                                    <th class="text-end">CBS (%)</th>
                                    <th>Regras de Transição</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($vigencias as $v)
                                <tr>
                                    <td><span class="badge bg-primary fs-12 px-2 py-1">{{ $v->ano }}</span></td>
                                    <td class="fw-semibold">{{ $v->descricao }}</td>
                                    <td>
                                        {{ \Carbon\Carbon::parse($v->data_inicio)->format('d/m/Y') }}
                                        até
                                        {{ $v->data_fim ? \Carbon\Carbon::parse($v->data_fim)->format('d/m/Y') : 'Indeterminado' }}
                                    </td>
                                    <td class="text-end fw-bold">{{ number_format($v->aliquota_ibs_uf, 4, ',', '.') }}%</td>
                                    <td class="text-end">{{ number_format($v->aliquota_ibs_mun, 4, ',', '.') }}%</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($v->aliquota_cbs, 4, ',', '.') }}%</td>
                                    <td>
                                        <div class="d-flex flex-column gap-1 fs-12">
                                            <span>
                                                @if($v->extinguir_pis_cofins)
                                                    <span class="badge bg-danger-subtle text-danger">PIS/COFINS Extintos</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary">PIS/COFINS Ativos</span>
                                                @endif
                                            </span>
                                            <span>
                                                @if($v->zerar_ipi_exceto_zfm)
                                                    <span class="badge bg-warning-subtle text-warning">IPI Zerado (salvo ZFM)</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary">IPI Normal</span>
                                                @endif
                                            </span>
                                            <span>
                                                @if($v->exigir_crt_simples_mei)
                                                    <span class="badge bg-info-subtle text-info">
                                                        Simples/MEI (CRT 1/4) a partir de {{ $v->data_inicio_crt_simples_mei ? \Carbon\Carbon::parse($v->data_inicio_crt_simples_mei)->format('d/m/Y') : '04/01/2027' }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-light text-muted border">Simples/MEI dispensados</span>
                                                @endif
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @if($v->ativo)
                                            <span class="badge bg-success">Ativa</span>
                                        @else
                                            <span class="badge bg-secondary">Inativa</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('contador-reforma-vigencias.edit', $v->id) }}" class="btn btn-sm btn-primary" title="Editar Vigência">
                                            <i class="ri-pencil-line"></i> Editar
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        Nenhuma vigência cadastrada.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

