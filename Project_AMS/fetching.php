<?php
include 'db.php';
// Use to retrieve the Member Details
$group_id = $_GET['group_id'];
$group_name = $_GET['group_name'];      
$block = $_GET['block'];    

$query = "SELECT * FROM members WHERE group_id = $group_id";
$result = mysqli_query($conn, $query);

if (!$result) {
    echo "Error fetching members: " . mysqli_error($conn);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Group Members</title>
    <link rel="stylesheet" href="newGroup.css">
</head>
<body>
<!-- Header -->
<header>
    <h1>SHG - Members</h1>
</header>


<div class="action-container">
        <h2>Manage Members</h2>
        <div class="button-group">
        <a href="add_member.php?group_id=<?php echo urlencode($group_id); ?>&group_id=<?php echo $group_id; ?>&group_name=<?php echo $group_name; ?>&block=<?php echo $block; ?>" class="button">Add New Member</a>
        <a href="delete_members.php?group_id=<?php echo urlencode($group_id); ?>&group_id=<?php echo $group_id; ?>&group_name=<?php echo $group_name; ?>&block=<?php echo $block; ?>" class="button">Delete a Member</a>
        <a href="edit_groups.php?id=<?php echo urlencode($group_id); ?>" class="button">Edit Group</a>
        <a href="logout.php" style="display: inline-block; padding: 10px 20px; font-size: 16px; color: #fff; background-color: red; text-decoration: none; border-radius: 5px; transition: background-color 0.3s ease;">Logout</a>

        </div>
    </div>


<!-- Content Section -->
<div class="container">
    <h2> <?php echo $group_name; ?> : Group Members </h2>
    <ul>
        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
            <li>
                <a href="members_details.php?id=<?php echo $row['id']; ?>&group_id=<?php echo $group_id; ?>&group_name=<?php echo $group_name; ?>&block=<?php echo $block; ?>">
                    Member Name: <?php echo $row['member_name']; ?>
                </a>
            </li>
        <?php } ?>
    </ul>
</div>
<!--<a href="groups.php" class="button">Back to Blocks</a>-->
<a href="groups.php?block=<?php echo $block; ?>" class="back-button" >Go back </a>

<!-- Footer -->
<footer>
    <p>&copy; 2024 Guezou Attendance Management | All rights reserved</p>
</footer>
</body>
</html>