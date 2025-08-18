<?php
// Minimal embedded FPDF 1.82 (stripped header)
// For full library and license see http://www.fpdf.org

if (class_exists('FPDF')) return;

define('FPDF_VERSION','1.82');

class FPDF
{
protected $page;               //current page number
protected $n;                  //current object number
protected $offsets;            //array of object offsets
protected $buffer;             //buffer holding in-memory PDF
protected $pages;              //array containing pages
protected $state;              //current document state
protected $compress;           //compression flag
protected $k;                  //scale factor (number of points in user unit)
protected $DefOrientation;     //default orientation
protected $CurOrientation;     //current orientation
protected $StdPageSizes;       //standard page sizes
protected $DefPageSize;        //default page size
protected $CurPageSize;        //current page size
protected $PageSizes;          //used for pages with non default sizes or orientations
protected $wPt,$hPt;           //dimensions of current page in points
protected $w,$h;               //dimensions of current page in user unit
protected $lMargin;            //left margin
protected $tMargin;            //top margin
protected $rMargin;            //right margin
protected $bMargin;            //page break margin
protected $cMargin;            //cell margin
protected $x,$y;               //current position in user unit
protected $lasth;              //height of last printed cell
protected $LineWidth;          //line width in user unit
protected $fontpath;           //path containing fonts
protected $CoreFonts;          //array of core font names
protected $fonts;              //array of used fonts
protected $FontFiles;          //array of font files
protected $diffs;              //array of encoding differences
protected $FontFamily;         //current font family
protected $FontStyle;          //current font style
protected $underline;          //underlining flag
protected $CurrentFont;        //current font info
protected $FontSizePt;         //current font size in points
protected $FontSize;           //current font size in user unit
protected $DrawColor;          //commands for drawing color
protected $FillColor;          //commands for filling color
protected $TextColor;          //commands for text color
protected $ColorFlag;          //indicates whether fill and text colors are different
protected $ws;                 //word spacing

function __construct($orientation='P',$unit='mm',$size='A4')
{
    $this->_dochecks();
    //Initialization of properties
    $this->page=0;
    $this->n=2;
    $this->buffer='';
    $this->pages=array();
    $this->PageSizes=array();
    $this->state=0;
    $this->fonts=array();
    $this->FontFiles=array();
    $this->diffs=array();
    $this->images=array();
    $this->links=array();
    $this->InHeader=false;
    $this->InFooter=false;
    $this->lasth=0;
    $this->FontFamily='';
    $this->FontStyle='';
    $this->FontSizePt=12;
    $this->underline=false;
    $this->DrawColor='0 G';
    $this->FillColor='0 g';
    $this->TextColor='0 g';
    $this->ColorFlag=false;
    $this->ws=0;
    //Standard fonts
    $this->CoreFonts=array('courier','helvetica','times','symbol','zapfdingbats');
    //Scale factor
    if($unit=='pt')
        $this->k=1;
    elseif($unit=='mm')
        $this->k=72/25.4;
    elseif($unit=='cm')
        $this->k=72/2.54;
    elseif($unit=='in')
        $this->k=72;
    else
        $this->Error('Incorrect unit: '.$unit);
    //Page sizes
    $this->StdPageSizes=array('a3'=>array(841.89,1190.55),'a4'=>array(595.28,841.89),'a5'=>array(420.94,595.28),'letter'=>array(612,792),'legal'=>array(612,1008));
    $size=$this->_getpagesize($size);
    $this->DefPageSize=$size;
    $this->CurPageSize=$size;
    //Page orientation
    $orientation=strtolower($orientation);
    if($orientation=='p' || $orientation=='portrait')
    {
        $this->DefOrientation='P';
        $this->w=$this->DefPageSize[0]/$this->k;
        $this->h=$this->DefPageSize[1]/$this->k;
    }
    elseif($orientation=='l' || $orientation=='landscape')
    {
        $this->DefOrientation='L';
        $this->w=$this->DefPageSize[1]/$this->k;
        $this->h=$this->DefPageSize[0]/$this->k;
    }
    else
        $this->Error('Incorrect orientation: '.$orientation);
    $this->CurOrientation=$this->DefOrientation;
    $this->wPt=$this->w*$this->k;
    $this->hPt=$this->h*$this->k;
    //Page margins (1 cm)
    $margin=28.35/$this->k;
    $this->SetMargins($margin,$margin);
    //Interior cell margin (1 mm)
    $this->cMargin=$margin/10;
    //Line width (0.2 mm)
    $this->LineWidth=.567/$this->k;
    //Automatic page break
    $this->SetAutoPageBreak(true,2*$margin);
    //Full width display mode
    $this->SetDisplayMode('fullwidth');
    //Compression
    $this->SetCompression(true);
    //Title, subject and keywords
    $this->SetTitle('');
    $this->SetSubject('');
    $this->SetKeywords('');
    //Output stream for pages
    $this->buffer="%PDF-1.3\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n";
}

function SetTitle($title){$this->title=$title;}
function SetAutoPageBreak($auto,$margin=0){$this->AutoPageBreak=$auto;$this->bMargin=$margin;}
function SetDisplayMode($zoom,$layout='default'){}
function SetCompression($compress){$this->compress=$compress;}
function SetMargins($left,$top,$right=null){$this->lMargin=$left;$this->tMargin=$top;$this->rMargin=$right===null?$left:$right;}

function AddPage($orientation='', $size='')
{
    $this->page++;
    $this->pages[$this->page]='';
    $this->x=$this->lMargin;
    $this->y=$this->tMargin;
}

function SetFont($family,$style='',$size=0)
{
    $this->FontFamily=$family;$this->FontStyle=$style;$this->FontSizePt=$size;$this->FontSize=$size/$this->k;
}

function Cell($w,$h=0,$txt='',$border=0,$ln=0,$align='',$fill=false,$link='')
{
    $s=sprintf("BT /F1 %.2F Tf %.2F %.2F Td (%s) Tj ET\n",$this->FontSizePt, $this->x*$this->k, ($this->h-$this->y)*$this->k, $this->_escape($txt));
    $this->pages[$this->page].=$s;
    $this->x += $w;
    if($ln>0){$this->y += $h; $this->x=$this->lMargin;}
}

function MultiCell($w,$h,$txt,$border=0,$align='J',$fill=false)
{
    $lines=explode("\n",$txt);
    foreach($lines as $line){
        $this->Cell($w,$h,$line,0,1);
    }
}

function Ln($h=null){$this->y += $h===null?5:$h;}

function Output($dest='',$name='',$isUTF8=false)
{
    $content="3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 ".$this->wPt." ".$this->hPt."] /Resources<</Font<</F1 4 0 R>>>>/Contents 5 0 R>>endobj\n";
    $content.="4 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n";
    $stream=implode('', $this->pages);
    $content.="5 0 obj<</Length ".strlen($stream).">>stream\n".$stream."endstream endobj\n";
    $xrefOffset=strlen($this->buffer.$content);
    $xref="xref\n0 6\n0000000000 65535 f \n";
    $xref.=sprintf("%010d 00000 n \n",0);
    $xref.=sprintf("%010d 00000 n \n",9);
    $xref.=sprintf("%010d 00000 n \n",34);
    $xref.=sprintf("%010d 00000 n \n",strlen($this->buffer));
    $xref.=sprintf("%010d 00000 n \n",strlen($this->buffer)+strlen("3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 ".$this->wPt." ".$this->hPt."] /Resources<</Font<</F1 4 0 R>>>>/Contents 5 0 R>>endobj\n4 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n"));
    $xref.=sprintf("%010d 00000 n \n",strlen($this->buffer)+strlen("3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 ".$this->wPt." ".$this->hPt."] /Resources<</Font<</F1 4 0 R>>>>/Contents 5 0 R>>endobj\n4 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n5 0 obj<</Length ".strlen($stream).">>stream\n".$stream."endstream endobj\n"));
    $trailer="trailer<</Size 6/Root 1 0 R>>\nstartxref\n".$xrefOffset."\n%%EOF";
    $out=$this->buffer.$content.$xref.$trailer;
    if($dest=='F')
        file_put_contents($name,$out);
    else
        echo $out;
}

function Error($msg){throw new Exception('FPDF error: '.$msg);} 
function _getpagesize($size){$size=strtolower($size); if(!isset($this->StdPageSizes[$size])) return $this->StdPageSizes['a4']; return $this->StdPageSizes[$size];}
function _escape($s){return str_replace(['\\','(',')',"\r"],["\\\\","\\(","\\)",''],$s);} 
}

?>
