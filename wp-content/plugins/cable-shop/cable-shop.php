<?php
/**
 * Plugin Name:       КабельШоп
 * Description:       Лёгкий магазин кабельной продукции без WooCommerce
 * Version:           1.3.0
 * Author:            Рафаэль Граф
 * Text Domain:       cable-shop
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CABLE_SHOP_VERSION', '1.3.0' );
define( 'CABLE_SHOP_DIR', plugin_dir_path( __FILE__ ) );
define( 'CABLE_SHOP_URL', plugin_dir_url( __FILE__ ) );

// Подключение стилей и скриптов
add_action( 'wp_enqueue_scripts', 'cable_shop_enqueue_frontend' );
function cable_shop_enqueue_frontend() {
    wp_enqueue_style( 'cable-shop-style', CABLE_SHOP_URL . 'assets/style.css', [], CABLE_SHOP_VERSION );
    wp_enqueue_script( 'cable-shop-script', CABLE_SHOP_URL . 'assets/script.js', ['jquery'], CABLE_SHOP_VERSION, true );
    wp_localize_script( 'cable-shop-script', 'cableShopAjax', [
        'ajaxurl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'cable-shop-nonce' )
    ]);
}

// Регистрация CPT и таксономии
add_action( 'init', 'cable_shop_register_entities' );

function cable_shop_register_entities() {
    register_post_type( 'cable_product', [
        'labels' => [
            'name'               => 'Кабели',
            'singular_name'      => 'Кабель',
            'menu_name'          => 'КабельШоп',
            'add_new'            => 'Добавить кабель',
            'add_new_item'       => 'Добавить новый кабель',
            'edit_item'          => 'Редактировать кабель',
            'all_items'          => 'Все кабели',
        ],
        'public'              => true,
        'has_archive'         => true,
        'supports'            => [ 'title', 'editor', 'excerpt', 'thumbnail' ],
        'menu_icon'           => 'dashicons-products',
        'show_in_rest'        => true,
        'rewrite'             => [ 'slug' => 'kabel' ],
    ]);

    register_taxonomy( 'cable_category', 'cable_product', [
        'labels' => [
            'name'          => 'Категории кабелей',
            'singular_name' => 'Категория',
            'menu_name'     => 'Категории',
        ],
        'hierarchical'      => true,
        'show_ui'           => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'rewrite'           => [ 'slug' => 'kabel-category' ],
    ]);
}
// Мета-боксы
add_action( 'add_meta_boxes', 'cable_shop_add_meta_boxes' );

function cable_shop_add_meta_boxes() {
    add_meta_box(
        'cable_shop_product_meta',
        'Характеристики кабеля',
        'cable_shop_meta_box_callback',
        'cable_product',
        'normal',
        'high'
    );
}

function cable_shop_meta_box_callback( $post ) {
    wp_nonce_field( 'cable_shop_save_meta', 'cable_shop_nonce' );

    $fields = [
        'sku'       => [ 'label' => 'Артикул (SKU)', 'type' => 'text' ],
        'price'     => [ 'label' => 'Текущая цена (₽)', 'type' => 'number', 'step' => '0.01' ],
        'old_price' => [ 'label' => 'Старая цена (₽)', 'type' => 'number', 'step' => '0.01' ],
        'stock'     => [ 'label' => 'Остаток', 'type' => 'number' ],
        'unit'      => [ 'label' => 'Единица', 'type' => 'text', 'placeholder' => 'м, км, бухта' ],
        'specs'     => [ 'label' => 'Характеристики (JSON)', 'type' => 'textarea' ],
    ];

    foreach ( $fields as $key => $f ) {
        $value = get_post_meta( $post->ID, '_' . $key, true );
        echo '<p>';
        echo '<label for="cable_' . esc_attr( $key ) . '">' . esc_html( $f['label'] ) . ':</label><br>';
        if ( $f['type'] === 'textarea' ) {
            echo '<textarea id="cable_' . esc_attr( $key ) . '" name="cable_' . esc_attr( $key ) . '" rows="5" style="width:100%">' . esc_textarea( $value ) . '</textarea>';
        } else {
            echo '<input type="' . esc_attr( $f['type'] ) . '" id="cable_' . esc_attr( $key ) . '" name="cable_' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" step="' . ( $f['step'] ?? 1 ) . '" style="width:100%" placeholder="' . ( $f['placeholder'] ?? '' ) . '">';
        }
        echo '</p>';
    }
}

add_action( 'save_post_cable_product', 'cable_shop_save_meta' );

function cable_shop_save_meta( $post_id ) {
    if ( ! isset( $_POST['cable_shop_nonce'] ) || ! wp_verify_nonce( $_POST['cable_shop_nonce'], 'cable_shop_save_meta' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $fields = [ 'sku', 'price', 'old_price', 'stock', 'unit', 'specs' ];

    foreach ( $fields as $field ) {
        if ( isset( $_POST['cable_' . $field] ) ) {
            $value = $_POST['cable_' . $field];
            if ( in_array( $field, [ 'price', 'old_price', 'stock' ] ) ) {
                $value = floatval( $value );
            } elseif ( $field === 'specs' ) {
                $value = stripslashes( $value ); // чтобы JSON не экранировался
            } else {
                $value = sanitize_text_field( $value );
            }
            update_post_meta( $post_id, '_' . $field, $value );
        }
    }
}
// Таблица заказов
register_activation_hook( __FILE__, 'cable_shop_create_orders_table' );

function cable_shop_create_orders_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cable_orders';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        user_name varchar(255) DEFAULT NULL,
        user_phone varchar(100) DEFAULT NULL,
        user_email varchar(100) DEFAULT NULL,
        total_price decimal(12,2) NOT NULL DEFAULT 0.00,
        status varchar(50) DEFAULT 'new',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        items longtext NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}
// Админ-меню
add_action( 'admin_menu', 'cable_shop_admin_menu' );

function cable_shop_admin_menu() {
    add_menu_page(
        'КабельШоп',
        'КабельШоп',
        'manage_options',
        'cable-shop',
        null,
        'dashicons-products',
        30
    );

    add_submenu_page(
        'cable-shop',
        'Каталог товаров',
        'Каталог товаров',
        'manage_options',
        'edit.php?post_type=cable_product'
    );

    add_submenu_page(
        'cable-shop',
        'Заказы',
        'Заказы',
        'manage_options',
        'cable-shop-orders',
        'cable_shop_orders_page'
    );

    add_submenu_page(
        'cable-shop',
        'Импорт CSV',
        'Импорт CSV',
        'manage_options',
        'cable-shop-import',
        'cable_shop_import_page'
    );
}

// Страница заказов + экспорт CSV
function cable_shop_orders_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'cable_orders';

    // Обработка массового изменения статуса
    if ( isset( $_POST['action'] ) && $_POST['action'] === 'change_status' && check_admin_referer( 'bulk-orders' ) ) {
        $status = sanitize_text_field( $_POST['new_status'] ?? '' );
        $order_ids = array_map( 'intval', (array) $_POST['order_ids'] ?? [] );

        if ( ! empty( $status ) && ! empty( $order_ids ) ) {
            foreach ( $order_ids as $order_id ) {
                $wpdb->update(
                    $table,
                    [ 'status' => $status ],
                    [ 'id' => $order_id ],
                    [ '%s' ],
                    [ '%d' ]
                );
            }
            echo '<div class="notice notice-success is-dismissible"><p>Статусы заказов обновлены.</p></div>';
        }
    }

    // Экспорт CSV (оставляем как было)
    if ( isset( $_GET['action'] ) && $_GET['action'] === 'export' ) {
        cable_shop_export_orders_csv();
        exit;
    }

    $orders = $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC" );

    ?>
    <div class="wrap">
        <h1>Заказы 
            <a href="?page=cable-shop-orders&action=export" class="button button-primary">Экспорт в CSV</a>
        </h1>

        <form method="post">
            <?php wp_nonce_field( 'bulk-orders' ); ?>
            <div class="tablenav top">
                <div class="alignleft actions bulkactions">
                    <label for="bulk-action-selector-top" class="screen-reader-text">Выберите действие</label>
                    <select name="action" id="bulk-action-selector-top">
                        <option value="-1">Действия</option>
                        <option value="change_status">Изменить статус</option>
                    </select>
                    <select name="new_status">
                        <option value="">Выберите статус</option>
                        <option value="new">Новый</option>
                        <option value="processing">В обработке</option>
                        <option value="completed">Завершён</option>
                        <option value="cancelled">Отменён</option>
                    </select>
                    <input type="submit" class="button action" value="Применить">
                </div>
            </div>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <td id="cb" class="manage-column column-cb check-column">
                            <label class="screen-reader-text" for="cb-select-all-1">Выделить все</label>
                            <input id="cb-select-all-1" type="checkbox">
                        </td>
                        <th>ID</th>
                        <th>Имя</th>
                        <th>Телефон</th>
                        <th>Email</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                        <th>Дата</th>
                        <th>Товары</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $orders as $order ) : ?>
                    <tr>
                        <th scope="row" class="check-column">
                            <input type="checkbox" name="order_ids[]" value="<?php echo $order->id; ?>">
                        </th>
                        <td><?php echo $order->id; ?></td>
                        <td><?php echo esc_html( $order->user_name ); ?></td>
                        <td><?php echo esc_html( $order->user_phone ); ?></td>
                        <td><?php echo esc_html( $order->user_email ); ?></td>
                        <td><?php echo number_format( $order->total_price, 2, ',', ' ' ); ?> ₽</td>
                        <td><?php echo esc_html( ucfirst( $order->status ) ); ?></td>
                        <td><?php echo date_i18n( 'd.m.Y H:i', strtotime( $order->created_at ) ); ?></td>
                        <td><pre style="margin:0; white-space:pre-wrap;"><?php echo esc_html( $order->items ); ?></pre></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </form>
    </div>
    <?php
}

function cable_shop_export_orders_csv() {
    global $wpdb;
    $table = $wpdb->prefix . 'cable_orders';
    $orders = $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC" );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=orders_' . date('Y-m-d') . '.csv' );

    $output = fopen( 'php://output', 'w' );
    fputcsv( $output, [ 'ID', 'Имя', 'Телефон', 'Email', 'Сумма', 'Статус', 'Дата', 'Товары' ] );

    foreach ( $orders as $order ) {
        fputcsv( $output, [
            $order->id,
            $order->user_name,
            $order->user_phone,
            $order->user_email,
            $order->total_price,
            $order->status,
            $order->created_at,
            $order->items
        ] );
    }

    fclose( $output );
    exit;
}

// Страница импорта CSV
function cable_shop_import_page() {
    $message = '';

    if ( isset( $_POST['cable_import_submit'] ) && check_admin_referer( 'cable_import_action' ) ) {
        if ( isset( $_FILES['csv_file'] ) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK ) {
            $file = $_FILES['csv_file']['tmp_name'];
            $result = cable_shop_import_csv( $file );
            $message = '<div class="notice notice-' . ( $result['success'] ? 'success' : 'error' ) . ' is-dismissible"><p>' . $result['message'] . '</p></div>';
        }
    }

    ?>
    <div class="wrap">
        <h1>Импорт товаров из CSV</h1>
        <?php echo $message; ?>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field( 'cable_import_action' ); ?>
            <p>Формат: title,sku,price,unit_price,old_price,unit,stock,category,description,excerpt,image_url,store_name,url,specs</p>
            <input type="file" name="csv_file" accept=".csv" required>
            <br><br>
            <input type="submit" name="cable_import_submit" class="button button-primary" value="Импортировать">
        </form>
    </div>
    <?php
}

function cable_shop_import_csv( $file ) {
    if ( ( $handle = fopen( $file, 'r' ) ) === false ) {
        return [ 'success' => false, 'message' => 'Не удалось открыть файл.' ];
    }

    $header = fgetcsv( $handle );
    $header = array_map( function( $h ) {
        $h = preg_replace( '/^\xEF\xBB\xBF/', '', $h );
        return trim( str_replace( [ '"', "'" ], '', $h ) );
    }, $header );

    $imported = 0;
    $skipped = 0;

    while ( ( $row = fgetcsv( $handle ) ) !== false ) {
        $row = array_map( 'trim', $row );
        if ( count( $row ) < 5 || empty( $row[0] ) || empty( $row[1] ) ) {
            $skipped++;
            continue;
        }

        $data = array_combine( $header, $row );

        $existing = get_posts( [
            'post_type'      => 'cable_product',
            'meta_key'       => '_sku',
            'meta_value'     => $data['sku'],
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ] );

        if ( $existing ) {
            $post_id = $existing[0];
        } else {
            $post_id = wp_insert_post( [
                'post_title'   => sanitize_text_field( $data['title'] ),
                'post_content' => wp_kses_post( $data['description'] ?? $data['title'] ),
                'post_excerpt' => sanitize_text_field( $data['excerpt'] ?? $data['title'] ),
                'post_status'  => 'publish',
                'post_type'    => 'cable_product',
            ], true );

            if ( is_wp_error( $post_id ) ) {
                $skipped++;
                continue;
            }
        }

        update_post_meta( $post_id, '_sku',       sanitize_text_field( $data['sku'] ?? '' ) );
        update_post_meta( $post_id, '_price',      floatval( $data['unit_price'] ?: $data['price'] ?: 0 ) );
        update_post_meta( $post_id, '_old_price',  floatval( $data['old_price'] ?? 0 ) );
        update_post_meta( $post_id, '_unit',       sanitize_text_field( $data['unit'] ?? 'м' ) );
        update_post_meta( $post_id, '_stock',      sanitize_text_field( $data['stock'] ?? '0' ) );
        update_post_meta( $post_id, '_specs',      wp_kses_post( $data['specs'] ?? '{}' ) );

        if ( ! empty( $data['category'] ) ) {
            $cat_name = trim( $data['category'] );
            $term = term_exists( $cat_name, 'cable_category' );
            if ( ! $term ) {
                $term = wp_insert_term( $cat_name, 'cable_category' );
            }
            if ( ! is_wp_error( $term ) ) {
                wp_set_object_terms( $post_id, (int) $term['term_id'], 'cable_category', true );
            }
        }

        if ( ! empty( $data['image_url'] ) && filter_var( $data['image_url'], FILTER_VALIDATE_URL ) ) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            $attach_id = media_sideload_image( $data['image_url'], $post_id, $data['title'], 'id' );
            if ( ! is_wp_error( $attach_id ) ) {
                set_post_thumbnail( $post_id, $attach_id );
            }
        }

        $imported++;
    }

    fclose( $handle );

    return [ 'success' => true, 'message' => "Импорт завершён: $imported товаров добавлено/обновлено, $skipped пропущено." ];
}
// Главный каталогAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA
add_shortcode( 'cable-shop-catalog', 'cable_shop_catalog_shortcode' );

function cable_shop_catalog_shortcode( $atts ) {
    $atts = shortcode_atts( [ 'per_page' => 12 ], $atts );

    $paged = max( 1, get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1 );

    // Получаем параметры фильтра из GET
    $category_slug = isset( $_GET['category'] ) ? sanitize_title( $_GET['category'] ) : '';
    $price_min     = isset( $_GET['price_min'] ) ? floatval( $_GET['price_min'] ) : '';
    $price_max     = isset( $_GET['price_max'] ) ? floatval( $_GET['price_max'] ) : '';
    $in_stock_only = isset( $_GET['in_stock'] ) && $_GET['in_stock'] === '1';

    $args = [
        'post_type'      => 'cable_product',
        'posts_per_page' => $atts['per_page'],
        'paged'          => $paged,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
    ];

    // Фильтр по категории
    if ( ! empty( $category_slug ) ) {
        $args['tax_query'] = [
            [
                'taxonomy' => 'cable_category',
                'field'    => 'slug',
                'terms'    => $category_slug,
            ],
        ];
    }

    // Фильтр по цене (через meta_query)
    $meta_query = [];
    if ( $price_min !== '' || $price_max !== '' ) {
        $price_clause = [ 'key' => '_price', 'type' => 'NUMERIC' ];

        if ( $price_min !== '' ) {
            $price_clause['value']   = $price_min;
            $price_clause['compare'] = '>=';
        }
        if ( $price_max !== '' ) {
            if ( isset( $price_clause['compare'] ) ) {
                $meta_query[] = $price_clause;
                $price_clause = [ 'key' => '_price', 'type' => 'NUMERIC' ];
            }
            $price_clause['value']   = $price_max;
            $price_clause['compare'] = '<=';
        }

        $meta_query[] = $price_clause;
    }

    // Только в наличии
    if ( $in_stock_only ) {
        $meta_query[] = [
            'key'     => '_stock',
            'value'   => 'IN',
            'compare' => '='
        ];
    }

    if ( ! empty( $meta_query ) ) {
        $args['meta_query'] = $meta_query;
        if ( count( $meta_query ) > 1 ) {
            $args['meta_query']['relation'] = 'AND';
        }
    }

    $query = new WP_Query( $args );

    ob_start();
    ?>
    <div class="cable-shop-filter" style="margin:20px 0; padding:15px; background:#f8f8f8; border-radius:8px;">
        <form method="get" action="">
            <div style="display:flex; flex-wrap:wrap; gap:15px; align-items:center;">
                <!-- Категория -->
                <div>
                    <label>Категория:</label><br>
                    <select name="category">
                        <option value="">Все категории</option>
                        <?php
                        $categories = get_terms( 'cable_category', [ 'hide_empty' => false ] );
                        foreach ( $categories as $cat ) {
                            $selected = ( $category_slug === $cat->slug ) ? 'selected' : '';
                            echo '<option value="' . esc_attr( $cat->slug ) . '" ' . $selected . '>' . esc_html( $cat->name ) . '</option>';
                        }
                        ?>
                    </select>
                </div>

                <!-- Цена от -->
                <div>
                    <label>Цена от:</label><br>
                    <input type="number" name="price_min" value="<?php echo esc_attr( $price_min ); ?>" placeholder="0" min="0" style="width:100px; padding:8px;">
                </div>

                <!-- Цена до -->
                <div>
                    <label>Цена до:</label><br>
                    <input type="number" name="price_max" value="<?php echo esc_attr( $price_max ); ?>" placeholder="∞" min="0" style="width:100px; padding:8px;">
                </div>

                <!-- Только в наличии -->
                <div style="margin-top:25px;">
                    <label>
                        <input type="checkbox" name="in_stock" value="1" <?php checked( $in_stock_only ); ?>>
                        Только в наличии
                    </label>
                </div>

                <div style="margin-top:25px;">
                    <button type="submit" style="padding:10px 20px; background:#3498db; color:white; border:none; border-radius:6px; cursor:pointer;">Применить</button>
                </div>
            </div>
        </form>
    </div>

    <?php if ( ! $query->have_posts() ) : ?>
        <p style="text-align:center; padding:40px; color:#777;">Товары по выбранным фильтрам не найдены.</p>
    <?php else : ?>
        <div class="cable-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
            <?php while ( $query->have_posts() ) : $query->the_post(); ?>
                <?php
                $id        = get_the_ID();
                $price     = floatval( get_post_meta( $id, '_price', true ) );
                $old_price = floatval( get_post_meta( $id, '_old_price', true ) );
                $unit      = get_post_meta( $id, '_unit', true ) ?: 'м';
                $stock     = get_post_meta( $id, '_stock', true );
                $sku       = get_post_meta( $id, '_sku', true );
                $image     = get_the_post_thumbnail_url( $id, 'medium' );
                ?>
                <div class="cable-card" style="border:1px solid #ddd; border-radius:8px; overflow:hidden;">
                    <?php if ( $image ) : ?>
                        <img src="<?php echo esc_url( $image ); ?>" alt="<?php the_title_attribute(); ?>" style="width:100%; height:180px; object-fit:cover;">
                    <?php endif; ?>
                    <div style="padding:15px;">
                        <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                        <p><strong>Арт:</strong> <?php echo esc_html( $sku ); ?></p>
                        <p style="font-size:1.4em; font-weight:bold; color:#c0392b;">
                            <?php echo number_format( $price, 2, ',', ' ' ); ?> ₽ / <?php echo esc_html( $unit ); ?>
                            <?php if ( $old_price > 0 ) : ?>
                                <span style="font-size:0.8em; color:#999; text-decoration:line-through; margin-left:10px;">
                                    <?php echo number_format( $old_price, 2, ',', ' ' ); ?> ₽
                                </span>
                            <?php endif; ?>
                        </p>
                        <p style="<?php echo $stock === 'IN' ? 'color:#27ae60;' : 'color:#e67e22;'; ?>">
                            <?php echo $stock === 'IN' ? 'В наличии' : 'Под заказ / Нет'; ?>
                        </p>
                        <button class="add-to-cart" data-id="<?php echo $id; ?>" data-title="<?php the_title_attribute(); ?>" data-price="<?php echo $price; ?>" data-unit="<?php echo esc_attr( $unit ); ?>" style="width:100%; padding:10px; background:#27ae60; color:white; border:none; border-radius:4px; cursor:pointer;">В корзину</button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <?php echo paginate_links( [ 'total' => $query->max_num_pages, 'current' => $paged ] ); ?>
    <?php endif; ?>

    <?php
    wp_reset_postdata();
    return ob_get_clean();
}

// Категория
add_shortcode( 'cable-shop-category', function( $atts ) {
    $atts = shortcode_atts( [ 'category' => '' ], $atts );
    if ( empty( $atts['category'] ) ) return '';
    return do_shortcode( '[cable-shop-catalog category="' . esc_attr( $atts['category'] ) . '"]' );
});

// Карточка товара
add_shortcode( 'cable-shop-product', function( $atts ) {
    $atts = shortcode_atts( [ 'id' => 0 ], $atts );
    $id = intval( $atts['id'] );
    if ( ! $id ) return '<p>Товар не указан.</p>';

    $post = get_post( $id );
    if ( ! $post || $post->post_type !== 'cable_product' ) return '<p>Товар не найден.</p>';

    $price     = floatval( get_post_meta( $id, '_price', true ) );
    $old_price = floatval( get_post_meta( $id, '_old_price', true ) );
    $unit      = get_post_meta( $id, '_unit', true ) ?: 'м';
    $stock     = get_post_meta( $id, '_stock', true );
    $specs     = get_post_meta( $id, '_specs', true );
    $image     = get_the_post_thumbnail_url( $id, 'large' );

    ob_start();
    ?>
    <div class="single-cable">
        <h1><?php echo esc_html( $post->post_title ); ?></h1>

        <?php if ( $image ) : ?>
            <img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $post->post_title ); ?>" style="max-width:100%; height:auto; border-radius:8px;">
        <?php endif; ?>

        <div style="margin:20px 0; font-size:1.8em; font-weight:bold; color:#c0392b;">
            <?php echo number_format( $price, 2, ',', ' ' ); ?> ₽ / <?php echo esc_html( $unit ); ?>
            <?php if ( $old_price > 0 && $old_price > $price ) : ?>
                <span style="font-size:0.8em; color:#777; text-decoration:line-through; margin-left:15px;">
                    <?php echo number_format( $old_price, 2, ',', ' ' ); ?> ₽
                </span>
            <?php endif; ?>
        </div>

        <p style="font-size:1.2em;">
            <strong>Наличие:</strong> 
            <span style="<?php echo $stock === 'IN' ? 'color:#27ae60;' : 'color:#e67e22;'; ?>">
                <?php echo $stock === 'IN' ? 'В наличии' : ($stock === 'ORDER' ? 'Под заказ' : 'Нет в наличии'); ?>
            </span>
        </p>

        <?php if ( $specs && $specs !== '{}' && $specs !== '[]' ) : ?>
            <h3 style="margin-top:30px;">Характеристики</h3>
            <?php
            $specs_arr = json_decode( $specs, true );
            if ( json_last_error() === JSON_ERROR_NONE && is_array( $specs_arr ) && ! empty( $specs_arr ) ) :
            ?>
                <table style="width:100%; border-collapse:collapse; margin:15px 0;">
                    <tbody>
                    <?php foreach ( $specs_arr as $k => $v ) : ?>
                        <tr style="border-bottom:1px solid #eee;">
                            <td style="padding:10px; font-weight:bold; width:35%;"><?php echo esc_html( $k ); ?>:</td>
                            <td style="padding:10px;"><?php echo esc_html( $v ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <pre style="background:#f8f8f8; padding:15px; border-radius:6px; white-space:pre-wrap;"><?php echo esc_html( $specs ); ?></pre>
            <?php endif; ?>
        <?php endif; ?>

        <div style="margin-top:30px;">
            <?php echo apply_filters( 'the_content', $post->post_content ); ?>
        </div>

        <button class="add-to-cart" 
                data-id="<?php echo esc_attr( $id ); ?>" 
                data-title="<?php the_title_attribute(); ?>" 
                data-price="<?php echo esc_attr( $price ); ?>" 
                data-unit="<?php echo esc_attr( $unit ); ?>" 
                style="margin-top:30px; padding:12px 30px; background:#27ae60; color:white; border:none; border-radius:6px; cursor:pointer; font-size:1.1em;">
            В корзину
        </button>
    </div>
    <?php
    return ob_get_clean();
});
// Корзина
add_shortcode( 'cable-shop-cart', 'cable_shop_cart_shortcode' );

function cable_shop_cart_shortcode() {
    ob_start();
    ?>
    <div id="cable-shop-cart">
        <h2>Корзина</h2>
        <table id="cart-items" style="width:100%; border-collapse:collapse;">
            <thead>
                <tr>
                    <th>Товар</th>
                    <th>Цена</th>
                    <th>Кол-во</th>
                    <th>Сумма</th>
                    <th></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <p style="font-size:1.4em; margin:20px 0;">Итого: <span id="cart-total">0 ₽</span></p>
        <a href="/oformlenie-zakaza" class="button" style="display:inline-block; padding:12px 24px; background:#27ae60; color:white; text-decoration:none; border-radius:6px;">Оформить заказ</a>
    </div>

    <script>
        let cart = JSON.parse(localStorage.getItem('cableCart')) || [];

        function renderCart() {
            const tbody = document.querySelector('#cart-items tbody');
            tbody.innerHTML = '';
            let total = 0;

            cart.forEach((item, index) => {
                const sum = item.price * item.qty;
                total += sum;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${item.title}</td>
                    <td>${item.price.toFixed(2)} ₽ / ${item.unit}</td>
                    <td><input type="number" min="1" value="${item.qty}" data-index="${index}" class="qty-input" style="width:60px;"></td>
                    <td>${sum.toFixed(2)} ₽</td>
                    <td><button class="remove-item" data-index="${index}">×</button></td>
                `;
                tbody.appendChild(tr);
            });

            document.getElementById('cart-total').textContent = total.toFixed(2) + ' ₽';

            document.querySelectorAll('.qty-input').forEach(input => {
                input.addEventListener('change', updateQty);
            });
            document.querySelectorAll('.remove-item').forEach(btn => {
                btn.addEventListener('click', removeItem);
            });
        }

        function updateQty(e) {
            const idx = e.target.dataset.index;
            cart[idx].qty = parseInt(e.target.value) || 1;
            saveCart();
            renderCart();
        }

        function removeItem(e) {
            const idx = e.target.dataset.index;
            cart.splice(idx, 1);
            saveCart();
            renderCart();
        }

        function saveCart() {
            localStorage.setItem('cableCart', JSON.stringify(cart));
        }

        document.addEventListener('click', e => {
            if (e.target.classList.contains('add-to-cart')) {
                const card = e.target.closest('.cable-card, .single-cable-product');
                if (!card) return;

                const item = {
                    id: card.dataset.id,
                    title: card.dataset.title || card.querySelector('h1, h3').textContent.trim(),
                    price: parseFloat(card.dataset.price),
                    unit: card.dataset.unit || 'м',
                    qty: 1
                };

                const existing = cart.find(i => i.id === item.id);
                if (existing) existing.qty += 1;
                else cart.push(item);

                saveCart();
                alert('Добавлено в корзину!');
                renderCart();
            }
        });

        renderCart();
    </script>
    <?php
    return ob_get_clean();
}

// Оформление заказа
add_shortcode( 'cable-shop-checkout', 'cable_shop_checkout_shortcode' );

function cable_shop_checkout_shortcode() {
    ob_start();
    ?>
    <div id="cable-shop-checkout">
        <h2>Оформление заказа</h2>
        <form id="checkout-form">
            <p><label>Имя *</label><br><input type="text" name="user_name" required></p>
            <p><label>Телефон *</label><br><input type="tel" name="user_phone" required></p>
            <p><label>Email</label><br><input type="email" name="user_email"></p>
            <p>Сумма к оплате: <strong id="checkout-total">0 ₽</strong></p>
            <button type="submit">Отправить заказ</button>
        </form>
    </div>

    <script>
        document.getElementById('checkout-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const cart = JSON.parse(localStorage.getItem('cableCart')) || [];
            if (cart.length === 0) return alert('Корзина пуста!');

            const formData = new FormData(this);
            formData.append('action', 'cable_shop_submit_order');
            formData.append('items', JSON.stringify(cart));
            formData.append('total', cart.reduce((sum, i) => sum + i.price * i.qty, 0));

            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Заказ #' + data.data.order_id + ' отправлен!');
                    localStorage.removeItem('cableCart');
                    location.reload();
                } else {
                    alert('Ошибка: ' + data.data.message);
                }
            });
        });

        const cart = JSON.parse(localStorage.getItem('cableCart')) || [];
        document.getElementById('checkout-total').textContent = cart.reduce((sum, i) => sum + i.price * i.qty, 0).toFixed(2) + ' ₽';
    </script>
    <?php
    return ob_get_clean();
}

// AJAX обработка заказа + email
add_action( 'wp_ajax_cable_shop_submit_order', 'cable_shop_submit_order' );
add_action( 'wp_ajax_nopriv_cable_shop_submit_order', 'cable_shop_submit_order' );

function cable_shop_submit_order() {
    $name  = sanitize_text_field( $_POST['user_name'] ?? '' );
    $phone = sanitize_text_field( $_POST['user_phone'] ?? '' );
    $email = sanitize_email( $_POST['user_email'] ?? '' );
    $items = wp_unslash( $_POST['items'] ?? '[]' );
    $total = floatval( $_POST['total'] ?? 0 );

    if ( empty( $name ) || empty( $phone ) || empty( $items ) || $total <= 0 ) {
        wp_send_json_error( [ 'message' => 'Заполните все поля' ] );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'cable_orders';

    $result = $wpdb->insert( $table, [
        'user_name'   => $name,
        'user_phone'  => $phone,
        'user_email'  => $email,
        'total_price' => $total,
        'status'      => 'new',
        'items'       => $items,
    ] );

    if ( $result ) {
        $order_id = $wpdb->insert_id;
        $admin_email = get_option( 'admin_email' );
        wp_mail( $admin_email, 'Новый заказ #' . $order_id, "Заказ от $name\nТелефон: $phone\nEmail: $email\nСумма: $total ₽\nТовары:\n" . $items );
        wp_send_json_success( [ 'order_id' => $order_id ] );
    } else {
        wp_send_json_error( [ 'message' => 'Ошибка сохранения' ] );
    }
}

// Конец файла