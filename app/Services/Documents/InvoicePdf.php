<?php
declare(strict_types=1);
namespace MaloyVCommerce\Services\Documents;

final class InvoicePdf {
 public const MAX_LINES=512;
 public const MAX_BYTES=524288;
 private static function ascii(string $s):string{
  $s=preg_replace('/[^\x20-\x7e]/u','?',$s);
  if($s===null)throw new \InvalidArgumentException('Invalid document text.');
  return $s;
 }
 private static function money(string $minor):string{
  if(!preg_match('/\A[0-9]{1,18}\z/',$minor))throw new \InvalidArgumentException('Invalid invoice amount.');
  $n=str_pad($minor,3,'0',STR_PAD_LEFT);return substr($n,0,-2).'.'.substr($n,-2);
 }
 /** The caller supplies only server-owned paid order snapshots, never arbitrary URLs or files. */
 public static function lines(array $order):array {
  if(($order['status']??null)!=='paid'||($order['currency']??null)!=='BDT'||($order['payment']['provider']??null)!=='local_test')throw new \InvalidArgumentException('Paid local test order required.');
  $lines=['MALOY VCommerce - Local test invoice','Not a tax invoice or real payment receipt','Invoice: '.$order['invoice_number'],'Paid at: '.$order['paid_at'],'Order: '.$order['public_id'],'Payment: '.$order['payment']['reference'],'','Items (BDT):'];
  foreach($order['items'] as $item){
   $lines[]=self::ascii((string)$item['title'].' / '.(string)$item['variant_label']);
   $lines[]='Quantity: '.(int)$item['quantity'].' | Unit BDT '.self::money((string)$item['unit_minor']);
  }
  $lines[]='';$lines[]='Subtotal BDT '.self::money((string)$order['subtotal_minor']);
  $lines[]='Discount BDT '.self::money((string)$order['discount_minor']);
  $lines[]='Total paid BDT '.self::money((string)$order['total_minor']);
  $lines[]='Credit: Maloy Roy Orko - Web Security Insights';
  $out=[];foreach($lines as $line)foreach(explode("\n",wordwrap(self::ascii($line),86,"\n",true)) as $part)$out[]=$part;
  if(count($out)>self::MAX_LINES)throw new \InvalidArgumentException('Invoice exceeds line limit.');
  return $out;
 }
 /** Shared text-only contract used before transport and at the renderer boundary. */
 public static function validateLines(array $lines):void{
  if(!array_is_list($lines)||count($lines)<1||count($lines)>self::MAX_LINES)throw new \InvalidArgumentException('Invalid invoice lines.');
  foreach($lines as $line)if(!is_string($line)||strlen($line)>86||preg_match('/[^\x20-\x7e]/',$line))throw new \InvalidArgumentException('Invalid invoice line.');
 }
 /** A minimal deterministic PDF writer: text only, no HTML, attachments, scripts or external assets. */
 public static function render(array $lines):string{
  self::validateLines($lines);
  $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>'];$kids=[];
  foreach(array_chunk($lines,45) as $page=>$chunk){
   $id=4+2*$page;$streamId=$id+1;$kids[]=$id.' 0 R';
   $content="BT\n/F1 10 Tf\n44 790 Td\n16 TL\n";
   foreach($chunk as $line){$safe=strtr($line,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']);$content.='('.$safe.") Tj\nT*\n";}
   $content.="ET\n";
   $objects[$id]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$streamId.' 0 R >>';
   $objects[$streamId]='<< /Length '.strlen($content)." >>\nstream\n".$content."endstream";
  }
  $objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';
  ksort($objects);$pdf="%PDF-1.4\n";$offsets=[0];
  foreach($objects as $id=>$object){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$object."\nendobj\n";}
  $xref=strlen($pdf);$count=count($objects)+1;$pdf.="xref\n0 ".$count."\n0000000000 65535 f \n";
  for($i=1;$i<$count;$i++)$pdf.=sprintf("%010d 00000 n \n",$offsets[$i]);
  $pdf.="trailer\n<< /Size ".$count." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
  if(strlen($pdf)>self::MAX_BYTES)throw new \InvalidArgumentException('Invoice exceeds byte limit.');
  return $pdf;
 }
}
