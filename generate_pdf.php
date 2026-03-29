<?php
require('fpdf.php');
include('config.php');

$user = $_GET['user'];

$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Tour Itinerary',0,1);

$res = $conn->query("SELECT a.name FROM itinerary i 
JOIN attractions a ON i.attraction_id=a.attraction_id 
WHERE i.user_id=$user");

while($row=$res->fetch_assoc()){
    $pdf->Cell(0,10,$row['name'],0,1);
}

$pdf->Output();
?>
