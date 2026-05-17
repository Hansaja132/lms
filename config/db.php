<?php
$SERVERNAME = "localhost";
$USERNAME = "dev";
$PASSWORD = "TestPassword123!";
$DBNAME = "lms";

$conn = mysqli_connect($SERVERNAME, $USERNAME, $PASSWORD, $DBNAME);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
} 
// else {
//     mysqli_select_db($conn, $DBNAME);
// }
?>