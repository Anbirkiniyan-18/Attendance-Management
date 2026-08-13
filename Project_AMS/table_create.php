<?php
include "db.php";

$sql = "CREATE TABLE IF NOT EXISTS student(
id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(20) NOT NULL,
reg_no VARCHAR(20),
dep VARCHAR(20),
rel VARCHAR(20),
year VARCHAR(20)
)";

if(!$conn->query($sql)===TRUE)
{
   die("Connection error".$conn->connect_error);
}