<?php   session_start(); 
ob_start(); 
include('config.php');
date_default_timezone_set('Asia/Calcutta'); 
class CRM_Library
{    
	public function conn() 
    { 
		 $return=mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_NAME);
		 return $return;
	}
	
	public function web_conn() 
    { 
		 $return=mysqli_connect(WB_HOST,WB_USERNAME,WB_PASSWORD,WB_NAME);
		 return $return;
	}
	public function img_path() 
    { 
		 $return="https://docket.ttlholidays.com/api/india";
		 return $return;
	}
  
	public function check_user()
    { 
		if(isset($_SESSION['user_id']))
		{
			return true;
		}
		else
		{
			return false;
		}
	}
	
	
	public function get_tag_name($tag_id)
    {  
		$check=mysqli_query($this->conn(),"select name from `tbl_tags` WHERE `id`='".$tag_id."'");
		if(mysqli_num_rows($check)>0) 
		{  
			$data=mysqli_fetch_assoc($check);
			return $data['name']; 
		}
		else
		{
			return '';
		}
	} 
	
	public function check_account()
    { 
		if($this->check_user()==true) 
		{
			$admin=mysqli_query($this->conn(),"select id from `tbl_perm` WHERE `id_user_menu`='".$_SESSION['user_id']."' and `id_for`='63' and `uf`='2'");
			if(mysqli_num_rows($admin)>0) 
			{  
				return true; 
			}
			else
			{
				return false;
			}
		}
		else
		{
			return false;
		}
	}
	
	public function check_admin()
    { 
		if($this->check_user()==true) 
		{
			$admin=mysqli_query($this->conn(),"select id from `tbl_perm` WHERE `id_user_menu`='".$_SESSION['user_id']."' and `id_for`='3' and `uf`='1'");
			if(mysqli_num_rows($admin)>0) 
			{  
				return true; 
			}
			else
			{
				return false;
			}
		}
		else
		{
			return false;
		}
	} 
	
	public function check_master_admin()
    { 
		if($this->check_user()==true) 
		{
			$admin=mysqli_query($this->conn(),"select id from `tbl_perm` WHERE `id_user_menu`='".$_SESSION['user_id']."' and `id_for`='2' and `uf`='1'");
			if(mysqli_num_rows($admin)>0) 
			{  
				return true; 
			}
			else
			{
				return false;
			}
		}
		else
		{
			return false;
		}
	}

	public function get_dashbard_data()
{
$data = array();

if ($this->check_user() == true) {

    if (!isset($_SESSION)) { session_start(); }

    $yearStart = date('Y-01-01 00:00:00');
    $conn      = $this->conn();
    $user_id   = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $office_id = !empty($_SESSION['dashboard_office_id']) ? (int)$_SESSION['dashboard_office_id'] : 0;

    if ($this->check_admin() == true) {

        $officeBillFilter   = "";
        $officeTicketFilter = "";
        $officeTargetFilter = "";

        if ($office_id > 0) {
            $officeUserSub = " IN (SELECT id FROM tbl_user WHERE office_id = '" . $office_id . "' AND del = '0' AND status = '0')";
            $officeBillFilter   = " AND added_by" . $officeUserSub;
            $officeTicketFilter = " AND added_by" . $officeUserSub;
            $officeTargetFilter = " AND user_id" . $officeUserSub;
        }

        $query = "SELECT ROUND(SUM(comp_cost)) AS total_cost";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE uf=1 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on >= '{$yearStart}') AS flight_cost";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE uf=2 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on >= '{$yearStart}') AS hotel_cost";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE uf=3 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on >= '{$yearStart}') AS visa_cost";

        $query .= ",ROUND(SUM(margin)) AS total_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE uf=1 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on >= '{$yearStart}') AS flight_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE uf=2 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on >= '{$yearStart}') AS hotel_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE uf=3 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on >= '{$yearStart}') AS visa_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on BETWEEN last_day(curdate()-interval 2 month)+interval 1 day AND last_day(curdate()-interval 1 month)+interval 1 day) AS last_month_margin";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on BETWEEN last_day(curdate()-interval 2 month)+interval 1 day AND last_day(curdate()-interval 1 month)+interval 1 day) AS last_month_comp_cost";

        $query .= ",(SELECT ROUND(SUM(cust_price)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on BETWEEN last_day(curdate()-interval 2 month)+interval 1 day AND last_day(curdate()-interval 1 month)+interval 1 day) AS last_month_cust_price";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on BETWEEN last_day(curdate()-interval 1 month)+interval 1 day AND last_day(curdate())+interval 1 day) AS current_month_margin";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on BETWEEN last_day(curdate()-interval 1 month)+interval 1 day AND last_day(curdate())+interval 1 day) AS current_month_comp_cost";

        $query .= ",(SELECT ROUND(SUM(cust_price)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter}) AND added_on BETWEEN last_day(curdate()-interval 1 month)+interval 1 day AND last_day(curdate())+interval 1 day) AS current_month_cust_price";

        $query .= ",(SELECT SUM(target) FROM tbl_target WHERE target_from BETWEEN last_day(curdate()-interval 1 month)+interval 1 day AND last_day(curdate())+interval 1 day {$officeTargetFilter}) AS total_target";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE del='0' {$officeTicketFilter}) AS all_ticket";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='33' AND del='0' {$officeTicketFilter} AND added_on >= '{$yearStart}') AS all_sold";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='34' AND del='0' {$officeTicketFilter} AND added_on >= '{$yearStart}') AS all_hold";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='35' AND del='0' {$officeTicketFilter} AND added_on >= '{$yearStart}') AS all_lost";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='36' AND del='0' {$officeTicketFilter} AND added_on >= '{$yearStart}') AS all_follow";

        $query .= " FROM tbl_pnr WHERE added_on >= '{$yearStart}' AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' {$officeBillFilter})";

    } else {

        // ---------------- NON-ADMIN QUERY ----------------

        $uid = $user_id;

        $query = "SELECT ROUND(SUM(comp_cost)) AS total_cost";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE uf=1 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}' AND added_on >= '{$yearStart}')) AS flight_cost";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE uf=2 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on >= '{$yearStart}') AS hotel_cost";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE uf=3 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on >= '{$yearStart}') AS visa_cost";

        $query .= ",ROUND(SUM(margin)) AS total_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE uf=1 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on >= '{$yearStart}') AS flight_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE uf=2 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on >= '{$yearStart}') AS hotel_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE uf=3 AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on >= '{$yearStart}') AS visa_margin";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on BETWEEN last_day(curdate()-interval 2 month)+interval 1 day AND last_day(curdate()-interval 1 month)+interval 1 day) AS last_month_margin";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on BETWEEN last_day(curdate()-interval 2 month)+interval 1 day AND last_day(curdate()-interval 1 month)+interval 1 day) AS last_month_comp_cost";

        $query .= ",(SELECT ROUND(SUM(cust_price)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on BETWEEN last_day(curdate()-interval 2 month)+interval 1 day AND last_day(curdate()-interval 1 month)+interval 1 day) AS last_month_cust_price";

        $query .= ",(SELECT ROUND(SUM(margin)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on BETWEEN last_day(curdate()-interval 1 month)+interval 1 day AND last_day(curdate())+interval 1 day) AS current_month_margin";

        $query .= ",(SELECT ROUND(SUM(comp_cost)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on BETWEEN last_day(curdate()-interval 1 month)+interval 1 day AND last_day(curdate())+interval 1 day) AS current_month_comp_cost";

        $query .= ",(SELECT ROUND(SUM(cust_price)) FROM tbl_pnr WHERE docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_on BETWEEN last_day(curdate()-interval 1 month)+interval 1 day AND last_day(curdate())+interval 1 day) AS current_month_cust_price";

        $query .= ",(SELECT target FROM tbl_target WHERE user_id='{$uid}' ORDER BY target_from DESC LIMIT 1) AS total_target";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE del='0' AND added_by='{$uid}' AND added_on >= '{$yearStart}') AS all_ticket";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='33' AND del='0' AND added_by='{$uid}' AND added_on >= '{$yearStart}') AS all_sold";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='34' AND del='0' AND added_by='{$uid}' AND added_on >= '{$yearStart}') AS all_hold";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='35' AND del='0' AND added_by='{$uid}' AND added_on >= '{$yearStart}') AS all_lost";

        $query .= ",(SELECT COUNT(id) FROM tbl_ticket WHERE tkt_status='36' AND del='0' AND added_by='{$uid}' AND added_on >= '{$yearStart}') AS all_follow";

        $query .= " FROM tbl_pnr WHERE added_on >= '{$yearStart}' AND docket_id IN (SELECT ticket_id FROM tbl_bills WHERE status='1' AND del='0' AND added_by='{$uid}') AND added_by='{$uid}'";
    }

    $data = mysqli_fetch_assoc(mysqli_query($conn, $query));
}

return $data;
}


	public function head_login($title)
    {  
     ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="icon" href="assets/images/favicon.png" type="image/x-icon">
        <title><?php echo $title;?></title>
        <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon">
        <!-- Google font-->
        <link href="https://fonts.googleapis.com/css?family=Rubik:400,400i,500,500i,700,700i&amp;display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css?family=Roboto:300,300i,400,400i,500,500i,700,700i,900&amp;display=swap" rel="stylesheet">
        <!-- Font Awesome-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/fontawesome.css">
        <!-- ico-font-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/icofont.css">
        <!-- Themify icon-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/themify.css">
        <!-- Flag icon-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/flag-icon.css">
        <!-- Feather icon-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/feather-icon.css">
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/bootstrap.css">
        <!-- App css-->
        <link rel="stylesheet" type="text/css" href="assets/css/style.css">
        <link id="color" rel="stylesheet" href="assets/css/color-1.css" media="screen">
        <!-- Responsive css-->
        <link rel="stylesheet" type="text/css" href="assets/css/responsive.css">
        <script defer src="assets/css/responsive.js"></script>
        <script defer src="assets/css/style.js"></script>
        <link href="assets/css/responsive.css" rel="stylesheet">
        <link href="assets/css/style.css" rel="stylesheet">
        </head>
<?php 
	}
	  
	public function head_inner($title)
    { ?>

        <!DOCTYPE html> 
        <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title><?php echo $title;?></title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="icon" href="assets/images/favicon.png" type="image/x-icon">
        <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon">
        <!-- Google font-->
        <link href="https://fonts.googleapis.com/css?family=Rubik:400,400i,500,500i,700,700i&amp;display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css?family=Roboto:300,300i,400,400i,500,500i,700,700i,900&amp;display=swap"rel="stylesheet">
        <!-- Font Awesome-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/fontawesome.css">
        <!-- ico-font-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/icofont.css">
        <!-- Themify icon-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/themify.css">
        <!-- Flag icon-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/flag-icon.css">
        <!-- Feather icon-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/feather-icon.css">
        <!-- Plugins css start-->
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/slick.css">
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/slick-theme.css">
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/scrollbar.css">
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/animate.css">
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/jquery.dataTables.css">
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/select.bootstrap5.css">
        <link rel="stylesheet" type="text/css" href="assets/css/vendors/bootstrap.css">
        <!-- App css-->
        <link rel="stylesheet" type="text/css" href="assets/css/style.css">
        <link id="color" rel="stylesheet" href="assets/css/color-1.css" media="screen">
        <!-- Responsive css-->
        <link rel="stylesheet" type="text/css" href="assets/css/responsive.css">
        <script defer src="assets/css/responsive.js"></script>
        <script defer src="assets/css/style.js"></script>
        <link href="assets/css/responsive.css" rel="stylesheet">
        <link href="assets/css/style.css" rel="stylesheet">
        </head>
<?php 
	 }
	 
	 
	 public function footer()
    {	 
	  ?>
      <footer class="footer">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-12 footer-copyright text-center">
            <p class="mb-0">Copyright <span class="year-update"> </span> © Cuba Theme By Pixelstrap </p>
          </div>
        </div>
      </div>
    </footer>
<?php  
	 } 
	  public function sidebar()
    { 
	
	?>
      
    <div class="sidebar-wrapper" data-sidebar-layout="stroke-svg">
      <div>
        <div class="logo-wrapper"><a href="index.html"><img class="img-fluid for-light" src="assets/images/logo/logo.png" alt="">
        <img class="img-fluid for-dark" src="assets/images/logo/logo_dark.png" alt=""></a>
          <div class="back-btn"><i class="fa-solid fa-angle-left"></i></div>
          <div class="toggle-sidebar"><i class="status_toggle middle sidebar-toggle" data-feather="grid"> </i></div>
        </div>
        <div class="logo-icon-wrapper"><a href="index.html"><img class="img-fluid" src="assets/images/logo/logo-icon.png" alt=""></a></div>
        <nav class="sidebar-main">
          <div class="left-arrow" id="left-arrow"><i data-feather="arrow-left"></i></div>
          <div id="sidebar-menu">
            <ul class="sidebar-links" id="simple-bar">
    <?php 
        $conn   = $this->conn();
        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
        $pmSql = "SELECT id, idmenu, name, link,ord  FROM tbl_menu WHERE idmenu = 0 ORDER BY ord ASC";
        $pm    = mysqli_query($conn, $pmSql);

        while ($prow = mysqli_fetch_assoc($pm)) {
    ?>

        <li class="sidebar-list">
            <i class="fa-solid fa-thumbtack"></i> 
            <a class="sidebar-link sidebar-title" href="#">
                <svg class="stroke-icon">
                    <use href="assets/svg/icon-sprite.svg#stroke-home"></use>
                </svg>
                <svg class="fill-icon">
                    <use href="assets/svg/icon-sprite.svg#fill-home"></use>
                </svg>
                <span class="pmenu-<?php echo $prow['ord']; ?>"><?php echo $prow['name']; ?></span>
            </a>

            <?php 
                $smSql = "SELECT id, idmenu, name, link  FROM tbl_menu WHERE idmenu = '" . $prow['id'] . "' ORDER BY ord ASC";
                $sm    = mysqli_query($conn, $smSql);
                if (mysqli_num_rows($sm) > 0) { 
            ?>

                <ul class="sidebar-submenu">
                    <?php while ($srow = mysqli_fetch_assoc($sm)) { ?>
                        <li>
                            <a class="pmenu-<?php echo $prow['ord']; ?>" href="<?php echo $srow['link']; ?>">
                                <?php echo $srow['name']; ?>
                            </a>
                        </li>
                    <?php } ?>
                </ul>

            <?php 
                } else { 
            ?> 
            <?php 
                }

            } // end while
            ?>
</ul>

          </div>
          <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
        </nav>
      </div>
    </div> 
    <?php 
	}
 
	  public function topbar()
    {  $conn=$this->conn();
	 ?>

<div class="page-header">
  <div class="header-wrapper row m-0">
    <form class="form-inline search-full col" action="#" method="get">
      <div class="form-group w-100">
        <div class="Typeahead Typeahead--twitterUsers">
          <div class="u-posRelative">
            <input
                                    class="demo-input Typeahead-input form-control-plaintext w-100" type="text"
                                    placeholder="Search Anything Here..." name="q" title="" autofocus>
            <div class="spinner-border Typeahead-spinner" role="status"><span
                                        class="sr-only">Loading...</span></div>
            <i class="close-search"
                                    data-feather="x"></i> </div>
          <div class="Typeahead-menu"></div>
        </div>
      </div>
    </form>
    <div class="header-logo-wrapper col-auto p-0">
      <div class="logo-wrapper"><a href="index.html"><img class="img-fluid for-light"
                                src="assets/images/logo/logo.png" alt=""><img class="img-fluid for-dark"
                                src="assets/images/logo/logo_dark.png" alt=""></a></div>
      <div class="toggle-sidebar"><i class="status_toggle middle sidebar-toggle"
                            data-feather="align-center"></i></div>
    </div>
    <div class="left-header col-xxl-5 col-xl-6 col-lg-5 col-md-4 col-sm-3 p-0">
      <div class="notification-slider">
        <div class="d-flex h-100"> <img src="assets/images/giftools.gif" alt="gif">
          <h6 class="mb-0 f-w-400"><span class="font-primary">Don't Miss Out! </span><span
                                    class="f-light"> Our new update has been released.</span></h6>
          <i
                                class="icon-arrow-top-right f-light"></i> </div>
        <div class="d-flex h-100"><img src="assets/images/giftools.gif" alt="gif">
          <h6 class="mb-0 f-w-400"><span class="f-light">Something you love is now on sale! </span> </h6>
          <a class="ms-1" href="https://1.envato.market/3GVzd" target="_blank">Buy now !</a> </div>
      </div>
    </div>
    <div class="nav-right col-xxl-7 col-xl-6 col-md-7 col-8 pull-right right-header p-0 ms-auto">
      <ul class="nav-menus">
        <li class="language-nav">
          <div class="translate_wrapper">
            <div class="current_lang">
              <div class="lang"><i class="flag-icon flag-icon-us"></i><span class="lang-txt">EN </span></div>
            </div>
            <div class="more_lang">
              <div class="lang selected" data-value="en"><i
                                            class="flag-icon flag-icon-us"></i><span class="lang-txt">English<span> (US)</span></span></div>
              <div class="lang" data-value="de"><i class="flag-icon flag-icon-de"></i><span
                                            class="lang-txt">Deutsch</span></div>
              <div class="lang" data-value="es"><i class="flag-icon flag-icon-es"></i><span
                                            class="lang-txt">Español</span></div>
              <div class="lang" data-value="fr"><i class="flag-icon flag-icon-fr"></i><span
                                            class="lang-txt">Français</span></div>
              <div class="lang" data-value="pt"><i class="flag-icon flag-icon-pt"></i><span
                                            class="lang-txt">Português<span> (BR)</span></span></div>
              <div class="lang" data-value="cn"><i class="flag-icon flag-icon-cn"></i><span
                                            class="lang-txt">简体中文</span></div>
              <div class="lang" data-value="ae"><i class="flag-icon flag-icon-ae"></i><span
                                            class="lang-txt">لعربية <span> (ae)</span></span></div>
            </div>
          </div>
        </li>
        <li class="fullscreen-body"> <span><svg id="maximize-screen">
          <use href="assets/svg/icon-sprite.svg#full-screen"></use>
          </svg></span></li>
        <li> <span class="header-search"><svg>
          <use href="assets/svg/icon-sprite.svg#search"></use>
          </svg></span></li>
        <li class="onhover-dropdown"><svg>
          <use href="assets/svg/icon-sprite.svg#star"></use>
          </svg>
          <div class="onhover-show-div bookmark-flip">
            <div class="flip-card">
              <div class="flip-card-inner">
                <div class="front">
                  <h6 class="f-18 mb-0 dropdown-title">Bookmark</h6>
                  <ul class="bookmark-dropdown">
                    <li>
                      <div class="row">
                        <div class="col-4 text-center">
                          <div class="bookmark-content">
                            <div class="bookmark-icon"><i
                                                                        data-feather="file-text"></i></div>
                            <span>Forms</span> </div>
                        </div>
                        <div class="col-4 text-center">
                          <div class="bookmark-content">
                            <div class="bookmark-icon"><i data-feather="user"></i> </div>
                            <span>Profile</span> </div>
                        </div>
                        <div class="col-4 text-center">
                          <div class="bookmark-content">
                            <div class="bookmark-icon"><i data-feather="server"></i> </div>
                            <span>Tables</span> </div>
                        </div>
                      </div>
                    </li>
                    <li class="text-center"><a
                                                        class="flip-btn f-w-700 btn btn-primary w-100" id="flip-btn"
                                                        href="#!">Add Bookmark</a></li>
                  </ul>
                </div>
                <div class="back">
                  <ul>
                    <li>
                      <div class="bookmark-dropdown flip-back-content">
                        <input type="text"
                                                            placeholder="Search...">
                      </div>
                    </li>
                    <li><a class="f-w-700 d-block flip-back btn btn-primary w-100"
                                                        id="flip-back" href="#!">Back</a></li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </li>
        <li>
          <div class="mode"><svg>
            <use href="assets/svg/icon-sprite.svg#moon"></use>
            </svg></div>
        </li>
        <li class="cart-nav onhover-dropdown">
          <div class="cart-box"><svg>
            <use href="assets/svg/icon-sprite.svg#stroke-ecommerce"></use>
            </svg><span class="badge rounded-pill badge-danger">2</span></div>
          <div class="cart-dropdown onhover-show-div">
            <h6 class="f-18 mb-0 dropdown-title">Cart</h6>
            <ul>
              <li>
                <div class="d-flex"><img class="img-fluid b-r-5 me-3 img-60"
                                                src="assets/images/other-images/cart-img.jpg" alt="">
                  <div class="flex-grow-1"><span>Furniture Chair for Home</span>
                    <div class="qty-box">
                      <div class="input-group"><span class="input-group-prepend">
                        <button
                                                                class="btn quantity-left-minus" type="button"
                                                                data-type="minus" data-field="">-</button>
                        </span>
                        <input
                                                            class="form-control input-number" type="text"
                                                            name="quantity" value="1">
                        <span
                                                            class="input-group-prepend">
                        <button
                                                                class="btn quantity-right-plus" type="button"
                                                                data-type="plus" data-field="">+</button>
                        </span></div>
                    </div>
                    <h6 class="font-primary">$12.45</h6>
                  </div>
                  <div class="close-circle"><a class="bg-danger" href="#"><i
                                                        data-feather="x"></i></a></div>
                </div>
              </li>
              <li>
                <div class="d-flex"><img class="img-fluid b-r-5 me-3 img-60"
                                                src="assets/images/other-images/cart-img1.jpg" alt="">
                  <div class="flex-grow-1"><span>Rest Well Chair</span>
                    <div class="qty-box">
                      <div class="input-group"><span class="input-group-prepend">
                        <button
                                                                class="btn quantity-left-minus" type="button"
                                                                data-type="minus" data-field="">-</button>
                        </span>
                        <input
                                                            class="form-control input-number" type="text"
                                                            name="quantity" value="1">
                        <span
                                                            class="input-group-prepend">
                        <button
                                                                class="btn quantity-right-plus" type="button"
                                                                data-type="plus" data-field="">+</button>
                        </span></div>
                    </div>
                    <h6 class="font-primary">$49.00</h6>
                  </div>
                  <div class="close-circle"><a class="bg-danger" href="#"><i
                                                        data-feather="x"></i></a></div>
                </div>
              </li>
              <li class="total">
                <h6 class="mb-0">Order Total : <span class="f-right">$1000.00</span></h6>
              </li>
              <li class="text-center"><a class="d-block view-cart f-w-700 btn btn-primary w-100"
                                            href="cart.html">View Cart</a><a
                                            class="btn btn-primary view-checkout btn btn-primary w-100 f-w-700"
                                            href="checkout.html">Checkout</a></li>
            </ul>
          </div>
        </li>
        <li class="onhover-dropdown">
          <div class="notification-box"><svg>
            <use href="assets/svg/icon-sprite.svg#notification"></use>
            </svg><span class="badge rounded-pill badge-success">4 </span></div>
          <div class="onhover-show-div notification-dropdown">
            <h6 class="f-18 mb-0 dropdown-title">Notifications </h6>
            <ul>
              <li class="b-l-primary border-4 toast default-show-toast align-items-center text-light border-0 fade show"
                                        aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
                <div class="d-flex justify-content-between">
                  <div class="toast-body">
                    <p>Delivery processing</p>
                  </div>
                  <button class="btn-close btn-close-white me-2 m-auto" type="button"
                                                data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </li>
              <li class="b-l-success border-4 toast default-show-toast align-items-center text-light border-0 fade show"
                                        aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
                <div class="d-flex justify-content-between">
                  <div class="toast-body">
                    <p>Order Complete</p>
                  </div>
                  <button class="btn-close btn-close-white me-2 m-auto" type="button"
                                                data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </li>
              <li class="b-l-secondary border-4 toast default-show-toast align-items-center text-light border-0 fade show"
                                        aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
                <div class="d-flex justify-content-between">
                  <div class="toast-body">
                    <p>Tickets Generated</p>
                  </div>
                  <button class="btn-close btn-close-white me-2 m-auto" type="button"
                                                data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </li>
              <li class="b-l-warning border-4 toast default-show-toast align-items-center text-light border-0 fade show"
                                        aria-live="assertive" aria-atomic="true" data-bs-autohide="false">
                <div class="d-flex justify-content-between">
                  <div class="toast-body">
                    <p>Delivery Complete</p>
                  </div>
                  <button class="btn-close btn-close-white me-2 m-auto" type="button"
                                                data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </li>
            </ul>
          </div>
        </li>
        <li class="profile-nav onhover-dropdown pe-0 py-0">
          <div class="d-flex profile-media"><img class="b-r-10"
                                    src="assets/images/dashboard/profile.png" alt="">
            <div class="flex-grow-1"><span>Emay Walter</span>
              <p class="mb-0">Admin <i class="middle fa-solid fa-angle-down"></i></p>
            </div>
          </div>
          <ul class="profile-dropdown onhover-show-div">
            <li><a href="sign-up.html"><i data-feather="user"></i><span>Account </span></a></li>
            <li><a href="mail-box.html"><i data-feather="mail"></i><span>Inbox</span></a></li>
            <li><a href="task.html"><i data-feather="file-text"></i><span>Taskboard</span></a></li>
            <li><a href="add-user.html"><i data-feather="settings"></i><span>Settings</span></a> </li>
            <li><a href="login.html"><i data-feather="log-in"> </i><span>Log out</span></a></li>
          </ul>
        </li>
      </ul>
    </div>
    <script class="result-template" type="text/x-handlebars-template"><div class="ProfileCard u-cf">                        
<div class="ProfileCard-avatar"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-airplay m-0"><path d="M5 17H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-1"></path><polygon points="12 15 17 21 7 21 12 15"></polygon></svg></div>
<div class="ProfileCard-details">
<div class="ProfileCard-realName">{{name}}</div>
</div>
</div></script> 
    <script class="empty-template" type="text/x-handlebars-template">
                    <div class="EmptyMessage">Your search turned up 0 results. This most likely means the backend is down, yikes!</div>
                </script> 
  </div>
</div>
<?php
	 }
	  
	 public function get_user($id)
     {
		 
	   $return=mysqli_fetch_assoc(mysqli_query($this->conn(),"SELECT *,CONCAT(`firstname`,' ',`lastname`)name,(select name from tbl_tags where id=(select id_for FROM `tbl_perm` where `tbl_perm`.`id_user_menu`='".$id."' and `uf`='1' limit 0,1))user_type FROM `tbl_user`  where `id`='".$id."'")); 
	    return $return;
	  }
	   
    public function loader()
    {?>
<div class="loader-wrapper">
  <div class="loader-index"> <span></span></div>
  <svg>
  <defs></defs>
  <filter id="goo">
    <fegaussianblur in="SourceGraphic" stddeviation="11" result="blur"></fegaussianblur>
    <fecolormatrix in="blur" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 19 -9" result="goo"> </fecolormatrix>
  </filter>
  </svg> </div>
<?php 
    }
	 public function breadcrumb($title1,$title2)
    {?>
    
    <div class="container-fluid">
        <div class="page-title">
          <div class="row">
            <div class="col-sm-6">
              <h3><?php echo $title1;?> </h3>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.html"> <svg class="stroke-icon">
                  <use href="assets/svg/icon-sprite.svg#stroke-home"></use>
                  </svg></a></li>
                <li class="breadcrumb-item">Dashboard</li>
                <li class="breadcrumb-item active"><?php echo $title2;?> </li>
              </ol>
            </div>
          </div>
        </div>
      </div>
      
 
<?php 
		 
	  }
	  
	public function footer_script()
    {   
    $txt='<script src="assets/js/jquery.min.js"></script>'; 
    $txt.='<script  src="assets/js/bootstrap/bootstrap.bundle.min.js"></script>'; 
    $txt.='<script  src="assets/js/icons/feather-icon/feather.min.js"></script>';
    $txt.='<script  src="assets/js/icons/feather-icon/feather-icon.js"></script>'; 
    $txt.='<script  src="assets/js/scrollbar/simplebar.min.js"></script>';
    $txt.='<script  src="assets/js/scrollbar/custom.js"></script>'; 
    $txt.='<script  src="assets/js/config.js"></script>'; 
    $txt.='<script  src="assets/js/sidebar-menu.js"></script>';
    $txt.='<script  src="assets/js/sidebar-pin.js"></script>';
    $txt.='<script  src="assets/js/clock.js"></script>';
    $txt.='<script  src="assets/js/slick/slick.min.js"></script>';
    $txt.='<script  src="assets/js/slick/slick.js"></script>';
    $txt.='<script  src="assets/js/header-slick.js"></script>';
    $txt.='<script  src="assets/js/chart/apex-chart/apex-chart.js"></script>';
    $txt.='<script  src="assets/js/chart/apex-chart/stock-prices.js"></script>';
    $txt.='<script  src="assets/js/counter/counter-custom.js"></script>';
    $txt.='<script  src="assets/js/notify/bootstrap-notify.min.js"></script>';
    $txt.='<script  src="assets/js/dashboard/default.js"></script>';
    $txt.='<script  src="assets/js/notify/index.js"></script>';
    $txt.='<script  src="assets/js/datatable/datatables/jquery.dataTables.min.js"></script>';
    $txt.='<script  src="assets/js/datatable/datatables/dataTables.js"></script>';
    $txt.='<script  src="assets/js/datatable/datatables/dataTables.select.js"></script>';
    $txt.='<script  src="assets/js/datatable/datatables/select.bootstrap5.js"></script>';
    $txt.='<script  src="assets/js/datatable/datatables/datatable.custom.js"></script>';
    $txt.='<script  src="assets/js/typeahead/handlebars.js"></script>';
    $txt.='<script  src="assets/js/typeahead/typeahead.bundle.js"></script>';
    $txt.='<script  src="assets/js/typeahead/typeahead.custom.js"></script>';
    $txt.='<script  src="assets/js/typeahead-search/handlebars.js"></script>';
    $txt.='<script  src="assets/js/typeahead-search/typeahead-custom.js"></script>'; 
    $txt.='<script  src="assets/js/script.js"></script>';
    $txt.='<script  src="assets/js/script1.js"></script>';
     
	 echo $txt;  
	 
     }
	 
	public function alert_success($msg)
    {
	  $txt='<div class="alert alert-success alert-dismissible alert-label-icon rounded-label fade show" role="alert" id="alert">';
      $txt.='<i class="ri-check-double-line label-icon"></i><strong>Success</strong> '.$msg;
      $txt.='<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
      $txt.='</div>';
	  $_SESSION['alert']=$txt;   
	
	}
	
	public function alert_danger($msg)
    {  
	  $txt='<div class="alert alert-danger alert-dismissible alert-label-icon rounded-label fade show" role="alert" id="alert">';
      $txt.='<i class="ri-error-warning-line label-icon"></i><strong>Failed</strong> '.$msg;
      $txt.='<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
      $txt.='</div>';
	  $_SESSION['alert']=$txt;  
	}
	
	public function get_alert()
    {  
	  if(isset($_SESSION['alert']))
	  { 
	   $txt=$_SESSION['alert'];
	   $txt.="<script>";
	   $txt.=" setTimeout(function() { $('#alert').fadeOut('milliseconds');}, 3000);";
	   $txt.="</script>"; 
	   echo $txt;  
	   unset($_SESSION['alert']);
	  } 
	}
 
}
