
<?php
header('Content-Type: application/json');
require 'connectDB.php';
require 'function.php';

$method = $_SERVER['REQUEST_METHOD'];


$path = isset($_GET['q']) ? $_GET['q'] : '';
$params = explode('/', trim($path, '/'));
$type = $params[0] ?? '';
$id = $params[1] ?? null;

switch ($method) {
    case 'GET':
        if ($id !== null && is_numeric($id)) {
            getPost($pdo, $id);
        } elseif ($id === null && empty($type)) {
            getPosts($pdo);
        } else {
            http_response_code(404);
            echo json_encode([
                'status' => false,
                'message' => 'Invalid endpoint'
            ]);
        }
        break;

    case 'POST':    
        addPost($pdo, $_POST);
        break;

    case 'PATCH':

        $inputData = [];
        $inputJSON = file_get_contents('php://input');


        $inputData = json_decode($inputJSON, true);


        if ($inputData === null) {
            parse_str(file_get_contents('php://input'), $inputData);
        }

        if ($id !== null && is_numeric($id)) {
            updatePost($pdo, $id, $inputData);
        } else {
            http_response_code(400);
            echo json_encode([
                'status' => false,
                'message' => 'Post ID is required for update'
            ]);
        }
        break;

    case 'DELETE':
        if ($id !== null && is_numeric($id)) {
            deletePost($pdo, $id);
        } else {
            http_response_code(400);
            echo json_encode([
                'status' => false,
                'message' => 'Post ID is required for deletion'
            ]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode([
            'status' => false,
            'message' => 'Method not allowed'
        ]);
}