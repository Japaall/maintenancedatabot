<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ====== KONFIGURASI ======
$token = "8746155339:AAGGjJLIt0d6kC53N-2H7Sh04Y0-k7uRnR8";
$url = "https://api.telegram.org/bot$token/";

// Database (opsional dulu, bisa dikosongkan kalau mau test awal)
$db = null;

// ====== DEBUG LOG ======
$content = file_get_contents("php://input");
file_put_contents("log.txt", $content . PHP_EOL, FILE_APPEND);

$update = json_decode($content, true);
if (!$update) {
    echo "NO UPDATE";
    exit;
}

// ====== AMBIL DATA TELEGRAM ======
$chat_id = $update["message"]["chat"]["id"] ?? null;
$text = $update["message"]["text"] ?? "";

// ====== WHITELIST ======
$authorized_users = [6210712826]; 

if (!in_array($chat_id, $authorized_users)) {
    sendMessage($chat_id, "⛔ Akses ditolak.");
    exit;
}

// ====== COMMAND ======
if ($text == "/start") {
    sendMessage($chat_id, "Bot aktif. Gunakan /input untuk kirim data.");
}

// INPUT DATA
elseif (strpos($text, "/input") === 0) {
    $data = trim(substr($text, 6));

    if (empty($data)) {
        sendMessage($chat_id, "Contoh:\n/input Mesin A, Ampere 10");
    } else {
        if ($db) {
            $data = mysqli_real_escape_string($db, $data);
            $query = "INSERT INTO monitoring_data (chat_id, isi_chat, status) 
                      VALUES ('$chat_id', '$data', 'draft')";
            
            if (mysqli_query($db, $query)) {
                $id = mysqli_insert_id($db);
                sendMessage($chat_id, "Data disimpan (ID: $id)\nKetik /save $id");
            } else {
                sendMessage($chat_id, "DB error.");
            }
        } else {
            sendMessage($chat_id, "DB belum terkoneksi.\nData: $data");
        }
    }
}

// SAVE DATA
elseif (strpos($text, "/save") === 0) {
    $id = trim(substr($text, 5));

    if ($db) {
        mysqli_query($db, "UPDATE monitoring_data 
                          SET status='save' 
                          WHERE id='$id' AND chat_id='$chat_id'");

        if (mysqli_affected_rows($db) > 0) {
            sendMessage($chat_id, "Data $id berhasil disimpan.");
        } else {
            sendMessage($chat_id, "ID tidak ditemukan.");
        }
    } else {
        sendMessage($chat_id, "DB belum terkoneksi.");
    }
}

// DEFAULT RESPONSE
else {
    sendMessage($chat_id, "Perintah tidak dikenali.\nGunakan /input atau /start");
}

// ====== FUNCTION SEND MESSAGE ======
function sendMessage($chat_id, $message) {
    global $url;

    $api = $url . "sendMessage";

    $data = [
        "chat_id" => $chat_id,
        "text" => $message
    ];

    $options = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json",
            'content' => json_encode($data),
        ]
    ];

    $context = stream_context_create($options);
    file_get_contents($api, false, $context);
}
?>