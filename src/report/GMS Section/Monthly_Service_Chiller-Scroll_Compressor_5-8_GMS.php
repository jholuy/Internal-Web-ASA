<?php
require_once '../tcpdf/tcpdf.php';

class MYPDF extends TCPDF {
    public function Header() {
        // Logo kiri
        $image_file_left = '../images/gms_hitam.png';
        $this->Image($image_file_left, 15, 10, 35, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        
        // Logo kanan
        $image_file_right = '../images/asa.png';
        $this->Image($image_file_right, 160, 10, 35, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        
        $this->SetY(15);
        $this->SetFont('helvetica', 'B', 16);
        $this->Cell(0, 10, 'MONTHLY SERVICE CHILLER - SCROLL COMPRESSOR', 0, false, 'C', 0, '', 0, false, 'M', 'M');
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// ...existing code...
?>