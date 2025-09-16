<?php
// show errors while testing (remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

$server = "localhost";
$username = "root";
$password = "";
$dbname = "trip";

// Create connection
$con = mysqli_connect($server, $username, $password, $dbname);
if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($con, "utf8mb4");

// ---------- DELETE (safe) ----------
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']); // force integer
    $stmt = mysqli_prepare($con, "DELETE FROM trip WHERE sno = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: index.php?msg=deleted");
        exit;
    } else {
        $err = mysqli_error($con);
        mysqli_stmt_close($stmt);
        die("Delete failed: $err");
    }
}

// ---------- UPDATE (safe) ----------
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $age = intval($_POST['age']);
    $gender = trim($_POST['gender']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $desc = trim($_POST['desc']);

    $stmt = mysqli_prepare($con, "UPDATE trip SET name=?, age=?, gender=?, email=?, phone=?, other=? WHERE sno=?");
    // types: name(s), age(i), gender(s), email(s), phone(s), other(s), id(i)
    mysqli_stmt_bind_param($stmt, "sissssi", $name, $age, $gender, $email, $phone, $desc, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: index.php?msg=updated");
        exit;
    } else {
        $err = mysqli_error($con);
        mysqli_stmt_close($stmt);
        die("Update failed: $err");
    }
}

// ---------- INSERT (safe) ----------
if (isset($_POST['save'])) {
    $name = trim($_POST['name']);
    $age = intval($_POST['age']);
    $gender = trim($_POST['gender']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $desc = trim($_POST['desc']);

    $stmt = mysqli_prepare($con, "INSERT INTO trip (name, age, gender, email, phone, other, dt) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    mysqli_stmt_bind_param($stmt, "sissss", $name, $age, $gender, $email, $phone, $desc);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: index.php?msg=inserted");
        exit;
    } else {
        $err = mysqli_error($con);
        mysqli_stmt_close($stmt);
        die("Insert failed: $err");
    }
}

// ---------- FETCH DATA ----------
$result = mysqli_query($con, "SELECT * FROM trip ORDER BY sno DESC");

// If editing, get the record safely
$editData = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = mysqli_prepare($con, "SELECT sno, name, age, gender, email, phone, other FROM trip WHERE sno = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $editData = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Form</title>
    <style>
        body{font-family: Arial, Helvetica, sans-serif; padding:20px;}
        table { width:100%; border-collapse: collapse; margin-top: 20px;}
        th, td { border:1px solid #333; padding:10px; text-align:center;}
        th { background:#444; color:#fff;}
        .btn { padding:8px 15px; margin:5px; cursor:pointer;}
        .msg { padding:10px; background:#dfd; border:1px solid #6c6; margin-bottom:10px;}
        input, textarea { padding:8px; margin:5px 0; width:100%; box-sizing:border-box;}
        .form-row { max-width:600px; }
    </style>
</head>
<body>
    <h1>Welcome to JC SWAT KALAM Trip Form</h1>

    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] === 'deleted'): ?>
            <div class="msg">Record deleted successfully.</div>
        <?php elseif ($_GET['msg'] === 'updated'): ?>
            <div class="msg">Record updated successfully.</div>
        <?php elseif ($_GET['msg'] === 'inserted'): ?>
            <div class="msg">Record inserted successfully.</div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Add / Update Form -->
    <?php if ($editData): ?>
        <h2>Edit Participant</h2>
        <form action="index.php" method="post" class="form-row">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($editData['sno']); ?>">
            <label>Name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($editData['name']); ?>" required>
            <label>Age</label>
            <input type="number" name="age" value="<?php echo htmlspecialchars($editData['age']); ?>" required>
            <label>Gender</label>
            <input type="text" name="gender" value="<?php echo htmlspecialchars($editData['gender']); ?>" required>
            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($editData['email']); ?>" required>
            <label>Phone</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($editData['phone']); ?>" required>
            <label>Other</label>
            <textarea name="desc" rows="4"><?php echo htmlspecialchars($editData['other']); ?></textarea>
            <button type="submit" name="update" class="btn">Update</button>
            <a href="index.php" class="btn">Cancel</a>
        </form>
    <?php else: ?>
        <h2>Join the Trip</h2>
        <form action="index.php" method="post" class="form-row">
            <label>Name</label>
            <input type="text" name="name" placeholder="Enter your name" required>
            <label>Age</label>
            <input type="number" name="age" placeholder="Enter your age" required>
            <label>Gender</label>
            <input type="text" name="gender" placeholder="Enter your gender" required>
            <label>Email</label>
            <input type="email" name="email" placeholder="Enter your email" required>
            <label>Phone</label>
            <input type="text" name="phone" placeholder="Enter your phone" required>
            <label>Other information</label>
            <textarea name="desc" placeholder="Other information"></textarea>
            <button type="submit" name="save" class="btn">Submit</button>
        </form>
    <?php endif; ?>

    <!-- Display Table -->
    <h2>Registered Participants</h2>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
        <table>
            <tr>
                <th>ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Email</th><th>Phone</th><th>Other Info</th><th>Submitted At</th><th>Actions</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['sno']); ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['age']); ?></td>
                <td><?php echo htmlspecialchars($row['gender']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td><?php echo htmlspecialchars($row['other']); ?></td>
                <td><?php echo htmlspecialchars($row['dt']); ?></td>
                <td>
                    <a href="index.php?edit=<?php echo $row['sno']; ?>">Edit</a> |
                    <a href="index.php?delete=<?php echo $row['sno']; ?>" onclick="return confirm('Are you sure you want to delete this record?');">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: echo "<p>No records found.</p>"; endif; ?>
</body>
</html>
