<?php
session_start();

// Tüm oturum değişkenlerini temizle
$_SESSION = [];

// Oturumu yok et
session_unset();
session_destroy();

// Tarayıcı önbelleğini kapat (geri tuşu ile giriş ekranını bypass edemesin)
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Giriş ekranına yönlendir
header("Location: index.php");
exit;
