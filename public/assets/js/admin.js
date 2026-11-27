// === Blog MVC Admin — JavaScript ===

(function() {
    'use strict';

    // Sidebar toggle (mobile)
    var sidebarToggle = document.querySelector('.sidebar-toggle');
    var sidebar = document.querySelector('.admin-sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
        });
    }

    // Close sidebar when clicking outside (mobile)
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
            }, 5000);
        }
    });

    // Auto-resize textareas for content
    var contentTextarea = document.getElementById('content');
    if (contentTextarea) {
        var autoResize = function() {
            contentTextarea.style.height = 'auto';
            contentTextarea.style.height = Math.max(400, contentTextarea.scrollHeight) + 'px';
        };
        contentTextarea.addEventListener('input', autoResize);
        // مقدار اولیه
        autoResize();
    }

    // Slug auto-generate from title in admin post form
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

    function slugify(text) {
        return text.toString().trim()
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '')
            .toLowerCase();
    }

    // Update status badges dynamically (visual feedback when changing status)
    document.querySelectorAll('form[action*="/approve"], form[action*="/spam"], form[action*="/pending"]').forEach(function(form) {
        form.addEventListener('submit', function() {
            var btn = form.querySelector('button');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML += ' ...';
            }
        });
    });

    // Active section highlighting (from URL path)
    var path = window.location.pathname;
    var navItems = document.querySelectorAll('.sidebar-nav li');
    navItems.forEach(function(li) {
        var link = li.querySelector('a');
        if (!link) return;
        var href = link.getAttribute('href');
        if (href && path.indexOf(href) === 0 && href !== '/admin' && href.length > 8) {
            li.classList.add('active');
        }
    });
})();
