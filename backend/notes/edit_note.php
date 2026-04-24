<?php
header("Content-Type: application/json");
session_start();
require('../../config.php');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$user_id = $_SESSION['user_id'];

$id       = $_POST['id'] ?? '';
$title    = $_POST['title'] ?? '';
$category = $_POST['category'] ?? '';
$content  = $_POST['content'] ?? '';

$stmt = $conn->prepare("
    UPDATE notes
    SET title=?, category=?, content=?
    WHERE id=? AND user_id=?
");

$stmt->bind_param("sssii", $title, $category, $content, $id, $user_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Notulensi berhasil diupdate"]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal update notulensi"]);
}
?>
