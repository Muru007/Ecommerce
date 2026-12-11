<?php if(!defined('ADM'))exit;
function mod_post(){
 if(isset($_POST['del'])){q("DELETE FROM enquiries WHERE id=?",[(int)$_POST['del']]);aflash('Enquiry deleted.');}
 elseif(isset($_POST['hid'])){q("UPDATE enquiries SET handled=1-handled WHERE id=?",[(int)$_POST['hid']]);aflash('Enquiry updated.');}
 redir(back('?p=enq'));
}
function mod_view(){
 $f=gstr('f');$w=[];$a=[];
 if($f==='open')$w[]='handled=0';elseif($f==='done')$w[]='handled=1';
 if($s=gstr('q')){$l='%'.str_replace(['%','_'],['\\%','\\_'],$s).'%';$w[]='(name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)';array_push($a,$l,$l,$l,$l);}
 $W=$w?' WHERE '.implode(' AND ',$w):'';$per=20;$pg=max(1,gint('pg',1));
 $total=(int)q("SELECT COUNT(*) FROM enquiries$W",$a)->fetchColumn();
 $rows=q("SELECT * FROM enquiries$W ORDER BY id DESC LIMIT $per OFFSET ".(($pg-1)*$per),$a)->fetchAll();
 $open=(int)q("SELECT COUNT(*) FROM enquiries WHERE handled=0")->fetchColumn();
 echo pageHead('Enquiries','Messages from the contact form. '.$open.' awaiting a reply.');
 echo '<div class="tabs"><a class="tab'.($f===''?' on':'').'" href="'.h(qs([],['f','pg'])).'">All</a><a class="tab'.($f==='open'?' on':'').'" href="'.h(qs(['f'=>'open'],['pg'])).'">Open <em>'.$open.'</em></a><a class="tab'.($f==='done'?' on':'').'" href="'.h(qs(['f'=>'done'],['pg'])).'">Handled</a></div>
 <form class="card toolbar" method="get"><input type="hidden" name="p" value="enq">'.($f?'<input type="hidden" name="f" value="'.h($f).'">':'').'<label class="srch">'.ai('search').'<input type="search" name="q" value="'.h(gstr('q')).'" placeholder="Search enquiries" aria-label="Search enquiries"></label><button class="btn btn-p btn-sm">Search</button></form>';
 if(!$rows){echo empty_state('No enquiries found');return;}
 echo '<div class="elist">';
 foreach($rows as $r){$wa=waNumber($r['phone']);
  echo '<article class="card enq'.($r['handled']?' done':'').'"><div class="enq-h"><div><b>'.h($r['name']).'</b><small>'.h(fdate($r['created_at'])).' · '.ago($r['created_at']).'</small></div>'.($r['handled']?badge('Handled','green'):badge('Open','amber')).'</div><p class="pre">'.nl2br(h($r['message'])).'</p>
  <div class="enq-c">'.($r['email']?'<a href="mailto:'.h($r['email']).'">'.ai('enq').h($r['email']).'</a>':'').($r['phone']?'<a href="tel:'.h($r['phone']).'">'.ai('phone').h($r['phone']).'</a><a target="_blank" rel="noopener" href="https://wa.me/'.h($wa).'">'.ai('chat').'WhatsApp</a>':'').'</div>
  <form method="post" class="enq-a">'.tk().'<input type="hidden" name="hid" value="'.$r['id'].'"><button class="btn btn-g btn-sm">'.($r['handled']?'Reopen':ai('check').'Mark handled').'</button><button class="btn btn-d btn-sm" name="del" value="'.$r['id'].'" formnovalidate data-confirm="Delete this enquiry?">'.ai('trash').'</button></form></article>';}
 echo '</div>'.pager($total,$per,$pg);
}
