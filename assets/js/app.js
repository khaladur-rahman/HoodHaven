document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('.menu-toggle');
    var navigation = document.getElementById('primary-nav');
    if (toggle && navigation) {
        function setMenuOpen(open) {
            navigation.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.textContent = open ? 'Close' : 'Menu';
        }

        toggle.addEventListener('click', function () {
            setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });
        navigation.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setMenuOpen(false);
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                setMenuOpen(false);
                toggle.focus();
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 850) {
                setMenuOpen(false);
            }
        });
    }

    var colorSelect = document.getElementById('color');
    var productImage = document.querySelector('[data-color-placeholder]');
    if (colorSelect && productImage) {
        var imageUrl = new URL(productImage.dataset.colorPlaceholder, window.location.href);
        var updatePlaceholder = function () {
            imageUrl.searchParams.set('color', colorSelect.value);
            productImage.src = imageUrl.toString();
        };
        colorSelect.addEventListener('change', updatePlaceholder);
        updatePlaceholder();
    }
});
