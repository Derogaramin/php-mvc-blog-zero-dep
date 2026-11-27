// === Blog MVC — Front-end JavaScript ===

(function() {
    'use strict';

    // Auto-dismiss flash messages after 5 seconds
    document.querySelectorAll('.flash').forEach(function(flash) {
        var closeBtn = flash.querySelector('.flash-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                flash.style.opacity = '0';
                setTimeout(function() { flash.remove(); }, 300);
            });
        }
        // Auto-hide after delay (except errors which need attention)
        if (!flash.classList.contains('flash-error')) {
            setTimeout(function() {
                if (flash.parentNode) {
                    flash.style.opacity = '0';
                    flash.style.transform = 'translateY(-10px)';
                    setTimeout(function() { flash.remove(); }, 300);
                }
            }, 5000);
        }
    });

    // Auto-generate slug from title (on post create/edit forms)
    var titleInput = document.getElementById('title');
    var slugInput = document.getElementById('slug');
    if (titleInput && slugInput) {
        var slugEdited = slugInput.value !== '';
        // اگر slug در ابتدا خالی بود، auto-generate فعال است
        if (!slugEdited) {
            titleInput.addEventListener('input', function() {
                slugInput.value = slugify(titleInput.value);
            });
        }
        // اگر کاربر دستی slug را تغییر داد، auto-generate غیرفعال شود
        slugInput.addEventListener('input', function() {
            slugEdited = slugInput.value !== '';
        });
    }

    function slugify(text) {
        return text.toString()
            .trim()
            .replace(/\s+/g, '-')           // فاصله به خط‌تیره
            .replace(/[^\w\-]+/g, '')       // حذف غیر word
            .replace(/\-\-+/g, '-')         // چند خط‌تیره پشت سر هم
            .replace(/^-+/, '')             // حذف از ابتدا
            .replace(/-+$/, '')             // حذف از انتها
            .toLowerCase();
    }

    // Confirmation for delete buttons (extra safety beyond onsubmit)
    document.querySelectorAll('form[data-confirm]').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var msg = form.getAttribute('data-confirm') || 'آیا مطمئن هستید؟';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Search input focus on / key (like GitHub)
    document.addEventListener('keydown', function(e) {
        if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
            var search = document.querySelector('.search-form input, .search-form-large input');
            if (search) {
                e.preventDefault();
                search.focus();
            }
        }
    });

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            var href = this.getAttribute('href');
            if (href === '#' || href.length < 2) return;
            var target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Set current year in footer (if element exists)
    var yearEl = document.getElementById('current-year');
    if (yearEl) {
        yearEl.textContent = new Date().getFullYear();
    }
})();
