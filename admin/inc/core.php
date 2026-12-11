<?php if(!defined('ADM'))exit;
/* Shared helpers for the admin backend */
date_default_timezone_set('Africa/Nairobi');

const LOW_STOCK=5;
const STATUSES=['pending','confirmed','out_for_delivery','ready_for_collection','completed','cancelled'];
const PAY_STATUSES=['unpaid','paid'];
const STATUS_LABEL=['pending'=>'Pending','confirmed'=>'Confirmed','out_for_delivery'=>'Out for delivery','ready_for_collection'=>'Ready for collection','completed'=>'Completed','cancelled'=>'Cancelled'];
const STATUS_TONE=['pending'=>'amber','confirmed'=>'blue','out_for_delivery'=>'violet','ready_for_collection'=>'teal','completed'=>'green','cancelled'=>'red'];
const METHOD_LABEL=['whatsapp'=>'WhatsApp order','delivery'=>'Delivery','collection'=>'Store collection','cod'=>'Cash on collection'];

/* Ensure the optional tables exist (safe on every request, like catcol()) */
function ensureSchema(){
 try{q("SELECT k FROM settings LIMIT 1");}
 catch(Exception $e){try{db()->exec("CREATE TABLE IF NOT EXISTS settings(k VARCHAR(80) PRIMARY KEY,v TEXT)");}catch(Exception $x){}}
}
function saveSetting($k,$v){$db=db();$db->beginTransaction();try{q("DELETE FROM settings WHERE k=?",[$k]);q("INSERT INTO settings(k,v) VALUES(?,?)",[$k,(string)$v]);$db->commit();}catch(Exception $e){$db->rollBack();throw $e;}}

/* ---------- small utilities ---------- */
function redir($u){header('Location: '.$u);exit;}
function aflash($m,$t='ok'){$_SESSION['af']=[$m,$t];}
function aflashGet(){$f=$_SESSION['af']??null;unset($_SESSION['af']);return $f;}
function qs(array $over=[],array $drop=[]){$g=$_GET;foreach($drop as $d)unset($g[$d]);foreach($over as $k=>$v){if($v===null||$v==='')unset($g[$k]);else $g[$k]=$v;}return '?'.http_build_query($g);}
function fdate($t,$f='d M Y, H:i'){return $t?date($f,strtotime($t)):'';}
function ago($t){$d=time()-strtotime($t);if($d<60)return 'just now';if($d<3600)return floor($d/60).' min ago';if($d<86400)return floor($d/3600).' h ago';if($d<86400*7)return floor($d/86400).' d ago';return date('d M Y',strtotime($t));}
function gint($k,$d=0){return isset($_GET[$k])&&$_GET[$k]!==''?(int)$_GET[$k]:$d;}
function gstr($k){return trim((string)($_GET[$k]??''));}
function gdate($k){$v=gstr($k);return preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)&&strtotime($v)?$v:'';}
function digits($p){return preg_replace('/\D+/','',(string)$p);}
function waNumber($p){$d=digits($p);if(strlen($d)===10&&$d[0]==='0')return '254'.substr($d,1);if(strlen($d)===9)return '254'.$d;return $d;}
function csvOut($name,array $head,array $rows){
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.$name.'-'.date('Ymd-His').'.csv"');
 $o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");fputcsv($o,$head);
 foreach($rows as $r){foreach($r as &$c){if(is_string($c)&&$c!==''&&strpbrk($c[0],"=+-@\t\r")!==false)$c="'".$c;}unset($c);fputcsv($o,$r);}
 fclose($o);exit;}

/* ---------- UI atoms ---------- */
function badge($t,$tone='gray',$dot=true){return '<span class="bd bd-'.$tone.'">'.($dot?'<i></i>':'').h($t).'</span>';}
function statusBadge($s){return badge(STATUS_LABEL[$s]??ucfirst(str_replace('_',' ',$s)),STATUS_TONE[$s]??'gray');}
function payBadge($s){return $s==='paid'?badge('Paid','green'):badge('Unpaid','amber');}
function stockBadge($n){$n=(int)$n;return $n<=0?badge('Out of stock','red'):($n>=STOCK_UNLIM?badge('In stock','green'):($n<=LOW_STOCK?badge('Low · '.$n,'amber'):badge($n.' in stock','green')));}
function pager($total,$per,$page){
 $pages=max(1,(int)ceil($total/$per));if($pages<2)return '';
 $o='<nav class="pg" aria-label="Pagination"><span class="pg-i">Page '.$page.' of '.$pages.' · '.number_format($total).' results</span><div>';
 $o.=$page>1?'<a class="btn-s" href="'.h(qs(['pg'=>$page-1])).'">'.ai('left').'<span>Prev</span></a>':'<span class="btn-s dis">'.ai('left').'<span>Prev</span></span>';
 $last=0;foreach(array_values(array_unique(array_filter([1,$page-1,$page,$page+1,$pages],fn($x)=>$x>=1&&$x<=$pages))) as $n){if($n-$last>1)$o.='<span class="pg-d">…</span>';$o.='<a class="pgn'.($n==$page?' on':'').'" href="'.h(qs(['pg'=>$n])).'">'.$n.'</a>';$last=$n;}
 $o.=$page<$pages?'<a class="btn-s" href="'.h(qs(['pg'=>$page+1])).'"><span>Next</span>'.ai('right').'</a>':'<span class="btn-s dis"><span>Next</span>'.ai('right').'</span>';
 return $o.'</div></nav>';}
function empty_state($title,$text='',$cta=''){return '<div class="empty">'.ai('inbox').'<h4>'.h($title).'</h4>'.($text?'<p>'.h($text).'</p>':'').$cta.'</div>';}
function pageHead($title,$sub='',$actions=''){return '<div class="ph"><div><h1>'.h($title).'</h1>'.($sub?'<p>'.h($sub).'</p>':'').'</div>'.($actions?'<div class="ph-a">'.$actions.'</div>':'').'</div>';}
function opts(array $o,$sel=''){$s='';foreach($o as $k=>$l)$s.='<option value="'.h($k).'"'.((string)$k===(string)$sel?' selected':'').'>'.h($l).'</option>';return $s;}
function money0($n){return number_format((float)$n);}

/* ---------- icons (Lucide-style, stroke) ---------- */
function ai($n,$c=''){static $P=[
'dash'=>'<rect width="7" height="9" x="3" y="3" rx="1.5"/><rect width="7" height="5" x="14" y="3" rx="1.5"/><rect width="7" height="9" x="14" y="12" rx="1.5"/><rect width="7" height="5" x="3" y="16" rx="1.5"/>',
'orders'=>'<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8H8M16 12H8M12 16H8"/>',
'products'=>'<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',
'cats'=>'<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
'banners'=>'<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.09-3.09a2 2 0 0 0-2.82 0L6 21"/>',
'enq'=>'<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
'customers'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
'reports'=>'<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9M13 17V5M8 17v-3"/>',
'settings'=>'<line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/>',
'admins'=>'<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
'store'=>'<path d="M15 3h6v6M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
'logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>','x'=>'<path d="M18 6 6 18M6 6l12 12"/>',
'search'=>'<circle cx="11" cy="11" r="7.5"/><path d="m21 21-4.35-4.35"/>',
'plus'=>'<path d="M5 12h14M12 5v14"/>','filter'=>'<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>',
'edit'=>'<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
'trash'=>'<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/>',
'eye'=>'<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
'check'=>'<path d="M20 6 9 17l-5-5"/>','left'=>'<path d="m15 18-6-6 6-6"/>','right'=>'<path d="m9 18 6-6-6-6"/>','chev'=>'<path d="m6 9 6 6 6-6"/>',
'download'=>'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
'print'=>'<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/>',
'phone'=>'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
'brand'=>'<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
'contact'=>'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
'chat'=>'<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
'alert'=>'<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/>',
'up'=>'<path d="m5 12 7-7 7 7M12 19V5"/>','down'=>'<path d="m19 12-7 7-7-7M12 5v14"/>',
'cal'=>'<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
'inbox'=>'<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
'upload'=>'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
'chart'=>'<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="m19 9-5 5-4-4-3 3"/>',
'box'=>'<path d="M21 8v13H3V8M1 3h22v5H1zM10 12h4"/>',
'pulse'=>'<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
'link'=>'<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
'info'=>'<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
'truck'=>'<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2M15 18H9M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
];
 return '<svg class="ai '.$c.'" viewBox="0 0 24 24" aria-hidden="true">'.($P[$n]??'').'</svg>';}
