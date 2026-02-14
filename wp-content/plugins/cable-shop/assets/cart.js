jQuery(document).ready(function($) {
    // Загружаем корзину из localStorage
    let cart = JSON.parse(localStorage.getItem('cableCart')) || [];

    function saveCart() {
        localStorage.setItem('cableCart', JSON.stringify(cart));
        renderCart(); // обновляем отображение
    }

    function renderCart() {
        // код отрисовки таблицы корзины (оставь свой)
        // ...
    }

    // Добавление в корзину — делегирование на document
    $(document).on('click', '.add-to-cart', function(e) {
        e.preventDefault();

        var $btn = $(this);
        var item = {
            id:    $btn.data('id'),
            title: $btn.data('title'),
            price: parseFloat($btn.data('price')),
            unit:  $btn.data('unit') || 'м',
            qty:   1
        };

        if (!item.id || isNaN(item.price)) {
            alert('Ошибка: неверные данные товара');
            return;
        }

        // Проверяем, есть ли уже в корзине
        var existing = cart.find(function(i) { return i.id == item.id; });
        if (existing) {
            existing.qty += 1;
        } else {
            cart.push(item);
        }

        saveCart();
        alert('Добавлено в корзину! (' + item.title + ')');
    });

    // Инициализация корзины при загрузке
    renderCart();
});