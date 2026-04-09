
        // Drawers Logic
        const overlay = document.getElementById('overlay');
        const cartDrawer = document.getElementById('cart-drawer');
        const sidebar = document.getElementById('sidebar');

        function openCart() {
            cartDrawer.classList.add('active');
            overlay.classList.add('active');
            closeSearch();
            // Allow native scroll in cart by adding data-lenis-prevent
            const cartWrapper = document.querySelector('.cart-items-wrapper');
            if (cartWrapper) cartWrapper.setAttribute('data-lenis-prevent', '');
            // Update cart content in real-time using page's client-side functions
            if (typeof window.updateCartDisplay === 'function') {
                window.updateCartDisplay();
            }
        }

        function openSidebar() {
            sidebar.classList.add('active');
            overlay.classList.add('active');
            closeSearch();
        }

        function closeAllDrawers() {
            cartDrawer.classList.remove('active');
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            // Remove data-lenis-prevent to restore smooth scroll
            const cartWrapper = document.querySelector('.cart-items-wrapper');
            if (cartWrapper) cartWrapper.removeAttribute('data-lenis-prevent');
        }

        // Dropdown Image Swap Logic
        function updateMegaImg(src) {
            document.getElementById('mega-img').src = src;
        }

        // Search Interaction Logic
        const navLinks = document.getElementById('nav-links');
        const searchContainer = document.getElementById('search-container');
        const searchInput = document.getElementById('search-input');
        let isSearchActive = false;
        let isMobileSearchActive = false;

        function toggleSearch(event) {
            event.stopPropagation(); // Prevent document click from immediately closing it
            if (window.innerWidth <= 768) {
                // Mobile: toggle mobile search bar
                const mobSearch = document.querySelector('.search-container-mob');
                if (mobSearch) {
                    isMobileSearchActive = !isMobileSearchActive;
                    mobSearch.style.display = isMobileSearchActive ? 'block' : 'none';
                    if (isMobileSearchActive) {
                        const mobInput = document.getElementById('search-input-mob');
                        if (mobInput) mobInput.focus();
                    }
                }
            } else {
                // Desktop: toggle visibility
                if (isSearchActive) {
                    closeSearch();
                } else {
                    isSearchActive = true;
                    navLinks.style.display = 'none';
                    searchContainer.style.display = 'block';
                    searchInput.focus();
                }
            }
        }

        function closeSearch() {
            if (window.innerWidth > 768) {
                // Only hide on desktop
                if(isSearchActive) {
                    isSearchActive = false;
                    searchContainer.style.display = 'none';
                    navLinks.style.display = 'flex';
                    searchInput.value = '';
                }
            }
            // On mobile, search stays visible, so don't clear value
        }

        // Close search if clicked outside
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768) {
                // Mobile logic
                if (isMobileSearchActive) {
                    const mobSearch = document.querySelector('.search-container-mob');
                    if (mobSearch) {
                        const isClickInsideMob = mobSearch.contains(event.target);
                        const isClickOnTrigger = event.target.classList.contains('search-trigger');

                        if (!isClickInsideMob && !isClickOnTrigger) {
                            isMobileSearchActive = false;
                            mobSearch.style.display = 'none';
                            const mobInput = document.getElementById('search-input-mob');
                            if (mobInput) mobInput.value = '';
                        }
                    }
                }
            } else {
                // Desktop logic
                if (isSearchActive) {
                    const isClickInsideSearch = searchContainer.contains(event.target);
                    const isClickOnTrigger = event.target.classList.contains('search-trigger');

                    if (!isClickInsideSearch && !isClickOnTrigger) {
                        closeSearch();
                    }
                }
            }
        });

        // Ensure mobile search is hidden initially if element exists
        const mobSearchInit = document.querySelector('.search-container-mob');
        if (mobSearchInit) {
            mobSearchInit.style.display = 'none';
        }

        // Search functionality
        const desktopSearchInput = document.getElementById('search-input');
        if (desktopSearchInput) {
            desktopSearchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    const query = this.value.trim();
                    if (query) {
                        window.location.href = `products.php?search=${encodeURIComponent(query)}`;
                    }
                }
            });
        }

        const mobileSearchInput = document.getElementById('search-input-mob');
        if (mobileSearchInput) {
            mobileSearchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    const query = this.value.trim();
                    if (query) {
                        window.location.href = `products.php?search=${encodeURIComponent(query)}`;
                    }
                }
            });
        }

        // Cart functionality is handled by page-level scripts