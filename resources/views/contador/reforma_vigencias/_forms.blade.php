<div class="row g-3 text-dark">
    <div class="col-md-2 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Ano *</label>
        <input type="number" name="ano" class="form-control" min="2026" max="2050"
               value="{{ old('ano', $item->ano ?? 2027) }}" {{ isset($item) ? 'readonly' : 'required' }}>
    </div>
    <div class="col-md-6 col-12">
        <label class="form-label fw-bold text-uppercase fs-11">Descrição *</label>
        <input type="text" name="descricao" class="form-control" maxlength="120" required
               value="{{ old('descricao', $item->descricao ?? '') }}"
               placeholder="Ex: Transição 2027-2028 (CBS plena, IBS 0,1%)">
    </div>
    <div class="col-md-2 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Data Início *</label>
        <input type="date" name="data_inicio" class="form-control" required
               value="{{ old('data_inicio', isset($item) ? \Carbon\Carbon::parse($item->data_inicio)->format('Y-m-d') : '2027-01-01') }}">
    </div>
    <div class="col-md-2 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Data Fim</label>
        <input type="date" name="data_fim" class="form-control"
               value="{{ old('data_fim', isset($item) && $item->data_fim ? \Carbon\Carbon::parse($item->data_fim)->format('Y-m-d') : '') }}">
    </div>

    <div class="col-md-4 col-12">
        <label class="form-label fw-bold text-uppercase fs-11">Alíquota IBS Estadual — UF (%) *</label>
        <input type="text" name="aliquota_ibs_uf" class="form-control text-end fw-bold" required
               value="{{ old('aliquota_ibs_uf', isset($item) ? number_format($item->aliquota_ibs_uf, 4, ',', '.') : '0,1000') }}">
        <small class="text-muted">Padrão 2026/2027/2028: 0,1000%</small>
    </div>
    <div class="col-md-4 col-12">
        <label class="form-label fw-bold text-uppercase fs-11">Alíquota IBS Municipal (%) *</label>
        <input type="text" name="aliquota_ibs_mun" class="form-control text-end" required
               value="{{ old('aliquota_ibs_mun', isset($item) ? number_format($item->aliquota_ibs_mun, 4, ',', '.') : '0,0000') }}">
        <small class="text-muted">Padrão 2026/2027/2028: 0,0000%</small>
    </div>
    <div class="col-md-4 col-12">
        <label class="form-label fw-bold text-uppercase fs-11">Alíquota CBS Federal (%) *</label>
        <input type="text" name="aliquota_cbs" class="form-control text-end fw-bold text-primary" required
               value="{{ old('aliquota_cbs', isset($item) ? number_format($item->aliquota_cbs, 4, ',', '.') : '8,7000') }}">
        <small class="text-muted">2026 teste: 0,9000% | 2027: alíquota definitiva reduzida em 0,1 p.p.</small>
    </div>

    <div class="col-12 mt-3">
        <hr class="opacity-25">
        <h6 class="fw-bold mb-3"><i class="ri-settings-3-line text-primary me-1"></i> Regras Automáticas na Data de Vigência</h6>
    </div>

    <div class="col-md-3 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Extinguir PIS e COFINS?</label>
        <select name="extinguir_pis_cofins" class="form-select">
            <option value="0" {{ old('extinguir_pis_cofins', isset($item) && $item->extinguir_pis_cofins ? 1 : 0) == 0 ? 'selected' : '' }}>Não (Manter ativos)</option>
            <option value="1" {{ old('extinguir_pis_cofins', isset($item) && $item->extinguir_pis_cofins ? 1 : 0) == 1 ? 'selected' : '' }}>Sim (Extintos pela CBS)</option>
        </select>
    </div>

    <div class="col-md-3 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Zerar IPI (exceto ZFM)?</label>
        <select name="zerar_ipi_exceto_zfm" class="form-select">
            <option value="0" {{ old('zerar_ipi_exceto_zfm', isset($item) && $item->zerar_ipi_exceto_zfm ? 1 : 0) == 0 ? 'selected' : '' }}>Não (IPI normal)</option>
            <option value="1" {{ old('zerar_ipi_exceto_zfm', isset($item) && $item->zerar_ipi_exceto_zfm ? 1 : 0) == 1 ? 'selected' : '' }}>Sim (Zerar salvo ZFM)</option>
        </select>
    </div>

    <div class="col-md-3 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Exigir Simples/MEI (CRT 1 e 4)?</label>
        <select name="exigir_crt_simples_mei" class="form-select">
            <option value="0" {{ old('exigir_crt_simples_mei', isset($item) && $item->exigir_crt_simples_mei ? 1 : 0) == 0 ? 'selected' : '' }}>Não (Dispensados)</option>
            <option value="1" {{ old('exigir_crt_simples_mei', isset($item) && $item->exigir_crt_simples_mei ? 1 : 0) == 1 ? 'selected' : '' }}>Sim (Obrigatório na data)</option>
        </select>
    </div>

    <div class="col-md-3 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Início CRT 1/4 (NT 2025.002)</label>
        <input type="date" name="data_inicio_crt_simples_mei" class="form-control"
               value="{{ old('data_inicio_crt_simples_mei', isset($item) && $item->data_inicio_crt_simples_mei ? \Carbon\Carbon::parse($item->data_inicio_crt_simples_mei)->format('Y-m-d') : '') }}">
    </div>

    <div class="col-md-3 col-6">
        <label class="form-label fw-bold text-uppercase fs-11">Status</label>
        <select name="ativo" class="form-select">
            <option value="1" {{ old('ativo', $item->ativo ?? 1) == 1 ? 'selected' : '' }}>Ativa</option>
            <option value="0" {{ old('ativo', $item->ativo ?? 1) == 0 ? 'selected' : '' }}>Inativa</option>
        </select>
    </div>

    <div class="col-12 mt-4">
        <hr class="opacity-25">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('contador-reforma-vigencias.index') }}" class="dash-btn dash-btn-light px-4">
                <i class="ri-close-line me-1"></i> Cancelar
            </a>
            <button type="submit" class="dash-btn dash-btn-primary px-4">
                <i class="ri-save-line me-1"></i> Salvar Vigência
            </button>
        </div>
    </div>
</div>

