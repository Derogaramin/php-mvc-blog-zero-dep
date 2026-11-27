// === Blog MVC — Front-end JavaScript (بهبودیافته) ===

window.Blog = (function() {
    'use strict';

    // === Theme Management ===
    function getTheme() {
        var stored = localStorage.getItem('theme');
        if (stored === 'dark' || stored === 'light') return stored;
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
    }

    function toggleTheme() {
        var current = getTheme();
        setTheme(current === 'dark' ? 'light' : 'dark');
    }

    // === Initialize on DOM ready ===
    function init() {
        // Apply theme
        var theme = getTheme();
        document.documentElement.setAttribute('data-theme', theme);

        // Auto-dismiss flash messages
        document.querySelectorAll('.flash').forEach(function(flash) {
            var closeBtn = flash.querySelector('.flash-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    flash.style.opacity = '0';
                    flash.style.transform = 'translateY(-10px)';
                    setTimeout(function() { flash.remove(); }, 300);
                });
            }
            if (!flash.classList.contains('flash-error')) {
                setTimeout(function() {
                    if (flash.parentNode) {
                        flash.style.opacity = '0';
                        flash.style.transform = 'translateY(-10px)';
                        setTimeout(function() { flash.remove(); }, 300);
                    }
                }, 6000);
            }
        });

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

        // Password show/hide
        document.querySelectorAll('.password-toggle').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var input = btn.parentElement.querySelector('input');
                if (input.type === 'password') {
                    input.type = 'text';
                    btn.textContent = '🙈';
                    btn.setAttribute('aria-label', 'پنهان کردن رمز');
                } else {
                    input.type = 'password';
                    btn.textContent = '👁';
                    btn.setAttribute('aria-label', 'نمایش رمز');
                }
            });
        });

        // Mobile search toggle
        var mobileSearchToggle = document.querySelector('.mobile-search-toggle');
        if (mobileSearchToggle) {
            mobileSearchToggle.addEventListener('click', function(e) {
                e.preventDefault();
                var form = document.querySelector('.search-form');
                form.classList.toggle('active');
                if (form.classList.contains('active')) {
                    setTimeout(function() { form.querySelector('input').focus(); }, 100);
                }
            });
            // Close mobile search on outside click
            document.addEventListener('click', function(e) {
                if (!mobileSearchToggle.contains(e.target) && !document.querySelector('.search-form').contains(e.target)) {
                    document.querySelector('.search-form').classList.remove('active');
                }
            });
        }

        // Confirmation for delete buttons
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
            // Esc closes mobile search
            if (e.key === 'Escape') {
                var form = document.querySelector('.search-form');
                if (form) form.classList.remove('active');
            }
        });

        // Smooth scroll for anchor links (with offset for sticky header)
        document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
            anchor.addEventListener('click', function(e) {
                var href = this.getAttribute('href');
                if (href === '#' || href.length < 2) return;
                var target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    var headerHeight = document.querySelector('.site-header').offsetHeight;
                    var pos = target.getBoundingClientRect().top + window.pageYOffset - headerHeight - 20;
                    window.scrollTo({ top: pos, behavior: 'smooth' });
                    // Update URL without jumping
                    history.pushState(null, '', href);
                }
            });
        });

        // Copy current URL to clipboard (for share buttons)
        document.querySelectorAll('.share-copy').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                navigator.clipboard.writeText(window.location.href).then(function() {
                    var original = btn.innerHTML;
                    btn.innerHTML = '✓ کپی شد';
                    setTimeout(function() { btn.innerHTML = original; }, 2000);
                });
            });
        });

        // Auto-resize textareas (height auto)
        document.querySelectorAll('textarea[data-autoresize]').forEach(function(textarea) {
            var autoResize = function() {
                textarea.style.height = 'auto';
                textarea.style.height = Math.max(120, textarea.scrollHeight) + 'px';
            };
            textarea.addEventListener('input', autoResize);
            autoResize();
        });

        // Reading progress bar (for post pages)
        var postContent = document.querySelector('.post-content');
        if (postContent) {
            var progressBar = document.createElement('div');
            progressBar.className = 'reading-progress';
            progressBar.style.cssText = 'position:fixed;top:0;right:0;height:3px;background:var(--color-primary);width:0;z-index:200;transition:width 0.1s ease';
            document.body.appendChild(progressBar);
            window.addEventListener('scroll', function() {
                var rect = postContent.getBoundingClientRect();
                var total = rect.height - window.innerHeight + 200;
                var scrolled = -rect.top + 200;
                var pct = Math.max(0, Math.min(100, (scrolled / total) * 100));
                progressBar.style.width = pct + '%';
            });
        }
    }

    function slugify(text) {
        return text.toString()
            .trim()
            .replace(/\s+/g, '-')
            .replace(/[^\w\-]+/g, '')
            .replace(/\-\-+/g, '-')
            .replace(/^-+/, '')
            .replace(/-+$/, '')
            .toLowerCase();
    }

    // Run init when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    return {
        toggleTheme: toggleTheme,
        setTheme: setTheme,
        getTheme: getTheme,
        slugify: slugify
    };
})();
