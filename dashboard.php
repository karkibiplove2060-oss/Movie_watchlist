<?php
require_once 'includes/auth.php';
$user_id = requireAuth();
require_once 'dbconnect.php';

// Fetch unique genres and years for filters
$genres_stmt = $pdo->prepare("SELECT DISTINCT genre FROM movies WHERE user_id = ? ORDER BY genre");
$genres_stmt->execute([$user_id]);
$genres = $genres_stmt->fetchAll(PDO::FETCH_COLUMN);

$years_stmt = $pdo->prepare("SELECT DISTINCT release_year FROM movies WHERE user_id = ? ORDER BY release_year DESC");
$years_stmt->execute([$user_id]);
$years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Movie Watchlist Dashboard</title>
    <link rel="stylesheet" href="style1.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-left">
        <a href="dashboard.php" class="nav-link active">Home</a>
        <a href="your_categories.php" class="nav-link">Your Folders</a>
        <a href="watchlists.php" class="nav-link">Watchlists</a>
    </div>

    <div class="nav-right">
        <div class="profile-wrapper">
            <div class="profile-icon" onclick="toggleProfileDropdown()">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['username']); ?>&background=6a1bff&color=fff" style="width:48px;height:48px;border-radius:50%;">
            </div>
            <div class="profile-dropdown" id="profileDropdown">
                <strong><?php echo $_SESSION['username']; ?></strong>
                <a href="edit_account.php">✏️ Edit Account</a>
                <a href="logout.php" style="color:#e50914;">Logout</a>
            </div>
        </div>
    </div>
    
</nav>

<section class="dashboard-header">
    <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
    <p>Let's build your next movie night 🍿</p>

    <?php if (isset($_GET['error'])): ?>
    <div class="error-msg" id="errorBox">
        <?php echo htmlspecialchars($_GET['error']); ?>
    </div>
    <script>
    setTimeout(() => {
        const box = document.getElementById("errorBox");
        if (box) {
            box.style.opacity = "0";
            box.style.transform = "translateY(-10px)";
            setTimeout(() => box.remove(), 500);
        }
    }, 3000);
    </script>
    <?php endif; ?>

    <div class="header-buttons">
        <button class="btn-red" id="btnOpenAddMovie">+ Add Movie</button>
        <button class="btn-outline-red" id="btnOpenCreateWatchlist">+ Create Watchlist</button>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="success-msg">Movie added successfully!</div>
    <?php endif; ?>
    <?php if (isset($_GET['updated'])): ?>
        <div class="success-msg">Movie updated successfully!</div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
        <div class="success-msg">Movie deleted successfully!</div>
    <?php endif; ?>
</section>

<!-- QUICK FOLDERS SECTION -->
<?php if (!empty($folders)): ?>
<section class="quick-folders">
    <h2>Your Recent Folders</h2>
    <div class="folder-grid">
        <?php foreach ($folders as $folder): ?>
        <div class="folder-card" onclick="openFolder(<?= $folder['FolderID'] ?>)">
            <div class="folder-icon-container">
                <img src="movies_folder.png" alt="Folder Icon" class="folder-icon" />
            </div>
            <h3><?= htmlspecialchars($folder['FolderName']) ?></h3>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- SEARCH/FILTER SECTION -->
<div class="search-filter-container">
    <input type="text" id="searchInput" placeholder="Search by title...">
    <select id="genreFilter">
        <option value="">All Genres</option>
        <?php foreach ($genres as $genre): ?>
            <option value="<?php echo htmlspecialchars($genre); ?>"><?php echo htmlspecialchars($genre); ?></option>
        <?php endforeach; ?>
    </select>
    <select id="yearFilter">
        <option value="">All Years</option>
        <?php for ($y = date('Y'); $y >= 1990; $y--): ?>
            <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
        <?php endfor; ?>
    </select>
    <select id="sortFilter">
        <option value="default">Sort</option>
        <option value="newest">Newest</option>
        <option value="oldest">Oldest</option>
        <option value="az">A → Z</option>
        <option value="za">Z → A</option>
    </select>
    <button id="resetFilters" class="btn-reset">Reset</button>
</div>

<!-- MOVIES GRID -->
<div id="movieContainer" class="movie-grid"></div>

<!-- ADD MOVIE POPUP -->
<div class="popup" id="popupAddMovie">
    <div class="popup-content">
        <button class="popup-close" type="button" data-close-popup="popupAddMovie">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <h2>Add Movie</h2>
        <form action="store_movie.php" method="POST" enctype="multipart/form-data" class="popup-form">
            <div class="form-group">
                <label>Title:</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Genre:</label>
                <input type="text" name="genre" required>
            </div>
            <div class="form-group">
                <label>Release Year:</label>
                <input type="number" name="release_year" required>
            </div>
            <div class="form-group">
                <label>Poster:</label>
                <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp" required>
            </div>
            <div class="form-group full">
                <label>Comment (optional):</label>
                <textarea name="initial_comment" placeholder="Your thoughts about this movie..."></textarea>
            </div>
            <div class="popup-buttons">
                <button type="submit" class="save-btn">Add</button>
                <button type="button" class="cancel-btn" data-close-popup="popupAddMovie">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- CREATE WATCHLIST POPUP -->
<div class="popup" id="popupCreateWatchlist">
    <div class="popup-content">
        <button class="popup-close" type="button" data-close-popup="popupCreateWatchlist">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <h2>Create Watchlist</h2>
        <form action="store_watchlist.php" method="POST">
            <div class="form-group full">
                <label>Watchlist Name:</label>
                <input type="text" name="watchlist_name" required>
            </div>
            <div class="form-group full">
                <label>Planned Watch Date:</label>
                <input type="date" name="planned_date" required>
            </div>
            <div class="popup-buttons">
                <button type="submit" class="save-btn">Create</button>
                <button type="button" class="cancel-btn" data-close-popup="popupCreateWatchlist">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- COMMENTS MODAL -->
<div class="modal" id="commentsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Comments for <span id="commentsMovieTitle"></span></h3>
            <button class="close-btn">&times;</button>
        </div>
        <div class="modal-body">
            <div class="comment-form-section">
                <form class="comment-form" id="addCommentForm">
                    <textarea id="commentText" placeholder="Share your thoughts about this movie..." maxlength="1000" rows="4"></textarea>
                    <div class="comment-actions">
                        <button type="submit" class="btn">Add Comment</button>
                        <span id="charCount">0/1000</span>
                    </div>
                </form>
            </div>
            
            <div class="comment-controls-section">
                <div class="comment-controls">
                    <div class="filter-group">
                        <input type="text" id="commentSearch" class="comment-search" placeholder="Search comments...">
                    </div>
                    <div class="filter-group">
                        <select id="sortFilter" class="filter-select">
                            <option value="newest">Newest First</option>
                            <option value="oldest">Oldest First</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="button" class="btn btn-secondary" id="resetCommentFilters">Reset Filters</button>
                    </div>
                </div>
            </div>
            
            <div class="comments-list-container">
                <div class="comments-list" id="commentsList">
                    Loading comments...
                </div>
            </div>
        </div>
    </div>
</div>

<script src="script/popup.js"></script>
<script src="script/dashboard_filter.js"></script>

<script>
function openFolder(folderId) {
    window.location.href = `view_folder.php?id=${folderId}`;
}

function toggleProfileDropdown() {
    document.getElementById("profileDropdown").classList.toggle("show");
}

document.addEventListener("click", (e) => {
    const dropdown = document.getElementById("profileDropdown");
    const wrapper = document.querySelector(".profile-wrapper");
    if (!wrapper.contains(e.target)) {
        dropdown.classList.remove("show");
    }
});

// Comment System
class CommentSystem {
    constructor() {
        this.currentMovieId = null;
        this.currentMovieTitle = null;
        this.currentFilters = { search: '', sort: 'newest' };
        this.init();
    }

    init() {
        this.bindEvents();
    }

    bindEvents() {
        document.addEventListener('click', (e) => {
            const commentButton = e.target.closest('.comments-toggle');
            if (commentButton) {
                this.handleCommentButtonClick(commentButton);
            }
        });

        const commentText = document.getElementById('commentText');
        if (commentText) {
            commentText.addEventListener('input', () => {
                const charCount = document.getElementById('charCount');
                if (charCount) {
                    charCount.textContent = `${commentText.value.length}/1000`;
                }
            });
        }

        const addCommentForm = document.getElementById('addCommentForm');
        if (addCommentForm) {
            addCommentForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.addComment();
            });
        }

        const commentSearch = document.getElementById('commentSearch');
        const sortFilter = document.getElementById('sortFilter');
        const resetFilters = document.getElementById('resetCommentFilters');

        if (commentSearch) {
            commentSearch.addEventListener('input', (e) => {
                this.currentFilters.search = e.target.value;
                this.debouncedLoadComments();
            });
        }

        if (sortFilter) {
            sortFilter.addEventListener('change', (e) => {
                this.currentFilters.sort = e.target.value;
                this.loadComments();
            });
        }

        if (resetFilters) {
            resetFilters.addEventListener('click', () => {
                this.resetFilters();
            });
        }

        // Close modal when clicking X
        const closeBtn = document.querySelector('.close-btn');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                this.closeCommentsModal();
            });
        }
    }

    handleCommentButtonClick(button) {
        const movieId = button.getAttribute('data-movie-id');
        const movieTitle = button.getAttribute('data-movie-title');
        
        if (movieId && movieTitle) {
            this.showComments(parseInt(movieId), movieTitle);
        }
    }

    showComments(movieId, movieTitle) {
        this.currentMovieId = movieId;
        this.currentMovieTitle = movieTitle;
        
        const titleElement = document.getElementById('commentsMovieTitle');
        if (titleElement) {
            titleElement.textContent = movieTitle;
        }
        
        this.resetFilters();
        
        const modal = document.getElementById('commentsModal');
        if (modal) {
            modal.style.display = 'block';
        }
        
        this.loadComments();
    }

    closeCommentsModal() {
        const modal = document.getElementById('commentsModal');
        if (modal) {
            modal.style.display = 'none';
        }
        this.currentMovieId = null;
        this.currentMovieTitle = null;
    }

    async loadComments() {
        if (!this.currentMovieId) return;

        try {
            const commentsList = document.getElementById('commentsList');
            if (commentsList) {
                commentsList.innerHTML = '<div style="text-align:center; padding:20px; color:#ccc;">Loading comments...</div>';
            }

            const params = new URLSearchParams({
                action: 'get_comments',
                movie_id: this.currentMovieId,
                search: this.currentFilters.search,
                sort: this.currentFilters.sort
            });

            const response = await fetch(`comments.php?${params}`);
            const data = await response.json();

            if (data.success && data.comments) {
                this.displayComments(data.comments);
            }
        } catch (error) {
            console.error('Error loading comments:', error);
        }
    }

    displayComments(comments) {
        const commentsList = document.getElementById('commentsList');
        if (!commentsList) return;
        
        if (comments.length === 0) {
            commentsList.innerHTML = '<div style="color:#bbb; text-align:center; padding:30px;">No comments found.</div>';
            return;
        }

        const commentsHtml = comments.map(comment => `
            <div class="comment-item">
                <div class="comment-header">
                    <span class="comment-author">${comment.username}</span>
                    <div class="comment-meta">
                        <span class="comment-date">${new Date(comment.created_at).toLocaleString()}</span>
                    </div>
                </div>
                <div class="comment-text">${this.escapeHtml(comment.comment_text)}</div>
                ${comment.user_id == <?php echo $_SESSION['user_id']; ?> ? `
                    <div class="comment-actions">
                        <button class="comment-btn delete-comment-btn" onclick="commentSystem.deleteComment(${comment.comment_id})">Delete</button>
                    </div>
                ` : ''}
            </div>
        `).join('');

        commentsList.innerHTML = commentsHtml;
    }

    async addComment() {
        if (!this.currentMovieId) return;

        const commentText = document.getElementById('commentText');
        if (!commentText) return;
        
        const text = commentText.value.trim();

        if (!text) {
            alert('Please enter a comment');
            return;
        }

        try {
            const formData = new FormData();
            formData.append('movie_id', this.currentMovieId);
            formData.append('comment_text', text);

            const response = await fetch('add_comment.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();

            if (data.success) {
                commentText.value = '';
                const charCount = document.getElementById('charCount');
                if (charCount) charCount.textContent = '0/1000';
                await this.loadComments();
                if (typeof window.loadMovies === 'function') {
                    window.loadMovies();
                }
            }
        } catch (error) {
            console.error('Error adding comment:', error);
        }
    }

    async deleteComment(commentId) {
        if (!confirm('Delete this comment?')) return;

        try {
            const formData = new FormData();
            formData.append('comment_id', commentId);

            const response = await fetch('delete_comment.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();

            if (data.success) {
                await this.loadComments();
                if (typeof loadMovies === 'function') {
                    loadMovies();
                }
            }
        } catch (error) {
            alert('Error deleting comment.');
        }
    }

    resetFilters() {
        this.currentFilters = { search: '', sort: 'newest' };
        const commentSearch = document.getElementById('commentSearch');
        const sortFilter = document.getElementById('sortFilter');
        if (commentSearch) commentSearch.value = '';
        if (sortFilter) sortFilter.value = 'newest';
        this.loadComments();
    }

    debouncedLoadComments() {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => {
            this.loadComments();
        }, 300);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialize comment system
document.addEventListener('DOMContentLoaded', () => {
    window.commentSystem = new CommentSystem();
});
</script>
</body>
</html>