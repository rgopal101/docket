<?php      
require 'phpmailer/vendor/phpmailer/phpmailer/src/PHPMailer.php';  
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception; 
require 'phpmailer/vendor/autoload.php';  
function Outlook($to,$to1,$to2,$subject,$body,$attach_name,$attach_file)
{     
	 
	$mail = new PHPMailer(true);
	//$mail->charSet = "UTF-8";
	$mail->isSMTP();  
	$mail->SMTPDebug = false;
	$mail->Username ='itsupport@ttlholidays.com';
	$mail->Password ='xdfjvwpnhjfibmmm'; 
	$mail->Host = 'smtp.gmail.com';
	$mail->Port = '465';
	$mail->SMTPSecure = 'ssl';
	$mail->SMTPAuth = false;    
	$mail->setFrom('itsupport@ttlholidays.com', 'TTL The Travellers Lounge'); 
	$mail->addReplyTo('info@ttlholidays.com');
	if(!empty($to)){$mail->AddAddress($to);}
	if(!empty($to1)){$mail->AddAddress($to1);}
	if(!empty($to2)){$mail->AddAddress($to2);} 
	//$mail->addCC('hr@safetysolution.ca'); 
	if(!empty($attach_name) && !empty($attach_file)){$mail->AddAttachment( $attach_file , $attach_name);}  
	$mail->Subject = $subject;
	$mail->Body    = $body;
	$mail->IsHTML(true);    
	$mail->AltBody = $body;  
	$mail->send();
}
  
function GMAIL_SMTP($to,$to1,$to2,$subject,$body,$attach_name,$attach_file)
{   
        $mail = new PHPMailer(true); 
		$mail->isSMTP();  
		$mail->SMTPDebug = false; 
		$mail->Username ='itsupport@ttlholidays.com';
		$mail->Password ='xdfjvwpnhjfibmmm'; 
		$mail->Host = 'smtp.gmail.com';
		$mail->Port = '465';
		$mail->SMTPSecure = 'ssl';
		$mail->SMTPAuth = true;    
		$mail->setFrom('itsupport@ttlholidays.com', 'TTL The Travellers Lounge'); 
		$mail->addReplyTo('info@ttlholidays.com');
		if(!empty($to)){$mail->AddAddress($to);}
		if(!empty($to1)){$mail->AddAddress($to1);}
		if(!empty($to2)){$mail->AddAddress($to2);} 
		if(!empty($attach_name) && !empty($attach_file)){$mail->AddAttachment( $attach_file , $attach_name);}  
		$mail->Subject = $subject;
		$mail->Body    = $body;
		$mail->IsHTML(true);    
		$mail->AltBody = $body;  
		$mail->send(); 
}

function GMAIL_SMTP_CC($to,$to1,$to2,$subject,$body,$attach_name,$attach_file)
{   
        $mail = new PHPMailer(true); 
		$mail->isSMTP();  
		$mail->SMTPDebug = false; 
		$mail->Username ='itsupport@ttlholidays.com';
		$mail->Password ='xdfjvwpnhjfibmmm'; 
		$mail->Host = 'smtp.gmail.com';
		$mail->Port = '465';
		$mail->SMTPSecure = 'ssl';
		$mail->SMTPAuth = true;    
		$mail->setFrom('itsupport@ttlholidays.com', 'TTL The Travellers Lounge'); 
		$mail->addReplyTo($to1);
		if(!empty($to)){$mail->AddAddress($to);}
		if(!empty($to1)){$mail->AddAddress($to1);}
		if(!empty($to2)){$mail->AddAddress($to2);} 
		$mail->Subject = $subject;
		$mail->Body    = $body;
		$mail->IsHTML(true);    
		$mail->AltBody = $body;  
		$mail->send(); 
}

function IITNERARYGMAILSMTP($to,$subject,$body,$attach_name,$attach_file)
{   
        $mail = new PHPMailer(true); 
		$mail->isSMTP();  
		$mail->SMTPDebug = false; 
		$mail->Username ='itsupport@ttlholidays.com';
		$mail->Password ='xdfjvwpnhjfibmmm'; 
		$mail->Host = 'smtp.gmail.com';
		$mail->Port = '465';
		$mail->SMTPSecure = 'ssl';
		$mail->SMTPAuth = true;    
		$mail->setFrom('itsupport@ttlholidays.com', 'TTL The Travellers Lounge'); 
		$mail->addReplyTo('info@ttlholidays.com');
		if(!empty($to)){$mail->AddAddress($to);} 
		if(!empty($attach_name) && !empty($attach_file)){$mail->AddAttachment( $attach_file , $attach_name);}  
		$mail->Subject = $subject;
		$mail->Body    = $body;
		$mail->IsHTML(true);    
		$mail->AltBody = $body;  
		$mail->send(); 
}