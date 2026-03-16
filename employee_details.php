<!DOCTYPE html>
<html>
<head>
  <title>Employee Management | Metro Dairy</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body{
    background: linear-gradient(135deg,#0f2027,#203a43,#2c5364);
    min-height:100vh;
    font-family:'Segoe UI',sans-serif;
    color:white;
}
.glass-card{
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(15px);
    border-radius:20px;
    padding:30px;
}
.table{ color:white; }
.table thead{ background:rgba(255,255,255,0.15); }
.table tbody tr{ background:rgba(255,255,255,0.05); }
.modal-content{ background:#1f2d3a; color:white; }
.form-control{ background:#2b3e50; color:white; border:1px solid #444; }
</style>
</head>
<body>

<div class="container py-5">
  <div class="glass-card">

    <div class="d-flex justify-content-between mb-4">
        <h3><i class="bi bi-people-fill"></i> Employee Management</h3>
        <a href="index.php" class="btn btn-warning">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    <input style="background-color:white; color:black;" type="text" id="search" class="form-control mb-3" placeholder="Search Employee by Name or Code">

    <div id="emp_table" class="table-responsive"></div>

  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">

      <div class="modal-header">
        <h5>Edit Employee</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" id="edit_id">

        <div class="mb-3">
            <label>Emp Name</label>
            <input type="text" id="edit_name" class="form-control">
        </div>

        <div class="mb-3">
            <label>Joining Date</label>
            <input type="date" id="edit_joining_date" class="form-control">
        </div>

        <div class="mb-3">
            <label>Retirement Date</label>
            <input type="date" id="edit_retirement_date" class="form-control">
        </div>

        <div class="mb-3">
            <label>Nominee Name</label>
            <input type="text" id="edit_nominee" class="form-control">
        </div>

        <div class="mb-3">
            <label>Nominee Relation</label>
            <input type="text" id="edit_nominee_relation" class="form-control">
        </div>

        <div class="mb-3">
            <label>Salary</label>
            <input type="number" id="edit_salary" class="form-control">
        </div>

      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" id="saveEdit">Save Changes</button>
      </div>

    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>

function loadTable(query = '') {
  $.ajax({
    url: "fetch_employees.php",
    method: "POST",
    data: {query: query},
    success: function(data) {
      $('#emp_table').html(data);
    }
  });
}

$(document).ready(function(){

  loadTable();

  $('#search').on('keyup', function() {
    loadTable($(this).val());
  });

  // Edit button click
  $(document).on('click', '.editBtn', function(){

      let id = $(this).data('id');

      $.ajax({
          url: "get_employee.php",
          method: "POST",
          data: {id: id},
          dataType: "json",
          success: function(data){

              $('#edit_id').val(data.id);
              $('#edit_name').val(data.emp_name);
              $('#edit_joining_date').val(data.joining_date);
              $('#edit_retirement_date').val(data.retirement_date);
              $('#edit_nominee').val(data.nominee_name);
              $('#edit_nominee_relation').val(data.nominee_relation);
              $('#edit_salary').val(data.salary);

              new bootstrap.Modal(document.getElementById('editModal')).show();
          }
      });
  });

  // Save Edit
  $('#saveEdit').click(function(){

      $.ajax({
          url: "update_employee.php",
          method: "POST",
          data: {
              id: $('#edit_id').val(),
              emp_name: $('#edit_name').val(),
              joining_date: $('#edit_joining_date').val(),
              retirement_date: $('#edit_retirement_date').val(),
              nominee_name: $('#edit_nominee').val(),
              nominee_relation: $('#edit_nominee_relation').val(),
              salary: $('#edit_salary').val()
          },
          success: function(response){
              loadTable();
              bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
          }
      });

  });

});
</script>

</body>
</html>