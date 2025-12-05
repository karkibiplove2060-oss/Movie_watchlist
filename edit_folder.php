<?php

require_once 'includes/auth.php';
$user_id = requireAuth(); 
require_once 'dbconnect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Temporary fallback for testing
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get folder ID from URL
$folder_id = $_GET['id'] ?? null;
if (!$folder_id) {
    header("Location: your_categories.php?error=invalid_id");
    exit;
}

// Fetch folder details
try {
    $stmt = $pdo->prepare("SELECT * FROM folders WHERE FolderID = ? AND user_id = ?");
    $stmt->execute([$folder_id, $user_id]);
    $folder = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$folder) {
        header("Location: your_categories.php?error=folder_not_found");
        exit;
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_folder'])) {
    $folder_name = trim($_POST['folder_name']);
    $description = trim($_POST['description'] ?? '');
    
    // Validate input
    if (empty($folder_name)) {
        $error = "Folder name is required.";
    } elseif (strlen($folder_name) > 100) {
        $error = "Folder name must be less than 100 characters.";
    } else {
        try {
            // Check if folder name already exists for this user (excluding current folder)
            $check_stmt = $pdo->prepare("SELECT FolderID FROM folders WHERE FolderName = ? AND user_id = ? AND FolderID != ?");
            $check_stmt->execute([$folder_name, $user_id, $folder_id]);
            
            if ($check_stmt->fetch()) {
                $error = "A folder with this name already exists.";
            } else {
                // Update folder
                $update_stmt = $pdo->prepare("UPDATE folders SET FolderName = ?, Description = ? WHERE FolderID = ? AND user_id = ?");
                $update_stmt->execute([$folder_name, $description, $folder_id, $user_id]);
                
                if ($update_stmt->rowCount() > 0) {
                    $success = "Folder updated successfully!";
                    // Refresh folder data
                    $stmt = $pdo->prepare("SELECT * FROM folders WHERE FolderID = ? AND user_id = ?");
                    $stmt->execute([$folder_id, $user_id]);
                    $folder = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error = "No changes were made.";
                }
            }
        } catch (PDOException $e) {
            $error = "Error updating folder: " . $e->getMessage();
        }
    }
}

// Handle delete folder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_folder'])) {
    try {
        // Start transaction to ensure data consistency
        $pdo->beginTransaction();
        
        // First, remove movies from this folder
        $remove_stmt = $pdo->prepare("DELETE FROM folder_movies WHERE folder_id = ?");
        $remove_stmt->execute([$folder_id]);
        
        // Then delete the folder
        $delete_stmt = $pdo->prepare("DELETE FROM folders WHERE FolderID = ? AND user_id = ?");
        $delete_stmt->execute([$folder_id, $user_id]);
        
        $pdo->commit();
        
        if ($delete_stmt->rowCount() > 0) {
            $_SESSION['success'] = "Folder deleted successfully!";
            header("Location: your_categories.php");
            exit();
        } else {
            $error = "Failed to delete folder.";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Error deleting folder: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Folder - Movie Watchlist</title>
    <link rel="stylesheet" href="folder.css?v=<?php echo time(); ?>">
    <style>
        .edit-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 0 20px;
        }
        .edit-card {
            background: #0f1626;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.4);
        }
        .edit-title {
            color: #ff1a1a;
            text-align: center;
            font-size: 32px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            color: #fff;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #1b2735;
            color: #fff;
            font-size: 15px;
        }
        .form-control:focus {
            outline: 2px solid #e50914;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: #e50914;
            color: white;
        }
        .btn-primary:hover {
            background: #b0070f;
            transform: scale(1.02);
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background: #c82333;
            transform: scale(1.02);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
            transform: scale(1.02);
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background: #0f1626;
            padding: 30px;
            border-radius: 15px;
            width: 400px;
            text-align: center;
        }
        .modal h3 {
            color: #ff1a1a;
            margin-bottom: 15px;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <nav>
        <a href="your_categories.php">← Back to Folders</a>
        <a href="dashboard.php">Home</a>
    </nav>

    <div class="edit-container">
        <h1 class="edit-title">Edit Folder</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="edit-card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="folder_name" class="form-label">Folder Name *</label>
                    <input type="text" class="form-control" id="folder_name" name="folder_name" 
                           value="<?php echo htmlspecialchars($folder['FolderName']); ?>" 
                           required maxlength="100">
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" 
                              rows="3" maxlength="255"><?php echo htmlspecialchars($folder['Description'] ?? ''); ?></textarea>
                    <small style="color: #ccc;">Optional description for your folder.</small>
                </div>

                <div class="btn-group">
                    <button type="submit" name="update_folder" class="btn btn-primary">Update Folder</button>
                    <button type="button" class="btn btn-danger" onclick="openDeleteModal()">Delete Folder</button>
                    <a href="your_categories.php" class="btn btn-secondary" style="text-decoration: none; text-align: center;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Are you sure you want to delete the folder "<strong><?php echo htmlspecialchars($folder['FolderName']); ?></strong>"?</p>
            <p style="color: #ff6b6b; font-size: 14px; margin-top: 10px;">
                <strong>Warning:</strong> This action cannot be undone. All movies will be removed from this folder.
            </p>
            <div class="modal-buttons">
                <form method="POST" style="display: inline;">
                    <button type="submit" name="delete_folder" class="btn btn-danger">Delete</button>
                </form>
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        function openDeleteModal() {
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                closeDeleteModal();
            }
        }

        // Auto-hide success message after 3 seconds
        const successMsg = document.querySelector('.alert-success');
        if (successMsg) {
            setTimeout(() => {
                successMsg.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>