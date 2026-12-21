@forelse($data as $item)
    <tr data-prevenda-id="{{ $item->id }}" @can('nfce_create') class="clickable" ondblclick="finalizar('{{$item->id}}')" @endcan>
        {{-- 1ª Coluna: AÇÕES (Dropdown de Ações + Botão Finalizar ao lado direito) --}}
        <td class="text-center" style="white-space: nowrap;">
            <div class="d-inline-flex align-items-center justify-content-center gap-1">
                <form action="{{ route('pre-venda.destroy', $item->id) }}" method="post" id="form-{{$item->id}}" class="m-0 d-inline">
                    @method('delete')
                    @csrf
                    <div class="dropdown dropdown-action-menu d-inline-block">
                        <button type="button" class="btn btn-action-trigger" data-bs-toggle="dropdown" aria-expanded="false" title="Opções">
                            <i class="ri-more-2-fill"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-start action-dropdown-card shadow-lg">

                        {{-- Imprimir Não Fiscal (Térmica IP) --}}
                        <li>
                            <a class="dropdown-item action-menu-item" href="javascript:void(0)" onclick="PrintThermal.imprimir('prevenda', {{$item->id}}, '{{ route('pre-venda.imprimir', [$item->codigo]) }}')">
                                <div class="action-item-icon icon-primary">
                                    <i class="ri-printer-line"></i>
                                </div>
                                <div class="action-item-content">
                                    <span class="action-item-title">Imprimir Não Fiscal</span>
                                    <span class="action-item-desc">Enviar direto p/ impressora IP</span>
                                </div>
                            </a>
                        </li>

                        {{-- Cupom Não Fiscal (PDF) --}}
                        <li>
                            <a class="dropdown-item action-menu-item" target="_blank" href="{{ route('pre-venda.imprimir', [$item->codigo]) }}">
                                <div class="action-item-icon icon-info">
                                    <i class="ri-file-text-line"></i>
                                </div>
                                <div class="action-item-content">
                                    <span class="action-item-title">Cupom Não Fiscal (PDF)</span>
                                    <span class="action-item-desc">Abrir PDF no navegador</span>
                                </div>
                            </a>
                        </li>

                        <li><hr class="dropdown-divider my-1"></li>

                        {{-- Finalizar Pré-venda --}}
                        @if($item->status == 1)
                            @can('nfce_create')
                            <li>
                                <a class="dropdown-item action-menu-item" href="javascript:void(0)" onclick="finalizar('{{$item->id}}')">
                                    <div class="action-item-icon icon-success">
                                        <i class="ri-checkbox-circle-fill"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title text-success">Finalizar Pré-venda</span>
                                        <span class="action-item-desc">Faturar como NFe ou NFCe</span>
                                    </div>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            @endcan
                        @endif

                        {{-- Histórico de Auditoria --}}
                        @can('pre_venda_view')
                        <li>
                            <a class="dropdown-item action-menu-item" href="{{ route('pre-venda.auditoria', $item->id) }}">
                                <div class="action-item-icon icon-info">
                                    <i class="ri-history-line"></i>
                                </div>
                                <div class="action-item-content">
                                    <span class="action-item-title">Histórico / Auditoria</span>
                                    <span class="action-item-desc">Registro de alterações</span>
                                </div>
                            </a>
                        </li>
                        @endcan

                        {{-- Editar Pré-venda --}}
                        @if($item->status == 1)
                            @can('pre_venda_edit')
                            <li>
                                <a class="dropdown-item action-menu-item" href="{{ route('pre-venda.edit', $item->id) }}">
                                    <div class="action-item-icon icon-warning">
                                        <i class="ri-pencil-line"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title">Editar Pré-venda</span>
                                        <span class="action-item-desc">Modificar itens e valores</span>
                                    </div>
                                </a>
                            </li>
                            @endcan
                        @endif

                        {{-- Visualizar / Imprimir Venda Finalizada (NFe) --}}
                        @if($item->status == 0 && $item->venda_id != null && $item->tipo_finalizado == 'nfe')
                            <li>
                                <a class="dropdown-item action-menu-item" href="{{ route('nfe.show', $item->venda_id) }}">
                                    <div class="action-item-icon icon-primary">
                                        <i class="ri-eye-line"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title">Ver NF-e</span>
                                        <span class="action-item-desc">Visualizar venda gerada</span>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item action-menu-item" target="_blank" href="{{ route('nfe.imprimir', [$item->venda_id]) }}">
                                    <div class="action-item-icon icon-purple">
                                        <i class="ri-printer-line"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title">Imprimir Pedido</span>
                                        <span class="action-item-desc">Espelho do pedido</span>
                                    </div>
                                </a>
                            </li>
                        @endif

                        {{-- Visualizar / Imprimir Venda Finalizada (NFCe) --}}
                        @if($item->status == 0 && $item->venda_id != null && $item->tipo_finalizado == 'nfce')
                            <li>
                                <a class="dropdown-item action-menu-item" href="{{ route('nfce.show', $item->venda_id) }}">
                                    <div class="action-item-icon icon-primary">
                                        <i class="ri-eye-line"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title">Ver NFC-e</span>
                                        <span class="action-item-desc">Visualizar cupom gerado</span>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item action-menu-item" href="javascript:void(0)" onclick="PrintThermal.imprimir('cupom', {{$item->venda_id}}, '{{ route('frontbox.imprimir-nao-fiscal', [$item->venda_id]) }}')">
                                    <div class="action-item-icon icon-teal">
                                        <i class="ri-printer-line"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title">Imprimir Térmica</span>
                                        <span class="action-item-desc">Cupom não fiscal</span>
                                    </div>
                                </a>
                            </li>
                            @if($item->nfce && $item->nfce->estado == 'aprovado')
                            <li>
                                <a class="dropdown-item action-menu-item" target="_blank" href="{{ route('nfce.imprimir', [$item->venda_id]) }}">
                                    <div class="action-item-icon icon-success">
                                        <i class="ri-printer-fill"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title">Imprimir NFC-e</span>
                                        <span class="action-item-desc">DANFCE fiscal aprovado</span>
                                    </div>
                                </a>
                            </li>
                            @endif
                        @endif

                        {{-- Excluir Pré-venda --}}
                        @if($item->status == 1)
                            @can('pre_venda_delete')
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <button type="button" class="dropdown-item action-menu-item btn-delete text-danger w-100 border-0 bg-transparent">
                                    <div class="action-item-icon icon-danger">
                                        <i class="ri-delete-bin-line"></i>
                                    </div>
                                    <div class="action-item-content">
                                        <span class="action-item-title text-danger">Excluir Pré-venda</span>
                                        <span class="action-item-desc text-danger-emphasis">Remover registro</span>
                                    </div>
                                </button>
                            </li>
                            @endcan
                        @endif

                    </ul>
                </div>
            </form>

            {{-- Botão Finalizar ao lado DIREITO das Ações --}}
            @if($item->status == 1)
                @can('nfce_create')
                    <button type="button" class="btn-finalizar-destaque" onclick="finalizar('{{$item->id}}')" title="Finalizar Pré-venda">
                        <i class="ri-checkbox-circle-fill"></i>
                        <span>Finalizar</span>
                    </button>
                @endcan
            @endif
            </div>
        </td>

        {{-- 2ª Coluna: Cliente com Ícone e CPF/CNPJ --}}
        <td>
            <div class="d-flex align-items-center gap-2">
                <div class="user-avatar">
                    <i class="ri-user-line"></i>
                </div>
                <div>
                    <span class="fw-bold text-dark d-block fs-13">
                        {{ $item->cliente_id && $item->cliente ? $item->cliente->razao_social : 'Consumidor Final' }}
                    </span>
                    <span class="text-muted fs-11">
                        {{ $item->cliente ? $item->cliente->cpf_cnpj : '--' }}
                        @if($item->codigo)
                            &bull; Cód: <strong class="text-primary">{{ $item->codigo }}</strong>
                        @endif
                    </span>
                </div>
            </div>
        </td>

        {{-- Local (se multi-local) --}}
        @if(__countLocalAtivo() > 1)
            <td>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-12">
                    {{ $item->localizacao->descricao ?? '--' }}
                </span>
            </td>
        @endif

        {{-- Data Cadastro --}}
        <td class="text-muted fs-12">{{ __data_pt($item->created_at) }}</td>

        {{-- Valor Total --}}
        <td>
            <strong class="text-success" style="font-size: 13.5px;">R$ {{ __moeda($item->valor_total) }}</strong>
        </td>

        {{-- Status --}}
        <td class="text-center">
            @if($item->status == 0)
                <span class="modulo-badge modulo-badge-success">
                    <i class="ri-checkbox-circle-fill"></i> Recebida
                </span>
            @else
                <span class="modulo-badge modulo-badge-warning">
                    <i class="ri-time-line"></i> Pendente
                </span>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="{{ __countLocalAtivo() > 1 ? 6 : 5 }}">
            <div class="modulo-empty">
                <i class="ri-inbox-2-line"></i>
                <p>Nenhuma pré-venda encontrada.</p>
            </div>
        </td>
    </tr>
@endforelse

