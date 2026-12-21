<?php

function aveonline_shipping_method()
{
    //if (class_exists( 'WC_aveonline_Shipping_Method' ) )return;
    class WC_aveonline_Shipping_Method extends WC_Shipping_Method
    {
        public $classUser = '';
        public $classPassword = '';
        public $select_cuenta = '';
        public $select_agentes = '';
        public function admin_options()
        {
            AVSHME_ds_settings(function () {
                parent::admin_options();
            });
        }
        public function __construct($instance_id = 0)
        {
            //parent::__construct( $instance_id );
            $this->instance_id        = absint($instance_id);
            $this->id                   = 'wc_aveonline_shipping';
            $this->method_title         = __('Aveonline Shipping');
            $this->method_description   = __('Servicios especializados en logística');

            $this->title                = __('Aveonline Shipping');
            //$this->debug = false;

            $this->availability = 'all';
            $this->countries = array(
                'CO'  // Colombia
            );

            $this->supports = array(
                'settings',
                'shipping-zones',
                'instance-settings',
            );
            $this->request_config_api();
            // Load the settings API
            $this->init_settings();
            $this->init_form_fields();
            // Save settings in admin if you have any defined
            add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
        }
        public function process_admin_options()
        {
            parent::process_admin_options();

            $this->init_settings();

            $api = new AveonlineAPI($this->settings);

            $api->clearAuth();
            $api->clearAgentes();
            $api->clearTransportadora();
        }
        function request_config_api()
        {
            $this->classUser = "";
            $this->classPassword = "";
            $api = new AveonlineAPI($this->settings);
            if (isset($this->settings['user']) && isset($this->settings['password'])) {
                $r = $api->autenticarusuario();
                if ($r->status == 'ok') {
                    $cuentas =  $r->cuentas;
                    $option_cuenta = [];
                    for ($i = 0; $i < count($cuentas); $i++) {
                        $option_cuenta[$cuentas[$i]->usuarios[0]->id] =  $cuentas[$i]->servicio ??
                            isset($cuentas[$i]->usuarios[0]->razon) ? $cuentas[$i]->usuarios[0]->razon : '';
                    }

                    $this->select_cuenta  =   array(
                        'id'    => 'select_cuenta',
                        'type'  => 'select',
                        'title' => __('Seleccione Cuenta'),
                        'options'   => $option_cuenta,
                    );
                } else {
                    $this->select_cuenta  =   array(
                        'id'    => 'select_cuenta',
                        'type'  => 'text_info',
                        'title' => $r->message,
                        'class' => 'error'
                    );
                    $this->classUser = "error";
                    $this->classPassword = "error";
                }
                if (isset($this->settings['select_cuenta'])) {
                    $r = $api->agentes();

                    if ($r->status == 'ok') {
                        $agentes =  $r->agentes;
                        $option_agentes = [];
                        for ($i = 0; $i < count($agentes); $i++) {
                            $option_agentes[$agentes[$i]->id . "_" . $agentes[$i]->idciudad] =  $agentes[$i]->nombre . " " . $agentes[$i]->idciudad;
                        }
                        $this->select_agentes = array(
                            'id'    => 'select_agentes',
                            'type'  => 'select',
                            'title' => __('Seleccione Agentes'),
                            'options'   => $option_agentes,
                        );
                    } else {
                        $this->select_agentes = array(
                            'id'    => 'select_agentes',
                            'type'  => 'text_info',
                            'title' => $r->message,
                            'class' => 'error'
                        );
                    }
                } else {
                    $this->select_agentes = array(
                        'id'    => 'select_agentes',
                        'type'  => 'text_info',
                        'title' => "Cuenta Necesaria",
                        'class' => 'error'
                    );
                }
            } else {
                $this->select_cuenta  =   array(
                    'id'    => 'select_cuenta',
                    'type'  => 'text_info',
                    'title' => "Usuario o clave necesarios",
                );
                $this->select_agentes = array(
                    'id'    => 'select_agentes',
                    'type'  => 'text_info',
                    'title' => "Usuario o clave necesarios",
                );
            }
        }
        //Fields for the settings page
        function init_form_fields()
        {
            $this->request_config_api();

            $option_cuenta = array(
                ''  => "Seleccione Cuenta"
            );
            $option_agentes = array(
                ''  => "Seleccione Agente"
            );
            $this->form_fields = array(
                'style' => array(
                    'id'    => 'style',
                    'type'  => 'style',
                ),
                'tag_Configuraciones' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Configuraciones'),
                ),
                'enabled' => array(
                    'title' => __('Habilitar/Deshabilitar'),
                    'type' => 'checkbox',
                    'desc_tip' => __('Habilitar/Deshabilitar'),
                    'default' => 'yes',
                ),
                'tag_api' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('API KEY'),
                ),
                'user' => array(
                    'title' => __('Usuario'),
                    'type' => 'text',
                    'desc_tip' => __('Registered user in Aveonline'),
                    'default' => '',
                    "class"    => $this->classUser
                ),
                'password' => array(
                    'title' => __('Contraseña'),
                    'type' => 'password',
                    'desc_tip' => __('Password in API Aveonline'),
                    'default' => '',
                    "class"    => $this->classPassword
                ),
                'tag_Remitente' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Remitente'),
                ),
                'dsnitre' => array(
                    'title' => __('NIT Remitente'),
                    'type' => 'text',
                    'desc_tip' => __('NIT Remitente in Aveonline'),
                    'default' => '',
                ),
                'dsdirre' => array(
                    'title' => __('Direccion Remitente'),
                    'type' => 'text',
                    'desc_tip' => __('Direccion Remitente in Aveonline'),
                    'default' => '',
                ),
                'dstelre' => array(
                    'title' => __('Teléfono Remitente'),
                    'type' => 'tel',
                    'desc_tip' => __('Teléfono remitente in Aveonline'),
                    'default' => '',
                ),
                'dscelularre' => array(
                    'title' => __('Celular Remitente'),
                    'type' => 'tel',
                    'desc_tip' => __('Celular remitente in Aveonline'),
                    'default' => '',
                ),
                'dscorreopre' => array(
                    'title' => __('Correo Remitente'),
                    'type' => 'email',
                    'desc_tip' => __('Correo remitente in Aveonline'),
                    'default' => '',
                ),
                'tag_cuenta' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Cuenta'),
                ),
                'select_cuenta' => $this->select_cuenta,
                'tag_agentes' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Agentes'),
                ),
                'select_agentes' => $this->select_agentes,
                'multiagente' => array(
                    'title' => __('Activar selección agéntica múltiple'),
                    'label' => __('Permite generar guías desde distintas bodegas (agentes) dependiendo del producto comprado'),
                    'type' => 'checkbox',
                    'default' => 'no',
                    'description' => '<div class="avshme-multiagente-desc">' . AVSHME_multiagente_help_html() . '<p>El agente seleccionado arriba es el <strong>agente por defecto</strong>.</p></div>',
                ),
                'multiagente_btn' => array(
                    'title' => __('Agentes por producto'),
                    'type' => 'link_button',
                    'label' => __('Configurar multiagentes'),
                    'url' => admin_url('admin.php?page=' . AVSHME_MULTIAGENTE_PAGE),
                    'description' => __('Abre en otra pestaña la lista de productos para asignar a cada uno su Agente Personalizado.'),
                ),
                'tag_valorMinimo' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Valor Minimo'),
                ),
                'valorMinimo' => array(
                    'title' => __('Habilitar/Deshabilitar'),
                    'type' => 'checkbox',
                    'desc_tip' => __('Habilitar/Deshabilitar'),
                    'default' => 'no',
                ),
                'tag_envioGratis' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Envio Gratis'),
                ),
                'envioGratis' => array(
                    'title' => __('Habilitar/Deshabilitar'),
                    'type' => 'checkbox',
                    'desc_tip' => __('Habilitar/Deshabilitar'),
                    'default' => 'no',
                ),
                'minValueEnvioGratis' => array(
                    'title' => __('Minimo acumulado en el carrito para envio Gratis'),
                    'type' => 'number',
                    'default' => 0,
                    'custom_attributes' => array(
                        'step'  => 'any',
                        'min'   => '0'
                    )
                ),
                'tag_fijarFlete' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Fijar Flete'),
                ),
                'fijarFlete' => array(
                    'title' => __('Habilitar/Deshabilitar'),
                    'type' => 'checkbox',
                    'desc_tip' => __('Habilitar/Deshabilitar'),
                    'default' => 'no',
                ),
                'fleteFijo' => array(
                    'title' => __('Flete Fijo para envios'),
                    'type' => 'number',
                    'default' => 0,
                    'custom_attributes' => array(
                        'step'  => 'any',
                        'min'   => '0'
                    )
                ),
                'contraentregaEnvioAnticipado' => array(
                    'title' => __('Cobrar envío contraentrega anticipadamente', 'wc-aveonline-shipping'),
                    'type' => 'checkbox',
                    'label' => __('Exigir el pago del envío antes de generar la guía contraentrega', 'wc-aveonline-shipping'),
                    'description' => __('El cliente paga solo el envío en un pedido vinculado mediante otra pasarela. Los productos se pagan al recibir. La guía se genera cuando se confirma el pago del envío.', 'wc-aveonline-shipping'),
                    'default' => 'no',
                ),
                'contraentregaEnvioMetodos' => array(
                    'title' => __('Métodos de pago para el envío anticipado', 'wc-aveonline-shipping'),
                    'type' => 'envio_payment_methods',
                    'description' => __('Desmarca Todos para elegir los métodos permitidos. Solo se ofrecerán los que estén disponibles al pagar el envío.', 'wc-aveonline-shipping'),
                    'default' => array('all'),
                ),
                'tag_maxTime' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Configuracion de Cotizacion'),
                ),
                'maxTimeCotizar' => array(
                    'title' => __('Tiempo maximo de cotizacion'),
                    'type' => 'number',
                    'default' => AVSHME_TIME_MAX_COTIZAR,
                    'custom_attributes' => array(
                        'step'  => 'any',
                        'min'   => AVSHME_TIME_MIN_COTIZAR
                    )
                ),
                'cotizadorCarrito' => array(
                    'title' => __('Permitir cotizador en carrito'),
                    'type' => 'checkbox',
                    'desc_tip' => __('Permite cotizar en la página del carrito'),
                    'default' => 'no',
                ),
                'tag_configuracionesCheckout' => array(
                    'id'    => 'tag',
                    'type'  => 'tag',
                    'title' => __('Configuraciones de Checkout'),
                ),
                'guardarCiudadSeleccionada' => array(
                    'title' => __('Guardar ciudad seleccionada'),
                    'type' => 'checkbox',
                    'desc_tip' => __('Si está activo, los campos de ciudad de envío y facturación en el checkout se precargan con la última ciudad que el cliente seleccionó. Si está inactivo, los campos aparecen vacíos.'),
                    'default' => 'yes',
                ),
            );
        }
        public function generate_envio_payment_methods_html($key, $data)
        {
            $field = $this->get_field_key($key);
            $selected = (array) $this->get_option($key, array('all'));
            $options = array('all' => __('Todos', 'wc-aveonline-shipping'));
            foreach (WC()->payment_gateways()->payment_gateways() as $gateway) {
                if ($gateway->enabled === 'yes' && !in_array($gateway->id, array(AVSHME_PAYMENT_CONTRAENTREGA, 'cod'), true)) {
                    $options[$gateway->id] = $gateway->get_title() ?: $gateway->get_method_title();
                }
            }
            ob_start();
        ?>
            <tr id="avshme-envio-payment-methods-row" valign="top">
                <th scope="row" class="titledesc"><?php echo esc_html($data['title']); ?></th>
                <td class="forminp">
                    <fieldset>
                        <legend class="screen-reader-text"><?php echo esc_html($data['title']); ?></legend>
                        <?php foreach ($options as $id => $label) : ?>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr($field); ?>[]" value="<?php echo esc_attr($id); ?>" <?php checked(in_array($id, $selected, true)); ?>>
                                <?php echo esc_html($label); ?>
                            </label><br>
                        <?php endforeach; ?>
                        <?php echo $this->get_description_html($data); ?>
                    </fieldset>
                </td>
            </tr>
            <script>
                (function() {
                    var checkbox = document.getElementById('<?php echo esc_js($this->get_field_key('contraentregaEnvioAnticipado')); ?>');
                    var row = document.getElementById('avshme-envio-payment-methods-row');
                    if (!checkbox || !row) {
                        return;
                    }
                    var all = row.querySelector('input[value="all"]');
                    var toggle = function() {
                        row.style.display = checkbox.checked ? '' : 'none';
                        row.querySelectorAll('input[type="checkbox"]').forEach(function(input) {
                            if (input !== all) {
                                input.disabled = all.checked;
                            }
                        });
                    };
                    checkbox.addEventListener('change', toggle);
                    all.addEventListener('change', toggle);
                    toggle();
                })();
            </script>
        <?php
            return ob_get_clean();
        }
        public function validate_envio_payment_methods_field($key, $value)
        {
            $selected = is_array($value) ? array_values(array_unique(array_map('sanitize_text_field', array_filter($value, 'is_string')))) : array();
            if (in_array('all', $selected, true)) {
                return array('all');
            }
            $post_data = $this->get_post_data();
            if (!$selected && !empty($post_data[$this->get_field_key('contraentregaEnvioAnticipado')])) {
                throw new Exception(__('Selecciona al menos un método de pago para el envío anticipado o marca Todos.', 'wc-aveonline-shipping'));
            }
            return $selected;
        }
        public function isEnvioGratis($price = 0)
        {
            $minValueEnvioGratis = $this->settings['minValueEnvioGratis'];
            if ($minValueEnvioGratis == '' || $minValueEnvioGratis == null) {
                $minValueEnvioGratis = -1;
            }
            return $this->settings['envioGratis'] != 'no' && $minValueEnvioGratis <= floatval($price);
        }
        /**
         * Custon field tag
         */
        public function generate_text_info_html($key, $data)
        {
            $defaults = array(
                'class'             => '',
                'css'               => '',
                'custom_attributes' => array(),
                'desc_tip'          => false,
                'description'       => '',
                'title'             => '',
            );

            $data = wp_parse_args($data, $defaults);
            ob_start();
?>
            <tr class="<?= $data["class"] ?>">
                <td>
                    <?php echo wp_kses_post($data['title']); ?>
                </td>
                <td></td>
            </tr>
        <?php
            return ob_get_clean();
        }
        public function generate_link_button_html($key, $data)
        {
            $data = wp_parse_args($data, array(
                'title'       => '',
                'label'       => '',
                'url'         => '',
                'description' => '',
            ));
            ob_start();
        ?>
            <tr valign="top" id="avshme-multiagente-btn-row">
                <th scope="row" class="titledesc"><?php echo wp_kses_post($data['title']); ?></th>
                <td class="forminp">
                    <a class="button button-secondary" href="<?php echo esc_url($data['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($data['label']); ?></a>
                    <?php echo $this->get_description_html($data); ?>
                </td>
            </tr>
            <script>
                (function() {
                    var checkbox = document.getElementById('<?php echo esc_js($this->get_field_key('multiagente')); ?>');
                    var row = document.getElementById('avshme-multiagente-btn-row');
                    if (!checkbox || !row) {
                        return;
                    }
                    var toggle = function() {
                        var display = checkbox.checked ? '' : 'none';
                        row.style.display = display;
                        document.querySelectorAll('.avshme-multiagente-desc').forEach(function(desc) {
                            desc.style.display = display;
                        });
                    };
                    checkbox.addEventListener('change', toggle);
                    toggle();
                })();
            </script>
        <?php
            return ob_get_clean();
        }
        /**
         * Custon field tag
         */
        public function generate_tag_html($key, $data)
        {
            $defaults = array(
                'class'             => 'button-secondary',
                'css'               => '',
                'custom_attributes' => array(),
                'desc_tip'          => false,
                'description'       => '',
                'title'             => '',
            );

            $data = wp_parse_args($data, $defaults);
            ob_start();
        ?>
            <tr class="tag_amazing">
                <td>
                    <?php echo wp_kses_post($data['title']); ?>
                </td>
                <td></td>
            </tr>
            <?php
            return ob_get_clean();
        }
        /**
         * Custon field style
         */
        public function generate_style_html($key, $data)
        {
            if ($_POST["refres"] == "1") {
            ?>
                <script>
                    const refres = () => {
                        document.querySelector('[value="Save changes"]').click()
                    }
                    window.addEventListener("load", refres)
                </script>
                <style>
                    .form-table {
                        display: none;
                    }
                </style>
            <?php
                return;
            } else {
            ?>
                <input type="hidden" name="refres" value="1">
            <?php
            }
            ?>
            <style>
                .tag_amazing {
                    background-color: #23282d;
                    color: #fff;
                    width: 100%;
                    box-shadow: -50px 0 #23282d, 50px 0 #23282d;
                }

                .tag_amazing.tag_amazing * {
                    font-size: 30px;
                    font-weight: 700;
                    color: #fff;
                    padding: 5px 0;
                }

                input.error,
                tr.error {
                    background: #e93030;
                    color: white;
                    border: #e93030;
                    font-weight: 600;
                }
            </style>
        <?php
        }
        public function generate_table_package_html($key, $data)
        {
            $field    = $this->plugin_id . $this->id . '_' . $key;
            $defaults = array(
                'class'             => 'button-secondary',
                'css'               => '',
                'custom_attributes' => array(),
                'desc_tip'          => false,
                'description'       => '',
                'title'             => '',
            );

            $data = wp_parse_args($data, $defaults);
            ob_start();
        ?>
            <tr valign="top">
                <th scope="row" class="titledesc">
                    <label for="<?php echo esc_attr($field); ?>">
                        <?php echo wp_kses_post($data['title']); ?>
                    </label>
                    <?php echo $this->get_tooltip_html($data); ?>
                </th>
                <td class="forminp">
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span>
                                <?php echo wp_kses_post($data['title']); ?>
                            </span>
                        </legend>
                        <button
                            class="<?php echo esc_attr($data['class']); ?>"
                            type="button" name="<?php echo esc_attr($field); ?>"
                            id="table_package_btn"
                            style="<?php echo esc_attr($data['css']); ?>"
                            <?php echo $this->get_custom_attribute_html($data); ?>>
                            <?php echo __('Add package'); ?>
                        </button>
                        <?php echo $this->get_description_html($data); ?>
                    </fieldset>
                    <input
                        type="hidden"
                        name="woocommerce_wc_aveonline_shipping_table_package"
                        id="woocommerce_wc_aveonline_shipping_table_package"
                        value='<?= (isset($this->settings['table_package'])) ? $this->settings['table_package'] : "[]"; ?>' />
                </td>
            </tr>
            <tr id="table_package">
            </tr>
            <script>
                input = document.getElementById('woocommerce_wc_aveonline_shipping_table_package')
                btn = document.getElementById('table_package_btn')
                table = document.getElementById('table_package')
                n = 0
                var data

                function add_tr(data = null) {
                    cR = `
                        type="number"
                        min="1"
                        style="width: 30%;"
                        required
                    `
                    e = document.createElement("tr");
                    e.id = `package_${n}`
                    e.style = `
                        width: 100%;
                        min-width: 700px;
                        display: block;
                    `
                    e.innerHTML = `
                        <td>
                            <input 
                            id="Length_${n}"    
                            name="Length"
                            placeholder="Length"
                            ${cR}
                            ${(data!=null)?'value="'+data.length+'"':""}
                            />

                            <input 
                            id="Width_${n}"    
                            name="Width"
                            placeholder="Width"
                            ${cR}
                            ${(data!=null)?'value="'+data.width+'"':""}
                            />

                            <input 
                            id="Height_${n}"    
                            name="Height"
                            placeholder="Height"
                            ${cR}
                            ${(data!=null)?'value="'+data.height+'"':""}
                            />
                            cm
                        </td>
                        <td>
                            <button
                                id="delete_${n}"
                                id_delete="package_${n}"
                            >
                                Delete
                            </button>
                        </td>
                    `
                    table.appendChild(e)
                    d = document.getElementById(`delete_${n}`)
                    d.onclick = function(event) {
                        event.preventDefault()
                        id = this.getAttribute('id_delete')
                        ele = document.getElementById(id)
                        ele.outerHTML = ""
                        sabe_table_package()
                    }
                    l = document.getElementById(`Length_${n}`)
                    w = document.getElementById(`Width_${n}`)
                    h = document.getElementById(`Height_${n}`)
                    change_input(l)
                    change_input(w)
                    change_input(h)
                    n++
                }

                function load_data() {
                    if (input.value == "") {
                        input.value = "{}"
                    }
                    data = JSON.parse(input.value)
                    for (let i = 0; i < data.length; i++) {
                        add_tr(data[i])
                    }
                }
                load_data()

                function sabe_table_package() {
                    data = []
                    l = document.documentElement.querySelectorAll('[id*="Length_"]')
                    w = document.documentElement.querySelectorAll('[id*="Width_"]')
                    h = document.documentElement.querySelectorAll('[id*="Height_"]')
                    for (let i = 0; i < l.length; i++) {
                        data[i] = {
                            length: l[i].value,
                            width: w[i].value,
                            height: h[i].value,
                        }
                    }
                    input.value = JSON.stringify(data)
                }

                function change_input(e) {
                    e.onchange = function() {
                        sabe_table_package()
                    }
                }
                btn.onclick = function() {
                    add_tr()
                }
            </script>
<?php
            return ob_get_clean();
        }
        public function add_rate_request($r, $request, $envioGratis = false, $contraentregaPayment = 1)
        {
            //verifit request
            if ($r->status == "ok") {
                //for cotizaciones
                foreach ($r->cotizaciones as $key => $value) {
                    //verifict error
                    if ($value->numbererror == "-0-") {
                        // if (($value->contraentrega == "true" && $contraentregaPayment == 0) ||
                        //     ($value->contraentrega != "true" && $contraentregaPayment == 1)
                        // ) {
                        //     continue;
                        // }
                        AVSHME_addLogAveonline(array(
                            "type" => "add_rate_request",
                            "destino" => $value,
                        ));
                        //load title and id
                        $titleContraentrega = "";
                        $idContraentrega = "wc_contraentrega_";
                        if ($value->contraentrega == "true") {
                            $titleContraentrega = "Contraentrega ";
                            $idContraentrega .= "on";
                        } else {
                            $idContraentrega .= "off";

                            $request['contraentrega'] = 0;
                            $request['valorrecaudo'] = 0;
                        }

                        $request['idtransportador'] = $value->codTransportadora;
                        $request['envioGratis'] = $envioGratis ? 1 : 0;

                        $t = $this->settings['fijarFlete'] == 'yes' ? floatval($this->settings['fleteFijo']) : $value->total;
                        $request['valorEnvioCliente'] = $envioGratis ? 0 : $t;
                        $request['fleteFijo'] = ($this->settings['fijarFlete'] == 'yes' && !$envioGratis) ? 1 : 0;
                        $meta_data = array(
                            "request"      => base64_encode(json_encode($request)),
                        );
                        $trama = AVSHME_trama_cotizacion_rate($r, $value->codTransportadora);
                        if ($trama) {
                            $meta_data[AVSHME_TRAMA_COTIZACION] = AVSHME_trama_codificar($trama['send'], $trama['response'], array(
                                'fecha'     => $trama['fecha'],
                                'http_code' => $trama['http_code'],
                                'error'     => $trama['error'],
                            ));
                        }
                        $shipping_rate = array(
                            'id'      => $value->codTransportadora . $idContraentrega,
                            'label'   => $titleContraentrega . $value->nombreTransportadora,
                            'cost'    => $envioGratis ? 0 : $t,
                            //add meta dat
                            'meta_data' => $meta_data,
                        );
                        AVSHME_addLogAveonline(array(
                            "type" => "shipping_rate",
                            "destino" => $shipping_rate,
                        ));
                        $this->add_rate($shipping_rate);
                    }
                }
            }
        }
        public function calculate_shipping($package = array())
        {
            try {
                $cotizadorCarrito = isset($this->settings['cotizadorCarrito']) && $this->settings['cotizadorCarrito'] === 'yes';
                $isCart = is_cart() || !empty($_POST['calc_shipping']);
                $skipByContext = !is_checkout() && !($isCart && $cotizadorCarrito) && !defined('REST_REQUEST');
                AVSHME_log_chosen_shipping($skipByContext ? 'SKIP_CONTEXT' : 'CALCULATE', $package);
                if ($skipByContext) {
                    return;
                }
                if (
                    isset($package['destination']['address']) &&
                    $package['destination']['address'] === AVSHME_KEY
                ) {
                    AVSHME_addLogAveonline([
                        "type" => "SKIP_CALCULATION_BY_KEY_" . AVSHME_KEY,
                        "address" => $package['destination']['address'],
                    ]);
                    return;
                }
                AVSHME_addLogAveonline(array(
                    "type" => "SHIPPING_PACKAGE",
                    "package" => $package,
                ));
                wp_enqueue_script('jquery');
                //load api
                $api = new AveonlineAPI($this->settings);
                //performat destination
                $destino = AVSHME_reajuste_code_aveonline(strtoupper($package["destination"]["city"] . " (" . $package["destination"]["state"] . ")"));

                if (AVSHME_get_code_aveonline($destino) == null) {
                    AVSHME_addLogAveonline(array(
                        "type" => "ERROR_DESTINO",
                        "destino" => $destino,
                    ));
                    return;
                };
                $payment_method = null;
                // 1. Hidden field ave_id_payment_method (classic checkout)
                if (isset($_POST['ave_id_payment_method'])) {
                    $payment_method = wc_clean($_POST['ave_id_payment_method']);
                }
                // 2. REST request body
                elseif (defined('REST_REQUEST') && REST_REQUEST) {
                    $raw = @file_get_contents('php://input');
                    if ($raw) {
                        $decoded = json_decode($raw, true);
                        if (is_array($decoded)) {
                            if (!empty($decoded['ave_id_payment_method'])) {
                                $payment_method = wc_clean($decoded['ave_id_payment_method']);
                            } elseif (!empty($decoded['payment_method'])) {
                                $payment_method = wc_clean($decoded['payment_method']);
                            }
                        }
                    }
                    if (!$payment_method && WC()->session) {
                        $payment_method = WC()->session->get('chosen_payment_method');
                    }
                }
                // 3. POST payment_method fallback
                elseif (isset($_POST['payment_method'])) {
                    $payment_method = wc_clean($_POST['payment_method']);
                }
                // 4. Session fallback
                elseif (WC()->session) {
                    $payment_method = WC()->session->get('chosen_payment_method');
                }
                $contraentregaPayment = $payment_method === AVSHME_PAYMENT_CONTRAENTREGA ? 1 : 0;

                AVSHME_addLogAveonline(array(
                    "type" => "payment_method",
                    "payment_method" => $payment_method,
                    "is_contraentrega" => $contraentregaPayment,
                ));
                $productos = [];
                $product_ids = [];
                $id_products_ignore = AVSHME_get_group_exclude_ids(wp_list_pluck($package["contents"], 'product_id'));
                //recorre products
                foreach ($package["contents"] as $clave => $valor) {
                    $product_ids[] = $valor["product_id"];
                    if ($valor['variation_id'] != 0) {
                        $valor["product_id"] = $valor['variation_id'];
                    }
                    if (AVSHME_cart_item_is_combo_child($valor) || in_array((int) $valor["product_id"], $id_products_ignore, true)) {
                        continue;
                    }
                    $_product           = wc_get_product($valor["product_id"]);
                    $_valor_declarado     = get_post_meta($valor["product_id"], '_custom_valor_declarado', true);
                    $_valor_declarado     =  floatval($_valor_declarado);
                    $_valor_declarado_old     =  ($_valor_declarado);
                    if (0 == ($_valor_declarado)) {
                        // wc_add_notice(__('El valor declarado se asignó automáticamente usando el precio del producto.'), 'notice');
                        $_valor_declarado = $_product->get_sale_price() ? $_product->get_sale_price() : $_product->get_regular_price();
                    }
                    if ($_valor_declarado < 10000) {
                        $_valor_declarado = 10000;
                        // wc_add_notice(__('El valor declarado no puede ser menor a 10.000. Se ha ajustado automáticamente.'), 'notice');
                    }
                    // if($_valor_declarado_old != $_valor_declarado){
                    //     update_post_meta($valor["product_id"], '_custom_valor_declarado', esc_attr($_valor_declarado));
                    // }

                    $discount = $valor['line_subtotal'] == 0 ? 1 : $valor['line_total'] / $valor['line_subtotal'];

                    $productos[] = array(
                        "name"              => $_product->get_name(),
                        "alto"              => floatval($_product->get_height()),
                        "largo"             => floatval($_product->get_length()),
                        "ancho"             => floatval($_product->get_width()),
                        "peso"              => floatval($_product->get_weight()),
                        "unidades"          => floatval($valor["quantity"]),
                        "valorDeclarado"    => floatval($_valor_declarado) * $discount,
                    );
                }
                $envioGratis = $this->isEnvioGratis($package['contents_cost']);

                //generate request
                $request = array(
                    "token"                 => $api->get_token(),
                    "destinos"              => $destino,
                    "contraentrega"         => 1,
                    "contraentregaPayment"  => $contraentregaPayment,
                    "valorrecaudo"          => $package['contents_cost'],
                    "idasumecosto"          => 1,
                    "productos"             => $productos,
                    "envioGratis"           => $envioGratis,
                    "agente"                => AVSHME_multiagente_resolve($product_ids, $this->settings),
                );
                AVSHME_addLogAveonline(array(
                    "type" => "resquest pre cotizar",
                    "request" => $request,
                ));
                //requeste api
                $r = $api->cotisar($request);
                //add rates
                $this->add_rate_request($r, $request, $envioGratis, $contraentregaPayment);
            } catch (\Throwable $th) {
                AVSHME_addLogAveonline(array(
                    "type" => "error_cotizar",
                    "message" => $th->getMessage(),
                    "th" => $th,
                ));
                wc_add_notice(__($th->getMessage(), 'woocommerce'), 'error');
            }
        }
    }

    //add your shipping method to WooCommers list of Shipping methods
}
add_action('woocommerce_shipping_init', 'aveonline_shipping_method');

function AVSHME_add_aveonline_shipping_method($methods)
{
    $methods['wc_aveonline_shipping'] = 'WC_aveonline_Shipping_Method';
    return $methods;
}
add_filter('woocommerce_shipping_methods', 'AVSHME_add_aveonline_shipping_method');

function AVSHME_fix_cart_url($url)
{
    global $post;
    if (is_admin() || !did_action('wp')) {
        return $url;
    }
    $cart_id = wc_get_page_id('cart');
    if ($cart_id > 0 && $post && intval($post->ID) !== $cart_id && is_page($cart_id)) {
        return get_permalink($cart_id);
    }
    return $url;
}
add_filter('woocommerce_get_cart_url', 'AVSHME_fix_cart_url');

function AVSHME_log_chosen_shipping($stage, $package = array())
{
    $chosen = WC()->session ? WC()->session->get('chosen_shipping_methods', array()) : array();
    AVSHME_addLogAveonline(array(
        "type"      => "DIAG_CHOSEN_SHIPPING",
        "stage"     => $stage,
        "time"      => current_time('mysql'),
        "chosen"    => $chosen,
        "is_cart"   => is_cart() ? 1 : 0,
        "is_checkout" => is_checkout() ? 1 : 0,
        "rest"      => defined('REST_REQUEST') ? 1 : 0,
        "ajax"      => wp_doing_ajax() ? 1 : 0,
        "wc_ajax"   => isset($_GET['wc-ajax']) ? sanitize_text_field(wp_unslash($_GET['wc-ajax'])) : null,
        "uri"       => isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : null,
        "posted"    => isset($_POST['shipping_method']) ? wc_clean(wp_unslash($_POST['shipping_method'])) : null,
        "context"   => isset($package['avshme_context']) ? $package['avshme_context'] : null,
    ));
}

function AVSHME_log_default_chosen_method($method, $rates, $chosen_method)
{
    AVSHME_log_chosen_shipping('WC_CHOSEN_METHOD_FILTER');
    AVSHME_addLogAveonline(array(
        "type"          => "DIAG_CHOSEN_SHIPPING",
        "stage"         => "WC_DEFAULT_RESULT",
        "previous"      => $chosen_method,
        "result"        => $method,
        "previous_exists" => ($chosen_method && is_array($rates) && isset($rates[$chosen_method])) ? 1 : 0,
        "rates_count"   => is_array($rates) ? count($rates) : 0,
    ));
    if (!empty($_POST['shipping_method'])) {
        $posted = (array) wc_clean(wp_unslash($_POST['shipping_method']));
        $posted_method = reset($posted);
        if (is_string($posted_method) && is_array($rates) && isset($rates[$posted_method])) {
            return $posted_method;
        }
    }
    if (!empty($chosen_method) && (empty($rates) || isset($rates[$chosen_method]))) {
        return $chosen_method;
    }
    return $method;
}
add_filter('woocommerce_shipping_chosen_method', 'AVSHME_log_default_chosen_method', 99, 3);

function AVSHME_log_final_chosen_shipping()
{
    if (!function_exists('WC') || !WC()->session) {
        return;
    }
    $wc_ajax = isset($_GET['wc-ajax']) ? sanitize_text_field(wp_unslash($_GET['wc-ajax'])) : '';
    if (!in_array($wc_ajax, array('update_shipping_method', 'update_order_review'), true) && empty($_POST['calc_shipping'])) {
        return;
    }
    AVSHME_addLogAveonline(array(
        "type"     => "DIAG_CHOSEN_SHIPPING",
        "stage"    => "FINAL_ON_SHUTDOWN",
        "time"     => current_time('mysql'),
        "wc_ajax"  => $wc_ajax,
        "calc"     => !empty($_POST['calc_shipping']) ? 1 : 0,
        "posted"   => isset($_POST['shipping_method']) ? wc_clean(wp_unslash($_POST['shipping_method'])) : null,
        "final"    => WC()->session->get('chosen_shipping_methods', array()),
    ));
}
add_action('shutdown', 'AVSHME_log_final_chosen_shipping');

function AVSHME_sync_billing_with_cart_calculator()
{
    if (!function_exists('WC') || !WC()->customer) {
        return;
    }
    $customer = WC()->customer;
    $city = $customer->get_shipping_city();
    $state = $customer->get_shipping_state();
    if (empty($city) || empty($state)) {
        return;
    }
    $customer->set_billing_location(
        $customer->get_shipping_country(),
        $state,
        $customer->get_shipping_postcode(),
        $city
    );
    $customer->save();
}
add_action('woocommerce_calculated_shipping', 'AVSHME_sync_billing_with_cart_calculator');

function AVSHME_shipping_package_context($packages)
{
    $context = array(
        'checkout' => is_checkout() ? 1 : 0,
        'cart'     => (is_cart() || !empty($_POST['calc_shipping'])) ? 1 : 0,
        'rest'     => defined('REST_REQUEST') ? 1 : 0,
    );
    $clear = !empty($_POST['calc_shipping']) && WC()->session && !did_action('avshme_cart_rates_cleared');
    foreach ($packages as $key => $package) {
        $packages[$key]['avshme_context'] = implode('', $context);
        if ($clear) {
            WC()->session->set('shipping_for_package_' . $key, null);
        }
    }
    if ($clear) {
        do_action('avshme_cart_rates_cleared');
    }
    return $packages;
}
add_filter('woocommerce_cart_shipping_packages', 'AVSHME_shipping_package_context');

function AVSHME_log_cart_calculator($packages)
{
    if (empty($_POST['calc_shipping'])) {
        return $packages;
    }
    $settings = get_option('woocommerce_wc_aveonline_shipping_settings', array());
    foreach ($packages as $key => $package) {
        $zone = WC_Shipping_Zones::get_zone_matching_package($package);
        $methods = array();
        foreach ($zone->get_shipping_methods(true) as $method) {
            $methods[] = $method->id;
        }
        $cached = WC()->session ? WC()->session->get('shipping_for_package_' . $key) : null;
        AVSHME_addLogAveonline(array(
            "type"              => "CART_CALCULATOR",
            "destination"       => $package['destination'],
            "is_cart"           => is_cart(),
            "is_checkout"       => is_checkout(),
            "cotizadorCarrito"  => isset($settings['cotizadorCarrito']) ? $settings['cotizadorCarrito'] : null,
            "zone"              => $zone->get_zone_name(),
            "zone_methods"      => $methods,
            "cached_rates"      => $cached ? count($cached['rates']) : null,
            "debug_mode"        => get_option('woocommerce_shipping_debug_mode'),
        ));
    }
    return $packages;
}
add_filter('woocommerce_cart_shipping_packages', 'AVSHME_log_cart_calculator', 99);
