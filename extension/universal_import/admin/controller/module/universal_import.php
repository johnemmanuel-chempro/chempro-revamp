<?php
namespace Opencart\Admin\Controller\Extension\UniversalImport\Module;

use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Box\Spout\Reader\ReaderFactory;
use Box\Spout\Common\Type;

ini_set('memory_limit', -1);
@set_time_limit(3600);

class UniversalImport extends \Opencart\System\Engine\Controller {
	private $error = array();
	private $separators = array(',' => ',', ';' => ';', '|' => '|', '^' => '^', '~' => '~', 'tab' => 'Tab');
	private $import_types = array('product', 'product_update', 'order', 'order_status_update', 'category', 'information', 'manufacturer', 'customer', 'attribute', 'filter', 'review', 'restore');
	private $import_subtypes = array('order' => array('info', 'item'));
	private $identifiers_product = array('model', 'sku', 'upc', 'ean', 'jan', 'isbn', 'mpn', 'name', 'description', 'image', 'product_id');
	private $identifiers_category = array('name', 'code', 'category_id');
	private $identifiers_customer = array('email', 'customer_id');
	private $identifiers_attribute = array('attribute_id', 'attribute_name');
	private $identifiers_manufacturer = array('manufacturer_id', 'name');
	private $identifiers_filter = array('filter_id', 'filter_name');
	private $identifiers_information = array('title');
	private $identifiers_seo_redirect = array();
	private $identifiers_order = array('order_id');
	private $identifiers_order_status = array('order_id');
	private $identifiers_common = array('name');
	private $identifiers_car_shop = array('carshop_list_id');
  
	private $export_types = array('product', 'category', 'information', 'manufacturer', 'customer', 'order', 'attribute', 'review', 'filter', 'backup');
  
  private $module = 'universal_import';
  private $token;
  private $languages;
  private $tool;
  private $univImportModel;
  
  private $start_time = 0;
  
  const CODE = 'universal_import';
  const MODULE = 'universal_import';
  const PREFIX = 'gkd_impexp';
  const MOD_FILE = 'universal_import_pro';
  const LINK = 'module/universal_import';
  const OCID = 27350;
  const EXT_PATH = 'extension/universal_import/';
  
  static $EXT_PATH = '';
  static $MODEL_PATH = 'model_';
  static $LINK = 'module/universal_import';
  static $LINK_SEP = 'module/universal_import/';
  static $ASSET_PATH = 'view/universal_import/';
  static $PROFILE_PATH = DIR_APPLICATION . 'view/universal_import/profiles/';
  static $EXPORT_PROFILE_PATH = DIR_APPLICATION . 'view/universal_import/profiles_export/';
  static $LIBRARY_PATH = DIR_SYSTEM . 'library/';
  static $PREPROC_PATH = DIR_APPLICATION . 'model/gkd_import/transformer/';

  const benchmark = false;
  
  public function __construct($registry) {
		parent::__construct($registry);
    
    if (!defined('GKD_CRON')) {
      $this->token = isset($this->session->data['user_token']) ? 'user_token='.$this->session->data['user_token'] : 'token='.$this->session->data['token'];
    }
    
    $this->load->model('localisation/language');
    $this->languages = $this->model_localisation_language->getLanguages();
    
    foreach ($this->languages as &$language) {
      if (version_compare(VERSION, '2.2', '>=')) {
        $language['image'] = 'language/'.$language['code'].'/'.$language['code'].'.png';
      } else {
        $language['image'] = 'view/image/flags/'. $language['image'];
      }
    }
    
    if (!defined('GKD_UNIV_IMPORT')) {
      define('GKD_UNIV_IMPORT', 1);
    }

    if (version_compare(VERSION, '4', '>=')) {
      self::$LINK = self::EXT_PATH.self::$LINK;
      self::$LINK_SEP = self::$LINK . (version_compare(VERSION, '4', '<') ? '/' : '|');
      self::$EXT_PATH = 'extension/'.self::MODULE.'/';
      self::$MODEL_PATH = 'model_extension_'.self::MODULE.'_';
      self::$ASSET_PATH = '../extension/'.self::MODULE.'/admin/'.self::$ASSET_PATH;
      self::$PROFILE_PATH = DIR_EXTENSION . self::MODULE . '/admin/view/universal_import/profiles/';
      self::$EXPORT_PROFILE_PATH = DIR_EXTENSION . self::MODULE . '/admin/view/universal_import/profiles_export/';
      self::$LIBRARY_PATH = DIR_EXTENSION . self::MODULE . '/system/library/';
      self::$PREPROC_PATH = DIR_EXTENSION . self::MODULE . '/admin/model/gkd_import/transformer/';
    }
    
    defined('_JEXEC') && self::$ASSET_PATH = $data['_asset_path'] = JOOCART_COMPONENT_URL . 'admin/' . self::$ASSET_PATH;
    
    if (version_compare(VERSION, '3', '>=')) {
      $this->load->language(self::$LINK);
    } else {
      $this->language->load(self::$LINK);
    }
    
    $this->load->model(self::$EXT_PATH.'gkd_import/tool');
    $this->tool = $this->{self::$MODEL_PATH.'gkd_import_tool'}->getObject();
    
    $this->load->model(self::$EXT_PATH.'tool/universal_import');
    $this->univImportModel = $this->{self::$MODEL_PATH.'tool_universal_import'};
	}

  public function index() { goto LzdlC; D8EvE: return 0; goto t9EYS; zLhr1: $data["\x70\x72\x65\x66\151\170"] = $UWkhI = self::PREFIX . "\137"; goto BLDqU; Qg8j7: goto JnJRz; goto UxTqB; eTSAg: if (version_compare(VERSION, "\64\x2e\x31", "\x3e\75")) {   goto GdrWb; } goto LjtxI; EcM3_: goto Y2ip6; goto tISSb; DByxi: unlink(DIR_LOGS . "\165\156\x69\x76\x65\162\x73\x61\154\x5f\151\155\x70\157\x72\x74\x5f\x63\x72\157\156\x2e\x6c\157\147"); goto yY0Ld; IxpB5: jmPSq: goto nUlCO; oiaPB: f1Ckh: goto Kjyi3; tlX0G: goto wig5K; goto gMP6u; JzP_g: $data["\154\141\x6e\147\165\141\147\x65\x73"] = $this->languages; goto FqQ0a; d9azW: $L3AS3 = str_replace(array("\x76\151\145\x77\57\152\141\x76\x61\x73\x63\x72\x69\160\x74\57\x6a\161\x75\x65\x72\171\x2f\x6a\161\165\145\x72\171\55\61\x2e\66\x2e\x31\56\x6d\151\x6e\x2e\152\163", "\x76\x69\145\x77\x2f\x6a\141\166\x61\163\143\162\151\x70\164\x2f\x6a\x71\165\x65\x72\x79\57\152\161\x75\145\162\171\55\x31\56\x37\56\x31\x2e\x6d\151\x6e\x2e\x6a\163"), "\150\x74\164\x70\163\72\x2f\57\141\152\x61\x78\x2e\x67\157\157\147\154\x65\141\x70\x69\x73\x2e\x63\157\x6d\x2f\x61\x6a\x61\170\x2f\x6c\151\x62\163\57\152\161\165\x65\162\x79\57\62\56\62\x2e\x34\57\152\x71\x75\x65\x72\x79\56\x6d\151\156\56\x6a\x73", $this->render()); goto hq4Tn; oZb13: goto NSF3Y; goto nb1S9; BNv9y: z8p_W: goto MwTET; lrTnb: nNuvK: goto dISJi; DtxUD: FzGVX: goto ZS_gE; eJiCO: $data["\143\154\151\x5f\154\157\x67"] = $this->readLogFile($D1FzH, 10000); goto JRWqb; gf0hW: sKWVG: goto zSg0z; cf4Oj: $data["\150\x65\141\144\145\162"] = $this->load->controller("\x63\157\x6d\x6d\x6f\x6e\57\x68\x65\x61\x64\x65\x72"); goto M98Ii; lIFVm: h0wsN: goto Uyr4M; Zb_Sk: $data["\163\164\x79\154\x65\x5f\x73\143\157\x70\145\144"] = file_get_contents(self::$ASSET_PATH . "\x62\157\157\164\163\x74\x72\141\160\x2e\155\151\156\x2e\143\163\x73"); goto NRRLj; psav3: $mby04 = $this->url->link("\145\170\164\145\x6e\163\x69\x6f\x6e\x2f\x6d\x6f\x64\x75\x6c\145", $this->token, "\x53\x53\x4c"); goto ZcmdP; HOLAL: faIsm: goto iOz1C; R5cd4: SmmXP: goto LM0ZC; bBFz9: mkdir(DIR_CACHE . "\165\x6e\151\x76\x65\x72\163\141\x6c\137\151\x6d\x70\x6f\x72\164", 0755, true); goto qcjiP; fs80j: $T92qZ = ''; goto B7dlw; T9dyj: otT6f: goto Qx6oo; CSGJQ: RoJEk: goto msYi6; lSpFA: $this->data =& $data; goto Rwixu; aFCzS: if (empty($data["\x65\162\162\157\x72"])) {   goto r8LMA; } goto icMF7; XfrWZ: $gN0ax = $this->model_setting_store->getStores(); goto M3yMs; cfpNe: $this->response->redirect($this->url->link(self::$LINK, $this->token, "\x53\123\114")); goto AKw2L; gh3M7: $kMIn9 = isset($this->request->get["\x72\145\x66\x72\x65\163\x68"]) ? 1 : rand(1, 12) == 2; goto LPqT8; b0LCL: QDqYA: goto tlX0G; nWuRF: fXTLL: goto F3MnN; Wql2W: $this->redirect($this->url->link(self::$LINK, $this->token, "\123\x53\114")); goto k2YFS; bEXBx: $data["\x6d\157\144\165\x6c\145\x5f\x74\x79\x70\x65"] = "\166\161\155\157\144"; goto Y3UM9; fx6dF: $this->session->data["\x73\x75\143\143\x65\163\x73"] = $oPW9b["\x73\165\x63\143\145\x73\x73"]; goto mnyZz; tyIxx: S3iBj: goto JzP_g; I40KS: $data["\143\141\x74\x65\x67\157\162\151\x65\x73"] = array(); goto gNfn0; cciIE: goto yuaiR; goto AzbYT; PFAFn: goto HWj91; goto o6k5t; LzdlC: $data["\137\x69\155\x67\137\x70\x61\164\x68"] = self::$ASSET_PATH . "\x69\155\147\57"; goto UWiuC; gUcBr: goto rR44w; goto n8nq8; Exu3W: goto M1PSK; goto HOLAL; mMvPL: if (!glob(DIR_CACHE . "\x75\x6e\151\166\x65\162\163\141\x6c\137\151\155\160\157\162\x74\x2f\x2a")) {   goto S3iBj; } goto C8KGS; OoK23: if ($kMIn9) {   goto KKhnd; } goto FLscY; dLIaI: $this->load->model("\x73\145\x74\x74\151\x6e\147\57\x65\x78\164\145\156\x73\x69\157\x6e"); goto elNyn; nUlCO: $this->response->redirect($this->url->link(self::LINK, $this->token, "\123\x53\114")); goto sX54Y; CcUH9: R0QNh: goto X0ARj; AoOal: if (defined("\x44\x49\x52\137\105\x58\x54\x45\116\123\111\x4f\116") && is_file(DIR_EXTENSION . self::MODULE . "\x2f\166\161\155\157\x64\57" . $gGxwv . "\56\170\155\154")) {   goto y_ox7; } goto i0RTN; RruPP: goto sKWVG; goto Fm_1S; gfwcL: sfMyA: goto ANm4b; UFyhC: if (!$this->request->post["\154\151\x63\x5f\156\x75\155\142\145\162"] || strlen(trim($this->request->post["\154\151\143\137\x6e\165\x6d\x62\145\162"])) != 17) {   goto tB2b_; } goto nSO1R; NZW0q: Taqnj: goto SXfbC; zTCVw: OwkGR: goto AQPb9; U31mo: goto H2x6X; goto JFXx6; t96lt: QVHjQ: goto EFHEk; nj1LZ: $data["\x69\x6d\160\x6f\162\164\x5f\x65\170\164\x65\156\x73\x69\157\156\x73"] = array("\x63\x73\166", "\170\155\x6c", "\x78\154\163", "\x78\154\x73\170", "\152\x73\157\156", "\157\144\163", "\x74\170\164", "\x74\163\166"); goto t1V9t; flBvU: $this->load->model("\x73\145\x74\x74\x69\x6e\147\57\x65\x78\164\x65\x6e\x73\151\x6f\156"); goto CiXSw; rNPE5: mVnSN: goto cY3M_; zSg0z: goto iLU_Q; goto ulvir; v2Phw: $data["\x63\x6f\154\165\155\x6e\x5f\154\145\x66\164"] = ''; goto OBnJ3; muUM9: AQi4L: goto b0LCL; uk8W5: $this->document->setTitle(strip_tags($this->language->get("\x68\145\141\x64\151\156\x67\137\x74\151\164\154\145"))); goto ZHjZK; LRHP_: $data["\145\x78\160\157\x72\164\137\x65\170\164\x65\156\163\151\157\156\163"] = array("\x63\163\x76", "\x78\x6d\x6c", "\170\x6c\163\170", "\152\163\157\x6e", "\157\144\163", "\164\170\x74", "\164\163\x76"); goto FL3Ke; YQMR8: foreach ($this->import_types as $ffwlX) {   goto sc9Zn;   HVu83:   GyoPE:   goto jl8wI;   jl8wI:   hyIqX:   goto Xw18P;   GxPrB:   BxY_e:   goto HVu83;   fMl2i:   foreach ($Uxpho as $D1FzH) {  $data["\160\162\157\x66\x69\154\x65\x73"][] = array("\x6e\x61\155\145" => basename($D1FzH, "\56\143\x66\x67"), "\164\x79\x70\145" => $ffwlX);  cfY1o:   }   goto GxPrB;   sc9Zn:   $Uxpho = glob(self::$PROFILE_PATH . $ffwlX . "\x2f\52\x2e\143\146\147");   goto YovTx;   YovTx:   if (!$Uxpho) {  goto GyoPE;   }   goto fMl2i;   Xw18P: } goto hXrZb; dXrcM: CSWzY: goto lVzQe; qBSJH: $UejGk++; goto sXGqQ; JM1KO: $mCm0e = $mCm0e / 1024; goto qBSJH; oMCHk: ZUw1_: goto v3By1; lwtih: vXhJd: goto cAWKS; tRggH: peZwj: goto Yp_TG; SGVNI: goto xoWwu; goto AlcA2; IYiel: goto Taqnj; goto kmlcS; M9clL: goto NxDW4; goto FRVVv; RZbKS: $this->document->addStyle(self::$ASSET_PATH . "\x61\x77\145\x73\x6f\x6d\145\57\143\x73\x73\57\146\x6f\x6e\164\55\141\x77\145\163\x6f\155\145\56\155\x69\x6e\56\x63\163\x73"); goto Zb_Sk; yM68z: WQ00i: goto v2Phw; vAu8r: oeuK0: goto mjHMA; JiB4Q: goto u8lxy; goto bJgdj; Ojx2j: $this->model_setting_setting->editSetting(self::PREFIX, $_POST, $Lf2qF); goto rXpa1; ZHjZK: $data["\144\145\155\x6f\x5f\155\157\x64\x65"] = !$this->user->hasPermission("\155\157\x64\151\146\171", self::$LINK); goto OR_hF; bhd3H: SCmO8: goto enMyW; EBEQq: $hmtZW = curl_init(); goto iSs3b; bmVtj: $this->config->set("\164\145\x6d\x70\x6c\x61\x74\x65\x5f\145\x6e\147\x69\x6e\x65", "\x74\145\x6d\160\x6c\141\x74\x65"); goto i8KoM; nJkXG: KVvGE: goto AB93K; tISSb: fOHi8: goto BNv9y; LN2m_: F7leC: goto KR19A; DVBW2: goto vXhJd; goto Oy_b2; rD9AM: goto bM7hS; goto gam0a; LV1Sn: $kMIn9 = false; goto SFdjT; KTEBU: $this->document->addStyle(self::$ASSET_PATH . "\141\x77\145\163\157\x6d\x65\57\143\163\163\57\x66\x6f\156\164\x2d\x61\x77\x65\163\x6f\x6d\x65\x2e\x6d\x69\156\x2e\143\163\x73"); goto x5bRI; nnzua: bYxCK: goto D8EvE; Awxsk: yuaiR: goto kpzzs; ZgTH3: goto oeuK0; goto mRGer; jg77r: goto WaDVC; goto PFAFn; CbmVq: goto vJjOA; goto RZbLZ; fVGYi: goto pF5Dh; goto FrX3M; C0IZa: if (!($mCm0e / 1024 > 1)) {   goto SmmXP; } goto JM1KO; PPAO_: wig5K: goto BOZDb; VLLsT: $data["\x63\157\x6c\165\155\x6e\137\154\x65\146\x74"] = ''; goto lSpFA; F_TJ8: goto c2zDh; goto Lkp5F; zzWT5: NSF3Y: goto fy0ZT; mUFYT: goto aGIYP; goto wZIKW; ErzcL: $this->load->model("\x73\x65\164\x74\x69\156\147\57\x73\x65\164\164\x69\156\147"); goto baDle; UvoIu: $this->document->addScript(self::$ASSET_PATH . "\x70\162\145\164\164\x79\103\x68\x65\143\153\x61\142\154\x65\x2e\x6a\163"); goto bHW46; i0MaH: Q7E1n: goto LAcdH; tr4dU: goto ahhud; goto xnH5N; UWiuC: $data["\137\x6c\141\156\147\165\x61\x67\145"] =& $this->language; goto S5qmT; bAzlQ: $data["\163\145\160\141\162\141\164\157\162\x73"] = $this->separators; goto zLhr1; ONRZV: goto lwhag; goto Sb8Y8; UZ6CR: tVVFv: goto kjCPK; Kjyi3: goto uslt2; goto u_C8Q; Tz5IL: $v8yn8 = $this->model_catalog_category->getCategories(array()); goto I40KS; Ub9JJ: v7fM5: goto kRoNy; Orirv: NBhCK: goto GVUe1; z7GA9: goto dIeod; goto CSGJQ; u_C8Q: DScjT: goto bmVtj; yBLAl: goto Xh0m8; goto jiDWB; A0IJH: ry9Wx: goto W4y7m; Y3UM9: pHA_3: goto jhPUX; WB_ms: $this->document->addScript(self::$ASSET_PATH . "\x62\x6f\x6f\164\163\x74\x72\x61\x70\56\x6d\151\156\56\x6a\x73"); goto vAu8r; e0a3K: goto y0Ge3; goto z9q_w; jVjNb: goto b56La; goto dP8Qv; gfhuD: usort($data["\x65\170\x70\157\162\x74\137\x70\x72\x6f\146\151\x6c\x65\163"], function ($yqsru, $ARSWl) {   return strcasecmp($yqsru["\x6e\141\x6d\145"], $ARSWl["\156\x61\155\x65"]); }); goto DrXTw; J20e9: $data["\x69\156\x73\x74\x61\x6c\x6c\x65\144\137\155\157\x64\x75\154\145\x73"] = $IgAUl->getInstalled("\x6d\157\144\x75\154\x65"); goto DAFct; bVd0p: PKvjB: goto ErzcL; S64Br: VyW7f: goto dUDZ4; DxU92: goto HVcvU; goto C021f; PLJhs: hthaO: goto IwGcd; Pvvd_: KKhnd: goto dNLwh; TYuFH: $data["\x73\x74\x6f\x72\x65\x5f\x69\x64"] = $Lf2qF = (int) $this->request->get["\163\164\x6f\162\x65\137\x69\x64"]; goto YNKTS; CO69w: goto Owqly; goto PLJhs; XG7sr: if (!version_compare(VERSION, 3, "\76\75")) {   goto RoJEk; } goto z7GA9; zA1bY: foreach (array("\x73\165\143\x63\145\163\x73", "\145\162\x72\157\x72", "\151\156\x66\x6f", "\x77\x61\162\156\151\156\147") as $y5U3Y) {   goto HBZR0;   jAG24:   oIreo:   goto DGWQc;   edjd8:   goto VftB1;   goto wwnes;   wMWl8:   $data[$y5U3Y] = $this->session->data[$y5U3Y];   goto HIr_1;   HBZR0:   if (isset($this->session->data[$y5U3Y])) {  goto EjqJh;   }   goto B48Xg;   wwnes:   EjqJh:   goto wMWl8;   eQHeC:   VftB1:   goto jAG24;   HIr_1:   unset($this->session->data[$y5U3Y]);   goto eQHeC;   B48Xg:   $data[$y5U3Y] = '';   goto edjd8;   DGWQc: } goto r8cgD; NBzNh: $this->load->model("\143\141\x74\141\154\x6f\x67\x2f\146\x69\154\x74\x65\162"); goto eTSAg; M1cK3: if (!version_compare(VERSION, "\x32", "\76\75")) {   goto hosCV; } goto Im20L; Yf13l: $data["\x69\x6e\x73\x74\141\x6c\x6c\145\144\x5f\155\157\x64\x75\154\145\x73"] = $IgAUl->getInstalled("\x6d\157\144\x75\x6c\145"); goto jVjNb; gsThn: M1PSK: goto syXJm; D7fak: $D1FzH = DIR_LOGS . "\x75\x6e\x69\166\x65\162\163\141\154\137\x69\155\x70\x6f\x72\164\137\143\x72\157\x6e\x2e\x6c\157\x67"; goto Wv50E; ze3cc: $this->redirect($this->url->link(self::$LINK, $this->token . $T92qZ, "\x53\x53\x4c")); goto x1bwp; FsuqL: $oPW9b = (array) @json_decode($GvYU_); goto GrhHe; JusxA: xaJzI: goto lwtih; sXJqE: ugQJ2: goto oMCHk; kNacx: $gGxwv = "\165\156\x69\166\145\162\x73\141\x6c\x5f\151\x6d\160\x6f\162\164\x5f\160\x72\157"; goto AoOal; DcASk: if (!empty($data["\x6c\x69\143\x65\x6e\x73\x65\x5f\x69\156\146\157"]["\x77\x65\142\163\151\x74\145"]) && strpos($_SERVER["\x48\x54\124\120\137\110\x4f\123\124"], $data["\x6c\151\143\145\x6e\x73\145\x5f\x69\156\146\157"]["\x77\x65\142\x73\151\x74\145"]) !== false) {   goto DRiIq; } goto TiMuq; rszH9: $data["\x62\165\164\x74\157\x6e\137\143\141\x6e\143\145\x6c"] = $this->language->get("\142\x75\x74\164\x6f\156\x5f\143\x61\156\x63\145\x6c"); goto HEft1; M3yMs: foreach ($gN0ax as $U41_4) {   $data["\163\164\157\x72\145\x73"][] = array("\163\164\157\x72\145\x5f\x69\144" => $U41_4["\163\x74\x6f\x72\x65\137\x69\144"], "\156\141\x6d\145" => $U41_4["\x6e\x61\155\x65"]);   d1aGu: } goto IbZXC; ub4z1: fsJHu: goto tEhd9; lnee4: BaMNw: goto zA1bY; J1Vtb: goto fi8KL; goto UzSCg; dJhi_: ZUHkM: goto RKau5; ANm4b: e942D: goto nwxS4; EPrTJ: goto yNxiU; goto Yz6i7; ACFfX: curl_setopt($hmtZW, CURLOPT_POSTFIELDS, http_build_query(array("\x73\156" => $this->request->post["\154\x69\x63\x5f\x6e\165\x6d\142\145\162"], "\164\x77" => !empty($this->request->post["\x6c\151\x63\x5f\x74\x65\163\164"]), "\x69\160" => isset($_SERVER["\123\105\x52\x56\x45\122\x5f\101\x44\104\x52"]) ? $_SERVER["\x53\105\x52\x56\105\122\137\101\x44\x44\x52"] : '', "\x6d\144" => self::MODULE, "\x77\163" => HTTP_SERVER, "\x72\146" => $kMIn9))); goto JW5_o; Q2qwC: if (version_compare(VERSION, "\64", "\76\x3d")) {   goto owGmm; } goto ysFRJ; n8nq8: ZR7YW: goto g0Li7; KmWu0: $data["\117\x43\x49\104"] = self::OCID; goto HkrYd; FAm3F: $data["\155\x6f\x64\165\154\145\x5f\164\171\160\145"] = "\x6f\143\x6d\x6f\144"; goto nJkXG; g6RH1: ax3DL: goto fENia; BLDqU: $Uz6uj = array($UWkhI . "\142\x61\x74\x63\150\137\x69\x6d\160", $UWkhI . "\x62\141\x74\x63\x68\137\x65\x78\x70", $UWkhI . "\x73\154\145\x65\160", $UWkhI . "\143\x61\x63\x68\x65\x5f\x64\145\x6c\141\171", $UWkhI . "\143\162\157\x6e\x5f\153\145\171", $UWkhI . "\x63\x72\157\x6e\137\154\x6f\x67", $UWkhI . "\162\145\160\x6f\x72\x74\x5f\145\155\x61\151\x6c", $UWkhI . "\x64\x65\146\141\165\x6c\x74\137\154\x61\142\x65\154"); goto V8N7N; XbQkF: HWj91: goto lIFVm; X_YRm: pXJzG: goto qJWAK; zlpkm: $this->load->model("\145\x78\x74\145\156\x73\x69\157\156\57\145\x78\164\x65\x6e\x73\x69\x6f\156"); goto v1YdA; NjdOI: usort($data["\160\x72\157\x66\x69\x6c\x65\163"], function ($yqsru, $ARSWl) {   return strcasecmp($yqsru["\x6e\141\x6d\145"], $ARSWl["\156\141\x6d\145"]); }); goto T6xVD; kcf2Y: ne10O: goto Duz1f; pg3mh: Dkal0: goto MXtrm; pHdUa: goto h0wsN; goto pU1x6; CP4gG: $this->document->addStyle(self::$ASSET_PATH . "\x67\x6b\x64\x2d\x74\x68\145\155\145\x2e\143\x73\163"); goto ef1B2; pt3Aa: $data["\164\145\170\x74\137\144\151\163\141\x62\154\145\144"] = $this->language->get("\164\x65\x78\x74\x5f\x64\x69\x73\x61\x62\154\x65\144"); goto yG0oB; s9bed: $this->data =& $data; goto M9clL; N1wF3: goto aGIYP; goto F_TJ8; jwdqG: curl_setopt($hmtZW, CURLOPT_URL, "\150\164\164\x70\x73\72\x2f\57\147\145\145\x6b\x6f\x64\x65\166\x2e\143\x6f\155\57\x6c\x69\x63\x65\x6e\163\145\56\160\150\x70"); goto X_LTe; sX54Y: goto fOHi8; goto LlmUP; cNaW1: goto e_T_g; goto hXyFl; sksH7: goto frHiO; goto z5JLm; ZK2T9: $data["\x66\157\157\x74\145\162"] = $this->load->controller("\143\157\x6d\x6d\x6f\156\x2f\x66\x6f\157\164\x65\x72"); goto AOftb; zy8cc: $data["\x6d\x6f\144\x75\154\145\x5f\166\x65\x72\x73\151\x6f\156"] = simplexml_load_file(DIR_SYSTEM . "\x2e\x2e\x2f\163\x79\163\x74\145\x6d\57" . $gGxwv . "\56\x6f\143\x6d\x6f\x64\x2e\x78\155\154")->version; goto FAm3F; mjHMA: goto sc2v2; goto BeP5F; kmesa: owGmm: goto dLIaI; fdqTA: goto JJqsH; goto DBlSx; L97dz: goto kCCw5; goto xtcKc; Sk17B: goto Dkal0; goto E1vXl; x1UEX: $this->load->model("\143\x61\164\x61\154\x6f\147\x2f\146\x69\154\x74\x65\x72\x5f\147\x72\x6f\x75\160"); goto yE3Sm; zTAAG: foreach ($zN8UY as $xoYNL) {   $data["\x69\x6e\x73\164\x61\x6c\x6c\145\144\x5f\x6d\157\144\165\154\x65\x73"][] = $xoYNL["\143\157\x64\145"];   Mgv4l: } goto YydQT; EcsGw: $data["\x70\162\157\x66\151\x6c\x65\x73"] = array(); goto YQMR8; bVcZ2: $data["\117\103\x5f\126\x32"] = version_compare(VERSION, "\62", "\76\75"); goto KmWu0; h1iii: EC1YK: goto HBjZu; hXrZb: LatqZ: goto NjdOI; N9rJG: A4f_w: goto ACFfX; nwxS4: natsort($data["\151\x6d\x70\x6f\162\x74\137\164\162\141\x6e\x73\x66\157\162\155\145\x72\163"]); goto EcsGw; fENia: $this->model_setting_setting->editSetting(md5(HTTP_SERVER . self::MODULE), array(md5(HTTP_SERVER . self::MODULE) => $oPW9b["\x69\x6e\146\157"])); goto R_9Uk; ywyEA: cVgmm: goto fQfpM; nSO1R: goto itW6K; goto oM16z; oZrvd: curl_setopt($hmtZW, CURLOPT_USERAGENT, "\x4d\x6f\172\x69\x6c\154\x61\57\x35\x2e\x30\40\x28\x57\151\x6e\x64\x6f\x77\x73\x20\116\x54\x20\x31\60\x2e\60\73\x20\127\x4f\x57\x36\64\51\x20\x41\x70\160\154\x65\127\x65\x62\113\151\164\x2f\x35\x33\67\56\x33\66\40\50\x4b\x48\x54\115\x4c\x2c\x20\x6c\151\153\x65\x20\107\x65\143\x6b\x6f\51\x20\103\x68\162\x6f\x6d\145\x2f\65\x31\56\60\x2e\x32\67\x30\64\x2e\x31\60\x33\x20\123\x61\x66\141\162\x69\x2f\x35\63\x37\56\63\66"); goto Sk17B; EFHEk: if (!version_compare(VERSION, 4, "\x3e\75")) {   goto nNuvK; } goto QQmms; uh3yC: GKkZY: goto NBzNh; IBxjb: if (!$kMIn9 || isset($this->request->get["\x72\x65\x66\162\x65\163\x68"])) {   goto d015P; } goto yBLAl; Q31OL: $this->response->redirect($this->url->link(self::$LINK, $this->token, "\x53\x53\x4c")); goto o5rZz; fa4HD: q3mXM: goto J7o4t; m2MTI: pF5Dh: goto aFCzS; cY3M_: $this->db_tables(); goto Xor5N; LPqT8: goto vRceA; goto R9Tvu; j51th: goto MGEfU; goto A0IJH; aaB7k: Tktvl: goto jg77r; pU1x6: EdVP2: goto gWTPG; Vv1zT: lwhag: goto cciIE; zUkaU: u1EpW: goto mX4LA; nvBya: if (empty($oPW9b["\163\165\x63\x63\145\163\x73"])) {   goto B_J3u; } goto sCIvV; lw3iw: $this->load->model("\163\145\x74\x74\151\156\147\57\163\x65\x74\x74\x69\x6e\147"); goto e0a3K; U2tQT: $fLHzC = $this->model_catalog_filter->getFilters(array()); goto PPnfp; GsmTt: goto QVHjQ; goto m2MTI; aRuog: $this->response->setOutput($this->load->view("\x74\x6f\x6f\x6c\x2f\147\153\144\x5f\x6c\151\143\x65\x6e\x73\145", $data)); goto hffda; tAhUu: goto vaALZ; goto N9rJG; dP8Qv: fqUA2: goto zlpkm; mlkeM: $this->model_setting_setting->deleteSetting(md5(HTTP_SERVER . self::MODULE)); goto R2T4a; V3AGR: goto z8p_W; goto F0sSX; et10u: $this->document->addStyle(self::$ASSET_PATH . "\163\145\154\x65\x63\164\x69\172\x65\56\x62\x6f\157\164\163\x74\162\141\x70\63\x2e\143\163\163"); goto UPV9c; kpzzs: $data["\146\151\154\x74\145\162\x5f\x67\x72\x6f\x75\x70\163"][''] = ''; goto lELAf; Upiqx: t0jZR: goto kV5yn; Nq108: $mby04 = $this->url->link("\155\x61\x72\153\145\x74\x70\x6c\141\x63\145\x2f\x65\x78\x74\145\156\163\151\x6f\x6e", "\x74\171\x70\145\75\155\x6f\144\165\x6c\x65\46" . $this->token, "\123\x53\x4c"); goto h1iii; GVUe1: if (is_writable(self::$PROFILE_PATH)) {   goto boLE_; } goto MAJcB; C8KGS: foreach (glob(DIR_CACHE . "\165\156\x69\x76\x65\162\163\141\154\x5f\151\155\x70\x6f\162\x74\57\x2a") as $D1FzH) {   goto O3Mv9;   DJdWK:   df5Ox:   goto piklN;   O3Mv9:   if (!(is_file($D1FzH) && filemtime($D1FzH) < time() - ($this->config->get("\x67\x6b\x64\x5f\x69\x6d\160\145\170\160\x5f\x63\x61\x63\150\x65\x5f\144\145\154\141\x79") ? $this->config->get("\147\x6b\x64\x5f\151\x6d\160\x65\170\x70\137\x63\x61\x63\150\x65\x5f\x64\x65\154\141\x79") : 24) * 3600)) {  goto eBnQc;   }   goto etf2R;   UsH39:   eBnQc:   goto DJdWK;   etf2R:   @unlink($D1FzH);   goto UsH39;   piklN: } goto aMjwD; TVI7K: $data["\x69\155\160\x6f\x72\x74\x5f\x73\165\x62\x74\171\x70\145\163"] = $this->import_subtypes; goto MtPcS; mDY2w: OKEPI: goto JUKrN; fjtY4: if (empty($oPW9b["\x73\165\x63\143\x65\x73\x73"])) {   goto UqWr3; } goto rGKbM; wxLq2: $data["\143\x6f\154\x75\155\156\x5f\x6c\x65\x66\x74"] = $this->load->controller("\143\x6f\155\x6d\x6f\x6e\57\x63\157\154\x75\x6d\x6e\x5f\x6c\145\x66\x74"); goto rFEnv; F0sSX: goto imG3F; goto muUM9; ohn9e: WaDVC: goto uUGCY; mX4LA: $data["\x68\x65\x61\144\151\x6e\147\137\x74\x69\164\x6c\145"] = strip_tags($this->language->get("\150\x65\x61\144\151\156\147\137\164\x69\x74\x6c\145")); goto Ko4oq; CF68i: $Ezf6b = $this->config->get(md5(HTTP_SERVER . self::MODULE)); goto BWnN8; g0Li7: $this->request->server["\x52\105\121\125\105\x53\124\137\115\x45\x54\x48\x4f\104"] = "\120\x4f\x53\x54"; goto EcfSi; UzSCg: wmyVJ: goto by6gI; qcjiP: K2czz: goto mMvPL; ixSBq: $Q3z97 = $this->model_catalog_filter->getGroups(array()); goto Vv1zT; gWTPG: goto Ozol2; goto xyIk9; xnH5N: gy0UK: goto hmr2n; v_pRf: foreach ($qtFDs->rows as $m4bjA) {   goto OZfl7;   btPUu:   TdFhJ:   goto ZMery;   BCxuy:   ubU77:   goto nR6Cm;   fjNPW:   $this->config->set($m4bjA["\153\x65\x79"], unserialize($m4bjA["\x76\x61\154\x75\145"]));   goto IvBTc;   OZfl7:   if (!$m4bjA["\x73\145\x72\151\x61\154\151\172\145\x64"]) {  goto ubU77;   }   goto fjNPW;   P4SC3:   rjRwv:   goto btPUu;   nR6Cm:   $this->config->set($m4bjA["\x6b\145\171"], $m4bjA["\166\x61\x6c\x75\145"]);   goto P4SC3;   IvBTc:   goto rjRwv;   goto BCxuy;   ZMery: } goto zTCVw; oU8Tl: $this->response->setOutput($this->load->view("\x6d\x6f\x64\165\x6c\145\57\165\156\151\x76\145\162\163\141\154\137\151\x6d\160\157\162\164", $data)); goto X_q_y; jZUYP: goto W9O5y; goto mDY2w; fQfpM: $GvYU_ = curl_exec($hmtZW); goto p69cq; XXwBD: TlGrc: goto DY5Zo; r8cgD: rWPxu: goto wblEb; hbdnN: ZYRX8: goto v5265; OBnJ3: goto xkLM6; goto HH172; yE3Sm: $Q3z97 = $this->model_catalog_filter_group->getFilterGroups(array()); goto Awxsk; Y2U6D: frHiO: goto wxLq2; Y2S6R: goto grxUj; goto H81rf; FqQ0a: $this->load->model("\163\x65\x74\164\151\156\x67\x2f\163\x74\x6f\162\x65"); goto Tr6Sv; V8N7N: foreach ($Uz6uj as $cjmS2) {   goto Ln4fT;   XBOit:   M3Qe_:   goto zS2EN;   Qql4r:   $data[$cjmS2] = $this->request->post[$cjmS2];   goto Kd9qD;   Kd9qD:   foiUN:   goto XBOit;   X1_T5:   R1PL4:   goto Qql4r;   APh55:   $data[$cjmS2] = $this->config->get($cjmS2);   goto LUbxH;   LUbxH:   goto foiUN;   goto X1_T5;   Ln4fT:   if (isset($this->request->post[$cjmS2])) {  goto R1PL4;   }   goto APh55;   zS2EN: } goto eZ7oQ; Qe_jq: $this->load->model("\163\145\x74\164\x69\x6e\147\x2f\145\170\x74\145\x6e\x73\x69\x6f\x6e"); goto OHBEf; HBjZu: $data["\x62\x72\145\141\144\x63\x72\x75\155\x62\x73"][] = array("\x74\145\x78\164" => $this->language->get("\x74\x65\170\164\137\155\157\x64\x75\x6c\145"), "\150\x72\145\x66" => $mby04, "\x73\145\160\141\x72\x61\164\x6f\162" => "\40\72\72\40"); goto Yn5gt; kV5yn: curl_setopt($hmtZW, CURLOPT_POST, 1); goto r3F1T; isYU6: $data["\x73\x74\157\162\x65\x5f\x69\144"] = $Lf2qF = 0; goto buOdq; MAcVt: $data["\163\x74\x79\154\x65\x5f\x73\x63\x6f\x70\145\x64"] = file_get_contents(self::$ASSET_PATH . "\x62\157\x6f\164\163\x74\162\141\160\x2e\155\151\156\56\143\163\x73"); goto nk6lY; yG0oB: $data["\151\x6d\x70\157\x72\164\x5f\x65\x78\164\145\156\163\151\x6f\156\163"] = array("\143\x73\166", "\x78\x6d\154", "\170\154\x73\170", "\152\163\157\x6e", "\157\144\163", "\164\x78\164", "\164\x73\166"); goto LRHP_; nI7Le: boLE_: goto tr4dU; zUARh: sc2v2: goto uk8W5; IbZXC: b4uUl: goto isYU6; ZpWAA: goto yaZqM; goto ywyEA; bJgdj: Owqly: goto iyafZ; ILuMW: goto v7fM5; goto kcf2Y; UbtGR: goto OKEPI; goto pg3mh; s97oL: $this->document->addScript(self::$ASSET_PATH . "\146\151\x6c\145\x2d\x75\x70\154\x6f\x61\x64\x2f\x6a\161\165\x65\x72\171\x2e\146\x69\154\145\165\160\154\157\x61\x64\56\x6a\163"); goto jzbgQ; SjKfM: n624J: goto ynEIm; LlmUP: x0s8t: goto mUFYT; kmlcS: xkLM6: goto s9bed; icMF7: goto fsJHu; goto R3PZs; gNfn0: foreach ($v8yn8 as $Gniu4) {   $data["\143\141\164\x65\x67\157\x72\x69\145\163"][$Gniu4["\143\x61\x74\145\x67\x6f\162\171\137\x69\144"]] = $Gniu4["\156\141\x6d\145"];   zNDgs: } goto uh3yC; nk6lY: $data["\x73\x74\171\x6c\145\x5f\x73\x63\157\160\145\144"] .= str_replace("\151\155\x67\57", self::$ASSET_PATH . "\x69\155\x67\57", file_get_contents(self::$ASSET_PATH . "\147\153\144\55\x74\150\145\x6d\145\x2e\x63\x73\163")); goto H7oQA; rXpa1: $this->session->data["\x73\x75\x63\x63\145\163\x73"] = $this->language->get("\x74\145\x78\x74\137\163\165\143\x63\145\163\x73"); goto fs80j; DqXUV: goto AQi4L; goto rcrDe; k46CO: $this->template = "\164\x6f\157\x6c\57\x67\x6b\x64\x5f\x6c\151\143\x65\x6e\163\145\x2e\x74\160\x6c"; goto EcM3_; CiXSw: $IgAUl = $this->model_setting_extension; goto Yf13l; tECuT: Ob4ey: goto hY35E; Ou4Aa: cdKKN: goto Qd1Bg; mnyZz: goto ZYRX8; goto hbdnN; eyLsb: UqWr3: goto hX9xh; FoWx1: grxUj: goto OoK23; iT_L7: goto XYe2v; goto XbQkF; lMw6r: goto KuVBd; goto Fu3R8; FxHun: if (!$kMIn9) {   goto faIsm; } goto Exu3W; wHsbr: goto TlGrc; goto IxpB5; tAMqW: $data["\146\157\157\164\x65\162"] = $this->load->controller("\143\157\x6d\x6d\157\x6e\57\146\x6f\x6f\164\145\162"); goto GsmTt; Sb8Y8: eLz4K: goto ixSBq; Xv3IE: $T92qZ = "\x26\x73\164\x6f\162\x65\137\151\144\75" . $Lf2qF; goto Ihvhz; Dekj8: $data["\x65\162\162\157\x72"] = $oPW9b["\145\x72\x72\x6f\x72"]; goto RT4V2; F1lMy: $eJEu9->addPath("\x65\x78\x74\x65\x6e\x73\151\x6f\156\x2f\165\156\151\166\145\x72\163\x61\154\137\x69\155\160\157\x72\164", DIR_EXTENSION . self::MODULE . "\57\x61\x64\155\x69\x6e\x2f\x76\151\x65\x77\57\x74\x65\155\160\x6c\141\x74\145\57"); goto nHN6H; rFEnv: goto BUV62; goto tRggH; R9Tvu: JvUeH: goto RruPP; fy0ZT: KuVBd: goto IGXbN; PaYDn: $data["\162\157\x75\x74\x65\x5f\163\145\160"] = version_compare(VERSION, "\64", "\x3c") ? "\57" : "\x7c"; goto nCBe9; X80u1: $data["\x61\x73\163\145\164\137\160\141\164\150"] = self::$ASSET_PATH; goto nxjNM; LUFEQ: if ($this->request->server["\x52\x45\121\x55\105\123\x54\137\x4d\105\124\x48\117\x44"] == "\120\117\123\x54" && isset($this->request->post["\154\151\x63\x5f\156\x75\x6d\142\x65\x72"])) {   goto pi8Ip; } goto E5gbu; t9EYS: goto fXTLL; goto uPYcr; Yhj2H: $data["\x61\x63\164\151\x6f\156"] = $this->url->link(self::$LINK, $this->token, "\x53\x53\114"); goto kNacx; qystD: goto sJqH6; goto UZ6CR; x1bwp: goto PVi37; goto i0MaH; nb1S9: iLU_Q: goto SjC9A; Fm_1S: goto ugQJ2; goto PPAO_; Duz1f: if (!$Ezf6b) {   goto Lk7DE; } goto L97dz; v1YdA: $IgAUl = $this->model_extension_extension; goto PbJVJ; jhPUX: $data["\x74\x65\155\160\x6c\x61\x74\x65\163"] = array(); goto Xfe5H; T6xVD: $data["\x65\170\x70\157\x72\x74\x5f\160\x72\157\146\151\154\x65\x73"] = array(); goto J73Fs; Xor5N: if (version_compare(VERSION, "\62", "\x3e\75")) {   goto OcNV3; } goto VLLsT; ZcmdP: goto VyW7f; goto r42Uj; eZ7oQ: K1O5T: goto Q2qwC; AKgGw: goto KVvGE; goto wrIPy; J73Fs: foreach ($this->export_types as $EI9O7) {   goto lfZZa;   CgsK9:   cnhbR:   goto A_5Uz;   lfZZa:   $Uxpho = glob(self::$EXPORT_PROFILE_PATH . $EI9O7 . "\57\x2a\56\143\146\x67");   goto HQIWB;   EwC9q:   foreach ($Uxpho as $D1FzH) {  $data["\x65\x78\x70\157\x72\164\x5f\160\162\x6f\146\151\x6c\x65\163"][] = array("\156\141\155\x65" => basename($D1FzH, "\56\143\x66\x67"), "\164\x79\x70\145" => $EI9O7);  fQt_o:   }   goto CgsK9;   A_5Uz:   GogED:   goto LOCZk;   HQIWB:   if (!$Uxpho) {  goto GogED;   }   goto EwC9q;   LOCZk:   p3FUS:   goto wS0JO;   wS0JO: } goto X_YRm; xtcKc: Lk7DE: goto cUkIp; DrXTw: $this->load->model("\x63\x61\164\141\x6c\157\x67\x2f\x63\141\x74\x65\147\157\162\x79"); goto Tz5IL; X_LTe: goto NF0sK; goto rhYIv; BOZDb: if (!version_compare(VERSION, "\x32", "\76\75")) {   goto tVVFv; } goto qystD; yUKso: $data["\145\162\162\157\x72"] = "\x4c\x69\143\145\x6e\x73\145\40\156\x75\155\142\x65\x72\x20\x66\x6f\x72\x6d\141\x74\40\151\163\40\151\156\143\x6f\x72\x72\x65\143\x74"; goto UbtGR; m0tom: goto bYxCK; goto rwmfb; QQmms: goto ZUw1_; goto lrTnb; Wv50E: if (!file_exists($D1FzH)) {   goto NBhCK; } goto uoPUY; enMyW: curl_setopt($hmtZW, CURLOPT_RETURNTRANSFER, 1); goto wHsbr; AQPb9: CCDq_: goto UQx3T; JFXx6: lTibQ: goto aRuog; yY0Ld: if (version_compare(VERSION, "\x32", "\x3e\75")) {   goto Fswi3; } goto Wql2W; ETwc4: goto jmPSq; goto zjioT; XthCN: $data["\155\157\144\165\154\x65\x5f\166\145\x72\163\x69\x6f\x6e"] = @simplexml_load_file(DIR_SYSTEM . "\56\56\x2f\x76\x71\155\157\144\57\x78\155\154\x2f" . $gGxwv . "\56\170\x6d\154")->version; goto yX3EZ; PPnfp: $data["\146\151\154\x74\145\x72\x73"][''] = ''; goto HzP6R; AzbYT: GdrWb: goto x1UEX; FLscY: goto msLwd; goto Pvvd_; POsuO: WEwMY: goto M1cK3; buOdq: if (!(isset($this->request->get["\163\164\157\x72\x65\137\x69\x64"]) && $this->request->get["\163\164\157\162\x65\x5f\151\x64"])) {   goto CCDq_; } goto TYuFH; ck2cc: goto UTZ41; goto aaB7k; yfkO0: oIAE9: goto Dekj8; uoPUY: $data["\143\x6c\151\x5f\154\x6f\x67\137\154\151\156\x6b"] = $this->url->link("\x6d\x6f\144\x75\154\145\57\165\x6e\x69\x76\145\162\x73\x61\154\137\x69\155\x70\157\162\164\x2f\x73\x61\x76\x65\137\x63\x6c\151\137\x6c\x6f\x67", $this->token, "\x53\x53\x4c"); goto eJiCO; bijK1: y0Ge3: goto mlkeM; iyafZ: $Wy0d3 = 1; goto cNaW1; kqGhN: goto tYa6i; goto CcUH9; SXfbC: if (empty($Wy0d3) || $kMIn9) {   goto uj4Uu; } goto lMw6r; HzP6R: foreach ($fLHzC as $yVDi_) {   goto qdPiB;   yoGn0:   IbAtQ:   goto cBH2n;   efXHT:   $data["\146\x69\x6c\x74\x65\162\163"][$yVDi_["\x66\x69\x6c\164\x65\162\x5f\151\x64"]] = $yVDi_["\x67\162\157\x75\160"] . "\40\76\x20" . $yVDi_["\156\141\155\x65"];   goto YoBiM;   D_DmM:   fwYiu:   goto WcDV0;   WcDV0:   e1pBs:   goto jcEmV;   YoBiM:   goto fwYiu;   goto yoGn0;   qdPiB:   if (isset($yVDi_["\146\151\154\x74\145\x72\137\x67\x72\157\x75\160"])) {  goto IbAtQ;   }   goto efXHT;   cBH2n:   $data["\146\x69\x6c\x74\x65\162\163"][$yVDi_["\x66\151\154\x74\145\x72\x5f\151\144"]] = $yVDi_["\146\151\154\164\x65\x72\137\147\162\x6f\165\160"] . "\x20\x3e\x20" . $yVDi_["\x6e\x61\155\x65"];   goto D_DmM;   jcEmV: } goto rNPE5; DjJ9E: pbejP: goto fdqTA; RFpBj: uslt2: goto nvBya; iSs3b: goto RicnI; goto XpI02; hvvWE: if (version_compare(VERSION, "\63", "\x3e\75")) {   goto wmyVJ; } goto V4T_T; hXyFl: EsHWq: goto ub4z1; lELAf: foreach ($Q3z97 as $eSEPk) {   $data["\146\151\154\x74\x65\162\137\147\162\157\x75\x70\x73"][$eSEPk["\146\151\x6c\x74\145\162\137\x67\162\157\165\x70\137\151\144"]] = $eSEPk["\x6e\x61\155\x65"];   RMBLy: } goto T_Etz; MtPcS: $data["\x69\x6d\160\157\162\164\137\164\162\x61\x6e\x73\146\x6f\162\x6d\x65\x72\x73"] = array(); goto W4cyD; NvpuD: NxDW4: goto k46CO; z5JLm: W9O5y: goto gh3M7; ZS_gE: if (!in_array("\143\157\x6d\x70\x6c\145\164\145\x5f\x73\x65\x6f", $data["\x69\x6e\163\x74\141\x6c\x6c\x65\144\x5f\155\x6f\x64\x75\154\145\163"])) {   goto BaMNw; } goto VKsbw; LjtxI: if (version_compare(VERSION, "\64", "\76\x3d")) {   goto eLz4K; } goto zW4__; KR19A: $this->response->setOutput($this->render()); goto mT08v; o5rZz: goto XSgis; goto Ub9JJ; OAKN7: y_ox7: goto OiBd8; oeB_2: dIeod: goto sL7vf; H81rf: KL7t0: goto fjtY4; mT08v: goto pbejP; goto Hqq3u; E22G9: yh_bF: goto M_F39; XhkYd: $this->document->addScript(self::$ASSET_PATH . "\x66\x69\154\x65\x2d\x75\x70\x6c\157\141\144\x2f\152\x71\x75\x65\162\x79\x2e\151\146\162\141\x6d\x65\55\164\x72\x61\156\163\x70\157\x72\164\x2e\152\x73"); goto s97oL; IwGcd: die; goto DqXUV; RKau5: $this->redirect($this->url->link(self::LINK, $this->token, "\123\x53\x4c")); goto tAhUu; gam0a: FM1Ia: goto pdcA7; zQvOU: RpLVC: goto DxU92; E1vXl: UTZ41: goto fx6dF; sCIvV: goto StTmw; goto fvvvP; hffda: goto tsHPw; goto NvpuD; gMP6u: c2zDh: goto U_1Pa; iOz1C: goto CClwY; goto Mv3rA; rGKbM: goto zNNHP; goto eyLsb; pdcA7: goto WEwMY; goto rybtN; o6k5t: tp2Me: goto ohn9e; r1Tun: pi8Ip: goto bYeGP; Kb0k4: $this->document->addStyle(self::$ASSET_PATH . "\x73\x65\x6c\x65\143\x74\151\172\145\56\143\163\x73"); goto et10u; YWCDJ: foreach ($NJGzr as $D1FzH) {   goto JDkxP;   nyPTb:   $HHrgc = get_class_methods("\x4f\160\145\x6e\143\141\x72\x74\x5c\x41\x64\155\x69\x6e\x5c\115\x6f\x64\x65\154\134\x45\x78\x74\x65\156\x73\x69\157\x6e\134\125\x6e\151\166\145\x72\163\x61\154\111\155\x70\x6f\x72\164\x5c\x47\x6b\144\x49\155\x70\x6f\162\164\134\124\x72\141\x6e\x73\146\157\x72\x6d\145\162\134" . ucfirst(basename($D1FzH, "\56\160\150\160")));   goto MV3fg;   uxlPc:   ZbhI0:   goto nyPTb;   MV3fg:   mJeeA:   goto EuC4g;   EM2p1:   $HHrgc = get_class_methods("\x4d\x6f\144\145\x6c\x47\x6b\x64\111\x6d\x70\157\162\x74\124\x72\x61\x6e\x73\146\157\162\155\x65\x72" . ucfirst(basename($D1FzH, "\56\x70\150\x70")));   goto KUC1c;   KUC1c:   goto mJeeA;   goto uxlPc;   JDkxP:   $this->load->model(self::$EXT_PATH . "\147\153\144\137\x69\155\x70\157\162\x74\57\x74\162\141\156\x73\146\x6f\162\155\x65\x72\x2f" . basename($D1FzH, "\x2e\160\150\160"));   goto Z96dr;   EuC4g:   foreach ($HHrgc as $g3v2S) {  goto RO_O1;  F43Ot:  ekjyE:  goto tq9Fz;  uapz7:  GpR_a:  goto ElsO8;  RO_O1:  if (!(substr($g3v2S, 0, 2) == "\137\137")) { goto ekjyE;  }  goto JWVfB;  tq9Fz:  if (!(substr($g3v2S, 0, 5) == "\x66\165\156\x63\x5f")) { goto VocC1;  }  goto Cb2mv;  eoPES:  H7yoH:  goto zpRzh;  ElsO8:  $data["\151\x6d\160\157\x72\164\137\164\162\141\x6e\x73\x66\x6f\x72\x6d\x65\162\x73"][] = basename($D1FzH, "\x2e\160\x68\160") . "\x2f" . $g3v2S;  goto eoPES;  mL8hv:  VocC1:  goto Zgyiy;  Cb2mv:  goto H7yoH;  goto mL8hv;  JWVfB:  goto H7yoH;  goto F43Ot;  Zgyiy:  if (!($g3v2S == "\x68\151\144\x64\x65\156")) { goto GpR_a;  }  goto VCl2U;  VCl2U:  goto ckhFk;  goto uapz7;  zpRzh:   }   goto Xe2tS;   fqogV:   bgDrz:   goto ZfykY;   Xe2tS:   ckhFk:   goto fqogV;   Z96dr:   if (version_compare(VERSION, "\64", "\x3e\75")) {  goto ZbhI0;   }   goto EM2p1;   ZfykY: } goto gfwcL; AU74L: $data["\x63\154\151\x5f\154\x6f\147"] = $data["\143\154\151\x5f\x6c\157\147\x5f\154\x69\x6e\153"] = ''; goto D7fak; Yn5gt: $data["\142\x72\x65\x61\x64\x63\162\x75\155\x62\x73"][] = array("\x74\x65\x78\164" => strip_tags($this->language->get("\x68\145\x61\144\x69\156\x67\137\x74\151\164\154\x65")), "\150\x72\145\x66" => $this->url->link(self::$LINK, $this->token, "\123\123\114"), "\163\x65\x70\141\162\x61\x74\x6f\162" => "\40\72\x3a\x20"); goto LFDxT; msYi6: goto sEW2r; goto g6RH1; xd75g: if (!($this->request->server["\122\x45\121\125\x45\x53\124\137\115\x45\x54\x48\x4f\104"] == "\120\x4f\x53\x54" && $this->validate())) {   goto u1EpW; } goto Ojx2j; rcrDe: bA44i: goto LV1Sn; nxjNM: $this->document->addScript(self::$ASSET_PATH . "\x66\x69\x6c\145\x2d\x75\160\154\x6f\141\144\57\166\145\156\x64\x6f\162\x2f\x6a\161\x75\145\162\171\x2e\165\151\x2e\x77\151\x64\x67\145\x74\x2e\x6a\x73"); goto XhkYd; F51tw: $this->response->setOutput($this->load->view("\x65\x78\x74\x65\156\x73\x69\157\x6e\x2f" . self::MODULE . "\x2f\164\157\157\154\x2f\x67\x6b\144\137\x6c\151\143\145\156\x73\x65", $data)); goto LLCiu; M98Ii: $data["\143\x6f\154\165\x6d\156\137\154\x65\x66\164"] = $this->load->controller("\x63\157\x6d\x6d\157\156\x2f\x63\x6f\x6c\x75\x6d\x6e\x5f\154\145\146\164"); goto ZK2T9; Inhsi: goto peZwj; goto zQvOU; Fu3R8: uj4Uu: goto Y2S6R; GrhHe: goto KL7t0; goto bhd3H; wrIPy: wrctf: goto zy8cc; JsWLf: $data["\x73\x74\157\x72\x65\163"][] = array("\x73\x74\157\162\x65\x5f\x69\x64" => 0, "\156\141\x6d\x65" => $this->config->get("\143\x6f\x6e\146\151\x67\x5f\156\141\x6d\x65")); goto XfrWZ; UPV9c: if (version_compare(VERSION, "\64", "\76")) {   goto u6YkN; } goto GB0UU; TM8IK: goto hthaO; goto NHFdo; jzbgQ: $this->document->addStyle(self::$ASSET_PATH . "\146\x69\154\145\55\x75\160\154\x6f\x61\x64\x2f\143\x73\163\57\x6a\x71\165\x65\162\171\x2e\146\x69\154\145\x75\x70\154\x6f\141\x64\x2e\143\163\163"); goto kWyae; Qd1Bg: goto ne10O; goto yO9z_; mD13X: b56La: goto hDVaq; Hqq3u: rR44w: goto oeB_2; RrGOL: P6cpl: goto gf0hW; qEKTR: RicnI: goto jwdqG; rhYIv: vaALZ: goto V3AGR; MeM4i: aGIYP: goto IYiel; elNyn: $zN8UY = $this->model_setting_extension->getInstalls(); goto zTAAG; slhdb: vJjOA: goto xhCMM; XaM9B: Qe9lB: goto AU74L; tEhd9: goto BGpcI; goto Y2U6D; ynEIm: goto JvUeH; goto fa4HD; mRGer: zELRE: goto RZbKS; sXGqQ: goto pVlPp; goto R5cd4; PbJVJ: $data["\151\156\163\164\141\x6c\x6c\x65\x64\x5f\x6d\x6f\144\165\x6c\x65\163"] = $IgAUl->getInstalled("\x6d\157\x64\x75\154\145"); goto mD13X; x5bRI: $this->document->addScript(self::$ASSET_PATH . "\142\x6f\157\164\x73\164\162\x61\x70\x2e\155\151\x6e\x2e\152\163"); goto zUARh; YKS5j: $UejGk = 0; goto Sb3iu; Mv3rA: R6pkt: goto CbmVq; z_3Tp: iwNr8: goto oZrvd; t_gzn: BGpcI: goto oiaPB; CbWAH: goto QDqYA; goto fEdjw; HkrYd: $data["\155\x6f\x64\x75\154\145"] = self::MODULE; goto PaYDn; U_1Pa: kCCw5: goto kqGhN; Uyr4M: goto lxn9M; goto CxaHa; zjioT: zmXyh: goto hJ6vW; ctEci: DRiIq: goto UpfNO; OHBEf: $IgAUl = $this->model_setting_extension; goto J20e9; hJ6vW: sJqH6: goto JiB4Q; UQx3T: $this->load->model("\x73\x65\164\x74\151\x6e\x67\57\x73\x65\164\164\151\156\x67"); goto xd75g; Lkp5F: BUV62: goto tAMqW; S2Bbk: if (!$NJGzr) {   goto e942D; } goto YWCDJ; R2T4a: goto oIAE9; goto RrGOL; jNX8t: pm2pb: goto crvcM; jR2U0: $this->response->setOutput($this->load->view("\x74\x6f\x6f\154\57\147\x6b\144\x5f\154\x69\x63\145\156\x73\145\56\164\x70\154", $data)); goto ILuMW; qCEQZ: hosCV: goto zilMS; lb35c: goto xaJzI; goto E22G9; kRoNy: goto n624J; goto gUcBr; Rwixu: $this->template = "\x6d\x6f\144\165\154\145\x2f\x75\x6e\x69\x76\145\162\163\141\x6c\137\151\x6d\160\x6f\162\164\x2e\x74\160\x6c"; goto gD0ec; W4cyD: $NJGzr = glob(self::$PREPROC_PATH . "\52\56\160\150\x70"); goto S2Bbk; rR2GE: aH2B6: goto Nq108; x7pEU: $data["\x6c\151\x63\145\x6e\163\145\137\151\x6e\x66\157"] = json_decode(base64_decode($Ezf6b), 1); goto kE_FZ; JW5_o: goto cVgmm; goto O31cw; LFDxT: $data["\141\143\x74\151\157\x6e"] = $this->url->link(self::$LINK, $this->token . "\46\163\x74\157\x72\x65\x5f\151\144\75" . $Lf2qF, "\123\x53\x4c"); goto Q83oU; rwmfb: JGZJm: goto rJwbf; nc18M: lxn9M: goto lw3iw; nZRdB: if (version_compare(VERSION, "\64", "\x3e\x3d")) {   goto yh_bF; } goto hvvWE; VKsbw: $this->import_types[] = "\163\x65\157\137\162\145\x64\x69\x72\145\143\x74"; goto lnee4; L891A: H2x6X: goto FsuqL; FRVVv: tYa6i: goto x7pEU; TwmYF: $data["\142\162\145\x61\144\143\162\165\155\142\x73"][] = array("\164\145\170\164" => $this->language->get("\164\x65\x78\x74\x5f\x68\x6f\155\x65"), "\150\162\x65\146" => $this->url->link("\143\x6f\155\x6d\x6f\156\57\x68\x6f\x6d\145", $this->token, "\x53\x53\x4c"), "\x73\145\x70\x61\162\x61\x74\x6f\x72" => false); goto I7fpP; hX9xh: goto R0QNh; goto sXJqE; O13zB: $ISuRb = array("\x42", "\x4b\102", "\x4d\x42", "\x47\x42", "\124\102", "\120\102", "\x45\x42", "\132\x42", "\131\102"); goto YKS5j; GB0UU: if (!version_compare(VERSION, "\x32", "\x3e\75")) {   goto zELRE; } goto CP4gG; zW4__: $Q3z97 = $this->model_catalog_filter->getFilterGroups(array()); goto ONRZV; E5gbu: goto f1Ckh; goto r1Tun; hWpze: if (version_compare(VERSION, "\62", "\76\x3d")) {   goto Q7E1n; } goto ze3cc; F3MnN: StTmw: goto oZb13; Oy_b2: OcNV3: goto cf4Oj; OR_hF: if (!(!empty($this->request->get["\143\x6c\x65\141\x72\x5f\x63\154\x69\x5f\x6c\x6f\x67\163"]) && file_exists(DIR_LOGS . "\x75\156\151\166\x65\x72\163\141\154\x5f\151\155\160\157\162\x74\137\x63\162\157\x6e\56\x6c\157\147"))) {   goto Qe9lB; } goto DByxi; Im20L: goto hSw6K; goto qCEQZ; oM16z: tB2b_: goto EPrTJ; RT4V2: goto tp2Me; goto nWuRF; UxTqB: e_T_g: goto N1wF3; dNLwh: goto ZR7YW; goto o41yY; sXn40: N2LNm: goto bAzlQ; TEUfw: return; goto WSIAS; hDVaq: goto CTJA3; goto i2FlQ; TiMuq: goto v5VXr; goto ctEci; rybtN: XSgis: goto UAqR3; kVvtU: xkDQj: goto kBUYn; z9q_w: XYe2v: goto X4S9U; M_F39: $eJEu9 = new \Opencart\System\Library\Template("\164\x65\x6d\x70\x6c\141\164\145"); goto F1lMy; vvEDf: $this->children = array("\143\x6f\x6d\155\157\156\x2f\x68\x65\x61\x64\145\162", "\x63\x6f\x6d\x6d\x6f\156\x2f\146\x6f\x6f\x74\x65\162"); goto Q3jJZ; rJwbf: Xh0m8: goto PJSAr; xhCMM: goto EsHWq; goto zzWT5; LJrhK: goto JGZJm; goto wM6IE; Q3jJZ: goto F7leC; goto LN2m_; r3F1T: goto iwNr8; goto nnzua; X4S9U: if (version_compare(VERSION, 4, "\74") && !is_file(DIR_TEMPLATE . "\164\157\157\x6c\x2f\147\x6b\144\137\154\x69\143\145\x6e\x73\145\x2e\164\160\x6c")) {   goto URfW3; } goto CbWAH; v3By1: goto WXj4H; goto yM68z; bYeGP: goto kD8OF; goto T9dyj; B7dlw: if (!$Lf2qF) {   goto qMZNR; } goto Xv3IE; i2FlQ: GbHtW: goto Qe_jq; LM0ZC: $data["\x63\154\151\x5f\154\157\147\137\x73\151\172\x65"] = round(substr($mCm0e, 0, strpos($mCm0e, "\56") + 4), 2) . $ISuRb[$UejGk]; goto Orirv; O31cw: tsHPw: goto SjKfM; f4JRE: curl_setopt($hmtZW, CURLOPT_REFERER, "\150\164\x74\x70\72\57\57{$_SERVER["\110\x54\124\120\x5f\110\117\123\x54"]}{$_SERVER["\122\105\x51\x55\x45\x53\124\137\x55\x52\x49"]}"); goto dQVVi; v5265: if (empty(self::$LINK)) {   goto FM1Ia; } goto rD9AM; MwTET: goto RpLVC; goto XXwBD; r42Uj: yPXeg: goto sfJKX; QFGRU: v5VXr: goto jZUYP; hDMgK: $this->document->addScript(self::$ASSET_PATH . "\x6a\x71\x75\145\162\x79\x2e\x74\x61\x62\154\x65\144\156\144\x2e\x6a\163"); goto UvoIu; Y4R_w: imG3F: goto gjNqx; ysFRJ: if (version_compare(VERSION, "\x33", "\x3e\x3d")) {   goto GbHtW; } goto E_K6A; gD0ec: $this->children = array("\143\157\x6d\155\157\x6e\x2f\150\145\x61\144\145\162", "\143\x6f\x6d\155\157\x6e\57\146\157\x6f\164\145\x72"); goto t9M2K; zilMS: goto ZUHkM; goto ocDCP; l761I: if (version_compare(VERSION, "\62\56\63", "\x3e\x3d")) {   goto yPXeg; } goto psav3; MMO8C: Fswi3: goto cfpNe; lVzQe: $L3AS3 = $this->render(); goto kVvtU; fvvvP: B_J3u: goto iT_L7; Ko4oq: $data["\142\165\164\164\157\x6e\x5f\x73\x61\166\145"] = $this->language->get("\x62\165\x74\164\x6f\156\137\x73\x61\x76\145"); goto rszH9; d6II6: $data["\x74\145\x78\164\137\x65\x6e\x61\x62\x6c\x65\x64"] = $this->language->get("\x74\x65\170\164\x5f\x65\x6e\141\142\x6c\145\x64"); goto pt3Aa; EcfSi: goto q3mXM; goto qmqpO; bHW46: $this->document->addScript(self::$ASSET_PATH . "\163\x65\154\145\x63\164\151\172\145\x2e\x6a\163"); goto Kb0k4; hmr2n: $this->request->server["\x52\105\x51\125\105\x53\124\x5f\x4d\x45\124\x48\117\104"] = "\x47\105\124"; goto Qg8j7; wZIKW: goto ry9Wx; goto hjJDq; dISJi: goto xlb1G; goto tECuT; BeP5F: u6YkN: goto MAcVt; uUGCY: goto R6pkt; goto ZaVjm; V4T_T: $this->response->setOutput($this->load->view("\x6d\x6f\144\165\154\145\57\165\x6e\151\x76\x65\162\163\141\154\137\x69\x6d\160\157\x72\164\x2e\164\x70\154", $data)); goto J1Vtb; AB93K: goto pm2pb; goto V1wY6; DAFct: CTJA3: goto Wwc5y; Wwc5y: goto FzGVX; goto kmesa; i8KoM: goto lTibQ; goto Kes8Y; Kes8Y: vRceA: goto MeM4i; Tr6Sv: $data["\163\x74\157\x72\x65\x73"] = array(); goto JsWLf; i0RTN: if (is_file(DIR_SYSTEM . "\x2e\x2e\57\166\161\155\157\144\57\170\155\154\57" . $gGxwv . "\x2e\170\x6d\154")) {   goto JZHs5; } goto PiQ0p; FrX3M: CZYvf: goto Q6P8s; TVief: goto PKvjB; goto yfkO0; AOftb: if (!empty($Wy0d3)) {   goto eWn_Q; } goto TEUfw; kMT13: goto g1OmK; goto j2gvs; SFdjT: goto otT6f; goto zWq_4; Xfe5H: $data["\x69\155\x70\157\x72\x74\x5f\164\171\160\x65\x73"] = $this->import_types; goto TVI7K; HH172: WXj4H: goto F51tw; ZaVjm: yNxiU: goto yUKso; baDle: goto ax3DL; goto Upiqx; fY2fc: $data["\155\157\144\x75\154\145\x5f\164\171\160\x65"] = ''; goto AKgGw; XpI02: Ozol2: goto FxHun; o41yY: g1OmK: goto LUFEQ; X0ARj: if (!isset($oPW9b["\145\x72\x72\157\162"])) {   goto EdVP2; } goto pHdUa; wblEb: $data["\142\162\x65\141\144\x63\x72\165\155\x62\163"] = array(); goto TwmYF; V1wY6: JZHs5: goto XthCN; J7o4t: $this->request->post = array("\x6c\x69\143\137\x6e\165\155\x62\x65\x72" => $data["\x6c\151\143\x65\156\x73\x65\137\x69\x6e\x66\157"]["\x6c\151\143\x65\156\163\145"]); goto Inhsi; UvsJG: $data["\145\x72\x72\x6f\x72"] = "\105\162\x72\157\162\40\x64\165\162\x69\156\147\x20\141\x63\164\151\166\x61\x74\151\x6f\x6e\40\160\x72\157\x63\x65\163\x73\54\40\x70\x6c\145\141\163\x65\40\x63\157\156\x74\141\143\164\x20\x73\x75\x70\x70\x6f\x72\x74"; goto SGVNI; yX3EZ: $data["\x6d\x6f\x64\x75\154\x65\x5f\x74\x79\160\145"] = "\x76\161\155\x6f\x64"; goto jNX8t; by6gI: $this->config->set("\x74\145\x6d\160\154\141\164\145\x5f\x65\x6e\x67\151\x6e\145", "\164\x65\x6d\160\154\141\164\x65"); goto oU8Tl; I7fpP: if (version_compare(VERSION, "\x33", "\76\75")) {   goto aH2B6; } goto l761I; kE_FZ: goto XHdVY; goto qEKTR; Q6P8s: bM7hS: goto ZpWAA; T_Etz: C4lwg: goto U2tQT; fEdjw: URfW3: goto TM8IK; AKw2L: wj_0o: goto XaM9B; Yp_TG: msLwd: goto kMT13; xyIk9: yaZqM: goto Q31OL; JUKrN: itW6K: goto fVGYi; owBow: $data["\x6d\157\x64\165\154\x65\137\x76\145\x72\x73\151\157\156"] = "\156\157\164\40\146\x6f\165\156\x64"; goto fY2fc; j2gvs: JnJRz: goto IBxjb; crvcM: goto pHA_3; goto OAKN7; SFFzb: $Wy0d3 = 1; goto CRzV7; jiDWB: d015P: goto ck2cc; cUkIp: goto x0s8t; goto DjJ9E; R3PZs: r8LMA: goto j51th; NHFdo: xoWwu: goto gsThn; E_K6A: if (version_compare(VERSION, "\62", "\76\75")) {   goto fqUA2; } goto flBvU; ulvir: ahhud: goto CF68i; Yz6i7: Ss6pf: goto slhdb; hY35E: curl_close($hmtZW); goto U31mo; WSIAS: eWn_Q: goto nZRdB; uPYcr: Y2ip6: goto vvEDf; NRRLj: $data["\x73\164\171\x6c\x65\x5f\163\143\x6f\x70\145\x64"] .= file_get_contents(self::$ASSET_PATH . "\x73\x74\171\154\145\56\x63\163\x73"); goto WB_ms; hq4Tn: goto xkDQj; goto dXrcM; X_q_y: fi8KL: goto lb35c; CYuAT: zNNHP: goto TVief; eg_rC: PVi37: goto zUkaU; fy6b7: $data["\137\165\x72\154"] =& $this->url; goto fHYHw; c95GQ: u8lxy: goto NZXEG; nCBe9: $data["\x6d\x6f\x64\x75\154\x65\x5f\x72\157\x75\x74\145"] = self::$LINK; goto RYB24; R_9Uk: goto gy0UK; goto nc18M; dQVVi: goto SCmO8; goto z_3Tp; PiQ0p: if (is_file(DIR_SYSTEM . "\x2e\x2e\57\x73\x79\163\164\x65\x6d\57" . $gGxwv . "\56\157\143\x6d\157\x64\56\170\x6d\x6c")) {   goto wrctf; } goto owBow; t9M2K: if (version_compare(VERSION, "\62", "\x3e\x3d")) {   goto CSWzY; } goto d9azW; DY5Zo: curl_setopt($hmtZW, CURLOPT_SSL_VERIFYPEER, 0); goto Q33QS; kBUYn: $this->response->setOutput($L3AS3); goto DVBW2; BWnN8: goto bA44i; goto POsuO; IGXbN: if (file_exists(DIR_CACHE . "\165\x6e\151\166\x65\162\x73\x61\154\x5f\151\x6d\x70\157\162\164")) {   goto K2czz; } goto bBFz9; fHYHw: $data["\164\157\x6b\145\156"] = $this->token; goto bVcZ2; zMkk1: kD8OF: goto UFyhC; wM6IE: CClwY: goto UvsJG; zWq_4: wWOde: goto CYuAT; W4y7m: NKbsH: goto CO69w; ef1B2: $this->document->addStyle(self::$ASSET_PATH . "\x73\x74\171\x6c\145\x2e\x63\163\163"); goto ZgTH3; p69cq: goto Ob4ey; goto NZW0q; Sb3iu: pVlPp: goto C0IZa; PJSAr: goto Ss6pf; goto L891A; yO9z_: sEW2r: goto jR2U0; Q83oU: $data["\x63\141\156\143\145\x6c"] = $mby04; goto Yhj2H; k2YFS: goto wj_0o; goto MMO8C; OiBd8: $data["\155\x6f\x64\x75\x6c\x65\x5f\x76\145\162\x73\x69\x6f\156"] = @simplexml_load_file(DIR_EXTENSION . self::MODULE . "\x2f\166\x71\155\157\x64\57" . $gGxwv . "\56\170\155\x6c")->version; goto bEXBx; H7oQA: $data["\x73\164\171\x6c\x65\x5f\163\x63\x6f\x70\145\x64"] .= str_replace("\x69\x6d\147\x2f", self::$ASSET_PATH . "\151\155\x67\57", file_get_contents(self::$ASSET_PATH . "\163\x74\171\x6c\145\56\x63\163\x73")); goto KTEBU; UpfNO: goto c6SyB; goto Y4R_w; AlcA2: xlb1G: goto XG7sr; sL7vf: goto DScjT; goto RFpBj; CxaHa: c6SyB: goto SFFzb; aMjwD: Ymgi6: goto tyIxx; Qx6oo: if (!(in_array($_SERVER["\x52\x45\x4d\x4f\x54\105\x5f\x41\x44\x44\x52"], array("\61\62\67\56\x30\x2e\60\x2e\61", "\x3a\x3a\61", "\x31\x39\62\x2e\x31\x36\x38\x2e\x30\x2e\x31")) || !$this->user->hasPermission("\155\x6f\144\151\146\171", self::$LINK))) {   goto cdKKN; } goto OHVfP; MAJcB: $this->session->data["\x77\x61\x72\x6e\151\x6e\147"] = $this->language->get("\x74\145\170\x74\x5f\160\162\157\x66\151\x6c\x65\x5f\144\151\x72\x5f\x6e\x6f\164\x5f\x77\x72\151\x74\x61\x62\x6c\145") . "\40" . self::$PROFILE_PATH; goto nI7Le; RZbLZ: goto wWOde; goto t_gzn; LAcdH: $this->response->redirect($this->url->link(self::$LINK, $this->token . $T92qZ, "\123\x53\x4c")); goto eg_rC; hjJDq: XHdVY: goto DcASk; syXJm: goto Tktvl; goto dJhi_; JRWqb: $mCm0e = filesize($D1FzH); goto O13zB; YydQT: WYde9: goto DtxUD; sfJKX: $mby04 = $this->url->link("\145\170\164\145\156\x73\151\x6f\156\57\145\x78\x74\145\156\x73\x69\157\x6e", "\164\171\160\x65\75\x6d\157\144\165\154\x65\x26" . $this->token, "\x53\123\x4c"); goto S64Br; Q33QS: goto t0jZR; goto c95GQ; RYB24: $data["\x6d\x6f\x64\x75\x6c\x65\137\x72\157\165\164\145\137\163\x65\160"] = self::$LINK . $data["\x72\157\165\164\145\x5f\163\145\160"]; goto X80u1; C021f: goto CZYvf; goto bVd0p; FL3Ke: if (!(file_exists(self::$LIBRARY_PATH . "\120\110\x50\x45\170\143\x65\154\x2f\x50\x48\x50\x45\x78\x63\145\x6c\x2e\160\x68\x70") && version_compare(VERSION, "\64", "\x3c"))) {   goto N2LNm; } goto nj1LZ; nHN6H: $this->response->setOutput($eJEu9->render("\145\x78\164\x65\156\x73\x69\x6f\x6e\57\x75\x6e\151\166\x65\x72\x73\141\x6c\x5f\151\x6d\160\x6f\162\164\57\155\157\x64\165\154\x65\57\165\156\151\x76\145\162\163\141\x6c\x5f\x69\155\160\x6f\x72\164", $data)); goto JusxA; Ihvhz: qMZNR: goto hWpze; kWyae: $this->document->addStyle(self::$ASSET_PATH . "\160\x72\x65\164\x74\171\103\150\145\x63\x6b\x61\x62\154\x65\x2e\143\163\163"); goto hDMgK; OHVfP: goto NKbsH; goto Ou4Aa; S5qmT: $data["\x5f\143\157\156\x66\x69\147"] =& $this->config; goto fy6b7; dUDZ4: goto EC1YK; goto rR2GE; NnRMi: NF0sK: goto f4JRE; HEft1: $data["\164\x61\x62\137\147\x65\x6e\145\162\141\x6c"] = $this->language->get("\x74\x61\142\x5f\147\145\x6e\145\x72\141\x6c"); goto d6II6; t1V9t: $data["\145\x78\x70\x6f\162\164\x5f\145\x78\164\145\x6e\163\x69\157\x6e\x73"] = array("\143\x73\x76", "\170\155\154", "\x78\x6c\x73", "\x78\x6c\x73\170", "\152\163\157\156", "\x6f\x64\x73", "\x74\x78\164", "\x74\x73\x76", "\x68\x74\155\x6c"); goto sXn40; MXtrm: goto A4f_w; goto t96lt; YNKTS: $qtFDs = $this->db->query("\123\105\x4c\105\x43\124\x20\52\x20\x46\x52\x4f\115\x20" . DB_PREFIX . "\x73\145\x74\x74\151\x6e\x67\40\x57\x48\x45\122\x45\40\x73\164\x6f\x72\x65\137\151\x64\40\75\40\x27" . $Lf2qF . "\x27"); goto v_pRf; UAqR3: HVcvU: goto LJrhK; DBlSx: goto zmXyh; goto bijK1; kjCPK: goto WQ00i; goto FoWx1; qmqpO: SDUK9: goto QFGRU; NZXEG: $data["\x68\x65\x61\144\x65\162"] = $this->load->controller("\x63\x6f\155\155\157\x6e\x2f\150\145\x61\144\145\162"); goto sksH7; gjNqx: hSw6K: goto ETwc4; CRzV7: goto SDUK9; goto zMkk1; ocDCP: MGEfU: goto EBEQq; qJWAK: $data["\x65\170\160\x6f\x72\164\x5f\x74\171\x70\x65\x73"] = $this->export_types; goto gfhuD; LLCiu: goto P6cpl; goto NnRMi; SjC9A: JJqsH: goto m0tom; cAWKS:  }   
 
  public function modal_info() {
    $items = explode(',', $this->request->post['info']);
    
    $extra_class = $this->language->get('info_css_' . $items[0]) != 'info_css_' . $items[0] ? $this->language->get('info_css_' . $items[0]) : 'modal-lg';
    $title = $this->language->get('info_title_' . $items[0]) != 'info_title_' . $items[0] ? $this->language->get('info_title_' . $items[0]) : $this->language->get('info_title_default');
    
    $message = '';
    
    foreach ($items as $item) {
      $message .= $this->language->get('info_msg_' . $item) != 'info_msg_' . $item ? $this->language->get('info_msg_' . $item) : $this->language->get('info_msg_default') .': ' . $item;
    }
      
    echo '<div class="modal-dialog ' . $extra_class . '">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title"><i class="fa fa-info-circle"></i> ' . $title . '</h4>
        </div>
        <div class="modal-body">' . $message . '</div>
      </div>
    </div>';
    
    die;
	}

  public function save_profile() {
    if (!$this->user->hasPermission('modify', self::$LINK)) {
      echo json_encode(array('error' => $this->language->get('error_permission')));
      exit;
    }
    
    if (!empty($this->request->post['save_profile'])) {
      $name = $this->request->post['save_profile'];
    } else if (!empty($this->request->post['profile_name'])) {
      $name = $this->request->post['profile_name'];
    } else {
      $name = 'New profile';
    }
    
    $name = str_replace('../', '', $name);
    
    //$array = self::array_filter_recursive($this->request->post); // do not filter, cron jobs needs also empty values
    $array = $this->request->post;
    
    if (isset($this->request->post['import_type'])) {
      $folder = self::$PROFILE_PATH;
      $subFolder = $this->request->post['import_type'];
    } else {
      $folder = self::$EXPORT_PROFILE_PATH;
      $subFolder = $this->request->post['export_type'];
    }
    
    if (!is_dir($folder.'/'. $subFolder)) {
      mkdir($folder.'/'. $subFolder, 0766, true);
    }
    
    $filename = $folder.'/'. $subFolder .'/' . $name . '.cfg';
    
    if (is_writable(dirname($filename))) {
      file_put_contents($filename, '<?php return ' . var_export($array, true) . ';');
    
      echo json_encode(array('success' => $this->language->get('text_profile_saved')));
    } else {
      echo json_encode(array('error' => 'The folder '.dirname($filename).' is not writable, make sure to enable 766 rights on this folder'));
    }
    
    exit;
  }
  
  public function import_file() {
    // delete archives to be able to still detect correctly the inside filename
    if (!empty($_FILES['files']['name'][0]) && in_array(pathinfo($_FILES['files']['name'][0], PATHINFO_EXTENSION), array('gz', 'bz2', 'zip'))) {
      if (file_exists(DIR_CACHE.'universal_import/'.$_FILES['files']['name'][0])) {
        unlink(DIR_CACHE.'universal_import/'.$_FILES['files']['name'][0]);
      }
    }
    /*
    if (!$this->user->hasPermission('modify', self::$LINK)) {
      echo json_encode(array('files' => array(0 => array('error' => 'You must have write access to this module in order to upload file.<br/>You can add rights in System > Users > User groups.'))));
      die;
    }
    */
    
    if (version_compare(VERSION, '4', '>=')) {
      require_once(DIR_EXTENSION . self::MODULE . '/admin/model/gkd_import/upload.php');
    } else {
      require_once(DIR_APPLICATION.'model/gkd_import/upload.php');
    }
    
    if (!$this->user->hasPermission('modify', self::$LINK)) {
      new \UploadHandler(array('max_file_size' => 2000000));
    } else {
      new \UploadHandler();
    }
    
    exit;
  }
  
  public function get_profile_source() {
    $profile = array();
    if (!empty($this->request->post['profile'])) {
      $profile = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }
    
    $settings = array();
    
    if (!empty($profile['import_source'])) {
      $settings['source'] = $profile['import_source'];
    } else {
      $settings['source'] = 'upload';
    }
    
    if (!empty($profile['import_extension'])) {
      $settings['extension'] = $profile['import_extension'];
    }
    
    $settings['import_transformer'] = '';
    
    if (!empty($profile['import_transformer'])) {
      $settings['import_transformer'] = $profile['import_transformer'];
    }
    
    $settings['compression'] = '';
    
    if (!empty($profile['import_compression']) && in_array($profile['import_compression'], array('gz', 'bz2', 'zip'))) {
      $settings['compression'] = $profile['import_compression'];
    }
    
    header('Content-type: application/json');
    echo json_encode($settings);
    exit;
  }
  
  public function get_profile_format() {
    $profile = array();
    if (!empty($this->request->post['export_profile'])) {
      $profile = include self::$EXPORT_PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['export_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['export_profile']) . '.cfg';
    }
    
    $settings = array();
    
    if (!empty($profile['export_format'])) {
      $settings['export_format'] = $profile['export_format'];
    } else {
      $settings['export_format'] = 'csv';
    }
    
    header('Content-type: application/json');
    echo json_encode($settings);
    exit;
  }
  
  public function import_step1() {
    $data['_language'] = $this->language;
		$data['_config'] = $this->config;
    
    $data['import_source'] = isset($this->request->post['import_source']) ? $this->request->post['import_source'] : '';
    $data['update'] = $update = strpos($this->request->post['import_type'], '_update');
    $data['type'] = $type = str_replace('_update', '', $this->request->post['import_type']);
    
    // set profile
    $data['profile'] = array();
    if (!empty($this->request->post['profile'])) {
      $data['profile'] = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }
    
    if (version_compare(VERSION, '4', '>=')) {
      $template = new \Opencart\System\Library\Template('template');
      $template->addPath('extension/universal_import', DIR_EXTENSION . self::MODULE . '/admin/view/template/');
      $this->response->setOutput($template->render('extension/universal_import/module/universal_import_file', $data));
    } else if (version_compare(VERSION, '3', '>=')) {
      $this->config->set('template_engine', 'template');
      $this->response->setOutput($this->load->view('module/universal_import_file', $data));
    } else if (version_compare(VERSION, '2', '>=')) {
      $this->response->setOutput($this->load->view('module/universal_import_file.tpl', $data));
		} else {
			$this->data = &$data;
			$this->template = 'module/universal_import_file.tpl';
			$this->response->setOutput($this->render());
		}
  }
  
  public function import_step2() {
    $data['_language'] = $this->language;
		$data['_config'] = $this->config;
    
    $data['languages'] = $this->languages;
    $data['orig_type'] = $orig_type = $this->request->post['import_type'];
    $data['import_subtypes'] = !empty($this->import_subtypes[$orig_type]) ? $this->import_subtypes[$orig_type] : false;
    $data['update'] = $update = strpos($this->request->post['import_type'], '_update');
    $data['type'] = $type = str_replace('_update', '', $this->request->post['import_type']);
    
    $this->request->post['import_file'] = html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8');
    
    if (!file_exists(DIR_CACHE . 'universal_import')) {
      mkdir(DIR_CACHE . 'universal_import', 0755, true);
    }
    
    if (!$this->user->hasPermission('modify', self::$LINK)) {
      if (!empty($this->request->post['demo_file']) && in_array($this->request->post['demo_file'], array('products.csv', 'categories.csv', 'informations.csv', 'manufacturers.csv', 'customers.csv'))) {
        copy(DIR_APPLICATION . 'view/universal_import/demo/'. $this->request->post['demo_file'], DIR_CACHE . 'universal_import/'.$this->request->post['demo_file']);
      } else if ($this->request->post['import_source'] != 'upload') {
        sleep(1);
        header('Content-type: application/json');
        echo json_encode(array('file_error' => 'Demo mode: only file upload or demo files are allowed'));
        die;
        //die('<div class="alert alert-danger" style="margin-top:15px"><i class="fa fa-exclamation-circle"></i> Demo mode: only file upload or demo files are allowed</div>');
      }
    }
    
    $filetype = $data['filetype'] = '';
    $compression = $data['compression'] = $zipPath = '';
    
    // manually set zip file name inside archive with [feed.csv] before url
    if ($this->request->post['import_source'] == 'url' && strpos($this->request->post['import_file'], ']http') !== false) {
      $this->request->post['import_file'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $this->request->post['import_file']);
      
      preg_match('/^\[(.+?)\]http/', $this->request->post['import_file'], $match);
      
      if (isset($match[1])) {
        $this->request->post['import_file'] = str_replace($match[0], 'http', $this->request->post['import_file']);
        
        $zipPath = '#'.$match[1];
      }
    }
    
    if ($type == 'restore') {
      $this->request->post['import_extension'] = 'sql';
    }
    
    if (!empty($this->request->post['import_compression']) && in_array($this->request->post['import_compression'], array('gz', 'bz2', 'zip'))) {
      $compression = $data['compression'] = $this->request->post['import_compression'];
    } else {
      $compression = $data['compression'] = strtolower(pathinfo($this->request->post['import_file'], PATHINFO_EXTENSION));
    }
    
    $data['import_extensions'] = array('csv', 'xml', 'xlsx', 'json', 'ods', 'txt', 'tsv');
    
    if (file_exists(self::$LIBRARY_PATH . 'PHPExcel/PHPExcel.php') && version_compare(VERSION, '4', '<')) {
      $data['import_extensions'] = array('csv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'txt', 'tsv');
    }
    
    if (!empty($this->request->post['import_extension']) && in_array($this->request->post['import_extension'], $data['import_extensions'])) {
      $filetype = $data['filetype'] = $this->request->post['import_extension'];
    } else {
      $filetype = $data['filetype'] = strtolower(pathinfo($this->request->post['import_file'], PATHINFO_EXTENSION));
    }
    
    $compStream = '';
    
    if (in_array($compression, array('gz', 'bz2', 'zip'))) {
      switch ($compression) {
        case 'gz': $compStream = 'compress.zlib://'; break;
        case 'bz2': $compStream = 'compress.bzip2://'; break;
        case 'zip': 
          $compStream = 'zip://';
          if (empty($zipPath)) {
            $zipPath = '#'.pathinfo($this->request->post['import_file'], PATHINFO_FILENAME);
            
            $zipPath = preg_replace('~(csv|xml|xls|xlsx) \(\d+\)$~', '$1', $zipPath);
            
            $zipPath = str_replace(array('-csv', '-xml', '-xls', '-xlsx'), array('.csv', '.xml', '.xls', '.xlsx'), $zipPath);
          }
        break;
        default: $compStream = ''; break;
      }
      
      if ($filetype == $compression) {
        $filetype = $data['filetype'] = strtolower(pathinfo(pathinfo($this->request->post['import_file'], PATHINFO_FILENAME), PATHINFO_EXTENSION));
      }
    }
    
    if ($filetype == 'json' && version_compare(phpversion(), '7', '<')) {
      sleep(1);
      header('Content-type: application/json');
      echo json_encode(array('file_error' => 'JSON import is only possible in PHP 7.x'));
      die;
    }
    
    if ($filetype == 'xls' && version_compare(VERSION, '4', '>=')) {
      sleep(1);
      header('Content-type: application/json');
      echo json_encode(array('file_error' => 'XLS import is not possible in OC4, please convert it to xlsx'));
      die;
    }
    
    $data['importLabels'] = array();
    $importLabels = $this->db->query("SELECT import_batch FROM " . DB_PREFIX . "product WHERE import_batch <> '' GROUP BY import_batch")->rows;
    
    foreach ($importLabels as $importLabel) {
      $data['importLabels'][$importLabel['import_batch']] = $importLabel['import_batch'];
    }
    
    foreach (glob(self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/*.cfg') as $profileFile) {
      $prof = include $profileFile;
      
      if (!empty($prof['import_label'])) {
        $data['importLabels'][$prof['import_label']] = $prof['import_label'];
      }
    }
    
    // transform date tag, must be formatted like {date:d-m-Y}
    if (!empty($this->request->post['import_file']) && preg_match_all('/\{date:(.+?)?\}/', $this->request->post['import_file'], $pregResults)) {
      foreach ($pregResults[1] as $dateFormat) {
        $dateData = explode('|', $dateFormat);
        $this->request->post['import_file'] = str_replace('{date:'.$dateFormat.'}', date($dateData[0], (isset($dateData[1]) ? strtotime($dateData[1]) : time())), $this->request->post['import_file']);
      }
    }
    
    // test if file exists
    if ($this->request->post['import_source'] == 'ftp') {
      if (!extension_loaded('ftp')) {
        sleep(1);
        header('Content-type: application/json');
        echo json_encode(array('file_error' => 'FTP functions not active, make sure to enable "ftp" extension for your PHP'));
        die;
      }
      
      $this->request->post['import_ftp'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $this->request->post['import_ftp']);
      $this->request->post['import_file'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $this->request->post['import_file']);
      
      $this->request->post['import_ftp'] = str_replace('?', '%3F', $this->request->post['import_ftp']);
      
      $ftp_data = parse_url(html_entity_decode($this->request->post['import_ftp'], ENT_QUOTES, 'UTF-8'));
      
      if (!empty($ftp_data['user'])) {
        $ftp_data['user'] = urldecode($ftp_data['user']);
      }
      
      if (!empty($ftp_data['pass'])) {
        $ftp_data['pass'] = urldecode($ftp_data['pass']);
      }
      
      $port = (!empty($ftp_data['port'])) ? $ftp_data['port'] : 21;

      // sftp
      if (!empty($ftp_data['scheme']) && $ftp_data['scheme'] == 'sftp') {
        if (!function_exists('ssh2_connect')) {
          sleep(1);
          header('Content-type: application/json');
          echo json_encode(array('file_error' => 'Function ssh2_connect not found, make sure to install libssh2 extension for your PHP'));
          die;
        }
        
        $connection = ssh2_connect($ftp_data['host'], (!empty($ftp_data['port']) ? $ftp_data['port'] : 22));
        ssh2_auth_password($connection, $ftp_data['user'], $ftp_data['pass']);

        $sftp_handle = ssh2_sftp($connection);
      } else {
        // ftp and ftps
        if (!empty($ftp_data['scheme']) && $ftp_data['scheme'] == 'ftps') {
          $ftp_handle = ftp_ssl_connect($ftp_data['host'], $port);
        } else {
          $ftp_handle = ftp_connect($ftp_data['host'], $port);
        }
  
        if (!@ftp_login($ftp_handle, $ftp_data['user'], $ftp_data['pass'])) {
          sleep(1);
          header('Content-type: application/json');
          echo json_encode(array('file_error' => $this->language->get('error_ftp_login_incorrect')));
          die;
        }
  
        if (ftp_size($ftp_handle, $this->request->post['import_file']) == -1) {
          sleep(1);
          header('Content-type: application/json');
          echo json_encode(array('file_error' => $this->language->get('error_file_not_found') . ' - ' . $this->request->post['import_file']));
          die;
        }
      }
    } else if ($this->request->post['import_source'] == 'url') {
      //$headers = @get_headers($this->request->post['import_file']);
      
      $this->request->post['import_file'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $this->request->post['import_file']);
      
      if (strpos($this->request->post['import_file'], 'https://www.dropbox.com/') === 0 && !strpos($this->request->post['import_file'], 'dl=1')) {
        if (strstr($this->request->post['import_file'], '?', true)) {
          $this->request->post['import_file'] = $this->request->post['import_file'] . '&dl=1';
        } else {
          $this->request->post['import_file'] = $this->request->post['import_file'] . '?dl=1';
        }
      }
      
      if (strpos($this->request->post['import_file'], '.google.com/') && !strpos($this->request->post['import_file'], 'export') && !strpos($this->request->post['import_file'], 'output')) {
        if (strpos($this->request->post['import_file'], 'docs.google.com/spreadsheets')) {
          // remove params
          if (strstr($this->request->post['import_file'], '?', true)) {
            $this->request->post['import_file'] = strstr($this->request->post['import_file'], '?', true);
          }
          
          $this->request->post['import_file'] = str_replace('/edit', '/export?format=csv', $this->request->post['import_file']);
        } else {
          $linkData = explode('/', $this->request->post['import_file']);
          $fileCode = false;
          
          foreach ($linkData as $k => $param) {
            if ($param == 'd') {
              $fileCode = $linkData[$k+1];
            }
          }
          
          if ($fileCode) {
            $this->request->post['import_file'] = 'https://drive.google.com/uc?id='.$fileCode.'&export=download';
          } else {
            sleep(1);
            header('Content-type: application/json');
            echo json_encode(array('file_error' => 'Unable to find google file hash code'));
            die;
          }
        }
      }
      
      if (!in_array($filetype, array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
        $headerFiletype = $this->getHeaderFileType(html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8'));
        if (!in_array(strtolower($filetype), array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
          $filetype = $data['filetype'] = $headerFiletype;
        }
      }
      
      if (!in_array($filetype, array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
        sleep(1);
        header('Content-type: application/json');
        echo json_encode(array('file_error' => sprintf($this->language->get('error_extension'), $filetype)));
        die;
      }
      
      //$this->request->post['import_file'] = $this->downloadFile($this->request->post['import_file']);
      
      /* Some servers return 403 when trying to access headers but access to file is ok, so better check the download
      if (!stripos($headers[0], '200 OK')) {
        sleep(1);
        echo 'file_not_found';
        die;
      }
      */
    } else if ($this->request->post['import_source'] == 'api') {
      if (!$this->user->hasPermission('modify', self::$LINK)) {
        sleep(1);
        header('Content-type: application/json');
        echo json_encode(array('file_error' => 'API cannot be tested in demo please contact support team if you want us to check your API'));
        die;
      }
      
      if (!in_array($filetype, array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
        $filetype = $data['filetype'] = 'json';
      }
    } else if ($this->request->post['import_source'] == 'path') {
      if (!file_exists(html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8'))) {
        sleep(1);
        header('Content-type: application/json');
        echo json_encode(array('file_error' => $this->language->get('error_file_not_found')));
        die;
      }
      
      if (!in_array($filetype, array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
        $headerFiletype = $this->getHeaderFileType(html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8'));
        if (in_array(strtolower($filetype), array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
          $filetype = $data['filetype'] = $headerFiletype;
        }
      }
      
      if (!in_array($filetype, array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
        sleep(1);
        header('Content-type: application/json');
        echo json_encode(array('file_error' => sprintf($this->language->get('error_extension'), $filetype)));
        die;
      }
    }
    
    // reset temp file
    if (isset($this->session->data['univimport_temp_file'])) {
      unset($this->session->data['univimport_temp_file']);
    }
    
    if ($this->request->post['import_source'] == 'upload') {
      $import_file = DIR_CACHE.'universal_import/'.str_replace(array('../', '..\\'), '', $this->request->post['import_file']);
      
      // extract file if is archive
      if ($compStream) {
        $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($import_file, PATHINFO_FILENAME);
        
        // check zip file path
        if ($compression == 'zip') {
          $zip = new ZipArchive();
          if ($zip->open($import_file) === TRUE) {
            if ($zip->locateName(substr($zipPath, 1)) === false) {
              sleep(1);
              header('Content-type: application/json');
              echo json_encode(array('file_error' => sprintf($this->language->get('error_zip_file_not_found'), substr($zipPath, 1))));
              die;
            }
          } else {
            echo 'Failed code:'. $res;
          }
        }
        
        copy($compStream . $import_file . $zipPath, $extractedFile);
        $this->session->data['univimport_temp_file'] = $import_file = $extractedFile;
      }
    } else if (!empty($this->request->post['import_file']) && substr($this->request->post['import_file'], 0, 5) == 'PROC:') {
      $import_proc = substr($this->request->post['import_file'], 5);
      
      if (strpos($import_proc, '|')) {
        $this->request->post['params'] = substr(strstr($import_proc, '|'), 1);
        $import_proc = strstr($import_proc, '|', true);
      }
      
      $import_file = DIR_CACHE.'universal_import/proc-'.uniqid().'.'.$filetype;
      
      $this->session->data['univimport_temp_file'] = $import_file;
      
      list($transformClass, $transformMethod) = explode('/', $import_proc);
      
      $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
      $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
      
      if (substr($transformMethod, 0, 4) != 'row_' && substr($transformMethod, 0, 5) != 'func_') {
        $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
        $transform = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($import_file, $this->request->post);
      }
      
      if (isset($transform['import_file'])) {
        $import_file = $this->session->data['univimport_temp_file'] = $this->request->post['import_file'] = pathinfo($transform['import_file'], PATHINFO_BASENAME);
      }
      
      if (isset($transform['filetype'])) {
        $filetype = $data['filetype'] = $transform['filetype'];
      }
      
    } else if ($this->request->post['import_source'] == 'url') {
      $import_file = DIR_CACHE.'universal_import/remote-'.uniqid().'.'.$filetype;
      
      if ($compStream) {
        $import_file = DIR_CACHE.'universal_import/remote-'.uniqid().'.'.$compression;
      }
      
      // copy remote file in temp file
      $localCopy = fopen($import_file, "w+");
      $ch = curl_init();
      curl_setopt($ch, CURLOPT_URL, html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8'));
      //curl_setopt($ch, CURLOPT_ENCODING, '');
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
      curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt($ch, CURLOPT_FAILONERROR, true);
      //curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:30.0) Gecko/20100101 Firefox/30.0');
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
      curl_setopt($ch, CURLOPT_COOKIEJAR, '');
      curl_setopt($ch, CURLOPT_REFERER, HTTP_SERVER);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
      curl_setopt($ch, CURLOPT_FILE, $localCopy);
      
      if (false) {
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
      }
      
      $dlSuccess = curl_exec($ch);
      //$info = curl_getinfo($ch);
      
      if ($dlSuccess) {
        fclose($localCopy);
        // extract file if is archive
        if ($compStream) {
          $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($import_file, PATHINFO_FILENAME) . '.' . $filetype;
          
          if (is_numeric(str_replace('#', '', $zipPath))) {
            $getFileIndex = str_replace('#', '', $zipPath);
            
            $zip = new ZipArchive;
          
            if ($zip->open($import_file)) {
              $zipPath = '#'.$zip->getNameIndex($getFileIndex);
              $zip->close();  
            } else {
              // error cannot open zip
            }
          }
          
          copy($compStream . $import_file . $zipPath, $extractedFile);
          $this->session->data['univimport_temp_file'] = $import_file = $extractedFile;
        } else {
          $this->session->data['univimport_temp_file'] = $import_file;
        }
        
        curl_close($ch);
      } else if(curl_errno($ch)) {
        sleep(1);
        header('Content-type: application/json');
        echo json_encode(array('file_error' => sprintf($this->language->get('error_curl'), curl_error($ch), html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8'))));
        fclose($localCopy);
        curl_close($ch);
        die;
      }
    
    } else if ($this->request->post['import_source'] == 'api') {
      $import_file = DIR_CACHE.'universal_import/api-'.uniqid().'.'.$filetype;
      
      if ($compStream) {
        $import_file = DIR_CACHE.'universal_import/api-'.uniqid().'.'.$compression;
      }
      
      $this->session->data['obui_current_page'] = 0;
      $this->session->data['obui_next_page'] = $this->session->data['obui_next_page_path'] = '';
      
      $this->loadAPI($this->request->post, $import_file);
      
    } else if ($this->request->post['import_source'] == 'ftp') {
      $import_file = DIR_CACHE.'universal_import/ftp-'.uniqid().'.'.$filetype;
      //$import_file = DIR_CACHE . 'universal_import/ftp-'.uniqid().$this->request->post['import_file'];

      if (!empty($ftp_data['scheme']) && $ftp_data['scheme'] == 'sftp') {
        if (!$remote = @fopen('ssh2.sftp://' . $sftp_handle . $this->request->post['import_file'], 'r')) {
          sleep(1);
          header('Content-type: application/json');
          echo json_encode(array('file_error' => 'Unable to find remote file: ' . $this->request->post['import_file']));
          die;
        }
        
        if (!$local = @fopen($import_file, 'w')) {
          sleep(1);
          header('Content-type: application/json');
          echo json_encode(array('file_error' => 'Unable to create local file: ' . $import_file));
          die;
        }
        
        $read = 0;
        $filesize = filesize('ssh2.sftp://' . $sftp_handle . $this->request->post['import_file']);
        
        while ($read < $filesize && ($buffer = fread($remote, $filesize - $read))) {
          $read += strlen($buffer);
          
          if (fwrite($local, $buffer) === FALSE) {
            sleep(1);
            header('Content-type: application/json');
            echo json_encode(array('file_error' => 'Unable to write local file: ' . $import_file));
            die;
          }
        }
        
        fclose($local);
        fclose($remote);
      } else {
        // enable passive mode
        if (version_compare(phpversion(), '7', '>=')) {
          ftp_set_option($ftp_handle, FTP_USEPASVADDRESS, false); // only in PHP7
        }
        
        ftp_pasv($ftp_handle, true);
        
        // download the file
        //$res = ftp_get($ftp_handle, $import_file, $this->request->post['import_file'], FTP_BINARY);
        $res = ftp_get($ftp_handle, $import_file, $this->request->post['import_file'], FTP_ASCII);
        
        if (!$res) {
          sleep(1);
          header('Content-type: application/json');
          echo json_encode(array('file_error' => $this->language->get('error_ftp_copy_failed')));
          ftp_close($ftp_handle);
          die;
        }

        ftp_close($ftp_handle);
      }
      
      // copy remote file in temp file
      // copy($compStream . $this->request->post['import_ftp'].html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8') . $zipPath, $import_file);
      
      // extract file if is archive
      if ($compStream) {
        $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($import_file, PATHINFO_FILENAME);
        copy($compStream . $import_file . $zipPath, $extractedFile);
        $this->session->data['univimport_temp_file'] = $import_file = $extractedFile;
      }
      
      $this->session->data['univimport_temp_file'] = $import_file;
    } else {
      $import_file = $this->request->post['import_file'];
      
      // extract file if is archive
      if ($compStream) {
        $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($import_file, PATHINFO_FILENAME);
        copy($compStream . $import_file . $zipPath, $extractedFile);
        $this->session->data['univimport_temp_file'] = $import_file = $extractedFile;
      }
    }
    
    if (in_array($type, array('product', 'category', 'information', 'manufacturer'))) {
      $this->language->load('catalog/'.$type);
    }
    
    if (in_array($type, array('attribute', 'filter', 'car_shop'))) {
      $this->language->load('catalog/product');
    }
    
    if (!empty($this->request->post['import_transformer'])) {
      list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
      
      $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
      $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
      
      if (substr($transformMethod, 0, 4) != 'row_' && substr($transformMethod, 0, 5) != 'func_') {
        $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
        $transform = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($import_file, $this->request->post);
        
        if (isset($transform['import_file'])) {
          $this->session->data['univimport_temp_file'] = $import_file = $transform['import_file'];
        }
      
        if (isset($transform['filetype'])) {
          $filetype = $data['filetype'] = $transform['filetype'];
        }
      }
    }
    
    // set profile
    $data['profile'] = array();
    if (!empty($this->request->post['profile'])) {
      $data['profile'] = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }

    $data['separators'] = $this->separators;
    
    if (isset($this->{'identifiers_'.$type})) {
      $data['identifiers'] = $this->{'identifiers_'.$type};
    } else {
      $data['identifiers'] = $this->identifiers_common;
    }
    
    if (in_array($type, array('attribute', 'filter', 'car_shop'))) {
      $data['identifiers_product'] = $this->identifiers_product;
    }
    
    if (in_array($type, array('filter'))) {
      $data['identifiers_category'] = $this->identifiers_category;
    }
    
    if (in_array($type, array('review'))) {
      $data['identifiers'] = $this->identifiers_product;
    }
    
    if ($type == 'order_status' && $this->config->get('ordIdMan_rand_ord_num')) {
      $data['identifiers'][] = 'order_id_user';
    }
    
    // auto-detect item node (depth=1, repeated at least 2 times)
    if ($data['filetype'] == 'xml') {
      libxml_use_internal_errors(true);
      
      $xml = new \XMLReader;
      //$xml->open($import_file, 'ISO-8859-1');
      
      if (!empty($this->request->post['encoding']) && $this->request->post['encoding'] != 'pass') {
        $xml->open($import_file, $this->request->post['encoding']);
      } else {
        $xml->open($import_file);
      }
      
      $found = false;
      $prev_name = null;
      
      while ($xml->read() && !$found) {
        if ($xml->nodeType == \XMLReader::ELEMENT && $xml->depth === 1) {
          if ($prev_name === $xml->name) {
            $found = $prev_name;
          }
          $prev_name = $xml->name;
        }
      }
      
      $data['xml_node'] = $found ? $found : 'product';
      
      if (libxml_get_errors()) {
        echo '<div class="alert alert-warning">There is an error while reading XML (sometimes this is non-blocking so you can continue to import):';
        foreach (libxml_get_errors() as $error) {
          echo '<br/>'.$error->message.' on line '.$error->line.' - column '.$error->column;
        }
        echo '</div>';

        libxml_clear_errors();
      }
    }
    
    $data['sheets'] = array();
    
    if ($data['filetype'] == 'ods' || $data['filetype'] == 'xls' || $data['filetype'] == 'xlsx') {
      $data['sheets'] = $this->getSheets();
    }
    
    // get example rows
    /*
    $csv = $this->getDataRows(2, true);
    
    $data['rows'] = &$csv;
    
    if ($data['filetype'] != 'xml') {
      if (!empty($this->request->post['csv_header'])) {
        $data['columns'] = array_shift($csv);
      } else {
        $data['columns'] = array_keys($csv[0]);
        foreach ($data['columns'] as &$col) {
          $col = $this->language->get('text_column') . '_' . $col;
        }
      }
    }
    */
    
    $template = 'universal_import_settings';
    
    if ($type == 'restore') {
      $template = 'universal_import_restore_settings';
    }
    
    if (version_compare(VERSION, '4', '>=')) {
      $tpl = new \Opencart\System\Library\Template('template');
      $tpl->addPath('extension/universal_import', DIR_EXTENSION . self::MODULE . '/admin/view/template/');
      $this->response->setOutput($tpl->render('extension/universal_import/module/'.$template, $data));
    } else if (version_compare(VERSION, '3', '>=')) {
      $this->config->set('template_engine', 'template');
      $this->response->setOutput($this->load->view('module/'.$template, $data));
    } else if (version_compare(VERSION, '2', '>=')) {
			$this->response->setOutput($this->load->view('module/'.$template.'.tpl', $data));
		} else {
			$this->data = &$data;
			$this->template = 'module/universal_import_settings.tpl';
			$this->response->setOutput($this->render());
		}
  }
  
  public function import_step3() {
    if (version_compare(VERSION, '4', '>=')) {
      $data['_template_path'] = DIR_EXTENSION . self::MODULE . '/admin/view/template/';
    } else {
      $data['_template_path'] = DIR_TEMPLATE;
    }
    
    $data['_language'] = $this->language;
		$data['_config'] = $this->config;
    
    $data['orig_type'] = $orig_type = $this->request->post['import_type'];
    $data['update'] = $update = strpos($this->request->post['import_type'], '_update');
    $data['type'] = $type = str_replace('_update', '', $this->request->post['import_type']);
    
    $data['filetype'] = !empty($this->request->post['import_filetype']) ? $this->request->post['import_filetype'] : strtolower(pathinfo($this->request->post['import_file'], PATHINFO_EXTENSION));
    $this->request->post['import_file'] = html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8');
    
    if ($this->request->post['import_source'] == 'url' && substr($this->request->post['import_file'], 0, 8) == '>CURRENT') {
      preg_match('/\{(.+)\}/', $this->request->post['import_file'], $match);
      
      if (!empty($match[0])) {
        $params = json_decode($match[0], true);
      }
      
      $this->request->post['import_source'] = $filetype = $data['filetype'] = 'db';
    }
    
    if (!empty($this->request->post['import_file']) && $this->request->post['import_file'] == 'db') {
      $filetype = $data['filetype'] = 'db';
    }
    
    $subtype = $data['subtype'] = !empty($this->request->post['import_subtype']) ? $this->request->post['import_subtype'] : '';
    
    if (in_array($type, array('product', 'category', 'information', 'manufacturer'))) {
      $this->language->load('catalog/'.$type);
    } else if ($type == 'order') {
      $this->language->load('sale/order');
    }

		$data['languages'] = $this->languages;
    
    // get installed modules
    if (version_compare(VERSION, '4', '>=')) {
      $this->load->model('setting/extension');
      $extensionsQuery = $this->model_setting_extension->getInstalls();
      foreach ($extensionsQuery as $ext) {
        $data['installed_modules'][] = $ext['code'];
      }
    } else if (version_compare(VERSION, '3', '>=')) {
      $this->load->model('setting/extension');
			$extension_model = $this->model_setting_extension;
      $data['installed_modules'] = $extension_model->getInstalled('module');
    } else if (version_compare(VERSION, '2', '>=')) {
      $this->load->model('extension/extension');
			$extension_model = $this->model_extension_extension;
      $data['installed_modules'] = $extension_model->getInstalled('module');
		} else {
			$this->load->model('setting/extension');
			$extension_model = $this->model_setting_extension;
      $data['installed_modules'] = $extension_model->getInstalled('module');
		}
    
    if (in_array($type, array('product', 'category', 'information'))) {
      $this->load->model('design/layout');
      $layouts = $this->model_design_layout->getLayouts();
      
      $data['layouts'] = array('' => '');
      foreach ($layouts as $layout) {
        $data['layouts'][$layout['layout_id']] = $layout['name'];
      }
    }
    
    $data['import_transformers'] = array();
    $transformers = glob(self::$PREPROC_PATH.'*.php');
    
    if ($transformers) {
      foreach ($transformers as $file) {
        $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.basename($file, '.php'));
        
        if (version_compare(VERSION, '4', '>=')) {
          $class_methods = get_class_methods('Opencart\\Admin\\Model\\Extension\\UniversalImport\\GkdImport\\Transformer\\'.ucfirst(basename($file, '.php')));
        } else {
          $class_methods = get_class_methods('ModelGkdImportTransformer'.ucfirst(basename($file, '.php')));
        }
        
        foreach ($class_methods as $method) {
          if (substr($method, 0, 2) == '__') continue;
          if (substr($method, 0, 5) != 'func_') continue;
          if ($method == 'hidden') break;
          
          $data['import_transformers'][] = basename($file, '.php').'/'.$method;
        }
      }
    }
    
    natsort($data['import_transformers']);
    
    // product
    if ($type == 'product') {
      // vars
      $data['config_length_class_id'] = $this->config->get('config_length_class_id');
      $data['config_weight_class_id'] = $this->config->get('config_weight_class_id');
      
      // categories
      $this->load->model('catalog/category');
      $categories = $this->model_catalog_category->getCategories(array());
      
      $data['categories'][''] = '';
      foreach ($categories as $category) {
        $data['categories'][$category['category_id']] = $category['name'];
      }
      
      // filters
      $this->load->model('catalog/filter');
      
      if (version_compare(VERSION, '4.1', '>=')) {
        $this->load->model('catalog/filter_group');
        $filter_groups = $this->model_catalog_filter_group->getFilterGroups(array());
      } else if (version_compare(VERSION, '4', '>=')) {
        $filter_groups = $this->model_catalog_filter->getGroups(array());
      } else {
        $filter_groups = $this->model_catalog_filter->getFilterGroups(array());
      }
      
      $data['filter_groups'][''] = '';
      foreach ($filter_groups as $filter_group) {
        $data['filter_groups'][$filter_group['filter_group_id']] = $filter_group['name'];
      }
      
      $filters = $this->model_catalog_filter->getFilters(array());
      
      $data['filters'][''] = '';
      
      foreach ($filters as $filter) {
        if (isset($filter['filter_group'])) {
          $data['filters'][$filter['filter_id']] = $filter['filter_group'] . ' > ' . $filter['name'];
        } else  {
          $data['filters'][$filter['filter_id']] = $filter['group'] . ' > ' . $filter['name'];
        }
      }
      
      // manufacturers
      $this->load->model('catalog/manufacturer');
      $manufacturers = $this->model_catalog_manufacturer->getManufacturers();
      
      $data['manufacturers'][''] = '';
      foreach ($manufacturers as $manufacturer) {
        $data['manufacturers'][$manufacturer['manufacturer_id']] = $manufacturer['name'];
      }
      
      // tax classes
      $this->load->model('localisation/tax_class');
      $data['tax_classes'] = $this->model_localisation_tax_class->getTaxClasses();
      
      // stock statuses
      $this->load->model('localisation/stock_status');
      $data['stock_statuses'] = $this->model_localisation_stock_status->getStockStatuses();

      // weight classes
      $this->load->model('localisation/weight_class');
      $data['weight_classes'] = $this->model_localisation_weight_class->getWeightClasses();

      // length classes
      $this->load->model('localisation/length_class');
      $data['length_classes'] = $this->model_localisation_length_class->getLengthClasses();
      
      // customer groups
      if (version_compare(VERSION, '2.1', '>=')) {
        $this->load->model('customer/customer_group');
        $customer_groups = $this->model_customer_customer_group->getCustomerGroups();
      } else {
        $this->load->model('sale/customer_group');
        $customer_groups = $this->model_sale_customer_group->getCustomerGroups();
      }
      
      foreach ($customer_groups as $cg) {
        $data['customer_groups'][$cg['customer_group_id']] = $cg['name'];
      }

      if ($update) {
        $data['extra_option_identifiers'] = array();
        $this->load->model('catalog/option');
        $data['product_options'] = $this->model_catalog_option->getOptions();
        
        $dbColsQuery = $this->db->query("SHOW COLUMNS FROM ".DB_PREFIX . "product_option_value")->rows;
        $dbColds = array();
        
        foreach ($dbColsQuery as $dbCol) {
          if (!in_array($dbCol['Field'], array ('product_option_value_id', 'product_option_id', 'product_id', 'option_id', 'option_value_id', 'quantity', 'subtract', 'price', 'price_prefix', 'points', 'points_prefix', 'weight', 'weight_prefix'))) {
            $data['extra_option_identifiers'][] = $dbCol['Field'];
          }
        }
      }
    } else if ($type == 'category') {
      // categories
      $this->load->model('catalog/category');
      $categories = $this->model_catalog_category->getCategories(array());
      
      $data['categories'][''] = '';
      foreach ($categories as $category) {
        $data['categories'][$category['category_id']] = $category['name'];
      }
    }
    
    if (in_array($type, array('customer', 'order'))) {
      $this->language->load('customer/customer');
      
      if (version_compare(VERSION, '2.1', '>=')) {
        $this->load->model('customer/customer_group');
        $customer_groups = $this->model_customer_customer_group->getCustomerGroups();
      } else {
        $this->load->model('sale/customer_group');
        $customer_groups = $this->model_sale_customer_group->getCustomerGroups();
      }
      
      foreach ($customer_groups as $cg) {
        $data['customer_groups'][$cg['customer_group_id']] = $cg['name'];
      }
      
      // Custom Fields
      $data['custom_fields'] = array();

      $filter_data = array(
        'sort'  => 'cf.sort_order',
        'order' => 'ASC'
      );

      if (version_compare(VERSION, '2', '>=')) {
        if (version_compare(VERSION, '2.1', '>=')) {  
          $this->load->model('customer/custom_field');
          $custom_fields = $this->model_customer_custom_field->getCustomFields($filter_data);
        } else {
          $this->load->model('sale/custom_field');
          $custom_fields = $this->model_sale_custom_field->getCustomFields($filter_data);
        }
      }

      foreach ($custom_fields as $custom_field) {
        if (version_compare(VERSION, '2', '>=')) {
          if (version_compare(VERSION, '4', '>=')) {  
            $custom_field_values = $this->model_customer_custom_field->getValues((int) $custom_field['custom_field_id']);
          } else if (version_compare(VERSION, '2.2', '>=')) {  
            $custom_field_values = $this->model_customer_custom_field->getCustomFieldValues($filter_data);
          } else {
            $custom_field_values = $this->model_sale_custom_field->getCustomFieldValues($filter_data);
          }
        }
        
        $data['custom_fields'][] = array(
          'custom_field_id'    => $custom_field['custom_field_id'],
          'custom_field_value' => $custom_field_values,
          'name'               => $custom_field['name'],
          'value'              => $custom_field['value'],
          'type'               => $custom_field['type'],
          'location'           => $custom_field['location'],
          'sort_order'         => $custom_field['sort_order']
        );
      }
      
    }

    if (in_array($type, array('order_status', 'order'))) {
      $this->load->model('localisation/order_status');
      $order_statuses = $this->model_localisation_order_status->getOrderStatuses();
      foreach ($order_statuses as $order_status) {
        $data['order_statuses'][$order_status['order_status_id']] = $order_status['name'];
      }
      
      if ($type == 'order_status' && $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "order` LIKE 'tracking_carrier'")->row) {
        $data['qosu_enabled'] = true;
      }
    }
    
    if (in_array($type, array('product', 'order'))) {
      $this->load->model('localisation/currency');
      $currencies = $this->model_localisation_currency->getCurrencies();
      
      foreach ($currencies as $currency) {
        $data['currencies'][$currency['code']] = $currency['code'];
      }
      
      // $data['installed_payments'] = $extension_model->getInstalled('payment');
      // $data['installed_shippings'] = $extension_model->getInstalled('shipping');
    }
    
    // stores
    $this->load->model('setting/store');
    $data['stores'] = array();
    $data['stores'][0] = $this->config->get('config_name');
    $stores = $this->model_setting_store->getStores();
    foreach ($stores as $store) {
      $data['stores'][$store['store_id']] = $store['name'];
    }
    
    // get example rows
    $data['profile'] = array();
    
    if ($type == 'restore') {
      $csv = $this->getDataRows(2, true);
    } else if ($data['filetype'] == 'xml' || $data['filetype'] == 'json') {
      if (!empty($this->request->post['import_transformer'])) {
        $csv = $this->getDataRows(10, true);
      } else {
        $csv = $this->getDataRows(500, true);
      }
      
      if (!empty($csv)) {
        //$data['columns'] = array_combine(array_keys($csv[0]), array_keys($csv[0]));
        // get nodes on some rows
        $data['columns'] = array();
        foreach ($csv as $row) {
          $data['columns'] = array_merge($data['columns'], array_combine(array_keys($row), array_keys($row)));
        }
        
        // auto-detect
        if (empty($this->request->post['profile'])) {
          $data['profile'] = array_merge($this->request->post, array('columns' => $data['columns']));
          
          foreach ($data['profile']['columns'] as $col => $idx) {
            if (in_array($col, array('name', 'description', 'meta_title', 'meta_description', 'meta_keyword', 'tag'))) {
              foreach ($this->languages as $language) {
                $data['profile']['columns'][$type.'_description'][$language['language_id']][$col] = $idx;
              }
            } else if (preg_match('/address(\d+)_(.+)/', $col, $addressField)) {
              if (!empty($addressField[1]) && !empty($addressField[2])) {
                if ($addressField[2] == 'country' && !isset($data['profile']['columns']['address'.$addressField[1].'_country_id'])) {
                  $addressField[2] = 'country_id';
                }
                
                if ($addressField[2] == 'zone' && !isset($data['profile']['columns']['address'.$addressField[1].'_zone_id'])) {
                  $addressField[2] = 'zone_id';
                }
                
                $data['profile']['columns']['address'][$addressField[1]][$addressField[2]] = $idx;
              }
            }
          }
        }
      } else {
        ?>
        <div class="spacer"></div>
        
        <div class="alert alert-danger"><?php echo $this->language->get('error_xml_no_data'); ?></div>
        
        <div class="pull-right">
          <button type="button" class="btn btn-default cancel" data-step="3"><i class="fa fa-reply"></i> <?php echo $this->language->get('text_previous_step'); ?></button>
        </div>
        
        <div class="spacer"></div>
        <?php
        exit;
      }
      
      //$csv = $this->getDataRows(2, true);
      $newcsv = array();
      $newcsv[] = array_shift($csv);
      $newcsv[] = array_shift($csv);
      
      $csv = $newcsv;
    } else if (!empty($this->request->post['csv_header'])) {
      $csv = $this->getDataRows(1 + (int) $this->request->post['csv_header'], true);
      
      $data['columns'] = array();
      
      if (!empty($csv)) {
        $data['columns'] = array_shift($csv);
        
        if ($this->request->post['csv_header'] == 2) {
          $data['columns'] = array_shift($csv);
        }
      }
      
      /*
      foreach ($data['columns'] as $key => &$col) {
        $col .= ' (' . substr($csv[0][$key], 0, 20).(count($csv[0][$key])>20 ? '...':'').')';
      }
      */
      
      // auto-detect
      //if (empty($this->request->post['profile']) && !empty($data['columns'])) {
      if (!empty($data['columns']) && is_array($data['columns'])) {
        foreach ($data['columns'] as $k => $col) {
          if (!$col) $data['columns'][$k] = 'column_' . ($k+1);
        }
        
        if (empty($this->request->post['profile'])) {
          $data['profile'] = array_merge($this->request->post, array('columns' => array_flip($data['columns'])));
        
          foreach ($data['profile']['columns'] as $col => $idx) {
            if (in_array($col, array('name', 'description', 'meta_title', 'meta_description', 'meta_keyword', 'tag'))) {
              foreach ($this->languages as $language) {
                $data['profile']['columns'][$type.'_description'][$language['language_id']][$col] = $idx;
              }
            }
          }
        }
      }
    } else if ($data['filetype'] == 'db') {
      $csv = $this->getDataRows(2, true);
      $data['columns'] = array_combine(array_keys($csv[0]), array_keys($csv[0]));
      $data['profile']['columns'] = array();
    } else {
      $csv = $this->getDataRows(2, true);
      
      $data['columns'] = array_keys($csv[0]);
      foreach ($data['columns'] as &$col) {
        $col = $this->language->get('text_column') . '_' . $col;
      }
    }
    
    if ($type == 'customer') {
      if (!empty($data['columns'])) {
        $data['address_number'] = count(preg_grep( "/_city$/", $data['columns']));
      }
      
      if (empty($data['address_number'])) {
        $data['address_number'] = 5;
      }
    }
    
    // set profile
    if (!empty($this->request->post['profile'])) {
      $data['profile'] = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }
    
    $data['profile'] = array_merge($data['profile'], $this->request->post);
    
    $data['profile']['filetype'] = $data['filetype'];
    
    $data['profile']['import_transformers'] = $data['import_transformers'];
    $data['rows'] = &$csv;
    
    if (!empty($this->session->data['obui_warning'])) {
      echo '<div class="alert alert-warning"><i class="fa fa-exclamation-circle"></i> '.$this->session->data['obui_warning'].'</div>';
      unset($this->session->data['obui_warning']);
    }
    
    if (!empty($this->session->data['obui_error'])) {
      echo '<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i>'.$this->session->data['obui_error'].'</div>';
      unset($this->session->data['obui_error']);
    }
    
    // for tpl call
    if ($update) {
      $type .= '_update';
    }
    
    $subtype = $subtype ? '_'.$subtype : '';
    
    if (version_compare(VERSION, '4', '>=')) {
      $template = new \Opencart\System\Library\Template('template');
      $template->addPath('extension/universal_import', DIR_EXTENSION . self::MODULE . '/admin/view/template/');
      $this->response->setOutput($template->render('extension/universal_import/module/universal_import_'.$type.$subtype, $data));
    } else if (version_compare(VERSION, '3', '>=')) {
      $this->config->set('template_engine', 'template');
			$this->response->setOutput($this->load->view('module/universal_import_'.$type.$subtype, $data));
    } else if (version_compare(VERSION, '2', '>=')) {
			$this->response->setOutput($this->load->view('module/universal_import_'.$type.$subtype.'.tpl', $data));
		} else {
			$this->data = &$data;
			$this->template = 'module/universal_import_'.$type.'.tpl';
			$this->response->setOutput($this->render());
		}
  }
  
  public function import_step4() {
    if (self::benchmark) {
      $start_time = time();
    }
    
    $data['_language'] = $this->language;
		$data['_config'] = $this->config;
    $data['token'] = $this->token;
    $data['module_route'] = self::$LINK;
    $data['route_sep'] = version_compare(VERSION, '4', '<') ? '/' : '|';
    $data['module_route_sep'] = self::$LINK . $data['route_sep'];
    
    $data['update'] = $update = strpos($this->request->post['import_type'], '_update');
    $data['type'] = $type = str_replace('_update', '', $this->request->post['import_type']);
    $subtype = !empty($this->request->post['import_subtype']) ? '_'.$this->request->post['import_subtype'] : '';
    
    $data['filetype'] = !empty($this->request->post['import_filetype']) ? $this->request->post['import_filetype'] : strtolower(pathinfo($this->request->post['import_file'], PATHINFO_EXTENSION));
    
    $this->request->post['import_file'] = html_entity_decode($this->request->post['import_file'], ENT_QUOTES, 'UTF-8');
    
    $data['languages'] = $this->languages;
    
    // reset session data
    $this->session->data['obui_init_done'] = false;
    unset($this->session->data['obui_import_log_saved']);
    $this->session->data['obui_import_start_time'] = time();
    
    $this->session->data['obui_total_rows'] = 0;
    
    $this->session->data['obui_current_page'] = 1;
    
    $this->session->data['obui_next_page'] = $this->session->data['obui_next_page_path'] = '';
    
    $this->session->data['obui_current_line'] = 0;
    
    $this->session->data['obui_processedId'] = array();
    
    $this->session->data['obui_processed_ids'] = array();
    
    $this->session->data['obui_errors'] = array();
    
    $this->session->data['obui_log'] = array();
    
    $this->session->data['obui_xfn_latest_value'] = array();
    
    $this->session->data['obui_processed'] = array(
      'processed' => 0,
      'inserted' => 0,
      'updated' => 0,
      'disabled' => 0,
      'deleted' => 0,
      'skipped' => 0,
      'error' => 0,
    );
    
    if (in_array($type, array('product', 'category', 'information', 'manufacturer'))) {
      $this->language->load('catalog/'.$type);
    } else if ($type == 'customer') {
      $this->language->load((version_compare(VERSION, '2.1', '>=') ? 'customer':'sale').'/customer');
    }
    
    if (in_array($type, array('product', 'category', 'information', 'manufacturer'))) {
      $this->load->model('catalog/'.$type);
    } else if ($type == 'customer') {
      $this->load->model((version_compare(VERSION, '2.1', '>=') ? 'customer':'sale').'/customer');
      // $customer_model = 'model_'.(version_compare(VERSION, '2.1', '>=') ? 'customer':'sale').'_customer';
    } else if ($type == 'order_status') {
      $this->load->model('sale/order');
      $this->load->model(self::$EXT_PATH.'gkd_import/order');
    }
    
    if (isset($this->request->post['item_exists']) && $this->request->post['item_exists'] == 'soft_update') {
      $data['soft_update'] = true;
      $data['alert_info'] = $this->language->get('info_soft_update_mode');
    }
    
    // set profile
    if (!empty($this->request->post['profile'])) {
      $data['profile'] = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }

    // tranform date tag, must be formatted like {date:d-m-Y}
    if (!empty($this->request->post['import_file']) && preg_match_all('/\{date:(.+?)?\}/', $this->request->post['import_file'], $pregResults)) {
      foreach ($pregResults[1] as $dateFormat) {
        $dateData = explode('|', $dateFormat);
        $this->request->post['import_file'] = str_replace('{date:'.$dateFormat.'}', date($dateData[0], (isset($dateData[1]) ? strtotime($dateData[1]) : time())), $this->request->post['import_file']);
      }
    }
    
    if (!empty($this->session->data['univimport_temp_file'])) {
      $import_file = $this->session->data['univimport_temp_file'];
    } else if ($this->request->post['import_source'] == 'upload') {
      $import_file = DIR_CACHE.'universal_import/'.str_replace(array('../', '..\\'), '', $this->request->post['import_file']);
    } else if ($this->request->post['import_source'] == 'ftp') {
      $import_file = $this->request->post['import_ftp'].$this->request->post['import_file'];
    } else {
      $import_file = $this->request->post['import_file'];
    }
    
    if (self::benchmark) {
      echo 'Initialization: ' . (time() - $start_time . "<br/>");
    }
    
    $currentSheet = !empty($this->request->post['sheet']) ? (int) $this->request->post['sheet'] : 0;
    $summary['total_rows'] = $last_row = $this->{self::$MODEL_PATH.'tool_universal_import'}->getTotalRows($import_file, !empty($this->request->post['csv_header']), !empty($this->request->post['xml_node']) ? $this->request->post['xml_node'] : '', $data['filetype'], $currentSheet, $this->request->post);
    
    if (self::benchmark) {
      echo 'getTotalRows(): ' . (time() - $start_time . "<br/>");
    }
    
    if (!empty($this->request->post['row_end']) && ($this->request->post['row_end']-1 < $summary['total_rows'] || $summary['total_rows'] < 0)) {
      $summary['total_rows'] = !empty($this->request->post['csv_header']) ? $this->request->post['row_end']-1 : $this->request->post['row_end'];
    }
    
    $start_row = !empty($this->request->get['start']) ? $this->request->get['start']-1 : 0;
    $min_row = !empty($this->request->post['csv_header']) ? 1 : 0;
    
    if (!empty($this->request->post['csv_header'])) {
      //$start_row++;
      $last_row++;
    }
    
    if ($start_row > $last_row-1) {
      $start_row = $last_row - 10;
    }
    
    if ($start_row < $min_row) {
      $start_row = $min_row;
    }
    
    // get example rows
    if (true) {
      $csv = $this->getDataRows(10, false, $start_row);
    } else {
      $csv = array();
    }
    
    if (self::benchmark) {
      echo 'getDataRows(): ' . (time() - $start_time . "<br/>");
    }
    
    if (!empty($this->request->post['csv_header'])) {
      //$start_row++;
    }
    
    $data['start_row'] = $start_row+1;
    
    $data['first_row'] = $min_row+1;
    $data['last_row'] = $last_row;
    
    $data['rows'] = &$csv;
    
    if ($type == 'restore') {
      $data['columns'] = array('query');
    } else if (!empty($this->request->post['csv_header'])) {
      $data['columns'] = array_shift($csv);
      
      if ($this->request->post['csv_header'] == 2) {
        $data['columns'] = array_shift($csv);
      }
    } else if (isset($csv[0]) && is_array($csv[0])) {
      $data['columns'] = array_keys($csv[0]);
      
      foreach ($data['columns'] as &$col) {
        $col = $this->language->get('text_column') . '_' . $col;
      }
    }
    
    if ($update) {
      $type .= '_update';
    }
    
    $this->load->model('setting/store');
    $data['stores'] = array();
    $data['stores'][0] = $this->config->get('config_name');
    
    $stores = $this->model_setting_store->getStores();
    
    foreach ($stores as $store) {
      $data['stores'][$store['store_id']] = $store['name'];
    }
    
    $stores = $data['stores'];
    
    // get data
    $data['simulate'] = array();
    foreach ($csv as $k => &$row) {
      $this->session->data['obui_current_line'] = $k+$start_row;
      try {
        $resArray = $this->{self::$MODEL_PATH.'tool_universal_import'}->{'process_' . $type . $subtype}($this->request->post, $row);
        
        if (empty($resArray['gkdIsResArray'])) {
          $resArray = array($resArray);
        } else {
          unset($resArray['gkdIsResArray']);
        }
        
        foreach ($resArray as $i => $res) {
          $data['simulate'][($k+$start_row+1).($i ? '-'.$i : '')] = $res;
        }
      } catch (Exception $e) {
        $this->session->data['obui_processed']['processed']++;
        $this->session->data['obui_processed']['error']++;
        $this->session->data['obui_errors'][] = $e->getMessage();
        
        $data['simulate'][$k+$start_row] = array(
          'row_status' => 'error',
        );
        
        $extraErrorInfo = '';
        
        $this->tool->log(array(
          'row' => $this->session->data['obui_current_line'],
          'status' => 'error',
          'title' => $this->language->get('text_simu_error'),
          'msg' => $e->getMessage() . ' in file ' . $e->getFile() . ' on line ' . $e->getLine() . $extraErrorInfo,
        ));
      }
    }
    
    if (self::benchmark) {
      echo 'Simulation: ' . (time() - $start_time . "<br/>");
    }
    
    foreach ($data['simulate'] as &$row) {
      /* do not hide
      if (empty($row['weight'])) {
        unset($row['weight_class_id']);
      }
      
      if (empty($row['width']) && empty($row['length']) && empty($row['height'])) {
        unset($row['length_class_id']);
      }
      */
      
      foreach ($row as $key => &$val) {
        // tax classes
        if ($key === 'tax_class_id') {
          $this->load->model('localisation/tax_class');
          $res = $this->model_localisation_tax_class->getTaxClass((int) $val);
          if (!empty($res['title'])) {
            $val = $res['title'];
          }
        }
        
        // stock statuses
        if ($key === 'stock_status_id') {
          $this->load->model('localisation/stock_status');
          $res = $this->model_localisation_stock_status->getStockStatus((int) $val);
          if (!empty($res['name'])) {
            $val = $res['name'];
          }
        }
        
        // weight classes
        if ($key === 'weight_class_id') {
          $this->load->model('localisation/weight_class');
          $res = $this->model_localisation_weight_class->getWeightClass((int) $val);
          if (!empty($res['title'])) {
            $val = $res['title'];
          }
        }
        
        // length classes
        if ($key === 'length_class_id') {
          $this->load->model('localisation/length_class');
          $res = $this->model_localisation_length_class->getLengthClass((int) $val);
          if (!empty($res['title'])) {
            $val = $res['title'];
          }
        }
        
        // stores
        if ($key === 'product_store') {
          foreach ($val as &$store_id) {
            if (is_numeric($store_id) && isset($stores[$store_id])) {
              $store_id = $stores[$store_id];
            }
          }
        }
      }
    }
    
    if (self::benchmark) {
      echo 'Preview formatting: ' . (time() - $start_time . "<br/>");
    }
    
    foreach ($data['simulate'] as &$simu) {
      $simu = array_filter($simu, array($this, 'filterEmptyArrays'));
    }
    
    $data['preview_errors'] = array();
    
    foreach($this->tool->logs as $log) {
      $data['preview_errors'][$log['row']][$log['status']][] = $log['msg'];
    }
    
    /*
    $data['errors'] = $this->session->data['obui_errors'];
    
    foreach ($this->session->data['obui_log'] as $error) {
      $data['errors'][] = '['.$this->language->get('text_row').' '.$error['row'].'] '.$error['title'].': '.$error['msg'];
    }
    */
    
    $data['processed'] = $this->session->data['obui_processed'];
    
    $this->request->post['summary'] = $summary;
    $data['summary'] = &$summary;
    
    // reset session data
    $this->session->data['obui_init_done'] = false;
    unset($this->session->data['obui_import_log_saved']);
    $this->session->data['obui_import_start_time'] = time();
    
    $this->session->data['obui_total_rows'] = 0;
    
    $this->session->data['obui_current_page'] = 1;
    
    $this->session->data['obui_next_page'] = $this->session->data['obui_next_page_path'] = '';
    
    $this->session->data['obui_current_line'] = 0;
    
    $this->session->data['obui_processedId'] = array();
    
    $this->session->data['obui_processed_ids'] = array();
    
    $this->session->data['obui_errors'] = array();
    
    $this->session->data['obui_log'] = array();
    
    $this->session->data['obui_xfn_latest_value'] = array();
    
    $this->session->data['obui_processed'] = array(
      'processed' => 0,
      'inserted' => 0,
      'updated' => 0,
      'disabled' => 0,
      'deleted' => 0,
      'skipped' => 0,
      'error' => 0,
    );
    
    // save current settings for process
    file_put_contents(DIR_CACHE . 'univ_import_process.cfg', '<?php return ' . var_export($this->request->post, true) . ';');
    
    $this->session->data['obui_progress'] = 0;
    $this->session->data['obui_last_position'] = 0;
    
    if (version_compare(VERSION, '4', '>=')) {
      $template = new \Opencart\System\Library\Template('template');
      $template->addPath('extension/universal_import', DIR_EXTENSION . self::MODULE . '/admin/view/template/');
      $this->response->setOutput($template->render('extension/universal_import/module/universal_import_check', $data));
    } else if (version_compare(VERSION, '3', '>=')) {
      $this->config->set('template_engine', 'template');
      $this->response->setOutput($this->load->view('module/universal_import_check', $data));
    } else if (version_compare(VERSION, '2', '>=')) {
			$this->response->setOutput($this->load->view('module/universal_import_check.tpl', $data));
		} else {
			$this->data = &$data;
			$this->template = 'module/universal_import_check.tpl';
			$this->response->setOutput($this->render());
		}
  }
  
  public function import_step5() {
    $data['_language'] = $this->language;
		$data['_config'] = $this->config;
    $data['token'] = $this->token;
    $data['config'] = $this->request->post['import_file'];
    $data['module_route'] = self::$LINK;
    $data['route_sep'] = version_compare(VERSION, '4', '<') ? '/' : '|';
    $data['module_route_sep'] = self::$LINK . $data['route_sep'];
    
    $data['type'] = $type = $this->request->post['import_type'];
    
    $data['demo_mode'] = !$this->user->hasPermission('modify', self::$LINK);
    
    if (in_array($type, array('product', 'category', 'information', 'manufacturer'))) {
      $this->language->load('catalog/'.$type);
    }
    
    $summary = array();
    
    // tranform date tag, must be formatted like {date:d-m-Y}
    if (!empty($this->request->post['import_file']) && preg_match_all('/\{date:(.+?)?\}/', $this->request->post['import_file'], $pregResults)) {
      foreach ($pregResults[1] as $dateFormat) {
        $dateData = explode('|', $dateFormat);
        $this->request->post['import_file'] = str_replace('{date:'.$dateFormat.'}', date($dateData[0], (isset($dateData[1]) ? strtotime($dateData[1]) : time())), $this->request->post['import_file']);
      }
    }
    
    if (!empty($this->session->data['univimport_temp_file'])) {
      $import_file = $this->session->data['univimport_temp_file'];
    } else if ($this->request->post['import_source'] == 'upload') {
      $import_file = DIR_CACHE.'universal_import/'.str_replace(array('../', '..\\'), '', $this->request->post['import_file']);
    } else if ($this->request->post['import_source'] == 'ftp') {
      $import_file = $this->request->post['import_ftp'].$this->request->post['import_file'];
    } else {
      $import_file = $this->request->post['import_file'];
    }
    
    $currentSheet = !empty($this->request->post['sheet']) ? (int) $this->request->post['sheet'] : 0;
    
    $summary['total_rows'] = $this->{self::$MODEL_PATH.'tool_universal_import'}->getTotalRows($import_file, !empty($this->request->post['csv_header']), !empty($this->request->post['xml_node']) ? $this->request->post['xml_node'] : '', $this->request->post['import_filetype'], $currentSheet, $this->request->post);
    
    if (!empty($this->request->post['row_end']) && ($this->request->post['row_end']-1 < $summary['total_rows'] || $summary['total_rows'] < 0)) {
      $summary['total_rows'] = !empty($this->request->post['csv_header']) ? $this->request->post['row_end']-1 : $this->request->post['row_end'];
    }
    
    $this->request->post['summary'] = $summary;
    $data['summary'] = &$summary;
    
    if (!empty($this->request->post['delete']) && !empty($this->request->post['delete_action']) && $this->request->post['delete_action'] == 'delete') {
      $data['warning_message'] = $this->language->get('warning_delete');
      //$data['delete'] = $this->request->post['delete'];
    }
    
    //$this->session->data['obui_current_line'] = empty($this->request->post['csv_header']) ? 0 : 1;
    
    // reset session data
    $this->session->data['obui_init_done'] = false;
    unset($this->session->data['obui_import_log_saved']);
    $this->session->data['obui_import_start_time'] = time();
    
    $this->session->data['obui_total_rows'] = 0;
    
    $this->session->data['obui_current_page'] = 1;
    
    $this->session->data['obui_next_page'] = $this->session->data['obui_next_page_path'] = '';
    
    $this->session->data['obui_current_line'] = 0;
    
    $this->session->data['obui_processedId'] = array();
    
    $this->session->data['obui_processed_ids'] = array();
    
    $this->session->data['obui_errors'] = array();
    
    $this->session->data['obui_log'] = array();
    
    $this->session->data['obui_xfn_latest_value'] = array();
    
    $this->session->data['obui_processed'] = array(
      'processed' => 0,
      'inserted' => 0,
      'updated' => 0,
      'disabled' => 0,
      'deleted' => 0,
      'skipped' => 0,
      'error' => 0,
    );
  
    // save current settings for process
    file_put_contents(DIR_CACHE . 'univ_import_process.cfg', '<?php return ' . var_export($this->request->post, true) . ';');
    
    $this->session->data['obui_progress'] = 0;
    $this->session->data['obui_last_position'] = 0;
    
    // set profile
    if (!empty($this->request->post['profile'])) {
      $data['profile'] = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }
    
    /*
    if (empty($data['profile']['import_label'])) {
      $data['profile']['import_label'] = str_replace(array('[profile]', '[day]', '[month]', '[year]'), array(!empty($this->request->post['profile'])?$this->request->post['profile']:'Import', date('d'), date('m'), date('Y')), $this->config->get('gkd_impexp_default_label'));
    }
    */
    
    if (version_compare(VERSION, '4', '>=')) {
      $template = new \Opencart\System\Library\Template('template');
      $template->addPath('extension/universal_import', DIR_EXTENSION . self::MODULE . '/admin/view/template/');
      $this->response->setOutput($template->render('extension/universal_import/module/universal_import_proceed', $data));
    } else if (version_compare(VERSION, '3', '>=')) {
      $this->config->set('template_engine', 'template');
      $this->response->setOutput($this->load->view('module/universal_import_proceed', $data));
    } else if (version_compare(VERSION, '2', '>=')) {
			$this->response->setOutput($this->load->view('module/universal_import_proceed.tpl', $data));
		} else {
			$this->data = &$data;
			$this->template = 'module/universal_import_proceed.tpl';
			$this->response->setOutput($this->render());
		}
  }
  
  public function delete_profile() {
    if (isset($this->request->post['import_type'])) {
      $folder = self::$PROFILE_PATH;
      $subFolder = $this->request->post['import_type'];
      $profile = str_replace('.', '', $this->request->post['profile']);
    } else {
      $folder = self::$EXPORT_PROFILE_PATH;
      $subFolder = $this->request->post['export_type'];
      $profile = str_replace('.', '', $this->request->post['export_profile']);
    }
    
    if (is_file($folder . '/' . $subFolder . '/' . $profile . '.cfg')) {
      unlink($folder . '/' . $subFolder . '/' . $profile . '.cfg');
    }
    
    header('Content-type: application/json');
    echo json_encode(array('success'=> 1));
    
    exit;
  }
  
  public function process() {
    $start_time = time();

    if (empty($this->session->data['obui_import_start_time'])) {
      $this->session->data['obui_import_start_time'] = time();
    }
    
    if (defined('GKD_CRON')) {
      // delete temp files
      if (glob(DIR_CACHE.'universal_import/*')) {
        foreach (glob(DIR_CACHE.'universal_import/*') as $file) {
          if (is_file($file) && filemtime($file) < time() - (($this->config->get('gkd_impexp_cache_delay') ? $this->config->get('gkd_impexp_cache_delay') : 24) * 3600)) {
            @unlink($file);
          }
        }
      }
      
      unset($this->session->data['univimport_temp_file']);
      
      if (is_file(self::$PROFILE_PATH . $this->request->get['type'] . '/' . trim($_GET['profile']) . '.cfg')) {
        $config = include self::$PROFILE_PATH . $this->request->get['type'] . '/' . trim($_GET['profile']) . '.cfg';
      } else {
        $this->tool->cron_log('⚠️ Profile not found: '.self::$PROFILE_PATH . $this->request->get['type'] . '/' . trim($_GET['profile']) . '.cfg', 'error');
        die('⚠️ Profile not found: '.self::$PROFILE_PATH . $this->request->get['type'] . '/' . trim($_GET['profile']) . '.cfg');
      }
      
      // copy some config vars for further use
      if (isset($config['import_auth'])) {
        $this->request->post['import_auth'] = $config['import_auth'];
      }
      
      if (isset($config['import_file'])) {
        $config['import_file'] = html_entity_decode($config['import_file'], ENT_QUOTES, 'UTF-8');
      }
      
      if (isset($this->request->get['label'])) {
        $this->request->post['import_label'] = $this->request->get['label'];
      } else if (!empty($config['import_label'])) {
        $this->request->post['import_label'] = $config['import_label'];
      } else {
        $this->request->post['import_label'] = $this->config->get('gkd_impexp_default_label');
      }
      
      $this->request->post['import_label'] = str_replace(array('[profile]', '[day]', '[month]', '[year]'), array(!empty($this->request->get['profile'])?$this->request->get['profile']:'Import', date('d'), date('m'), date('Y')), $this->request->post['import_label']);
      
      // tranform date tag, must be formatted like {date:d-m-Y}
      if (!empty($config['import_file']) && preg_match_all('/\{date:(.+?)?\}/', $config['import_file'], $pregResults)) {
        foreach ($pregResults[1] as $dateFormat) {
          $dateData = explode('|', $dateFormat);
          $config['import_file'] = str_replace('{date:'.$dateFormat.'}', date($dateData[0], (isset($dateData[1]) ? strtotime($dateData[1]) : time())), $config['import_file']);
        }
      }
      
      $orig_filename = $config['import_file'];
      
      if ($this->request->get['type'] == 'restore') {
        $filetype = 'sql';
      } else if (!empty($config['import_extension']) && in_array($config['import_extension'], array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods'))) {
        $filetype = $config['import_extension'];
      } else {
        $filetype = strtolower(pathinfo($config['import_file'], PATHINFO_EXTENSION));
      }
      
      if ($config['import_source'] == 'api' && !in_array($filetype, array('csv', 'txt', 'tsv', 'xml', 'xls', 'xlsx', 'json', 'ods', 'sql'))) {
        $filetype = 'json';
      }
      
      if ($config['import_source'] == 'url' && substr($config['import_file'], 0, 8) == '>CURRENT') {
        preg_match('/\{(.+)\}/', $config['import_file'], $match);
        
        if (!empty($match[0])) {
          $params = json_decode($match[0], true);
        }
        
        $config['import_source'] = $filetype = $data['filetype'] = 'db';
      }
      
      if (!empty($config['import_file']) && $config['import_file'] == 'db') {
        $filetype = $data['filetype'] = 'db';
      }
      
      $zipPath = '';
      
      // manually set zip file name inside archive with [feed.csv] before url
      if ($config['import_source'] == 'url' && strpos($config['import_file'], ']http') !== false) {
        $config['import_file'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $config['import_file']);
        
        preg_match('/^\[(.+?)\]http/', $config['import_file'], $match);
        
        if (isset($match[1])) {
          $config['import_file'] = str_replace($match[0], 'http', $config['import_file']);
          $zipPath = '#'.$match[1];
        }
      }
    
      if (!empty($config['import_compression']) && in_array($config['import_compression'], array('gz', 'bz2', 'zip'))) {
        $compression = $data['compression'] = $config['import_compression'];
      } else {
        $compression = $data['compression'] = strtolower(pathinfo($config['import_file'], PATHINFO_EXTENSION));
      }
      
      $compStream = '';
    
      if (in_array($compression, array('gz', 'bz2', 'zip'))) {
        switch ($compression) {
          case 'gz': $compStream = 'compress.zlib://'; break;
          case 'bz2': $compStream = 'compress.bzip2://'; break;
          case 'zip': 
            $compStream = 'zip://';
            if (empty($zipPath)) {
              if (true) {
                // get first file in zip
                $zipPath = '#0';
              } else {
                // get based on name
                $zipPath = '#'.pathinfo($this->request->post['import_file'], PATHINFO_FILENAME);
                
                $zipPath = preg_replace('~(csv|xml|xls|xlsx) \(\d+\)$~', '$1', $zipPath);
                
                $zipPath = str_replace(array('-csv', '-xml', '-xls', '-xlsx'), array('.csv', '.xml', '.xls', '.xlsx'), $zipPath);
              }
            }
          break;
          default: $compStream = ''; break;
        }
        
        if ($filetype == $compression) {
          $filetype = $data['filetype'] = strtolower(pathinfo(pathinfo($config['import_file'], PATHINFO_FILENAME), PATHINFO_EXTENSION));
        }
      }
      
      if (!is_dir(DIR_CACHE . 'universal_import')) {
        mkdir(DIR_CACHE . 'universal_import', 0755, true);
      }
      
      // copy remote file
      if (!empty($config['import_file']) && substr($config['import_file'], 0, 5) == 'PROC:') {
        $import_proc = substr($config['import_file'], 5);
      
        if (strpos($import_proc, '|')) {
          $this->request->post['params'] = substr(strstr($import_proc, '|'), 1);
          $import_proc = strstr($import_proc, '|', true);
        }
        
        $import_file = DIR_CACHE.'universal_import/proc-'.uniqid().'.'.$filetype;
        
        $this->session->data['univimport_temp_file'] = $import_file;
        
        list($transformClass, $transformMethod) = explode('/', substr($import_proc, 5));
        
        $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
        $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
        
        if (substr($transformMethod, 0, 4) != 'row_' && substr($transformMethod, 0, 5) != 'func_') {
          $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
          $transform = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($import_file, $this->request->post);
        }
        
        if (isset($transform['import_file'])) {
          $import_file = $config['import_file'] = $import_file = $transform['import_file'];
          //$import_file = $config['import_file'] = pathinfo($transform['import_file'], PATHINFO_BASENAME);
        }
        
        if (isset($transform['filetype'])) {
          $filetype = $data['filetype'] = $transform['filetype'];
        }
      
      } else if ($config['import_source'] == 'url') {
        $config['import_file'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $config['import_file']);
        
        if (strpos($config['import_file'], 'https://www.dropbox.com/') === 0 && !strpos($config['import_file'], 'dl=1')) {
          $config['import_file'] = $config['import_file'] . '?dl=1';
        }
        
        if (strpos($config['import_file'], '.google.com/') && !strpos($config['import_file'], 'export') && !strpos($config['import_file'], 'output')) {
          if (strpos($config['import_file'], 'docs.google.com/spreadsheets')) {
            // remove params
            if (strstr($config['import_file'], '?', true)) {
              $config['import_file'] = strstr($config['import_file'], '?', true);
            }
            
            $config['import_file'] = str_replace('/edit', '/export?format=csv', $config['import_file']);
          } else {
            $linkData = explode('/', $config['import_file']);
            $fileCode = false;
            
            foreach ($linkData as $k => $param) {
              if ($param == 'd') {
                $fileCode = $linkData[$k+1];
              }
            }
            
            if ($fileCode) {
              $config['import_file'] = 'https://drive.google.com/uc?id='.$fileCode.'&export=download';
            } else {
              sleep(1);
              header('Content-type: application/json');
              echo json_encode(array('file_error' => 'Unable to find google file hash code'));
              die;
            }
          }
        }
        
        if ($compStream) {
          $import_filename = 'remote-'.uniqid().'.'.$compression;
        } else {
          $import_filename = 'remote-'.uniqid().'.'.$config['import_filetype'];
        }
        
        $import_file = DIR_CACHE.'universal_import/'.$import_filename;
      
        // copy remote file in temp file
        $localCopy = fopen($import_file, "w+");
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, html_entity_decode($config['import_file'], ENT_QUOTES, 'UTF-8'));
        //curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FAILONERROR, true);
        //curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:30.0) Gecko/20100101 Firefox/30.0');
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
        curl_setopt($ch, CURLOPT_COOKIEJAR, '');
        curl_setopt($ch, CURLOPT_REFERER, HTTP_SERVER);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_FILE, $localCopy);
        
        if (false) {
          curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        }
        
        $dlSuccess = curl_exec($ch);
        //$info = curl_getinfo($ch);
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if ($httpCode !== 200) {
          $this->tool->cron_log('⚠️ HTTP code: '.$httpCode, 'error');
        }
        
        if ($dlSuccess) {
          fclose($localCopy);
          
          $this->tool->cron_log('📄 File downloaded: '.basename($import_file).' - Size: '.filesize($import_file), 'error');
          
          // extract file if is archive
          if ($compStream) {
            $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($import_file, PATHINFO_FILENAME) . '.' . $filetype;
            
            if (is_numeric(str_replace('#', '', $zipPath))) {
              $getFileIndex = str_replace('#', '', $zipPath);
              
              $zip = new ZipArchive;
            
              if ($zip->open($import_file)) {
                $zipPath = '#'.$zip->getNameIndex($getFileIndex);
                $zip->close();  
              } else {
                // error cannot open zip
              }
            }
            
            copy($compStream . $import_file . $zipPath, $extractedFile);
            
            $import_file = $import_filename = pathinfo($extractedFile, PATHINFO_BASENAME);
          }
          
          curl_close($ch);
        } else if(curl_errno($ch)) {
          $this->tool->cron_log('⚠️ '.sprintf($this->language->get('error_curl'), curl_error($ch), html_entity_decode($config['import_file'], ENT_QUOTES, 'UTF-8')), 'error');
          
          fclose($localCopy);
          curl_close($ch);
          die;
        } else {
          $this->tool->cron_log('⚠️ Unknown error', 'error');
          
          curl_close($ch);
          die;
        }
        
        $config['import_source'] = 'upload';
        $config['import_file'] = $import_filename;
        //$this->session->data['univimport_temp_file'] = $import_file;
      } else if ($config['import_source'] == 'api') {
        $import_file = DIR_CACHE.'universal_import/api-'.uniqid().'.'.$filetype;
        
        if ($compStream) {
          $import_file = DIR_CACHE.'universal_import/api-'.uniqid().'.'.$compression;
        }
        
        $this->loadAPI($config, $import_file);
        // disabled to not interfere with auto_next_page
        //$config['import_file'] = $import_file;
        
        //$res = $this->tool->callAPI($config['import_file'], $config['import_auth'], $import_file);
      } else if ($config['import_source'] == 'ftp') {
        $import_file = DIR_CACHE.'universal_import/ftp-'.uniqid().'.'.$filetype;
        
        $config['import_ftp'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $config['import_ftp']);
        $config['import_file'] = str_replace(array('{year}', '{month}', '{year_short}', '{month_short}', '{day}', '{hour}', '{minute}'), array(date('Y'), date('m'), date('y'), date('n'), date('d'), date('h'), date('i')), $config['import_file']);
        
        $config['import_ftp'] = str_replace('?', '%3F', $config['import_ftp']);
        
        // copy remote file in temp file
        $ftp_data = parse_url(html_entity_decode($config['import_ftp'], ENT_QUOTES, 'UTF-8'));
        
        if (!empty($ftp_data['user'])) {
          $ftp_data['user'] = urldecode($ftp_data['user']);
        }
        
        if (!empty($ftp_data['pass'])) {
          $ftp_data['pass'] = urldecode($ftp_data['pass']);
        }
        
        $port = (!empty($ftp_data['port'])) ? $ftp_data['port'] : 21;
        
        if (!empty($ftp_data['scheme']) && $ftp_data['scheme'] == 'sftp') {
          $connection = ssh2_connect($ftp_data['host'], (!empty($ftp_data['port']) ? $ftp_data['port'] : 22));
          ssh2_auth_password($connection, $ftp_data['user'], $ftp_data['pass']);

          $sftp_handle = ssh2_sftp($connection);
          
          if (!$remote = @fopen('ssh2.sftp://' . $sftp_handle . $config['import_file'], 'r')) {
            $this->tool->cron_log('⚠️ SFTP - Unable to find remote file: ' . $config['import_file'], 'error');
            die;
          }
          
          if (!$local = @fopen($import_file, 'w')) {
            $this->tool->cron_log('⚠️ SFTP - Unable to create local file: ' . $import_file, 'error');
            die;
          }
          
          $read = 0;
          $filesize = filesize('ssh2.sftp://' . $sftp_handle . $config['import_file']);
          
          while ($read < $filesize && ($buffer = fread($remote, $filesize - $read))) {
            $read += strlen($buffer);
            
            if (fwrite($local, $buffer) === FALSE) {
              $this->tool->cron_log('⚠️ SFTP - Unable to write local file: ' . $import_file, 'error');
              die;
            }
          }
          
          fclose($local);
          fclose($remote);
        } else {
          if (!empty($ftp_data['scheme']) && $ftp_data['scheme'] == 'ftps') {
            $ftp_handle = ftp_ssl_connect($ftp_data['host'], $port);
          } else {
            $ftp_handle = ftp_connect($ftp_data['host'], $port);
          }

          if (!@ftp_login($ftp_handle, $ftp_data['user'], $ftp_data['pass'])) {
            $this->tool->cron_log('⚠️ '.$this->language->get('error_ftp_login_incorrect'), 'error');
            die;
          }
          
          if (ftp_size($ftp_handle, $config['import_file']) == -1) {
            $this->tool->cron_log('⚠️ '.$this->language->get('error_file_not_found'), 'error');
            die;
          }
          
          // enable passive mode
          if (version_compare(phpversion(), '7', '>=')) {
            ftp_set_option($ftp_handle, FTP_USEPASVADDRESS, false); // only in PHP7
          }
        
          ftp_pasv($ftp_handle, true);
          
          // download the file
          //ftp_get($ftp_handle, $import_file, $config['import_file'], FTP_BINARY);
          ftp_get($ftp_handle, $import_file, $config['import_file'], FTP_ASCII);

          ftp_close($ftp_handle);
        }
        //copy($compStream . $config['import_ftp'] . html_entity_decode($config['import_file'], ENT_QUOTES, 'UTF-8') . $zipPath, $import_file);
        
        if ($compStream) {
          $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($import_file, PATHINFO_FILENAME);
          copy($compStream . $import_file . $zipPath, $extractedFile);
          $this->session->data['univimport_temp_file'] = $import_file = $extractedFile;
        }
        
        $config['import_source'] = 'upload';
        $import_file = $config['import_file'] = pathinfo($import_file, PATHINFO_BASENAME);
      } else if ($config['import_source'] == 'path') {
        if (!is_file($config['import_file'])) {
          die('File not found: ' . $config['import_file']);
        }
        
        // extract the file
        if ($compStream) {
          $import_file = DIR_CACHE.'universal_import/extracted-'.uniqid().'.'.$filetype;
          $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($config['import_file'], PATHINFO_FILENAME) . '.' . $filetype;

          $res = copy($compStream . html_entity_decode($config['import_file'], ENT_QUOTES, 'UTF-8') . $zipPath, $extractedFile);
          
          $import_file = $config['import_file'] = $extractedFile;
        }
      } else {
        $import_extra_sources = array();
        $extra_sources = glob(DIR_APPLICATION . 'model/gkd_import/source/*.php');
        
        if ($extra_sources) {
          foreach ($extra_sources as $file) {
            $import_extra_sources[] = basename($file, '.php');
          }
        }
        
        if (in_array($config['import_source'], $import_extra_sources)) {
          $this->load->model(self::$EXT_PATH.'gkd_import/source/'.$config['import_source']);
          $extraSource = $this->{'model_gkd_import_source_'.$config['import_source']}->loadFile($config);
          
          if (isset($extraSource['import_file'])) {
            $import_file = $this->session->data['univimport_temp_file'] = $config['import_file'] = $extraSource['import_file'];
          }
          
          if (isset($extraSource['filetype'])) {
            $filetype = $data['filetype'] = $extraSource['filetype'];
          }
        }
      }
      
      if (!empty($config['import_transformer'])) {
        list($transformClass, $transformMethod) = explode('/', $config['import_transformer']);
        
        $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
        $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
        
        if (substr($transformMethod, 0, 4) != 'row_' && substr($transformMethod, 0, 5) != 'func_') {
          $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
          $transform = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($import_file, $this->request->post);
        }
        
        if (isset($transform['import_file'])) {
          $import_file = $config['import_file'] = $import_file = $transform['import_file'];
          //$import_file = $config['import_file'] = pathinfo($transform['import_file'], PATHINFO_BASENAME);
        }
        
        if (isset($transform['filetype'])) {
          $filetype = $data['filetype'] = $transform['filetype'];
        }
      }
    } else {
      $config = include DIR_CACHE . 'univ_import_process.cfg';
      
      // copy some config vars for further use
      if (isset($config['import_auth'])) {
        $this->request->post['import_auth'] = $config['import_auth'];
      }
    }
    
    if (!empty($this->request->post['import_label'])) {
      $config['import_label'] = $this->request->post['import_label'];
    }
    
    $config['simulation'] = !empty($this->request->get['simu']);
    
    $postproc = false;
    
    if (empty($this->session->data['obui_total_rows']) && isset($config['summary']['total_rows'])) {
      $this->session->data['obui_total_rows'] = $config['summary']['total_rows'];
    }
    
    if (isset($this->session->data['obui_total_rows'])) {
      $config['summary']['total_rows'] = $this->session->data['obui_total_rows'];
    }
    
    /*
    if ($config['summary']['total_rows'] > 0 && preg_match('/\{auto_next_page:?(\d+)?\}/', $config['import_file'], $autoNextPage) && !empty($this->session->data['obui_current_page'])) {
      $config['summary']['total_rows'] = $config['summary']['total_rows'] * $this->session->data['obui_current_page'];
      //$this->session->data['obui_current_line'] = 0;
    }
    */
    
    //sleep(1);
    if (!empty($this->request->get['del'])) {
      $logs = $this->{self::$MODEL_PATH.'tool_universal_import'}->delete($config);
      $this->session->data['obui_progress'] = 100;
      
      if ($config['profile']) {
        $processedIdFilename = $config['profile'];
      } else {
        $processedIdFilename = $config['import_file'];
      }
      
      foreach (array('proc', 'del', 'nodel', 'nodelbrand') as $procFileType) {
        if (file_exists(DIR_CACHE.'universal_import/'.md5($processedIdFilename).'.'.$procFileType)) {
          unlink(DIR_CACHE.'universal_import/'.md5($processedIdFilename).'.'.$procFileType);
        }
      }
    } else {
      if (defined('GKD_CRON')) {
        $this->{self::$MODEL_PATH.'tool_universal_import'}->process($config, 9999999999);
      } else {
        $logs = $this->{self::$MODEL_PATH.'tool_universal_import'}->process($config);
        
        while ((time() - $start_time) < 5 && (floor(($this->session->data['obui_processed']['processed'] / $config['summary']['total_rows']) * 100)) < 100) {
          $logs = $this->{self::$MODEL_PATH.'tool_universal_import'}->process($config);
        }
      }
    }
    
    if (defined('GKD_CRON')) {
      //$this->{self::$MODEL_PATH.'tool_universal_import'}->cron_log('-------------------------------------------------------------' . PHP_EOL);
      
      // load postproc in case of auto next page
      if (preg_match('/\{auto_next_page:?(\d+)?\}/', $config['import_file'], $autoNextPage)) {
        $finished = 0;
        
        while (!$finished && (!isset($autoNextPage[1]) || (!empty($autoNextPage[1]) && $autoNextPage[1] > $this->session->data['obui_current_page']))) {
          if (preg_match('/\{auto_next_page:?(\d+)?\}/', $config['import_file'], $autoNextPage)) {
            if (strpos($this->session->data['univimport_temp_file'], '-'.($this->session->data['obui_current_page']-1).'.json')) {
              if (is_file($this->session->data['univimport_temp_file'])) {
                unlink($this->session->data['univimport_temp_file']);
              }
              $temp_file = str_replace('-'.($this->session->data['obui_current_page']-1).'.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
            } else {
              $temp_file = str_replace('.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
            }
            
            $this->loadAPI($config, $temp_file);
            $this->{self::$MODEL_PATH.'tool_universal_import'}->process($config);
            
            if (!empty($this->session->data['obui_current_page'])) {
              $currentPageTotalRows = $this->{self::$MODEL_PATH.'tool_universal_import'}->getTotalRows($temp_file, !empty($config['csv_header']), !empty($config['xml_node']) ? $config['xml_node'] : '', $config['import_filetype'], '', $config);
              
              if (empty($currentPageTotalRows)) {
                $finished = 1;
              } else {
                $finished = 0;
              }
            }
            
          }
        }
      }
      
      if ($config['import_source'] == 'api' && !empty($this->session->data['obui_next_page_path'])) {
        if (is_file($this->session->data['univimport_temp_file'])) {
          //unlink($this->session->data['univimport_temp_file']);
        }
        
        $finished = 0;
        $previousPath = '';
        
        while (!$finished && !empty($this->session->data['obui_next_page_path']) && $previousPath != $this->session->data['obui_next_page_path']) {
          $previousPath = $this->session->data['obui_next_page_path'];
          $temp_file = DIR_CACHE.'universal_import/json-'.str_replace(array('/','?','&','='), '-', $this->session->data['obui_next_page_path']).($config['import_compression'] ? '.'.$config['import_compression'] : '');
          
          $this->session->data['obui_current_line'] = 0;
          
          $this->loadAPI($config, $temp_file);
          $this->{self::$MODEL_PATH.'tool_universal_import'}->process($config);
        }
      }
      
      if (!empty($config['delete']) && $config['delete'] != 'all') {
        $config['loadIdFiles'] = true;
        
        $this->{self::$MODEL_PATH.'tool_universal_import'}->delete($config);
      }
      
      if ($this->config->get('boost_status') && is_object($this->boost) && method_exists($this->boost, 'clear')) {
        $this->boost->clear();
      }
      
      $total_time = time() - $start_time;
      $hours = floor($total_time/3600);
      $mins = floor(($total_time-($hours * 3600))/60);
      $secs = $total_time-($hours * 3600)-($mins * 60);
      $process_time = '';
      
      if ($hours) {
        $process_time = $hours . ' ' . $this->language->get('text_hours');
      }
      
      if ($hours || $mins) {
        $process_time .= ($hours ? ', ': '') . $mins . ' ' . $this->language->get('text_minutes');
      }
      
      if ($hours || $mins || $secs) {
        $process_time .= ($mins ? ' and ' : '') . $secs . ' ' . $this->language->get('text_secondes');
      } else if (!$process_time) {
        $process_time .= '1 ' . $this->language->get('text_secondes');
      }
      
      if (in_array($config['import_source'], array('upload', 'api')) && is_file($config['import_file'])) {
        @unlink($config['import_file']);
      }
      
      $cron_summary = sprintf($this->language->get('text_cron_complete'), $this->request->get['profile']) . ' ';
      
      $this->tool->cron_log(PHP_EOL . '▶️ ' . $this->language->get('entry_type') . ': ' . $this->language->get('text_type_'.$config['import_type']), 'report');
      $this->tool->cron_log('🏷️ '.$this->language->get('text_profile_loaded') . ' ' . $this->request->get['profile'], 'report');
      $this->tool->cron_log('📄 '.$this->language->get('text_file_loaded') . ' ' . $orig_filename . PHP_EOL, 'report');
      $this->tool->cron_log('🕔 '.$this->language->get('text_process_time') . ' ' . $process_time . PHP_EOL, 'report');
      $this->tool->cron_log('📈 '.$this->language->get('text_rows_csv') . ': ' . $this->session->data['obui_processed']['processed'], 'report');
      
      $this->report_email .= PHP_EOL . '▶️ ' . $this->language->get('entry_type') . ': ' . $this->language->get('text_type_'.$config['import_type']) . PHP_EOL;
      $this->report_email .= '🏷️ '.$this->language->get('text_profile_loaded') . ' ' . $this->request->get['profile'] . PHP_EOL;
      $this->report_email .= '📄 '.$this->language->get('text_file_loaded') . ' ' . $orig_filename . PHP_EOL . PHP_EOL;
      $this->report_email .= '🕔 '.$this->language->get('text_process_time') . ' ' . $process_time . PHP_EOL . PHP_EOL;
      $this->report_email .= '📈 '.$this->language->get('text_rows_csv') . ': ' . $this->session->data['obui_processed']['processed'] . PHP_EOL;
      
      foreach ($this->session->data['obui_processed'] as $item => $count) {
        if ($item != 'processed' && !empty($count)) {
          $this->tool->cron_log('- ' . $this->language->get('text_rows_'.$item) . ': ' . $count);
          $this->report_email .= '- ' . $this->language->get('text_rows_'.$item) . ': ' . $count . PHP_EOL;
          $cron_summary .= (isset($addSeparator) ? ', ' : '') . $count . ' ' . strtolower($this->language->get('text_rows_'.$item));
          $addSeparator = true;
        }
      }
      
      $cron_summary .= '. ' . $this->language->get('text_process_time') . ' ' . $process_time;
      
      $this->tool->cron_log(PHP_EOL . '✔️ Process successfully terminated' . PHP_EOL);
      $this->report_email .= PHP_EOL . '✔️ Process successfully terminated' . PHP_EOL;
      
      // send report email
      if ($this->config->get('gkd_impexp_report_email') || !empty($this->request->get['email'])) {
        if (version_compare(VERSION, '4', '>=')) {
          $mail_option = [
            'parameter'     => $this->config->get('config_mail_parameter'),
            'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
            'smtp_username' => $this->config->get('config_mail_smtp_username'),
            'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
            'smtp_port'     => $this->config->get('config_mail_smtp_port'),
            'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
          ];
          
          $mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
        } else {
          $mail = new Mail();
          $mail->protocol = $this->config->get('config_mail_protocol');
          $mail->parameter = $this->config->get('config_mail_parameter');
          $mail->smtp_hostname = $this->config->get('config_mail_smtp_hostname');
          $mail->smtp_username = $this->config->get('config_mail_smtp_username');
          $mail->smtp_password = html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8');
          $mail->smtp_port = $this->config->get('config_mail_smtp_port');
          $mail->smtp_timeout = $this->config->get('config_mail_smtp_timeout');
        }
        
        $mail->setTo(!empty($this->request->get['email']) ? $this->request->get['email'] : $this->config->get('config_email'));
        $mail->setFrom($this->config->get('config_email'));
        $mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
        $mail->setSubject('Import complete ' . $this->request->get['profile']);
        $mail->setText($this->report_email);
        $mail->send();
      }
      
      if ($this->config->get('gkd_impexp_cron_log') == 'min') {
        $this->tool->cron_log($cron_summary . PHP_EOL, 'summary');
      }

      $this->saveImportRunLog($config, $this->resolveImportLogStatus($config, true), 'cron');
      
      echo $cron_summary;
      die;
    }
    // foreach($processed as $k => $v) {
      // if (array_key_exists($k, $this->session->data['obui_processed'])) {
        // $this->session->data['obui_processed'][$k] += $v;
      // }
    // }
    
    if ($config['summary']['total_rows'] > 0) {
      $this->session->data['obui_progress'] = floor(($this->session->data['obui_processed']['processed'] / $config['summary']['total_rows']) * 100);
    } else {
      $this->session->data['obui_progress'] = 100;
    }
    
    // load postproc in case of auto next page
    if ($this->session->data['obui_progress'] == 100 && preg_match('/\{auto_next_page:?(\d+)?\}/', $config['import_file'], $autoNextPage)) {
      // continue only if we have not reached the page number limit
      if (!isset($autoNextPage[1]) || (!empty($autoNextPage[1]) && $autoNextPage[1] > $this->session->data['obui_current_page'])) {
        $postproc = true;
        $this->session->data['obui_progress'] = 99;
      }
    }
    
    if (!empty($this->session->data['obui_next_page']) && !empty($this->session->data['obui_next_page_path'])) {
      $postproc = true;
      $this->session->data['obui_progress'] = 99;
    }
    
    if ($this->session->data['obui_progress'] >= 100 && !empty($config['delete'])) {
      if ($config['delete'] != 'all') {
        $postproc = true;
        $this->session->data['obui_progress'] = 99;
      }
    }
    
    // show 50% in case of impossible to count
    if ($config['summary']['total_rows'] < 0 && $logs !== false) {
      $this->session->data['obui_progress'] = 50;
    }
    
    // header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    // header("Cache-Control: post-check=0, pre-check=0", false);
    // header("Pragma: no-cache");
    
    // delete identifier file
    if ($this->session->data['obui_progress'] == 100) {
      if ($this->config->get('boost_status') && is_object($this->boost) && method_exists($this->boost, 'clear')) {
        $this->boost->clear();
      }
      
      if ($config['profile']) {
        $processedIdFilename = $config['profile'];
      } else {
        $processedIdFilename = $config['import_file'];
      }
      
      foreach (array('proc', 'del', 'nodel', 'nodelbrand') as $procFileType) {
        if (file_exists(DIR_CACHE.'universal_import/'.md5($processedIdFilename).'.'.$procFileType)) {
          unlink(DIR_CACHE.'universal_import/'.md5($processedIdFilename).'.'.$procFileType);
        }
      }
    }
    
    if (!empty($logs) && !empty($config['encoding']) && $config['encoding'] != 'pass') {
      foreach ($logs as &$log) {
        if (!empty($log['msg'])) {
          $log['msg'] = iconv($config['encoding'], 'UTF-8', $log['msg']);
        }
      }
    }
    
    $finished = (($this->session->data['obui_processed']['processed'] == $config['summary']['total_rows'] || $logs === false) && !$postproc);

    if ($finished && empty($this->request->get['del'])) {
      $this->saveImportRunLog($config, $this->resolveImportLogStatus($config, $logs));
    }

    $json = json_encode(array(
      'success'=> 1,
      'finished'=> $finished,
      'processed' => $this->session->data['obui_processed'],
      'total_rows' => $config['summary']['total_rows'],
      'progress' => $this->session->data['obui_progress'],
      'postproc' => $postproc,
      //'errors' => $this->session->data['obui_errors'],
      'errors' => '',
      //'log' => $this->session->data['obui_log'],
      'log' => is_array($logs) ? $logs : array(),
    ));
    
    if (!$json) {
      switch (json_last_error()) {
        case JSON_ERROR_DEPTH:
          echo 'Maximum stack depth exceeded';
        break;
        case JSON_ERROR_STATE_MISMATCH:
          echo 'Underflow or the modes mismatch';
        break;
        case JSON_ERROR_CTRL_CHAR:
          echo 'Unexpected control character found';
        break;
        case JSON_ERROR_SYNTAX:
          echo 'Syntax error, malformed JSON';
        break;
        case JSON_ERROR_UTF8:
          echo 'Malformed UTF-8 characters, possibly incorrectly encoded.<br/><br/>Make sure to select correct file encoding in step 2.';
        break;
        default:
          echo 'Unknown JSON error';
        break;
      }
    } else {
      header('Content-type: application/json');
      echo $json;
    }

    exit;
  }
  
  public function postproc() {
    $config = include DIR_CACHE . 'univ_import_process.cfg';
   
    $finished = 1;

    if ($config['import_source'] == 'api' && preg_match('/\{auto_next_page:?(\d+)?\}/', $config['import_file'], $autoNextPage)) {
      if (strpos($this->session->data['univimport_temp_file'], '-'.($this->session->data['obui_current_page']-1).'.json')) {
        if (is_file($this->session->data['univimport_temp_file'])) {
          unlink($this->session->data['univimport_temp_file']);
        }
        $temp_file = str_replace('-'.($this->session->data['obui_current_page']-1).'.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
      } else {
        $temp_file = str_replace('.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
      }
      
      $this->loadAPI($config, $temp_file);
      $finished = 0;
      
      if ($config['summary']['total_rows'] > 0 && !empty($this->session->data['obui_current_page'])) {
        $currentPageTotalRows = $this->{self::$MODEL_PATH.'tool_universal_import'}->getTotalRows($temp_file, !empty($config['csv_header']), !empty($config['xml_node']) ? $config['xml_node'] : '', $config['import_filetype'], '', $config);
        
        if (empty($currentPageTotalRows)) {
          $finished = 1;
        } else {        
          $this->session->data['obui_total_rows'] += $currentPageTotalRows;
          
          $config['summary']['total_rows'] = $this->session->data['obui_total_rows'];
          //$config['summary']['total_rows'] = $config['summary']['total_rows'] * $this->session->data['obui_current_page'];
        }
      }
    }
    
    if ($config['import_source'] == 'api' && !empty($this->session->data['obui_next_page_path'])) {
      if (is_file($this->session->data['univimport_temp_file'])) {
        //unlink($this->session->data['univimport_temp_file']);
      }
      
      $temp_file = DIR_CACHE.'universal_import/json-'.str_replace(array('/','?','&','='), '-', $this->session->data['obui_next_page_path']).($config['import_compression'] ? '.'.$config['import_compression'] : '');
      
      $this->session->data['obui_current_line'] = 0;
      
      $this->loadAPI($config, $temp_file);
      
      $finished = 0;
      
      if ($config['summary']['total_rows'] > 0 && !empty($this->session->data['obui_next_page'])) {
        $currentPageTotalRows = $this->{self::$MODEL_PATH.'tool_universal_import'}->getTotalRows($this->session->data['univimport_temp_file'], !empty($config['csv_header']), !empty($config['xml_node']) ? $config['xml_node'] : '', $config['import_filetype'], '', $config);
        
        if (empty($currentPageTotalRows)) {
          $finished = 1;
        } else {        
          $this->session->data['obui_total_rows'] += $currentPageTotalRows;
          
          $config['summary']['total_rows'] = $this->session->data['obui_total_rows'];
        }
      }
    }
   
    $config['simulation'] = !empty($this->request->get['simu']);

    $this->session->data['obui_errors'] = array();
    $this->session->data['obui_log'] = array();
    
    $config['loadIdFiles'] = true;
    
    $logs = $this->{self::$MODEL_PATH.'tool_universal_import'}->delete($config);
    
    if (!empty($config['summary']['total_rows'])) {
      $this->session->data['obui_progress'] = floor(($this->session->data['obui_processed']['processed'] / $config['summary']['total_rows']) * 100);
    } else {
      $this->session->data['obui_progress'] = 50;
    }
    
    if ($this->session->data['obui_progress'] == 100) {
      if ($this->config->get('boost_status') && is_object($this->boost) && method_exists($this->boost, 'clear')) {
        $this->boost->clear();
      }
      
      if ($config['profile']) {
        $processedIdFilename = $config['profile'];
      } else {
        $processedIdFilename = $config['import_file'];
      }
      
      foreach (array('proc', 'del', 'nodel', 'nodelbrand') as $procFileType) {
        if (file_exists(DIR_CACHE.'universal_import/'.md5($processedIdFilename).'.'.$procFileType)) {
          unlink(DIR_CACHE.'universal_import/'.md5($processedIdFilename).'.'.$procFileType);
        }
      }
    }
    
    if ($finished) {
      $this->saveImportRunLog($config, $this->resolveImportLogStatus($config, $logs));
    }

    header('Content-type: application/json');
    echo json_encode(array(
      'success'=> 1,
      'finished'=> $finished,
      'processed' => $this->session->data['obui_processed'],
      'progress' => $finished ? 100 : $this->session->data['obui_progress'],
      'postproc' => false,
      //'errors' => $this->session->data['obui_errors'],
      'errors' => '',
      'log' => is_array($logs) ? $logs : array(),
      ));
    exit;
  }
  
  public function get_option_fields() {
    // profile
    $profile = array();
    if (!empty($this->request->post['profile'])) {
      $profile = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }
    
    $columns = (array) json_decode(base64_decode($this->request->post['column_headers']));
    
    $fieldSelector = '<select class="form-control" name="[source_column]">';
    $fieldSelector .= ' <option value="">'.$this->language->get('text_ignore').'</option>';
    foreach ($columns as $key => $row) {
      $fieldSelector .= '<option value="'.$key.'">'.$row.'</option>';
    }
    if (!empty($profile['extra_fields'])) {
      foreach (explode(',', $profile['extra_fields']) as $i => $extra_field_name) {
        $fieldSelector .= '<option value="__extra_field_'.$i.'">'.trim($extra_field_name).'</option>';
      }
    }
    $fieldSelector .= '</select>';
    
    /*
    $column_headers = json_decode(base64_decode($this->request->post['column_headers']));
    var_dump($column_headers);
    
    $csv = $this->getDataRows(1, true);
    //var_dump($csv);
    // get data
    $data['categories'] = array();
    */
    $output = '';
    
    //var_dump($this->request->post['columns']['product_option']);die;
    if (1) {
      $dbColsQuery = $this->db->query("SHOW COLUMNS FROM ".DB_PREFIX . "product_option_value")->rows;
      $extraOptionFields = array();
      
      foreach ($dbColsQuery as $dbCol) {
        if (!in_array($dbCol['Field'], array ('product_option_value_id', 'product_option_id', 'product_id', 'option_id', 'option_value_id', 'quantity', 'subtract', 'price', 'price_prefix', 'points', 'points_prefix', 'weight', 'weight_prefix'))) {
          $extraOptionFields[] = $dbCol['Field'];
        }
      }
      
      $optionFields = array_merge(array('prod_opt_val_id', 'type', 'name', 'value', 'image', 'price_prefix', 'price', 'quantity', 'subtract', 'weight', 'points', 'required'), $extraOptionFields);
      
      # add_option_field #
      
      foreach ($optionFields as $field) {
        if (!empty($this->request->get['init']) && !isset($profile['option_fields'][$field])) continue;
        
        $output .= '<tr>';
        $output .= '<td>Option '.str_replace('_', ' ', $field).'</td>';
        if (!in_array($this->request->post['import_filetype'], array('xml', 'json'))) {
          $output .= '<td>';
          # custom_option #
          if (in_array($field, array('name', 'value'))) {
            foreach ($this->languages as $lang) {
              $output .= '<div class="input-group">';
              $output .= '<span class="input-group-addon"><img src="'.$lang['image'].'" title="'.$lang['name'].'"></span>';
              $output .= '<select class="form-control" name="option_fields['.$field.']['.$lang['language_id'].']">';
              $output .= ' <option value="">'.$this->language->get('text_ignore').'</option>';
              foreach ($columns as $key => $row) {
                if (isset($profile['option_fields'][$field][$lang['language_id']]) && $profile['option_fields'][$field][$lang['language_id']] !== '' && substr($profile['option_fields'][$field][$lang['language_id']], 0, 14) != '__extra_field_' && $profile['option_fields'][$field][$lang['language_id']] == $key) {
                  $output .= '<option value="'.$key.'" selected="selected">'.$row.'</option>';
                } else {
                  $output .= '<option value="'.$key.'">'.$row.'</option>';
                }
              }
              if (!empty($this->request->post['extra_fields'])) {
                foreach (explode(',', $this->request->post['extra_fields']) as $i => $extra_field_name) {
                  $output .= '<option value="__extra_field_'.$i.'" '. ((isset($profile['option_fields'][$field][$lang['language_id']]) && $profile['option_fields'][$field][$lang['language_id']] == '__extra_field_'.$i) ? 'selected' : '') .'>'.trim($extra_field_name).'</option>';
                }
              }
              $output .= '</select>';
              $output .= '</span>';
              $output .= '</div>';
            }
          } else {
            $output .= '<select class="form-control" name="option_fields['.$field.']">';
            $output .= ' <option value="">'.$this->language->get('text_ignore').'</option>';
            foreach ($columns as $key => $row) {
              if (isset($profile['option_fields'][$field]) && $profile['option_fields'][$field] !== '' && substr($profile['option_fields'][$field], 0, 14) != '__extra_field_' && $profile['option_fields'][$field] == $key) {
                $output .= '<option value="'.$key.'" selected="selected">'.$row.'</option>';
              } else {
                $output .= '<option value="'.$key.'">'.$row.'</option>';
              }
            }
            if (!empty($this->request->post['extra_fields'])) {
              foreach (explode(',', $this->request->post['extra_fields']) as $i => $extra_field_name) {
                $output .= '<option value="__extra_field_'.$i.'" '. ((isset($profile['option_fields'][$field]) && $profile['option_fields'][$field] == '__extra_field_'.$i) ? 'selected' : '') .'>'.trim($extra_field_name).'</option>';
              }
            }
            $output .= '</select>';
            $output .= '</td>';
          }
        } else {
          $output .= '<td>';
          # custom_option_xml #
          if (in_array($field, array('name', 'value'))) {
            foreach ($this->languages as $lang) {
              $output .= '<div class="input-group">';
              $output .= '<span class="input-group-addon"><img src="'.$lang['image'].'" title="'.$lang['name'].'"></span>';
              $output .= '<input type="text" name="option_fields['.$field.']['.$lang['language_id'].']" value="'.(isset($profile['option_fields'][$field][$lang['language_id']]) ? $profile['option_fields'][$field][$lang['language_id']]:'').'" class="form-control"/>';
              $output .= '</span>';
              $output .= '</div>';
            }
          } else {
            $output .= '<input type="text" name="option_fields['.$field.']" value="'.(isset($profile['option_fields'][$field]) ? $profile['option_fields'][$field]:'').'" class="form-control"/>';
          }
          $output .= '</td>';
        }
        
        $output .= '<td>';
        # custom_option_default #
        if ($field == 'type') {
          //$output .= '<td><input type="text" name="option_fields_default['.$field.']" value="" class="form-control"></td>';
          $output .= '<select name="option_fields_default['.$field.']" class="form-control">';
          foreach (array('select', 'radio', 'checkbox', 'text', 'textarea', 'file', 'data', 'time', 'datetime') as $col) {
            if (!empty($profile['option_fields_default'][$field]) && $profile['option_fields_default'][$field] == $col) {
              $output .= '<option value="'.$col.'" selected>'.ucfirst($col).'</option>';
            } else {
              $output .= '<option value="'.$col.'">'.ucfirst($col).'</option>';
            }
          }
          $output .= '</select>';
        } else if (in_array($field, array('name', 'value'))) {
          foreach ($this->languages as $lang) {
            $output .= '<div class="input-group">';
            $output .= '<span class="input-group-addon"><img src="'.$lang['image'].'" title="'.$lang['name'].'"></span>';
            $output .= '<input type="text" name="option_fields_default['.$field.']['.$lang['language_id'].']" value="'.(isset($profile['option_fields_default'][$field][$lang['language_id']]) ? $profile['option_fields_default'][$field][$lang['language_id']] : '').'" class="form-control"/>';
            $output .= '</span>';
            $output .= '</div>';
          }
        } else if (in_array($field, array('subtract', 'required'))) {
          $output .= '<select name="option_fields_default['.$field.']" class="form-control">';
          $output .= '<option value="">Disabled</option>';
          if (!empty($profile['option_fields_default'][$field])) {
            $output .= '<option value="1" selected>Enabled</option>';
          } else {
            $output .= '<option value="1">Enabled</option>';
          }
          $output .= '</select>';
        } else {
          $output .= '<input type="text" name="option_fields_default['.$field.']" value="'.(isset($profile['option_fields_default'][$field]) ? $profile['option_fields_default'][$field] : '').'" class="form-control"/>';
        }
        $output .= '</td>';
        /*
        $output .= '<td><select name="option_fields['.$field.']">';
        foreach ($columns as $col) {
          $output .= '<option value="'.$to.'" selected></option>';
        }
        $output .= '</select></td>';
        */
        $output .= '<td><button title="' . $this->language->get('text_remove_function') . '" type="button" data-toggle="tooltip" class="btn btn-danger remove-function"><i class="fa fa-minus-circle"></i></button></td>';
        $output .= '</tr>';
      }
    } else {
      $output = '<tr>';
      $output .= '<td colspan="3">No categories found, make sure you selected the good columns for categories.</td>';
      $output .= '</tr>'; 
    }
    
    $output .= '<tr><td colspan="3" style="text-align:center" class="form-inline"><button type="button" class="btn btn-success get-option-fields"><i class="fa fa-refresh"></i> ' . $this->language->get('text_get_optbinding') . '</button></td></tr>';
    echo $output;
    exit;
  }
  
  public function get_bindings() {
    // profile
    $profile = array();
    if (!empty($this->request->post['profile'])) {
      $profile = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }
    
    // get data
    $data['categories'] = array();
    
    $output = '';
    
    $categories = $this->{self::$MODEL_PATH.'tool_universal_import'}->getFeedCategories();
    
    // handle paginated api 
    if ($this->request->post['import_source'] == 'api' && (preg_match('/\{auto_next_page:?(\d+)?\}/', $this->request->post['import_file'], $autoNextPage) || strpos($_POST['import_file'], '>AUTO_NEXT') !== false)) {
      if (strpos($this->session->data['univimport_temp_file'], '-'.($this->session->data['obui_current_page']-1).'.json')) {
        if (is_file($this->session->data['univimport_temp_file'])) {
          unlink($this->session->data['univimport_temp_file']);
        }
        $temp_file = str_replace('-'.($this->session->data['obui_current_page']-1).'.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
      } else {
        $temp_file = str_replace('.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
      }
      
      if ($temp_file == $this->session->data['univimport_temp_file']) {
        $temp_file = 'binding-'.uniqid();
      }
      
      $compression = '';
      
      if (!empty($this->request->post['import_compression']) && in_array($this->request->post['import_compression'], array('gz', 'bz2', 'zip'))) {
        $compression = $data['compression'] = $this->request->post['import_compression'];
      }
      
      $compStream = '';
    
      if (in_array($compression, array('gz', 'bz2', 'zip'))) {
        switch ($compression) {
          case 'gz': $compStream = 'compress.zlib://'; break;
          case 'bz2': $compStream = 'compress.bzip2://'; break;
          case 'zip': 
            $compStream = 'zip://';
            if (empty($zipPath)) {
              if (true) {
                // get first file in zip
                $zipPath = '#0';
              } else {
                // get based on name
                $zipPath = '#'.pathinfo($this->request->post['import_file'], PATHINFO_FILENAME);
                
                $zipPath = preg_replace('~(csv|xml|xls|xlsx) \(\d+\)$~', '$1', $zipPath);
                
                $zipPath = str_replace(array('-csv', '-xml', '-xls', '-xlsx'), array('.csv', '.xml', '.xls', '.xlsx'), $zipPath);
              }
            }
          break;
          default: $compStream = ''; break;
        }
      }
      
      if ($compStream) {
        $temp_file .= '.'.$compression;
      }
      
      $this->session->data['obui_next_page_path'] = '';
      
      $this->loadAPI($this->request->post, $temp_file);
      
      $newCategories = $this->{self::$MODEL_PATH.'tool_universal_import'}->getFeedCategories();
      $categories += $newCategories;
      $i = 0;
      
      $previousPath = '';
      
      while (!empty($newCategories) && is_array($newCategories) && $i < 500) {
        if (strpos($this->session->data['univimport_temp_file'], '-'.($this->session->data['obui_current_page']-1).'.json')) {
          if (is_file($this->session->data['univimport_temp_file'])) {
            unlink($this->session->data['univimport_temp_file']);
          }
          $temp_file = str_replace('-'.($this->session->data['obui_current_page']-1).'.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
        } else {
          $temp_file = str_replace('.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
        }
        
        if ($temp_file == $this->session->data['univimport_temp_file']) {
          $temp_file = 'binding-'.uniqid();
        }
        
        if ($compStream) {
          $temp_file .= '.'.$compression;
        }
        
        if ($this->request->post['import_source'] == 'api' && strpos(html_entity_decode($this->request->post['import_file']), '>AUTO_NEXT') !== false) {
          if (!empty($this->session->data['obui_next_page_path']) && $previousPath != $this->session->data['obui_next_page_path']) {
            $previousPath = $this->session->data['obui_next_page_path'];
            $temp_file = DIR_CACHE.'universal_import/bind-'.str_replace(array('/','?','&','='), '-', $this->session->data['obui_next_page_path']).($this->request->post['import_compression'] ? '.'.$this->request->post['import_compression'] : '');
            
            $this->session->data['obui_current_line'] = 0;
          } else {
            break;
          }
        }
        
        $this->loadAPI($this->request->post, $temp_file);
        
        $newCategories = $this->{self::$MODEL_PATH.'tool_universal_import'}->getFeedCategories();
        $categories += $newCategories;
        $i++;
      }
      
      $this->session->data['obui_current_page'] = 0;
      $this->session->data['obui_next_page'] = $this->session->data['obui_next_page_path'] = '';
    }
    
    if (count($categories)) {
      foreach ($categories as $from => $to) {
        $output .= '<tr>';
        $output .= '<td><input type="hidden" name="col_binding_names['.md5($from).']" value="'.htmlspecialchars($from, ENT_QUOTES, 'UTF-8').'"/>'.str_replace('>', ' &gt; ', $from).'</td>';
        $output .= '<td><select name="col_binding['.md5($from).'][]" class="catBindSelect" multiple>';
        if (!empty($profile['col_binding'][md5($from)])) {
          foreach((array) $to as $val) {
            $output .= '<option value="'.$val.'" selected></option>';
          }
        }
        $output .= '</select></td>';
        $output .= '<td><button title="' . $this->language->get('text_remove_function') . '" type="button" data-toggle="tooltip" class="btn btn-danger remove-function"><i class="fa fa-minus-circle"></i></button></td>';
        $output .= '</tr>';
      }
    } else {
      $output = '<tr>';
      $output .= '<td colspan="3">No categories found, make sure you selected the good columns for categories.</td>';
      $output .= '</tr>'; 
    }
    
    $output .= '<tr><td colspan="3" style="text-align:center" class="form-inline"><button type="button" class="btn btn-success get-bindings"><i class="fa fa-refresh"></i> ' . $this->language->get('text_get_bindings') . '</button></td></tr>';
    echo $output;
    exit;
  }
  
  public function get_filter_bindings() {
    // profile
    $profile = array();
    if (!empty($this->request->post['profile'])) {
      $profile = include self::$PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['import_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['profile']) . '.cfg';
    }
    
    // get data
    $data['categories'] = array();
    
    $output = '';
    
    $categories = $this->{self::$MODEL_PATH.'tool_universal_import'}->getFeedCategories('filter');
    
    // handle paginated api 
    if ($this->request->post['import_source'] == 'api' && preg_match('/\{auto_next_page:?(\d+)?\}/', $this->request->post['import_file'], $autoNextPage)) {
      if (strpos($this->session->data['univimport_temp_file'], '-'.($this->session->data['obui_current_page']-1).'.json')) {
        if (is_file($this->session->data['univimport_temp_file'])) {
          unlink($this->session->data['univimport_temp_file']);
        }
        $temp_file = str_replace('-'.($this->session->data['obui_current_page']-1).'.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
      } else {
        $temp_file = str_replace('.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
      }
      
      $this->loadAPI($this->request->post, $temp_file);
      
      $newCategories = $this->{self::$MODEL_PATH.'tool_universal_import'}->getFeedCategories('filter');
      $categories += $newCategories;
      $i = 0;
      
      while (!empty($newCategories) && is_array($newCategories) && $i < 500) {
        if (strpos($this->session->data['univimport_temp_file'], '-'.($this->session->data['obui_current_page']-1).'.json')) {
          if (is_file($this->session->data['univimport_temp_file'])) {
            unlink($this->session->data['univimport_temp_file']);
          }
          $temp_file = str_replace('-'.($this->session->data['obui_current_page']-1).'.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
        } else {
          $temp_file = str_replace('.json', '-'.$this->session->data['obui_current_page'].'.json', $this->session->data['univimport_temp_file']);
        }
        
        $this->loadAPI($this->request->post, $temp_file);
        
        $newCategories = $this->{self::$MODEL_PATH.'tool_universal_import'}->getFeedCategories('filter');
        $categories += $newCategories;
        $i++;
      }
      
      $this->session->data['obui_current_page'] = 0;
      $this->session->data['obui_next_page'] = $this->session->data['obui_next_page_path'] = '';
    }
    
    if (count($categories)) {
      foreach ($categories as $from => $to) {
        $output .= '<tr>';
        $output .= '<td><input type="hidden" name="filter_binding_names['.md5($from).']" value="'.htmlspecialchars($from, ENT_QUOTES, 'UTF-8').'"/>'.str_replace('>', ' &gt; ', $from).'</td>';
        $output .= '<td><select name="filter_binding['.md5($from).']" class="filterBindSelect">';
        if (!empty($profile['filter_binding'][md5($from)])) {
          foreach((array) $to as $val) {
            $output .= '<option value="'.$val.'" selected></option>';
          }
        }
        $output .= '</select></td>';
        $output .= '<td><button title="' . $this->language->get('text_remove_function') . '" type="button" data-toggle="tooltip" class="btn btn-danger remove-function"><i class="fa fa-minus-circle"></i></button></td>';
        $output .= '</tr>';
      }
    } else {
      $output = '<tr>';
      $output .= '<td colspan="3">No filter found, make sure you selected the good columns for filter.</td>';
      $output .= '</tr>'; 
    }
    
    $output .= '<tr><td colspan="3" style="text-align:center" class="form-inline"><button type="button" class="btn btn-success get-filter-bindings"><i class="fa fa-refresh"></i> ' . $this->language->get('text_get_bindings') . '</button></td></tr>';
    echo $output;
    exit;
  }
  
  protected function filterEmptyArrays($val) {
    return is_numeric($val) || (is_array($val) && !empty($val)) || !empty($val);
  }
  
  protected function getSheets() {
    $extension = !empty($this->request->post['import_filetype']) ? $this->request->post['import_filetype'] : strtolower(pathinfo($this->request->post['import_file'], PATHINFO_EXTENSION));
    
    // tranform date tag, must be formatted like {date:d-m-Y}
    if (!empty($this->request->post['import_file']) && preg_match_all('/\{date:(.+?)?\}/', $this->request->post['import_file'], $pregResults)) {
      foreach ($pregResults[1] as $dateFormat) {
        $dateData = explode('|', $dateFormat);
        $this->request->post['import_file'] = str_replace('{date:'.$dateFormat.'}', date($dateData[0], (isset($dateData[1]) ? strtotime($dateData[1]) : time())), $this->request->post['import_file']);
      }
    }
    
    if (!empty($this->session->data['univimport_temp_file'])) {
      $import_file = $this->session->data['univimport_temp_file'];
    } else if ($this->request->post['import_source'] == 'upload') {
      $import_file = DIR_CACHE.'universal_import/'.str_replace(array('../', '..\\'), '', $this->request->post['import_file']);
    } else if ($this->request->post['import_source'] == 'ftp') {
      $import_file = $this->request->post['import_ftp'].$this->request->post['import_file'];
    } else {
      $import_file = $this->request->post['import_file'];
    }
    
    $sheets = array();
    
    if ($extension == 'ods' || $extension == 'xlsx') { // Spout
      
      if (version_compare(phpversion(), '8', '>=')) {
        require_once self::$LIBRARY_PATH . 'vendor/autoload.php';
        
        if ($extension == 'xlsx') {
          $reader = new \OpenSpout\Reader\XLSX\Reader();
        } else if ($extension == 'ods') {
          $reader = new \OpenSpout\Reader\ODS\Reader();
        }
      } else if (version_compare(phpversion(), '7.1', '>')) {
        require_once self::$LIBRARY_PATH . 'Spout3/Autoloader/autoload.php';
        
        if (version_compare(phpversion(), '8', '<')) {
          libxml_disable_entity_loader(false);
        }
        
        if ($extension == 'xlsx') {
          $reader = ReaderEntityFactory::createXLSXReader();
        } else if ($extension == 'ods') {
          $reader = ReaderEntityFactory::createODSReader();
        }
      } else {
        require_once self::$LIBRARY_PATH . 'Spout/Autoloader/autoload.php';
       
        if (version_compare(phpversion(), '8', '<')) {
          libxml_disable_entity_loader(false);
        }
       
        if ($extension == 'xlsx') {
          $reader = ReaderFactory::create(Type::XLSX);
        } else if ($extension == 'ods') {
          $reader = ReaderFactory::create(Type::ODS);
        }
      }
      
      if (version_compare(phpversion(), '8', '<')) {
        $reader->setShouldFormatDates(true);
      }

      $reader->open($import_file);

      foreach ($reader->getSheetIterator() as $sheet) {
        $sheets[$sheet->getIndex()] = $sheet->getName();
      }
      
      $reader->close();
    } else if ($extension == 'xls' && file_exists(self::$LIBRARY_PATH . 'PHPExcel/PHPExcel.php')) { // PHPExcel
      require_once(self::$LIBRARY_PATH . 'PHPExcel/PHPExcel.php');
      
      $objPHPExcel = PHPExcel_IOFactory::load($import_file);
      $sheets = $objPHPExcel->getSheetNames();
    }
    
    return $sheets;
  }
  
	protected function getDataRows($limit = false, $cutted = false, $start_row = 0) {
    $startTime = time();
    
    if ($limit && !$start_row && !empty($this->request->post['csv_header'])) {
      $limit++;
    }
    
    $limit += $start_row;
    $rows = array();
    $i = 0;
    
    $extension = !empty($this->request->post['import_filetype']) ? $this->request->post['import_filetype'] : strtolower(pathinfo($this->request->post['import_file'], PATHINFO_EXTENSION));
    $currentSheet = !empty($this->request->post['sheet']) ? (int) $this->request->post['sheet'] : 0;
    
    /*
    $compression = !empty($this->request->post['import_compression']) ? $this->request->post['import_compression'] : strtolower(pathinfo($this->request->post['import_file'], PATHINFO_EXTENSION));
    
    $compStream = '';
    if (in_array($compression, array('gz', 'bz2', 'zip'))) {
      switch ($compression) {
        case 'gz': $compStream = 'compress.zlib://'; break;
        case 'bz2': $compStream = 'compress.bzip2://'; break;
        case 'zip': $compStream = 'zip://'; break;
        default: $compStream = ''; break;
      }
      
      if ($extension == $compression) {
        $extension = strtolower(pathinfo(pathinfo($this->request->post['import_file'], PATHINFO_FILENAME), PATHINFO_EXTENSION));
      }
    }
    */
    
    // tranform date tag, must be formatted like {date:d-m-Y}
    if (!empty($this->request->post['import_file']) && preg_match_all('/\{date:(.+?)?\}/', $this->request->post['import_file'], $pregResults)) {
      foreach ($pregResults[1] as $dateFormat) {
        $dateData = explode('|', $dateFormat);
        $this->request->post['import_file'] = str_replace('{date:'.$dateFormat.'}', date($dateData[0], (isset($dateData[1]) ? strtotime($dateData[1]) : time())), $this->request->post['import_file']);
      }
    }
    
    if (!empty($this->session->data['univimport_temp_file'])) {
      $import_file = $this->session->data['univimport_temp_file'];
    } else if ($this->request->post['import_source'] == 'upload') {
      $import_file = DIR_CACHE.'universal_import/'.str_replace(array('../', '..\\'), '', $this->request->post['import_file']);
    } else if ($this->request->post['import_source'] == 'ftp') {
      $import_file = $this->request->post['import_ftp'].$this->request->post['import_file'];
    } else {
      $import_file = $this->request->post['import_file'];
    }
    
    if ($extension == 'db') {
      $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product LIMIT ".(int) $limit)->rows;
      
      foreach ($query as $line) {
        if ($start_row != 0 && $i < $start_row) {
          $i++;
          continue; 
        }
        
        if ($i >= $limit) break;
        if (time() - 30 > $startTime) break;
        
        if (!empty($this->request->post['import_transformer'])) {
          $skipTransformer = false;
          
          if (isset($this->request->post['extra_func'])) {
            foreach ($this->request->post['extra_func'] as $extra_funcs) {
              foreach ($extra_funcs as $func_name => $func_values) {
                if ($func_name == 'skip_db') {
                  $item_data = &$line;
                  
                  if (!array_key_exists($func_values['db_field'], $item_data)) continue;
                  
                  if (($func_values['comparator'] == 'is_equal' && $item_data[$func_values['db_field']] == $func_values['value']) ||
                    ($func_values['comparator'] == 'is_equal_list' && in_array($item_data[$func_values['db_field']], explode('|', $func_values['value']))) ||
                    ($func_values['comparator'] == 'is_not_equal' && $item_data[$func_values['db_field']] != $func_values['value']) ||
                    ($func_values['comparator'] == 'is_not_equal_list' && !in_array($item_data[$func_values['db_field']], explode('|', $func_values['value']))) ||
                    ($func_values['comparator'] == 'is_greater' && $item_data[$func_values['db_field']] > $func_values['value']) ||
                    ($func_values['comparator'] == 'is_lower' && $item_data[$func_values['db_field']] < $func_values['value']) ||
                    ($func_values['comparator'] == 'contain' && strpos($item_data[$func_values['db_field']], $func_values['value']) !== false) ||
                    ($func_values['comparator'] == 'not_contain' && strpos($item_data[$func_values['db_field']], $func_values['value']) === false)) {
                    $data['row_status'] = 'skipped';
                    $this->session->data['obui_processed']['skipped']++;
                    $data['row_msg'] = $this->language->get('text_rows_skipped') . ' - ' . strtolower($this->language->get('entry_'.$func_values['db_field'])) . ' ('.$item_data[$func_values['db_field']].') ' . strtolower($this->language->get('xfn_'.$func_values['comparator'])) . ' ' . (isset($func_values['orig_fieldval']) ? $func_values['orig_fieldval'] : $func_values['value']);
                    $this->session->data['obui_processed']['processed']++;
                    
                    $skipTransformer = true;
                  }
                }
              }
            }
          }
          
          if (!$skipTransformer) {
            list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
            
            $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
            $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
            
            if (substr($transformMethod, 0, 4) == 'row_') {
              $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
              $line = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($line, $this->request->post);
            }
          }
        }
        
        if ($cutted) {
          $rows[] = array_map(array($this, 'limitText'), $line);
        } else {
          $rows[] = $line;
        }
        
        $i++;
      }
    } if ($extension == 'csv_') {
      $separator = !empty($this->request->post['csv_separator']) ? $this->request->post['csv_separator'] : ',';
      
      if ($separator == 'tab' || $extension == 'tsv') {
        $separator = "\t";
      }
      
      $file = fopen($import_file, 'r');
      
      if ($file) {
        while (!feof($file) && $i < $limit && (time() - 30 < $startTime)) {
          if ($line = trim(fgets($file))) {
            if (!empty($this->request->post['encoding'])) {
              $line = mb_convert_encoding($line, 'UTF-8', $this->request->post['encoding']);
            }
            
            if ($cutted) {
              $rows[$i] = array_map(array($this, 'limitText'), str_getcsv($line, $separator));
            } else {
              $rows[$i] = str_getcsv($line, $separator);
            }
            $i++;
          }
        }

        fclose($file);
      } else {
        // error opening the file.
      }
    } else if ($extension == 'sql') {
      $file = fopen($import_file, 'r');
      
      if ($file) {
        while (!feof($file) && $i < $limit) {
          // set start row
          if ($start_row != 0 && $i < $start_row) {
            $i++;
            continue; 
          }
          
          if ($line = trim(fgets($file))) {
            $rows[] = $line;
            
            $i++;
          }
        }

        fclose($file);
      } else {
        // error opening the file.
      }
    } else if ($extension == 'xml') {
      libxml_use_internal_errors(true);
      
      $xml = new \XMLReader;
      
      if (file_exists($import_file)) {
        if (!empty($this->request->post['encoding']) && $this->request->post['encoding'] != 'pass') {
          $xml->open($import_file, $this->request->post['encoding']);
        } else {  
          $xml->open($import_file);
        }
      } else {
        echo '<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> The file has not been found or is not readable, make sure rights are correctly configured on '.DIR_CACHE.' folder<br><br>Temp file: <b>'.$import_file.'</b>';
        exit;
      }

      //$doc = new DOMDocument;
      
      $rows = array();
      $i = 0;
      
      $nodeName = html_entity_decode($this->request->post['xml_node'], ENT_QUOTES, 'UTF-8');
      
      if (substr($nodeName, 0, 1) !== '>' && (!empty($this->request->post['xml_proc']) && $this->request->post['xml_proc'] == 'xri')) {
        // convert node name to xpath
        if (substr($nodeName, 0, 1) != '/') {
          $nodeName = '//'.$nodeName;
        }
        
        require_once self::$LIBRARY_PATH . 'gkdXmlReaderIterators.php';
        
        $xmlIterator = new \XMLElementIterator($xml);
        $xmlRows = new \XMLElementXpathFilter($xmlIterator, $nodeName);
        
        foreach ($xmlRows as $xmlRow) {
          // set start row
          if ($start_row != 0 && $i < $start_row) {
            //$xml->next($nodeName);
            $i++;
            continue; 
          }
          
          // quit if limit is reached
          if ($i >= $limit) break;
          if (time() - 30 > $startTime) break;
          
          // get data
          $rawXml = $xmlRow->readOuterXML();
          
          if (!empty($this->request->post['import_transformer'])) {
            list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
            
            $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
            $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
            
            if (substr($transformMethod, 0, 4) == 'row_') {
              $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
              $rawXml = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($rawXml, $this->request->post);
            }
          }
          
          $rawXml = str_replace('xmlns', 'xmlnsoff', $rawXml);
          
          if (empty($rawXml)) {
            $i++;
            continue; 
          }
          
          $node = new \SimpleXMLElement($rawXml);
    
          if ($cutted) {
            $rows[] = array_map(array($this, 'limitText'), $this->{self::$MODEL_PATH.'tool_universal_import'}->XML2Array($node)) + array_map(array($this, 'limitText'), $this->{self::$MODEL_PATH.'tool_universal_import'}->getAllXpath((isset($this->request->post['extra_xpath']) ? $this->request->post['extra_xpath'] : array()), $node));
          } else {
            $rows[] = $this->{self::$MODEL_PATH.'tool_universal_import'}->XML2Array($node) + $this->{self::$MODEL_PATH.'tool_universal_import'}->getAllXpath((isset($this->request->post['extra_xpath']) ? $this->request->post['extra_xpath'] : array()), $node);
          }
          
          $i++;
        }
      } else if (substr($nodeName, 0, 1) == '#') {
        if (substr($nodeName, 0, 1) == '#') {
          $nodeName = substr($nodeName, 1);
        }
        
        $xml = simplexml_load_file($import_file);
        
        $nodePath = explode('/', $nodeName);
        
        if (count($nodePath) === 1) {
          $xml = $xml->{$nodePath[0]};
        } else if (count($nodePath) === 2) {
          $xml = $xml->{$nodePath[0]}->{$nodePath[1]};
        } else if (count($nodePath) === 3) {
          $xml = $xml->{$nodePath[0]}->{$nodePath[1]}->{$nodePath[2]};
        }
        
        foreach ($xml as $node) {
          if ($i > $limit || (time() - 30 > $startTime)) break;
          
          if ($start_row != 0 && $i < $start_row) {
            $i++;
            continue; 
          }
          
          if ($cutted) {
            $rows[] = array_map(array($this, 'limitText'), $this->{self::$MODEL_PATH.'tool_universal_import'}->XML2Array($node)) + array_map(array($this, 'limitText'), $this->{self::$MODEL_PATH.'tool_universal_import'}->getAllXpath((isset($this->request->post['extra_xpath']) ? $this->request->post['extra_xpath'] : array()), $node));
          } else {
            $rows[] = $this->{self::$MODEL_PATH.'tool_universal_import'}->XML2Array($node) + $this->{self::$MODEL_PATH.'tool_universal_import'}->getAllXpath((isset($this->request->post['extra_xpath']) ? $this->request->post['extra_xpath'] : array()), $node);
          }
          
          $i++;
        }
      } else {
        // if not working with ElementIterator try with direct detection
        if (substr($nodeName, 0, 1) == '>') {
          $nodeName = substr($nodeName, 1);
        }
        /*
        if (!empty($this->request->post['encoding']) && $this->request->post['encoding'] != 'pass') {
          $xml->open($import_file, $this->request->post['encoding']);
        } else {
          $xml->open($import_file);
        }
        */
        
        // find the node name
        while ($xml->read() && !($xml->name === $nodeName && $xml->nodeType == \XMLReader::ELEMENT));
  
        // now that we're at the right depth, hop to the next <product/> until the end of the tree
        while ($xml->name === $nodeName && $i < $limit && (time() - 30 < $startTime)) {
          // set start row
          if ($start_row != 0 && $i < $start_row) {
            //$xml->next($nodeName);
            while ($xml->read() && !($xml->name === $nodeName && $xml->nodeType == \XMLReader::ELEMENT));
            /*
            if (strpos($nodeName, ':')) {
              while ($xml->read() && !($xml->name === $nodeName && $xml->nodeType == XMLReader::ELEMENT));
            } else {
              $xml->next($nodeName);
            }
            */
            $i++;
            continue; 
          }
          
          // get data
          $rawXml = $xml->readOuterXML();
          
          if (!empty($this->request->post['import_transformer'])) {
            list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
            
            $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
            $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
            
            if (substr($transformMethod, 0, 4) == 'row_') {
              $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
              $rawXml = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($rawXml, $this->request->post);
            }
          }
          
          $rawXml = str_replace('xmlns', 'xmlnsoff', $rawXml);
          
          if (empty($rawXml)) {
            $i++;
            continue; 
          }
          
          $node = new \SimpleXMLElement($rawXml); // other method to get data
          //$node = simplexml_import_dom($doc->importNode($xml->expand(), true));
          
          if ($cutted) {
            $rows[] = array_map(array($this, 'limitText'), $this->{self::$MODEL_PATH.'tool_universal_import'}->XML2Array($node)) + array_map(array($this, 'limitText'), $this->{self::$MODEL_PATH.'tool_universal_import'}->getAllXpath((isset($this->request->post['extra_xpath']) ? $this->request->post['extra_xpath'] : array()), $node));
          } else {
            $rows[] = $this->{self::$MODEL_PATH.'tool_universal_import'}->XML2Array($node) + $this->{self::$MODEL_PATH.'tool_universal_import'}->getAllXpath((isset($this->request->post['extra_xpath']) ? $this->request->post['extra_xpath'] : array()), $node);
          }
          
          // go to next node
          //$xml->next($nodeName);
          while ($xml->read() && !($xml->name === $nodeName && $xml->nodeType == \XMLReader::ELEMENT));
          $i++;
        }
      }
    } else if (in_array($extension, array('csv', 'txt', 'tsv', 'ods', 'xlsx')) && empty($this->request->post['xls_image']) && version_compare(phpversion(), '8', '>=')) { // OpenSpout 4
      require_once self::$LIBRARY_PATH . 'vendor/autoload.php';
      
      if ($extension == 'xlsx') {
        $options = new \OpenSpout\Reader\XLSX\Options();
        $options->SHOULD_FORMAT_DATES = true; // will return formatted dates

        $reader = new \OpenSpout\Reader\XLSX\Reader($options);
      } else if ($extension == 'ods') {
        $reader = new \OpenSpout\Reader\ODS\Reader();
      } else if (in_array($extension, array('csv', 'txt', 'tsv'))) {
        $separator = !empty($this->request->post['csv_separator']) ? $this->request->post['csv_separator'] : ',';
        $enclosure = !empty($this->request->post['csv_enclosure']) ? $this->request->post['csv_enclosure'] : '"';
      
        if ($separator == 'tab' || $extension == 'tsv') {
          $separator = "\t";
        }
        
        $options = new \OpenSpout\Reader\CSV\Options();
        $options->FIELD_DELIMITER = $separator;
        $options->FIELD_ENCLOSURE = $enclosure;
        
        if (!empty($this->request->post['encoding']) && $this->request->post['encoding'] != 'pass') {
          $options->ENCODING = $this->request->post['encoding'];
        }
        
        $reader = new \OpenSpout\Reader\CSV\Reader($options);
      }
      
      //$reader->setShouldFormatDates(true);
      if (self::benchmark) {
        echo '- init: ' . (time() - $startTime . "<br/>");
      }
      
      $reader->open($import_file);
      
      if (self::benchmark) {
        echo '- open: ' . (time() - $startTime . "<br/>");
      }
      
      foreach ($reader->getSheetIterator() as $sheet) {
        if ($sheet->getIndex() === (int) $currentSheet) {
          foreach ($sheet->getRowIterator() as $line) {
            // set start row
            if ($start_row != 0 && !(!empty($this->request->post['csv_header']) && $i == 0) && $i < $start_row) {
              $i++;
              continue; 
            }
            
            if (!empty($this->request->post['import_transformer'])) {
              $currentData = array();
              
              if ($cutted) {
                $currentData = array_map(array($this, 'limitText'), $line->toArray());
              } else {
                $currentData = $line->toArray();
              }
              
              list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
              
              $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
              $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
              
              if (substr($transformMethod, 0, 4) == 'row_') {
                $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
                $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $config);
              }
              
              $rows[] = $currentData;
            } else {
              if ($i == 0) {
                $headLine = $line->toArray();
                
                if (!empty($headLine[0]) && substr($headLine[0], 0, 4) == 'sep=') {
                  $i++;
                  continue;
                }
              }
              
              if ($cutted) {
                $rows[] = array_map(array($this, 'limitText'), $line->toArray());
              } else {
                $rows[] = $line->toArray();
              }
            }
            
            if (++$i >= $limit) {
              break;
            }
          }
        }
      }
      
      if (self::benchmark) {
        echo '- close: ' . (time() - $startTime . "<br/>");
      }
      
      $reader->close();
    } else if (in_array($extension, array('csv', 'txt', 'tsv', 'ods', 'xlsx')) && empty($this->request->post['xls_image']) && version_compare(phpversion(), '7.1', '>')) { // Spout 3
      require_once self::$LIBRARY_PATH . 'Spout3/Autoloader/autoload.php';
      
      if (version_compare(phpversion(), '8', '<')) {
        libxml_disable_entity_loader(false);
      }
      
      if ($extension == 'xlsx') {
        $reader = ReaderEntityFactory::createXLSXReader();
      } else if ($extension == 'ods') {
        $reader = ReaderEntityFactory::createODSReader();
      } else if (in_array($extension, array('csv', 'txt', 'tsv'))) {
        $reader = ReaderEntityFactory::createCSVReader();
        
        $separator = !empty($this->request->post['csv_separator']) ? $this->request->post['csv_separator'] : ',';
        $enclosure = !empty($this->request->post['csv_enclosure']) ? $this->request->post['csv_enclosure'] : '"';
      
        if ($separator == 'tab' || $extension == 'tsv') {
          $separator = "\t";
        }
      
        $reader->setFieldDelimiter($separator);
        $reader->setFieldEnclosure($enclosure);
        //$reader->setEndOfLineCharacter("\r");
      }
      
      $reader->setShouldFormatDates(true);

      if (!empty($this->request->post['encoding']) && $this->request->post['encoding'] != 'pass') {
        $reader->setEncoding($this->request->post['encoding']);
      }
      
      $reader->open($import_file);

      foreach ($reader->getSheetIterator() as $sheet) {
        if ($sheet->getIndex() === (int) $currentSheet) {
          foreach ($sheet->getRowIterator() as $line) {
            // set start row
            if ($start_row != 0 && !(!empty($this->request->post['csv_header']) && $i == 0) && $i < $start_row) {
              $i++;
              continue; 
            }
            
            if (!empty($this->request->post['import_transformer'])) {
              $currentData = array();
              
              if ($cutted) {
                $currentData = array_map(array($this, 'limitText'), $line->toArray());
              } else {
                $currentData = $line->toArray();
              }
              
              list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
              
              $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
              $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
              
              if (substr($transformMethod, 0, 4) == 'row_') {
                $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
                $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $this->request->post);
              }
              
              $rows[] = $currentData;
            } else {
              if ($cutted) {
                $rows[] = array_map(array($this, 'limitText'), $line->toArray());
              } else {
                $rows[] = $line->toArray();
              }
            }
            
            if (++$i >= $limit) {
              break;
            }
          }
        }
      }
      
      $reader->close();
    } else if (in_array($extension, array('csv', 'txt', 'tsv', 'ods', 'xlsx')) && empty($this->request->post['xls_image'])) { // Spout 2
      require_once self::$LIBRARY_PATH . 'Spout/Autoloader/autoload.php';
      
      if (version_compare(phpversion(), '8', '<')) {
          libxml_disable_entity_loader(false);
        }
      
      if ($extension == 'xlsx') {
        $reader = ReaderFactory::create(Type::XLSX);
      } else if ($extension == 'ods') {
        $reader = ReaderFactory::create(Type::ODS);
      } else if (in_array($extension, array('csv', 'txt', 'tsv'))) {
        $reader = ReaderFactory::create(Type::CSV);
        
        $separator = !empty($this->request->post['csv_separator']) ? $this->request->post['csv_separator'] : ',';
        $enclosure = !empty($this->request->post['csv_enclosure']) ? $this->request->post['csv_enclosure'] : '"';
      
        if ($separator == 'tab' || $extension == 'tsv') {
          $separator = "\t";
        }
      
        $reader->setFieldDelimiter($separator);
        $reader->setFieldEnclosure($enclosure);
        //$reader->setEndOfLineCharacter("\r");
      }
      
      $reader->setShouldFormatDates(true);

      if (!empty($this->request->post['encoding']) && $this->request->post['encoding'] != 'pass') {
        $reader->setEncoding($this->request->post['encoding']);
      }
      
      $reader->open($import_file);

      foreach ($reader->getSheetIterator() as $sheet) {
        if ($sheet->getIndex() === (int) $currentSheet) {
          foreach ($sheet->getRowIterator() as $line) {
            // set start row
            if ($start_row != 0 && !(!empty($this->request->post['csv_header']) && $i == 0) && $i < $start_row) {
              $i++;
              continue; 
            }
            
            if ($cutted) {
              $rows[] = array_map(array($this, 'limitText'), $line);
            } else {
              $rows[] = $line;
            }
            
            if (++$i >= $limit) {
              break;
            }
          }
        }
      }
      
      $reader->close();
    } else if ($extension == 'json') {
      if (substr($this->request->post['import_api_field'], 0, 1) != '/') {
        $jsonFile = file_get_contents($import_file);
        $jsonArray = json_decode($jsonFile, true);
        
        $import_api_field = $this->request->post['import_api_field'];
      } else {
        //require_once self::$LIBRARY_PATH . 'JsonMachine/Loader.php';
        if (!class_exists('\JsonMachine\Autoloading')) {
          spl_autoload_register(require self::$LIBRARY_PATH . 'JsonMachine/autoloader.php');
        }
        
        //$jsonArray = \JsonMachine\JsonMachine::fromFile($import_file);
        if (substr($this->request->post['import_api_field'], 0, 1) == '/') {
          $jsonArray = \JsonMachine\Items::fromFile($import_file, ['decoder' => new \JsonMachine\JsonDecoder\ExtJsonDecoder(true), 'pointer' => $this->request->post['import_api_field']]);
          $import_api_field = '';
        } else {
          $jsonArray = \JsonMachine\Items::fromFile($import_file, ['decoder' => new \JsonMachine\JsonDecoder\ExtJsonDecoder(true)]);
          $import_api_field = $this->request->post['import_api_field'];
        }
      }
      
      $dataFoundInGivenPath = true;
      
      if (!empty($import_api_field)) {
        $jsonPath = explode('/', $import_api_field);
        
        $dataFoundInGivenPath = false;
        
        foreach ($jsonArray as $jsonKey => $jsonVal) {
          // level 1
          if ($jsonKey == $jsonPath[0] || $jsonPath[0] == '*') {
            // level 2
            if (isset($jsonPath[1])) {
              foreach ($jsonVal as $jsonKey1 => $jsonVal1) {
                if ($jsonKey1 == $jsonPath[1] || $jsonPath[1] == '*') {
                  // level 3
                  if (isset($jsonPath[2])) {
                    foreach ($jsonVal1 as $jsonKey2 => $jsonVal2) {
                      if ($jsonKey2 == $jsonPath[2] || $jsonPath[2] == '*') {
                        // level 4
                        if (isset($jsonPath[3])) {
                          foreach ($jsonVal2 as $jsonKey3 => $jsonVal3) {
                            if ($jsonKey3 == $jsonPath[3] || $jsonPath[3] == '*') {
                              // level 5
                              if (isset($jsonPath[4])) {
                                foreach ($jsonVal3 as $jsonKey4 => $jsonVal4) {
                                  if ($jsonKey4 == $jsonPath[4] || $jsonPath[4] == '*') {
                                    // level 6
                                    if (isset($jsonPath[5])) {
                                      foreach ($jsonVal4 as $jsonKey5 => $jsonVal5) {
                                        if ($jsonKey5 == $jsonPath[5] || $jsonPath[5] == '*') {
                                          if ($start_row != 0 && $i < $start_row) { $i++; continue; }
                                          if ($i++ >= $limit) break;
                                          if (time() - 30 > $startTime) break;

                                          $rows[] = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal5)) : $this->tool->arrayFlat($jsonVal5);
                                          
                                          $dataFoundInGivenPath = true;
                                        }
                                      }
                                    } else {
                                      if ($start_row != 0 && $i < $start_row) { $i++; continue; }
                                      if ($i++ >= $limit) break;
                                      
                                      if (!empty($this->request->post['import_transformer'])) {
                                        $currentData = array();
                                        
                                        $currentData = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal4)) : $this->tool->arrayFlat($jsonVal4);
                                        
                                        list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
                                        
                                        $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
                                        $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
                                        
                                        if (substr($transformMethod, 0, 4) == 'row_') {
                                          $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
                                          $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $this->request->post);
                                        }
                                        
                                        $rows[] = $currentData;
                                      } else {
                                        $rows[] = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal4)) : $this->tool->arrayFlat($jsonVal4);
                                      }
                                      
                                      $dataFoundInGivenPath = true;
                                      
                                      if (time() - 30 > $startTime) break;
                                    }
                                  }
                                }
                              } else {
                                if ($start_row != 0 && $i < $start_row) { $i++; continue; }
                                if ($i++ >= $limit) break;
                                
                                if (!empty($this->request->post['import_transformer'])) {
                                  $currentData = array();
                                  
                                  $currentData = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal3)) : $this->tool->arrayFlat($jsonVal3);
                                  
                                  list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
                                  
                                  $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
                                  $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
                                  
                                  if (substr($transformMethod, 0, 4) == 'row_') {
                                    $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
                                    $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $this->request->post);
                                  }
                                  
                                  $rows[] = $currentData;
                                } else {
                                  $rows[] = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal3)) : $this->tool->arrayFlat($jsonVal3);
                                }
                                
                                $dataFoundInGivenPath = true;
                                
                                if (time() - 30 > $startTime) break;
                              }
                            }
                          }
                        } else {
                          if ($start_row != 0 && $i < $start_row) { $i++; continue; }
                          if ($i++ >= $limit) break;

                          if (!empty($this->request->post['import_transformer'])) {
                            $currentData = array();
                            
                            $currentData = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat((array) $jsonVal2)) : $this->tool->arrayFlat((array) $jsonVal2);
                            
                            list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
                            
                            $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
                            $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
                            
                            if (substr($transformMethod, 0, 4) == 'row_') {
                              $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
                              $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $this->request->post);
                            }
                            
                            $rows[] = $currentData;
                          } else {
                            $rows[] = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat((array) $jsonVal2)) : $this->tool->arrayFlat((array) $jsonVal2);
                          }
                          
                          $dataFoundInGivenPath = true;
                          
                          if (time() - 30 > $startTime) break;
                        }
                      }
                    }
                  } else {
                    if ($start_row != 0 && $i < $start_row) { $i++; continue; }
                    if ($i++ >= $limit) break;
                    
                    if (!empty($this->request->post['import_transformer'])) {
                      $currentData = array();
                      
                      $currentData = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal1)) : $this->tool->arrayFlat($jsonVal1);
                      
                      list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
                      
                      $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
                      $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
                      
                      if (substr($transformMethod, 0, 4) == 'row_') {
                        $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
                        $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $this->request->post);
                      }
                      
                      $rows[] = $currentData;
                    } else {
                      $rows[] = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal1)) : $this->tool->arrayFlat($jsonVal1);
                    }
                    
                    $dataFoundInGivenPath = true;
                    
                    if (time() - 30 > $startTime) break;
                  }
                }
              }
            } else {
              if ($start_row != 0 && $i < $start_row) { $i++; continue; }
              if ($i++ >= $limit) break;
              
              if (!empty($this->request->post['import_transformer'])) {
                $currentData = array();
                
                $currentData = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal)) : $this->tool->arrayFlat($jsonVal);
                
                list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
                
                $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
                $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
                
                if (substr($transformMethod, 0, 4) == 'row_') {
                  $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
                  $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $this->request->post);
                }
                
                $rows[] = $currentData;
              } else {
                $rows[] = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($jsonVal)) : $this->tool->arrayFlat($jsonVal);
              }
              
              //$jsonArray = $jsonVal;
              $dataFoundInGivenPath = true;
              if (time() - 30 > $startTime) break;
            }
          }
        }
        
        if (!$dataFoundInGivenPath) {
          ?>
          <div class="spacer"></div>
          
          <div class="alert alert-danger"><?php echo sprintf($this->language->get('error_api_no_data'), $this->request->post['import_api_field']); ?></div>
          
          <div class="pull-right">
            <button type="button" class="btn btn-default cancel" data-step="3"><i class="fa fa-reply"></i> <?php echo $this->language->get('text_previous_step'); ?></button>
          </div>
          
          <div class="spacer"></div>
          <?php
          exit;
          //die('<div class="alert alert-warning">No data has been found in '.$this->request->post['import_api_field'].', make sure to use correct path.</div>');
        }
      } else {
        foreach ($jsonArray as $json) {
          if (!is_array($json)) {
            $rows[] = json_decode(file_get_contents($import_file), true);
            break;
          }
          
          // set start row
          if ($start_row != 0 && $i < $start_row) { $i++; continue; }
          
          //$rows[] = $json;
          if (!empty($this->request->post['import_transformer'])) {
            $currentData = array();
            
            if ($cutted) {
              $currentData = array_map(array($this, 'limitText'), $this->tool->arrayFlat($json));
            } else {
              $currentData = $this->tool->arrayFlat($json);
            }
            
            list($transformClass, $transformMethod) = explode('/', $this->request->post['import_transformer']);
            
            $transformClass = preg_replace('/[^a-z0-9_]+/', '', $transformClass);
            $transformMethod = preg_replace('/[^a-z0-9_]+/', '', $transformMethod);
            
            if (substr($transformMethod, 0, 4) == 'row_') {
              $this->load->model(self::$EXT_PATH.'gkd_import/transformer/'.$transformClass);
              $currentData = $this->{self::$MODEL_PATH.'gkd_import_transformer_'.$transformClass}->$transformMethod($currentData, $this->request->post);
            }
            
            $rows[] = $currentData;
          } else {
            $rows[] = ($cutted) ? array_map(array($this, 'limitText'), $this->tool->arrayFlat($json)) : $this->tool->arrayFlat($json);
          }
          
          if (++$i >= $limit) break;
        }
      }
    } else if ($extension == 'json_') {
      require_once self::$LIBRARY_PATH . 'JsonReader/JsonReader.php';
      
      $reader = new pcrov\JsonReader\JsonReader();
      $reader->open($import_file);

      $values = array();
      
      while ($reader->read()) {
        if ($reader->depth()) {
          $values[$reader->name()] = $reader->value();
        } else if ($values) {
          $rows[] = $values;
        }
      }

      $reader->close();
    } else if (in_array($extension, array('xls', 'xlsx'))) { // PHPExcel
      require_once(self::$LIBRARY_PATH . 'PHPExcel/PHPExcel.php');
      /* to try for better perf:
      $objReader = PHPExcel_IOFactory::createReader('Excel2007');
      $objReader->setReadDataOnly(true);
      $objReader->load($import_file);
      */
      $objPHPExcel = PHPExcel_IOFactory::load($import_file);
      
      $sheet = $objPHPExcel->getSheet($currentSheet);
      $highestRow = $sheet->getHighestRow();
      $highestColumn = $sheet->getHighestColumn();

      if ($highestRow < $limit) {
        $limit = $highestRow;
      }
      $rows = array();
      
      $pop = false;
      
      for ($row = 1; $row <= $limit; $row++) {
        // set start row
        if ($start_row != 0 && $row < $start_row) {
          continue; 
        }
        
        $arrRow = $row-1;
        $resrow = $sheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, null, false, false);

        if ($cutted) {
          $rows[$arrRow] = array_map(array($this, 'limitText'), $resrow[0]);
        } else {
          $rows[$arrRow] = $resrow[0];
        }
        
        // extract excel images
        if (!empty($this->request->post['xls_image'])) {
          foreach ($objPHPExcel->getActiveSheet()->getDrawingCollection() as $drawing) {
            $coordinates = $drawing->getCoordinates();
            $columnID = preg_replace('/\d/', '', $coordinates);
            $colIndex = PHPExcel_Cell::columnIndexFromString($columnID)-1;
            
            if (preg_replace('/\D/', '', $coordinates) == $row) {
              if ($drawing instanceof PHPExcel_Worksheet_MemoryDrawing) {
                ob_start();
                
                call_user_func(
                  $drawing->getRenderingFunction(),
                  $drawing->getImageResource()
                );
                
                $imageContents = ob_get_contents();
                ob_end_clean();
              } else {
                $zipReader = fopen($drawing->getPath(),'r');
                $imageContents = '';
                
                while (!feof($zipReader)) {
                  $imageContents .= fread($zipReader, 1024);
                }
                
                fclose($zipReader);
              }
              
              // save image data to row
              if (!empty($imageContents)) {
                $imageFileName = 'image-'.$coordinates.'.'.$drawing->getExtension();
                $rows[$arrRow][$colIndex] = $imageFileName;
                $rows[$arrRow]['_extracted_images_'][$imageFileName] = $imageContents;
                
                // $base64 = 'data:image/' . $extension . ';base64,' . base64_encode($imageContents);
                // echo '<img src="'.$base64.'">';
              }
            }
          }
        }
        
        
        // pop last element if null
        if ($arrRow === 0 && !empty($this->request->post['csv_header']) && is_null(end($rows[$arrRow]))) {
          $pop = true;
        }
        
        if ($pop) {
          array_pop($rows[$arrRow]);
        }
      }
    }
    
    return $rows;
  }
  
	private function limitText($val) {
    if (is_string($val) && mb_strlen($val) > 250) {
      return mb_substr(strip_tags($val), 0, 250) . '[...]';
    }
    return $val;
  }
  /*
	protected function get_csv($limit = false) {
    if ($limit && !empty($this->request->post['csv_header'])) {
      $limit++;
    }
    $i = 0;
    
    $separator = !empty($this->request->post['csv_separator']) ? $this->request->post['csv_separator'] : ',';
    
    $file = fopen(DIR_CACHE.'universal_import/'.str_replace('../', '', $this->request->post['import_file']), 'r');
    $csv = array();
    if ($file) {
      while (!feof($file) && $i < $limit) {
        if ($line = trim(fgets($file))) {
          $csv[] = str_getcsv($line, $separator);
          $i++;
        }
      }

      fclose($file);
    } else {
      // error opening the file.
    }
    
    return $csv;
  }
  */
  
  // Export
  public function get_time_interval() {
    error_reporting(0);
    
    $date = '';
    
    if (isset($_POST['filter_interval'])) {
      $date = date($this->language->get('datetime_format'), strtotime($_POST['filter_interval']));
      
      if (date('Y-m-d', strtotime($_POST['filter_interval'])) == '1970-01-01') {
        $date = '-';
      }
    }
  
    echo $date;
    die;
  }
  
  public function export_count() {
    error_reporting(0);
    
    $default_config = array(
      'export_format' => 'xml',
      'display_quantity' => 0,
      'cache_delay' => 0,
      'cache_unit' => 'minute',
      'language' => '',
    );
    
    $config = array();
    
    $config = array_merge($default_config, $this->request->post);
    
    // load driver
    $this->load->model(self::$EXT_PATH.'gkd_export/driver_'.$config['export_type']);
    
    // load processor
    if (in_array($config['export_format'], array('xlsx', 'ods', 'odt'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_spout');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_spout'};
    } else if (in_array($config['export_format'], array('xls', 'html', 'pdf'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_phpexcel');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_phpexcel'};
    } else if (in_array($config['export_format'], array('sql'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_file');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_file'};
    } else if (in_array($config['export_format'], array('csv', 'txt', 'tsv'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_csv');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_csv'};
      
      if (in_array($config['export_format'], array('tsv'))) {
        $config['export_separator'] = 'tab';
      }
    } else {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_'.$config['export_format']);
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_'.$config['export_format']};
    }
    
    if(empty($config['filter-start'])) $config['filter-start'] = 0;
    if(empty($config['filter-limit'])) $config['filter-limit'] = '';
    
    $total = $processor->getTotalItems($config);
    
    $total = $total - $config['filter-start'];
    
    $total = ($config['filter-limit'] > 0 && $total > $config['filter-limit']) ? $config['filter-limit'] : $total;
    $total = ($total < 0) ? 0 : $total;
    
    echo $total;
    
    exit;
  }
  
  public function export_form() {
    $data['_language'] = $this->language;
		$data['_config'] = $this->config;
		$data['token'] = $this->token;
    
    if (version_compare(VERSION, '4', '>=')) {
      $data['_template_path'] = DIR_EXTENSION . self::MODULE . '/admin/view/template/';
    } else {
      $data['_template_path'] = DIR_TEMPLATE;
    }
    
    $data['format'] = $format = $this->request->post['export_format'];
    $data['type'] = $type = str_replace('..', '', $this->request->post['export_type']);
    
    $data['separators'] = $this->separators;
    
    // Params data
      # languages
      $data['languages'] = $this->languages;
      
      # stores
      $this->load->model('setting/store');
      $data['stores'] = array();
      $data['stores'][] = array(
        'store_id' => 0,
        'name'     => $this->config->get('config_name')
      );

      $stores = $this->model_setting_store->getStores();

      foreach ($stores as $store) {
        $action = array();

        $data['stores'][] = array(
          'store_id' => $store['store_id'],
          'name'     => $store['name']
        );
      }
      
      // set profile
      $data['profile'] = array();
      
      if (!empty($this->request->post['export_profile'])) {
        $data['profile'] = include self::$EXPORT_PROFILE_PATH. str_replace(array('/','\\'), '', $this->request->post['export_type']) .'/' . str_replace(array('/','\\'), '', $this->request->post['export_profile']) . '.cfg';
      }
      
      $data['exportFields'] = array();
      
      if ($type == 'product') {
        // categories
        $this->load->model('catalog/category');
        $data['categories'] = $this->model_catalog_category->getCategories(array());
        
        // manufacturers
        $this->load->model('catalog/manufacturer');
        $data['manufacturers'] = $this->model_catalog_manufacturer->getManufacturers();
        
        // labels
        $data['labels'] = array();
        $importLabels = $this->db->query("SELECT import_batch FROM " . DB_PREFIX . "product WHERE import_batch <> '' GROUP BY import_batch")->rows;
        
        foreach ($importLabels as $importLabel) {
          $data['labels'][] = $importLabel['import_batch'];
        }
        
        $data['exportFields'] = array('product_id','model','name','link','description','sku','upc','ean','jan','isbn','mpn','location','quantity','store','stock_status','stock_status_id','image','manufacturer','manufacturer_id','tag','meta_title','meta_description','meta_keyword','seo_keyword','additional_images','product_filter','product_attribute','product_option','option_id','option_type','option_name','option_required','option_quantity','option_subtract','option_value','option_price','option_weight','option_points','option_sku','product_category','product_discount','product_special','shipping','price','price_special','points','tax_class_id','date_available','weight','weight_class_id','length','width','height','length_class_id','subtract','minimum','sort_order','status','related','viewed','date_added','date_modified');
        
        if (version_compare(VERSION, '2.1', '>=')) {
          $this->load->model('customer/customer_group');
          $customer_groups = $this->model_customer_customer_group->getCustomerGroups();
        } else {
          $this->load->model('sale/customer_group');
          $customer_groups = $this->model_sale_customer_group->getCustomerGroups();
        }
        
        foreach ($customer_groups as $group) {
          $data['exportFields'][] = 'reward_group_'.$group['customer_group_id'];
        }
        
        if ($this->config->get('mlseo_enabled')) {
          $data['exportFields'][] = 'seo_h1';
          $data['exportFields'][] = 'seo_h2';
          $data['exportFields'][] = 'seo_h3';
        }
        
        $dbCols = $this->db->query("SELECT Column_name FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = '".DB_PREFIX . "product'")->rows;
        $dbColsQuery = $this->db->query("SHOW COLUMNS FROM ".DB_PREFIX . "product")->rows;
        
        foreach ($dbColsQuery as $dbCol) {
          if (!in_array($dbCol['Field'], $data['exportFields'])) {
            $data['exportFields'][] = $dbCol['Field'];
          }
        }
      } else if ($type == 'category') {
        // categories
        $this->load->model('catalog/category');
        $data['categories'] = $this->model_catalog_category->getCategories(array());
      } else if ($type == 'customer') {
        $data['exportFields'] =  array();
        
        //$dbCols = $this->db->query("SELECT Column_name FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = '".DB_PREFIX . "customer'")->rows;
        $dbColsQuery = $this->db->query("SHOW COLUMNS FROM ".DB_PREFIX . "customer")->rows;
        
        foreach ($dbColsQuery as $dbCol) {
          if (!in_array($dbCol['Field'], $data['exportFields'])) {
            $data['exportFields'][] = $dbCol['Field'];
          }
        }
        
        $data['exportFields'][] = 'customer_group';
        
        $address_count = 1;
        
        $max_address = $this->db->query("SELECT count(address_id) as 'count' FROM " . DB_PREFIX . "address GROUP BY customer_id ORDER BY `count` DESC LIMIT 1")->row;

        if (!empty($max_address['count'])) {
          $address_count = $max_address['count'];
        }
        
        $dbColsQuery = $this->db->query("SHOW COLUMNS FROM ".DB_PREFIX . "address")->rows;
        
        for ($i = 0;  $i < $address_count; $i++) {
          $addressCount = $i ? $i : '';
          
          foreach ($dbColsQuery as $dbCol) {
            $data['exportFields'][] = 'address'.$addressCount.'_'.$dbCol['Field'];
          }
        }
      } else if ($type == 'order') {
        // order statuses
        $this->load->model('localisation/order_status');
        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();
        
        // customer groups
        if (version_compare(VERSION, '2.1', '>=')) {
          $this->load->model('customer/customer_group');
          $data['customer_groups'] = $this->model_customer_customer_group->getCustomerGroups();
        } else {
          $this->load->model('sale/customer_group');
          $data['customer_groups'] = $this->model_sale_customer_group->getCustomerGroups();
        }
        
        $dbColsQuery = $this->db->query("SHOW COLUMNS FROM `".DB_PREFIX . "order`")->rows;
        
        foreach ($dbColsQuery as $dbCol) {
          if (!in_array($dbCol['Field'], $data['exportFields'])) {
            $data['exportFields'][] = $dbCol['Field'];
          }
        }
        
        $data['exportFields'][] = 'order_status';
        $data['exportFields'][] = 'customer_group';
        $data['exportFields'][] = 'shipping_fullname';
        
        if (version_compare(VERSION, '2', '>=')) {
          $filter_data = array(
            'sort'  => 'cf.sort_order',
            'order' => 'ASC'
          );
          
          if (version_compare(VERSION, '2.1', '>=')) {  
            $this->load->model('customer/custom_field');
            $custom_fields = $this->model_customer_custom_field->getCustomFields($filter_data);
          } else {
            $this->load->model('sale/custom_field');
            $custom_fields = $this->model_sale_custom_field->getCustomFields($filter_data);
          }
        
          foreach (array('custom_field_', 'payment_custom_field_', 'shipping_custom_field_') as $cfType) {
            foreach ($custom_fields as $custom_field) {
              $data['exportFields'][] = $cfType.preg_replace('/[^a-z0-9]+/', '_', strtolower($custom_field['name']));
            }
          }
        }
        
        $dbColsQuery = $this->db->query("SHOW COLUMNS FROM ".DB_PREFIX . "order_product")->rows;
        
        foreach ($dbColsQuery as $dbCol) {
          if (!in_array($dbCol['Field'], $data['exportFields'])) {
            if ($dbCol['Field'] == 'product_id') {
              $data['exportFields'][] = 'product_id';
            } else {
              $data['exportFields'][] = 'product_'.$dbCol['Field'];
            }
          }
        }
        
        if (!in_array('product_mpn', $data['exportFields'])) {
          $data['exportFields'][] = 'product_mpn';
        }
        
        if (!in_array('product_weight', $data['exportFields'])) {
          $data['exportFields'][] = 'product_weight';
        }
        
        $extraFields = array('total_in_order_currency','sub_total_title','sub_total_value','shipping_title','shipping_value','tax_title','tax_value','total_title','total_value');
        
        foreach ($extraFields as $extraField) {
          if (!in_array($extraField, $data['exportFields'])) {
            $data['exportFields'][] = $extraField;
          }
        }
        
        //$data['exportFields'] = array('order_id','invoice_no','store_id','store_name','store_url','customer_id','customer_group_id','firstname','lastname','email','telephone','fax','payment_firstname','payment_lastname','payment_company','payment_address_1','payment_address_2','payment_city','payment_postcode','payment_country','payment_zone','payment_address_format','payment_method','payment_code','shipping_firstname','shipping_lastname','shipping_company','shipping_address_1','shipping_address_2','shipping_city','shipping_postcode','shipping_country','shipping_zone','shipping_address_format','shipping_method','shipping_code','comment','total','affiliate_id','commission','tracking','currency_code','currency_value','ip','forwarded_ip','user_agent','accept_language','date_added','date_modified','date_invoice','tracking_no','tracking_url','tracking_carrier','order_id_user','order_prefix','po_number','qosu_cust','user_create','user_edit','invoice_suffix','correction_invoice_no','correction_date_invoice','customer','order_status','total_in_order_currency','sub_total_title','sub_total_value','shipping_title','shipping_value','tax_title','tax_value','total_title','total_value','custom_field_acc_field','custom_field_radio','payment_custom_field_address_test2','payment_custom_field_address_test','shipping_custom_field_address_test2','shipping_custom_field_address_test','product_id','product_name','product_model','product_quantity','product_price','product_total','product_tax','product_reward','product_sku','product_options');
        
      } else if ($type == 'backup') {
        $this->load->model(self::$EXT_PATH.'gkd_export/driver_backup');
        $data['tables'] = $this->{self::$MODEL_PATH.'gkd_export_driver_backup'}->getTables();
      }
    
    if (version_compare(VERSION, '4', '>=')) {
      $template = new \Opencart\System\Library\Template('template');
      $template->addPath('extension/universal_import', DIR_EXTENSION . self::MODULE . '/admin/view/template/');
      $this->response->setOutput($template->render('extension/universal_import/module/universal_export_'.$type, $data));
    } else if (version_compare(VERSION, '3', '>=')) {
      $this->config->set('template_engine', 'template');
			$this->response->setOutput($this->load->view('module/universal_export_'.$type, $data));
    } else if (version_compare(VERSION, '2', '>=')) {
			$this->response->setOutput($this->load->view('module/universal_export_'.$type.'.tpl', $data));
		} else {
			$this->data = &$data;
			$this->template = 'module/universal_export_'.$type.'.tpl';
			$this->response->setOutput($this->render());
		}
  }
  
  private $final_file, $temp_file;
  
  public function process_export() {
    //sleep(1);
    ini_set('memory_limit', -1);
    $this->start_time = microtime(true)*1000;

    if (!empty($this->request->get['start']) && $this->request->get['start'] === 'init') {
      unset($this->session->data['obui_export_log_saved']);
      $this->session->data['obui_export_start_time'] = time();
    }

    $data['type'] = $type = str_replace('..', '', $this->request->post['export_type']);
    
    if ($type == 'backup') {
      $data['format'] = $format = 'sql';
    } else if (in_array($this->request->post['export_format'], array('csv', 'txt', 'tsv', 'json', 'xml', 'xls', 'xlsx', 'ods', 'odt', 'html', 'pdf'))) {
      $data['format'] = $format = $this->request->post['export_format'];
    } else {
      $data['format'] = $format = 'csv';
    }
    
    $default_config = array(
      'export_format' => 'xml',
      'display_quantity' => 0,
      'cache_delay' => 0,
      'cache_unit' => 'minute',
      'language' => '',
    );
    
    $config = array();
    
    $config = array_merge($default_config, $this->request->post);
    
    if (!defined('GKD_CRON')) {
      if (!$this->user->hasPermission('modify', self::$LINK) && $config['export_format'] == 'sql') {
        die('SQL export not allowed on demo');
      }
    }
    
    if (defined('GKD_CRON')) {
      $this->tool->cron_log('▶️ '.$this->language->get('entry_type') . ': ' . $this->language->get('text_type_'.$config['export_type']));
      $this->tool->cron_log('📄 '.$this->language->get('text_profile_loaded') . ' ' . $this->request->get['profile']);
    }
    
    $save_path = DIR_CACHE . 'export/';
  
    if (!is_dir($save_path)) {
      mkdir($save_path);
    }
    
    if (!is_writable($save_path)) {
      if (defined('GKD_CRON')) {
        $this->tool->cron_log('⚠️ The directory '.$save_path.' is not writable, make sur the directory exists and it have sufficient rights'. PHP_EOL);
      }
      die('⚠️ The directory '.$save_path.' is not writable, make sur the directory exists and it have sufficient rights');
    }
    
    $filename = $type . '.' . $format;
    $filepath = $save_path . $type . '.' . $format;
    //$this->temp_file = DIR_CACHE . $type . '.tmp';
    
    // load driver
    $this->load->model(self::$EXT_PATH.'gkd_export/driver_'.$config['export_type']);
    
    // load processor
    if (in_array($config['export_format'], array('xlsx', 'ods', 'odt'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_spout');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_spout'};
    } else if (in_array($config['export_format'], array('xls', 'html', 'pdf'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_phpexcel');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_phpexcel'};
    } else if (in_array($config['export_format'], array('sql'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_file');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_file'};
    } else if (in_array($config['export_format'], array('csv', 'txt', 'tsv'))) {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_csv');
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_csv'};
      
      if (in_array($config['export_format'], array('tsv'))) {
        $config['export_separator'] = 'tab';
      }
    } else {
      $this->load->model(self::$EXT_PATH.'gkd_export/processor_'.$config['export_format']);
      $processor = $this->{self::$MODEL_PATH.'gkd_export_processor_'.$config['export_format']};
    }
    
    if (!empty($config['language'])) {
      $this->config->set('config_language_id', $config['language']);
    }
    
    $config['price_modifier'] = 1;
    $config['currency'] = 'EUR';
    
    
    $params = array();
    if (!empty($this->request->get['start'])) {
      // sleep(1);
      $total_items = $processor->getTotalItems($config);
      
      $init = ($this->request->get['start'] == 'init') ? true : false;
      
      $config['start'] = (int) $this->request->get['start'];
      
      $filter_start = !empty($this->request->post['filter-start']) ? (int) $this->request->post['filter-start'] : 0;
      $filter_limit = !empty($this->request->post['filter-limit']) ? (int) $this->request->post['filter-limit'] : 0;
      
      if ($init && $type == 'backup') {
        $this->session->data['obue_table'] = '';
        $this->session->data['obue_processed'] = '';
      }
      
      if ($init and $filter_start) {
        $config['start'] = $filter_start;
        
      }
      
      if (defined('GKD_CRON')) {
        $config['limit'] = 9999999999;
      } else {
        $config['limit'] = 200;
      
        if ((int) $this->config->get('gkd_impexp_batch_exp') > 0) {
          $config['limit'] = (int) $this->config->get('gkd_impexp_batch_exp');
        }
      }

      if ($filter_limit) {
        //$total_items = ($total_items > $filter_limit) ? $filter_limit : $total_items;
        $total_items = ($total_items > $filter_start + $filter_limit) ? $filter_start + $filter_limit : $total_items;
        
        if (($config['start'] + $config['limit'] - $filter_start) > $filter_limit) {
          $config['limit'] = $filter_limit - ($config['start'] - $filter_start);
          //$config['limit'] = ($config['start'] + $filter_limit) - $filter_start;
        }
        // if (($filter_start + $config['limit']) > $filter_limit) {
          // $config['limit'] = ($config['start'] + $filter_limit) - $filter_start;
        // }
        
      }
      
      $fh = $processor->getFile($filepath, $init);
      
      $config['init'] = $init;
      
      if ($init) {
        $processor->writeHeader($fh, $config);
      }
      
      $items_processed = $processor->writeBody($fh, $config);
      
      $processed = $config['start'] + $config['limit'];
      //$processed = $config['start'] + $items_processed; //issue with product options by row
      
      if ($processed > $total_items) {
        $processed = $total_items;
      }
      
      if ($processed >= $total_items) {
        $processor->writeFooter($fh);
      }
      
      $processor->closeFile($fh);
      
      if ($total_items == 0 || !$items_processed) {
        $progress = 100;
      } else {
        $progress = floor(($processed / $total_items) * 100);
      }
    
      if (defined('GKD_CRON')) {
        if (isset($this->request->get['email'])) {
          if (version_compare(VERSION, '4', '>=')) {
            $mail_option = [
              'parameter'     => $this->config->get('config_mail_parameter'),
              'smtp_hostname' => $this->config->get('config_mail_smtp_hostname'),
              'smtp_username' => $this->config->get('config_mail_smtp_username'),
              'smtp_password' => html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8'),
              'smtp_port'     => $this->config->get('config_mail_smtp_port'),
              'smtp_timeout'  => $this->config->get('config_mail_smtp_timeout')
            ];
            
            $mail = new \Opencart\System\Library\Mail($this->config->get('config_mail_engine'), $mail_option);
          } else {
            $mail = new Mail();
            $mail->protocol = $this->config->get('config_mail_protocol');
            $mail->parameter = $this->config->get('config_mail_parameter');
            $mail->smtp_hostname = $this->config->get('config_mail_smtp_hostname');
            $mail->smtp_username = $this->config->get('config_mail_smtp_username');
            $mail->smtp_password = html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8');
            $mail->smtp_port = $this->config->get('config_mail_smtp_port');
            $mail->smtp_timeout = $this->config->get('config_mail_smtp_timeout');
          }
          
          $mail->setTo($this->request->get['email']);
          $mail->setFrom($this->config->get('config_email'));
          $mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
          $mail->setSubject('Export '.$type);
          $mail->setText('Export '.$type.' - '.date('d/m/Y'));
          $mail->addAttachment($filepath);
          $mail->send();
          echo 'Process complete - email sent to ' . $this->request->get['email'];
          $this->saveExportRunLog($config, 'completed', 'cron', $processed, $total_items, $type . '.' . $format);
        } else {
          if (!empty($this->request->get['filename'])) {
            $filename = $this->request->get['filename'];
            //$filename = preg_replace('/[^\w\s\d\-_~\.\/]+/', '-', $this->request->get['filename'] ); // allow to change folder
            $filename = preg_replace('/[^\w\s\d\-_~\.]+/', '-', $this->request->get['filename'] );
          } else {
            $filename = $type.'-'.date('Y-m-d-H-i').'.'.$data['format'];
          }
          
          if (!empty($this->request->get['folder'])) {
            $folder = preg_replace('/[^\w\s\d\-_~\.\/]+/', '-', $this->request->get['folder'] );
            $folder = str_replace('../', '', $folder);
          } else {
            $folder = 'export';
          }
          
          if (!is_dir(DIR_CATALOG.'../'.$folder)) {
            mkdir(DIR_CATALOG.'../'.$folder, 0755, true);
          }
          
          $final_file = realpath(DIR_CATALOG.'../'.$folder).'/'.$filename;
          
          if (!is_writable(DIR_CATALOG.'../'.$folder)) {
            echo realpath(DIR_CATALOG.'../'.$folder). ' is not writable, make sure to set sufficient rights on this folder.'; die;
          }
          
          rename($filepath, $final_file);
          echo 'Process complete - file saved as ' . $final_file;
          $this->tool->cron_log('✔️ Process complete - Exported ' . $processed . ' items - File saved as ' . $final_file . PHP_EOL);
          $this->saveExportRunLog($config, 'completed', 'cron', $processed, $total_items, $final_file);
        }
        
        die;
      }

      $export_finished = (($processed >= $total_items) || !$items_processed);

      if ($export_finished) {
        $this->saveExportRunLog($config, 'completed', 'admin', $processed, $total_items, $type . '.' . $format);
      }
      
      header('Content-type: application/json');
      echo json_encode(array(
        'success'=> 1,
        'processed' => $processed,
        'progress' => $progress,
        'finished' => $export_finished,
        'file' => $type . '.' . $format,
        //'mem' => memory_get_usage()
      ));
      
      exit;
    } /*
    else {
      $config['start'] = 0;
      $config['limit'] = 99999999;
    
      $fh = fopen($this->temp_file, 'w');
      
      $processor->writeHeader($fh, $config);
      $processor->writeBody($fh, $config, $params);
      $processor->writeFooter($fh);
      
      fclose($fh);
    
      //rename($this->temp_file, $this->final_file);
      
      $this->display();
    }
    */
	}
  
  public function get_export() {
    $file = DIR_CACHE . 'export/' . str_replace('..', '', $this->request->get['file']);
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    
    /*
    if ($ext == 'csv') {
      header('Content-type: text/csv');
    } else {
      header('Content-Type: application/'.$ext);
    }
    */
    
    header('Content-Type: application/octet-stream');
    
    header('Content-disposition: attachment; filename="' . basename($file) . '"');
    
    header('Cache-Control: must-revalidate');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
  }
  
	protected static function array_filter_recursive($array) {
    foreach ($array as &$value) {
      if (is_array($value)) {
        $value = self::array_filter_recursive($value);
      }
    }
   
    return array_filter($array, 'self::filter_condition');
  }
  
  protected static function filter_condition($item) {
    return is_array($item) || strlen($item);
  }
  
  private $report_email = '';
  
  public function cron($params = '') {
    // reset session data
    $this->session->data['obui_init_done'] = false;
    unset($this->session->data['obui_import_log_saved']);
    unset($this->session->data['obui_export_log_saved']);
    $this->session->data['obui_import_start_time'] = time();
    $this->session->data['obui_export_start_time'] = time();
    
    $this->session->data['obui_current_line'] = 0;
    
    $this->session->data['obui_processedId'] = array();
    
    $this->session->data['obui_processed_ids'] = array();
    
    $this->session->data['obui_errors'] = array();
    
    $this->session->data['obui_log'] = array();
    
    $this->session->data['obui_xfn_latest_value'] = array();
    
    $this->session->data['obui_processed'] = array(
      'processed' => 0,
      'inserted' => 0,
      'updated' => 0,
      'disabled' => 0,
      'deleted' => 0,
      'skipped' => 0,
      'error' => 0,
    );
    
    $this->session->data['obui_progress'] = 0;
    $this->session->data['obui_last_position'] = 0;
    
    $this->tool->cron_log(PHP_EOL . '##### Cron Request - ' . (isset($this->request->get['export']) ? 'EXPORT' : 'IMPORT') . ' - ' . $this->request->get['profile'] . ' - ' . date('d/m/Y H:i:s') . ' #####'.PHP_EOL, 'summary');
    $this->report_email .= '##### Cron Request - ' . (isset($this->request->get['export']) ? 'EXPORT' : 'IMPORT') . ' - ' . date('d/m/Y H:i:s') . ' #####'.PHP_EOL;
    
    // basic checks
    if (!isset($this->request->get['k'])) {
      $this->tool->cron_log('⚠️ Missing secure key parameter.', 'error');
      echo 'Invalid feed format, check logs for details';
      die;
    }
    
    if ($_GET['k'] !== $this->config->get(self::PREFIX.'_cron_key')) {
      $this->tool->cron_log('⚠️ Incorrect secure key, process aborted - Input key:' . $_GET['k'], 'error');
      echo 'Invalid feed format, check logs for details';
      die;
    }
    
    if (!isset($this->request->get['type'])) {
      $this->request->get['type'] = 'product';
    }
    
    if (empty($this->request->get['export']) && !in_array($this->request->get['type'], $this->import_types)) {
      $this->tool->cron_log('⚠️ Incorrect type.', 'error');
      echo 'Invalid feed format, check logs for details';
      die;
    } else if (!empty($this->request->get['export']) && !in_array($this->request->get['type'], $this->export_types)) {
      $this->tool->cron_log('⚠️ Incorrect type.', 'error');
      echo 'Invalid feed format, check logs for details';
      die;
    }
    /*
    if (isset($this->request->get['label'])) {
      $this->request->post['import_label'] = $this->request->get['label'];
    } else {
      $this->request->post['import_label'] = $this->config->get('gkd_impexp_default_label');
    }
    
    $this->request->post['import_label'] = str_replace(array('[profile]', '[day]', '[month]', '[year]'), array(!empty($this->request->get['profile'])?$this->request->get['profile']:'Import', date('d'), date('m'), date('Y')), $this->request->post['import_label']);
    */
    
    if (isset($this->request->get['export'])) {
      $this->request->get['start'] = 'init';
      
      if (!isset($this->request->get['profile'])) {
       $defaults = array(
         'export_format' => 'csv',
         'export_type' => $this->request->get['type'],
         'filter_language' => '',
         'filter_store' => '',
         'filter_category' => array(),
         'filter_manufacturer' => array(),
         'param_image_path' => '',
       );
       
       
       $this->request->post = array_merge($defaults, $this->request->get);
      } else {
        if (is_file(self::$EXPORT_PROFILE_PATH . $this->request->get['type'] . '/' . $_GET['profile'] . '.cfg')) {
          $this->request->post = include self::$EXPORT_PROFILE_PATH . $this->request->get['type'] . '/' . $_GET['profile'] . '.cfg';
        } else {
          $this->tool->cron_log('⚠️ Profile not found: '.self::$EXPORT_PROFILE_PATH . $this->request->get['type'] . '/' . $_GET['profile'] . '.cfg', 'error');
          die('⚠️ Profile not found: '.self::$EXPORT_PROFILE_PATH . $this->request->get['type'] . '/' . $_GET['profile'] . '.cfg');
        }
      }
      
      if ($this->request->get['type'] == 'backup') {
        $this->request->post['export_format'] = 'sql';
      }
      
      $this->process_export();
    } else {
      if (!isset($this->request->get['profile'])) {
        $this->tool->cron_log('⚠️ Missing profile parameter.', 'error');
        echo '⚠️ Invalid feed format, check logs for details';
        die;
      }
      
      $this->process();
    }
  }
  
  function readLogFile($filename, $lines, $revers = false){
    $offset = -1;
    $c = '';
    $read = '';
    $i = 0;
    $fp = @fopen($filename, "r");
    
    while( $lines && fseek($fp, $offset, SEEK_END) >= 0 ) {
      $c = fgetc($fp);
      if($c == "\n" || $c == "\r"){
        $lines--;
        if( $revers ){
          $read[$i] = strrev($read[$i]);
          $i++;
        }
      }
      if( $revers ) $read[$i] .= $c;
      else $read .= $c;
      $offset--;
    }
    
    fclose ($fp);
    
    if($revers){
      if($read[$i] == "\n" || $read[$i] == "\r")
        array_pop($read);
      else $read[$i] = strrev($read[$i]);
      return implode('',$read);
    }
    
    return strrev(rtrim($read,"\n\r"));
  }

  private function getHeaderFileType($url) {
    $headers = @get_headers($url, true);
    
    if (!$headers) {
      return '';
    }
    
    $headers = array_combine(array_map('strtolower', array_keys($headers)), $headers);

    $filename = isset($headers['content-disposition']) ? strstr($headers['content-disposition'], "=") : '';
    $filename = trim($filename, "=\"'");
    
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
  }
  
  /*
  private function downloadFile($url) {
    $filetype = strtolower(pathinfo($url, PATHINFO_EXTENSION));
    
    if (!in_array($filetype, array('csv', 'xml', 'xls', 'xlsx', 'json', 'ods'))) {
      $headers = get_headers($url, true);
      $headers = array_combine(array_map('strtolower', array_keys($headers)), $headers);

      $filename = isset($headers['content-disposition']) ? strstr($headers['content-disposition'], "=") : null ;
      $filename = trim($filename, "=\"'");
      
      $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
      $filename = strtolower(pathinfo($filename, PATHINFO_FILENAME));
      
      if (!in_array($filetype, array('csv', 'xml', 'xls', 'xlsx', 'json', 'ods'))) {
        die('Incorrect file type');
      }
    }
    
    if (!file_exists(DIR_CACHE . 'universal_import')) {
      mkdir(DIR_CACHE . 'universal_import', 0755, true);
    }
    
    if (isset($filename)) {
      $cacheFilename = DIR_CACHE . 'universal_import/'.$filename.'-'.time().'.'.$filetype;
    } else {
      $cacheFilename = DIR_CACHE . 'universal_import/download-'.time().'.'.$filetype;
    }
    
    $remoteFile = fopen($url, 'rb');

    if ($remoteFile) {
      $cacheFile = fopen($cacheFilename, 'wb');
      
      if ($cacheFile) {
        while (!feof($remoteFile)) {
          fwrite($cacheFile, fread($remoteFile, 1024 * 8), 1024 * 8);
        }
      }
    }
    
    if ($remoteFile) {
      fclose($remoteFile);
    }
    
    if ($cacheFile) {
      fclose($cacheFile);
    }
    
    return pathinfo($cacheFilename, PATHINFO_BASENAME);
  }
  */

  public function loadAPI($config, $import_file) {
    $debug = false;
    
    if (empty($config['import_auth_url']) && empty($config['import_file'])) {
      return;
    }
    
    if (!empty($config['import_auth']) && is_string($config['import_auth']) && strpos($config['import_auth'], 'DEBUG') !== false) {
      $debug = true;
    }
      
    if (true) {
      $authorization = false;
      
      if (!empty($config['import_auth_url'])) {
        try {
          $auth = $this->tool->callAPI($config['import_auth_url'], $config['import_auth'], $debug, false, false, 'POST');
        } catch (Exception $e) {
          echo json_encode(array('file_error' => $e->getMessage()));
          die;
        }
        
        $res = $authRes = json_decode($auth);
        
        $authorization = html_entity_decode($config['import_auth'], ENT_QUOTES, 'UTF-8');
        
        if (isset($authRes->token) && strpos($config['import_file'], 'H:Authorization') === false) {
          $authorization = array('auth' => 'Authorization: Bearer ' . $authRes->token);
        } else if (isset($authRes->access_token) && strpos($config['import_file'], 'H:Authorization') === false) {
          $authorization = array('auth' => 'Authorization: Bearer ' . $authRes->access_token);
          
          //$config['import_file'] = $config['import_file'] . '?access_token=' . $authRes->access_token;
        } else  if (strpos($config['import_file'], 'H:Authorization') === false) {
          $authorization = array('auth' => 'Authorization: Bearer ' . $auth);
        }
      } else {
        $authorization = html_entity_decode($config['import_auth'], ENT_QUOTES, 'UTF-8');
      }
      
      if (preg_match('#\[SOAP\](.+)\[/SOAP\]#s', $config['import_file'], $isSoap)) {
        if (!empty($isSoap[1])) {
          $authorization = 'SOAP|'.trim($isSoap[1]);
          $config['import_file'] = trim(str_replace($isSoap[0], '', $config['import_file']));
        }
      }
      
      if (preg_match('/\{auto_next_page:?(\d+)?\}/', $config['import_file'], $autoNextPage)) {
        if (!isset($this->session->data['obui_current_page'])) {
          $this->session->data['obui_current_page'] = 0;
        }
        
        $this->session->data['obui_current_line'] = 0;
        $this->session->data['obui_current_page']++;
        
        $config['import_file'] = str_replace($autoNextPage[0], $this->session->data['obui_current_page'], $config['import_file']);
      }
      
      $commands = explode("\n", html_entity_decode($config['import_file']));
      
      $fileUrl = array_pop($commands);
      
      $params = $headers = array();
      
      $method = 'GET';
      
      $currentApiUrl = '';
      foreach ($commands as $k => $apiUrl) {
        $apiUrl = trim($apiUrl);
        
        if (substr($apiUrl, 0, 4) == 'http') {
          $currentApiUrl = $apiUrl;
          try {
            $res = $this->tool->callAPI($apiUrl, $authorization, $debug, false, false, $method, $params, $headers);
          } catch (Exception $e) {
            echo json_encode(array('file_error' => $e->getMessage()));
            die;
          }
          
          $rawRes = $res;
          $res = json_decode($rawRes);
        } else if (substr($apiUrl, 0, 10) == '>AUTO_NEXT') {
          if (!empty($this->session->data['obui_next_page_path'])) {
            $autoNextParams = explode('|', $apiUrl);
            
            if (isset($autoNextParams[2])) {
              $this->session->data['obui_next_page_base'] = $autoNextParams[2];
              $fileUrl = $autoNextParams[2].$this->session->data['obui_next_page_path'];
            } else {
              $fileUrl = $this->session->data['obui_next_page_path'];
            }
            
          } else {
            $this->session->data['obui_next_page'] = 'next';
            $this->session->data['obui_next_page_base'] = $fileUrl;
            
            $autoNextParams = explode('|', $apiUrl);
            
            if (isset($autoNextParams[2])) {
              $this->session->data['obui_next_page_base'] = $autoNextParams[2];
            }
            
            if (isset($autoNextParams[1])) {
              $this->session->data['obui_next_page'] = $autoNextParams[1];
            }
          }
          
        } else {
          $runCycle = true;
          
          while ($runCycle) {
            $runCycle = false;
            
            if (isset($reloadCallApi)) {
              try {
                $res = $this->tool->callAPI($currentApiUrl, $authorization, $debug, false, false, $method, $params, $headers);
              } catch (Exception $e) {
                echo json_encode(array('file_error' => $e->getMessage()));
                die;
              }
              
              $res = json_decode($res);
            }
            
            foreach (explode('|', $apiUrl) as $command) {
              $command = explode(':', $command, 3);
              
              // Wait command is here, set cycle mode and wait, W param must be set before C param
              if (isset($command[0]) && $command[0] == 'W') {
                $runCycle = $reloadCallApi = true;
                
                if (isset($command[1])) {
                  sleep((int) $command[1]);
                } else {
                  sleep(10);
                }
              
              // Set Method
              } else if (isset($command[0]) && $command[0] == 'CLEAR_AUTH') {
                $authorization = '';
              } else if (isset($command[0]) && $command[0] == 'METHOD') {
                $method = $command[1];
                
                if ($debug) {
                  print_r('Set method:' . $command[1]);
                }
              
              // Set auth bearer
              } else if (isset($command[0]) && $command[0] == 'BEARER') {
                if (!empty($command[1])) {
                  $authorization = array('auth' => 'Authorization: Bearer ' . $res->{$command[1]});
                  
                  if ($debug) {
                    print_r('🔐 Set Authorization bearer:' . $command[1]);
                  }
                }
                
              // Set headers
              } else if (isset($command[0]) && $command[0] == 'H') {
                if (isset($command[2]) && preg_match_all('/\{(.+?)\}/', $command[2], $commandParams)) {
                  foreach ($commandParams[1] as $commandParamKey => $commandParam) {
                    if (isset($res->{$commandParam})) {
                      $command[2] = str_replace('{'.$commandParam.'}', $res->{$commandParam}, $command[2]);
                    }
                  }
                  
                  $headers[] = $command[1] . ': ' . $command[2];
                } else if (isset($command[2]) && isset($res->{$command[2]})) {
                  $headers[] = $command[1] . ': ' . $res->{$command[2]};
                } else if (isset($command[1]) && isset($command[2])) {
                  $headers[] = $command[1] . ': ' . $command[2];
                }
                
              // Check condition
              } else if (isset($command[0]) && $command[0] == 'C') {
                // if we are in cycle and condition is ok then continue
                if ($runCycle) {
                  if (isset($command[1]) && isset($res->{$command[1]}) && $res->{$command[1]} == $command[2]) {
                    $runCycle = false;
                  }
                // if we are not in cycle and condition is not ok then send error message
                } else if (!isset($command[1]) || !isset($res->{$command[1]}) || $res->{$command[1]} != $command[2]) {
                  sleep(1);
                  header('Content-type: application/json');
                  echo json_encode(array('file_error' => $this->language->get('error_curl_condition')));
                  die;
                }
              
              // Set sarameters
              } else if (isset($command[0]) && $command[0] == 'P') {
                if (isset($command[2]) && isset($res->{$command[2]})) {
                  $params[$command[1]] = $res->{$command[2]};
                  
                  if ($debug) {
                    print_r('Add parameter:' . $command[1] . ' > ' . $res->{$command[2]});
                  }
                } else if (isset($res->{$command[1]})) {
                  $params[$command[1]] = $res->{$command[1]};
                  
                  if ($debug) {
                    print_r('Add parameter:' . $command[1] . ' > ' . $res->{$command[1]});
                  }
                } else if (isset($command[2])) {
                  $params[$command[1]] = $command[2];
                  
                  if ($debug) {
                    print_r('Add parameter:' . $command[1] . ' > ' . $command[2]);
                  }
                }
              }
            }
          }
          
          usleep(500000); // 1/2 second
        }
      }
      
      // replace args
      if (isset($res) && (is_array($res) || is_object($res))) {
        foreach ($res as $k => $v) {
          if (is_scalar($v)) {
            $fileUrl = str_replace('{'.$k.'}', $v, $fileUrl);
          }
        }
      }
      
      if ($fileUrl == '>LOAD_URL') {
        if (!empty($rawRes) && is_string($rawRes) && substr($rawRes, 0, 4) == 'http') {
          $authorization = '';
          $fileUrl = $rawRes;
        } else {
          sleep(1);
          header('Content-type: application/json');
          echo json_encode(array('file_error' => 'URL not found in result query'));
          die;
        }
      }
      
      if (preg_match('/\{hmac\|(\w+)\|(.+?)\|(\w+)\}/', $fileUrl, $hmac)) {
        $fileUrl = str_replace($hmac[0], hash_hmac($hmac[1], $hmac[2], $hmac[3]), $fileUrl);
      }
      
      if (preg_match('/\{auto_next_page:?(\d+)?\}/', $fileUrl, $autoNextPage)) {
        if (!isset($this->session->data['obui_current_page'])) {
          $this->session->data['obui_current_page'] = 0;
        }
        
        $this->session->data['obui_current_line'] = 0;
        $this->session->data['obui_current_page']++;
        
        $fileUrl = str_replace($autoNextPage[0], $this->session->data['obui_current_page'], $fileUrl);
      }
      
      $this->session->data['obui_init_done'] = true;
      
      $this->tool->log(array(
        'row' => '',
        'status' => 'info',
        'title' => '',
        'msg' => 'Load next page: ' . $fileUrl,
      ));
      
      // final command must be file download
      try {
        $res = $this->tool->callAPI($fileUrl, $authorization, $debug, $import_file, false, $method, $params, $headers);
      } catch (Exception $e) {
        echo json_encode(array('file_error' => $e->getMessage()));
        die;
      }
      
      $compression = $data['compression'] = strtolower(pathinfo($this->session->data['univimport_temp_file'], PATHINFO_EXTENSION));
      
      $zipPath = '';
      
      if (in_array($compression, array('gz', 'bz2', 'zip'))) {
        switch ($compression) {
          case 'gz': $compStream = 'compress.zlib://'; break;
          case 'bz2': $compStream = 'compress.bzip2://'; break;
          case 'zip': $compStream = 'zip://'; $zipPath = '#'.pathinfo($this->session->data['univimport_temp_file'], PATHINFO_FILENAME); break;
          default: $compStream = ''; break;
        }
        
        if ($compStream) {
          $extractedFile = DIR_CACHE.'universal_import/' . pathinfo($import_file, PATHINFO_FILENAME);
          
          if (is_numeric(str_replace('#', '', $zipPath))) {
            $getFileIndex = str_replace('#', '', $zipPath);
            
            $zip = new ZipArchive;
          
            if ($zip->open($import_file)) {
              $zipPath = '#'.$zip->getNameIndex($getFileIndex);
              $zip->close();  
            } else {
              // error cannot open zip
            }
          }
          
          copy($compStream . $import_file . $zipPath, $extractedFile);
          $this->session->data['univimport_temp_file'] = $import_file = $extractedFile;
        }
        
        if (isset($filetype) && $filetype == $compression) {
          $filetype = $data['filetype'] = strtolower(pathinfo(pathinfo($config['import_file'], PATHINFO_FILENAME), PATHINFO_EXTENSION));
        }
      }
    } else {
      try {
        $res = $this->tool->callAPI($config['import_file'], html_entity_decode($config['import_auth'], $debug, ENT_QUOTES, 'UTF-8'), $import_file);
      } catch (Exception $e) {
        echo json_encode(array('file_error' => $e->getMessage()));
        die;
      }
    }
  }
  
  public function save_cli_log() {
    $file = DIR_LOGS.'universal_import_cron.log';
    header('Content-Description: File Transfer');
    header('Content-Disposition: attachment; filename=universal_import_cron.log');
    header('Content-Type: text/plain');
    header('Cache-Control: must-revalidate');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
  }
  
	protected function validate() {
		if (!$this->user->hasPermission('modify', self::$LINK)) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		if (!$this->error) {
			return true;
		} else {
      $this->session->data['error'] = $this->error['warning'];
			return false;
		}	
	}
  
  public function import_history() {
    $this->load->language(self::$LINK);

    $json = [];

    if (!$this->user->hasPermission('access', self::$LINK)) {
      $json['error'] = $this->language->get('error_permission');
    } else {
      $this->load->model(self::$EXT_PATH . 'gkd_import/log');

      $page = !empty($this->request->get['page']) ? (int)$this->request->get['page'] : 1;
      $limit = 20;
      $start = ($page - 1) * $limit;

      $filter = [
        'filter_operation'   => $this->request->get['filter_operation'] ?? '',
        'filter_import_type' => $this->request->get['filter_import_type'] ?? '',
        'filter_status'      => $this->request->get['filter_status'] ?? '',
        'filter_username'    => $this->request->get['filter_username'] ?? '',
        'filter_date_start'  => $this->request->get['filter_date_start'] ?? '',
        'filter_date_end'    => $this->request->get['filter_date_end'] ?? '',
      ];

      $logModel = $this->{self::$MODEL_PATH . 'gkd_import_log'};
      $total = $logModel->getTotalLogs($filter);
      $logs = $logModel->getLogs($filter, $start, $limit);

      $rows = [];

      foreach ($logs as $log) {
        $status_key = 'text_import_log_status_' . $log['status'];
        $status_label = $this->language->get($status_key);
        if ($status_label === $status_key) {
          $status_label = ucfirst(str_replace('_', ' ', $log['status']));
        }

        $type_key = 'text_type_' . $log['import_type'];
        $type_label = $this->language->get($type_key);
        if ($type_label === $type_key) {
          $type_label = $log['import_type'];
        }

        $operation = !empty($log['operation']) ? $log['operation'] : 'import';
        $operation_key = 'text_activity_operation_' . $operation;
        $operation_label = $this->language->get($operation_key);
        if ($operation_label === $operation_key) {
          $operation_label = ucfirst($operation);
        }

        $rows[] = [
          'universal_import_log_id' => $log['universal_import_log_id'],
          'date_added'              => $log['date_added'],
          'username'                => $log['username'] ?: '-',
          'trigger_type'            => $log['trigger_type'],
          'operation'               => $operation,
          'operation_label'         => $operation_label,
          'import_type'             => $type_label,
          'export_format'           => $log['export_format'] ?? '',
          'profile'                 => $log['profile'] ?: '-',
          'import_label'            => $log['import_label'] ?: '-',
          'status'                  => $status_label,
          'status_code'             => $log['status'],
          'simulation'              => (bool)$log['simulation'],
          'total_rows'              => (int)$log['total_rows'],
          'processed'               => (int)$log['processed'],
          'inserted'                => (int)$log['inserted'],
          'updated'                 => (int)$log['updated'],
          'deleted'                 => (int)$log['deleted'],
          'disabled'                => (int)$log['disabled'],
          'skipped'                 => (int)$log['skipped'],
          'error_count'             => (int)$log['error_count'],
          'duration_seconds'      => (int)$log['duration_seconds'],
          'import_file'             => $log['import_file'],
        ];
      }

      $json['logs'] = $rows;
      $json['pagination'] = [
        'page'  => $page,
        'pages' => $limit > 0 ? (int)ceil($total / $limit) : 1,
        'total' => $total,
      ];
    }

    $this->response->addHeader('Content-Type: application/json');
    $this->response->setOutput(json_encode($json));
  }

  protected function saveImportRunLog(array $config, string $status, string $trigger_type = 'admin'): void {
    $processed = !empty($this->session->data['obui_processed']) && is_array($this->session->data['obui_processed'])
      ? $this->session->data['obui_processed']
      : [];

    $import_file = '';

    if (!empty($config['orig_import_file'])) {
      $import_file = $config['orig_import_file'];
    } elseif (!empty($config['import_file'])) {
      $import_file = $config['import_file'];
    }

    $this->saveActivityRunLog('import', $config, $status, $trigger_type, [
      'import_type'  => $config['import_type'] ?? '',
      'import_file'  => $import_file,
      'import_label' => $config['import_label'] ?? ($this->request->post['import_label'] ?? ''),
      'simulation'   => !empty($config['simulation']),
      'total_rows'   => (int)($config['summary']['total_rows'] ?? ($this->session->data['obui_total_rows'] ?? 0)),
      'processed'    => (int)($processed['processed'] ?? 0),
      'inserted'     => (int)($processed['inserted'] ?? 0),
      'updated'      => (int)($processed['updated'] ?? 0),
      'deleted'      => (int)($processed['deleted'] ?? 0),
      'disabled'     => (int)($processed['disabled'] ?? 0),
      'skipped'      => (int)($processed['skipped'] ?? 0),
      'error_count'  => (int)($processed['error'] ?? 0),
    ], 'obui_import_log_saved', 'obui_import_start_time');
  }

  protected function saveExportRunLog(array $config, string $status, string $trigger_type = 'admin', int $exported = 0, int $total_items = 0, string $output_file = ''): void {
    $profile = '';

    if (!empty($config['export_profile'])) {
      $profile = $config['export_profile'];
    } elseif (!empty($this->request->get['profile'])) {
      $profile = $this->request->get['profile'];
    }

    $type = $config['export_type'] ?? '';
    $format = $config['export_format'] ?? '';

    if ($output_file === '' && $type && $format) {
      $output_file = $type . '.' . $format;
    }

    $this->saveActivityRunLog('export', $config, $status, $trigger_type, [
      'import_type'    => $type,
      'export_format'  => $format,
      'profile'        => $profile,
      'import_file'    => $output_file,
      'total_rows'     => $total_items,
      'processed'      => $exported,
      'inserted'       => 0,
      'updated'        => 0,
      'deleted'        => 0,
      'disabled'       => 0,
      'skipped'        => 0,
      'error_count'    => 0,
      'simulation'     => false,
    ], 'obui_export_log_saved', 'obui_export_start_time');
  }

  protected function saveActivityRunLog(string $operation, array $config, string $status, string $trigger_type, array $stats, string $saved_session_key, string $start_session_key): void {
    if (!empty($this->session->data[$saved_session_key])) {
      return;
    }

    $this->load->model(self::$EXT_PATH . 'gkd_import/log');
    $logModel = $this->{self::$MODEL_PATH . 'gkd_import_log'};

    $actor = $this->resolveActivityActor($trigger_type, $operation);

    $profile = $stats['profile'] ?? '';

    if ($profile === '') {
      if (!empty($config['profile'])) {
        $profile = $config['profile'];
      } elseif (!empty($this->request->get['profile'])) {
        $profile = $this->request->get['profile'];
      }
    }

    $start_time = !empty($this->session->data[$start_session_key])
      ? (int)$this->session->data[$start_session_key]
      : time();

    $logModel->addLog(array_merge([
      'user_id'          => $actor['user_id'],
      'username'         => $actor['username'],
      'trigger_type'     => $trigger_type,
      'operation'        => $operation,
      'profile'          => $profile,
      'status'           => $status,
      'duration_seconds' => max(0, time() - $start_time),
      'ip'               => $this->request->server['REMOTE_ADDR'] ?? '',
    ], $stats));

    $this->session->data[$saved_session_key] = true;
  }

  protected function resolveActivityActor(string $trigger_type, string $operation): array {
    $user_id = 0;
    $username = '';

    if ($trigger_type === 'cron') {
      $username = 'Cron';

      if ($operation === 'import' && !empty($this->request->post['import_label'])) {
        $username = 'Cron (' . $this->request->post['import_label'] . ')';
      } elseif (!empty($this->request->get['label'])) {
        $username = 'Cron (' . $this->request->get['label'] . ')';
      }
    } elseif ($this->user->isLogged()) {
      $user_id = (int)$this->user->getId();
      $username = trim($this->user->getUserName());

      if ($username === '') {
        $username = trim($this->user->getFirstName() . ' ' . $this->user->getLastName());
      }
    }

    return ['user_id' => $user_id, 'username' => $username];
  }

  protected function resolveImportLogStatus(array $config, $logs): string {
    if (!empty($config['simulation'])) {
      return 'simulation';
    }

    if ($logs === false) {
      return 'failed';
    }

    if (!empty($this->session->data['obui_processed']['error'])) {
      return 'completed_with_errors';
    }

    return 'completed';
  }

  public function db_tables() {
    $this->load->model(self::$EXT_PATH . 'gkd_import/log');
    $this->{self::$MODEL_PATH . 'gkd_import_log'}->ensureTable();

    if (!$this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "product` LIKE 'import_batch'")->row) {
      $this->db->query("SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY'");
      $this->db->query("ALTER TABLE `" . DB_PREFIX . "product` ADD `import_batch` VARCHAR(64) NULL");
    }
    if (!$this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "category` LIKE 'code'")->row) {
      $this->db->query("SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY'");
      $this->db->query("ALTER TABLE `" . DB_PREFIX . "category` ADD `code` VARCHAR(64) NULL");
    }
  }
  
  public function install($redir = false) {
    // rights
    $this->load->model('user/user_group');
    
    $this->model_user_user_group->addPermission(version_compare(VERSION, '2.0.2', '>=') ? $this->user->getGroupId() : 1, 'access', 'module/' . self::MODULE);
    $this->model_user_user_group->addPermission(version_compare(VERSION, '2.0.2', '>=') ? $this->user->getGroupId() : 1, 'modify', 'module/' . self::MODULE);
    
    // settings
		$this->load->model('setting/setting');
		/*
		$this->load->model('localisation/language');
		$languages = $this->model_localisation_language->getLanguages();
		
		$ml_settings = array();
		foreach($languages as $language)
		{
			$ml_settings['pdf_invoice_filename_'.$language['language_id']] = 'Invoice';
		}
    */
		 
		$this->model_setting_setting->editSetting(self::PREFIX, array(
			'gkd_impexp_cron_key' => 'cron_secure_key',
			'gkd_impexp_cron_log' => 'all',
    ));
    
    if ($redir || !empty($this->request->get['redir'])) {
      if (version_compare(VERSION, '2', '>=')) {
				$this->response->redirect($this->url->link('module/'.self::MODULE, $this->token, 'SSL'));
			} else {
				$this->redirect($this->url->link('module/'.self::MODULE, $this->token, 'SSL'));
			}
    }
	}
}