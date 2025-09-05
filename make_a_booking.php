  <?php
// ---------------- DATABASE CONNECTION ----------------
require_once("config.php");

$conn = new mysqli(DBHOST, DBUSER, DBPASSWORD, DBDATABASE);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ---------------- HANDLE AJAX CHECK ----------------
if (isset($_POST['action']) && $_POST['action'] === 'check') {
    $roomID = $_POST['roomID'];
    $checkin = $_POST['checkin'];
    $checkout = $_POST['checkout'];

    $sql = "SELECT * FROM booking 
            WHERE roomID = ? 
            AND (check_in_date < ? AND check_out_date > ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo "<span style='color:red;'>SQL Error: " . $conn->error . "</span>";
        exit;
    }
    $stmt->bind_param("iss", $roomID, $checkout, $checkin);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<span style='color:red;'>Room not available for these dates.</span>";
    } else {
        echo "<span style='color:green;'>Room available!</span>";
    }

    $stmt->close();
    $conn->close();
    exit;
}

// ---------------- HANDLE FORM SUBMISSION ----------------
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['action'])) {
    $roomID = $_POST['room'];
    $checkin = $_POST['checkin_date'];
    $checkout = $_POST['checkout_date'];
    $contact = $_POST['contact_number'];
    $extras = $_POST['extras'] ?? '';
    $customerID = 1; // hardcoded for now

    // Double-check availability
    $sql = "SELECT * FROM booking 
            WHERE roomID = ? 
            AND (check_in_date < ? AND check_out_date > ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("SQL error: " . $conn->error);
    }
    $stmt->bind_param("iss", $roomID, $checkout, $checkin);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $message = "<span style='color:red;'>Sorry, room is not available for those dates.</span>";
    } else {
        $sqlInsert = "INSERT INTO booking (roomID, customerID, check_in_date, check_out_date, contact_number, booking_extra)
                      VALUES (?, ?, ?, ?, ?, ?)";
        $stmtInsert = $conn->prepare($sqlInsert);
        $stmtInsert->bind_param("iissss", $roomID, $customerID, $checkin, $checkout, $contact, $extras);

        if ($stmtInsert->execute()) {
            $message = "<span style='color:green;'>Booking successful!</span>";
        } else {
            $message = "<span style='color:red;'>Error: " . $conn->error . "</span>";
        }
        $stmtInsert->close();
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Make a Booking</title>
<link rel="stylesheet" href="https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/jquery-3.7.1.js"></script>
<script src="https://code.jquery.com/ui/1.14.1/jquery-ui.js"></script>
<script>
$(function () {
    // Datepickers
    $("#checkin-date, #checkout-date").datepicker({
        numberOfMonths: 2,
        dateFormat: "yy-mm-dd"
    });

    // AJAX check for availability
    $("#room, #checkin-date, #checkout-date").on("change", function () {
        let roomID = $("#room").val();
        let checkin = $("#checkin-date").val();
        let checkout = $("#checkout-date").val();

        if (roomID && checkin && checkout) {
            $.ajax({
                url: "make_a_booking.php",
                method: "POST",
                data: {
                    action: "check",
                    roomID: roomID,
                    checkin: checkin,
                    checkout: checkout
                },
                success: function (response) {
                    $("#availability-message").html(response);
                }
            });
        }
    });
});
</script>
</head>
<body>
<header>
    <h1>Make a Booking</h1>
    <nav>
        <a href="booking_listing.html">[Return to Booking Listing]</a> |
        <a href="index.php">[Return to Main Page]</a>
    </nav>
</header>

<section id="booking-form">
    <h2>Booking Form</h2>
    <?php if (!empty($message)) echo "<p>$message</p>"; ?>

    <form action="make_a_booking.php" method="POST">
        <p>
            <label for="room">Room (Name, Type, Beds):</label>
            <select name="room" id="room" required>
                <option value="1">Kellie, S, 5</option>
                <option value="2">Johnny, M, 4</option>
            </select>
        </p>

        <p>
            <label for="checkin-date">Check-in Date:</label>
            <input type="text" id="checkin-date" name="checkin_date" placeholder="yyyy-mm-dd" required>
        </p>

        <p>
            <label for="checkout-date">Check-out Date:</label>
            <input type="text" id="checkout-date" name="checkout_date" placeholder="yyyy-mm-dd" required>
        </p>

        <p>
            <label for="contact-number">Contact Number:</label>
            <input type="text" id="contact-number" name="contact_number" placeholder="(###) ### ####" required>
        </p>

        <p>
            <label for="extras">Booking Extras:</label>
            <input type="text" id="extras" name="extras">
        </p>

        <p>
            <input type="submit" value="Add Booking">
            <a href="booking_listing.html">[Cancel]</a>
        </p>
    </form>
    <p id="availability-message"></p>
</section>
</body>
</html>
