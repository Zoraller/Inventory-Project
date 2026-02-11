<?php
/* Template Name: Inventory Dashboard */

// WordPress database integration
global $wpdb, $current_user;

// Get current user
$user = wp_get_current_user();

// Allowed roles (from your original code)
$allowed_roles = array('administrator', 'um_registrar-role', 'um_ldhr-role', 'um_special-staff', 'um_special-role', 'um_staff', 'um_custodians', 'um_housing-role', 'um_finance-role', 'um_student');
if (!array_intersect($allowed_roles, $user->roles)) {
    echo "<h3>You are not allowed to view this page.</h3>";
    return;
}

// Handle add item
if (isset($_POST['add_item'])) {
    $item_name = sanitize_text_field($_POST['item_name']);
    $unique_code = sanitize_text_field($_POST['unique_code']);
    $category = sanitize_text_field($_POST['category']);
    $location = sanitize_text_field($_POST['location']);
    $department = sanitize_text_field($_POST['department']);
    $manager_assigned = sanitize_text_field($_POST['manager_assigned']);
    $status = sanitize_text_field($_POST['status']);
    $wpdb->insert("inventory_items", array(
        'item_name' => $item_name,
        'unique_code' => $unique_code,
        'category' => $category,
        'location' => $location,
        'department' => $department,
        'manager_assigned' => $manager_assigned,
        'status' => $status
    ));
    wp_redirect($_SERVER['REQUEST_URI']);
    exit;
}

// Fetch selected month/year (if needed for filtering)
$month_data = $wpdb->get_row($wpdb->prepare("SELECT * FROM temp_ict_selected_yearmonth WHERE staff_id = %s", $current_user->user_login), ARRAY_A);
$gmonthn = strtoupper($month_data['month_name'] ?? '');
$gytear = $month_data['year_date'] ?? '';

// Convert month to number
$months = ['JANUARY' => 1, 'FEBRUARY' => 2, 'MARCH' => 3, 'APRIL' => 4, 'MAY' => 5, 'JUNE' => 6, 'JULY' => 7, 'AUGUST' => 8, 'SEPTEMBER' => 9, 'OCTOBER' => 10, 'NOVEMBER' => 11, 'DECEMBER' => 12];
$month_num = $months[$gmonthn] ?? 1;
$createfullmnst = sprintf('%04d-%02d-01', $gytear, $month_num);
$endmonth = sprintf('%04d-%02d-31', $gytear, $month_num);

// Fetch facilities data (as in your pasted code)
$dpbooke = $wpdb->get_results($wpdb->prepare("
    SELECT * FROM facilities_reservation 
    WHERE technical_needed LIKE '%%tech%%' 
    AND date BETWEEN %s AND %s 
    AND (tech_status IS NULL OR tech_status != 'COMPLETED') 
    ORDER BY date DESC
", $createfullmnst, $endmonth), ARRAY_A);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unified Inventory Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <div class="card-style mb-30">
                    <!-- HEADER -->
                    <div class="d-flex justify-content-end align-items-center mb-3">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                            ADD ITEM
                        </button>
                    </div>
                    <br>
                    <!-- BOOTSTRAP TAB -->
                    <ul class="nav nav-tabs" id="myTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#added" type="button">
                                Added Item
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#update" type="button">
                                Update Item
                            </button>
                        </li>
                    </ul>
                    <!-- TAB CONTENT -->
                    <div class="tab-content mt-3">
                        <div class="tab-pane fade show active" id="added">
                            <div>
                                <table id="addeditem" style="width: 100%" class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>No.</th>
                                            <th>UNIQUE CODE KEY</th>
                                            <th>ITEM NAME</th>
                                            <th>CATEGORY</th>
                                            <th>LOCATION</th>
                                            <th>DEPARTMENT</th>
                                            <th>MANAGER ASSIGNED</th>
                                            <th>STATUS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $timezone = +8; // (GMT +8:00) Philippines
                                        $dtimenow = gmdate("Y-m-d", time() + 3600 * ($timezone + date("I")));
                                        $gmonthn = $gmonthn;
                                        $gytear = $gytear;
                                        $months = [];
                                        for ($i = 1; $i <= 12; $i++) {
                                            $months[] = date('F', mktime(0, 0, 0, $i, 1));
                                        }
                                        foreach ($months as $key => $vsdfalue) {
                                            $fullmonthly = strtoupper($vsdfalue);
                                            if ($fullmonthly === $gmonthn) {
                                                $keyvale = $key;
                                                break;
                                            }
                                        }
                                        $addzeo = $keyvale + 1;
                                        $fzl = ($addzeo < 10) ? "0" . $addzeo : $addzeo;
                                        $month = $addzeo;
                                        $createfullmnst = $gytear . "-" . $fzl . "-01";
                                        $endmonth = $gytear . "-" . $fzl . "-31";
                                        $tecstarfrmt = $fzl . "/01/" . $gytear;
                                        $techendfrm = $fzl . "/31/" . $gytear;
                                        $dpbooke = $wpdb->get_results("SELECT * FROM `facilities_reservation` WHERE technical_needed LIKE '%tech%' AND date BETWEEN '$createfullmnst' AND '$endmonth' AND (tech_status IS NULL OR tech_status != 'COMPLETED') ORDER BY date DESC");
                                        foreach ($dpbooke as $kvfalue) {
                                            ?>
                                            <tr style="
                                                <?php
                                                if (is_null($kvfalue->tech_status) || empty($kvfalue->tech_status)) {
                                                    echo 'background-color:#ff5252; color:#fff';
                                                } elseif ($kvfalue->tech_status == 'ONGOING SETUP') {
                                                    echo 'background-color:orange;';
                                                } elseif ($kvfalue->tech_status == 'COMPLETED') {
                                                    echo 'background-color:lightgreen;';
                                                }
                                                ?>
                                            ">
                                                <td><?php echo $kvfalue->id; ?></td>
                                                <td><?php echo strtoupper($kvfalue->requestor); ?></td>
                                                <td>
                                                    <?php
                                                    $dteas = date_create($kvfalue->date);
                                                    $dformsr = date_format($dteas, "M/d/Y ");
                                                    $dteasa = date_create($kvfalue->date_end);
                                                    $dformsrf = date_format($dteasa, "M/d/Y ");
                                                    $tstart = $kvfalue->timestart;
                                                    $timeout = $kvfalue->timeout;
                                                    echo "Start: " . $dformsr . " " . $tstart . " <br> End: " . $dformsrf . " " . $timeout;
                                                    ?>
                                                </td>
                                                <td>
                                                    <a href="#" onclick="updfunction('<?php echo $kvfalue->id; ?>')" data-bs-toggle="modal" data-bs-target="#addTutorials">
                                                        <?php
                                                        $gfirstkey = explode(',', $kvfalue->facilities_needed);
                                                        if (!empty(strtoupper($gfirstkey[0]))) {
                                                            echo "<h5 style='color:blue'>" . strtoupper($gfirstkey[0]) . "</h5>";
                                                        } else {
                                                            echo "<h5 style='color:blue'>BLANK</h5>";
                                                        }
                                                        ?>
                                                    </a>
                                                </td>
                                                <td><?php echo $kvfalue->descriptions_purpose; ?></td>
                                                <td><?php echo str_replace(",", "<br>", $kvfalue->technical_needed); ?></td>
                                                <td><?php echo $kvfalue->technical_notes; ?></td>
                                                <td><?php echo $kvfalue->costing_tec_faci; ?></td>
                                            </tr>
                                            <?php
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="update">
                            <!-- Placeholder for Update Item tab content -->
                            <p>Update Item content goes here.</p>
                        </div>
                    </div>
                    <br>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addItemModalLabel">Add New Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="item_name" class="form-label">Item Name</label>
                            <input type="text" class="form-control" id="item_name" name="item_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="unique_code" class="form-label">Unique Code Key</label>
                            <input type="text" class="form-control" id="unique_code" name="unique_code" required>
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <input type="text" class="form-control" id="category" name="category">
                        </div>
                        <div class="mb-3">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location">
                        </div>
                        <div class="mb-3">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="department" name="department">
                        </div>
                        <div class="mb-3">
                            <label for="manager_assigned" class="form-label">Manager Assigned</label>
                            <input type="text" class="form-control" id="manager_assigned" name="manager_assigned">
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                                <option value="Pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="add_item" class="btn btn-primary">Add Item</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Tech Status Modal -->
    <div class="modal fade" id="addTutorials" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5">Update Tech Status</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="post" class="row">
                        <div>
                            <label for="atuttile" class="form-label">Tech Status:</label>
                            <select name="techstat" id="techstatx">
                                <option value="ONGOING SETUP">ONGOING SETUP</option>
                                <option value="COMPLETED">COMPLETED</option>
                            </select>
                            <input type="hidden" name="seltexssts" id="seltexssts">
                        </div>
                        <div>
                            <label for="remarktech" class="form-label">Tech Remarks:</label>
                            <textarea rows="30" cols="50" id="techremark" name="techremark" style="overflow: auto; resize: both;"></textarea>
                        </div>
                        <input type="hidden" name="staffid" id="staffid" value="<?php echo $current_user->user_login; ?>">
                        <input type="hidden" id="primkeys" name="primkeys">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-info" name="updTechstat">Update</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#addeditem').DataTable({
                dom: 'Bfrtip',
                buttons: ['excel'],
                pageLength: 10,
                responsive: true
            });
        });

        function updfunction(id) {
            document.getElementById('primkeys').value = id;
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
