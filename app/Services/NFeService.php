<?php
namespace App\Services;

error_reporting(E_ALL);
ini_set('display_errors', 'On');
use NFePHP\Common\Certificate;
use NFePHP\NFe\Tools;
use NFePHP\NFe\Make;
use NFePHP\NFe\Common\Standardize;
use NFePHP\NFe\Complements;
use App\Models\Nfe;
use App\Models\Difal;
use App\Models\Empresa;
use App\Models\ConfiguracaoSuper;
use App\Models\Ibpt;
use NFePHP\NFe\Factories\Contingency;
use App\Models\Contigencia;
use NFePHP\Common\Soap\SoapCurl;

class NFeService{

	private $config; 
	private $tools;
	protected $empresa_id = null;
	protected $nfe;

	protected $timeout = 8;

	public function __construct($config, $empresa){
		
		$this->empresa_id = $empresa->id;

		$this->config = $config;
		$this->tools = new Tools(json_encode($config), Certificate::readPfx($empresa->arquivo, $empresa->senha));
		$this->tools->model(55);

		$config = ConfiguracaoSuper::first();
		if($config){
			if($config->timeout_nfe){
				$this->timeout = $config->timeout_nfe;
			}
		}

		$soapCurl = new SoapCurl();
		$soapCurl->httpVersion('1.1');
		$this->tools->loadSoapClass($soapCurl);
		
		$contigencia = $this->getContigencia();
		if($contigencia != null){
			$contingency = new Contingency($contigencia->status_retorno);
			$this->tools->contingency = $contingency;
		}
	}

	private function getContigencia(){
		$active = Contigencia::
		where('empresa_id', $this->empresa_id)
		->where('status', 1)
		->where('documento', 'NFe')
		->first();
		return $active;
	}

	public function gerarXml($item, ?string $dataEmissaoSimulada = null){
		$reforma = new ReformaTributariaService();
		$dataEmissaoRef = $dataEmissaoSimulada
			?: ($item->data_emissao_retroativa ?: date('Y-m-d'));
		$extinguirPisCofins = $reforma->deveExtinguirPisCofins($dataEmissaoRef);
		$gerouAlgumIBSCBS = false;
		$gerouAlgumIS = false;

		$this->nfe = new Make($this->config['schemes'] ?? ReformaTributariaService::SCHEMA_ATUAL);
		$nfe = $this->nfe;
		$stdInNFe = new \stdClass();
		$stdInNFe->versao = '4.00';
		$stdInNFe->Id = null;
		$stdInNFe->pk_nItem = '';

		$infNFe = $nfe->taginfNFe($stdInNFe);
		$emitente = $item->empresa;
		$emitente = __objetoParaEmissao($emitente, $item->local_id);
		
		$cliente = $item->cliente;

		$stdIde = new \stdClass();
		$stdIde->cUF = Empresa::getCodUF($emitente->cidade->uf); // codigo uf emitente
		$stdIde->cNF = rand(11111, 99999);
		// $stdIde->natOp = $venda->natureza->natureza;
		$stdIde->natOp = $item->natureza->descricao;

		$contact = $item->cliente;

		if($contact == null){
			$contact = $item->fornecedor;
		}
		$stdIde->mod = 55;
		$stdIde->serie = $item->numero_serie;
		// $stdIde->nNF = $item->lastNumero(); // numero sequencial da nfe

		if($emitente->ambiente == 2){
			$nNF = $emitente->numero_ultima_nfe_homologacao;
		}else{
			$nNF = $emitente->numero_ultima_nfe_producao;
		}

		$stdIde->nNF = $item->numero; 
		$stdIde->dhEmi = $dataEmissaoSimulada
			? date('Y-m-d', strtotime($dataEmissaoSimulada)) . date('\TH:i:sP')
			: date("Y-m-d\TH:i:sP");
		if(!$dataEmissaoSimulada && $item->data_emissao_retroativa){
			$stdIde->dhEmi = $item->data_emissao_retroativa.date("\TH:i:sP");
		}
		$stdIde->dhSaiEnt = $dataEmissaoSimulada
			? date('Y-m-d', strtotime($dataEmissaoSimulada)) . date('\TH:i:sP')
			: date("Y-m-d\TH:i:sP");
		if(!$dataEmissaoSimulada && $item->data_emissao_saida){
			$stdIde->dhSaiEnt = $item->data_emissao_saida.date("\TH:i:sP");
		}
		$stdIde->tpNF = $item->tpNF;
		$stdIde->idDest = $emitente->cidade->uf == $contact->cidade->uf ? 1 : 2;
		$stdIde->cMunFG = $emitente->cidade->codigo;
		$stdIde->tpImp = 1;
		$stdIde->tpEmis = 1;
		$stdIde->cDV = 0;
		$stdIde->tpAmb = (int)$emitente->ambiente;
		$stdIde->finNFe = $item->finNFe;
		if ($contact->contribuinte == 0) {
			$stdIde->indFinal = 1;
		} else {
			$stdIde->indFinal = (int)$contact->consumidor_final;
		}
		$stdIde->indPres = 1;
		$stdIde->procEmi = '0';
		$stdIde->verProc = '2.0';
		$tagide = $nfe->tagide($stdIde); //fim da tagide

		// inicia tag do emitente
		$stdEmit = new \stdClass();
		$stdEmit->xNome = $emitente->nome;
		$stdEmit->xFant = $emitente->nome_fantasia;
		// $stdEmit->CRT = $emitente->tributacao == 'Regime Normal' ? 3 : 1;
		// if($emitente->tributacao == 'Simples Nacional, excesso sublimite de receita bruta'){
		// 	$stdEmit->CRT = 2;	
		// }

		$stdEmit->CRT = $emitente->getCRT();
		if($item->crt != null){
			$stdEmit->CRT = $item->crt;
		}
		$stdEmit->IE = preg_replace('/[^0-9]/', '', $emitente->ie);

		$cpf_cnpj = preg_replace('/[^0-9]/', '', $emitente->cpf_cnpj);
		if (strlen($cpf_cnpj) == 14) {
			$stdEmit->CNPJ = $cpf_cnpj;
		}else{
			$stdEmit->CPF = $cpf_cnpj;
		}
		$emit = $nfe->tagemit($stdEmit);

		$stdEnderEmit = new \stdClass();
		$stdEnderEmit->xLgr = $emitente->rua;
		$stdEnderEmit->nro = $emitente->numero;
		$stdEnderEmit->xCpl = $emitente->complemento;
		$stdEnderEmit->xBairro = $emitente->bairro;
		$stdEnderEmit->cMun = $emitente->cidade->codigo;
		$stdEnderEmit->xMun = $emitente->cidade->nome;
		$stdEnderEmit->UF = $emitente->cidade->uf;
		$stdEnderEmit->CEP = preg_replace('/[^0-9]/', '', $emitente->cep);
		$stdEnderEmit->cPais = '1058';
		$stdEnderEmit->xPais = 'BRASIL';
		$enderEmit = $nfe->tagenderEmit($stdEnderEmit); // fim tag do emitente

		// inicia tag do destinatario
		$stdDest = new \stdClass();
		$stdDest->xNome = $contact->razao_social;
		if ($contact->contribuinte == 1) {
			if ($contact->ie == '') {
				$stdDest->indIEDest = "2";
			} else {
				$stdDest->indIEDest = "1";
			}
		} else {
			$stdDest->indIEDest = "9";
		}

		$cpf_cnpj = preg_replace('/[^0-9]/', '', $contact->cpf_cnpj);

		if (strlen($cpf_cnpj) == 14) {
			$stdDest->CNPJ = $cpf_cnpj;
			$ie = preg_replace('/[^0-9]/', '', $contact->ie);
			$stdDest->IE = $ie;
		} else {
			$stdDest->CPF = $contact->cpf_cnpj;
		}

		$dest = $nfe->tagdest($stdDest);

		$stdEnderDest = new \stdClass();
		$stdEnderDest->xLgr = $contact->rua;
		$stdEnderDest->nro = $contact->numero;
		$stdEnderDest->xCpl = $contact->complemento;
		$stdEnderDest->xBairro = $contact->bairro;
		$stdEnderDest->cMun = $contact->cidade->codigo;
		$stdEnderDest->xMun = $contact->cidade->nome;
		$stdEnderDest->UF = $contact->cidade->uf;
		$stdEnderDest->fone = preg_replace('/[^0-9]/', '', $contact->telefone);
		$stdEnderDest->CEP = preg_replace('/[^0-9]/', '', $contact->cep);
		$stdEnderDest->cPais = '1058';
		$stdEnderDest->xPais = 'BRASIL';

		$enderDest = $nfe->tagenderDest($stdEnderDest);

		//fim tag destinatario endereço

		if(strlen($item->referencia) >= 44){
			$std = new \stdClass();
			$std->refNFe = $item->referencia;
			$nfe->tagrefNFe($std);
		}

		$somaProdutos = 0;
		$somaICMS = 0;
		$somaFrete = 0;
		$somaDesconto = 0;
		$somaAcrescimo = 0;
		$somaIpi = 0;
		$somaPIS = 0;
		$somaCOFINS = 0;
		$totalItens = sizeof($item->itens);
		$VBC = 0;
		$obsIbpt = "";
		$somaFederal = 0;
		$somaEstadual = 0;
		$somaMunicipal = 0;
		$somaVICMSST = 0;
		$somaICMSDeson = 0;
		$somaApCredito = 0;

		foreach ($item->itens as $itemCont => $i) {

			$itemCont++;

			$stdProd = new \stdClass(); // tag produto inicio
			$stdProd->item = $itemCont;

			$validaEan = $this->validate_EAN13Barcode($i->produto->codigo_barras);
			$stdProd->cEAN = $validaEan ? $i->produto->codigo_barras : 'SEM GTIN';
			$stdProd->cEANTrib = $validaEan ? $i->produto->codigo_barras : 'SEM GTIN';
			$stdProd->cProd = $i->produto->id;
			$stdProd->xProd = $i->descricao();
			$stdProd->NCM = preg_replace('/[^0-9]/', '', $i->ncm);

			$ibpt = Ibpt::getItemIbpt($emitente->cidade->uf, preg_replace('/[^0-9]/', '', $i->ncm));

			$stdProd->CFOP = $i->cfop;
			if($item->natureza->sobrescrever_cfop == 1){
				if($stdIde->tpNF == 1){
					if($emitente->cidade->uf != $contact->cidade->uf && $item->natureza->cfop_outro_estado){
						$stdProd->CFOP = $item->natureza->cfop_outro_estado;
					}elseif($emitente->cidade->uf == $contact->cidade->uf && $item->natureza->cfop_estadual){
						$stdProd->CFOP = $item->natureza->cfop_estadual;
					}
				}else{
					if($emitente->cidade->uf != $contact->cidade->uf && $item->natureza->cfop_entrada_outro_estado){
						$stdProd->CFOP = $item->natureza->cfop_entrada_outro_estado;
					}elseif($emitente->cidade->uf == $contact->cidade->uf && $item->natureza->cfop_entrada_estadual){
						$stdProd->CFOP = $item->natureza->cfop_entrada_estadual;
					}
				}
			}

			$stdProd->uCom = $i->produto->unidade;
			$stdProd->qCom = $i->quantidade;
			$stdProd->vUnCom = $this->format($i->valor_unitario);
			$stdProd->vProd = $this->format(($i->quantidade * $i->valor_unitario));
			$somaProdutos += $stdProd->vProd;
			$stdProd->uTrib = $i->produto->unidade;
			$stdProd->qTrib = $i->quantidade;
			$stdProd->vUnTrib = $this->format($i->valor_unitario);
			$stdProd->indTot = 1;

			if($i->codigo_beneficio_fiscal){
				$stdProd->cBenef = $i->codigo_beneficio_fiscal;
			}

			if($item->valor_frete > 0){

				if($itemCont < $totalItens){
					$somaFrete += $vFt = 
					$this->format($item->valor_frete/$totalItens, 2);
					$stdProd->vFrete = $this->format($vFt);
				}else{
					$stdProd->vFrete = $this->format(($item->valor_frete-$somaFrete), 2);
				}
			}

			if($i->xPed != ""){
				$stdProd->xPed = $i->xPed;
			}
			if($i->nItemPed != ""){
				$stdProd->nItemPed = $i->nItemPed;
			}

			// if($item->desconto > 0.01){

			// 	if($itemCont < $totalItens){
			// 		$totalVenda = $item->total;

			// 		$media = (((($stdProd->vProd - $totalVenda)/$totalVenda))*100);
			// 		$media = 100 - ($media * -1);

			// 		$tempDesc = ($item->desconto*$media)/100;

			// 		if($tempDesc > 0.01){
			// 			$somaDesconto += $tempDesc;
			// 			$stdProd->vDesc = $this->format($tempDesc);
			// 		}else{
			// 			$somaDesconto = $venda->desconto;
			// 			$stdProd->vDesc = $this->format($somaDesconto);
			// 		}

			// 	}else{
			// 		if(($item->desconto - $somaDesconto) > 0.01){
			// 			$stdProd->vDesc = $this->format($item->desconto - $somaDesconto, 2);
			// 		}
			// 	}
			// }

			if($item->desconto > 0.01 && $somaDesconto < $item->desconto){

				if($itemCont < sizeof($item->itens)){
					$totalVenda = $item->total + $item->desconto;

					$media = (((($stdProd->vProd - $totalVenda)/$totalVenda))*100);
					$media = 100 - ($media * -1);

					$tempDesc = ($item->desconto*$media)/100;
					$tempDesc -= 0.01;
					if($tempDesc > 0.01){
						$somaDesconto += $this->format($tempDesc);
						$stdProd->vDesc = $this->format($tempDesc);
					}else{
						if(sizeof($item->itens) > 1){
							$somaDesconto += 0.01;
							$stdProd->vDesc = $this->format(0.01);
						}else{
							$somaDesconto = $item->desconto;
							$stdProd->vDesc = $this->format($somaDesconto);
						}
					}

				}else{
					if(($item->desconto - $somaDesconto) > 0.01){
						$stdProd->vDesc = $this->format($item->desconto - $somaDesconto, 2);
					}
				}

			}

			if($item->acrescimo > 0.01 && $somaAcrescimo < $item->acrescimo){
				if($itemCont < sizeof($item->itens)){
					$totalVenda = $item->total;

					$media = (((($stdProd->vProd - $totalVenda)/$totalVenda))*100);
					$media = 100 - ($media * -1);

					$tempDesc = ($item->acrescimo*$media)/100;
					$tempDesc -= 0.01;
					if($tempDesc > 0.01){
						$somaAcrescimo += $this->format($tempDesc);
						$stdProd->vOutro = $this->format($tempDesc);
					}else{
						if(sizeof($item->itens) > 1){
							$somaAcrescimo += 0.01;
							$stdProd->vOutro = $this->format(0.01);
						}else{
							$somaAcrescimo = $item->acrescimo;
							$stdProd->vOutro = $this->format($somaAcrescimo);
						}
					}

				}else{
					if(($item->acrescimo - $somaAcrescimo) > 0.01){
						$stdProd->vOutro = $this->format($item->acrescimo - $somaAcrescimo, 2);
					}
				}
			}

			$prod = $nfe->tagprod($stdProd); // fim tag de produtos

			if($i->infAdProd != null){
				$std = new \stdClass();
				$std->item = $itemCont;
				$std->infAdProd = $i->infAdProd;
				$nfe->taginfAdProd($std);
			}

			$stdImposto = new \stdClass();
			$stdImposto->item = $itemCont;

			if($ibpt != null){

				$vProd = $stdProd->vProd;

				if($i->produto->origem == 1 || $i->produto->origem == 2){
					$federal = $this->format(($vProd*($ibpt->importado_federal/100)), 2);

				}else{
					$federal = $this->format(($vProd*($ibpt->nacional_federal/100)), 2);
				}
				$somaFederal += $federal;

				$estadual = $this->format(($vProd*($ibpt->estadual/100)), 2);
				$somaEstadual += $estadual;

				$municipal = $this->format(($vProd*($ibpt->municipal/100)), 2);
				$somaMunicipal += $municipal;

				$soma = $federal + $estadual + $municipal;
				$stdImposto->vTotTrib = $soma;

				$obsIbpt = " FONTE: " . $ibpt->versao ?? '';
				$obsIbpt .= " | ";
			}
			$imposto = $nfe->tagimposto($stdImposto); // tag imposto


			if($item->natureza->cst_csosn){
				$i->cst_csosn = $item->natureza->cst_csosn;
			}

			if($item->natureza->perc_icms){
				$i->perc_icms = $item->natureza->perc_icms;
			}

			if ($stdEmit->CRT == 1 || $stdEmit->CRT == 4) {

				$stdICMS = new \stdClass();

				$stdICMS->item = $itemCont; 
				$stdICMS->orig = 0;
				$stdICMS->CSOSN = $i->cst_csosn;

				if($i->cst_csosn == '500'){
					$stdICMS->vBCSTRet = 0.00;
					$stdICMS->pST = 0.00;
					$stdICMS->vICMSSTRet = 0.00;
				}

				if($i->perc_icms > 0){

					if($i->perc_red_bc > 0){
						$stdICMS->pRedBC = $this->format($i->perc_red_bc);

						$tempB = 100 - $i->perc_red_bc;
						$v = $stdProd->vProd * ($tempB/100);
						$v += $stdProd->vFrete;
						$VBC += $stdICMS->vBC = number_format($v,2,'.','');
						$stdICMS->pICMS = $this->format($i->perc_icms);
						$somaICMS += $stdICMS->vICMS = (($stdProd->vProd - $stdProd->vDesc) * ($tempB/100)) * ($stdICMS->pICMS/100);
						$stdICMS->pRedBC = $this->format($i->produto->pRedBC);
					}else{
						$VBC += $stdICMS->vBC = $stdProd->vProd + $stdProd->vFrete + $stdProd->vOutro - $stdProd->vDesc;
						$stdICMS->pICMS = $this->format($i->perc_icms);
						$somaICMS += $stdICMS->vICMS = $stdICMS->vBC * ($stdICMS->pICMS/100);
					}
				}else{
					$stdICMS->vBC = 0;
				}

				if($i->cst_csosn == 900){
					$stdICMS->modBC = 0;
				}
				
				if($i->cst_csosn == 201 || $i->cst_csosn == 202){

					$stdICMS->modBCST = $i->produto->modBCST;
					$stdICMS->vBCST = $stdProd->vProd;
					$stdICMS->pICMSST = $this->format($i->produto->pICMSST);
					$somaVICMSST += $stdICMS->vICMSST = $stdICMS->vBCST * ($stdICMS->pICMSST/100);
				}

				if($emitente->perc_ap_cred > 0 && $stdICMS->CSOSN == 101){
					$stdICMS->pCredSN = $this->format($emitente->perc_ap_cred);
					$somaApCredito += $stdICMS->vCredICMSSN = $this->format($stdProd->vProd*($emitente->perc_ap_cred/100));
				}else{
					$stdICMS->pCredSN = 0;
					$stdICMS->vCredICMSSN = 0;
				}
				$ICMS = $nfe->tagICMSSN($stdICMS);

			} else if ($stdEmit->CRT == 3 || $stdEmit->CRT == 2) {

				if($stdIde->idDest == 2 && $stdIde->indFinal == 1){
					$difal = Difal::where('cfop', $stdProd->CFOP)
					->where('empresa_id', $item->empresa_id)
					->where('uf', $stdEnderDest->UF)->first();
					if($difal){
						$i->perc_icms = $difal->pICMSInter;
					}
				}

				// $somaProdutos ja incrementado acima

				$stdICMS = new \stdClass();
				$stdICMS->item = $itemCont; 
				$stdICMS->orig = 0;
				$stdICMS->CST = $i->cst_csosn;
				$stdICMS->modBC = 0;
				$stdICMS->vBC = $stdProd->vProd - ($stdProd->vDesc ?? 0);

				if($i->vbc_icms > 0){
					$stdICMS->vBC = $i->vbc_icms;
				}
				$stdICMS->pICMS = $this->format($i->perc_icms);
				if($stdICMS->pICMS == 0){
					$stdICMS->vBC = 0;
				}
				$stdICMS->vICMS = $stdICMS->vBC * ($stdICMS->pICMS/100);

				if($i->perc_red_bc > 0){
					$stdICMS->pRedBC = $this->format($i->perc_red_bc);
					$tempB = 100 - $i->perc_red_bc;
					$v = $stdProd->vProd * ($tempB/100);
					$v += $stdProd->vFrete;
					$stdICMS->vBC = number_format($v,2,'.','');
					$stdICMS->pICMS = $this->format($i->perc_icms);
					$stdICMS->vICMS = ($stdProd->vProd * ($tempB/100)) * ($stdICMS->pICMS/100);
					$stdICMS->pRedBC = $this->format($i->produto->pRedBC);

					if($i->cst_csosn != '60'){
						$VBC += $stdICMS->vBC;
						$somaICMS += $stdICMS->vICMS;
					}

				}else{

					if($i->cst_csosn != '60'){
						$VBC += $stdICMS->vBC;
						$somaICMS += $stdICMS->vICMS;
					}
				}

				if($i->cst_csosn == 10){

					$stdICMS->modBCST = $i->produto->modBCST;
					$stdICMS->vBCST = $stdProd->vProd;
					$stdICMS->pICMSST = $this->format($i->produto->pICMSST);
					$somaVICMSST += $stdICMS->vICMSST = $stdICMS->vBCST * ($stdICMS->pICMSST/100);
				}
				
				if($i->cst_csosn == '60'){
					$stdICMS->vBCSTRet = $this->format($i->v_bc_st_ret ?: ($i->vBCSTRet ?? 0));
					$stdICMS->pST = $this->format($i->p_st ?: ($i->pST ?? 0), 4);
					$stdICMS->vICMSSTRet = $this->format($i->v_icms_st_ret ?: 0);
					$stdICMS->vBCSTDest = 0.00;
					$stdICMS->vICMSSTDest = 0.00;
				}

				if (!empty($i->v_icms_deson) && (float)$i->v_icms_deson > 0) {
					$stdICMS->vICMSDeson = $this->format($i->v_icms_deson);
					$stdICMS->motDesICMS = $i->mot_des_icms ?: '9';
					$somaICMSDeson += (float)$i->v_icms_deson;
				}

				if($i->cst_csosn == '60'){
					$ICMS = $nfe->tagICMSST($stdICMS);
				}else{
					$ICMS = $nfe->tagICMS($stdICMS);
				}
			} // fim tag icms

			//PIS (extinto em 2027+ pela CBS)
			$vbcPis = $stdICMS->vBC;
			if($emitente->exclusao_icms_pis_cofins){
				$vbcPis -= $stdICMS->vICMS;
			}

			if($i->vbc_pis > 0){
				$vbcPis = $i->vbc_pis;
			}

			if($item->natureza->perc_pis){
				$i->perc_pis = $item->natureza->perc_pis;
			}
			if($item->natureza->cst_pis){
				$i->cst_pis = $item->natureza->cst_pis;
			}
			$stdPIS = new \stdClass();
			$stdPIS->item = $itemCont;
			if ($extinguirPisCofins) {
				$stdPIS->CST = in_array((string)$i->cst_pis, ['01', '02', '03'], true) ? '49' : ($i->cst_pis ?: '49');
				$stdPIS->vBC = 0.00;
				$stdPIS->pPIS = 0.00;
				$stdPIS->vPIS = 0.00;
			} else {
				$stdPIS->CST = $i->cst_pis;
				$stdPIS->vBC = $this->format($i->perc_pis) > 0 ? $vbcPis : 0.00;
				$stdPIS->pPIS = $this->format($i->perc_pis);
				$stdPIS->vPIS = $this->format($vbcPis * ($i->perc_pis / 100));
				$somaPIS += (float) $stdPIS->vPIS;
			}
			$PIS = $nfe->tagPIS($stdPIS);

			//COFINS (extinta em 2027+ pela CBS)
			$vbcCofins = $stdICMS->vBC;
			if($emitente->exclusao_icms_pis_cofins){
				$vbcCofins -= $stdICMS->vICMS;
			}

			if($i->vbc_cofins > 0){
				$vbcCofins = $i->vbc_cofins;
			}
			if($item->natureza->perc_cofins){
				$i->perc_cofins = $item->natureza->perc_cofins;
			}
			if($item->natureza->cst_cofins){
				$i->cst_cofins = $item->natureza->cst_cofins;
			}
			$stdCOFINS = new \stdClass();
			$stdCOFINS->item = $itemCont;
			if ($extinguirPisCofins) {
				$stdCOFINS->CST = in_array((string)$i->cst_cofins, ['01', '02', '03'], true) ? '49' : ($i->cst_cofins ?: '49');
				$stdCOFINS->vBC = 0.00;
				$stdCOFINS->pCOFINS = 0.00;
				$stdCOFINS->vCOFINS = 0.00;
			} else {
				$stdCOFINS->CST = $i->cst_cofins;
				$stdCOFINS->vBC = $this->format($i->perc_cofins) > 0 ? $vbcCofins : 0.00;
				$stdCOFINS->pCOFINS = $this->format($i->perc_cofins);
				$stdCOFINS->vCOFINS = $this->format($vbcCofins * ($i->perc_cofins / 100));
				$somaCOFINS += (float) $stdCOFINS->vCOFINS;
			}
			$COFINS = $nfe->tagCOFINS($stdCOFINS);

			// IPI (em 2027+ zerado, salvo exceção Zona Franca de Manaus)
			$vbcIpi = $stdProd->vProd;
			if($i->vbc_ipi > 0){
				$vbcIpi = $i->vbc_ipi;
			}
			if(!$i->cEnq){
				$i->cEnq = $i->produto->cEnq;
			}
			if(!$i->cEnq){
				$i->cEnq = '999';
			}

			if($item->natureza->perc_ipi){
				$i->perc_ipi = $item->natureza->perc_ipi;
			}
			if($item->natureza->cst_ipi){
				$i->cst_ipi = $item->natureza->cst_ipi;
			}
			$zerarIpiItem = $reforma->deveZerarIpi($i, $dataEmissaoRef);
			$std = new \stdClass(); //IPI
			$std->item = $itemCont;
			$std->clEnq = null;
			$std->CNPJProd = null;
			$std->cSelo = null;
			$std->qSelo = null;
			$std->cEnq = $i->cEnq;
			if ($zerarIpiItem) {
				$std->CST = in_array((string)$i->cst_ipi, ['50', '00'], true) ? '53' : ($i->cst_ipi ?: '53');
				$std->vBC = 0.00;
				$std->pIPI = 0.00;
				$std->vIPI = 0.00;
			} else {
				$std->CST = $i->cst_ipi;
				$std->vBC = $this->format($i->perc_ipi) > 0 ? $vbcIpi : 0.00;
				$std->pIPI = $this->format($i->perc_ipi);
				$std->vIPI = $this->format($vbcIpi * ($i->perc_ipi / 100));
				$somaIpi += (float) $std->vIPI;
			}
			$std->qUnid = null;
			$std->vUnid = null;

			$IPI = $nfe->tagIPI($std);

			// IBS, CBS e Imposto Seletivo (Reforma Tributária — LC 214/2025 / NT 2025.002)
			$calcReforma = $reforma->calcularItem(
				$i,
				$item->natureza,
				(float) $stdProd->vProd,
				(float) ($stdProd->vDesc ?? 0),
				(float) ($stdProd->vFrete ?? 0),
				(float) ($stdProd->vOutro ?? 0),
				$dataEmissaoRef,
				(int) $stdEmit->CRT,
				$emitente
			);

			if ($calcReforma['gerar_ibscbs']) {
				$isDevolucao = ((int) $item->finNFe === 4);
				$stdIBSCBS = $reforma->montarStdTagIBSCBS($itemCont, $calcReforma, $isDevolucao);
				$nfe->tagIBSCBS($stdIBSCBS);
				$gerouAlgumIBSCBS = true;
			}

			if ($calcReforma['gerar_is']) {
				$stdIS = $reforma->montarStdTagIS($itemCont, $calcReforma, $i);
				$nfe->tagIS($stdIS);
				$gerouAlgumIS = true;
			}

			// Persiste valores calculados no item para relatórios e apuração não cumulativa
			if (!empty($i->id) && !$dataEmissaoSimulada) {
				$i->update([
					'cst_ibscbs' => $calcReforma['gerar_ibscbs'] ? $calcReforma['cst_ibscbs'] : $i->cst_ibscbs,
					'c_class_trib' => $calcReforma['gerar_ibscbs'] ? $calcReforma['c_class_trib'] : $i->c_class_trib,
					'vbc_ibscbs' => $calcReforma['gerar_ibscbs'] ? $calcReforma['vBC'] : 0,
					'valor_ibs' => $calcReforma['gerar_ibscbs'] ? $calcReforma['vIBS'] : 0,
					'valor_cbs' => $calcReforma['gerar_ibscbs'] ? $calcReforma['vCBS'] : 0,
					'valor_is' => $calcReforma['gerar_is'] ? $calcReforma['vIS'] : 0,
				]);
			}

			if(strlen($i->produto->codigo_anp) > 2){
				$stdComb = new \stdClass();
				$stdComb->item = $itemCont; 
				$stdComb->cProdANP = $i->produto->codigo_anp;
				$stdComb->descANP = $i->produto->getDescricaoAnp();
				if($i->produto->perc_glp > 0){
					$stdComb->pGLP = $this->format($i->produto->perc_glp);
				}

				if($i->produto->perc_gnn > 0){
					$stdComb->pGNn = $this->format($i->produto->perc_gnn);
				}

				if($i->produto->perc_gni > 0){
					$stdComb->pGNi = $this->format($i->produto->perc_gni);
				}

				$stdComb->vPart = $this->format($i->produto->valor_partida);
				$stdComb->UFCons = $item->cliente->cidade->uf;

				if($i->produto->pBio > 0){
					$stdComb->pBio = $i->produto->pBio;
				}
				$nfe->tagcomb($stdComb);
			}

			if($stdIde->indFinal == 0 && strlen($i->produto->codigo_anp) > 2){
				$stdOrigComb = new \stdClass();

				$stdOrigComb->item = $itemCont; 
				$stdOrigComb->indImport = $i->produto->indImport;
				$stdOrigComb->cUFOrig = $i->produto->cUFOrig;
				$stdOrigComb->pOrig = $i->produto->pOrig;
				$nfe->tagorigComb($stdOrigComb);
			}

			$cest = $i->produto->cest;
			$cest = str_replace(".", "", $cest);
			$stdProd->CEST = $cest;
			if(strlen($cest) > 0){
				$std = new \stdClass();
				$std->item = $itemCont; 
				$std->CEST = $cest;
				$nfe->tagCEST($std);
			}

			if($stdIde->idDest == 2 && $stdIde->indFinal == 1 && $stdEmit->CRT == 3){
				// $difal = Difal::where('cfop', $stdProd->CFOP)->first();
				$difal = Difal::where('cfop', $stdProd->CFOP)
				->where('empresa_id', $item->empresa_id)
				->where('uf', $stdEnderDest->UF)->first();

				if($difal){

					$std = new \stdClass();
					$std->item = $itemCont; 
					$std->vBCUFDest = $stdICMS->vBC;
					$std->vBCFCPUFDest = $stdICMS->vBC;
					$std->pFCPUFDest = $this->format($difal->pFCPUFDest);
					$std->pICMSUFDest = $this->format($difal->pICMSUFDest);

					$std->pICMSInter = $this->format($difal->pICMSInter);
					$std->pICMSInterPart = $this->format($difal->pICMSInterPart);
					$std->vFCPUFDest = $this->format($std->vBCUFDest * ($std->pFCPUFDest/100));

					$vICMSUFDest = $std->vBCFCPUFDest * ($std->pICMSInter/100);
					$vICMSUFDestAux = $stdICMS->vBC * ($std->pICMSUFDest/100);
					$std->vICMSUFDest = $this->format($vICMSUFDestAux-$vICMSUFDest);
					$std->vICMSUFRemet = $this->format($vICMSUFDestAux-$vICMSUFDest) - $std->vICMSUFDest;

					$nfe->tagICMSUFDest($std);
				}
			}
		}
		// dd($somaICMS);
		$stdICMSTot = new \stdClass();
		$stdICMSTot->vBC = $this->format($VBC);
		$stdICMSTot->vICMS = $this->format($somaICMS);
		$stdICMSTot->vICMSDeson = $this->format($somaICMSDeson);
		$stdICMSTot->vBCST = 0.00;
		$stdICMSTot->vST = $this->format($somaVICMSST);
		$stdICMSTot->vProd = $this->format($somaProdutos);
		$stdICMSTot->vFrete = $this->format($item->valor_frete);
		$stdICMSTot->vSeg = 0.00;
		$stdICMSTot->vDesc = $this->format($item->desconto);
		$stdICMSTot->vII = 0.00;
		$stdICMSTot->vIPI = $this->format($somaIpi);
		$stdICMSTot->vPIS = $this->format($somaPIS);
		$stdICMSTot->vCOFINS = $this->format($somaCOFINS);
		$stdICMSTot->vOutro = $this->format($item->acrescimo ?? 0);

		$stdICMSTot->vNF = $this->format($somaProdutos - $item->desconto + $item->valor_frete + ($item->acrescimo ?? 0) + $somaVICMSST + $somaIpi);
		$stdICMSTot->vTotTrib = 0.00;
		$ICMSTot = $nfe->tagICMSTot($stdICMSTot);

		// Totalizadores Reforma Tributária (NT 2025.002) — gerados apenas quando há tributação nos itens
		if ($gerouAlgumIS) {
			$nfe->tagISTot(new \stdClass());
		}
		if ($gerouAlgumIBSCBS) {
			$nfe->tagIBSCBSTot(new \stdClass());
		}

		$stdTransp = new \stdClass();
		$stdTransp->modFrete = $item->tipo != null ? $item->tipo : 9;

		$transp = $nfe->tagtransp($stdTransp);

		if($item->transportadora){

			$std = new \stdClass();
			$std->xNome = $item->transportadora->razao_social;
			$std->xEnder = $item->transportadora->endereco;
			$std->xMun = $item->transportadora->cidade->nome;
			$std->UF = $item->transportadora->cidade->uf;

			$cnpj_cpf = preg_replace('/[^0-9]/', '', $item->transportadora->cpf_cnpj);

			if(strlen($cnpj_cpf) == 14) $std->CNPJ = $cnpj_cpf;
			else $std->CPF = $cnpj_cpf;

			$nfe->tagtransporta($std);
		}

		if($item->placa != ''){
			$std = new \stdClass();
			$placa = str_replace("-", "", $item->placa);
			$std->placa = strtoupper($placa);
			$std->UF = $item->uf;

			$nfe->tagveicTransp($std);
		}

		if ($item->qtd_volumes && $item->numeracao_volumes && $item->peso_liquido) {
			$stdVol = new \stdClass();
			$stdVol->item = 1;
			$stdVol->qVol = $item->qtd_volumes;
			$stdVol->esp = $item->especie;

			$stdVol->nVol = $item->numeracao_volumes;
			$stdVol->pesoL = $item->peso_liquido;
			$stdVol->pesoB = $item->peso_bruto;
			$vol = $nfe->tagvol($stdVol);
		}

		if($item->aut_xml != ''){
			$std = new \stdClass();
			$cnpj = preg_replace('/[^0-9]/', '', $item->aut_xml);
			$std->CNPJ = $cnpj;
			$aut = $nfe->tagautXML($std);
		}

		$respTec = ConfiguracaoSuper::first();
		if ($respTec != null && $respTec->usar_resp_tecnico == 1) {
			$stdResp = new \stdClass();
			$doc = preg_replace('/[^0-9]/', '', $respTec->cpf_cnpj);
			if (strlen($doc) == 14) $stdResp->CNPJ = $doc;
			else $stdResp->CPF = $doc;

			$stdResp->xContato = $respTec->name;
			$stdResp->email = $respTec->email;
			$stdResp->fone = preg_replace('/[^0-9]/', '', $respTec->telefone);
			$nfe->taginfRespTec($stdResp);
		}

		// Identifica se a venda tem cobrança / duplicatas a prazo
		// A SEFAZ (Regra 853) proíbe grupo <cobr> (fatura/duplicatas) quando:
		// 1. O pagamento for em Dinheiro (tPag = 01)
		// 2. Ou quando o pagamento for à vista (vencimento hoje ou sem parcelamento futuro)
		$temCobrancaAPrazo = false;
		$dataHoje = date('Y-m-d');

		if (sizeof($item->fatura) > 0) {
			if (sizeof($item->fatura) > 1) {
				$temCobrancaAPrazo = true;
			} else {
				$ftUnica = $item->fatura[0];
				if ($ftUnica->tipo_pagamento != '01') {
					$venc = substr($ftUnica->data_vencimento, 0, 10);
					if ($venc > $dataHoje) {
						$temCobrancaAPrazo = true;
					}
				}
			}
		}

		// Só gera grupo <cobr> (fat e dup) se for realmente a prazo
		if ($temCobrancaAPrazo) {
			$stdFat = new \stdClass();
			$stdFat->nFat = $stdIde->nNF;
			$vOrigCalculado = $somaProdutos + $item->valor_frete + ($item->acrescimo ?? 0);
			$stdFat->vOrig = $this->format($vOrigCalculado);
			$stdFat->vDesc = $this->format($item->desconto);
			$stdFat->vLiq = $this->format($vOrigCalculado - $item->desconto);

			$fatura = $nfe->tagfat($stdFat);

			$contFatura = 1;
			foreach ($item->fatura as $ft) {
				if($ft->valor > 0){
					$stdDup = new \stdClass();
					$stdDup->nDup = "00" . $contFatura;
					$stdDup->dVenc = substr($ft->data_vencimento, 0, 10);
					$stdDup->vDup = $this->format($ft->valor);

					$nfe->tagdup($stdDup);
					$contFatura++;
				}
			}
		}

		$stdPag = new \stdClass();
		$pag = $nfe->tagpag($stdPag);

		if(sizeof($item->fatura) > 0){
			foreach ($item->fatura as $ft) {

				$stdDetPag = new \stdClass();
				$stdDetPag->tPag = $ft->tipo_pagamento;
				if($stdDetPag->tPag == '06'){
					$stdDetPag->tPag = '05'; 
				}
				$stdDetPag->vPag = $this->format($ft->valor);
				$stdDetPag->indPag = $temCobrancaAPrazo ? 1 : 0;
				$detPag = $nfe->tagdetPag($stdDetPag);
			}
		}else{
			$stdDetPag = new \stdClass();
			if ($item->finNFe == 4 || $item->finNFe == 3) {
				$stdDetPag->tPag = 90;
				$stdDetPag->vPag = 0;
				$stdDetPag->indPag = 0;
			} else {
				$stdDetPag->tPag = '01';
				$vTotalNota = $somaProdutos + $item->valor_frete + ($item->acrescimo ?? 0) - $item->desconto;
				$stdDetPag->vPag = $this->format($vTotalNota);
				$stdDetPag->indPag = 0;
			}
			$detPag = $nfe->tagdetPag($stdDetPag);
		}

		$stdInfoAdic = new \stdClass();

		$obs = $item->observacao;

		if($somaApCredito > 0){
			if($emitente->mensagem_aproveitamento_credito != ""){
				$msg = $emitente->mensagem_aproveitamento_credito;
				$msg = str_replace("%", number_format($emitente->perc_ap_cred, 2, ",",  ".") . "%", $msg);
				$msg = str_replace('R$', 'R$ ' . number_format($somaApCredito, 2, ",",  "."), $msg);
				$obs .= $msg;
			}
		}

		if($somaEstadual > 0 || $somaFederal > 0 || $somaMunicipal > 0){
			$obs .= " Trib. aprox. ";
			if($somaFederal > 0){
				$obs .= "R$ " . number_format($somaFederal, 2, ',', '.') ." Federal"; 
			}
			if($somaEstadual > 0){
				$obs .= ", R$ ".number_format($somaEstadual, 2, ',', '.')." Estadual"; 
			}
			if($somaMunicipal > 0){
				$obs .= ", R$ ".number_format($somaMunicipal, 2, ',', '.')." Municipal"; 
			}
			// $ibpt = IBPT::where('uf', $config->UF)->first();

			$obs .= $obsIbpt;
		}

		if(trim($emitente->observacao_padrao_nfe) != ""){
			$obs .= $emitente->observacao_padrao_nfe;
		}

		$stdInfoAdic->infCpl = $obs;
		$infoAdic = $nfe->taginfAdic($stdInfoAdic);

		if($emitente->aut_xml != null){
			$std = new \stdClass();
			$std->CNPJ = preg_replace('/[^0-9]/', '', $emitente->aut_xml);
			$aut = $nfe->tagautXML($std);
		}

		try{
			$nfe->montaNFe();
			$arr = [
				'chave' => $nfe->getChave(),
				'xml' => $nfe->getXML(),
				'numero' => $stdIde->nNF
			];
			return $arr;
		}catch(\Exception $e){
			return [
				'erros_xml' => $nfe->getErrors()
			];
		}

	}

	private function validate_EAN13Barcode($ean)
	{

		$sumEvenIndexes = 0;
		$sumOddIndexes  = 0;

		$eanAsArray = array_map('intval', str_split($ean));

		if(strlen($ean) == 14){
			return true;
		}

		if (!$this->has13Numbers($eanAsArray) ) {
			return false;
		};

		for ($i = 0; $i < count($eanAsArray)-1; $i++) {
			if ($i % 2 === 0) {
				$sumOddIndexes  += $eanAsArray[$i];
			} else {
				$sumEvenIndexes += $eanAsArray[$i];
			}
		}

		$rest = ($sumOddIndexes + (3 * $sumEvenIndexes)) % 10;

		if ($rest !== 0) {
			$rest = 10 - $rest;
		}

		return $rest === $eanAsArray[12];
	}

	private function has13Numbers(array $ean)
	{
		return count($ean) === 13 || count($ean) === 14;
	}

	public function format($number, $dec = 2)
	{
		return number_format((float) $number, $dec, ".", "");
	}

	public function sign($xml){
		return $this->tools->signNFe($xml);
	}

	public function transmitir($signXml, $chave){
		try{
			$idLote = str_pad(100, 15, '0', STR_PAD_LEFT);
			$resp = $this->tools->sefazEnviaLote([$signXml], $idLote, 1);

			$st = new Standardize();
			$std = $st->toStd($resp);
			sleep($this->timeout);
			if ($std->cStat != 103 && $std->cStat != 104) {
				return [
					'erro' => 1,
					'error' => "[$std->cStat] - $std->xMotivo"
				];
			}

			if($std->cStat == 103){
				$recibo = $std->infRec->nRec;
				
				$protocolo = $this->tools->sefazConsultaRecibo($recibo);
				sleep(2);
			}else{
				$protocolo = $resp;
			}
			
			try {
				$xml = Complements::toAuthorize($signXml, $protocolo);
				file_put_contents(public_path('xml_nfe/').$chave.'.xml',$xml);
				
				$resNumero = $std->cStat == 103 ? $std->infRec->nRec : ($std->protNFe->infProt->nProt ?? $std->cStat);
				
				return [
					'erro' => 0,
					'success' => $resNumero
				];
				// $this->printDanfe($xml);
			} catch (\Exception $e) {
				return [
					'erro' => 1,
					'error' => "Erro ao autorizar: " . $e->getMessage(),
					'protocolo' => $st->toArray($protocolo),
					'recibo' => isset($recibo) ? $recibo : null
				];
			}

		} catch(\Exception $e){
			return [
				'erro' => 1,
				'error' => $e->getMessage()
			];
		}
	}

	public function consultar($nfe){
		try {
			
			$this->tools->model('55');

			$chave = $nfe->chave;
			$response = $this->tools->sefazConsultaChave($chave);

			$stdCl = new Standardize($response);
			$arr = $stdCl->toArray();

			if($arr['xMotivo'] == 'Autorizado o uso da NF-e'){
				if($nfe->estado != 'aprovado'){
					$empresa = Empresa::findOrFail($nfe->empresa_id);
					$empresa = __objetoParaEmissao($empresa, $nfe->local_id);

					// $nRec = $arr['protNFe']['infProt']['nProt'];
					$chave = $arr['protNFe']['infProt']['chNFe'];
					$nRec = $nfe->recibo;
					$protocolo = $this->tools->sefazConsultaRecibo($nRec);
					sleep(5);
					$st = new Standardize();
					$std = $st->toStd($protocolo);
					// return $std;
					if($std->protNFe->infProt->cStat == 100){
						$nfe->estado = 'aprovado';

						// $numero = $empresa->numero_ultima_nfe_homologacao;
						// if($empresa->ambiente == 1){
						// 	$numero = $empresa->numero_ultima_nfe_producao;
						// }
						// $nfe->numero = $numero+1;
						$nfe->save();

						if($empresa->ambiente == 1){
							$empresa->numero_ultima_nfe_producao = $nfe->numero;
						}else{
							$empresa->numero_ultima_nfe_homologacao = $nfe->numero;
						}

						$empresa->save();
						$xml = Complements::toAuthorize($nfe->signed_xml, $protocolo);
						file_put_contents(public_path('xml_nfe/').$chave.'.xml', $xml);
						// return $xml;
					}
				}
			}

			return $arr;

		} catch (\Exception $e) {
			return ['erro' => true, 'data' => $e->getMessage(), 'status' => 402];	
		}
	}

	public function correcao($nfe, $correcao){
		try {

			$chave = $nfe->chave;
			$xCorrecao = $correcao;
			$nSeqEvento = $nfe->sequencia_cce+1;
			$response = $this->tools->sefazCCe($chave, $xCorrecao, $nSeqEvento);
			sleep(3);

			$stdCl = new Standardize($response);

			$std = $stdCl->toStd();

			$arr = $stdCl->toArray();

			$json = $stdCl->toJson();

			if ($std->cStat != 128) {
        //TRATAR
			} else {
				$cStat = $std->retEvento->infEvento->cStat;
				if ($cStat == '135' || $cStat == '136') {
					$xml = Complements::toAuthorize($this->tools->lastRequest, $response);
					file_put_contents(public_path('xml_nfe_correcao/').$chave.'.xml', $xml);

					$nfe->sequencia_cce = $nfe->sequencia_cce + 1;
					$nfe->save();
					return $arr;

				} else {
            //houve alguma falha no evento 
					return ['erro' => true, 'data' => $arr, 'status' => 402];
				}
			}    
		} catch (\Exception $e) {
			return ['erro' => true, 'data' => $e->getMessage(), 'status' => 404];
		}
	}

	public function cancelar($nfe, $motivo){
		try {
			
			$chave = $nfe->chave;
			$response = $this->tools->sefazConsultaChave($chave);
			$stdCl = new Standardize($response);
			$arr = $stdCl->toArray();
			sleep(4);
			if(!isset($arr['protNFe'])){
				return ['erro' => true, 'data' => $arr, 'status' => 402];

			}
			$nProt = $arr['protNFe']['infProt']['nProt'];

			$response = $this->tools->sefazCancela($chave, $motivo, $nProt);
			sleep(1);
			$stdCl = new Standardize($response);
			$std = $stdCl->toStd();
			$arr = $stdCl->toArray();
			$json = $stdCl->toJson();

			if ($std->cStat != 128) {
        //TRATAR
			} else {
				$cStat = $std->retEvento->infEvento->cStat;
				if ($cStat == '101' || $cStat == '135' || $cStat == '155' ) {
					$xml = Complements::toAuthorize($this->tools->lastRequest, $response);
					file_put_contents(public_path('xml_nfe_cancelada/').$chave.'.xml', $xml);

					return $arr;
				} else {
					
					return ['erro' => true, 'data' => $arr, 'status' => 402];	
				}
			}    
		} catch (\Exception $e) {
			// echo $e->getMessage();
			return ['erro' => true, 'data' => $e->getMessage(), 'status' => 402];
    //TRATAR
		}
	}


	public function inutilizar($inutil){
		try{

			$this->tools->model($inutil->modelo);

			$nSerie = $inutil->numero_serie;
			$nIni = $inutil->numero_inicial;
			$nFin = $inutil->numero_final;
			$xJust = $inutil->justificativa;
			$response = $this->tools->sefazInutiliza($nSerie, $nIni, $nFin, $xJust);

			$stdCl = new Standardize($response);
			$arr = $stdCl->toArray();
			return $arr;

		} catch (\Exception $e) {
			return ["erro" => true, "data" => $e->getMessage()];
		}
	}

	public function consultaStatus($tpAmb, $uf){
		try{
			$response = $this->tools->sefazStatus($uf, $tpAmb);
			$stdCl = new Standardize($response);
			$arr = $stdCl->toArray();
			return $arr;
		} catch (\Exception $e) {
			echo $e->getMessage();
		}
	}

}