<?php
declare(strict_types=1);

class PDF_UTF8 extends \FPDF
{
    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = ''): void
    {
        parent::Cell($w, $h, $this->convertText($txt), $border, $ln, $align, $fill, $link);
    }

    public function MultiCell($w, $h, $txt, $border = 0, $align = 'J', $fill = false): void
    {
        parent::MultiCell($w, $h, $this->convertText($txt), $border, $align, $fill);
    }

    public function Write($h, $txt, $link = ''): void
    {
        parent::Write($h, $this->convertText($txt), $link);
    }

    public function Text($x, $y, $txt): void
    {
        parent::Text($x, $y, $this->convertText($txt));
    }

    public function Title($txt): void
    {
        $this->SetFont('Arial', 'B', 16);
        parent::Cell(0, 10, $this->convertText($txt), 0, 1, 'C');
        $this->Ln(4);
    }

    public function SectionTitle($txt): void
    {
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(0, 120, 215);
        $this->SetTextColor(255, 255, 255);
        parent::Cell(0, 8, $this->convertText($txt), 1, 1, 'L', true);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', '', 9);
        $this->Ln(1);
    }

    private function convertText($txt): string
    {
        $txt = (string)$txt;
        return $this->isUTF8($txt) ? utf8_decode($txt) : $txt;
    }

    private function isUTF8(string $string): bool
    {
        return preg_match('%(?:
            [\xC2-\xDF][\x80-\xBF]             
            |\xE0[\xA0-\xBF][\x80-\xBF]       
            |[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2} 
            |\xED[\x80-\x9F][\x80-\xBF]       
            |\xF0[\x90-\xBF][\x80-\xBF]{2}    
            |[\xF1-\xF3][\x80-\xBF]{3}        
            |\xF4[\x80-\x8F][\x80-\xBF]{2}    
            )+%xs', $string) === 1;
    }
}
