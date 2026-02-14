// script.js — Корзина КабельШоп

jQuery(document).ready(function($) {
    // Загружаем корзину из localStorage
    let cart = JSON.parse(localStorage.getItem('cableCart')) || [];

    // Функция сохранения корзины
    function saveCart() {
        localStorage.setItem('cableCart', JSON.stringify(cart));
        renderCart(); // сразу обновляем отображение
    }

    // Функция отрисовки корзины (на странице cart)
    function renderCart() {
        const $tbody = $('#cart-items tbody');
        const $total = $('#cart-total');
        $tbody.empty();

        if (cart.length === 0) {
            $('#cart-table').hide();
            $('#cart-empty').show();
            $('#checkout-link').hide();
            $total.text('0 ₽');
            return;
        }

        $('#cart-table').show();
        $('#cart-empty').hide();
        $('#checkout-link').show();

        let totalSum = 0;

        cart.forEach((item, index) => {
            const sum = item.price * item.qty;
            totalSum += sum;

            $tbody.append(`
                <tr>
                    <td>${item.title}</td>
                    <td>${item.price.toFixed(2)} ₽ / ${item.unit}</td>
                    <td>
                        <input type="number" min="1" value="${item.qty}" class="cart-qty" data-index="${index}" style="width:70px; text-align:center;">
                    </td>
                    <td>${sum.toFixed(2)} ₽</td>
                    <td>
                        <button class="cart-remove" data-index="${index}" style="background:#e74c3c; color:white; border:none; padding:6px 12px; border-radius:4px; cursor:pointer;">×</button>
                    </td>
                </tr>
            `);
        });

        $total.text(totalSum.toFixed(2) + ' ₽');
    }

    // Обработчик изменения количества
    $(document).on('change', '.cart-qty', function() {
        const index = $(this).data('index');
        cart[index].qty = parseInt($(this).val()) || 1;
        saveCart();
    });

    // Обработчик удаления товара
    $(document).on('click', '.cart-remove', function() {
        const index = $(this).data('index');
        cart.splice(index, 1);
        saveCart();
    });

    // Добавление товара в корзину (кнопка на карточке)
    $(document).on('click', '.add-to-cart', function(e) {
        e.preventDefault();

        const $btn = $(this);
        const item = {
            id:    $btn.data('id'),
            title: $btn.data('title') || $btn.closest('.cable-card, .single-cable').find('h1, h3').text().trim(),
            price: parseFloat($btn.data('price')),
            unit:  $btn.data('unit') || 'м',
            qty:   1
        };

        // Проверка валидности данных
        if (!item.id || isNaN(item.price) || item.price <= 0) {
            alert('Ошибка: неверные данные товара');
            console.log('Ошибка добавления:', item);
            return;
        }

        // Проверяем, есть ли уже такой товар
        const existing = cart.find(i => i.id == item.id);
        if (existing) {
            existing.qty += 1;
        } else {
            cart.push(item);
        }

        saveCart();
        alert('Добавлено в корзину: ' + item.title);
        console.log('Корзина после добавления:', cart);
    });

    // Инициализация при загрузке страницы
    renderCart();
});