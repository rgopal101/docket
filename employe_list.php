<?php include('inc/lib.php'); $lib = new CRM_Library();$conn = $lib->conn();if($lib->check_user()==true){ header("location:dashboard.php");} ?>
<?php $lib->head_inner("Employee List");?> 
<body onLoad="startTime()">
<?php //$lib->loader();?>
<div class="tap-top"><i data-feather="chevrons-up"></i></div> 
<div class="page-wrapper compact-wrapper" id="pageWrapper">   
 <?php $lib->topbar();?>
  <div class="page-body-wrapper"> 
 <?php $lib->sidebar();?>
    <div class="page-body">
      <?php $lib->breadcrumb('Employee List','Employee List');?> 
      <div class="container-fluid default-dashboard">
         dfdf
      </div> 
    </div> 
    <?php $lib->footer();?>
  </div>
</div> 
<?php $lib->footer_script();?>
</body>
