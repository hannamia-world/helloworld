<?php
$con = mysqli_connect("localhost", "root", "", "request_db");

if(!$con){
    die("Database connection failed: " . mysqli_connect_error());
}



?>