// === Blog MVC Admin — JavaScript (بهبودیافته) ===

window.BlogAdmin = (function() {
    'use strict';

    function init() {
        // Sidebar toggle (mobile)
        var sidebarToggle = document.querySelector('.sidebar-toggle');
        var sidebar = document.querySelector('.admin-sidebar');
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('open');
            });
        }

        // Close sidebar on outside click (mobile)
        document.addEventListener('click', function(e) {
            if (sidebar && sidebar.classList.contains('open')) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });

        // Auto-dismiss flash messages
        document.querySelectorAll('.flash').forEach(function(flash) {
            var closeBtn = flash.querySelector('.flash-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    flash.style.opacity = '0';
                    setTimeout(function() { flash.remove(); }, 300);
                });
            }
            if (!flash.classList.contains('flash-error')) {
                setTimeout(function() {
                    if (flash.parentNode) {
                        flash.style.opacity = '0';
                        setTimeout(function() { flash.remove(); }, 300);
                    }
                }, 6000);
            }
        });

        // Auto-resize content textarea
        var contentTextarea = document.getElementById('content');
        if (contentTextarea) {
            var autoResize = function() {
                contentTextarea.style.height = 'auto';
                contentTextarea.style.height = Math.max(400, contentTextarea.scrollHeight) + 'px';
            };
            contentTextarea.addEventListener('input', autoResize);
            autoResize();
        }

        // Slug auto-generate from title
        var titleInput = document.getElementById('title');
        var slugInput = document.getElementById('slug');
        if (titleInput && slugInput) {
            var slugEdited = slugInput.value !== '';
            if (!slugEdited) {
                titleInput.addEventListener('input', function() {
                    slugInput.value = slugify(titleInput.value);
                });
            }
            slugInput.addEventListener('input', function() {
                slugEdited = slugInput.value !== '';
            });
        }

        // Image upload (drag-drop + click)
        initImageUpload();

        // Submit loading state for moderation actions
        document.querySelectorAll('form[action*="/approve"], form[action*="/spam"], form[action*="/pending"]').forEach(function(form) {
            form.addEventListener('submit', function() {
                var btn = form.querySelector('button');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML += ' ...';
                }
            });
        });

        // Active nav highlighting from URL path
        highlightActiveNav();
    }

    function initImageUpload() {
        var uploadInput = document.getElementById('image-upload');
        var uploadZone = document.getElementById('upload-zone');
        var statusDiv = document.getElementById('upload-status');
        var featuredInput = document.getElementById('featured_image');

        if (!uploadInput || !featuredInput) return;

        // Get CSRF token from meta
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function uploadFile(file) {
            if (!file) return;
            if (statusDiv) {
                statusDiv.innerHTML = '<span style="color: var(--color-text-muted)">در حال آپلود...</span>';
            }

            var formData = new FormData();
            formData.append('file', file);
            formData.append('_csrf', csrfToken);

            fetch('/admin/upload/image', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.error) {
                    if (statusDiv) {
                        statusDiv.innerHTML = '<span style="color: var(--color-danger)">✕ ' + data.error + '</span>';
                    }
                } else {
                    featuredInput.value = data.url;
                    if (statusDiv) {
                        statusDiv.innerHTML = '<span style="color: var(--color-success)">✓ آپلود شد</span>';
                    }
                    // Update preview
                    var preview = document.querySelector('.featured-preview');
                    if (preview) {
                        preview.src = data.url;
                        preview.style.display = 'block';
                    } else {
                        // Create preview
                        var img = document.createElement('img');
                        img.src = data.url;
                        img.className = 'featured-preview';
                        img.alt = '';
                        featuredInput.parentElement.appendChild(img);
                    }
                }
            })
            .catch(function(err) {
                if (statusDiv) {
                    statusDiv.innerHTML = '<span style="color: var(--color-danger)">✕ خطا در آپلود</span>';
                }
            });
        }

        uploadInput.addEventListener('change', function(e) {
            if (e.target.files && e.target.files[0]) {
                uploadFile(e.target.files[0]);
            }
        });

        // Drag and drop
        if (uploadZone) {
            uploadZone.addEventListener('dragover', function(e) {
                e.preventDefault();
                uploadZone.classList.add('drag-over');
            });
            uploadZone.addEventListener('dragleave', function() {
                uploadZone.classList.remove('drag-over');
            });
            uploadZone.addEventListener('drop', function(e) {
                e.preventDefault();
                uploadZone.classList.remove('drag-over');
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    uploadFile(e.dataTransfer.files[0]);
                }
            });
        }
    }

    function slugify(text) {
        return text.toString().trim()
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '')
            .toLowerCase();
    }

    function highlightActiveNav() {
        var path = window.location.pathname;
        var navItems = document.querySelectorAll('.sidebar-nav li');
        navItems.forEach(function(li) {
            var link = li.querySelector('a');
            if (!link) return;
            var href = link.getAttribute('href');
            if (!href) return;
            // Exact match for /admin, prefix match for others
            if (href === '/admin' && path === '/admin') {
                li.classList.add('active');
            } else if (href !== '/admin' && path.indexOf(href) === 0 && href.length > 7) {
                li.classList.add('active');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    return { init: init };
})();
