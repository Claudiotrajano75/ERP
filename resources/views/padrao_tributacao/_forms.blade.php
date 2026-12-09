<style>
    .modulo-section-header { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 700; color: #1f2937; border-bottom: 1px solid #eef0f6 !important; padding-bottom: 10px; margin-bottom: 16px; }
    .modulo-section-header i { color: #4f46e5; }
    .modulo-section-header { color: #1f2937 !important; }
    .form-label, label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; }
    .form-control, .form-select, select { border-radius: 10px; border: 1px solid #dcdce9 !important; font-size: 13.5px; background: #fcfdfe; }
    .form-control:focus, .form-select:focus { border-color: #4f46e5 !important; box-shadow: 0 0 0 3px rgba(79,70,229,.12) !important; background: #fff; }
</style>

<div class="row g-3 text-dark">

    <!-- ═══ Seção 1: Identificação do Padrão ═══ -->
    @if(!isset($not_submit))
    <div class="col-12">
        <div class="alert alert-info border-0 d-flex align-items-center mb-0" role="alert" style="border-radius: 10px; background: #eef2ff; color: #4338ca;">
            <i class="ri-information-line me-2 fs-18"></i>
            <div>
                Utilizado no cadastro de produtos para preencher automaticamente as alíquotas fiscais, reduzindo o tempo de cadastro.
            </div>
        </div>
    </div>
    <div class="col-12 mt-3">
        <h5 class="modulo-section-header" style="font-weight: 700; font-size: 14px; color: #2c2c44; border-bottom: 2px solid #f0f2f8; padding-bottom: 10px; margin-bottom: 20px;">
            <i class="ri-information-line text-primary me-2 align-middle fs-18"></i>
            1. Identificação do Padrão
        </h5>
        <div class="row g-3">
            <div class="col-md-6 col-12">
                {!!Form::text('descricao', 'Descrição')->placeholder('Ex: Tributação Geral Simples, Substituição Tributária')->required()->attrs(['class' => 'form-control'])!!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::select('padrao', 'Definir como Padrão da Empresa', [0 => 'Não', 1 => 'Sim'])->required()->attrs(['class' => 'form-select'])!!}
            </div>
        </div>
    </div>
    @else
    <div class="col-12">
        <div class="row g-3">
            <div class="col-md-3 col-6">
                {!!Form::select('padrao', 'Padrão', [0 => 'Não', 1 => 'Sim'])->required()->attrs(['class' => 'form-select'])!!}
            </div>
        </div>
    </div>
    @endif

    <!-- ═══ Seção 2: Classificação & Alíquotas ═══ -->
    <div class="col-12 mt-4">
        <h5 class="modulo-section-header" style="font-weight: 700; font-size: 14px; color: #2c2c44; border-bottom: 2px solid #f0f2f8; padding-bottom: 10px; margin-bottom: 20px;">
            <i class="ri-percent-line text-primary me-2 align-middle fs-18"></i>
            2. Classificação & Alíquotas
        </h5>
        <div class="row g-3">
            <div class="col-md-6 col-12">
                {!!Form::select('ncm', 'NCM')
                ->options(isset($item) && $item->ncm ? [$item->ncm => $item->_ncm->descricao] : [])
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('cest', 'CEST')
                ->attrs(['class' => 'form-control cest'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('perc_red_bc', '% Redução BC')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>

            <div class="col-md-3 col-6">
                {!!Form::tel('perc_icms', '% ICMS')
                ->attrs(['class' => 'form-control percentual text-end fw-semibold text-primary'])
                ->required()
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('perc_pis', '% PIS')
                ->required()
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('perc_cofins', '% COFINS')
                ->required()
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('perc_ipi', '% IPI')
                ->required()
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>

            @if(__isPlanoFiscal())
            <div class="col-md-3 col-6">
                {!!Form::tel('perc_ibs', '% IBS')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('perc_cbs', '% CBS')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-4 col-12">
                {!!Form::select('regime_ibscbs', 'Regime IBS/CBS (LC 214)', ['' => 'Padrão (Integral)'] + App\Services\ReformaTributariaService::regimesIbsCbs())
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::text('cst_ibscbs', 'CST IBS/CBS')
                ->attrs(['class' => 'form-control', 'maxlength' => '3', 'placeholder' => '000'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::text('c_class_trib', 'cClassTrib')
                ->attrs(['class' => 'form-control', 'maxlength' => '10', 'placeholder' => '000001'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::tel('perc_red_ibs', '% Red. IBS')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::tel('perc_red_cbs', '% Red. CBS')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::select('incide_is', 'Imposto Seletivo (IS)', [0 => 'Não', 1 => 'Sim'])
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::text('cst_is', 'CST IS')
                ->attrs(['class' => 'form-control', 'maxlength' => '3', 'placeholder' => '000'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::text('c_class_trib_is', 'cClassTrib IS')
                ->attrs(['class' => 'form-control', 'maxlength' => '10', 'placeholder' => '000001'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::tel('perc_is', '% IS')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::select('concorre_zfm', 'Exceção IPI (ZFM)', [0 => 'Não', 1 => 'Sim'])
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            @endif
        </div>
    </div>

    <!-- ═══ Seção 3: Códigos de Situação Tributária (CST / CSOSN) ═══ -->
    <div class="col-12 mt-4">
        <h5 class="modulo-section-header" style="font-weight: 700; font-size: 14px; color: #2c2c44; border-bottom: 2px solid #f0f2f8; padding-bottom: 10px; margin-bottom: 20px;">
            <i class="ri-key-line text-primary me-2 align-middle fs-18"></i>
            3. Códigos de Situação Tributária (CST / CSOSN)
        </h5>
        <div class="row g-3">
            <div class="col-md-6 col-12">
                {!!Form::select('cst_csosn', 'CST/CSOSN', ['' => 'Selecione'] + App\Models\Produto::listaCSTCSOSN())
                ->required()
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-6 col-12">
                {!!Form::select('cEnq', 'Código de Enquadramento de IPI', ['' => 'Selecione'] + App\Models\Produto::listaCenqIPI())
                ->required()
                ->attrs(['class' => 'form-select'])
                !!}
            </div>

            <div class="col-md-4 col-12">
                {!!Form::select('cst_pis', 'CST PIS', ['' => 'Selecione'] + App\Models\Produto::listaCST_PIS_COFINS())
                ->required()
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-4 col-12">
                {!!Form::select('cst_cofins', 'CST COFINS', ['' => 'Selecione'] + App\Models\Produto::listaCST_PIS_COFINS())
                ->required()
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-4 col-12">
                {!!Form::select('cst_ipi', 'CST IPI', ['' => 'Selecione'] + App\Models\Produto::listaCST_IPI())
                ->required()
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
        </div>
    </div>

    <!-- ═══ Seção 4: Códigos Fiscais de Operações (CFOPs) ═══ -->
    <div class="col-12 mt-4">
        <h5 class="modulo-section-header" style="font-weight: 700; font-size: 14px; color: #2c2c44; border-bottom: 2px solid #f0f2f8; padding-bottom: 10px; margin-bottom: 20px;">
            <i class="ri-route-line text-primary me-2 align-middle fs-18"></i>
            4. Códigos Fiscais de Operações (CFOPs)
        </h5>
        <div class="row g-3">
            <div class="col-md-3 col-6">
                {!!Form::tel('cfop_estadual', 'CFOP Estadual')
                ->required()
                ->attrs(['class' => 'form-control cfop text-center fw-bold'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('cfop_outro_estado', 'CFOP Interestadual')
                ->required()
                ->attrs(['class' => 'form-control cfop text-center fw-bold'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('cfop_entrada_estadual', 'CFOP Entrada Estadual')
                ->required()
                ->attrs(['class' => 'form-control cfop text-center fw-bold'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!!Form::tel('cfop_entrada_outro_estado', 'CFOP Entrada Interestadual')
                ->required()
                ->attrs(['class' => 'form-control cfop text-center fw-bold'])
                !!}
            </div>
        </div>
    </div>

    <!-- ═══ Seção 5: Substituição Tributária (ST) & Benefícios ═══ -->
    <div class="col-12 mt-4">
        <h5 class="modulo-section-header" style="font-weight: 700; font-size: 14px; color: #2c2c44; border-bottom: 2px solid #f0f2f8; padding-bottom: 10px; margin-bottom: 20px;">
            <i class="ri-shield-star-line text-primary me-2 align-middle fs-18"></i>
            5. Substituição Tributária (ST) & Benefícios
        </h5>
        <div class="row g-3">
            <div class="col-md-4 col-12">
                {!!Form::select('modBCST', 'Modalidade BC-ST', App\Models\Produto::modalidadesBCST())
                ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::tel('pICMSST', '% ICMS ST')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::tel('pMVAST', '% MVA ST')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::tel('redBCST', '% Redução BC ST')
                ->attrs(['class' => 'form-control percentual text-end'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!!Form::tel('codigo_beneficio_fiscal', 'Cód. Benefício')
                ->attrs(['class' => 'form-control'])
                !!}
            </div>
        </div>
    </div>

    <!-- ═══ Seção 6: Reforma Tributária 2027 (IBS / CBS / Imposto Seletivo) ═══ -->
    <div class="col-12 mt-4">
        <h5 class="modulo-section-header" style="font-weight: 700; font-size: 14px; color: #2c2c44; border-bottom: 2px solid #f0f2f8; padding-bottom: 10px; margin-bottom: 20px;">
            <i class="ri-scales-3-line text-warning me-2 align-middle fs-18"></i>
            6. Reforma Tributária 2027 (IBS / CBS / Imposto Seletivo)
            <span class="badge bg-warning text-dark ms-2">LC 214/2025</span>
        </h5>
        <div class="row g-3">
            <div class="col-md-3 col-12">
                {!! Form::select('cst_ibscbs', 'CST IBS/CBS', [
                    '' => 'Padrão (000 - Tributação Integral)',
                    '000' => '000 - Tributação Integral',
                    '200' => '200 - Alíquota Reduzida (LC 214)',
                    '400' => '400 - Isenção',
                    '410' => '410 - Imunidade / Não Incidência',
                    '510' => '510 - Diferimento',
                    '620' => '620 - Tributação Monofásica',
                ])->attrs(['class' => 'form-select']) !!}
            </div>
            <div class="col-md-3 col-6">
                {!! Form::text('c_class_trib', 'cClassTrib (6 dígitos)')
                    ->attrs(['class' => 'form-control', 'maxlength' => '10', 'placeholder' => 'Ex: 000001 ou 200001'])
                !!}
            </div>
            <div class="col-md-3 col-6">
                {!! Form::select('regime_ibscbs', 'Regime IBS/CBS', [
                    '' => 'Normal / Integral',
                    'integral' => 'Tributação Integral',
                    'reduzida' => 'Alíquota Reduzida (ex: Bares/Rest. 40%)',
                    'zero' => 'Alíquota Zero (Cesta Básica)',
                    'isenta' => 'Isenta / Imune',
                    'monofasica' => 'Monofásica',
                ])->attrs(['class' => 'form-select']) !!}
            </div>
            <div class="col-md-3 col-6">
                {!! Form::select('concorre_zfm', 'Exceção IPI (ZFM)', [0 => 'Não (Zerar IPI em 2027)', 1 => 'Sim (Concorre com ZFM)'])
                    ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!! Form::tel('perc_red_ibs', '% Redução IBS')
                    ->attrs(['class' => 'form-control percentual text-end', 'placeholder' => '0,00'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!! Form::tel('perc_red_cbs', '% Redução CBS')
                    ->attrs(['class' => 'form-control percentual text-end', 'placeholder' => '0,00'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!! Form::select('incide_is', 'Incide Imposto Seletivo (IS)?', [0 => 'Não', 1 => 'Sim'])
                    ->attrs(['class' => 'form-select'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!! Form::text('cst_is', 'CST IS')
                    ->attrs(['class' => 'form-control', 'maxlength' => '3', 'placeholder' => 'Ex: 000'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!! Form::text('c_class_trib_is', 'cClassTrib IS')
                    ->attrs(['class' => 'form-control', 'maxlength' => '10', 'placeholder' => 'Ex: 000001'])
                !!}
            </div>
            <div class="col-md-2 col-6">
                {!! Form::tel('perc_is', '% Alíquota IS')
                    ->attrs(['class' => 'form-control percentual text-end', 'placeholder' => '0,00'])
                !!}
            </div>
        </div>
    </div>

    <!-- ═══ Botões de Ação ═══ -->
    @if(!isset($not_submit))
    <div class="col-12 mt-4">
        <hr class="text-muted opacity-25">
        <div class="d-flex gap-2 justify-content-end">
            <a href="{{ route('produtopadrao-tributacao.index') }}" class="dash-btn dash-btn-light px-4">
                <i class="ri-close-line align-middle me-1"></i> Cancelar
            </a>
            <button type="submit" class="dash-btn dash-btn-primary px-4" id="btn-store">
                <i class="ri-save-line align-middle me-1"></i> Salvar Padrão
            </button>
        </div>
    </div>
    @endif

</div>
