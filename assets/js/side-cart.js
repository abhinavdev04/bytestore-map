/* Adds to cart without leaving the page and shows the cart in a side panel. */
(function () {
    var panel = document.getElementById('side-cart');
    var backdrop = document.getElementById('side-cart-backdrop');
    var list = document.getElementById('side-cart-items');
    if (!panel) { return; }
    var url = 'add_to_cart.php';

    function element(tag, text) {
        var el = document.createElement(tag);
        if (text) { el.textContent = text; }
        return el;
    }

    function send(body) {
        body.append('ajax', '1');
        return fetch(url, { method: 'POST', body: body }).then(function (response) { return response.json(); });
    }

    function render(cart) {
        list.textContent = '';
        cart.items.forEach(function (item) {
            var row = element('div');
            row.className = 'side-cart__item';
            var image = element('img');
            image.src = item.image;
            image.alt = '';
            var info = element('div');
            info.appendChild(element('strong', item.name));
            info.appendChild(element('div', (item.variant ? item.variant + ' · ' : '') + item.quantity + ' × ' + item.price));
            var remove = element('button', 'Remove');
            remove.type = 'button';
            remove.className = 'btn btn--sm btn--outline';
            remove.addEventListener('click', function () {
                var body = new FormData();
                body.append('remove', item.cart_id);
                send(body).then(render);
            });
            row.append(image, info, remove);
            list.appendChild(row);
        });
        if (!cart.items.length) { list.appendChild(element('p', 'Your cart is empty.')); }
        document.getElementById('side-cart-total').textContent = cart.total;
        badge(cart.count);
    }

    function badge(count) {
        var link = document.querySelector('.navbar__actions a[title="Cart"]');
        if (!link) { return; }
        var mark = link.querySelector('.navbar__badge');
        if (!mark) { mark = element('span'); mark.className = 'navbar__badge'; link.appendChild(mark); }
        mark.textContent = count;
        mark.style.display = count > 0 ? '' : 'none';
    }

    function open(isOpen) {
        panel.hidden = !isOpen;
        backdrop.hidden = !isOpen;
        if (isOpen) { document.getElementById('side-cart-close').focus(); }
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var action = form.getAttribute('action') || '';
        if (event.defaultPrevented || action.indexOf('add_to_cart.php') === -1) { return; }
        event.preventDefault();
        url = action;
        send(new FormData(form))
            .then(function (cart) { render(cart); open(true); })
            .catch(function () { form.submit(); }); // fall back to the normal cart page
    });

    document.getElementById('side-cart-close').addEventListener('click', function () { open(false); });
    backdrop.addEventListener('click', function () { open(false); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { open(false); } });
})();
