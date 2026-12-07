<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class InternationalPortsSeeder extends Seeder
{
    /**
     * Seed 102 real-world international cargo ports across 7 global regions:
     * Asia (25), Europe (20), Middle East (12), North America (15),
     * South America (10), Africa (12), Australia (8).
     */
    public function run(): void
    {
        foreach (self::portsData() as $port) {
            Location::updateOrCreate(
                ['code' => $port['code']],
                [
                    'name' => $port['name'],
                    'type' => 'Port',
                    'country' => $port['country'],
                    'region' => $port['region'],
                    'city' => $port['city'],
                    'address' => $port['address'],
                    'latitude' => $port['latitude'],
                    'longitude' => $port['longitude'],
                ]
            );
        }
    }

    public static function portsData(): array
    {
        return [
            // =========================================================================
            // ASIA (25 Ports)
            // =========================================================================
            ['code' => 'IDJKT', 'name' => 'Tanjung Priok International Port', 'city' => 'Jakarta', 'country' => 'Indonesia', 'region' => 'Asia', 'address' => 'Jl. Raya Pelabuhan No.9, Tanjung Priok, Jakarta Utara', 'latitude' => -6.1038900, 'longitude' => 106.8833300],
            ['code' => 'IDSRG', 'name' => 'Port of Tanjung Emas', 'city' => 'Semarang', 'country' => 'Indonesia', 'region' => 'Asia', 'address' => 'Jl. Coaster No.10, Tanjung Mas, Semarang', 'latitude' => -6.9502000, 'longitude' => 110.4227000],
            ['code' => 'IDBLW', 'name' => 'Port of Belawan', 'city' => 'Medan', 'country' => 'Indonesia', 'region' => 'Asia', 'address' => 'Jl. Sumatera No.1, Belawan, Medan', 'latitude' => 3.7885000, 'longitude' => 98.6908000],
            ['code' => 'IDMAK', 'name' => 'Soekarno-Hatta Port of Makassar', 'city' => 'Makassar', 'country' => 'Indonesia', 'region' => 'Asia', 'address' => 'Jl. Nusantara No.1, Makassar', 'latitude' => -5.1114000, 'longitude' => 119.4063000],
            ['code' => 'IDBPN', 'name' => 'Port of Semayang', 'city' => 'Balikpapan', 'country' => 'Indonesia', 'region' => 'Asia', 'address' => 'Jl. Yos Sudarso No.30, Balikpapan', 'latitude' => -1.2742000, 'longitude' => 116.8091000],
            ['code' => 'SGSIN', 'name' => 'Port of Singapore (PSA Terminal)', 'city' => 'Singapore', 'country' => 'Singapore', 'region' => 'Asia', 'address' => '7B Keppel Rd, Tanjong Pagar Terminal', 'latitude' => 1.2644000, 'longitude' => 103.8402000],
            ['code' => 'MYPKG', 'name' => 'Port Klang (Northport & Westports)', 'city' => 'Port Klang', 'country' => 'Malaysia', 'region' => 'Asia', 'address' => 'Jalan Pelabuhan, Port Klang, Selangor', 'latitude' => 2.9998000, 'longitude' => 101.3928000],
            ['code' => 'MYTPP', 'name' => 'Port of Tanjung Pelepas', 'city' => 'Johor Bahru', 'country' => 'Malaysia', 'region' => 'Asia', 'address' => 'Blok A, Wisma PTP, Gelang Patah, Johor', 'latitude' => 1.3636000, 'longitude' => 103.5488000],
            ['code' => 'THLCH', 'name' => 'Laem Chabang Port', 'city' => 'Chonburi', 'country' => 'Thailand', 'region' => 'Asia', 'address' => 'Thung Sukhla, Si Racha, Chonburi', 'latitude' => 13.0819000, 'longitude' => 100.8845000],
            ['code' => 'VNSGN', 'name' => 'Cat Lai Port (Ho Chi Minh City)', 'city' => 'Ho Chi Minh City', 'country' => 'Vietnam', 'region' => 'Asia', 'address' => '1295B Nguyen Thi Dinh, Thu Duc, HCMC', 'latitude' => 10.7615000, 'longitude' => 106.7916000],
            ['code' => 'VNHPH', 'name' => 'Port of Hai Phong', 'city' => 'Hai Phong', 'country' => 'Vietnam', 'region' => 'Asia', 'address' => '8A Tran Phu, Ngo Quyen, Hai Phong', 'latitude' => 20.8621000, 'longitude' => 106.6881000],
            ['code' => 'PHMNL', 'name' => 'Port of Manila (MICT & South Harbor)', 'city' => 'Manila', 'country' => 'Philippines', 'region' => 'Asia', 'address' => 'MICT South Access Rd, Tondo, Manila', 'latitude' => 14.5886000, 'longitude' => 120.9609000],
            ['code' => 'CNSHA', 'name' => 'Port of Shanghai (Yangshan)', 'city' => 'Shanghai', 'country' => 'China', 'region' => 'Asia', 'address' => 'Yangshan Deepwater Terminal, Shanghai', 'latitude' => 30.6278000, 'longitude' => 122.0628000],
            ['code' => 'CNNGB', 'name' => 'Port of Ningbo-Zhoushan', 'city' => 'Ningbo', 'country' => 'China', 'region' => 'Asia', 'address' => 'Beilun Port District, Ningbo, Zhejiang', 'latitude' => 29.9333000, 'longitude' => 121.8500000],
            ['code' => 'CNSZX', 'name' => 'Port of Shenzhen (Yantian)', 'city' => 'Shenzhen', 'country' => 'China', 'region' => 'Asia', 'address' => 'Yantian International Container Terminals, Shenzhen', 'latitude' => 22.5697000, 'longitude' => 114.2747000],
            ['code' => 'CNGZH', 'name' => 'Port of Guangzhou (Nansha)', 'city' => 'Guangzhou', 'country' => 'China', 'region' => 'Asia', 'address' => 'Nansha Port Area, Guangzhou, Guangdong', 'latitude' => 22.6481000, 'longitude' => 113.6667000],
            ['code' => 'CNTAO', 'name' => 'Port of Qingdao', 'city' => 'Qingdao', 'country' => 'China', 'region' => 'Asia', 'address' => 'Qianwan Container Terminal, Qingdao, Shandong', 'latitude' => 36.0669000, 'longitude' => 120.3167000],
            ['code' => 'CNTXG', 'name' => 'Port of Tianjin', 'city' => 'Tianjin', 'country' => 'China', 'region' => 'Asia', 'address' => 'Binhai New Area, Tianjin Port', 'latitude' => 38.9833000, 'longitude' => 117.7500000],
            ['code' => 'HKHKG', 'name' => 'Port of Hong Kong (Kwai Tsing)', 'city' => 'Hong Kong', 'country' => 'China', 'region' => 'Asia', 'address' => 'Kwai Chung Container Terminals, Hong Kong', 'latitude' => 22.3333000, 'longitude' => 114.1167000],
            ['code' => 'TWKHH', 'name' => 'Port of Kaohsiung', 'city' => 'Kaohsiung', 'country' => 'Taiwan', 'region' => 'Asia', 'address' => '62 Linhai 2nd Rd, Gushan District, Kaohsiung', 'latitude' => 22.5667000, 'longitude' => 120.2833000],
            ['code' => 'KRPUS', 'name' => 'Port of Busan', 'city' => 'Busan', 'country' => 'South Korea', 'region' => 'Asia', 'address' => 'Busan New Port, Gangseo-gu, Busan', 'latitude' => 35.1028000, 'longitude' => 129.0403000],
            ['code' => 'JPTYO', 'name' => 'Port of Tokyo', 'city' => 'Tokyo', 'country' => 'Japan', 'region' => 'Asia', 'address' => 'Aomi Container Terminal, Koto-ku, Tokyo', 'latitude' => 35.6197000, 'longitude' => 139.7796000],
            ['code' => 'JPYOK', 'name' => 'Port of Yokohama', 'city' => 'Yokohama', 'country' => 'Japan', 'region' => 'Asia', 'address' => 'Daikoku Pier, Tsurumi-ku, Yokohama', 'latitude' => 35.4437000, 'longitude' => 139.6503000],
            ['code' => 'INNSA', 'name' => 'Jawaharlal Nehru Port (Nhava Sheva)', 'city' => 'Navi Mumbai', 'country' => 'India', 'region' => 'Asia', 'address' => 'Sheva, Navi Mumbai, Maharashtra', 'latitude' => 18.9499000, 'longitude' => 72.9512000],
            ['code' => 'LKCMB', 'name' => 'Port of Colombo', 'city' => 'Colombo', 'country' => 'Sri Lanka', 'region' => 'Asia', 'address' => '19 Chaithya Rd, Colombo 01', 'latitude' => 6.9497000, 'longitude' => 79.8454000],

            // =========================================================================
            // EUROPE (20 Ports)
            // =========================================================================
            ['code' => 'NLRTM', 'name' => 'Port of Rotterdam (ECT Delta)', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'region' => 'Europe', 'address' => 'Europaweg 875, 3199 LD Maasvlakte', 'latitude' => 51.9566000, 'longitude' => 4.0435000],
            ['code' => 'BEANR', 'name' => 'Port of Antwerp-Bruges', 'city' => 'Antwerp', 'country' => 'Belgium', 'region' => 'Europe', 'address' => 'Zaha Hadidplein 1, 2030 Antwerpen', 'latitude' => 51.2667000, 'longitude' => 4.4000000],
            ['code' => 'DEHAM', 'name' => 'Port of Hamburg', 'city' => 'Hamburg', 'country' => 'Germany', 'region' => 'Europe', 'address' => 'Neuer Wandrahm 4, 20457 Hamburg', 'latitude' => 53.5322000, 'longitude' => 9.9667000],
            ['code' => 'DEBRV', 'name' => 'Port of Bremerhaven', 'city' => 'Bremerhaven', 'country' => 'Germany', 'region' => 'Europe', 'address' => 'Senator-Borttscheller-Str. 1, Bremerhaven', 'latitude' => 53.5753000, 'longitude' => 8.5444000],
            ['code' => 'GBFXT', 'name' => 'Port of Felixstowe', 'city' => 'Felixstowe', 'country' => 'United Kingdom', 'region' => 'Europe', 'address' => 'Tomline House, The Dock, Felixstowe', 'latitude' => 51.9547000, 'longitude' => 1.3217000],
            ['code' => 'GBSOU', 'name' => 'Port of Southampton', 'city' => 'Southampton', 'country' => 'United Kingdom', 'region' => 'Europe', 'address' => 'Ocean Gate, Atlantic Way, Southampton', 'latitude' => 50.8975000, 'longitude' => -1.4167000],
            ['code' => 'GBLGP', 'name' => 'London Gateway Port', 'city' => 'Stanford-le-Hope', 'country' => 'United Kingdom', 'region' => 'Europe', 'address' => '1 London Gateway, Stanford-le-Hope, Essex', 'latitude' => 51.5036000, 'longitude' => 0.4642000],
            ['code' => 'FRLEH', 'name' => 'Port of Le Havre', 'city' => 'Le Havre', 'country' => 'France', 'region' => 'Europe', 'address' => 'Terre-Plein de la Barre, 76600 Le Havre', 'latitude' => 49.4767000, 'longitude' => 0.1306000],
            ['code' => 'FRMRS', 'name' => 'Port of Marseille-Fos', 'city' => 'Marseille', 'country' => 'France', 'region' => 'Europe', 'address' => '23 Place de la Joliette, 13002 Marseille', 'latitude' => 43.3469000, 'longitude' => 5.3358000],
            ['code' => 'ESALG', 'name' => 'Port of Algeciras', 'city' => 'Algeciras', 'country' => 'Spain', 'region' => 'Europe', 'address' => 'Av. de la Hispanidad 2, Algeciras', 'latitude' => 36.1319000, 'longitude' => -5.4356000],
            ['code' => 'ESVLC', 'name' => 'Port of Valencia', 'city' => 'Valencia', 'country' => 'Spain', 'region' => 'Europe', 'address' => 'Av. Muelle del Turia s/n, 46024 Valencia', 'latitude' => 39.4464000, 'longitude' => -0.3208000],
            ['code' => 'ESBCN', 'name' => 'Port of Barcelona', 'city' => 'Barcelona', 'country' => 'Spain', 'region' => 'Europe', 'address' => 'Moll de Barcelona, 08039 Barcelona', 'latitude' => 41.3456000, 'longitude' => 2.1597000],
            ['code' => 'PTLIS', 'name' => 'Port of Lisbon', 'city' => 'Lisbon', 'country' => 'Portugal', 'region' => 'Europe', 'address' => 'Gare Maritima de Alcantara, Lisboa', 'latitude' => 38.7042000, 'longitude' => -9.1672000],
            ['code' => 'ITGOA', 'name' => 'Port of Genoa', 'city' => 'Genoa', 'country' => 'Italy', 'region' => 'Europe', 'address' => 'Via della Mercanzia 2, 16124 Genova', 'latitude' => 44.4056000, 'longitude' => 8.9125000],
            ['code' => 'ITTRS', 'name' => 'Port of Trieste', 'city' => 'Trieste', 'country' => 'Italy', 'region' => 'Europe', 'address' => 'Punto Franco Vecchio, 34135 Trieste', 'latitude' => 45.6414000, 'longitude' => 13.7594000],
            ['code' => 'GRPIR', 'name' => 'Port of Piraeus', 'city' => 'Piraeus', 'country' => 'Greece', 'region' => 'Europe', 'address' => '10 Akti Miaouli, 18538 Piraeus', 'latitude' => 37.9420000, 'longitude' => 23.6214000],
            ['code' => 'PLGDN', 'name' => 'Port of Gdansk (Baltic Hub)', 'city' => 'Gdansk', 'country' => 'Poland', 'region' => 'Europe', 'address' => 'ul. Kontenerowa 7, 80-601 Gdansk', 'latitude' => 54.3961000, 'longitude' => 18.7031000],
            ['code' => 'SEGOT', 'name' => 'Port of Gothenburg', 'city' => 'Gothenburg', 'country' => 'Sweden', 'region' => 'Europe', 'address' => 'Skandiahamnen, 418 79 Goteborg', 'latitude' => 57.6944000, 'longitude' => 11.8683000],
            ['code' => 'NOOSL', 'name' => 'Port of Oslo', 'city' => 'Oslo', 'country' => 'Norway', 'region' => 'Europe', 'address' => 'Kongshavn, Sjursøya, 0193 Oslo', 'latitude' => 59.9036000, 'longitude' => 10.7422000],
            ['code' => 'TRAMB', 'name' => 'Port of Ambarli (Istanbul)', 'city' => 'Istanbul', 'country' => 'Turkey', 'region' => 'Europe', 'address' => 'Ambarli Liman Tesisleri, Beylikduzu, Istanbul', 'latitude' => 40.9675000, 'longitude' => 28.6850000],

            // =========================================================================
            // MIDDLE EAST (12 Ports)
            // =========================================================================
            ['code' => 'AEJEA', 'name' => 'Port of Jebel Ali (DP World)', 'city' => 'Dubai', 'country' => 'United Arab Emirates', 'region' => 'Middle East', 'address' => 'Jebel Ali Free Zone, Dubai', 'latitude' => 24.9857000, 'longitude' => 55.0500000],
            ['code' => 'AEAUH', 'name' => 'Khalifa Port', 'city' => 'Abu Dhabi', 'country' => 'United Arab Emirates', 'region' => 'Middle East', 'address' => 'Taweelah, Khalifa Industrial Zone, Abu Dhabi', 'latitude' => 24.8056000, 'longitude' => 54.6486000],
            ['code' => 'AEKLF', 'name' => 'Port of Khor Fakkan', 'city' => 'Khor Fakkan', 'country' => 'United Arab Emirates', 'region' => 'Middle East', 'address' => 'Khor Fakkan Container Terminal, Sharjah', 'latitude' => 25.3547000, 'longitude' => 56.3564000],
            ['code' => 'SAJED', 'name' => 'Jeddah Islamic Port', 'city' => 'Jeddah', 'country' => 'Saudi Arabia', 'region' => 'Middle East', 'address' => 'Al-Minah, Jeddah 22312', 'latitude' => 21.4858000, 'longitude' => 39.1567000],
            ['code' => 'SADMM', 'name' => 'King Abdulaziz Port', 'city' => 'Dammam', 'country' => 'Saudi Arabia', 'region' => 'Middle East', 'address' => 'King Abdulaziz Sea Port, Dammam', 'latitude' => 26.4717000, 'longitude' => 50.1783000],
            ['code' => 'SAKAC', 'name' => 'King Abdullah Port', 'city' => 'Rabigh', 'country' => 'Saudi Arabia', 'region' => 'Middle East', 'address' => 'King Abdullah Economic City, Rabigh', 'latitude' => 22.5231000, 'longitude' => 39.0928000],
            ['code' => 'OMSLL', 'name' => 'Port of Salalah', 'city' => 'Salalah', 'country' => 'Oman', 'region' => 'Middle East', 'address' => 'Raysut Harbour, Salalah, Dhofar', 'latitude' => 16.9394000, 'longitude' => 54.0006000],
            ['code' => 'OMSOH', 'name' => 'Port of Sohar', 'city' => 'Sohar', 'country' => 'Oman', 'region' => 'Middle East', 'address' => 'Sohar Port and Freezone, Al Batinah', 'latitude' => 24.4969000, 'longitude' => 56.6186000],
            ['code' => 'QAHMD', 'name' => 'Hamad Port', 'city' => 'Mesaieed', 'country' => 'Qatar', 'region' => 'Middle East', 'address' => 'Umm Al Houl, Mesaieed, Doha', 'latitude' => 25.0258000, 'longitude' => 51.6303000],
            ['code' => 'KWKWI', 'name' => 'Shuwaikh Port', 'city' => 'Kuwait City', 'country' => 'Kuwait', 'region' => 'Middle East', 'address' => 'Al Jahra St, Shuwaikh Industrial, Kuwait', 'latitude' => 29.3547000, 'longitude' => 47.9267000],
            ['code' => 'BHBAH', 'name' => 'Khalifa Bin Salman Port', 'city' => 'Hidd', 'country' => 'Bahrain', 'region' => 'Middle East', 'address' => 'Al Hidd Maritime Industrial Area, Bahrain', 'latitude' => 26.1972000, 'longitude' => 50.6758000],
            ['code' => 'JOAQJ', 'name' => 'Port of Aqaba', 'city' => 'Aqaba', 'country' => 'Jordan', 'region' => 'Middle East', 'address' => 'Aqaba Container Terminal, Aqaba', 'latitude' => 29.5019000, 'longitude' => 34.9967000],

            // =========================================================================
            // NORTH AMERICA (15 Ports)
            // =========================================================================
            ['code' => 'USLAP', 'name' => 'Port of Los Angeles', 'city' => 'Los Angeles', 'country' => 'United States', 'region' => 'North America', 'address' => '425 S Palos Verdes St, San Pedro, CA', 'latitude' => 33.7292000, 'longitude' => -118.2620000],
            ['code' => 'USLGB', 'name' => 'Port of Long Beach', 'city' => 'Long Beach', 'country' => 'United States', 'region' => 'North America', 'address' => '415 W Ocean Blvd, Long Beach, CA', 'latitude' => 33.7542000, 'longitude' => -118.2165000],
            ['code' => 'USNYC', 'name' => 'Port of New York and New Jersey', 'city' => 'New York', 'country' => 'United States', 'region' => 'North America', 'address' => 'Port Newark Container Terminal, NJ', 'latitude' => 40.6681000, 'longitude' => -74.0451000],
            ['code' => 'USSAV', 'name' => 'Port of Savannah', 'city' => 'Savannah', 'country' => 'United States', 'region' => 'North America', 'address' => 'Garden City Terminal, Savannah, GA', 'latitude' => 32.1292000, 'longitude' => -81.1489000],
            ['code' => 'USHOU', 'name' => 'Port of Houston', 'city' => 'Houston', 'country' => 'United States', 'region' => 'North America', 'address' => 'Barbours Cut & Bayport Terminal, Houston, TX', 'latitude' => 29.7347000, 'longitude' => -95.2650000],
            ['code' => 'USSEA', 'name' => 'Port of Seattle', 'city' => 'Seattle', 'country' => 'United States', 'region' => 'North America', 'address' => '2711 Alaskan Way, Seattle, WA', 'latitude' => 47.5806000, 'longitude' => -122.3536000],
            ['code' => 'USTIW', 'name' => 'Port of Tacoma', 'city' => 'Tacoma', 'country' => 'United States', 'region' => 'North America', 'address' => '1 Sitcum Plaza, Tacoma, WA', 'latitude' => 47.2692000, 'longitude' => -122.4119000],
            ['code' => 'USOAK', 'name' => 'Port of Oakland', 'city' => 'Oakland', 'country' => 'United States', 'region' => 'North America', 'address' => '530 Water St, Oakland, CA', 'latitude' => 37.7955000, 'longitude' => -122.2994000],
            ['code' => 'USORF', 'name' => 'Port of Virginia (Norfolk)', 'city' => 'Norfolk', 'country' => 'United States', 'region' => 'North America', 'address' => '7737 Hampton Blvd, Norfolk, VA', 'latitude' => 36.9125000, 'longitude' => -76.3278000],
            ['code' => 'USCHS', 'name' => 'Port of Charleston', 'city' => 'Charleston', 'country' => 'United States', 'region' => 'North America', 'address' => 'Wando Welch Terminal, Mount Pleasant, SC', 'latitude' => 32.7889000, 'longitude' => -79.9233000],
            ['code' => 'USMIA', 'name' => 'PortMiami', 'city' => 'Miami', 'country' => 'United States', 'region' => 'North America', 'address' => '1015 N America Way, Miami, FL', 'latitude' => 25.7743000, 'longitude' => -80.1708000],
            ['code' => 'CAVAN', 'name' => 'Port of Vancouver', 'city' => 'Vancouver', 'country' => 'Canada', 'region' => 'North America', 'address' => '100 The Pointe, 999 Canada Place, Vancouver', 'latitude' => 49.2888000, 'longitude' => -123.1111000],
            ['code' => 'CAMTR', 'name' => 'Port of Montreal', 'city' => 'Montreal', 'country' => 'Canada', 'region' => 'North America', 'address' => '2100 Av. Pierre-Dupuy, Montreal, QC', 'latitude' => 45.5150000, 'longitude' => -73.5325000],
            ['code' => 'MXZLO', 'name' => 'Port of Manzanillo', 'city' => 'Manzanillo', 'country' => 'Mexico', 'region' => 'North America', 'address' => 'Av. Teniente Azueta 9, Manzanillo, Colima', 'latitude' => 19.0542000, 'longitude' => -104.2944000],
            ['code' => 'PABLB', 'name' => 'Port of Balboa (Panama Canal)', 'city' => 'Panama City', 'country' => 'Panama', 'region' => 'North America', 'address' => 'Balboa Container Terminal, Panama', 'latitude' => 8.9494000, 'longitude' => -79.5667000],

            // =========================================================================
            // SOUTH AMERICA (10 Ports)
            // =========================================================================
            ['code' => 'BRSSZ', 'name' => 'Port of Santos', 'city' => 'Santos', 'country' => 'Brazil', 'region' => 'South America', 'address' => 'Av. Conselheiro Rodrigues Alves, Santos, SP', 'latitude' => -23.9569000, 'longitude' => -46.3089000],
            ['code' => 'BRPNG', 'name' => 'Port of Paranagua', 'city' => 'Paranagua', 'country' => 'Brazil', 'region' => 'South America', 'address' => 'Av. Ayrton Senna da Silva 161, Paranagua', 'latitude' => -25.5028000, 'longitude' => -48.5144000],
            ['code' => 'BRITJ', 'name' => 'Port of Itajai', 'city' => 'Itajai', 'country' => 'Brazil', 'region' => 'South America', 'address' => 'Av. Cel. Eugenio Muller 622, Itajai, SC', 'latitude' => -26.9044000, 'longitude' => -48.6606000],
            ['code' => 'BRRIO', 'name' => 'Port of Rio de Janeiro', 'city' => 'Rio de Janeiro', 'country' => 'Brazil', 'region' => 'South America', 'address' => 'Cais do Porto, Gamboa, Rio de Janeiro', 'latitude' => -22.8919000, 'longitude' => -43.1900000],
            ['code' => 'ARBUE', 'name' => 'Port of Buenos Aires', 'city' => 'Buenos Aires', 'country' => 'Argentina', 'region' => 'South America', 'address' => 'Puerto Nuevo, Av. Ramon Castillo, Buenos Aires', 'latitude' => -34.5881000, 'longitude' => -58.3689000],
            ['code' => 'UYMVD', 'name' => 'Port of Montevideo', 'city' => 'Montevideo', 'country' => 'Uruguay', 'region' => 'South America', 'address' => 'Rambla 25 de Agosto de 1825, Montevideo', 'latitude' => -34.8992000, 'longitude' => -56.2119000],
            ['code' => 'CLSAI', 'name' => 'Port of San Antonio', 'city' => 'San Antonio', 'country' => 'Chile', 'region' => 'South America', 'address' => 'Av. Barros Luco 1613, San Antonio', 'latitude' => -33.5867000, 'longitude' => -71.6156000],
            ['code' => 'CLVAP', 'name' => 'Port of Valparaiso', 'city' => 'Valparaiso', 'country' => 'Chile', 'region' => 'South America', 'address' => 'Av. Errazuriz 25, Valparaiso', 'latitude' => -33.0369000, 'longitude' => -71.6283000],
            ['code' => 'PECLL', 'name' => 'Port of Callao', 'city' => 'Callao', 'country' => 'Peru', 'region' => 'South America', 'address' => 'Av. Contralmirante Raygada 111, Callao', 'latitude' => -12.0497000, 'longitude' => -77.1475000],
            ['code' => 'COCTG', 'name' => 'Port of Cartagena', 'city' => 'Cartagena', 'country' => 'Colombia', 'region' => 'South America', 'address' => 'Manga Terminal Maritimo, Cartagena', 'latitude' => 10.4056000, 'longitude' => -75.5339000],

            // =========================================================================
            // AFRICA (12 Ports)
            // =========================================================================
            ['code' => 'MATNG', 'name' => 'Tanger-Med Port', 'city' => 'Tangier', 'country' => 'Morocco', 'region' => 'Africa', 'address' => 'Oued Rmel, Route de Fnideq, Tanger', 'latitude' => 35.8819000, 'longitude' => -5.5067000],
            ['code' => 'MACAS', 'name' => 'Port of Casablanca', 'city' => 'Casablanca', 'country' => 'Morocco', 'region' => 'Africa', 'address' => 'Boulevard des Almohades, Casablanca', 'latitude' => 33.6056000, 'longitude' => -7.6067000],
            ['code' => 'EGPSD', 'name' => 'Port Said (East & SCCT)', 'city' => 'Port Said', 'country' => 'Egypt', 'region' => 'Africa', 'address' => 'Suez Canal Container Terminal, East Port Said', 'latitude' => 31.2367000, 'longitude' => 32.3397000],
            ['code' => 'EGALY', 'name' => 'Port of Alexandria', 'city' => 'Alexandria', 'country' => 'Egypt', 'region' => 'Africa', 'address' => '106 El Horreya Rd, Alexandria', 'latitude' => 31.1922000, 'longitude' => 29.8828000],
            ['code' => 'ZADUR', 'name' => 'Port of Durban', 'city' => 'Durban', 'country' => 'South Africa', 'region' => 'Africa', 'address' => 'Bayhead Rd, Durban Container Terminal', 'latitude' => -29.8722000, 'longitude' => 31.0289000],
            ['code' => 'ZACPT', 'name' => 'Port of Cape Town', 'city' => 'Cape Town', 'country' => 'South Africa', 'region' => 'Africa', 'address' => 'Duncan Dock, Foreshore, Cape Town', 'latitude' => -33.9036000, 'longitude' => 18.4317000],
            ['code' => 'ZAPLZ', 'name' => 'Port of Ngqura (Coega)', 'city' => 'Gqeberha', 'country' => 'South Africa', 'region' => 'Africa', 'address' => 'Coega SEZ, Gqeberha, Eastern Cape', 'latitude' => -33.7969000, 'longitude' => 25.6789000],
            ['code' => 'KEMBA', 'name' => 'Port of Mombasa', 'city' => 'Mombasa', 'country' => 'Kenya', 'region' => 'Africa', 'address' => 'Kilindini Harbour, Mombasa', 'latitude' => -4.0600000, 'longitude' => 39.6400000],
            ['code' => 'TZDAR', 'name' => 'Port of Dar es Salaam', 'city' => 'Dar es Salaam', 'country' => 'Tanzania', 'region' => 'Africa', 'address' => 'Kurasini, Dar es Salaam', 'latitude' => -6.8350000, 'longitude' => 39.2883000],
            ['code' => 'DJJIB', 'name' => 'Port of Djibouti (Doraleh)', 'city' => 'Djibouti', 'country' => 'Djibouti', 'region' => 'Africa', 'address' => 'Doraleh Container Terminal, Djibouti', 'latitude' => 11.5950000, 'longitude' => 43.1128000],
            ['code' => 'NGAPP', 'name' => 'Apapa Port (Lagos)', 'city' => 'Lagos', 'country' => 'Nigeria', 'region' => 'Africa', 'address' => 'Wharf Rd, Apapa, Lagos', 'latitude' => 6.4419000, 'longitude' => 3.3689000],
            ['code' => 'GHTEM', 'name' => 'Port of Tema', 'city' => 'Tema', 'country' => 'Ghana', 'region' => 'Africa', 'address' => 'Meridian Port Services, Tema', 'latitude' => 5.6228000, 'longitude' => 0.0089000],

            // =========================================================================
            // AUSTRALIA (8 Ports)
            // =========================================================================
            ['code' => 'AUSYD', 'name' => 'Sydney Port Botany Terminal', 'city' => 'Sydney', 'country' => 'Australia', 'region' => 'Australia', 'address' => 'Brotherson Dock, Foreshore Rd, Botany', 'latitude' => -33.9712000, 'longitude' => 151.2183000],
            ['code' => 'AUMEL', 'name' => 'Port of Melbourne', 'city' => 'Melbourne', 'country' => 'Australia', 'region' => 'Australia', 'address' => 'Swanson Dock, West Melbourne, VIC', 'latitude' => -37.8267000, 'longitude' => 144.9189000],
            ['code' => 'AUBNE', 'name' => 'Port of Brisbane', 'city' => 'Brisbane', 'country' => 'Australia', 'region' => 'Australia', 'address' => '3 Port Central Ave, Port of Brisbane, QLD', 'latitude' => -27.3822000, 'longitude' => 153.1686000],
            ['code' => 'AUFRE', 'name' => 'Port of Fremantle', 'city' => 'Fremantle', 'country' => 'Australia', 'region' => 'Australia', 'address' => '1 Cliff St, Fremantle, WA', 'latitude' => -32.0497000, 'longitude' => 115.7444000],
            ['code' => 'AUADL', 'name' => 'Port Adelaide', 'city' => 'Adelaide', 'country' => 'Australia', 'region' => 'Australia', 'address' => 'Outer Harbor, Port Adelaide, SA', 'latitude' => -34.8194000, 'longitude' => 138.5008000],
            ['code' => 'AUDRW', 'name' => 'Port of Darwin', 'city' => 'Darwin', 'country' => 'Australia', 'region' => 'Australia', 'address' => 'East Arm Wharf, Berrimah, NT', 'latitude' => -12.4883000, 'longitude' => 130.8806000],
            ['code' => 'AUPHE', 'name' => 'Port of Port Hedland', 'city' => 'Port Hedland', 'country' => 'Australia', 'region' => 'Australia', 'address' => 'Wedge St, Port Hedland, WA', 'latitude' => -20.3125000, 'longitude' => 118.5764000],
            ['code' => 'AUNTL', 'name' => 'Port of Newcastle', 'city' => 'Newcastle', 'country' => 'Australia', 'region' => 'Australia', 'address' => 'Newcomen St, Newcastle, NSW', 'latitude' => -32.9186000, 'longitude' => 151.7736000],
        ];
    }
}
