<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselPosition;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (Admin, Logistics Operator, Customers)
        $admin = User::create([
            'name' => 'Cantika Putri',
            'email' => 'admin@saskehcargo.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'company_name' => 'SASKEH CARGO International',
            'phone' => '+62 812 3456 7890',
        ]);

        $operator = User::create([
            'name' => 'Alexander Hayes',
            'email' => 'operator@saskehcargo.com',
            'password' => Hash::make('password'),
            'role' => 'operator',
            'company_name' => 'SASKEH CARGO Operations',
            'phone' => '+62 811 2233 4455',
        ]);

        $customer1 = User::create([
            'name' => 'Elena Rostova',
            'email' => 'customer@saskehcargo.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'company_name' => 'NovaTech Industries Europe',
            'phone' => '+31 20 890 1234',
        ]);

        $customer2 = User::create([
            'name' => 'David Chen',
            'email' => 'd.chen@pacific-trade.sg',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'company_name' => 'Pacific Meridian Trade Ltd.',
            'phone' => '+65 6789 0123',
        ]);

        // 2. Configurable System Settings
        AppSetting::create([
            'key' => 'delay_threshold_hours',
            'title' => 'Delay Threshold (Hours)',
            'value' => (string) config('saskeh.delay.threshold_hours', 0),
            'is_completed' => true,
            'sort_order' => 1,
        ]);
        AppSetting::create([
            'key' => 'delay_low_max_hours',
            'title' => 'LOW Severity Max Hours',
            'value' => (string) config('saskeh.delay.low_max_hours', 6),
            'is_completed' => true,
            'sort_order' => 2,
        ]);
        AppSetting::create([
            'key' => 'delay_medium_max_hours',
            'title' => 'MEDIUM Severity Max Hours',
            'value' => (string) config('saskeh.delay.medium_max_hours', 24),
            'is_completed' => true,
            'sort_order' => 3,
        ]);

        // 3. Carriers
        $carriers = [
            'maersk' => Carrier::create([
                'name' => 'Maersk Line',
                'code' => 'MAEU',
                'type' => 'Ocean',
                'contact_email' => 'support@maersk.com',
                'contact_phone' => '+45 33 63 33 63',
                'website' => 'https://www.maersk.com',
                'tracking_url_template' => 'https://www.maersk.com/tracking/{number}',
                'status' => 'Active',
            ]),
            'dhl' => Carrier::create([
                'name' => 'DHL Global Forwarding',
                'code' => 'DHLGF',
                'type' => 'Air',
                'contact_email' => 'freight@dhl.com',
                'contact_phone' => '+49 228 18 20',
                'website' => 'https://www.dhl.com',
                'tracking_url_template' => 'https://www.dhl.com/en/express/tracking.html?AWB={number}',
                'status' => 'Active',
            ]),
            'msc' => Carrier::create([
                'name' => 'Mediterranean Shipping Co (MSC)',
                'code' => 'MSCU',
                'type' => 'Ocean',
                'contact_email' => 'info@msc.com',
                'contact_phone' => '+41 22 703 8888',
                'website' => 'https://www.msc.com',
                'tracking_url_template' => 'https://www.msc.com/track-a-shipment?number={number}',
                'status' => 'Active',
            ]),
            'fedex' => Carrier::create([
                'name' => 'FedEx Trade Networks',
                'code' => 'FDXTN',
                'type' => 'Air',
                'contact_email' => 'support@fedex.com',
                'contact_phone' => '+1 800 463 3339',
                'website' => 'https://www.fedex.com',
                'tracking_url_template' => 'https://www.fedex.com/fedextrack/?trknbr={number}',
                'status' => 'Active',
            ]),
            'schenker' => Carrier::create([
                'name' => 'DB Schenker Logistics',
                'code' => 'DBSK',
                'type' => 'Road',
                'contact_email' => 'service@dbschenker.com',
                'contact_phone' => '+49 201 8781 0',
                'website' => 'https://www.dbschenker.com',
                'tracking_url_template' => 'https://eschenker.dbschenker.com/ng_eschenker-tracking/{number}',
                'status' => 'Active',
            ]),
            'poslog' => Carrier::create([
                'name' => 'PT Pos Logistik Indonesia',
                'code' => 'POSLOG',
                'type' => 'Road',
                'contact_email' => 'cs@poslogistics.co.id',
                'contact_phone' => '+62 21 345 6789',
                'website' => 'https://poslogistics.co.id',
                'tracking_url_template' => 'https://poslogistics.co.id/tracking/{number}',
                'status' => 'Active',
            ]),
        ];

        // 4. Locations (Domestic & Global Hubs)
        $locs = [
            'jkt' => Location::create([
                'name' => 'Tanjung Priok International Port',
                'code' => 'IDJKT',
                'type' => 'Port',
                'country' => 'Indonesia',
                'city' => 'Jakarta',
                'address' => 'Jl. Raya Pelabuhan No.9, Tanjung Priok, Jakarta Utara',
                'latitude' => -6.1038900,
                'longitude' => 106.8833300,
            ]),
            'sub' => Location::create([
                'name' => 'Surabaya Tanjung Perak Hub',
                'code' => 'IDSUB',
                'type' => 'Distribution Center',
                'country' => 'Indonesia',
                'city' => 'Surabaya',
                'address' => 'Kawasan Pelabuhan Tanjung Perak, Surabaya',
                'latitude' => -7.2041000,
                'longitude' => 112.7289000,
            ]),
            'bdg' => Location::create([
                'name' => 'Bandung Gedebage Dry Port',
                'code' => 'IDBDO',
                'type' => 'Warehouse',
                'country' => 'Indonesia',
                'city' => 'Bandung',
                'address' => 'Terminal Petikemas Gedebage, Bandung',
                'latitude' => -6.9536000,
                'longitude' => 107.6974000,
            ]),
            'sin' => Location::create([
                'name' => 'Port of Singapore (PSA Terminal)',
                'code' => 'SGSIN',
                'type' => 'Port',
                'country' => 'Singapore',
                'city' => 'Singapore',
                'address' => '7B Keppel Rd, Tanjong Pagar Terminal',
                'latitude' => 1.2644000,
                'longitude' => 103.8402000,
            ]),
            'kl' => Location::create([
                'name' => 'Port Klang Logistics Hub',
                'code' => 'MYKUL',
                'type' => 'Distribution Center',
                'country' => 'Malaysia',
                'city' => 'Kuala Lumpur',
                'address' => 'Bukit Raja Logistics Center, Klang',
                'latitude' => 3.1390000,
                'longitude' => 101.6869000,
            ]),
            'rtm' => Location::create([
                'name' => 'Port of Rotterdam (ECT Delta)',
                'code' => 'NLRTM',
                'type' => 'Port',
                'country' => 'Netherlands',
                'city' => 'Rotterdam',
                'address' => 'Europaweg 875, 3199 LD Maasvlakte',
                'latitude' => 51.9566000,
                'longitude' => 4.0435000,
            ]),
            'syd' => Location::create([
                'name' => 'Sydney Port Botany Terminal',
                'code' => 'AUSYD',
                'type' => 'Port',
                'country' => 'Australia',
                'city' => 'Sydney',
                'address' => 'Brotherson Dock, Foreshore Rd, Botany',
                'latitude' => -33.9712000,
                'longitude' => 151.2183000,
            ]),
            'shg' => Location::create([
                'name' => 'Port of Shanghai (Yangshan)',
                'code' => 'CNSHA',
                'type' => 'Port',
                'country' => 'China',
                'city' => 'Shanghai',
                'address' => 'Yangshan Deepwater Terminal, Shanghai',
                'latitude' => 30.6278000,
                'longitude' => 122.0628000,
            ]),
            'lax' => Location::create([
                'name' => 'Los Angeles Gateway Hub',
                'code' => 'USLAX',
                'type' => 'Distribution Center',
                'country' => 'United States',
                'city' => 'Los Angeles',
                'address' => '425 S Palos Verdes St, San Pedro, CA',
                'latitude' => 33.7388000,
                'longitude' => -118.2721000,
            ]),
            'fra' => Location::create([
                'name' => 'Frankfurt CargoCity South',
                'code' => 'DEFRA',
                'type' => 'Airport',
                'country' => 'Germany',
                'city' => 'Frankfurt',
                'address' => 'CargoCity Sud, Frankfurt Airport',
                'latitude' => 50.0261000,
                'longitude' => 8.5432000,
            ]),
            'dxb' => Location::create([
                'name' => 'Dubai Logistics City (JAFZA)',
                'code' => 'AEDXB',
                'type' => 'Warehouse',
                'country' => 'United Arab Emirates',
                'city' => 'Dubai',
                'address' => 'Gate 4, Jebel Ali Free Zone South',
                'latitude' => 24.9857000,
                'longitude' => 55.0872000,
            ]),
            'tyo' => Location::create([
                'name' => 'Tokyo Narita Air Cargo Center',
                'code' => 'JPNRT',
                'type' => 'Airport',
                'country' => 'Japan',
                'region' => 'Asia',
                'city' => 'Tokyo',
                'address' => '1-1 Furugome, Narita, Chiba',
                'latitude' => 35.7719860,
                'longitude' => 140.3928500,
            ]),
        ];

        $this->call(InternationalPortsSeeder::class);

        $now = Carbon::now();

        // 4b. Curated Demonstration Reference Vessels (Explicitly labeled data_source = 'demonstration';
        // never masqueraded as live AIS telemetry. Real AIS records replace/supplement via `php artisan ais:sync`.)
        $demoVessels = [
            'maersk_sentosa' => Vessel::create([
                'mmsi' => '563014200',
                'imo' => '9778791',
                'name' => 'MV SASKEH SENTOSA (DEMO)',
                'callsign' => '9V8821',
                'vessel_type' => 'Container Ship',
                'ais_type_code' => 71,
                'flag_country' => 'Singapore',
                'flag_code' => 'SG',
                'latitude' => 12.6000000,
                'longitude' => 43.3300000,
                'speed_knots' => 16.4,
                'course' => 324.0,
                'heading' => 325,
                'nav_status' => 'Underway Using Engine',
                'ais_nav_status_code' => 0,
                'origin_port' => 'SGSIN · Singapore',
                'destination_port' => 'NLRTM · Rotterdam',
                'destination_locode' => 'NLRTM',
                'eta' => $now->copy()->addDays(4)->addHours(4),
                'draught' => 14.2,
                'length' => 366,
                'width' => 51,
                'region' => 'Middle East & Red Sea',
                'data_source' => 'demonstration',
                'ais_provider' => 'reference_sample',
                'last_ais_at' => $now->copy()->subMinutes(15),
            ]),
            'msc_pacific' => Vessel::create([
                'mmsi' => '353136000',
                'imo' => '9708679',
                'name' => 'MV PACIFIC MERIDIAN (DEMO)',
                'callsign' => '3FPR9',
                'vessel_type' => 'Container Ship',
                'ais_type_code' => 72,
                'flag_country' => 'Panama',
                'flag_code' => 'PA',
                'latitude' => 33.7150000,
                'longitude' => -118.2950000,
                'speed_knots' => 0.2,
                'course' => 182.0,
                'heading' => 180,
                'nav_status' => 'At Anchor',
                'ais_nav_status_code' => 1,
                'origin_port' => 'CNSHA · Shanghai',
                'destination_port' => 'USLAX · Los Angeles',
                'destination_locode' => 'USLAX',
                'eta' => $now->copy()->addDays(2)->addHours(12),
                'draught' => 13.8,
                'length' => 334,
                'width' => 48,
                'region' => 'Americas',
                'data_source' => 'demonstration',
                'ais_provider' => 'reference_sample',
                'last_ais_at' => $now->copy()->subHours(2),
            ]),
            'nusantara_cargo' => Vessel::create([
                'mmsi' => '525019300',
                'imo' => '9412844',
                'name' => 'KM NUSANTARA EXPRESS (DEMO)',
                'callsign' => 'YDBN4',
                'vessel_type' => 'General Cargo',
                'ais_type_code' => 79,
                'flag_country' => 'Indonesia',
                'flag_code' => 'ID',
                'latitude' => -33.9680000,
                'longitude' => 151.2210000,
                'speed_knots' => 0.0,
                'course' => 90.0,
                'heading' => 90,
                'nav_status' => 'Moored',
                'ais_nav_status_code' => 5,
                'origin_port' => 'IDJKT · Tanjung Priok',
                'destination_port' => 'AUSYD · Port Botany',
                'destination_locode' => 'AUSYD',
                'eta' => $now->copy()->subDays(2),
                'draught' => 9.4,
                'length' => 185,
                'width' => 28,
                'region' => 'Oceania',
                'data_source' => 'demonstration',
                'ais_provider' => 'reference_sample',
                'last_ais_at' => $now->copy()->subDays(2),
            ]),
            'malacca_tanker' => Vessel::create([
                'mmsi' => '564782000',
                'imo' => '9589120',
                'name' => 'MT STRAIT PIONEER (DEMO)',
                'callsign' => '9V4410',
                'vessel_type' => 'Tanker',
                'ais_type_code' => 80,
                'flag_country' => 'Singapore',
                'flag_code' => 'SG',
                'latitude' => 1.2150000,
                'longitude' => 103.6950000,
                'speed_knots' => 11.8,
                'course' => 298.0,
                'heading' => 300,
                'nav_status' => 'Underway Using Engine',
                'ais_nav_status_code' => 0,
                'origin_port' => 'IDJKT · Jakarta',
                'destination_port' => 'SGSIN · Singapore',
                'destination_locode' => 'SGSIN',
                'eta' => $now->copy()->addHours(6),
                'draught' => 11.6,
                'length' => 244,
                'width' => 42,
                'region' => 'Southeast Asia',
                'data_source' => 'demonstration',
                'ais_provider' => 'reference_sample',
                'last_ais_at' => $now->copy()->subMinutes(20),
            ]),
        ];

        // Sample track breadcrumbs for demonstration route visualization
        foreach ([
            [$demoVessels['maersk_sentosa'], [[1.26, 103.84], [5.85, 80.12], [11.95, 45.20], [12.60, 43.33]]],
            [$demoVessels['msc_pacific'], [[30.63, 122.06], [34.20, 145.00], [35.10, -145.40], [33.715, -118.295]]],
            [$demoVessels['malacca_tanker'], [[-6.10, 106.88], [-2.10, 105.45], [0.95, 103.95], [1.215, 103.695]]],
        ] as [$v, $coords]) {
            foreach ($coords as $idx => $pt) {
                VesselPosition::create([
                    'vessel_id' => $v->id,
                    'latitude' => $pt[0],
                    'longitude' => $pt[1],
                    'speed_knots' => $v->speed_knots,
                    'course' => $v->course,
                    'heading' => $v->heading,
                    'nav_status' => $v->nav_status,
                    'destination_port' => $v->destination_port,
                    'data_source' => 'demonstration',
                    'ais_provider' => 'reference_sample',
                    'recorded_at' => $now->copy()->subHours((count($coords) - $idx) * 8),
                ]);
            }
        }

        $shipmentsData = [
            [
                'shipment_number' => 'SKH-2026-1001',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['maersk']->id,
                'vessel_id' => $demoVessels['maersk_sentosa']->id,
                'origin_id' => $locs['sin']->id,
                'destination_id' => $locs['rtm']->id,
                'cargo_type' => 'Industrial Electronics & Sensors',
                'transport_mode' => 'Sea Freight',
                'total_packages' => 840,
                'total_weight' => 14200.00,
                'total_volume' => 48.50,
                'shipping_cost' => 18450.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->subDays(10),
                'actual_departure' => $now->copy()->subDays(10)->addHours(1),
                'expected_arrival' => $now->copy()->addDays(4),
                'estimated_arrival' => $now->copy()->addDays(4)->addHours(4),
                'current_status' => 'IN_TRANSIT',
                'is_delayed' => true,
                'delay_hours' => 4,
                'delay_severity' => 'LOW',
                'delay_threshold_hours' => 0,
                'delay_reason' => 'Minor Suez Canal convoy queue (+4h ETA adjustment).',
                'special_instructions' => 'Moisture-controlled container, keep away from heat.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1002',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['dhl']->id,
                'origin_id' => $locs['jkt']->id,
                'destination_id' => $locs['fra']->id,
                'cargo_type' => 'Medical Cold-Chain Kits',
                'transport_mode' => 'Air Freight',
                'total_packages' => 320,
                'total_weight' => 3450.00,
                'total_volume' => 12.80,
                'shipping_cost' => 12800.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->subDays(5),
                'actual_departure' => $now->copy()->subDays(5)->addHours(2),
                'expected_arrival' => $now->copy()->subHours(12),
                'estimated_arrival' => $now->copy()->addHours(24),
                'current_status' => 'DELAYED',
                'is_delayed' => true,
                'delay_hours' => 36,
                'delay_severity' => 'HIGH',
                'delay_threshold_hours' => 0,
                'delay_reason' => 'Severe weather rerouting across Arabian Sea corridor.',
                'special_instructions' => 'Maintain temperature 2°C - 8°C at all transit checkpoints.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1003',
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['msc']->id,
                'vessel_id' => $demoVessels['msc_pacific']->id,
                'origin_id' => $locs['shg']->id,
                'destination_id' => $locs['lax']->id,
                'cargo_type' => 'Automotive Precision Parts',
                'transport_mode' => 'Sea Freight',
                'total_packages' => 1250,
                'total_weight' => 28500.00,
                'total_volume' => 86.00,
                'shipping_cost' => 24100.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->subDays(12),
                'actual_departure' => $now->copy()->subDays(12),
                'expected_arrival' => $now->copy()->addDays(2),
                'estimated_arrival' => $now->copy()->addDays(2)->addHours(12),
                'current_status' => 'EXCEPTION',
                'is_delayed' => true,
                'delay_hours' => 12,
                'delay_severity' => 'MEDIUM',
                'delay_threshold_hours' => 0,
                'delay_reason' => 'Port congestion & customs inspection hold at Los Angeles terminal.',
                'special_instructions' => 'High-value commercial invoice verification required.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1004',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['poslog']->id,
                'origin_id' => $locs['jkt']->id,
                'destination_id' => $locs['sub']->id,
                'cargo_type' => 'Fast Moving Consumer Goods',
                'transport_mode' => 'Land Transport',
                'total_packages' => 950,
                'total_weight' => 12400.00,
                'total_volume' => 38.00,
                'shipping_cost' => 3450.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->subHours(18),
                'actual_departure' => $now->copy()->subHours(18),
                'expected_arrival' => $now->copy()->addHours(8),
                'estimated_arrival' => $now->copy()->addHours(8),
                'current_status' => 'IN_TRANSIT',
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_threshold_hours' => 0,
                'special_instructions' => 'Trans-Java Tollway dedicated box truck.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1005',
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['schenker']->id,
                'origin_id' => $locs['sin']->id,
                'destination_id' => $locs['kl']->id,
                'cargo_type' => 'Semiconductor Wafer Assemblies',
                'transport_mode' => 'Land Transport',
                'total_packages' => 520,
                'total_weight' => 6200.00,
                'total_volume' => 18.50,
                'shipping_cost' => 2800.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->subHours(10),
                'actual_departure' => $now->copy()->subHours(10),
                'expected_arrival' => $now->copy()->addHours(5),
                'estimated_arrival' => $now->copy()->addHours(5),
                'current_status' => 'PICKED_UP',
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_threshold_hours' => 0,
                'special_instructions' => 'Shock-monitored air-ride trailer.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1006',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['maersk']->id,
                'vessel_id' => $demoVessels['nusantara_cargo']->id,
                'origin_id' => $locs['jkt']->id,
                'destination_id' => $locs['syd']->id,
                'cargo_type' => 'Premium Arabica Coffee Export',
                'transport_mode' => 'Sea Freight',
                'total_packages' => 1600,
                'total_weight' => 32000.00,
                'total_volume' => 78.00,
                'shipping_cost' => 19500.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->subDays(16),
                'actual_departure' => $now->copy()->subDays(16),
                'expected_arrival' => $now->copy()->subDays(2),
                'estimated_arrival' => $now->copy()->subDays(2),
                'actual_arrival' => $now->copy()->subDays(2)->subHours(3),
                'current_status' => 'DELIVERED',
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_threshold_hours' => 0,
                'special_instructions' => 'Ventilated dry containers, POD signed by Port Botany.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1007',
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['fedex']->id,
                'origin_id' => $locs['shg']->id,
                'destination_id' => $locs['tyo']->id,
                'cargo_type' => 'Precision Optical Lenses',
                'transport_mode' => 'Air Freight',
                'total_packages' => 240,
                'total_weight' => 2150.00,
                'total_volume' => 8.40,
                'shipping_cost' => 6400.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->addDays(1),
                'expected_arrival' => $now->copy()->addDays(3),
                'estimated_arrival' => $now->copy()->addDays(3),
                'current_status' => 'BOOKED',
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_threshold_hours' => 0,
                'special_instructions' => 'Fragile optical equipment, priority air cargo.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1008',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['dhl']->id,
                'origin_id' => $locs['bdg']->id,
                'destination_id' => $locs['dxb']->id,
                'cargo_type' => 'Apparel & Textile Samples',
                'transport_mode' => 'Multimodal',
                'total_packages' => 450,
                'total_weight' => 5400.00,
                'total_volume' => 19.20,
                'shipping_cost' => 7900.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->addDays(2),
                'expected_arrival' => $now->copy()->addDays(7),
                'estimated_arrival' => $now->copy()->addDays(7),
                'current_status' => 'CREATED',
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_threshold_hours' => 0,
                'special_instructions' => 'Awaiting carrier booking confirmation.',
                'created_by' => $operator->id,
            ],
            [
                'shipment_number' => 'SKH-2026-1009',
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['maersk']->id,
                'origin_id' => $locs['sin']->id,
                'destination_id' => $locs['tyo']->id,
                'cargo_type' => 'High-Tech Robotics (Multimodal Sea-Land-Air)',
                'transport_mode' => 'Multimodal',
                'total_packages' => 180,
                'total_weight' => 4100.00,
                'total_volume' => 14.50,
                'shipping_cost' => 14200.00,
                'currency' => 'USD',
                'expected_departure' => $now->copy()->subDays(2),
                'actual_departure' => $now->copy()->subDays(2),
                'expected_arrival' => $now->copy()->addDays(3),
                'estimated_arrival' => $now->copy()->addDays(3),
                'current_status' => 'IN_TRANSIT',
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => null,
                'delay_threshold_hours' => 0,
                'special_instructions' => 'Multimodal handover: Sea Singapore->Jakarta, Truck Jakarta->Bandung, Air Freighter->Tokyo.',
                'created_by' => $operator->id,
            ],
        ];

        foreach ($shipmentsData as $data) {
            $shipment = Shipment::create($data);

            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'item_name' => $shipment->cargo_type . ' - Lot A',
                'description' => 'Primary commercial consignment with export packing list.',
                'quantity' => max(1, (int) floor($shipment->total_packages * 0.65)),
                'unit' => 'Cartons',
                'weight' => round($shipment->total_weight * 0.65, 2),
                'dimensions' => '120x100x140 cm',
                'declared_value' => round($shipment->shipping_cost * 2.5, 2),
                'hs_code' => '8504.40.90',
            ]);

            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'item_name' => $shipment->cargo_type . ' - Lot B',
                'description' => 'Secondary accessories and inspection spares.',
                'quantity' => max(1, $shipment->total_packages - (int) floor($shipment->total_packages * 0.65)),
                'unit' => 'Pallets',
                'weight' => round($shipment->total_weight * 0.35, 2),
                'dimensions' => '100x80x110 cm',
                'declared_value' => round($shipment->shipping_cost * 1.4, 2),
                'hs_code' => '8504.90.00',
            ]);

            $origin = Location::find($shipment->origin_id);
            $dest = Location::find($shipment->destination_id);
            $baseTime = $shipment->expected_departure->copy()->subHours(12);
            $defaultSegMode = match ($shipment->transport_mode) {
                'Air Freight' => 'AIR',
                'Land Transport' => 'LAND',
                default => 'SEA',
            };

            // Chronological lifecycle tracking events
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => 'CREATED',
                'transport_mode' => $defaultSegMode,
                'location_id' => $origin->id,
                'location_name' => $origin->name,
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'event_time' => $baseTime,
                'description' => 'Shipment order registered in SASKEH CARGO platform.',
                'is_exception' => false,
                'created_by' => $operator->id,
            ]);

            if (in_array($shipment->current_status, ['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELAYED', 'EXCEPTION', 'DELIVERED'], true)) {
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'BOOKED',
                    'location_id' => $origin->id,
                    'location_name' => $origin->name,
                    'latitude' => $origin->latitude,
                    'longitude' => $origin->longitude,
                    'event_time' => $baseTime->copy()->addHours(4),
                    'description' => "Carrier space confirmed with {$shipment->carrier->name}.",
                    'is_exception' => false,
                    'created_by' => $operator->id,
                ]);
            }

            if (in_array($shipment->current_status, ['PICKED_UP', 'IN_TRANSIT', 'DELAYED', 'EXCEPTION', 'DELIVERED'], true)) {
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'PICKED_UP',
                    'location_id' => $origin->id,
                    'location_name' => $origin->name,
                    'latitude' => $origin->latitude,
                    'longitude' => $origin->longitude,
                    'event_time' => $baseTime->copy()->addHours(9),
                    'description' => 'Cargo picked up, inspected, and cleared for departure at origin terminal.',
                    'is_exception' => false,
                    'created_by' => $operator->id,
                ]);
            }

            if (in_array($shipment->current_status, ['IN_TRANSIT', 'DELAYED', 'EXCEPTION', 'DELIVERED'], true)) {
                $midLat = round(($origin->latitude + $dest->latitude) / 2, 6);
                $midLng = round(($origin->longitude + $dest->longitude) / 2, 6);
                $midName = 'International Transit Waypoint';
                $midDesc = 'Cargo in active transit along scheduled corridor.';

                if ($shipment->shipment_number === 'SKH-2026-1001') {
                    $midLat = 12.600000;
                    $midLng = 43.330000;
                    $midName = 'Bab-el-Mandeb Strait Maritime Corridor';
                    $midDesc = 'Container vessel transiting Red Sea shipping lane toward Suez.';
                } elseif ($shipment->shipment_number === 'SKH-2026-1002') {
                    $midLat = 24.985700;
                    $midLng = 55.087200;
                    $midName = 'Dubai Cargo Hub (Weather Reroute)';
                    $midDesc = 'Flight holding at Dubai Logistics City due to severe storm front.';
                } elseif ($shipment->shipment_number === 'SKH-2026-1004') {
                    $midLat = -6.980000;
                    $midLng = 110.410000;
                    $midName = 'Semarang Trans-Java Toll Checkpoint';
                    $midDesc = 'Haulage truck passed Semarang KM 420 on schedule.';
                }

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'IN_TRANSIT',
                    'transport_mode' => $defaultSegMode,
                    'location_name' => $midName,
                    'latitude' => $midLat,
                    'longitude' => $midLng,
                    'event_time' => $now->copy()->subHours(10),
                    'description' => $midDesc,
                    'is_exception' => false,
                    'created_by' => $operator->id,
                ]);
            }

            if ($shipment->current_status === 'DELAYED') {
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'exception_type' => 'WEATHER_DELAY',
                    'severity' => 'HIGH',
                    'status' => 'INVESTIGATING',
                    'detected_at' => $now->copy()->subHours(8),
                    'notes' => 'Tropical storm diversion caused +36h schedule adjustment.',
                    'created_by' => $operator->id,
                ]);

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'DELAYED',
                    'location_name' => 'Dubai Cargo Hub',
                    'latitude' => 24.985700,
                    'longitude' => 55.087200,
                    'event_time' => $now->copy()->subHours(6),
                    'description' => 'Shipment delayed due to adverse weather conditions along air corridor.',
                    'is_exception' => true,
                    'created_by' => $operator->id,
                ]);
            }

            if ($shipment->current_status === 'EXCEPTION') {
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'exception_type' => 'CUSTOMS_HOLD',
                    'severity' => 'MEDIUM',
                    'status' => 'OPEN',
                    'detected_at' => $now->copy()->subHours(7),
                    'notes' => 'Customs authorities requested supplementary Certificate of Origin.',
                    'created_by' => $operator->id,
                ]);

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'EXCEPTION',
                    'location_id' => $dest->id,
                    'location_name' => $dest->name,
                    'latitude' => $dest->latitude,
                    'longitude' => $dest->longitude,
                    'event_time' => $now->copy()->subHours(5),
                    'description' => 'Exception logged: Customs hold at port of entry.',
                    'is_exception' => true,
                    'created_by' => $operator->id,
                ]);
            }

            if ($shipment->current_status === 'DELIVERED') {
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'exception_type' => 'PORT_CONGESTION',
                    'severity' => 'LOW',
                    'status' => 'RESOLVED',
                    'detected_at' => $now->copy()->subDays(5),
                    'resolved_at' => $now->copy()->subDays(4),
                    'notes' => 'Temporary berth congestion cleared without delaying final delivery.',
                    'resolution_notes' => 'Priority berth slot allocated.',
                    'created_by' => $operator->id,
                    'resolved_by' => $operator->id,
                ]);

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'DELIVERED',
                    'location_id' => $dest->id,
                    'location_name' => $dest->name,
                    'latitude' => $dest->latitude,
                    'longitude' => $dest->longitude,
                    'event_time' => $shipment->actual_arrival,
                    'description' => 'Cargo delivered to consignee and Proof of Delivery (POD) verified.',
                    'is_exception' => false,
                    'created_by' => $operator->id,
                ]);
            }
        }

        // 6. In-App Notifications
        $delayedShipment = Shipment::where('shipment_number', 'SKH-2026-1002')->first();
        $exceptionShipment = Shipment::where('shipment_number', 'SKH-2026-1003')->first();
        $deliveredShipment = Shipment::where('shipment_number', 'SKH-2026-1006')->first();

        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $delayedShipment?->id,
            'title' => 'Shipment Delayed (HIGH)',
            'message' => 'Shipment SKH-2026-1002 is delayed by 36 hours due to severe weather rerouting.',
            'type' => 'delay',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $deliveredShipment?->id,
            'title' => 'Shipment Delivered',
            'message' => 'Shipment SKH-2026-1006 arrived safely at Sydney Port Botany Terminal.',
            'type' => 'status_change',
            'is_read' => true,
            'read_at' => $now->copy()->subDays(1),
        ]);

        Notification::create([
            'user_id' => $customer2->id,
            'shipment_id' => $exceptionShipment?->id,
            'title' => 'Customs Hold Exception',
            'message' => 'Shipment SKH-2026-1003 encountered a CUSTOMS_HOLD exception at Los Angeles Gateway Hub.',
            'type' => 'exception',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $admin->id,
            'shipment_id' => $exceptionShipment?->id,
            'title' => 'Open Exception Alert',
            'message' => 'SKH-2026-1003 requires customs documentation follow-up.',
            'type' => 'exception',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $operator->id,
            'shipment_id' => $delayedShipment?->id,
            'title' => 'Delay Threshold Exceeded',
            'message' => 'SKH-2026-1002 flagged with HIGH delay severity (+36h).',
            'type' => 'delay',
            'is_read' => false,
        ]);

        // 7. Initial Audit Logs
        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'SYSTEM_SEEDED',
            'entity_type' => 'System',
            'entity_id' => null,
            'new_values' => ['shipments' => count($shipmentsData), 'platform' => 'SASKEH CARGO'],
            'ip_address' => '127.0.0.1',
        ]);
    }
}
