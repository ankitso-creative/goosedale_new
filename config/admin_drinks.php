<?php

$sections = [
    'Packages' => [
        ['Silver Package', 'Includes a glass of prosecco and half a bottle of wine', '19.95'],
        ['Gold Package', 'Unlimited house spirits, beer, cider, house wine and soft drinks', '59.95'],
        ['Platinum Package', 'Gold package plus prosecco, premium spirits (Ciroc Red Berry, Whitley Neil, Kraken Black spiced rum, Chivas Regal, Tequila Rose, Jagermeister)', '65.00'],
    ],
    'Drinks Tokens' => [
        ['Soft Drinks Token', '', '2.95'],
        ['Drinks Tokens', 'Redeems 1 bottled beer or cider, 25ml standard spirit with mixer, or 175ml glass of house wine', '6.50'],
    ],
    'Champagne' => [
        ['Nozeco (Alcohol-Free Sparkling) - 75cl', 'Fresh and lively with delicate notes of crisp green apple and white peach', '23.95'],
        ['Prosecco, Di Maria - 75cl', 'Delicately fruity, slightly aromatic bouquet with a nicely balanced light body', '35.00'],
        ['Prosecco, Di Maria - 1.5Ltr MAGNUM', 'Delicately fruity, slightly aromatic bouquet with a nicely balanced light body', '65.00'],
        ['Prosecco Rose, Di Maria - 75cl', 'Delicately fruity, slightly aromatic bouquet with a nicely balanced light body', '35.00'],
        ['Champagne, Brut NV Autrea-Roualet', 'A champagne with rich biscuity notes following on to ripe stone fruits and brioche finish', '65.00'],
        ['Champagne, Veuve Clicquot Brut NV', 'Fine beads of bubbles present with golden yellow colour. White fruits and nicely balanced citrus notes', '95.00'],
        ['Champagne, Laurent Perrier, Brut Rose', 'Made from 100% Pinot Noir grapes, this Champagne is a glorious pink colour with rounded fruit colour', '120.00'],
    ],
    'White Wines' => [
        ['Dr Zenzen Alcohol-Free Pinot Grigio - 75cl', 'Light and refreshing with subtle notes of green apple and citrus', '24.95'],
        ['Cape 312 Sauvignon Blanc, Western Cape, South Africa 11% ABV', 'Grassy green notes on the nose, a crisp vibrant fruity with a fresh dry finish', '26.50'],
        ['Cortefresca Pinot Grigio DOC Veneto, Italy. 12% ABV', 'The perfect well-balanced Pinot Grigio, easy drinking, just on the off dry side', '26.50'],
        ['Telegraph Road Chardonnay, South Eastern Australia, 12.5%', 'A modern style un-oaked, fresh melon citrus, fruit forward and refreshing finish', '29.50'],
        ['Southern Cross Sauvignon Blanc, Marlborough, New Zealand 12.5% ABV', 'Classic punchy Marlborough Sauvignon', '29.50'],
        ['Chablis Domaine Louis Moreau, Burgundy, France. 12% ABV', 'Classy Chablis from one of the best-known estates in the region, classic steely, mineral notes on the nose, well rounded on the palate.', '45.00'],
    ],
    'Rose Wines' => [
        ['Hilmar Springs Blush Zinfandel, California, USA. 10.5% ABV', 'Vibrant fruity Rose, summer strawberries and cream on the palate', '24.95'],
        ['Cortefresca Pinot Grigio Rose, DOC Veneto, Italy. 11% ABV', 'Very delicate pale salmon pink, delicate red fruits on the palate with a dry finish', '24.95'],
        ['Whispering Angel Rose Cotes de Provence Rose, France 13% ABV', 'Made from Grenache, Cinsault and Rolle (vermentino), pale colour, lush taste profile, bone dry and smooth finish', '39.95'],
    ],
    'Red Wines' => [
        ['Cape 312 Shiraz, Western Cape, South Africa 11% ABV', 'Vibrant notes of blackberry, dark cherry, and plum, complemented by hints of spice and pepper', '24.95'],
        ['Roos Estate Merlot, DO Western Cape South Africa 13.5% ABV', 'Bold Merlot with charming Blackberry aromas ending with long soft finish', '26.50'],
        ['Altivo Rioja Crianza, Bodegas Criadores DO Rioja, Spain. 13% ABV', 'Award winning Rioja from the cooler higher altitude Alavesa region of Rioja.', '35.00'],
        ['Chateau Saranceau, Montagne-St Emilion, Bordeaux France 13.5% ABV', 'Medium bodied elegant wine, a blend of 90% Merlot and 10% Cabernet.', '39.50'],
        ['Chateauneuf-du-Pape La Mirande Domaine Boisson, France 15% ABV', 'Full bodied, rich red black fruits a wine to savour with fine red meat dishes', '49.50'],
    ],
    'Additional Beverages' => [
        ['Bucket of Beer (x10 beers) Peroni, Desperado, Sol, Moretti 0%', '', '65.00'],
        ['Still Water 70cl Bottle', '', '6.75'],
        ['Sparkling Water 70cl Bottle', '', '6.75'],
    ],
];
$nye_sections = $sections;
$nye_sections['Packages'] = [
    ['NYE Drinks Package', 'Half a bottle of wine per person and 3 x drinks tokens', '31.50'],
];
$catalogs = ['christmas' => $sections, 'nye' => $nye_sections];

return $catalogs;
