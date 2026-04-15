<?php
/**
 * Plugin Name: KTI Logistics Shipping
 * Description: KTI Logistics – Lagos areas as selectable shipping options + interstate flat rates.
 * Version:     3.0.0
 * Author:      KTI Logistics
 */

defined( 'ABSPATH' ) || exit;

// =========================================================
// RATE DATA
// =========================================================

function kti_interstate_rates(): array {
    return [
        'OG' => [ 'label' => 'Ogun',        'cost' => 7500  ],
        'OY' => [ 'label' => 'Oyo',         'cost' => 7500  ],
        'EK' => [ 'label' => 'Ekiti',       'cost' => 7500  ],
        'OS' => [ 'label' => 'Osun',        'cost' => 7500  ],
        'ON' => [ 'label' => 'Ondo',        'cost' => 7500  ],
        'AB' => [ 'label' => 'Abia',        'cost' => 10000 ],
        'AN' => [ 'label' => 'Anambra',     'cost' => 10000 ],
        'EB' => [ 'label' => 'Ebonyi',      'cost' => 10000 ],
        'EN' => [ 'label' => 'Enugu',       'cost' => 10000 ],
        'IM' => [ 'label' => 'Imo',         'cost' => 10000 ],
        'AK' => [ 'label' => 'Akwa Ibom',   'cost' => 10000 ],
        'CR' => [ 'label' => 'Cross River', 'cost' => 10000 ],
        'BY' => [ 'label' => 'Bayelsa',     'cost' => 10000 ],
        'DE' => [ 'label' => 'Delta',       'cost' => 10000 ],
        'ED' => [ 'label' => 'Edo',         'cost' => 10000 ],
        'RI' => [ 'label' => 'Rivers',      'cost' => 10000 ],
        'KW' => [ 'label' => 'Kwara',       'cost' => 10000 ],
        'FC' => [ 'label' => 'Abuja/FCT',   'cost' => 10000 ],
        'BE' => [ 'label' => 'Benue',       'cost' => 10500 ],
        'KO' => [ 'label' => 'Kogi',        'cost' => 12500 ],
        'NA' => [ 'label' => 'Nasarawa',    'cost' => 12500 ],
        'NI' => [ 'label' => 'Niger',       'cost' => 12500 ],
        'PL' => [ 'label' => 'Plateau',     'cost' => 12500 ],
        'KN' => [ 'label' => 'Kano',        'cost' => 10000 ],
        'JI' => [ 'label' => 'Jigawa',      'cost' => 12500 ],
        'KD' => [ 'label' => 'Kaduna',      'cost' => 12500 ],
        'KT' => [ 'label' => 'Katsina',     'cost' => 12500 ],
        'KB' => [ 'label' => 'Kebbi',       'cost' => 12500 ],
        'SO' => [ 'label' => 'Sokoto',      'cost' => 12500 ],
        'ZA' => [ 'label' => 'Zamfara',     'cost' => 12500 ],
        'GO' => [ 'label' => 'Gombe',       'cost' => 12500 ],
    ];
}

/**
 * Lagos areas shown as individual selectable shipping options.
 * Customer picks the one that matches their area.
 * Format: [ 'label' => '...', 'cost' => 0000 ]
 */
function kti_lagos_rates(): array {
    return [
        // ── ISLAND ──────────────────────────────────────────────
        [
            'label' => '🏝 Island – Lekki Phase 1 & 2, Ikate, Agungi, Chevron, Ikota, VGC',
            'cost'  => 3000,
        ],
        [
            'label' => '🏝 Island – Ikoyi, Victoria Island (VI), Oniru, Ajah & Environs',
            'cost'  => 4000,
        ],
        [
            'label' => '🏝 Island – Sangotedo, Abijo, Awoyaya',
            'cost'  => 4500,
        ],
        [
            'label' => '🏝 Island – Ibeju-Lekki, Eleko, Lakowe',
            'cost'  => 5500,
        ],
        // ── MAINLAND ────────────────────────────────────────────
        [
            'label' => '🏙 Mainland – Surulere, Yaba, Ebute Metta, Gbagada, Oshodi, Ikeja, Maryland, Illupeju, Ogudu, Anthony, Ojuelegba, Mushin, Bariga, Shomolu, Ogba, Ojota, Fadeyi, Magodo',
            'cost'  => 4500,
        ],
        [
            'label' => '🏙 Mainland – Festac, Satellite Town, Amuwon Odofin, Egbeda, Ikotun, Ipaja, Iyana-Ipaja, Agbulegba, Ayobo, Akowonjo, Ijegun',
            'cost'  => 5500,
        ],
        [
            'label' => '🏙 Mainland – Ikorodu, Ojo',
            'cost'  => 6000,
        ],
        [
            'label' => '🏙 Mainland – Sango-Ota, Agbara, Badagry, Ibafo, Mowe, Magboro',
            'cost'  => 8000,
        ],
    ];
}

// =========================================================
// REGISTER SHIPPING METHOD
// =========================================================

add_action( 'woocommerce_shipping_init', 'kti_init_method' );
function kti_init_method(): void {
    if ( class_exists( 'KTI_Shipping_Method' ) ) return;

    class KTI_Shipping_Method extends WC_Shipping_Method {

        public function __construct( int $instance_id = 0 ) {
            $this->id                 = 'kti_shipping';
            $this->instance_id        = $instance_id;
            $this->method_title       = 'KTI Logistics';
            $this->method_description = 'Lagos area options + interstate flat rates. No plugins needed.';
            $this->supports           = [ 'shipping-zones', 'instance-settings' ];
            $this->title              = 'KTI Logistics';
            $this->enabled            = 'yes';
            $this->init();
        }

        public function init(): void {
            $this->init_form_fields();
            $this->init_settings();
            add_action(
                'woocommerce_update_options_shipping_' . $this->id,
                [ $this, 'process_admin_options' ]
            );
        }

        public function calculate_shipping( $package = [] ): void {
            $state = $package['destination']['state'] ?? '';

            if ( $state === 'LA' ) {
                // Show every Lagos area as its own selectable rate
                foreach ( kti_lagos_rates() as $index => $area ) {
                    $this->add_rate([
                        'id'    => $this->id . '_lagos_' . $index,
                        'label' => $area['label'] . ' — 24hrs/Next Day',
                        'cost'  => $area['cost'],
                    ]);
                }
                return;
            }

            // Interstate – one flat rate for the selected state
            $rates = kti_interstate_rates();
            if ( isset( $rates[ $state ] ) ) {
                $this->add_rate([
                    'id'    => $this->id . '_' . strtolower( $state ),
                    'label' => 'KTI Delivery to ' . $rates[ $state ]['label'] . ' — 3–5 Working Days',
                    'cost'  => $rates[ $state ]['cost'],
                ]);
            }
        }
    }
}

add_filter( 'woocommerce_shipping_methods', function ( array $methods ): array {
    $methods['kti_shipping'] = 'KTI_Shipping_Method';
    return $methods;
} );

// =========================================================
// ADMIN ORDER + EMAIL – show selected Lagos area
// =========================================================

add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ): void {
    $method = $order->get_shipping_method();
    if ( $method && str_contains( $method, 'Island' ) || str_contains( (string) $method, 'Mainland' ) ) {
        echo '<p><strong>Lagos Delivery Area:</strong> ' . esc_html( $method ) . '</p>';
    }
} );
