<?php
require_once 'includes/auth.php';
$user_id = requireAuth();
require_once 'dbconnect.php';

// Add cache control headers
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Display success/error messages
if (isset($_SESSION['success'])) {
    echo '<div class="success-msg">' . htmlspecialchars($_SESSION['success']) . '</div>';
    unset($_SESSION['success']);
}

if (isset($_SESSION['folder_errors'])) {
    foreach ($_SESSION['folder_errors'] as $error) {
        echo '<div class="error-msg">' . htmlspecialchars($error) . '</div>';
    }
    unset($_SESSION['folder_errors']);
}

if (isset($_SESSION['error'])) {
    echo '<div class="error-msg">' . htmlspecialchars($_SESSION['error']) . '</div>';
    unset($_SESSION['error']);
}

// Pre-fill form data if there was an error
$folderFormData = $_SESSION['folder_form_data'] ?? [];
unset($_SESSION['folder_form_data']);

// Handle search and filter parameters
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Build SQL query
$sql = "SELECT * FROM folders WHERE user_id = ?";
$params = [$user_id];

if (!empty($search)) {
    $sql .= " AND (FolderName LIKE ? OR Description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

switch ($sort) {
    case 'oldest':
        $sql .= " ORDER BY CreatedAt ASC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY FolderName ASC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY FolderName DESC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY CreatedAt DESC";
        break;
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $folders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}

function removeFilter($param) {
    $params = $_GET;
    unset($params[$param]);
    return 'your_categories.php?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Your Folders - Movie Watchlist</title>
  <link rel="stylesheet" href="folder.css?v=<?= time() ?>" />
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
</head>
<body>
  <nav class="navbar">
    <div class="nav-left">
      <a href="dashboard.php" class="nav-link">Home</a>
      <a href="your_categories.php" class="nav-link active">Your Folders</a>
    </div>
    <div class="nav-right">
      <a href="logout.php" class="nav-link">Logout</a>
    </div>
  </nav>

  <section class="dashboard-header">
    <h1>Your Folders</h1>
    <p>Organize your movie collections</p>
    <button id="openCreateFolder" class="add-btn">+ Create Folder</button>
  </section>

  <!-- SEARCH AND FILTER SECTION -->
  <div class="filter-section">
    <div class="filter-group">
      <label>Search Folders</label>
      <input type="text" id="searchInput" placeholder="Search by name or description..." 
             value="<?php echo htmlspecialchars($search); ?>">
    </div>
    <div class="filter-group">
      <label>Sort By</label>
      <select id="sortFilter">
        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
        <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
        <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name A-Z</option>
        <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name Z-A</option>
      </select>
    </div>
    <button id="applyFilters" class="save-btn">Apply</button>
    <?php if (!empty($search) || $sort !== 'newest'): ?>
      <button id="resetFilters" class="reset-btn">Reset All</button>
    <?php endif; ?>
  </div>

  <!-- ACTIVE FILTERS DISPLAY -->
  <?php if (!empty($search) || $sort !== 'newest'): ?>
    <div class="filter-section" style="margin-top: -10px;">
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <?php if (!empty($search)): ?>
          <div style="background: rgba(70,70,70,0.8); padding: 5px 10px; border-radius: 15px; font-size: 0.9rem;">
            Search: "<?php echo htmlspecialchars($search); ?>"
            <a href="<?php echo removeFilter('search'); ?>" style="color: #ff6b6b; margin-left: 5px; text-decoration: none;">×</a>
          </div>
        <?php endif; ?>
        <?php if ($sort !== 'newest'): ?>
          <div style="background: rgba(70,70,70,0.8); padding: 5px 10px; border-radius: 15px; font-size: 0.9rem;">
            Sort: <?php echo [
              'oldest' => 'Oldest First',
              'name_asc' => 'Name A-Z', 
              'name_desc' => 'Name Z-A'
            ][$sort]; ?>
            <a href="<?php echo removeFilter('sort'); ?>" style="color: #ff6b6b; margin-left: 5px; text-decoration: none;">×</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- FOLDERS GRID -->
  <section class="movie-grid" id="folderContainer">
    <?php if (empty($folders)): ?>
      <div class="no-folders-message">
        <p>
          <?php if (!empty($search)): ?>
            No folders found matching "<?php echo htmlspecialchars($search); ?>"
          <?php else: ?>
            You have no folders yet. Create your first folder above!
          <?php endif; ?>
        </p>
      </div>
    <?php else: ?>
      <?php foreach ($folders as $folder): ?>
        <div class="movie-card" onclick="openFolder(<?= $folder['FolderID'] ?>)">
          <div class="folder-icon-container">
            <img src="assets/movies_folder.png" alt="Folder Icon" class="folder-icon" />
          </div>
          <h3><?= htmlspecialchars($folder['FolderName']) ?></h3>
          <?php if (!empty($folder['Description'])): ?>
            <p><?= htmlspecialchars($folder['Description']) ?></p>
          <?php endif; ?>
          <div class="folder-menu" onclick="event.stopPropagation()">
            <button class="menu-btn">⋮</button>
            <div class="menu-dropdown">
              <a href="edit_folder.php?id=<?= $folder['FolderID'] ?>" class="menu-item">Edit</a>
              <a href="#" class="menu-item delete-item" onclick="event.preventDefault(); deleteFolder(<?= $folder['FolderID'] ?>, '<?= htmlspecialchars($folder['FolderName']) ?>')">Delete</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- CREATE FOLDER POPUP -->
  <div id="createFolderPopup" class="popup">
    <div class="popup-content">
      <h2>Create New Folder</h2>
      <form action="store_folder.php" method="POST">
        <label for="folderName">Folder Name</label>
        <input type="text" id="folderName" name="folder_name" 
               value="<?php echo htmlspecialchars($folderFormData['folder_name'] ?? ''); ?>"
               placeholder="Enter folder name" required>
        <label for="folderDescription">Description (Optional)</label>
        <textarea id="folderDescription" name="description" placeholder="Folder description..."><?php echo htmlspecialchars($folderFormData['description'] ?? ''); ?></textarea>
        <div class="popup-buttons">
          <button type="button" class="cancel-btn" onclick="closeCreateFolder()">Cancel</button>
          <button type="submit" class="save-btn">Create</button>
        </div>
      </form>
    </div>
  </div>

  <!-- DELETE CONFIRMATION MODAL -->
  <div id="deleteFolderModal" class="delete-modal">
    <div class="delete-modal-content">
      <h3>Delete Folder</h3>
      <p id="deleteFolderText">Are you sure you want to delete this folder?</p>
      <div class="delete-buttons">
        <button type="button" class="cancel-btn" onclick="closeDeleteFolderModal()">Cancel</button>
        <a href="#" id="confirmDeleteFolder" class="delete-confirm">Delete</a>
      </div>
    </div>
  </div>

  <script>
    function openFolder(folderId) {
      window.location.href = `view_folder.php?id=${folderId}`;
    }

    function deleteFolder(folderId, folderName) {
      const modal = document.getElementById('deleteFolderModal');
      const text = document.getElementById('deleteFolderText');
      const confirmLink = document.getElementById('confirmDeleteFolder');
      
      text.textContent = `Are you sure you want to delete "${folderName}"? This action cannot be undone.`;
      confirmLink.href = `delete_folder.php?id=${folderId}`;
      
      modal.classList.add('show');
    }

    function closeDeleteFolderModal() {
      document.getElementById('deleteFolderModal').classList.remove('show');
    }

    function closeCreateFolder() {
      document.getElementById('createFolderPopup').classList.remove('show');
    }

    // Filter functionality
    function applyFilters() {
      const search = document.getElementById('searchInput').value;
      const sort = document.getElementById('sortFilter').value;
      
      const params = new URLSearchParams();
      if (search) params.append('search', search);
      if (sort !== 'newest') params.append('sort', sort);
      
      window.location.href = 'your_categories.php?' + params.toString();
    }

    function resetFilters() {
      window.location.href = 'your_categories.php';
    }

    document.addEventListener("DOMContentLoaded", () => {
      const openBtn = document.getElementById("openCreateFolder");
      const popup = document.getElementById("createFolderPopup");
      const deleteModal = document.getElementById("deleteFolderModal");
      const applyBtn = document.getElementById("applyFilters");
      const resetBtn = document.getElementById("resetFilters");

      if (openBtn && popup) {
        openBtn.addEventListener("click", () => popup.classList.add('show'));
      }

      if (applyBtn) {
        applyBtn.addEventListener("click", applyFilters);
      }

      if (resetBtn) {
        resetBtn.addEventListener("click", resetFilters);
      }

      // Enter key in search
      const searchInput = document.getElementById('searchInput');
      if (searchInput) {
        searchInput.addEventListener('keypress', (e) => {
          if (e.key === 'Enter') {
            applyFilters();
          }
        });
      }

      // Close popups when clicking outside
      window.addEventListener("click", (e) => {
        if (e.target === popup) popup.classList.remove('show');
        if (e.target === deleteModal) deleteModal.classList.remove('show');
      });

      // Menu dropdown functionality
      const menuButtons = document.querySelectorAll('.menu-btn');
      menuButtons.forEach(button => {
        button.addEventListener('click', function(e) {
          e.stopPropagation();
          const dropdown = this.nextElementSibling;
          
          document.querySelectorAll('.menu-dropdown').forEach(d => {
            if (d !== dropdown) d.classList.remove('show');
          });
          
          dropdown.classList.toggle('show');
        });
      });

      document.addEventListener('click', function() {
        document.querySelectorAll('.menu-dropdown').forEach(dropdown => {
          dropdown.classList.remove('show');
        });
      });
    });
  </script>
</body>
</html>