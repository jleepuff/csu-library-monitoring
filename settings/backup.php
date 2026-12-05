<?php

require_once "../config/database.php";

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| Database Name
|--------------------------------------------------------------------------
*/

$database_name = "csu_library_monitoring";

$db_res = $conn->query("SELECT DATABASE() AS db_name");

if ($db_res && ($db_row = $db_res->fetch_assoc()) && !empty($db_row["db_name"])) {
    $database_name = $db_row["db_name"];
}


/*
|--------------------------------------------------------------------------
| Backup Filename
|--------------------------------------------------------------------------
*/

$filename =
    $database_name . "_" .
    date("Y-m-d_H-i-s") .
    ".sql";


/*
|--------------------------------------------------------------------------
| Set Download Headers
|--------------------------------------------------------------------------
*/

header("Content-Type: application/sql");
header(
    "Content-Disposition: attachment; filename=\"$filename\""
);
header("Pragma: no-cache");
header("Expires: 0");


/*
|--------------------------------------------------------------------------
| Start Backup
|--------------------------------------------------------------------------
*/

echo "-- =====================================================\n";
echo "-- CSU LIBRARY MONITORING SYSTEM DATABASE BACKUP\n";
echo "-- Database: " . $database_name . "\n";
echo "-- Date: " . date("Y-m-d H:i:s") . "\n";
echo "-- =====================================================\n\n";

echo "SET FOREIGN_KEY_CHECKS=0;\n\n";


/*
|--------------------------------------------------------------------------
| Get Tables
|--------------------------------------------------------------------------
*/

$tables_result = $conn->query("SHOW TABLES");


if (!$tables_result) {

    echo "-- ERROR: Unable to retrieve database tables.\n";

    exit();
}


while ($table_row = $tables_result->fetch_row()) {

    $table_name = $table_row[0];


    echo "-- -----------------------------------------------------\n";
    echo "-- Table: `$table_name`\n";
    echo "-- -----------------------------------------------------\n\n";


    /*
    |--------------------------------------------------------------------------
    | Table Structure
    |--------------------------------------------------------------------------
    */

    $create_result = $conn->query(
        "SHOW CREATE TABLE `$table_name`"
    );


    if ($create_result) {

        $create_row = $create_result->fetch_assoc();

        $create_sql = $create_row["Create Table"];


        echo "DROP TABLE IF EXISTS `$table_name`;\n";

        echo $create_sql . ";\n\n";
    }


    /*
    |--------------------------------------------------------------------------
    | Table Data
    |--------------------------------------------------------------------------
    */

    $data_result = $conn->query(
        "SELECT * FROM `$table_name`"
    );


    if (
        $data_result &&
        $data_result->num_rows > 0
    ) {

        while (
            $data_row =
            $data_result->fetch_assoc()
        ) {

            $columns = [];
            $values = [];


            foreach (
                $data_row as $column => $value
            ) {

                $columns[] =
                    "`" . $conn->real_escape_string(
                        $column
                    ) . "`";


                if ($value === null) {

                    $values[] = "NULL";

                } else {

                    $values[] =
                        "'" .
                        $conn->real_escape_string(
                            $value
                        ) .
                        "'";
                }
            }


            echo "INSERT INTO `$table_name` ";

            echo "(" .
                implode(", ", $columns) .
                ") VALUES ";

            echo "(" .
                implode(", ", $values) .
                ");\n";
        }


        echo "\n";
    }
}


echo "SET FOREIGN_KEY_CHECKS=1;\n";

exit();

?>