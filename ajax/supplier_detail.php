<?php
/*  returns HTML <tr> rows for either booking or finance detail  */
require_once('../inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();

$type   = mysqli_real_escape_string($conn,$_POST['type']??'');
$sid    = (int)($_POST['sid']??0);
$df     = mysqli_real_escape_string($conn,$_POST['df']??'');
$dt     = mysqli_real_escape_string($conn,$_POST['dt']??'');

$dateWhere="";
if($df && $dt) $dateWhere=" AND DATE(t.created_at) BETWEEN '$df' AND '$dt'";

/* ---- if no tickets, output 5 demo rows ---- */
$demo=(mysqli_num_rows(mysqli_query($conn,"SELECT id FROM tbl_tickets LIMIT 1"))==0);
if($demo){
   for($i=1;$i<=5;$i++){
      $tno='DM-2205-'.str_pad($i,4,'0',STR_PAD_LEFT);
      $dest='DXB-'.['JFK','LHR','CDG','KUL','BOM'][$i-1];
      $dep=date('Y-m-d',strtotime("+{$i} weeks"));
      $pax=rand(1,4);
      $amt=rand(25000,120000);
      if($type=='booking'){
         echo "<tr><td>$tno</td><td>$dest</td><td>$dep</td><td>$pax</td><td>Demo Customer</td></tr>";
      }else{
         echo "<tr><td>$tno</td><td>$dest</td><td>$dep</td><td>$pax</td><td class='text-end'>".number_format($amt,2)."</td></tr>";
      }
   }
   exit;
}

/* ---- real data ---- */
if($type=='booking'){
    $sql="SELECT t.ticket_no,t.destination,t.departure_date,t.pax_total,
                 CONCAT(c.first_name,' ',c.last_name) AS customer
          FROM tbl_tickets t
          LEFT JOIN tbl_customers c ON c.id=t.customer_id
          WHERE t.supplier_id=$sid $dateWhere
          ORDER BY t.departure_date DESC";
}elseif($type=='finance'){
    $sql="SELECT t.ticket_no,t.destination,t.departure_date,t.pax_total,
                 t.purchase_price
          FROM tbl_tickets t
          WHERE t.supplier_id=$sid $dateWhere
          ORDER BY t.departure_date DESC";
}
$q=mysqli_query($conn,$sql);
while($r=mysqli_fetch_assoc($q)){
    if($type=='booking'){
        echo '<tr>
                <td>'.htmlentities($r['ticket_no']).'</td>
                <td>'.htmlentities($r['destination']).'</td>
                <td>'.$r['departure_date'].'</td>
                <td>'.$r['pax_total'].'</td>
                <td>'.htmlentities($r['customer']).'</td>
              </tr>';
    }else{
        echo '<tr>
                <td>'.htmlentities($r['ticket_no']).'</td>
                <td>'.htmlentities($r['destination']).'</td>
                <td>'.$r['departure_date'].'</td>
                <td>'.$r['pax_total'].'</td>
                <td class="text-end">'.number_format($r['purchase_price'],2).'</td>
              </tr>';
    }
}
?>