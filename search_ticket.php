<?php include('inc/lib.php'); $ttl = new TTL_Library(); if($ttl->check_user()==false){header("location:index.php");}?>
<?php $ttl->head_inner("Search Ticket");?>
<body>
<div id="layout-wrapper">
  <?php $ttl->topbar("Search Ticket");?>
  <?php $ttl->navbar("Search Ticket");?>
  <div class="vertical-overlay"></div>
  <div class="main-content">
    <div class="page-content">
      <div class="container-fluid">
        <?php $ttl->breadcrumb("Ticket List",'');?>
        <?php $ttl->get_alert();?>
        <div class="row">
          <div class="col-lg-12">
            <div class="card">
                  <div class="card-header align-items-center d-flex" data-bs-toggle="collapse" data-bs-target="#collapseCard" style="cursor: pointer;">
                      <h4 class="card-title mb-0 flex-grow-1">Search Ticket Here ></h4>
                  </div>
                  <div id="collapseCard" class="collapse">
                      <div class="card-body">
                          <div class="live-preview">
                              <div class="row g-3">
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">First Name</span>
                                          <input type="text" class="form-control" id="first_name">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Last Name</span>
                                          <input type="text" class="form-control" id="last_name">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Email</span>
                                          <input type="text" class="form-control" id="email">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Contact No.</span>
                                          <input type="text" class="form-control" id="phone">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Ticket ID</span>
                                          <input type="text" class="form-control" id="ticket_id">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">PNR No.</span>
                                          <input type="text" class="form-control" id="pnr_no">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Created From</span>
                                          <input type="text" class="form-control" id="created_from">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Created Upto</span>
                                          <input type="text" class="form-control" id="created_upto">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Departure From</span>
                                          <input type="text" class="form-control selector" id="departure_from">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Departure Upto</span>
                                          <input type="text" class="form-control selector" id="departure_upto">
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Ticket Status</span>
                                          <select class="js-example-basic-single form-control" id="tkt_status">
                                              <option value="">All Status</option>
                                              <?php $a = mysqli_query($ttl->conn(), "select id,name from `tbl_tags` where `idtp`='32' and `del`='0'");
                                              while ($row = mysqli_fetch_array($a)) { ?>
                                                  <option value="<?php echo $row['id']; ?>"><?php echo $row['name']; ?></option>
                                              <?php } ?>
                                          </select>
                                      </div>
                                  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Sale Agent</span>
                                          <select class="js-example-basic-single form-control" id="added_by">
                                              <option value="">All Agent</option>
                                              <?php $a = mysqli_query($ttl->conn(), "select id,CONCAT(`firstname`,' ',`lastname`)name from `tbl_user` where `user_type`='0' and `del`='0' and `status`='0'");
                                              while ($row = mysqli_fetch_array($a)) { ?>
                                                  <option value="<?php echo $row['id']; ?>"><?php echo $row['name']; ?></option>
                                              <?php } ?>
                                          </select>
                                      </div>
                                  </div>
								  <div class="col-lg-3 mt-2">
									  <div class="input-group"> <span class="input-group-text" id="basic-addon1">Ticket Source</span>
										<select class="js-example-basic-single form-control" id="source" >
										  <option value="">Select Ticket Source</option>
										  <?php $a=mysqli_query($ttl->conn(),"select id,name from `tbl_tags` where `idtp`='15' and `del`='0' order by ord");while($row=mysqli_fetch_array($a)){?>
										  <option value="<?php echo $row['id'];?>"><?php echo $row['name'];?></option>
										  <?php }?>
										</select>
									  </div>
								  </div>
                                  <div class="col-lg-3 mt-2">
                                      <div class="input-group">
                                          <span class="input-group-text" id="basic-addon1">Destination</span>
                                          <input type="text" class="form-control" id="destination">
                                      </div>
                                  </div>
                                  <div class="col-lg-12 mt-2">
                                      <button type="button" class="btn btn-warning btn-label right float-start" data-nexttab="v-pills-payment-tab"><i class="ri-arrow-right-line label-icon align-middle fs-16 ms-2"></i>Reset</button>
                                      <button type="button" class="btn btn-info btn-label right float-end" onClick="Searchdata();" data-nexttab="v-pills-payment-tab"><i class="ri-arrow-right-line label-icon align-middle fs-16 ms-2"></i>Search</button>
                                  </div>
                              </div>
                          </div>
                      </div>
                  </div>
              </div>
        <div class="row">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-header">
                <h5 class="card-title mb-0">Ticket List</h5>
              </div>
              <div class="card-body">
                <table id="data_list" class="table table-bordered  nowrap table-striped align-middle" style="width:100%">
                  <thead>
                    <tr>
                      <th>TID</th>
                      <th>Created_On</th> 
                      <th>Name</th>
                        <th>Customer Type</th>
                        <th>Source</th>
                      <th>Email</th>
                      <th>Phone</th>
                      <th>Origin</th>
                      <th>Destination</th> 
                      <th>Depar_Date</th>
                      <th>Arriv_Date</th> 
                      <th>Added_By</th> 
                      <th>Status</th> 
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
        <button class="btn btn-success" onclick="downloadDataTableData()">Download Excel</button>
    </div>
    <?php $ttl->footer();?>
  </div>
</div>
<?php $ttl->footer_script();?> 
	
	    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>

     $(".selector").flatpickr({ changeMonth: true, changeYear: true,dateFormat: 'Y-m-d' }); 
 
     $("#created_from").flatpickr({changeMonth: true,changeYear: true,dateFormat: 'Y-m-d'});
	 $("#created_from").change(function ()
	 { 
		 $("#created_upto").flatpickr({minDate: $("#created_from").val(),changeMonth: true, changeYear: true,dateFormat: 'Y-m-d'}) ;
     }); 
	 
	 $("#created_upto").flatpickr({maxDate: 'today',changeMonth: true,changeYear: true,dateFormat: 'Y-m-d'}) ; 
	 $("#created_upto").change(function ()
	 { 
	 	$("#created_from").flatpickr({maxDate: $("#created_upto").val(),changeMonth: true,changeYear: true,dateFormat: 'Y-m-d'});
     });
	 
 
     
 


  //$(function (){ $('.date_from').flatpickr({ changeMonth: true, changeYear: true,dateFormat: 'Y-m-d', maxDate: '0',yearRange: '1950:' +  new Date().getFullYear().toString() });});
  // $(function (){$('.date_to').flatpickr({ changeMonth: true, changeYear: true,dateFormat: 'Y-m-d', maxDate: '0',yearRange: '1950:' +  new Date().getFullYear().toString() });}); 

 
 
$(document).ready(function() {GetData();});	

function Searchdata()
{
$('#data_list').DataTable().clear().destroy(); 
 GetData();
} 


function UpTruckST(ID)
{ 
	if(confirm("Are you sure you want to change Truck status...?"))
	{	 
	  $.ajax({type: "POST",data: {UpTruckST:'',ID},url: "action.php",dataType: "html",async: false,success: function(data) 
		{
		  $("#resp").html(data);setTimeout(function() { $("#resp").fadeOut('fast');}, 5000);
		  Searchdata();
		}
	  });  		  
	} 
}
function GetData()
{
		var searchdata="";
		/*searchdata="?client_id="+$("#client_id :selected").val(); 
		searchdata= searchdata + "&unit="+$("#unit").val();	
		searchdata= searchdata + "&id_type="+$("#id_type :selected").val();	    
		searchdata= searchdata + "&plate_no="+$("#plate_no").val();	  
		searchdata= searchdata + "&id_user="+$("#id_user :selected").val();  */
		var URL = "ajax/search_ticket.php"+searchdata;
		var dataTable = $('#data_list').DataTable( {
		"processing": true,
		"serverSide": true,
		"aoColumnDefs": [{ "bSortable": false, "aTargets": [0, 1, 2, 3, 4, 5,6,8,9, 10, 11, 12, 13] }, { "bSearchable": false, "aTargets": [0, 1, 2, 3, 4, 5,6,8,9, 10, 11, 12, 13] }],
        "scrollX":        true,
        "scrollCollapse": true,
	    "fixedColumns":   {"leftColumns": 1,"rightColumns": 1,"rightColumns": 2}, 
		"order": [[ 0, "desc" ]],	 
		"ajax":{
			url :URL,
			type: "post", 
			data:{ 
				first_name:$("#first_name").val(),
				last_name:$("#last_name").val(),
                customer_type:$("#customer_type").val(),
                source:$("#source :selected").val(),
				destination:$("#destination").val(),
				email:$("#email").val(),
				phone:$("#phone").val(),
				ticket_id:$("#ticket_id").val(),
				pnr_no:$("#pnr_no").val(),
				created_from:$("#created_from").val(),
				created_upto:$("#created_upto").val(),
				departure_from:$("#departure_from").val(),
				departure_upto:$("#departure_upto").val(),
				tkt_status:$("#tkt_status :selected").val(), 
				added_by:$("#added_by :selected").val(), 
			},
			error: function(){ 
				$(".data_table-error").html("");
				$("#data_table").append('<tbody class="data_table-error"><tr><th colspan="12">No data found in the server</th></tr></tbody>');
				$("#data_table_processing").css("display","none");
				
			},"language": { "processing": '<img src="/ajax/images/loading.gif">' }
		}
	});
}
	
function downloadDataTableData() {
         // Get the DataTable instance
         var table = $('#data_list').DataTable();

         // Get all data (currently displayed in the table)
         var data = table.rows({ search: 'applied' }).data().toArray();

         // Map the data into a format suitable for Excel
         const excelData = data.map(row => ({
             TID: row[0],
             Created_On: row[1],
             Name: row[2],
             Customer_Type: row[3],
             Source: row[4],
             Email: row[5],
             Phone: row[6],
             Origin: row[7],
             Destination: row[8],
             Departure_Date: row[9],
             Arrival_Date: row[10],
             Added_By: row[11],
             Status: $(row[12]).text(), // Extract text from the status HTML
         }));

         // Create a worksheet
         const worksheet = XLSX.utils.json_to_sheet(excelData);

         // Create a workbook
         const workbook = XLSX.utils.book_new();
         XLSX.utils.book_append_sheet(workbook, worksheet, "Ticket List");

         // Export to Excel
         XLSX.writeFile(workbook, "Ticket_List.xlsx");
}
	
</script>
</body>
<!-- Mirrored from themesbrand.com/velzon/html/minimal/tables-datatables.html by HTTrack Website Copier/3.x [XR&CO'2014], Wed, 24 Jan 2024 06:18:03 GMT -->
</html>