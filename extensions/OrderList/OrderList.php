<?php
/**
 * Расширение выводит списко пользователей
 */
namespace IN_WC_CRM\Extensions;
use \IN_WC_CRM\Plugin as Plugin;
use \WC_Payment_Gateways as WC_Payment_Gateways;

class OrderList extends BaseAdminPage
{
    /**
     * Конструктор класса
     * Инициализирует свойства класса
     */
    public function __construct()
    {
        parent::__construct();
        if ( ! $this->isEnabled() ) 
            return;
		
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueueScripts' ) );
        add_action( 'wp_ajax_inwccrm_get_order_list', array( $this, 'getOrderList' ) );
    }

    /**
     * Возвращает название расширения
     * @return string
     */
    public function getTitle()
    {
        return __( 'Заказы', IN_WC_CRM );
    }

    /**
     * Возвращает название расширения
     * @return string
     */
    public function getDescription()
    {
        return __( 'Работа со списоком заказов', IN_WC_CRM );
    }
    
    /**
     * Отрисовывает содержимое страницы
     */
    protected function renderAdminPageContent()
    {
        @include 'views/orderlist.php';
    }

    /**
     * Формирует и возвращает массив колонок таблицы заказов
     * @return mixed
     */
    private function getColumns()
    {
        return apply_filters( 'inwccrm_orderlist_columns', array(
          'id'              => __( '№ Заказа', IN_WC_CRM ),
          'date'            => __( 'Дата', IN_WC_CRM ),
          'customer'        => __( 'ФИО', IN_WC_CRM ),
          'total'           => __( 'Сумма', IN_WC_CRM ),
          'payment_method'  => __( 'Оплата', IN_WC_CRM ),
          'shipping_method' => __( 'Доставка', IN_WC_CRM ),
          'shipping_cost'   => __( 'Стоимость доставки', IN_WC_CRM )
        ) );
    }

    /**
     * Возвращает значение поля заказа
     * @param string $column  Колонка
     * @param mixed $order Заказ
     * @return mixed
     */
    private function getOrderColumn($column, $order)
    {
        switch ( $column )
        {
            case 'id':
                $data = $order->get_order_number();
                break;

            case 'date':
                $data = $order->get_date_created()->date_i18n('d.m.Y');
                break;

            case 'customer':
                $data = $order->get_formatted_billing_full_name();
                break;

            case 'total':
                //$data = $order->calculate_totals();
                $data = $order->get_total();
                break;
                
            case 'payment_method':
                $data = $order->get_payment_method_title();
                break;

            case 'shipping_method':
                $data = $order->get_shipping_method();
                break;

            case 'shipping_cost':
                $data = $order->get_shipping_total();
                break;                

            default: 
                $data = '';
        }
        return apply_filters( 'inwccrm_orderlist_column_data', $data, $column, $order );
    }


    /**
     * Подключает скрипты
     */
    public function enqueueScripts()
    {
        // jQuery
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-autocomplete');
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_style( 'jquery-ui-theme', '//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css' );

        // Select 2 — берём локальную сборку WooCommerce (selectWoo = форк Select2 4.0.3),
        // совместимую с текущей jQuery. Внешний CDN с версией 3.4.8 не использовать.
        $select2CssFile = WC()->plugin_path() . '/assets/css/select2.css';
        $select2JsFile = WC()->plugin_path() . '/assets/js/selectWoo/selectWoo.full.min.js';
        wp_register_style( 'inwccrm-select2', WC()->plugin_url() . '/assets/css/select2.css', array(), filemtime( $select2CssFile ), 'all' );
        wp_register_script( 'inwccrm-select2', WC()->plugin_url() . '/assets/js/selectWoo/selectWoo.full.min.js', array( 'jquery' ), filemtime( $select2JsFile ), true );
        wp_enqueue_style( 'inwccrm-select2' );
        wp_enqueue_script( 'inwccrm-select2' );

        /* Font Awesome */
        wp_enqueue_style( 'fa-5', Plugin::get()->url . 'asserts/fontawesome-free-5.11.2-web/css/all.css' );

        // DataTables
        $dataTables = 'DataTables';
        wp_register_script( 
            $dataTables, 
            Plugin::get()->url . 'asserts/DataTables/datatables.min.js', 
            array( 'jquery', 'jquery-ui-autocomplete', 'jquery-ui-datepicker' ),
            '1.10.20', 
            true );
        wp_enqueue_script( $dataTables ); 
        wp_enqueue_style( $dataTables, Plugin::get()->url . 'asserts/DataTables/datatables.min.css' );         

        // Скрипты расширения
        $scriptID = IN_WC_CRM . '-orderlist';
        $scriptFile = 'extensions/OrderList/js/orderlist.js';
        wp_register_script( 
            $scriptID, 
            Plugin::get()->url . $scriptFile, 
            array( 'jquery', 'jquery-ui-autocomplete', 'jquery-ui-datepicker', $dataTables ),
            filemtime( Plugin::get()->path . $scriptFile ), 
            true );
        wp_enqueue_script( $scriptID );
        
        // Параметры и строки для скриптов
        $objectName = 'IN_WC_CRM_OrderList';
        $data = array(
            'viewOrderTitle' => __( 'Просмотреть заказ', IN_WC_CRM ),
            'pageLength' => apply_filters( 'inwccrm_orderlist_page_length', 10 ),
            'columns' => $this->getColumns(),
            'resultMessage' => __( 'Найдено %1$s заказов из %2$s.', IN_WC_CRM ),
            'truncatedMessage' => __( 'Показано %1$s из %2$s. За один раз загружается не больше %3$s заказов. Обработайте их и нажмите «Найти заказы» снова — подгрузится следующая порция.', IN_WC_CRM ),
        );
        wp_localize_script( $scriptID, $objectName, $data );
    }

    /**
     * Возвращает массив id => title методов доставки
     * @return mixed
     */
    private function getShippingMethods()
    {
        $shippingMethods = array();
        $shipping = WC()->shipping();
        foreach( $shipping->get_shipping_methods() as $key => $method )
        {
            $shippingMethods[$key] = $method->method_title;
        }
        return apply_filters( 'inwccrm_orderlist_shipping_methods', $shippingMethods );
    }

    /**
     * Возвращает массив id => title методов оплаты
     * @return mixed
     */
    private function getPaymentMethods()
    {
        $paymentMethods = array();
        $gateways = new WC_Payment_Gateways();
        foreach( $gateways->get_available_payment_gateways() as $key => $gateway )
        {
            if ( $gateway->enabled != 'yes') continue;
            $paymentMethods[$key] = $gateway->method_title;
        }
        return apply_filters( 'inwccrm_orderlist_payment_methods', $paymentMethods );
    }    

    /**
     * Возвращает массив id => title статусов заказов
     * @return mixed
     */
    private function getOrderStatuses()
    {
        return apply_filters( 'inwccrm_orderlist_order_statuses', wc_get_order_statuses() );
    }

    /**
     * Возвращает id заказов, способ доставки которых совпадает с выбранными методами
     * @param array $args Параметры запроса заказов
     * @param array $shippingMethods Названия выбранных методов доставки
     * @return array
     */
    private function getShippingMatchedOrderIds( $args, $shippingMethods )
    {
        global $wpdb;

        // Заказы, подходящие под остальные фильтры: статус, оплата, даты
        unset( $args['limit'], $args['paginate'], $args['return'] );
        $args['return'] = 'ids';
        $args['limit'] = -1;
        $candidateIds = wc_get_orders( $args );
        if ( empty( $candidateIds ) )
            return array();

        // Среди них оставляем заказы с подходящим названием способа доставки
        $conditions = array();
        foreach ( $shippingMethods as $method )
        {
            $conditions[] = $wpdb->prepare( 'order_item_name LIKE %s', '%' . $wpdb->esc_like( $method ) . '%' );
        }
        $ids = implode( ',', array_map( 'intval', $candidateIds ) );
        $sql = "SELECT DISTINCT order_id FROM {$wpdb->prefix}woocommerce_order_items
                WHERE order_item_type = 'shipping' AND order_id IN ( $ids )
                AND ( " . implode( ' OR ', $conditions ) . " )";
        return array_map( 'intval', $wpdb->get_col( $sql ) );
    }

    /**
     * Обрабатывает AJAX запрос данных
     */
    public function getOrderList()
    {
        // Параметры запроса
        $orderStatus = ( isset( $_POST['order_status'] ) ) ? trim( sanitize_text_field( $_POST['order_status'] ) ) : '';

        $shippingMethods = array();
        $shippingMehodIds = ( isset( $_POST['shipping_method'] ) ) ? (array) $_POST['shipping_method'] : array();
        $allShippingMethods = $this->getShippingMethods();
        foreach ($shippingMehodIds as $shippingId) {
            $shippingMethods[] = $allShippingMethods[ $shippingId ];
        }

        $paymentMethod = ( isset( $_POST['payment_method'] ) ) ? trim( sanitize_text_field( $_POST['payment_method'] ) ) : '';
        $dateFrom = ( isset( $_POST['dateFrom'] ) ) ? trim( sanitize_text_field( $_POST['dateFrom'] ) ) : '';
        $dateTo = ( isset( $_POST['dateTo'] ) ) ? trim( sanitize_text_field( $_POST['dateTo'] ) ) : '';

        // Параметры запроса
        // https://github.com/woocommerce/woocommerce/wiki/wc_get_orders-and-WC_Order_Query
        $limit = (int) apply_filters( 'inwccrm_orderlist_datatable_order_limit', 100 );
        $args = array(
            'limit'     => $limit,
            'orderby'   => 'date',
            'order'     => 'DESC',
            'return'    => 'objects',
            'paginate'  => true,
        );
        
        // Статус заказов
        if ( ! empty( $orderStatus ) )
        {
            $args['status'] = $orderStatus;
        }

        // Метод оплаты
        if ( ! empty( $paymentMethod ) )
        {
            $paymentMethods = $this->getPaymentMethods();
            $args['payment_method_title'] = $paymentMethods[ $paymentMethod ];
        }        

        // Даты запроса
        if ( $dateFrom && $dateTo )
        {
            $args['date_created'] = $dateFrom . '...' . $dateTo;
        }
        else
        {
            if ( empty( $dateFrom )  && ! empty( $dateTo ) )
            {
                $args['date_created'] = '<=' . $dateTo;
            }
            if ( ! empty( $dateFrom )  && empty( $dateTo ) )
            {
                $args['date_created'] = '>=' . $dateFrom;
            }
        } 
        
        // Фильтр параметров запроса
        $args = apply_filters( 'inwccrm_orderlist_query_args', $args, $_POST );

        // Отбор по способу доставки выполняем до основного запроса, чтобы limit
        // применялся к уже отфильтрованным заказам. Без фильтра статуса выборка
        // слишком велика (все заказы сайта), поэтому тогда фильтруем как раньше.
        $shippingFiltered = false;
        if ( ! empty( $shippingMethods ) && ! empty( $orderStatus ) )
        {
            $shippingMatchedIds = $this->getShippingMatchedOrderIds( $args, $shippingMethods );
            $args['id'] = $shippingMatchedIds ? $shippingMatchedIds : array( 0 );
            $shippingFiltered = true;
        }

        // Запрос заказов
        $result = array();

        $orderColumns = $this->getColumns();
        $query = wc_get_orders( $args );
        $orders = $query->orders;
        $total = (int) $query->total;
        foreach ($orders as $order)
        {
            if ( ! $shippingFiltered && ! empty( $shippingMethods ) )
            {
                // Фильтруем по методам доставки
                $filterResult = false;

                // Сначала проверяем фильтры методов
                $filterResult = apply_filters('inwccrm_orderlist_shipping_filter', $filterResult, $order, $shippingMethods );

                // Если фильтры вернули false, проверяем наличие НАЗВАНИЯ метода доставки 
                // в методе доставки товара
                // Пишем развернуто, чтобы логика была понятна!
                if ( ! $filterResult ) 
                {
                    foreach ($shippingMethods as $method)
                    {
                        if ( ! (false === strpos( strtolower( $order->get_shipping_method() ),  strtolower( $method ) ) ) )
                        {
                            $filterResult = true;
                            break;
                        }
                    }
                }

                // Для этого заказа выбранные методы заказа не подходят
                if ( ! $filterResult ) continue;
            }

            // Произвольная фильтрация списка заказов. Если true запись попадает на вывод
            if ( ! apply_filters( 'inwccrm_orderlist_custom_filter', true, $order, $_POST ) ) continue;

            $orderData = array();
            foreach ( $orderColumns as $column => $columnTitle )
            {
                $orderData[$column] = $this->getOrderColumn( $column, $order );
            }

            $result[] = $orderData;
        }
        
        // Передача результатов
        echo json_encode( array(
            'orders'    => $result,
            'shown'     => count( $result ),
            'total'     => $total,
            'limit'     => $limit,
            'truncated' => $total > $limit,
        ) );
        wp_die();
    }
}