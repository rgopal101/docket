<?php    
date_default_timezone_set('Asia/Calcutta');
//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);   
define("DB_HOST", 'localhost');
define("DB_NAME", 'docket');
define("DB_USERNAME", 'root');
define("DB_PASSWORD", '');  
define("PDO_DSN", "mysql:host=localhost;dbname=docket");   
try{
    $pdo=new PDO(PDO_DSN,DB_USERNAME,DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
}
catch(PDOException $e)
{
    echo 'connection Failed: '.$e->getMessage();
}  

?>