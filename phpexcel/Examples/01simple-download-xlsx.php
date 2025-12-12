<?php 
/**
 * PHPExcel
 *
 * Copyright (c) 2006 - 2015 PHPExcel
 *
 * This library is free software; you can redistribute it and/or
 * modify it under the terms of the GNU Lesser General Public
 * License as published by the Free Software Foundation; either
 * version 2.1 of the License, or (at your option) any later version.
 *
 * This library is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU
 * Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public
 * License along with this library; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 *
 * @category   PHPExcel
 * @package    PHPExcel
 * @copyright  Copyright (c) 2006 - 2015 PHPExcel (http://www.codeplex.com/PHPExcel)
 * @license    http://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt	LGPL
 * @version    ##VERSION##, ##DATE##
 */

/** Error reporting */
 /*error_reporting(E_ALL);
ini_set('display_errors', TRUE);
ini_set('display_startup_errors', TRUE); 
date_default_timezone_set('Europe/London');*/

	if (PHP_SAPI == 'cli')die('This example should only be run from a Web Browser');
	require_once dirname(__FILE__) . '/../Classes/PHPExcel.php'; 
	$objPHPExcel = new PHPExcel(); 
	$objPHPExcel->setActiveSheetIndex(0);
	$objPHPExcel->getActiveSheet()->mergeCells('A1:A4');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('A1', 'ID#'); 
	
	$objPHPExcel->setActiveSheetIndex(0)->getStyle("A1:D1")->applyFromArray(array('alignment' => array('horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER)));
	$objPHPExcel-> getActiveSheet ()-> getStyle ('A1:D1')-> applyFromArray(array('font' => array ('bold' => true,'color' => array('rgb' => 'FFFFFF'), 'size'  => 12))); 
	$objPHPExcel-> getActiveSheet ()-> getStyle ('A1:D1')-> applyFromArray(array('fill' => array ('type' => PHPExcel_Style_Fill :: FILL_SOLID, 'startcolor' => array ('argb' => '0580b5')))); 
	$objPHPExcel-> getActiveSheet ()-> getStyle ('A1:D1')-> applyFromArray(array('borders' => array('allborders' => array('style' => PHPExcel_Style_Border::BORDER_THIN,'color' => array('rgb' => '000000'))))); 
		
	 
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('E1', "ALCOHOL\rPERMIT\rEXPIRY");
	$objPHPExcel->getActiveSheet()->getStyle('E1')->getAlignment()->setWrapText(true);
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('F1', 'CANADA BOND EXPIRY');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('G1', 'CT PAT EXPIRY');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('H1', 'CVOR/NSC EXPIRY');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('I1', 'DACH EXPIRY');
	$objPHPExcel->setActiveSheetIndex(0)->setCellValue('J1', 'DANGEROUS GOODS RENEWAL');
	/*$objPHPExcel-> getActiveSheet ()-> getStyle ('A1:AB1')-> applyFromArray
	(
	array ('font' => array ('bold' => true,'color' => array('rgb' => 'FFFFFF'), 'size'  => 12),'fill' => array ('type' => PHPExcel_Style_Fill :: FILL_SOLID, 'startcolor' => array ('argb' => '0580b5')
	),'borders' => array('allborders' => array('style' => PHPExcel_Style_Border::BORDER_THIN,'color' => array('rgb' => '000000'))))); 
*/
     
  
    $objPHPExcel->getActiveSheet()->setTitle('Expire_Renewal');
	$objPHPExcel->setActiveSheetIndex(0);
	// Redirect output to a client’s web browser (Excel2007)
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Client_Expire_Renewal_Report.xlsx"');
	header('Cache-Control: max-age=0'); 
	header('Cache-Control: max-age=1');
	// If you're serving to IE over SSL, then the following may be needed
	header ('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
	header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
	header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
	header ('Pragma: public'); // HTTP/1.0 
	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$objWriter->save('php://output');
	exit;

