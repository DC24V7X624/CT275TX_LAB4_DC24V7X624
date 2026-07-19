<?php $this->layout("layouts/default", ["title" => "Short It - URL Shortener"]) ?>

<?php $this->start("page_specific_css") ?>
<link href="https://cdn.datatables.net/v/bs5/jq-3.7.0/dt-2.3.2/r-3.0.5/sp-2.3.4/datatables.min.css" rel="stylesheet" crossorigin="anonymous">
<style>
    .btn-group .dropdown-toggle-split {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }
</style>
<?php $this->stop() ?>

<?php $this->start("page") ?>
<div class="container mt-4">

    
    <?php if (!empty($successMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= $this->e($successMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?= $this->e($errorMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>


    <div class="row justify-content-center mb-4">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white" id="formCardHeader">
                    <h4 class="mb-0"><i class="fas fa-cut me-2"></i>Shorten Your URL</h4>
                </div>
                <div class="card-body">
                    <form id="urlForm" action="/shorten" method="POST">
                        <input type="hidden" name="id" id="urlId" value="<?= $this->e($old['id'] ?? '') ?>">

                        <div class="mb-3">
                            <label for="longUrl" class="form-label">Enter your long URL:</label>
                            <input type="url" class="form-control <?= isset($errors['longUrl']) ? 'is-invalid' : '' ?>" id="longUrl" name="longUrl" value="<?= $this->e($old['longUrl'] ?? '') ?>" placeholder="https://example.com/very-long-url-path" required>
                            <?php if (isset($errors['longUrl'])): ?>
                                <div class="invalid-feedback"><?= $this->e($errors['longUrl']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="tags" class="form-label">Tags (comma separated):</label>
                            <input type="text" class="form-control" id="tags" name="tags" value="<?= $this->e(isset($old['tags']) ? implode(', ', $old['tags']) : '') ?>" placeholder="work, important, personal">
                            <div class="form-text">Optional: Add tags to organize your URLs.</div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-cut me-2"></i>Shorten URL
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="cancelBtn" style="display: none;" onclick="resetFormToCreateMode()">
                                <i class="fas fa-times me-2"></i>Cancel Edit
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <?php if (!empty($tags)): ?>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="text-muted small fw-bold">Filter by tags:</span>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach ($tags as $tag): ?>
                            <?php $isSelected = in_array($tag->name, $selectedTags); ?>
                            <div class="btn-group" role="group">
                                <?php
                                // Logic xây dựng mảng toggle tag lọc đa điều kiện
                                $updatedTagSelection = $selectedTags;
                                if ($isSelected) {
                                    $updatedTagSelection = array_filter($updatedTagSelection, function ($t) use ($tag) {
                                        return $t !== $tag->name;
                                    });
                                } else {
                                    $updatedTagSelection[] = $tag->name;
                                }
                                $queryParams = $_GET;
                                if (!empty($updatedTagSelection)) {
                                    $queryParams['tags'] = array_values($updatedTagSelection);
                                } else {
                                    unset($queryParams['tags']);
                                }
                                ?>
                                <a href="?<?= http_build_query($queryParams) ?>" class="btn btn-sm <?= $isSelected ? 'btn-primary' : 'btn-outline-primary' ?>">
                                    <?= $this->e($tag->name) ?>
                                </a>

                                <!-- BÀI TẬP TỰ LÀM 1: DROPDOWN ĐỂ EDIT/DELETE TAG -->
                                <button type="button" class="btn btn-sm <?= $isSelected ? 'btn-primary' : 'btn-outline-primary' ?> dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                    <span class="visually-hidden">Toggle Dropdown</span>
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="#" onclick="openEditTagModal(<?= $tag->id ?>, '<?= $this->e($tag->name) ?>')">
                                            <i class="fas fa-edit me-2 text-warning"></i>Edit Tag
                                        </a>
                                    </li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li>
                                        <a class="dropdown-item text-danger" href="#" onclick="openDeleteTagModal(<?= $tag->id ?>, '<?= $this->e($tag->name) ?>')">
                                            <i class="fas fa-trash me-2"></i>Delete Tag
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        <?php endforeach; ?>

                        <?php if (!empty($selectedTags)): ?>
                            <?php
                            $clearFilterParams = $_GET;
                            unset($clearFilterParams['tags']);
                            ?>
                            <a href="?<?= http_build_query($clearFilterParams) ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <span class="text-muted small">No tags created yet. Shorten a URL with tags to create them!</span>
            <?php endif; ?>
        </div>
    </div>


    <?php if (!empty($selectedTags)): ?>
        <div class="alert alert-info mb-3 d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-filter me-2"></i>
                Showing <?= count($urls) ?> URL<?= count($urls) > 1 ? 's' : '' ?> with tags:
                <?php foreach ($selectedTags as $tagName): ?>
                    <span class="badge bg-primary me-1"><?= $this->e($tagName) ?></span>
                <?php endforeach; ?>
            </div>
            <?php $clearParams = $_GET;
            unset($clearParams['tags']); ?>
            <a href="?<?= http_build_query($clearParams) ?>" class="btn btn-sm btn-outline-info">Clear filters</a>
        </div>
    <?php endif; ?>


    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (!empty($urls)): ?>
                <table id="urlsTable" class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Original URL</th>
                            <th>Short URL</th>
                            <th>Tags</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($urls as $url): ?>
                            <tr>
                                <td class="text-truncate" style="max-width: 300px;">
                                    <a href="<?= $this->e($url->longUrl) ?>" target="_blank" class="text-decoration-none"><?= $this->e($url->longUrl) ?></a>
                                </td>
                                <td>
                                    <?php
                                    $fullShortUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . "/" . $url->slug;
                                    ?>
                                    <div class="input-group input-group-sm" style="max-width: 250px;">
                                        <input type="text" class="form-control bg-light" value="<?= $this->e($fullShortUrl) ?>" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard(event, '<?= $this->e($fullShortUrl) ?>')">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    <?php foreach ($url->getTagNames() as $name): ?>
                                        <span class="badge bg-secondary me-1"><?= $this->e($name) ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editUrl(<?= $url->id ?>, '<?= $this->e($url->longUrl) ?>', '<?= $this->e(implode(', ', $url->getTagNames())) ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteUrl(<?= $url->id ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <?php if (!empty($selectedTags)): ?>
                        <h5 class="text-muted">No URLs found with selected tags</h5>
                        <p class="text-muted">Try adjusting your filter criteria or <a href="?" class="text-decoration-none">clear all filters</a>.</p>
                    <?php else: ?>
                        <h5 class="text-muted">No shortened URLs yet</h5>
                        <p class="text-muted">Start by shortening your first URL above!</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>


<div class="modal fade" id="deleteUrlModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete URL</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this URL? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="/delete-url" method="POST" style="display: inline;">
                    <input type="hidden" name="id" id="deleteUrlId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="editTagModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Tag</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="/update-tag" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="editTagId">
                    <div class="mb-3">
                        <label for="editTagName" class="form-label">Tag Name</label>
                        <input type="text" class="form-control" id="editTagName" name="name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Tag</button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="deleteTagModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Tag</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the tag "<span id="deleteTagName" class="fw-bold"></span>"?</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Warning:</strong> This will remove this tag from all URLs that use it.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="/delete-tag" method="POST" style="display: inline;">
                    <input type="hidden" name="id" id="deleteTagId">
                    <button type="submit" class="btn btn-danger">Delete Tag</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php $this->stop() ?>

<?php $this->start("page_specific_js") ?>
<script src="https://cdn.datatables.net/v/bs5/jq-3.7.0/dt-2.3.2/r-3.0.5/sp-2.3.4/datatables.min.js" crossorigin="anonymous"></script>
<script>
    $(document).ready(function() {
        if ($('#urlsTable').length) {
            new DataTable('#urlsTable', {
                responsive: true,
                pagingType: 'simple_numbers'
            });
        }
    });


    function copyToClipboard(event, text) {
        navigator.clipboard.writeText(text).then(function() {
            const button = event.target.closest('button');
            const originalHTML = button.innerHTML;
            button.innerHTML = '<i class="fas fa-check"></i>';
            button.classList.remove('btn-outline-secondary');
            button.classList.add('btn-success');
            setTimeout(function() {
                button.innerHTML = originalHTML;
                button.classList.remove('btn-success');
                button.classList.add('btn-outline-secondary');
            }, 1000);
        });
    }


    function editUrl(id, longUrl, tags) {
        document.getElementById('urlId').value = id;
        document.getElementById('longUrl').value = longUrl;
        document.getElementById('tags').value = tags;

        const form = document.getElementById('urlForm');
        const submitBtn = document.getElementById('submitBtn');
        const cancelBtn = document.getElementById('cancelBtn');
        const cardHeader = document.getElementById('formCardHeader');

        form.action = '/update-url';
        submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update URL';
        submitBtn.className = 'btn btn-warning';
        cancelBtn.style.display = 'inline-block';
        cardHeader.innerHTML = '<i class="fas fa-edit me-2"></i>Edit URL';
        cardHeader.className = 'card-header bg-warning text-white';

        document.querySelector('.card').scrollIntoView({
            behavior: 'smooth'
        });
    }


    function resetFormToCreateMode() {
        const form = document.getElementById('urlForm');
        const submitBtn = document.getElementById('submitBtn');
        const cancelBtn = document.getElementById('cancelBtn');
        const cardHeader = document.getElementById('formCardHeader');

        form.action = '/shorten';
        form.reset();
        document.getElementById('urlId').value = '';
        cancelBtn.style.display = 'none';
        submitBtn.innerHTML = '<i class="fas fa-cut me-2"></i>Shorten URL';
        submitBtn.className = 'btn btn-primary';
        cardHeader.innerHTML = '<i class="fas fa-cut me-2"></i>Shorten Your URL';
        cardHeader.className = 'card-header bg-primary text-white';
    }


    function deleteUrl(id) {
        document.getElementById('deleteUrlId').value = id;
        new bootstrap.Modal(document.getElementById('deleteUrlModal')).show();
    }


    function openEditTagModal(id, name) {
        document.getElementById('editTagId').value = id;
        document.getElementById('editTagName').value = name;
        new bootstrap.Modal(document.getElementById('editTagModal')).show();
    }


    function openDeleteTagModal(id, name) {
        document.getElementById('deleteTagId').value = id;
        document.getElementById('deleteTagName').innerText = name;
        new bootstrap.Modal(document.getElementById('deleteTagModal')).show();
    }


    window.addEventListener('DOMContentLoaded', () => {
        const urlId = document.getElementById('urlId').value;
        if (urlId && urlId !== "") {
            const longUrl = document.getElementById('longUrl').value;
            const tags = document.getElementById('tags').value;
            editUrl(urlId, longUrl, tags);
        }
    });
</script>
<?php $this->stop() ?>