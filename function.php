<?php

function getPosts($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM posts ORDER BY id DESC");
    $stmt->execute();
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($posts) > 0) {
        echo json_encode([
            'status' => true,
            'data' => $posts
        ]);
    } else {
        echo json_encode([
            'status' => false,
            'message' => 'No posts found',
            'data' => []
        ]);
    }
}

function getPost($pdo, $id) {
    if (!isset($id) || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode([
            'status' => false,
            'message' => 'Invalid or missing post ID'
        ]);
        return;
    }

    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() === 1) {
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode([
            'status' => true,
            'data' => $post
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'status' => false,
            'message' => 'Post not found with ID: ' . $id
        ]);
    }
}

function addPost($pdo, $data) {
    $title = null;
    $body = '';

    if (is_array($data)) {
        $title = isset($data['title']) ? $data['title'] : null;
        $body = isset($data['body']) ? $data['body'] : '';
    }

    if (!$title || empty(trim($title))) {
        http_response_code(400);
        echo json_encode([
            'status' => false,
            'message' => 'Title is required'
        ]);
        return;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO `posts`(`title`, `body`) VALUES (:title, :body)");
        $stmt->execute([
            ':title' => trim($title),
            ':body' => trim($body)
        ]);

        $id = $pdo->lastInsertId();

        http_response_code(201);
        echo json_encode([
            'status' => true,
            'message' => 'Post created successfully',
            'post_id' => $id,
            'data' => [
                'id' => $id,
                'title' => trim($title),
                'body' => trim($body)
            ]
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
}

function updatePost($pdo, $id, $inputData) {
    if (!isset($id) || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode([
            'status' => false,
            'message' => 'Invalid or missing post ID'
        ]);
        return;
    }

    $checkStmt = $pdo->prepare("SELECT id FROM posts WHERE id = :id");
    $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();

    if ($checkStmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'status' => false,
            'message' => 'Post not found with ID: ' . $id
        ]);
        return;
    }

    $currentStmt = $pdo->prepare("SELECT title, body FROM posts WHERE id = :id");
    $currentStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $currentStmt->execute();
    $currentPost = $currentStmt->fetch(PDO::FETCH_ASSOC);

    $fields = [];
    $params = [':id' => $id];

    if (isset($inputData['title']) && !empty(trim($inputData['title']))) {
        $fields[] = "title = :title";
        $params[':title'] = trim($inputData['title']);
    }

    if (isset($inputData['body'])) {
        $fields[] = "body = :body";
        $params[':body'] = trim($inputData['body']);
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode([
            'status' => false,
            'message' => 'No fields to update'
        ]);
        return;
    }

    $sql = "UPDATE posts SET " . implode(', ', $fields) . " WHERE id = :id";
    $stmt = $pdo->prepare($sql);

    if ($stmt->execute($params)) {
        $updatedStmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id");
        $updatedStmt->bindParam(':id', $id, PDO::PARAM_INT);
        $updatedStmt->execute();
        $updatedPost = $updatedStmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'status' => true,
            'message' => 'Post updated successfully',
            'post_id' => $id,
            'old_data' => $currentPost,
            'updated_data' => $updatedPost
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Error updating post'
        ]);
    }
}

function deletePost($pdo, $id) {
    if (!isset($id) || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode([
            'status' => false,
            'message' => 'Invalid or missing post ID'
        ]);
        return;
    }

    $checkStmt = $pdo->prepare("SELECT id FROM posts WHERE id = :id");
    $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();

    if ($checkStmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'status' => false,
            'message' => 'Post not found with ID: ' . $id
        ]);
        return;
    }

    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        echo json_encode([
            'status' => true,
            'message' => 'Post deleted successfully',
            'post_id' => $id
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Error deleting post'
        ]);
    }
}


