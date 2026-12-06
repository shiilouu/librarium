document.addEventListener('DOMContentLoaded', function () {

    // Bookshelf: click a spine to open that book, the x to closes it
    document.querySelectorAll('[data-shelf]').forEach(function (shelf) {
        function closeAll() {
            shelf.querySelectorAll('.shelf-book.is-open').forEach(function (book) {
                book.classList.remove('is-open');
                var spine = book.querySelector('[data-open-book]');
                if (spine) spine.setAttribute('aria-expanded', 'false');
            });
        }
        shelf.addEventListener('click', function (event) {
            var spine = event.target.closest('[data-open-book]');
            if (spine) {
                closeAll();
                spine.closest('.shelf-book').classList.add('is-open');
                spine.setAttribute('aria-expanded', 'true');
                return;
            }
            if (event.target.closest('[data-close-book]')) {
                closeAll();
            }
        });
    });

    // Quantity − / + buttons on Book details (stays between min and max)
    document.querySelectorAll('[data-qty]').forEach(function (box) {
        var input = box.querySelector('input');
        function change(step) {
            var min = parseInt(input.min, 10) || 1;
            var max = parseInt(input.max, 10) || 999;
            var value = (parseInt(input.value, 10) || min) + step;
            input.value = Math.min(max, Math.max(min, value));
        }
        box.querySelector('[data-qty-minus]').addEventListener('click', function () { change(-1); });
        box.querySelector('[data-qty-plus]').addEventListener('click', function () { change(1); });
    });

    // Shop filters: changing sort or "In stock only" reloads the results
    document.querySelectorAll('[data-auto-submit]').forEach(function (field) {
        field.addEventListener('change', function () { field.form.submit(); });
    });
});
