<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

$filePath = __DIR__ . "/data.json";

function bacaData($path) {
    if (!file_exists($path)) {
        return [];
    }
    $isi = file_get_contents($path);
    $data = json_decode($isi, true);
    return is_array($data) ? $data : [];
}

function simpanData($path, $data) {
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$method = $_SERVER["REQUEST_METHOD"];
$data = bacaData($filePath);
$input = json_decode(file_get_contents("php://input"), true);
if (!is_array($input)) {
    $input = [];
}

$id = isset($_GET["id"]) ? (int) $_GET["id"] : (isset($input["id"]) ? (int) $input["id"] : null);

switch ($method) {
    case "GET":
        if ($id !== null) {
            foreach ($data as $item) {
                if ((int) $item["id"] === $id) {
                    echo json_encode([
                        "status" => "success",
                        "data" => $item
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            http_response_code(404);
            echo json_encode([
                "status" => "error",
                "message" => "Data dengan ID $id tidak ditemukan"
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                "status" => "success",
                "total" => count($data),
                "data" => $data
            ], JSON_UNESCAPED_UNICODE);
        }
        break;

    case "POST":
        if (empty($input["judul"]) || empty($input["kategori"])) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "Field 'judul' dan 'kategori' wajib diisi"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $maxId = 0;
        foreach ($data as $item) {
            if ((int) $item["id"] > $maxId) {
                $maxId = (int) $item["id"];
            }
        }

        $itemBaru = [
            "id" => $maxId + 1,
            "judul" => $input["judul"],
            "kategori" => $input["kategori"],
            "tanggal" => $input["tanggal"] ?? date("d F Y"),
            "ringkasan" => $input["ringkasan"] ?? "",
            "konten" => $input["konten"] ?? ""
        ];

        $data[] = $itemBaru;
        simpanData($filePath, $data);

        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Data berhasil ditambahkan",
            "data" => $itemBaru
        ], JSON_UNESCAPED_UNICODE);
        break;

    case "PUT":
        if ($id === null) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "ID wajib disertakan untuk mengubah data"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        foreach ($data as $index => $item) {
            if ((int) $item["id"] === $id) {
                $data[$index] = [
                    "id" => $id,
                    "judul" => $input["judul"] ?? $item["judul"],
                    "kategori" => $input["kategori"] ?? $item["kategori"],
                    "tanggal" => $input["tanggal"] ?? $item["tanggal"],
                    "ringkasan" => $input["ringkasan"] ?? $item["ringkasan"],
                    "konten" => $input["konten"] ?? $item["konten"]
                ];
                simpanData($filePath, $data);

                echo json_encode([
                    "status" => "success",
                    "message" => "Data berhasil diperbarui",
                    "data" => $data[$index]
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "Data dengan ID $id tidak ditemukan"
        ], JSON_UNESCAPED_UNICODE);
        break;

    case "DELETE":
        if ($id === null) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "ID wajib disertakan untuk menghapus data"
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        foreach ($data as $index => $item) {
            if ((int) $item["id"] === $id) {
                array_splice($data, $index, 1);
                simpanData($filePath, $data);

                echo json_encode([
                    "status" => "success",
                    "message" => "Data dengan ID $id berhasil dihapus"
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "Data dengan ID $id tidak ditemukan"
        ], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(405);
        echo json_encode([
            "status" => "error",
            "message" => "Method tidak diizinkan"
        ], JSON_UNESCAPED_UNICODE);
        break;
}