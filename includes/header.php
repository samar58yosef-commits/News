<?php
if (!isset($_SESSION)) session_start();
if (!isset($_SESSION['login'])) {
  header("Location: index.php");
  exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title><?= $pageTitle ?? 'نظام إدارة الأخبار'; ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Cairo', sans-serif;
      background: #f8f9fa;
      margin: 0;
      padding: 0;
    }

    .topbar {
      background-color: #343a40;
      color: #fff;
      padding: 1rem 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .topbar h1 {
      margin: 0;
      font-size: 1.2rem;
    }

    .btn-dashboard {
      background-color: #0d6efd;
      color: white;
      padding: 0.5rem 1rem;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      transition: background 0.3s ease;
    }

    .btn-dashboard:hover {
      background-color: #0b5ed7;
      text-decoration: none;
      color: white;
    }

    .page-container {
      padding: 2rem;
    }
  </style>
</head>
<body>

<div class="topbar">
  <h1><?= $pageTitle ?? 'نظام الأخبار' ?></h1>
  <a href="dashboard.php" class="btn-dashboard"><i class="fas fa-home"></i> العودة للداشبورد</a>
</div>

<div class="page-container">
