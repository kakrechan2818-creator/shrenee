<?php
// Shared menu storage used by the customer menu and the admin editor.
function ensureFoodMenuTable(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS food_menu_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        category VARCHAR(50) NOT NULL,
        description TEXT NOT NULL,
        price DECIMAL(10,2) NOT NULL DEFAULT 0,
        image VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $count = $conn->query("SELECT COUNT(*) AS total FROM food_menu_items");
    if (!$count || (int)$count->fetch_assoc()['total'] > 0) return;

    $items = [
        ['Royal Gujarati Thali','gujarati','Authentic Kathiyawadi & Gujarati dishes served with ghee rotis, farsan, Kadhi & sweet.',450,'img/guj.jpg'],
        ['Kathiyawadi Sev Tameta','gujarati','Spicy tomato curry topped with crispy ratlami sev, served with Bajra Rotla.',220,'img/sav-tametasak.jpg'],
        ['Special Ringan Bhartu','gujarati','Smoky roasted eggplant mash cooked with garlic, spring onions and served with butter.',260,'img/ringal.jpg'],
        ['Rajwadi Masala Khichdi & Kadhi','gujarati','Nutritious ghee-infused lentils khichdi served with sweet & sour Gujarati kadhi.',210,'img/khichdi.jpg'],
        ['Paneer Butter Masala','punjabi','Rich cottage cheese cubes cooked in creamy tomato, butter and cashew gravy.',340,'img/panjabi.jpg'],
        ['ShreNee Special Dal Makhani','punjabi','Slow-cooked black lentils simmered overnight with fresh cream, butter and spices.',280,'img/dal-makhni.jpg'],
        ['Paneer Tikka Lababdar','punjabi','Charcoal grilled cottage cheese chunks tossed in rich spicy onion-tomato gravy.',360,'img/panir-tikka.jpg'],
        ['Royal Kaju Curry Masala','punjabi','Roasted cashews cooked in rich, creamy golden gravy topped with shredded cheese.',380,'img/panir-kaju.png'],
        ['Butter Garlic Naan Basket','punjabi','Basket of clay-oven baked Naans topped with roasted garlic and melted Amul butter.',150,'img/nan.jpg'],
        ['Hakka Noodles & Manchurian','chinese','Stir-fried noodles tossed with fresh vegetables and spiced soy Manchurian gravy.',290,'img/hakka-nudels.jpg'],
        ['Triple Schezwan Fried Rice','chinese','Fried rice and noodles mix tossed with crispy dumplings & spicy Schezwan gravy.',310,'img/rice.jpg'],
        ['Crispy Chilli Paneer Dry','chinese','Fried cottage cheese cubes tossed with bell peppers, green chillies & spicy sauces.',270,'img/panir-dry.jpg'],
        ['Special Mysore Masala Dosa','south','Crispy crepe coated with red garlic paste & potato mash, served with sambar & chutney.',220,'img/dhosa.jpg'],
        ['Cheese Burst Masala Dosa','south','Golden roasted crepe loaded with melted Mozzarella cheese, butter and potato mash.',250,'img/chesee-dhosa.jpg'],
        ['Medu Vada Platter','south','Crispy deep-fried lentil donuts served with spicy piping hot sambar & coconut chutney.',160,'img/menduvala.jpg'],
        ['Royal Hara Bhara Kabab','starters','Pan-fried patties made with spinach, green peas, potatoes and aromatic Indian spices.',210,'img/harabhara-kabab.jpg'],
        ['Crispy Cheese Corn Balls','starters','Golden fried crunchy bite-sized snacks stuffed with sweetcorn and melted cheese.',240,'img/cheese-balls.jpg'],
        ['Tandoori Paneer Tikka Starter','starters','Marinated cottage cheese cubes baked in charcoal clay oven served with mint chutney.',290,'img/paneer-starter.jpg'],
        ['Royal Kesar Pista Shrikhand','dessert','Strained sweet yogurt dessert infused with saffron strands and roasted dry fruits.',180,'img/shrikhand.jpg'],
        ['Sizzling Gulab Jamun with Ice Cream','dessert','Warm golden fried dumplings served over cold vanilla bean ice cream scoop.',190,'img/gulab-jambu.jpg'],
        ['Royal Kulhad Masala Chai','dessert','Freshly brewed Indian spiced tea with cardamom, ginger and lemongrass in clay pot.',80,'img/tea.jpg'],
    ];
    $stmt = $conn->prepare("INSERT INTO food_menu_items (name, category, description, price, image) VALUES (?, ?, ?, ?, ?)");
    foreach ($items as [$name,$category,$description,$price,$image]) {
        $stmt->bind_param('sssds', $name, $category, $description, $price, $image);
        $stmt->execute();
    }
    $stmt->close();
}
