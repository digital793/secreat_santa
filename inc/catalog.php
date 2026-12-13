<?php
require_once __DIR__ . '/icons.php';
// Product catalog. Add/remove items freely — ids must stay unique and stable.
// Each item: [id, name, emoji, price (₹ approx), tag]
const CATEGORIES = [
    'clothing'  => ['Clothing',        '👕', '#ff4d6d', '#ff8fa3'],
    'gifts'     => ['Gifts',           '🎁', '#7b2ff7', '#f107a3'],
    'toys'      => ['Toys',            '🧸', '#ff9f1c', '#ffbf69'],
    'games'     => ['Games',           '🎮', '#3a86ff', '#8338ec'],
    'teddy'     => ['Teddy & Plush',   '🐻', '#c77dff', '#e0aaff'],
    'chocolate' => ['Chocolates',      '🍫', '#6f4518', '#bc8a5f'],
    'food'      => ['Food & Treats',   '🍪', '#f77f00', '#fcbf49'],
    'tech'      => ['Tech & Gadgets',  '🎧', '#00b4d8', '#48cae4'],
    'beauty'    => ['Beauty & Care',   '💄', '#ff006e', '#ff5ca8'],
    'home'      => ['Home & Decor',    '🕯️', '#2a9d8f', '#8ab17d'],
    'books'     => ['Books & Stationery','📚', '#264653', '#2a9d8f'],
    'fancy'     => ['Fancy & Fun',     '🦄', '#f72585', '#4cc9f0'],
    'sports'    => ['Sports & Fitness','⚽', '#06d6a0', '#118ab2'],
    'jewel'     => ['Jewellery & Watches','💍', '#b08968', '#e6ccb2'],
    'office'    => ['Work & Desk',      '💼', '#3d5a80', '#98c1d9'],
    'ethnic'    => ['Ethnic Wear',      '🥻', '#9d0208', '#e85d04'],
    'chennai'   => ['Chennai Specials', '☕', '#7f4f24', '#dda15e'],
    'experience'=> ['Experiences & Vouchers','🎟️', '#5a189a', '#9d4edd'],
    'wellness'  => ['Health & Wellness','🌿', '#2d6a4f', '#74c69d'],
];

const CAT_ICONS = ['clothing'=>'shirt','gifts'=>'gift','toys'=>'blocks','games'=>'gamepad','teddy'=>'bear','chocolate'=>'candy','food'=>'cookie','tech'=>'headphones','beauty'=>'drop','home'=>'lamp','books'=>'book','fancy'=>'wand','sports'=>'dumbbell','jewel'=>'gem','office'=>'briefcase','ethnic'=>'shirt','chennai'=>'coffee','experience'=>'ticket','wellness'=>'leaf'];

const PRODUCTS = [
  'clothing' => [
    ['cl1','Cozy Christmas Hoodie','🧥',1499,'Bestseller'],['cl2','Ugly Xmas Sweater','🎄',1199,'Festive'],
    ['cl3','Graphic T-Shirt','👕',599,''],['cl4','Woolen Scarf','🧣',499,'Warm'],
    ['cl5','Winter Gloves','🧤',399,''],['cl6','Beanie Cap','🧢',349,''],
    ['cl7','Fuzzy Socks Pack','🧦',299,'Cute'],['cl8','Denim Jacket','👖',2499,'Premium'],
    ['cl9','Party Dress','👗',1999,''],['cl10','Sneakers','👟',2999,'Hot'],
  ],
  'gifts' => [
    ['gf1','Personalised Photo Frame','🖼️',699,'Personal'],['gf2','Custom Name Mug','☕',399,'Bestseller'],
    ['gf3','Surprise Gift Hamper','🧺',1499,'Premium'],['gf4','Greeting Card Set','💌',199,''],
    ['gf5','Message in a Bottle','🍾',349,'Romantic'],['gf6','Gift Card ₹1000','💳',1000,''],
    ['gf7','Desk Plant','🪴',449,'Eco'],['gf8','Keychain Set','🔑',199,''],
  ],
  'toys' => [
    ['ty1','LEGO-style Build Set','🧱',1799,'Hot'],['ty2','RC Racing Car','🏎️',1299,''],
    ['ty3','Rubik\'s Cube','🧊',249,'Classic'],['ty4','Drone Mini','🚁',2499,'Premium'],
    ['ty5','Yo-Yo Pro','🪀',149,''],['ty6','Kite','🪁',199,''],
    ['ty7','Robot Kit','🤖',1999,'STEM'],['ty8','Fidget Pack','🌀',299,''],
  ],
  'games' => [
    ['gm1','Board Game Night Set','🎲',999,'Family'],['gm2','Playing Cards Deluxe','🃏',299,''],
    ['gm3','Game Controller','🎮',2499,'Hot'],['gm4','Chess Set Wooden','♟️',799,'Classic'],
    ['gm5','Jigsaw Puzzle 1000pc','🧩',599,''],['gm6','Dart Board','🎯',899,''],
    ['gm7','Gaming Gift Card','🕹️',1500,''],['gm8','Uno Party Pack','🎴',249,'Fun'],
  ],
  'teddy' => [
    ['td1','Giant Teddy Bear','🧸',1499,'Bestseller'],['td2','Panda Plush','🐼',699,'Cute'],
    ['td3','Unicorn Plush','🦄',799,''],['td4','Bunny Soft Toy','🐰',549,''],
    ['td5','Penguin Plush','🐧',499,'Winter'],['td6','Puppy Plush','🐶',599,''],
    ['td7','Kitty Plush','🐱',599,''],['td8','Dino Plush','🦖',649,'Fun'],
  ],
  'chocolate' => [
    ['ch1','Premium Truffle Box','🍫',899,'Luxury'],['ch2','Dark Chocolate Bars','🍫',499,''],
    ['ch3','Chocolate Bouquet','💐',1199,'Romantic'],['ch4','Hot Cocoa Kit','☕',399,'Cozy'],
    ['ch5','Ferrero-style Box','🟤',799,''],['ch6','Chocolate Santa','🎅',299,'Festive'],
    ['ch7','Nutty Choco Jar','🥜',449,''],['ch8','Assorted Pralines','🍬',699,''],
  ],
  'food' => [
    ['fd1','Plum Cake','🍰',549,'Festive'],['fd2','Cookie Tin','🍪',399,'Bestseller'],
    ['fd3','Dry Fruits Box','🌰',999,'Healthy'],['fd4','Gourmet Coffee','☕',699,''],
    ['fd5','Tea Sampler','🍵',499,''],['fd6','Candy Cane Pack','🍭',199,'Festive'],
    ['fd7','Donut Box','🍩',449,''],['fd8','Honey Jar','🍯',349,'Organic'],
    ['fd9','Cupcake Box','🧁',499,''],['fd10','Snack Hamper','🥨',899,''],
  ],
  'tech' => [
    ['tc1','Wireless Earbuds','🎧',1999,'Hot'],['tc2','Bluetooth Speaker','🔊',1499,''],
    ['tc3','Smart Watch','⌚',2999,'Premium'],['tc4','Power Bank','🔋',999,''],
    ['tc5','LED Strip Lights','💡',699,'Aesthetic'],['tc6','Phone Stand','📱',299,''],
    ['tc7','Mechanical Keyboard','⌨️',2799,''],['tc8','Instant Camera','📸',4999,'Wow'],
  ],
  'beauty' => [
    ['bt1','Perfume','🌸',1299,'Luxury'],['bt2','Skincare Kit','🧴',899,''],
    ['bt3','Lipstick Set','💄',599,''],['bt4','Scented Bath Bombs','🛁',449,'Relax'],
    ['bt5','Beard Grooming Kit','🪒',799,''],['bt6','Nail Art Kit','💅',399,''],
  ],
  'home' => [
    ['hm1','Scented Candles','🕯️',499,'Cozy'],['hm2','Fairy Lights','✨',349,'Aesthetic'],
    ['hm3','Throw Blanket','🛋️',1199,'Warm'],['hm4','Wall Clock','🕰️',899,''],
    ['hm5','Succulent Set','🌵',599,'Eco'],['hm6','Snow Globe','🔮',699,'Festive'],
    ['hm7','Cushion Cover Set','🛏️',549,''],['hm8','Diffuser','🌫️',999,''],
  ],
  'books' => [
    ['bk1','Bestseller Novel','📖',399,''],['bk2','Journal Diary','📔',349,'Bestseller'],
    ['bk3','Art Supplies Kit','🎨',899,'Creative'],['bk4','Fancy Pen Set','🖋️',499,''],
    ['bk5','Comic Collection','🦸',699,''],['bk6','Planner 2027','🗓️',449,'New'],
  ],
  'fancy' => [
    ['fn1','Galaxy Projector','🌌',1299,'Wow'],['fn2','Lava Lamp','🫧',999,''],
    ['fn3','Magic Trick Kit','🎩',599,'Fun'],['fn4','Neon Sign','🪩',1499,'Aesthetic'],
    ['fn5','Mini Aquarium','🐠',1199,''],['fn6','Crystal Ball','🔮',549,''],
    ['fn7','Party Props Kit','🎉',399,''],['fn8','Rainbow Slinky','🌈',149,'Retro'],
  ],
  'sports' => [
    ['sp1','Football','⚽',799,''],['sp2','Yoga Mat','🧘',699,'Health'],
    ['sp3','Badminton Set','🏸',999,''],['sp4','Water Bottle','🥤',399,''],
    ['sp5','Dumbbell Pair','🏋️',1199,''],['sp6','Cricket Bat','🏏',1499,'Hot'],
  ],
  'jewel' => [
    ['jw1','Silver Bracelet','📿',999,''],['jw2','Pendant Necklace','💎',1499,'Premium'],
    ['jw3','Classic Wrist Watch','⌚',1999,''],['jw4','Earrings Set','✨',599,''],
    ['jw5','Ring','💍',1299,''],['jw6','Sunglasses','🕶️',899,'Cool'],
  ],
  'office' => [
    ['of1','Laptop Backpack','',1999,'Bestseller'],
    ['of2','Ergonomic Laptop Stand','',1299,'Hot'],
    ['of3','Wireless Mouse','',799,''],
    ['of4','Desk Organiser Set','',699,''],
    ['of5','Leather Business Card Holder','',549,'Classy'],
    ['of6','Insulated Coffee Tumbler','',899,''],
    ['of7','Noise-Cancelling Headphones','',4999,'Premium'],
    ['of8','Monitor Light Bar','',2499,'New'],
    ['of9','Cable Organiser Kit','',399,''],
    ['of10','Personalised Leather Diary','',799,'Personal'],
    ['of11','Mouse Pad XL Desk Mat','',599,''],
    ['of12','Lumbar Support Cushion','',1199,'Comfort'],
    ['of13','Laptop Sleeve 14"','',899,''],
    ['of14','USB-C Multiport Hub','',1499,''],
    ['of15','Wireless Charging Pad','',999,''],
    ['of16','Smart LED Desk Lamp','',1599,''],
    ['of17','Premium Ballpoint Pen','',999,'Classy'],
    ['of18','E-Book Reader','',8999,'Wow'],
    ['of19','Mini Desk Fan USB','',499,''],
    ['of20','Webcam HD','',2299,''],
  ],
  'ethnic' => [
    ['et1','Kanchipuram Silk Saree','',8999,'Premium'],
    ['et2','Cotton Saree Chettinad','',1799,'Local'],
    ['et3','Silk Dhoti & Shirt Set','',2499,'Festive'],
    ['et4','Cotton Veshti with Border','',899,'Classic'],
    ['et5','Men\'s Kurta','',1299,''],
    ['et6','Women\'s Kurti','',999,'Bestseller'],
    ['et7','Silk Stole / Dupatta','',799,''],
    ['et8','Madras Check Shirt','',1199,'Local'],
    ['et9','Kolhapuri Chappals','',899,''],
    ['et10','Temple Jewellery Set','',2499,'Festive'],
    ['et11','Glass Bangles Set','',399,''],
    ['et12','Nehru Jacket','',1999,''],
  ],
  'chennai' => [
    ['cn1','Brass Filter Coffee Set','',1299,'Bestseller'],
    ['cn2','Filter Coffee Powder 500g','',449,'Local'],
    ['cn3','Mysore Pak Box','',499,'Sweet'],
    ['cn4','Murukku & Mixture Hamper','',599,'Snacks'],
    ['cn5','Kuthuvilakku Brass Lamp','',1499,'Festive'],
    ['cn6','Tanjore Painting','',3999,'Art'],
    ['cn7','Thalaiyatti Bommai Dolls','',699,'Local'],
    ['cn8','Chettinad Spice Box','',799,''],
    ['cn9','Palm Leaf Basket','',399,'Eco'],
    ['cn10','Banana Fibre Bag','',499,'Eco'],
    ['cn11','Brass Davara Tumbler Pair','',599,''],
    ['cn12','Kolam Stencil Kit','',249,''],
    ['cn13','Ponniyin Selvan Book Set','',1999,'Bestseller'],
    ['cn14','Jasmine Scented Candle','',349,''],
    ['cn15','Terracotta Water Bottle','',449,'Eco'],
    ['cn16','Halwa & Sweets Combo','',699,'Sweet'],
    ['cn17','Kalamkari Cushion Covers','',799,''],
    ['cn18','Cast Iron Dosa Tawa','',1199,''],
  ],
  'experience' => [
    ['ex1','Movie Night Voucher for 2','',799,'Fun'],
    ['ex2','Spa & Massage Voucher','',2499,'Relax'],
    ['ex3','ECR Beach Resort Day-Out','',3999,'Wow'],
    ['ex4','Fine Dining Voucher','',2999,'Premium'],
    ['ex5','Food Delivery Voucher ₹1000','',1000,''],
    ['ex6','Online Course Subscription','',1999,'Learn'],
    ['ex7','Music Streaming 1-Year','',1199,''],
    ['ex8','OTT Subscription 1-Year','',1499,'Hot'],
    ['ex9','Pottery Workshop','',1499,'Creative'],
    ['ex10','Cooking Class','',1299,''],
    ['ex11','Bowling & Arcade Pass','',999,'Fun'],
    ['ex12','Book Store Gift Card','',1000,''],
    ['ex13','Cab Ride Credits ₹500','',500,''],
    ['ex14','Salon Grooming Voucher','',1499,''],
    ['ex15','Concert Ticket','',2499,'Wow'],
  ],
  'wellness' => [
    ['wl1','Fitness Band','',2499,'Hot'],
    ['wl2','Gym Membership 1-Month','',1999,''],
    ['wl3','Massage Gun','',3499,'Premium'],
    ['wl4','Herbal Tea Collection','',599,''],
    ['wl5','Ayurvedic Skincare Kit','',1299,'Natural'],
    ['wl6','Smart Water Bottle','',1499,''],
    ['wl7','Meditation Cushion','',899,''],
    ['wl8','Resistance Bands Set','',599,''],
    ['wl9','Eye Massager','',2999,'Relax'],
    ['wl10','Organic Dry Fruits Trail Mix','',699,'Healthy'],
    ['wl11','Neck & Shoulder Massager','',1999,''],
    ['wl12','Essential Oils Set','',799,''],
  ],
];

/** Photo URL for a product, or '' if no photo exists yet. */
function product_img(string $id): string {
    $f = __DIR__ . '/../assets/products/' . $id . '.jpg';
    return is_file($f) ? 'assets/products/' . $id . '.jpg?v=' . filemtime($f) : '';
}

/** Flat index: id => product with category */
function product_index(): array {
    static $idx = null;
    if ($idx === null) {
        $idx = [];
        foreach (PRODUCTS as $cat => $items) foreach ($items as $p)
            $idx[$p[0]] = ['id'=>$p[0],'name'=>$p[1],'emoji'=>$p[2],'price'=>$p[3],'tag'=>$p[4],'cat'=>$cat,'img'=>product_img($p[0])];
    }
    return $idx;
}

function product_card(array $p, bool $inList = false, bool $interactive = true, int $priority = 0): string {
    [$cn, , $c1, $c2] = CATEGORIES[$p['cat']];
    $tag = $p['tag'] ? '<span class="tag">' . e($p['tag']) . '</span>' : '';
    $prio = $priority === 1 ? '<span class="prio">' . e(t('product.top_wish')) . '</span>' : '';
    $btn = $interactive
        ? '<button class="wish-btn ' . ($inList ? 'on' : '') . '" data-id="' . e($p['id']) . '" aria-label="' . e(t('product.toggle')) . '" aria-pressed="' . ($inList ? 'true' : 'false') . '">' . ($inList ? '♥' : '♡') . '</button>'
        : '';
    return '<article class="pcard" data-cat="' . e($p['cat']) . '" data-name="' . e(strtolower($p['name'])) . '" style="--c1:' . $c1 . ';--c2:' . $c2 . '">'
        . '<div class="pimg">' . ($p['img'] ? '<img class="photo" src="' . e($p['img']) . '" alt="' . e($p['name']) . '" loading="lazy">' : '<span class="ph-icon">' . icon(CAT_ICONS[$p['cat']] ?? 'gift') . '</span>') . $tag . $btn . '</div>'
        . '<div class="pbody"><small>' . e($cn) . '</small><h4>' . e($p['name']) . '</h4>'
        . '<div class="prow"><b>₹' . number_format($p['price']) . '</b>' . $prio . '</div></div></article>';
}
