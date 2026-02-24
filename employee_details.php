<!DOCTYPE html>
<html>
<head>
  <title>Employee Table</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    body { padding: 20px; }
    .search-box { max-width: 300px; margin-bottom: 20px; }
  </style>
</head>
<body>

<div class="container">
  <a href="index.php" class="btn btn-primary">Back</a> <br><br>
  <h2 class="text-center mb-4">METRO DAIRY EMPLOYEES' CO-OPERATIVE CREDIT SOCIETY LTD. </h2>
  <input type="text" id="search" class="form-control search-box" placeholder="Search by Name or Code">
  <div id="emp_table"></div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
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
    let search = $(this).val();
    loadTable(search);
  });

  // Optional: Auto refresh every 10 seconds
  setInterval(function() {
    loadTable($('#search').val());
  }, 10000);
});







$(document).ready(function(){
  loadTable();

  $('#search').on('keyup', function() {
    let search = $(this).val();
    loadTable(search);
  });

  setInterval(function() {
    loadTable($('#search').val());
  }, 10000);

  // Delegate blur event for editable cells
  $(document).on('blur', '[contenteditable=true]', function() {
    let id = $(this).data('id');
    let column = $(this).data('column');
    let value = $(this).text().trim();

    $.ajax({
      url: "update_employee.php",
      method: "POST",
      data: {id: id, column: column, value: value},
      success: function(data) {
        console.log(data); // Optional: Show status
      }
    });
  });
});

</script>

</body>
</html>